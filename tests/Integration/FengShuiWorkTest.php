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
use App\Content\HtmlSanitizer;
use App\Core\Config;
use App\Core\FrozenClock;
use App\FengShui\FengShuiWorkService;
use App\Security\CsrfService;
use App\Storage\AdminRepository;
use App\Storage\AuthIndexRepository;
use App\Storage\FlockMutex;
use App\Storage\MemberRepository;
use App\Storage\TransactionContext;
use App\Storage\TransactionManager;
use RuntimeException;

final class FengShuiWorkTest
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
    private AdminController $adminController;
    private ContentService $contentService;
    private FengShuiWorkService $fengShuiService;
    private ContentController $contentController;
    private Config $config;

    private function assertTrue(bool $condition, string $msg = 'Assertion failed'): void
    {
        if (!$condition) {
            throw new RuntimeException($msg);
        }
    }

    private function assertFalse(bool $condition, string $msg = 'Assertion failed'): void
    {
        if ($condition) {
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
        $this->tempStorage = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'bazi_fs_test_' . bin2hex(random_bytes(6));
        mkdir($this->tempStorage . '/locks', 0750, true);
        mkdir($this->tempStorage . '/subjects/admins', 0750, true);
        mkdir($this->tempStorage . '/subjects/members', 0750, true);
        mkdir($this->tempStorage . '/index', 0750, true);
        mkdir($this->tempStorage . '/transactions', 0750, true);
        mkdir($this->tempStorage . '/security/sessions', 0750, true);
        mkdir($this->tempStorage . '/security/otp', 0750, true);
        mkdir($this->tempStorage . '/audit', 0750, true);

        $this->clock = new FrozenClock('2026-10-04T08:00:00Z');
        $this->mutex = new FlockMutex($this->tempStorage . '/locks');
        $this->txManager = new TransactionManager($this->tempStorage, $this->mutex, $this->clock);
        $this->memberRepo = new MemberRepository($this->tempStorage, $this->clock);
        $this->adminRepo = new AdminRepository($this->tempStorage, $this->clock);
        $this->authIndex = new AuthIndexRepository($this->tempStorage, $this->clock);
        $this->sessionService = new SessionService($this->tempStorage, $this->clock, $this->authIndex);
        $this->otpService = new OtpChallengeService($this->tempStorage, $this->clock, 'test-secret-key-1234567890123456');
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

        $this->adminController = new AdminController(
            $this->adminService,
            $this->sessionService,
            $this->config,
            $this->clock
        );

        $registryPath = dirname(__DIR__, 2) . '/app/data/registry.json';
        $contentRootDir = dirname(__DIR__, 2) . '/app/content';
        $this->contentService = new ContentService($registryPath, $contentRootDir, new HtmlSanitizer());
        $this->fengShuiService = new FengShuiWorkService();

        $this->contentController = new ContentController(
            $this->contentService,
            $this->memberRepo,
            $this->sessionService,
            $this->config,
            $this->fengShuiService
        );

        // Buat akun admin Owner
        $this->txManager->transactional(function (TransactionContext $ctx) {
            $this->adminRepo->create($ctx, [
                'id' => 'admin-owner-001',
                'username' => 'dj.nordhawk',
                'name' => 'DJ Nordhawk',
                'email' => 'advisory@bazilifepath.com',
                'role' => 'owner',
                'password_hash' => password_hash('password123', PASSWORD_DEFAULT),
            ]);
            $this->authIndex->registerSubject($ctx, 'admin-owner-001', 'admin', 'dj.nordhawk', 1, true);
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

    private function createAdminSession(): string
    {
        return $this->txManager->transactional(function (TransactionContext $ctx) {
            return $this->sessionService->createAdminSession($ctx, 'admin-owner-001', 'owner', 1);
        });
    }

    private function adminCsrf(string $token): string
    {
        return (new CsrfService((string)$this->config->get('OTP_HMAC_KEY')))->forSession($token, 'admin');
    }

    /**
     * 1. Create/edit member menyimpan Ming Gua.
     */
    public function testCreateAndEditMemberStoresMingGua(): void
    {
        $adminToken = $this->createAdminSession();

        // Buat member dengan Ming Gua 1
        $createResp = $this->adminController->handle(
            'POST',
            '/actions/admin/members/create',
            [],
            [
                'name' => 'Budi Sanjaya',
                'username' => 'budi.sanjaya',
                'email' => 'budi@example.com',
                'natal_day_pillar' => '甲子',
                'yong_shen' => ['wood'],
                'ji_shen' => ['metal'],
                'ming_gua' => '1',
                'birth_date' => '1990-02-04',
                'birth_time' => '09:30',
                'birth_timezone' => '+07:00',
                'birth_place' => 'Jakarta, Indonesia',
                'sections' => ['feng_shui_kerja'],
                'active' => '1',
                'csrf_token' => $this->adminCsrf($adminToken),
            ],
            [AdminController::COOKIE_SESSION_NAME => $adminToken]
        );

        $this->assertEquals(303, $createResp->getStatusCode());

        $memberRecord = $this->memberRepo->findById($this->authIndex->findByUsername('budi.sanjaya')['subject_id']);
        $this->assertTrue($memberRecord !== null);
        $this->assertEquals(1, $memberRecord['feng_shui_profile']['ming_gua'] ?? null);
        $this->assertEquals('admin_manual', $memberRecord['feng_shui_profile']['source'] ?? null);
        $this->assertEquals('1990-02-04', $memberRecord['birth_profile']['date'] ?? null);
        $this->assertEquals('09:30', $memberRecord['birth_profile']['time'] ?? null);
        $this->assertEquals('+07:00', $memberRecord['birth_profile']['timezone'] ?? null);
        $this->assertEquals('Jakarta, Indonesia', $memberRecord['birth_profile']['place'] ?? null);

        // Edit member menjadi Ming Gua 4
        $memberId = $memberRecord['id'];
        $editResp = $this->adminController->handle(
            'POST',
            "/actions/admin/members/{$memberId}/save",
            [],
            [
                'name' => 'Budi Sanjaya Update',
                'email' => 'budi@example.com',
                'natal_day_pillar' => '甲子',
                'yong_shen' => ['wood'],
                'ji_shen' => ['metal'],
                'ming_gua' => '4',
                'birth_date' => '1990-02-05',
                'birth_time' => '10:45',
                'birth_timezone' => '+08:00',
                'birth_place' => 'Denpasar, Indonesia',
                'sections' => ['feng_shui_kerja'],
                'expected_profile_version' => $memberRecord['profile_version'],
                'active' => '1',
                'csrf_token' => $this->adminCsrf($adminToken),
            ],
            [AdminController::COOKIE_SESSION_NAME => $adminToken]
        );

        $this->assertEquals(303, $editResp->getStatusCode());

        $updatedRecord = $this->memberRepo->findById($memberId);
        $this->assertEquals(4, $updatedRecord['feng_shui_profile']['ming_gua'] ?? null);
        $this->assertEquals('1990-02-05', $updatedRecord['birth_profile']['date'] ?? null);
        $this->assertEquals('10:45', $updatedRecord['birth_profile']['time'] ?? null);
        $this->assertEquals('+08:00', $updatedRecord['birth_profile']['timezone'] ?? null);
        $this->assertEquals('Denpasar, Indonesia', $updatedRecord['birth_profile']['place'] ?? null);
    }

    /**
     * 2. Nilai Ming Gua tidak valid ditolak HTTP 400.
     */
    public function testInvalidMingGuaRejectedWithHttp400(): void
    {
        $adminToken = $this->createAdminSession();

        // Ming Gua 5 tidak diizinkan dalam skema 8 Ba Zhai manual
        $resp = $this->adminController->handle(
            'POST',
            '/actions/admin/members/create',
            [],
            [
                'name' => 'Invalid Gua Member',
                'username' => 'invalid.gua',
                'email' => 'invalid@example.com',
                'natal_day_pillar' => '甲子',
                'yong_shen' => ['wood'],
                'ji_shen' => ['metal'],
                'ming_gua' => '5',
                'active' => '1',
                'csrf_token' => $this->adminCsrf($adminToken),
            ],
            [AdminController::COOKIE_SESSION_NAME => $adminToken]
        );

        $this->assertEquals(400, $resp->getStatusCode());
        $this->assertTrue(str_contains($resp->getBody(), 'Ming Gua harus salah satu'));
    }

    /**
     * 3 & 4. Section muncul hanya bila entitlement aktif; tanpa entitlement menghasilkan 404 generik.
     */
    public function testSectionEntitlementGuardAndAccess(): void
    {
        $memberId = 'member-test-fs-01';
        $username = 'member.no.fs';

        $this->txManager->transactional(function (TransactionContext $ctx) use ($memberId, $username) {
            $this->memberRepo->create($ctx, [
                'id' => $memberId,
                'username' => $username,
                'name' => 'Member Tanpa Feng Shui',
                'password_hash' => 'hash',
                'natal_day_pillar' => '甲子',
                'yong_shen' => ['wood'],
                'ji_shen' => ['metal'],
                'ming_gua' => 1,
                'sections' => ['hari_bisnis'], // Tanpa feng_shui_kerja
                'active' => true,
            ]);
            $this->authIndex->registerSubject($ctx, $memberId, 'member', $username, 1, true);
        });

        $sessionToken = $this->txManager->transactional(function (TransactionContext $ctx) use ($memberId) {
            return $this->sessionService->createMemberSession($ctx, $memberId, 1);
        });

        // 4. Tanpa entitlement -> HTTP 404
        $resp404 = $this->contentController->handle(
            'GET',
            '/insight/feng_shui_kerja',
            [],
            [],
            [ContentController::COOKIE_MEMBER_SESSION => $sessionToken]
        );
        $this->assertEquals(404, $resp404->getStatusCode());
        $this->assertTrue(str_contains($resp404->getBody(), '404 Panduan Tidak Ditemukan'));

        // Aktifkan entitlement feng_shui_kerja
        $this->txManager->transactional(function (TransactionContext $ctx) use ($memberId) {
            $this->memberRepo->update($ctx, $memberId, [
                'sections' => ['hari_bisnis', 'feng_shui_kerja'],
            ], 1);
        });

        // Buat session baru sesuai auth_version baru (auth_version naik jadi 2 saat sections berubah)
        $newSession = $this->txManager->transactional(function (TransactionContext $ctx) use ($memberId) {
            return $this->sessionService->createMemberSession($ctx, $memberId, 2);
        });

        // 3. Dengan entitlement -> HTTP 200
        $resp200 = $this->contentController->handle(
            'GET',
            '/insight/feng_shui_kerja',
            [],
            [],
            [ContentController::COOKIE_MEMBER_SESSION => $newSession]
        );
        $this->assertEquals(200, $resp200->getStatusCode());
        $body = $resp200->getBody();
        $this->assertTrue(str_contains($body, 'Feng Shui Kerja &amp; Lingkungan Fisik') || str_contains($body, 'Feng Shui Kerja & Lingkungan Fisik'));
        $this->assertTrue(str_contains($body, 'Ming Gua / Kua'));
        $this->assertTrue(str_contains($body, 'Grup Timur'));
        $this->assertTrue(str_contains($body, 'data-print-page'));
        $this->assertTrue(str_contains($body, 'Halaman 1'));
        $this->assertTrue(str_contains($body, 'Nama profil: Member Tanpa Feng Shui'));
        $this->assertTrue(str_contains($body, 'Halaman 2 / Guide'));
    }

    /**
     * 5. Admin preview dapat membaca output tanpa membuat sesi member.
     */
    public function testAdminPreviewCanReadOutputWithoutMemberSession(): void
    {
        $memberId = 'member-preview-fs-01';
        $username = 'preview.fs.user';

        $this->txManager->transactional(function (TransactionContext $ctx) use ($memberId, $username) {
            $this->memberRepo->create($ctx, [
                'id' => $memberId,
                'username' => $username,
                'name' => 'Member Pratinjau FS',
                'password_hash' => 'hash',
                'natal_day_pillar' => '丙子',
                'yong_shen' => ['wood'],
                'ji_shen' => ['metal'],
                'ming_gua' => 1,
                'sections' => ['feng_shui_kerja'],
                'active' => true,
            ]);
            $this->authIndex->registerSubject($ctx, $memberId, 'member', $username, 1, true);
        });

        $adminToken = $this->createAdminSession();

        $resp = $this->contentController->handle(
            'GET',
            '/insight/feng_shui_kerja',
            ['preview_member_id' => $memberId],
            [],
            [ContentController::COOKIE_ADMIN_SESSION => $adminToken] // Hanya cookie admin, tanpa sesi member
        );

        $this->assertEquals(200, $resp->getStatusCode());
        $body = $resp->getBody();
        $this->assertTrue(str_contains($body, 'Mode Pratinjau Member'));
        $this->assertTrue(str_contains($body, 'Member Pratinjau FS'));
        $this->assertTrue(str_contains($body, 'Menghadap Tenggara'));
        $this->assertFalse(str_contains($body, '(southeast)'), 'Internal direction key must not be rendered');
    }

    /**
     * 6. Perubahan Ming Gua/Yong/Ji langsung mengubah hasil pada request berikutnya.
     */
    public function testProfileChangesImmediatelyReflectOnNextRequest(): void
    {
        $memberId = 'member-dynamic-fs-01';
        $username = 'dynamic.fs.user';

        $this->txManager->transactional(function (TransactionContext $ctx) use ($memberId, $username) {
            $this->memberRepo->create($ctx, [
                'id' => $memberId,
                'username' => $username,
                'name' => 'Dynamic FS Member',
                'password_hash' => 'hash',
                'natal_day_pillar' => '甲子',
                'yong_shen' => ['wood'],
                'ji_shen' => ['metal'],
                'ming_gua' => 1,
                'sections' => ['feng_shui_kerja'],
                'active' => true,
            ]);
            $this->authIndex->registerSubject($ctx, $memberId, 'member', $username, 1, true);
        });

        $sessionToken = $this->txManager->transactional(function (TransactionContext $ctx) use ($memberId) {
            return $this->sessionService->createMemberSession($ctx, $memberId, 1);
        });

        // Request 1: Kua 1 -> Menghadap Tenggara (Sheng Qi)
        $resp1 = $this->contentController->handle(
            'GET',
            '/insight/feng_shui_kerja',
            [],
            [],
            [ContentController::COOKIE_MEMBER_SESSION => $sessionToken]
        );
        $this->assertEquals(200, $resp1->getStatusCode());
        $this->assertTrue(str_contains($resp1->getBody(), 'Tenggara'));

        // Admin mengubah Ming Gua menjadi 3 (Kua 3 Zhen: Sheng Qi = Selatan)
        // Perubahan pilar/yong/ji/ming_gua tidak menaikkan auth_version (hanya profile_version)
        $this->txManager->transactional(function (TransactionContext $ctx) use ($memberId) {
            $this->memberRepo->update($ctx, $memberId, [
                'ming_gua' => 3,
            ], 1);
        });

        // Request 2: Menggunakan sesi yang sama, hasil langsung berubah menjadi Selatan
        $resp2 = $this->contentController->handle(
            'GET',
            '/insight/feng_shui_kerja',
            [],
            [],
            [ContentController::COOKIE_MEMBER_SESSION => $sessionToken]
        );
        $this->assertEquals(200, $resp2->getStatusCode());
        $this->assertTrue(str_contains($resp2->getBody(), 'Selatan'));
        $this->assertTrue(str_contains($resp2->getBody(), 'Kua 3'));
    }

    /**
     * 7. Record lama tanpa feng_shui_profile tetap bisa dibuka dan menampilkan empty state.
     */
    public function testLegacyRecordWithoutFengShuiProfileRendersEmptyState(): void
    {
        $memberId = 'member-legacy-001';
        $username = 'legacy.user';

        // Rekord legacy murni tanpa feng_shui_profile
        $this->txManager->transactional(function (TransactionContext $ctx) use ($memberId, $username) {
            $record = [
                'schema_version' => '1.0.0',
                'id' => $memberId,
                'username_normalized' => $username,
                'identity' => [
                    'name' => 'Legacy Member',
                    'email' => 'legacy@example.com',
                ],
                'password_hash' => 'hash',
                'natal_day_pillar' => '甲子',
                'yong_shen' => ['fire'],
                'ji_shen' => ['water'],
                'sections' => ['feng_shui_kerja'],
                'active' => true,
                'deleted_at' => null,
                'purge_after' => null,
                'profile_version' => 1,
                'auth_version' => 1,
                'entitlement_version' => 1,
                'created_at' => '2026-09-01T00:00:00Z',
                'updated_at' => '2026-09-01T00:00:00Z',
                'last_tx_id' => $ctx->getTxId(),
            ];
            $ctx->writeJson($this->memberRepo->getMemberPath($memberId), $record);
            $this->authIndex->registerSubject($ctx, $memberId, 'member', $username, 1, true);
        });

        $sessionToken = $this->txManager->transactional(function (TransactionContext $ctx) use ($memberId) {
            return $this->sessionService->createMemberSession($ctx, $memberId, 1);
        });

        $resp = $this->contentController->handle(
            'GET',
            '/insight/feng_shui_kerja',
            [],
            [],
            [ContentController::COOKIE_MEMBER_SESSION => $sessionToken]
        );

        $this->assertEquals(200, $resp->getStatusCode());
        $body = $resp->getBody();
        $this->assertTrue(str_contains($body, 'Konfigurasi Belum Lengkap'));
        $this->assertTrue(str_contains($body, 'Ming Gua belum ditetapkan oleh admin'));
    }
}
