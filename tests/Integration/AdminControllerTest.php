<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Admin\AdminController;
use App\Admin\MemberAdminService;
use App\Audit\AuditLogger;
use App\Auth\OtpChallengeService;
use App\Auth\SessionService;
use App\Content\ContentController;
use App\Content\ContentService;
use App\Core\Config;
use App\Core\FrozenClock;
use App\Email\EmailLogRepository;
use App\Email\EmailTransportInterface;
use App\Email\OtpEmailService;
use App\Security\CsrfService;
use App\Storage\AdminRepository;
use App\Storage\AuthIndexRepository;
use App\Storage\FlockMutex;
use App\Storage\MemberRepository;
use App\Storage\TransactionContext;
use App\Storage\TransactionManager;
use RuntimeException;

final class CapturingInvitationTransport implements EmailTransportInterface
{
    public bool $fail = false;
    public int $calls = 0;
    /** @var array<string,mixed> */
    public array $lastMessage = [];

    public function send(
        string $to,
        string $subject,
        string $html,
        string $text,
        array $tags,
        string $idempotencyKey
    ): string {
        $this->calls++;
        $this->lastMessage = compact('to', 'subject', 'html', 'text', 'tags', 'idempotencyKey');
        if ($this->fail) {
            throw new RuntimeException('Simulated invitation delivery failure');
        }
        return 'invitation-provider-' . $this->calls;
    }
}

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

    private function sessionCsrf(string $token): string
    {
        return (new CsrfService((string)$this->config->get('OTP_HMAC_KEY')))->forSession($token, 'admin');
    }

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
            $this->clock,
            txManager: $this->txManager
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

    public function testDeRemedyCalendarRequiresAdminAndSupportsPrint(): void
    {
        $query = ['branch' => '亥', 'start' => '2026-11-01'];
        $guest = $this->controller->handle('GET', '/admin/hari-de', $query);
        $this->assertEquals(303, $guest->getStatusCode());
        $this->assertEquals('/admin/login', $guest->getHeader('Location'));

        $this->txManager->transactional(function (TransactionContext $ctx) {
            $this->authIndex->registerSubject($ctx, 'de-member', 'member', 'de-member', 1, true);
        });
        $memberToken = $this->txManager->transactional(fn(TransactionContext $ctx): string => $this->sessionService->createMemberSession($ctx, 'de-member', 1));
        foreach (['blp_member_sess', AdminController::COOKIE_SESSION_NAME] as $cookieName) {
            $response = $this->controller->handle('GET', '/admin/hari-de', $query, [], [$cookieName => $memberToken]);
            $this->assertEquals(303, $response->getStatusCode(), 'Member cannot access admin report even with renamed cookie');
            $this->assertTrue(!str_contains($response->getBody(), 'data-print-page'));
        }

        foreach (['owner' => 'admin-owner-001', 'assistant' => 'admin-asst-001'] as $role => $id) {
            $token = $this->txManager->transactional(fn(TransactionContext $ctx): string => $this->sessionService->createAdminSession($ctx, $id, $role, 1));
            $cookies = [AdminController::COOKIE_SESSION_NAME => $token];
            $initial = $this->controller->handle('GET', '/admin/hari-de', [], [], $cookies);
            $this->assertEquals(200, $initial->getStatusCode());
            $this->assertTrue(str_contains($initial->getBody(), 'value="2026-10-03"'), 'Start date follows injected local clock');
            $this->assertTrue(!str_contains($initial->getBody(), 'data-print-page'));
            $result = $this->controller->handle('GET', '/admin/hari-de', $query, [], $cookies);
            $this->assertEquals(200, $result->getStatusCode());
            $this->assertEquals('private, no-store', $result->getHeader('Cache-Control'));
            foreach (['DE Babi', '30 Apr 2027', 'data-print-page', 'Day Officer', '祈福'] as $text) {
                $this->assertTrue(str_contains($result->getBody(), $text), $text);
            }
            foreach ([['branch' => '<script>', 'start' => '2026-11-01'], ['branch' => ['亥']], ['branch' => '亥', 'start' => ['bad']]] as $invalidQuery) {
                $invalid = $this->controller->handle('GET', '/admin/hari-de', $invalidQuery, [], $cookies);
                $this->assertEquals(422, $invalid->getStatusCode());
                $this->assertTrue(!str_contains($invalid->getBody(), 'data-print-page'));
            }
        }
    }

    public function testAdminLoginAndOtpFlow(): void
    {
        // 1. GET /admin/login
        $respLogin = $this->controller->handle('GET', '/admin/login');
        $this->assertEquals(200, $respLogin->getStatusCode());
        $this->assertTrue(str_contains($respLogin->getBody(), 'Login Admin'));
        $this->assertTrue(str_contains($respLogin->getBody(), '/assets/djnordhawk-logo.png'));
        $this->assertTrue(str_contains($respLogin->getBody(), 'www.bazilifepath.com'));
        $preAuthCsrf = (string)$respLogin->getCookie(AdminController::COOKIE_PREAUTH_CSRF);
        $this->assertTrue($preAuthCsrf !== '');

        // 2. POST /actions/admin/login dengan kredensial salah -> 401
        $respBad = $this->controller->handle('POST', '/actions/admin/login', [], [
            'username' => 'dj.nordhawk',
            'password' => 'wrong-pass',
            'csrf_token' => $preAuthCsrf,
        ], [AdminController::COOKIE_PREAUTH_CSRF => $preAuthCsrf]);
        $this->assertEquals(401, $respBad->getStatusCode());

        // 3. POST /actions/admin/login dengan kredensial benar -> 303 ke /admin/verifikasi
        $respOk = $this->controller->handle('POST', '/actions/admin/login', [], [
            'username' => 'dj.nordhawk',
            'password' => 'owner-password-123',
            'csrf_token' => $preAuthCsrf,
        ], [AdminController::COOKIE_PREAUTH_CSRF => $preAuthCsrf]);
        $this->assertEquals(303, $respOk->getStatusCode());
        $this->assertEquals('/admin/verifikasi', $respOk->getHeader('Location'));

        // Ambil challenge_id dari Set-Cookie
        $setCookie = $respOk->getHeader('Set-Cookie') ?? '';
        $this->assertTrue(str_contains($setCookie, AdminController::COOKIE_CHALLENGE_NAME));
        preg_match('/blp_admin_challenge=([^;]+)/', $setCookie, $matches);
        $challengeId = $matches[1] ?? '';
        $this->assertTrue($challengeId !== '');
        $verifyCsrf = (string)$respOk->getCookie(AdminController::COOKIE_PREAUTH_CSRF);
        $this->assertTrue($verifyCsrf !== $preAuthCsrf, 'CSRF pre-auth harus berotasi sesudah password benar');

        // 4. GET /admin/verifikasi dengan cookie challenge -> 200
        $respVerifyPage = $this->controller->handle('GET', '/admin/verifikasi', [], [], [
            AdminController::COOKIE_CHALLENGE_NAME => $challengeId,
            AdminController::COOKIE_PREAUTH_CSRF => $verifyCsrf,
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

        $respOldCsrf = $this->controller->handle('POST', '/actions/admin/otp/verify', [], [
            'challenge_id' => $challengeId,
            'code' => $foundCode,
            'csrf_token' => $preAuthCsrf,
        ], [
            AdminController::COOKIE_CHALLENGE_NAME => $challengeId,
            AdminController::COOKIE_PREAUTH_CSRF => $verifyCsrf,
        ]);
        $this->assertEquals(403, $respOldCsrf->getStatusCode(), 'Token lama sesudah rotasi harus ditolak');

        $respVerify = $this->controller->handle('POST', '/actions/admin/otp/verify', [], [
            'challenge_id' => $challengeId,
            'code' => $foundCode,
            'csrf_token' => $verifyCsrf,
        ], [
            AdminController::COOKIE_CHALLENGE_NAME => $challengeId,
            AdminController::COOKIE_PREAUTH_CSRF => $verifyCsrf,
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
        $csrf = $this->sessionCsrf($ownerToken);

        // 1. GET /admin/members (kosong diawal)
        $respList = $this->controller->handle('GET', '/admin/members', [], [], $cookies);
        $this->assertEquals(200, $respList->getStatusCode());
        $this->assertTrue(str_contains($respList->getBody(), 'Daftar Member'));

        // 2. GET /admin/members/new
        $respNew = $this->controller->handle('GET', '/admin/members/new', [], [], $cookies);
        $this->assertEquals(200, $respNew->getStatusCode());
        $this->assertTrue(str_contains($respNew->getBody(), 'Tambah Member Baru'));
        $this->assertTrue(str_contains($respNew->getBody(), 'name="access_start_date"'));
        $this->assertTrue(str_contains($respNew->getBody(), 'name="retention_months"'));
        $this->assertTrue(str_contains($respNew->getBody(), 'value="arah_personal"'));
        foreach (['Vedic', 'Remedy Aroma Therapy', 'Remedy Sade Sathi', 'Esoteric', 'BaZi', 'General'] as $groupLabel) {
            $this->assertTrue(str_contains($respNew->getBody(), '<legend>' . $groupLabel . '</legend>'));
        }

        // 3. POST /actions/admin/members/create
        $respCreate = $this->controller->handle('POST', '/actions/admin/members/create', [], [
            'name' => 'Bambang Pamungkas',
            'username' => 'bambang.pamungkas',
            'email' => 'bambang@example.com',
            'natal_day_pillar' => '甲子',
            'yong_shen' => ['fire'],
            'ji_shen' => ['water'],
            'sections' => ['hari_bisnis'],
            'access_start_date' => '2026-10-03',
            'retention_months' => '12',
            'active' => '1',
            'csrf_token' => $csrf,
        ], $cookies);
        $this->assertEquals(303, $respCreate->getStatusCode());
        $this->assertEquals('/admin/members?invite=disabled', $respCreate->getHeader('Location'));

        // Ambil display password dari flash cookie
        $setCookie = $respCreate->getHeader('Set-Cookie') ?? '';
        $this->assertTrue(str_contains($setCookie, AdminController::COOKIE_FLASH_REFERENCE));
        $this->assertTrue(!str_contains($setCookie, 'display_password'));

        // Ambil member yang baru dibuat
        $subject = $this->authIndex->findByUsername('bambang.pamungkas');
        $this->assertTrue($subject !== null);
        $memberId = $subject['subject_id'];
        $this->assertEquals('2027-10-03', $this->memberRepo->findById($memberId)['access_period']['expires_on']);

        // 4. GET /admin/members/{id}/edit
        $respEdit = $this->controller->handle('GET', "/admin/members/{$memberId}/edit", [], [], $cookies);
        $this->assertEquals(200, $respEdit->getStatusCode());
        $this->assertTrue(str_contains($respEdit->getBody(), 'Bambang Pamungkas'));
        $this->assertTrue(!str_contains($respEdit->getBody(), 'readonly'), 'Username harus dapat diedit');

        // 5. POST /actions/admin/members/{id}/save (sukses, version 1 -> 2)
        $respSave = $this->controller->handle('POST', "/actions/admin/members/{$memberId}/save", [], [
            'expected_profile_version' => '1',
            'name' => 'Bambang P.',
            'username' => 'Bambang.Baru',
            'email' => 'bambang.baru@example.com',
            'natal_day_pillar' => '甲子',
            'yong_shen' => ['fire'],
            'ji_shen' => ['water'],
            'sections' => ['hari_bisnis'],
            'active' => '1',
            'csrf_token' => $csrf,
        ], $cookies);
        $this->assertEquals(303, $respSave->getStatusCode());
        $this->assertEquals(null, $this->authIndex->findByUsername('bambang.pamungkas'));
        $this->assertEquals($memberId, $this->authIndex->findByUsername('bambang.baru')['subject_id']);
        $this->assertEquals('bambang.baru@example.com', $this->memberRepo->findById($memberId)['identity']['email']);

        // 6. POST /actions/admin/members/{id}/save dengan versi basi (version 1) -> 409 Conflict
        $respConflict = $this->controller->handle('POST', "/actions/admin/members/{$memberId}/save", [], [
            'expected_profile_version' => '1', // Versi basi! Sekarang versi 2
            'name' => 'Bambang Stale',
            'username' => 'bambang.stale',
            'email' => 'bambang@example.com',
            'natal_day_pillar' => '甲子',
            'yong_shen' => ['fire'],
            'ji_shen' => ['water'],
            'csrf_token' => $csrf,
        ], $cookies);
        $this->assertEquals(409, $respConflict->getStatusCode());
        $this->assertTrue(str_contains($respConflict->getBody(), 'KONFLIK VERSI (HTTP 409)'));
        $this->assertTrue(str_contains($respConflict->getBody(), 'value="bambang.stale"'));

        // 7. GET /admin/members/{id}/preview
        $respPreview = $this->controller->handle('GET', "/admin/members/{$memberId}/preview", [], [], $cookies);
        $this->assertEquals(200, $respPreview->getStatusCode());
        $this->assertTrue(str_contains($respPreview->getBody(), 'PRATINJAU'));
    }

    public function testVedicRemediesCanBeEnabledAndRevokedIndependently(): void
    {
        $keys = [
            'vedic_puasa',
            'vedic_aromaterapi',
            'vedic_vastu_wc',
            'vedic_mars_cincin_perak',
            'vedic_venus',
            'vedic_remedy_aromaterapi_moon_rahu',
            'vedic_remedy_aromaterapi_moon_ketu',
            'vedic_remedy_aromaterapi_moon_saturn',
            'vedic_sade_sathi_pengenalan',
            'vedic_sade_sathi_remedy',
            'vedic_sade_sathi_vastu',
            'vedic_sade_sathi_aromaterapi',
        ];
        $ownerToken = $this->txManager->transactional(fn(TransactionContext $ctx): string =>
            $this->sessionService->createAdminSession($ctx, 'admin-owner-001', 'owner', 1)
        );
        $adminCookies = [AdminController::COOKIE_SESSION_NAME => $ownerToken];
        $form = $this->controller->handle('GET', '/admin/members/new', [], [], $adminCookies);
        foreach ($keys as $key) {
            $this->assertTrue(str_contains($form->getBody(), 'value="' . $key . '"'), 'Admin must offer ' . $key);
        }

        $payload = [
            'name' => 'Vedic Member',
            'username' => 'vedic.member',
            'email' => 'vedic.member@example.com',
            'natal_day_pillar' => '甲子',
            'yong_shen' => ['fire'],
            'ji_shen' => ['water'],
            'sections' => ['hari_bisnis', ...$keys],
            'active' => '1',
            'csrf_token' => $this->sessionCsrf($ownerToken),
        ];
        $created = $this->controller->handle('POST', '/actions/admin/members/create', [], $payload, $adminCookies);
        $this->assertEquals(303, $created->getStatusCode(), 'Admin can grant all remedies');
        $memberId = $this->authIndex->findByUsername('vedic.member')['subject_id'];
        $memberToken = $this->txManager->transactional(fn(TransactionContext $ctx): string =>
            $this->sessionService->createMemberSession($ctx, $memberId, 1)
        );
        $memberCookies = [ContentController::COOKIE_MEMBER_SESSION => $memberToken];
        $content = new ContentController(
            new ContentService(dirname(__DIR__, 2) . '/app/data/registry.json', dirname(__DIR__, 2) . '/app/content'),
            $this->memberRepo,
            $this->sessionService,
            $this->config,
            null,
            null,
            $this->clock
        );

        // Both on, one off, both off (no checkbox field), both on again.
        $states = [$keys, ['vedic_aromaterapi'], [], $keys];
        foreach ($states as $step => $enabled) {
            if ($step > 0) {
                $payload['expected_profile_version'] = $this->memberRepo->findById($memberId)['profile_version'];
                unset($payload['sections']);
                if ($enabled !== []) {
                    $payload['sections'] = ['hari_bisnis', ...$enabled];
                }
                $saved = $this->controller->handle('POST', "/actions/admin/members/{$memberId}/save", [], $payload, $adminCookies);
                $this->assertEquals(303, $saved->getStatusCode(), 'Toggle save must succeed');
                $revoked = $content->handle('GET', '/api/me/entitlements', [], [], $memberCookies);
                $this->assertEquals(401, $revoked->getStatusCode(), 'Permission changes revoke the old session');
                $authVersion = $this->memberRepo->findById($memberId)['auth_version'];
                $memberToken = $this->txManager->transactional(fn(TransactionContext $ctx): string =>
                    $this->sessionService->createMemberSession($ctx, $memberId, $authVersion)
                );
                $memberCookies = [ContentController::COOKIE_MEMBER_SESSION => $memberToken];
            }

            $edit = $this->controller->handle('GET', "/admin/members/{$memberId}/edit", [], [], $adminCookies);
            $dom = new \DOMDocument();
            @$dom->loadHTML($edit->getBody());
            $xpath = new \DOMXPath($dom);
            $entitlements = $content->handle('GET', '/api/me/entitlements', [], [], $memberCookies);
            $this->assertEquals(200, $entitlements->getStatusCode());
            $entitledKeys = json_decode($entitlements->getBody(), true)['sections'];
            foreach (['/insight', '/panduan'] as $base) {
                $index = $content->handle('GET', $base, [], [], $memberCookies);
                $this->assertEquals(200, $index->getStatusCode());
                foreach ($keys as $key) {
                    $on = in_array($key, $enabled, true);
                    $this->assertEquals($on, str_contains($index->getBody(), $base . '/' . $key), 'Index follows permission');
                    $this->assertEquals($on, in_array($key, $entitledKeys, true), 'Live revocation API follows permission');
                    $this->assertEquals($on, $xpath->query('//input[@value="' . $key . '"]/@checked')->length === 1, 'Admin checkbox persists');
                    $detail = $content->handle('GET', $base . '/' . $key, [], [], $memberCookies);
                    $this->assertEquals($on ? 200 : 404, $detail->getStatusCode(), 'Direct URL follows permission');
                    if ($on) {
                        $expectedFragment = match ($key) {
                            'vedic_puasa' => 'upavasa',
                            'vedic_aromaterapi' => 'Padma Purana',
                            'vedic_vastu_wc' => 'black tourmaline',
                            'vedic_mars_cincin_perak' => 'energi Mars-ku',
                            'vedic_venus' => 'Marana Karaka Sthana',
                            'vedic_remedy_aromaterapi_moon_rahu' => 'Moon–Rahu sering dikaitkan',
                            'vedic_remedy_aromaterapi_moon_ketu' => 'Moon–Ketu sering dikaitkan',
                            'vedic_remedy_aromaterapi_moon_saturn' => 'Konfigurasi Moon–Saturn',
                            'vedic_sade_sathi_pengenalan' => 'Tiga fase Sade Sathi',
                            'vedic_sade_sathi_remedy' => 'Remedy keuangan',
                            'vedic_sade_sathi_vastu' => 'Singkirkan benda yang menghambat',
                            'vedic_sade_sathi_aromaterapi' => 'Minyak esensial untuk Saturnus',
                        };
                        $this->assertTrue(str_contains($detail->getBody(), $expectedFragment), 'Article renders its content');
                    }
                }
            }
        }
        foreach ($keys as $key) {
            $this->assertEquals(303, $content->handle('GET', '/insight/' . $key)->getStatusCode(), 'Login required');
        }
    }

    public function testAssistantForbiddenFromOwnerRoutes(): void
    {
        // Buat sesi Asisten
        $asstToken = '';
        $this->txManager->transactional(function (TransactionContext $ctx) use (&$asstToken) {
            $asstToken = $this->sessionService->createAdminSession($ctx, 'admin-asst-001', 'assistant', 1);
        });

        $cookies = [AdminController::COOKIE_SESSION_NAME => $asstToken];
        $csrf = $this->sessionCsrf($asstToken);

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
            'csrf_token' => $csrf,
        ], $cookies);
        $this->assertEquals(403, $respReset->getStatusCode());

        // POST /actions/admin/members/{id}/delete -> 403
        $respDelete = $this->controller->handle('POST', "/actions/admin/members/{$memberId}/delete", [], [
            'expected_profile_version' => '1',
            'csrf_token' => $csrf,
        ], $cookies);
        $this->assertEquals(403, $respDelete->getStatusCode());
    }

    public function testEmailTrackingPageIsOwnerOnly(): void
    {
        $ownerToken = '';
        $assistantToken = '';
        $this->txManager->transactional(function (TransactionContext $ctx) use (&$ownerToken, &$assistantToken) {
            $ownerToken = $this->sessionService->createAdminSession($ctx, 'admin-owner-001', 'owner', 1);
            $assistantToken = $this->sessionService->createAdminSession($ctx, 'admin-asst-001', 'assistant', 1);
        });

        $ownerResponse = $this->controller->handle('GET', '/admin/email', [], [], [
            AdminController::COOKIE_SESSION_NAME => $ownerToken,
        ]);
        $this->assertEquals(200, $ownerResponse->getStatusCode());
        $this->assertTrue(str_contains($ownerResponse->getBody(), 'Riwayat Email'));

        $assistantResponse = $this->controller->handle('GET', '/admin/email', [], [], [
            AdminController::COOKIE_SESSION_NAME => $assistantToken,
        ]);
        $this->assertEquals(403, $assistantResponse->getStatusCode());
    }

    public function testEveryAdminMutationRejectsMissingOrCrossSessionCsrf(): void
    {
        $ownerToken = '';
        $assistantToken = '';
        $this->txManager->transactional(function (TransactionContext $ctx) use (&$ownerToken, &$assistantToken) {
            $ownerToken = $this->sessionService->createAdminSession($ctx, 'admin-owner-001', 'owner', 1);
            $assistantToken = $this->sessionService->createAdminSession($ctx, 'admin-asst-001', 'assistant', 1);
        });

        $ownerCookies = [AdminController::COOKIE_SESSION_NAME => $ownerToken];
        $ownerCsrf = $this->sessionCsrf($ownerToken);
        $mutations = [
            '/actions/admin/members/create',
            '/actions/admin/members/import',
            '/actions/admin/members/member-does-not-exist/save',
            '/actions/admin/members/member-does-not-exist/activation',
            '/actions/admin/members/member-does-not-exist/reset-password',
            '/actions/admin/members/member-does-not-exist/delete',
            '/actions/admin/members/member-does-not-exist/restore',
            '/actions/admin/step-up/start',
            '/actions/admin/step-up/verify',
            '/actions/logout',
        ];

        foreach ($mutations as $path) {
            $missing = $this->controller->handle('POST', $path, [], [], $ownerCookies);
            $this->assertEquals(403, $missing->getStatusCode(), "CSRF kosong harus ditolak pada {$path}");

            $crossSession = $this->controller->handle('POST', $path, [], [
                'csrf_token' => $ownerCsrf,
            ], [AdminController::COOKIE_SESSION_NAME => $assistantToken]);
            $this->assertEquals(403, $crossSession->getStatusCode(), "CSRF lintas sesi harus ditolak pada {$path}");
        }

        $this->assertTrue(
            $this->sessionService->validateSession($ownerToken, 'admin') !== null,
            'Logout tanpa CSRF tidak boleh merevoke sesi'
        );
    }

    public function testPublicAdminPostsRejectMissingCsrf(): void
    {
        $login = $this->controller->handle('POST', '/actions/admin/login', [], [
            'username' => 'dj.nordhawk',
            'password' => 'owner-password-123',
        ]);
        $this->assertEquals(403, $login->getStatusCode());

        $verify = $this->controller->handle('POST', '/actions/admin/otp/verify', [], [
            'challenge_id' => 'not-used',
            'code' => '000000',
        ]);
        $this->assertEquals(403, $verify->getStatusCode());
    }

    public function testAdminLoginThrottleReturns429AndUnlocks(): void
    {
        $loginPage = $this->controller->handle('GET', '/admin/login');
        $csrf = (string)$loginPage->getCookie(AdminController::COOKIE_PREAUTH_CSRF);
        $cookies = [AdminController::COOKIE_PREAUTH_CSRF => $csrf];
        $body = [
            'username' => 'dj.nordhawk',
            'password' => 'definitely-wrong',
            'csrf_token' => $csrf,
        ];

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $response = $this->controller->handle(
                'POST', '/actions/admin/login', [], $body, $cookies, '203.0.113.25'
            );
            $this->assertEquals(401, $response->getStatusCode());
        }
        $blocked = $this->controller->handle(
            'POST', '/actions/admin/login', [], $body, $cookies, '203.0.113.25'
        );
        $this->assertEquals(429, $blocked->getStatusCode());
        $this->assertTrue((int)$blocked->getHeader('Retry-After') > 0);

        $this->clock->setTime('2026-10-03T10:00:31Z');
        $unlocked = $this->controller->handle(
            'POST', '/actions/admin/login', [], $body, $cookies, '203.0.113.25'
        );
        $this->assertEquals(401, $unlocked->getStatusCode());
    }

    public function testMemberCreationSendsInvitationAndKeepsAccountOnDeliveryFailure(): void
    {
        $configData = require dirname(__DIR__, 2) . '/app/config/app.php';
        $configData['PRIVATE_STORAGE_ROOT'] = $this->tempStorage;
        $configData['EMAIL_DELIVERY_ENABLED'] = true;
        $emailConfig = new Config($configData);
        $transport = new CapturingInvitationTransport();
        $logs = new EmailLogRepository($this->tempStorage, $this->clock);
        $emailService = new OtpEmailService($transport, $logs);
        $controller = new AdminController(
            $this->adminService,
            $this->sessionService,
            $emailConfig,
            $this->clock,
            $emailService,
            $logs,
            txManager: $this->txManager
        );

        $ownerToken = $this->txManager->transactional(function (TransactionContext $ctx): string {
            return $this->sessionService->createAdminSession($ctx, 'admin-owner-001', 'owner', 1);
        });
        $cookies = [AdminController::COOKIE_SESSION_NAME => $ownerToken];
        $csrf = (new CsrfService((string)$emailConfig->get('OTP_HMAC_KEY')))->forSession($ownerToken, 'admin');
        $payload = [
            'name' => 'Klien Undangan',
            'username' => 'klien.undangan',
            'email' => 'klien@example.com',
            'natal_day_pillar' => '甲子',
            'yong_shen' => ['fire'],
            'ji_shen' => ['water'],
            'sections' => ['hari_bisnis'],
            'active' => '1',
            'csrf_token' => $csrf,
        ];

        $sent = $controller->handle('POST', '/actions/admin/members/create', [], $payload, $cookies);
        $this->assertEquals(303, $sent->getStatusCode());
        $this->assertEquals('/admin/members?invite=sent', $sent->getHeader('Location'));
        $this->assertEquals('klien@example.com', $transport->lastMessage['to'] ?? null);
        $this->assertTrue(str_contains((string)($transport->lastMessage['html'] ?? ''), 'klien.undangan'));
        $this->assertTrue($this->authIndex->findByUsername('klien.undangan') !== null);

        $transport->fail = true;
        $payload['name'] = 'Klien Email Gagal';
        $payload['username'] = 'klien.email.gagal';
        $payload['email'] = 'gagal@example.com';
        $failed = $controller->handle('POST', '/actions/admin/members/create', [], $payload, $cookies);
        $this->assertEquals(303, $failed->getStatusCode());
        $this->assertEquals('/admin/members?invite=failed', $failed->getHeader('Location'));
        $this->assertTrue(
            $this->authIndex->findByUsername('klien.email.gagal') !== null,
            'Akun harus tetap tersimpan ketika pengiriman undangan gagal'
        );
        $this->assertTrue((string)$failed->getCookie(AdminController::COOKIE_FLASH_REFERENCE) !== '');
    }

    public function testJsonImportPageExampleAndUploadFlow(): void
    {
        $token = $this->txManager->transactional(fn (TransactionContext $ctx): string =>
            $this->sessionService->createAdminSession($ctx, 'admin-asst-001', 'assistant', 1)
        );
        $cookies = [AdminController::COOKIE_SESSION_NAME => $token];
        $csrf = $this->sessionCsrf($token);

        $page = $this->controller->handle('GET', '/admin/members/import', [], [], $cookies);
        $this->assertEquals(200, $page->getStatusCode());
        $this->assertTrue(str_contains($page->getBody(), 'Impor Member dari JSON'));
        $this->assertTrue(str_contains($page->getBody(), 'schema_version'));

        $example = $this->controller->handle('GET', '/admin/members/import/example', [], [], $cookies);
        $this->assertEquals(200, $example->getStatusCode());
        $this->assertTrue(str_contains((string)$example->getHeader('Content-Disposition'), 'contoh-import-member.json'));
        $this->assertEquals('1.0', json_decode($example->getBody(), true)['schema_version'] ?? null);

        $document = [
            'schema_version' => '1.0',
            'members' => [[
                'name' => 'Upload JSON',
                'username' => 'upload.json',
                'email' => 'upload@example.com',
                'natal_day_pillar' => '甲子',
                'yong_shen' => ['fire'],
                'ji_shen' => ['water'],
                'sections' => ['hari_bisnis'],
                'active' => true,
            ]],
        ];
        $json = json_encode($document, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        $tmpFile = tempnam(sys_get_temp_dir(), 'bazi-import-');
        file_put_contents($tmpFile, $json);

        try {
            $response = $this->controller->handle(
                'POST',
                '/actions/admin/members/import',
                [],
                ['csrf_token' => $csrf],
                $cookies,
                '127.0.0.1',
                ['json_file' => [
                    'name' => 'members.json',
                    'tmp_name' => $tmpFile,
                    'size' => strlen($json),
                    'error' => UPLOAD_ERR_OK,
                ]]
            );
        } finally {
            @unlink($tmpFile);
        }

        $this->assertEquals(303, $response->getStatusCode());
        $this->assertEquals('/admin/members?imported=1', $response->getHeader('Location'));
        $this->assertTrue($this->authIndex->findByUsername('upload.json') !== null);

        $resultPage = $this->controller->handle('GET', '/admin/members', [], [], [
            AdminController::COOKIE_SESSION_NAME => $token,
            AdminController::COOKIE_FLASH_REFERENCE => $response->getCookie(AdminController::COOKIE_FLASH_REFERENCE),
        ]);
        $this->assertEquals(200, $resultPage->getStatusCode());
        $this->assertTrue(str_contains($resultPage->getBody(), 'Impor selesai: 1 member dibuat'));
        $this->assertTrue(str_contains($resultPage->getBody(), 'Unduh Kredensial JSON'));
    }
}
