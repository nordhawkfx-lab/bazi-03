<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Admin\AdminController;
use App\Admin\MemberAdminService;
use App\Audit\AuditLogger;
use App\Auth\OtpChallengeService;
use App\Auth\SessionService;
use App\Core\Config;
use App\Core\FrozenClock;
use App\Storage\AdminRepository;
use App\Storage\AuthIndexRepository;
use App\Storage\FlockMutex;
use App\Storage\MemberRepository;
use App\Storage\TransactionContext;
use App\Storage\TransactionManager;
use RuntimeException;

final class AdminControllerTest
{
    private string $tempStorage;
    private FrozenClock $clock;
    private FlockMutex $mutex;
    private TransactionManager $txManager;
    private MemberRepository $memberRepo;
    private AdminRepository $adminRepo;
    private AuthIndexRepository $authIndex;
    private SessionService $sessionService;
    private OtpChallengeService $otpService;
    private AuditLogger $auditLogger;
    private MemberAdminService $adminService;
    private AdminController $controller;
    private Config $config;

    private function assertTrue(bool $condition, string $msg = 'Assertion failed'): void
    {
        if (!$condition) {
            throw new RuntimeException($msg);
        }
    }

    private function assertEquals(mixed $expected, mixed $actual, string $msg = ''): void
    {
        if ($expected !== $actual) {
            throw new RuntimeException(
                ($msg ? $msg . ': ' : '') . "Expected " . var_export($expected, true) . ", got " . var_export($actual, true)
            );
        }
    }

    public function setUp(): void
    {
        $this->tempStorage = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'bazi_ctrl_test_' . bin2hex(random_bytes(6));
        mkdir($this->tempStorage . '/locks', 0750, true);
        mkdir($this->tempStorage . '/subjects/members', 0750, true);
        mkdir($this->tempStorage . '/subjects/admins', 0750, true);
        mkdir($this->tempStorage . '/index', 0750, true);
        mkdir($this->tempStorage . '/transactions', 0750, true);
        mkdir($this->tempStorage . '/security/sessions', 0750, true);
        mkdir($this->tempStorage . '/security/otp', 0750, true);
        mkdir($this->tempStorage . '/audit', 0750, true);

        $this->clock = new FrozenClock('2026-10-03T10:00:00Z');
        $this->mutex = new FlockMutex($this->tempStorage . '/locks');
        $this->txManager = new TransactionManager($this->tempStorage, $this->mutex, $this->clock);
        $this->memberRepo = new MemberRepository($this->tempStorage, $this->clock);
        $this->adminRepo = new AdminRepository($this->tempStorage, $this->clock);
        $this->authIndex = new AuthIndexRepository($this->tempStorage, $this->clock);
        $this->sessionService = new SessionService($this->tempStorage, $this->clock, $this->authIndex);
        $this->otpService = new OtpChallengeService($this->tempStorage, $this->clock, 'test-secret-hmac-32-chars-key!!');
        $this->auditLogger = new AuditLogger($this->tempStorage, $this->clock);

        $baseConfig = require dirname(__DIR__, 2) . '/app/config/app.php';
        $baseConfig['PRIVATE_STORAGE_ROOT'] = $this->tempStorage;
        $this->config = new Config($baseConfig);

        $this->adminService = new MemberAdminService(
            $this->txManager,
            $this->memberRepo,
            $this->adminRepo,
            $this->authIndex,
            $this->sessionService,
            $this->otpService,
            $this->auditLogger,
            $this->clock
        );

        $this->controller = new AdminController(
            $this->adminService,
            $this->sessionService,
            $this->config,
            $this->clock
        );

        // Buat akun admin Owner & Asisten
        $this->txManager->transactional(function (TransactionContext $ctx) {
            $this->adminRepo->create($ctx, [
                'id' => 'admin-owner-001',
                'username' => 'dj.nordhawk',
                'name' => 'DJ Nordhawk',
                'email' => 'advisory@bazilifepath.com',
                'role' => 'owner',
                'password_hash' => password_hash('owner-password-123', PASSWORD_DEFAULT),
            ]);
            $this->authIndex->registerSubject($ctx, 'admin-owner-001', 'admin', 'dj.nordhawk', 1, true);

            $this->adminRepo->create($ctx, [
                'id' => 'admin-asst-001',
                'username' => 'asisten.bazi',
                'name' => 'Asisten BaZi',
                'email' => 'asisten@bazilifepath.com',
                'role' => 'assistant',
                'password_hash' => password_hash('asst-password-123', PASSWORD_DEFAULT),
            ]);
            $this->authIndex->registerSubject($ctx, 'admin-asst-001', 'admin', 'asisten.bazi', 1, true);
        });
    }

    public function tearDown(): void
    {
        $this->mutex->releaseAll();
        $it = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($this->tempStorage, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($it as $file) {
            if ($file->isDir()) {
                @rmdir($file->getRealPath());
            } else {
                @unlink($file->getRealPath());
            }
        }
        @rmdir($this->tempStorage);
    }

    public function testAdminLoginAndOtpFlow(): void
    {
        // 1. GET /admin/login
        $respLogin = $this->controller->handle('GET', '/admin/login');
        $this->assertEquals(200, $respLogin->getStatusCode());
        $this->assertTrue(str_contains($respLogin->getBody(), 'Login Admin'));

        // 2. POST /actions/admin/login dengan kredensial salah -> 401
        $respBad = $this->controller->handle('POST', '/actions/admin/login', [], [
            'username' => 'dj.nordhawk',
            'password' => 'wrong-pass',
        ]);
        $this->assertEquals(401, $respBad->getStatusCode());

        // 3. POST /actions/admin/login dengan kredensial benar -> 303 ke /admin/verifikasi
        $respOk = $this->controller->handle('POST', '/actions/admin/login', [], [
            'username' => 'dj.nordhawk',
            'password' => 'owner-password-123',
        ]);
        $this->assertEquals(303, $respOk->getStatusCode());
        $this->assertEquals('/admin/verifikasi', $respOk->getHeader('Location'));

        // Ambil challenge_id dari Set-Cookie
        $setCookie = $respOk->getHeader('Set-Cookie') ?? '';
        $this->assertTrue(str_contains($setCookie, AdminController::COOKIE_CHALLENGE_NAME));
        preg_match('/blp_admin_challenge=([^;]+)/', $setCookie, $matches);
        $challengeId = $matches[1] ?? '';
        $this->assertTrue($challengeId !== '');

        // 4. GET /admin/verifikasi dengan cookie challenge -> 200
        $respVerifyPage = $this->controller->handle('GET', '/admin/verifikasi', [], [], [
            AdminController::COOKIE_CHALLENGE_NAME => $challengeId,
        ]);
        $this->assertEquals(200, $respVerifyPage->getStatusCode());

        // 5. POST /actions/admin/otp/verify dengan kode benar -> 303 ke /admin/members
        // Cari kode yang di-generate dari challenge file
        $challengeFile = $this->tempStorage . '/security/otp/' . $challengeId . '.json';
        $challengeData = json_decode(file_get_contents($challengeFile) ?: '', true);

        // Cari kode yang cocok dengan hash
        $foundCode = '';
        for ($i = 0; $i <= 999999; $i++) {
            $c = sprintf('%06d', $i);
            if (hash_hmac('sha256', $c, 'test-secret-hmac-32-chars-key!!') === $challengeData['code_hash']) {
                $foundCode = $c;
                break;
            }
        }
        $this->assertTrue($foundCode !== '', 'Kode OTP harus dapat dicocokkan');

        $respVerify = $this->controller->handle('POST', '/actions/admin/otp/verify', [], [
            'challenge_id' => $challengeId,
            'code' => $foundCode,
        ], [
            AdminController::COOKIE_CHALLENGE_NAME => $challengeId,
        ]);
        $this->assertEquals(303, $respVerify->getStatusCode());
        $this->assertEquals('/admin/members', $respVerify->getHeader('Location'));

        $setSessCookie = $respVerify->getHeader('Set-Cookie') ?? '';
        $this->assertTrue(str_contains($setSessCookie, AdminController::COOKIE_SESSION_NAME));
    }

    public function testMemberCrudThroughHttp(): void
    {
        // Buat sesi admin Owner aktif
        $ownerToken = '';
        $this->txManager->transactional(function (TransactionContext $ctx) use (&$ownerToken) {
            $ownerToken = $this->sessionService->createAdminSession($ctx, 'admin-owner-001', 'owner', 1);
        });

        $cookies = [AdminController::COOKIE_SESSION_NAME => $ownerToken];

        // 1. GET /admin/members (kosong diawal)
        $respList = $this->controller->handle('GET', '/admin/members', [], [], $cookies);
        $this->assertEquals(200, $respList->getStatusCode());
        $this->assertTrue(str_contains($respList->getBody(), 'Daftar Member'));

        // 2. GET /admin/members/new
        $respNew = $this->controller->handle('GET', '/admin/members/new', [], [], $cookies);
        $this->assertEquals(200, $respNew->getStatusCode());
        $this->assertTrue(str_contains($respNew->getBody(), 'Tambah Member Baru'));

        // 3. POST /actions/admin/members/create
        $respCreate = $this->controller->handle('POST', '/actions/admin/members/create', [], [
            'name' => 'Bambang Pamungkas',
            'username' => 'bambang.pamungkas',
            'email' => 'bambang@example.com',
            'natal_day_pillar' => '甲子',
            'yong_shen' => ['fire'],
            'ji_shen' => ['water'],
            'sections' => ['hari_bisnis'],
            'active' => '1',
        ], $cookies);
        $this->assertEquals(303, $respCreate->getStatusCode());
        $this->assertEquals('/admin/members', $respCreate->getHeader('Location'));

        // Ambil display password dari flash cookie
        $setCookie = $respCreate->getHeader('Set-Cookie') ?? '';
        $this->assertTrue(str_contains($setCookie, AdminController::COOKIE_FLASH_PASSWORD));

        // Ambil member yang baru dibuat
        $subject = $this->authIndex->findByUsername('bambang.pamungkas');
        $this->assertTrue($subject !== null);
        $memberId = $subject['subject_id'];

        // 4. GET /admin/members/{id}/edit
        $respEdit = $this->controller->handle('GET', "/admin/members/{$memberId}/edit", [], [], $cookies);
        $this->assertEquals(200, $respEdit->getStatusCode());
        $this->assertTrue(str_contains($respEdit->getBody(), 'Bambang Pamungkas'));

        // 5. POST /actions/admin/members/{id}/save (sukses, version 1 -> 2)
        $respSave = $this->controller->handle('POST', "/actions/admin/members/{$memberId}/save", [], [
            'expected_profile_version' => '1',
            'name' => 'Bambang P.',
            'email' => 'bambang@example.com',
            'natal_day_pillar' => '甲子',
            'yong_shen' => ['fire'],
            'ji_shen' => ['water'],
            'sections' => ['hari_bisnis'],
            'active' => '1',
        ], $cookies);
        $this->assertEquals(303, $respSave->getStatusCode());

        // 6. POST /actions/admin/members/{id}/save dengan versi basi (version 1) -> 409 Conflict
        $respConflict = $this->controller->handle('POST', "/actions/admin/members/{$memberId}/save", [], [
            'expected_profile_version' => '1', // Versi basi! Sekarang versi 2
            'name' => 'Bambang Stale',
            'email' => 'bambang@example.com',
            'natal_day_pillar' => '甲子',
            'yong_shen' => ['fire'],
            'ji_shen' => ['water'],
        ], $cookies);
        $this->assertEquals(409, $respConflict->getStatusCode());
        $this->assertTrue(str_contains($respConflict->getBody(), 'KONFLIK VERSI (HTTP 409)'));

        // 7. GET /admin/members/{id}/preview
        $respPreview = $this->controller->handle('GET', "/admin/members/{$memberId}/preview", [], [], $cookies);
        $this->assertEquals(200, $respPreview->getStatusCode());
        $this->assertTrue(str_contains($respPreview->getBody(), 'PRATINJAU'));
    }

    public function testAssistantForbiddenFromOwnerRoutes(): void
    {
        // Buat sesi Asisten
        $asstToken = '';
        $this->txManager->transactional(function (TransactionContext $ctx) use (&$asstToken) {
            $asstToken = $this->sessionService->createAdminSession($ctx, 'admin-asst-001', 'assistant', 1);
        });

        $cookies = [AdminController::COOKIE_SESSION_NAME => $asstToken];

        // Buat satu member contoh oleh Asisten
        $createRes = $this->adminService->createMember(['role' => 'assistant', 'subject_id' => 'admin-asst-001'], [
            'name' => 'Member Test',
            'username' => 'member.test',
            'email' => 'test@example.com',
            'natal_day_pillar' => '甲子',
            'yong_shen' => ['fire'],
            'ji_shen' => ['water'],
        ]);
        $memberId = $createRes['member']['id'];

        // GET /admin/members/deleted -> 403
        $respDeleted = $this->controller->handle('GET', '/admin/members/deleted', [], [], $cookies);
        $this->assertEquals(403, $respDeleted->getStatusCode());

        // POST /actions/admin/members/{id}/reset-password -> 403
        $respReset = $this->controller->handle('POST', "/actions/admin/members/{$memberId}/reset-password", [], [
            'expected_profile_version' => '1',
        ], $cookies);
        $this->assertEquals(403, $respReset->getStatusCode());

        // POST /actions/admin/members/{id}/delete -> 403
        $respDelete = $this->controller->handle('POST', "/actions/admin/members/{$memberId}/delete", [], [
            'expected_profile_version' => '1',
        ], $cookies);
        $this->assertEquals(403, $respDelete->getStatusCode());
    }
}
