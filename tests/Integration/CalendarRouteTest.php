<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Admin\MemberAdminService;
use App\Audit\AuditLogger;
use App\Auth\OtpChallengeService;
use App\Auth\SessionService;
use App\Calendar\CalendarAdapter;
use App\Calendar\CalendarController;
use App\Calendar\CalendarPresenter;
use App\Core\Config;
use App\Core\FrozenClock;
use App\RuleEngine\RuleEvaluator;
use App\Security\CsrfService;
use App\Storage\AdminRepository;
use App\Storage\AuthIndexRepository;
use App\Storage\FlockMutex;
use App\Storage\MemberRepository;
use App\Storage\TransactionContext;
use App\Storage\TransactionManager;
use RuntimeException;

final class CalendarRouteTest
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
    private CalendarPresenter $presenter;
    private CalendarController $calendarController;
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
        $this->tempStorage = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'bazi_calroute_test_' . bin2hex(random_bytes(6));
        mkdir($this->tempStorage . '/locks', 0750, true);
        mkdir($this->tempStorage . '/subjects/members', 0750, true);
        mkdir($this->tempStorage . '/subjects/admins', 0750, true);
        mkdir($this->tempStorage . '/index', 0750, true);
        mkdir($this->tempStorage . '/transactions', 0750, true);
        mkdir($this->tempStorage . '/security/sessions', 0750, true);
        mkdir($this->tempStorage . '/security/otp', 0750, true);
        mkdir($this->tempStorage . '/audit', 0750, true);

        // Fixed clock: 2026-10-03 -> Horizon: 2026-10, 2026-11, 2026-12
        $this->clock = new FrozenClock('2026-10-03T10:00:00Z');
        $this->mutex = new FlockMutex($this->tempStorage . '/locks');
        $this->txManager = new TransactionManager($this->tempStorage, $this->mutex, $this->clock);
        $this->memberRepo = new MemberRepository($this->tempStorage, $this->clock);
        $this->adminRepo = new AdminRepository($this->tempStorage, $this->clock);
        $this->authIndex = new AuthIndexRepository($this->tempStorage, $this->clock);
        $this->sessionService = new SessionService($this->tempStorage, $this->clock, $this->authIndex);
        $this->otpService = new OtpChallengeService($this->tempStorage, $this->clock, 'test-pepper-secret-32-chars-long!');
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

        $calendarSourceDir = dirname(__DIR__, 2) . '/app/data/calendar';
        $adapter = new CalendarAdapter();
        $evaluator = new RuleEvaluator();
        $this->presenter = new CalendarPresenter($adapter, $evaluator, $this->clock, $calendarSourceDir);

        $this->calendarController = new CalendarController(
            $this->presenter,
            $this->memberRepo,
            $this->authIndex,
            $this->sessionService,
            $this->txManager,
            $this->clock,
            $this->config
        );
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

    public function testMemberLoginFlowAndLandingRedirect(): void
    {
        // 1. Buat member dengan password 'RahasiaMember#123'
        $memberId = 'member-rt-001';
        $username = 'budi.santoso';
        $plainPassword = 'RahasiaMember#123';
        $passwordHash = password_hash($plainPassword, PASSWORD_BCRYPT);

        $this->txManager->transactional(function (TransactionContext $ctx) use ($memberId, $username, $passwordHash) {
            $this->memberRepo->create($ctx, [
                'id' => $memberId,
                'username' => $username,
                'name' => 'Budi Santoso',
                'email' => 'budi@example.com',
                'password_hash' => $passwordHash,
                'natal_day_pillar' => '甲子',
                'yong_shen' => ['metal'],
                'ji_shen' => ['fire'],
                'ming_gua' => 6,
                'verification' => [
                    'status' => 'verified',
                    'analyzed_by' => 'DJ Nordhawk',
                    'verified_at' => '2026-10-01T00:00:00Z',
                ],
                'sections' => ['hari_bisnis', 'beramal', 'arah_personal', 'feng_shui_kerja'],
                'active' => true,
            ]);
            $this->authIndex->registerSubject($ctx, $memberId, 'member', $username, 1, true);
        });

        // 2. GET /login -> ambil CSRF token
        $loginPageResp = $this->calendarController->handle('GET', '/login');
        $this->assertEquals(200, $loginPageResp->getStatusCode());
        $this->assertTrue(str_contains($loginPageResp->getBody(), '/assets/djnordhawk-logo.png'));
        $this->assertTrue(str_contains($loginPageResp->getBody(), 'www.bazilifepath.com'));
        $csrfCookie = $loginPageResp->getCookie(CalendarController::COOKIE_CSRF_NAME);
        $this->assertTrue(!empty($csrfCookie), 'CSRF cookie must be emitted on GET /login');

        // 3. POST /actions/member/login dengan kredensial sah
        $loginPostResp = $this->calendarController->handle(
            'POST',
            '/actions/member/login',
            [],
            [
                'csrf_token' => $csrfCookie,
                'username' => $username,
                'password' => $plainPassword,
            ],
            [
                CalendarController::COOKIE_CSRF_NAME => $csrfCookie,
            ]
        );

        $this->assertEquals(303, $loginPostResp->getStatusCode());
        $this->assertEquals('/portal', $loginPostResp->getHeader('Location'));
        $memberSessionToken = $loginPostResp->getCookie(CalendarController::COOKIE_MEMBER_SESSION);
        $this->assertTrue(!empty($memberSessionToken), 'Member session cookie must be emitted on login');

        // 4. GET /portal dengan sesi member -> Landing redirect ke mode Beramal
        $landingResp = $this->calendarController->handle(
            'GET',
            '/portal',
            [],
            [],
            [CalendarController::COOKIE_MEMBER_SESSION => $memberSessionToken]
        );
        $this->assertEquals(303, $landingResp->getStatusCode());
        $this->assertEquals('/kalender?mode=beramal', $landingResp->getHeader('Location'));

        // 5. GET /kalender?mode=bisnis dengan sesi member -> Menampilkan kalender bisnis 200
        $calResp = $this->calendarController->handle(
            'GET',
            '/kalender',
            ['mode' => 'bisnis', 'bulan' => '2026-10'],
            [],
            [CalendarController::COOKIE_MEMBER_SESSION => $memberSessionToken]
        );
        $this->assertEquals(200, $calResp->getStatusCode());
        $body = $calResp->getBody();
        $this->assertTrue(str_contains($body, 'Buka Usaha'), 'Page must contain Buka Usaha mode label');
        $this->assertTrue(str_contains($body, 'Budi Santoso'), 'Page must contain member name');
        $this->assertTrue(str_contains($body, 'Clash dan Ji Shen selalu menggugurkan'), 'Page must explain primary safety gates');
        $this->assertTrue(str_contains($body, 'Officer memengaruhi skor'), 'Page must explain Officer score policy');
        $this->assertTrue(str_contains($body, '/assets/djnordhawk-logo.png'), 'Logo must appear in the shared member layout');
        $this->assertTrue(str_contains($body, 'www.bazilifepath.com'), 'Website address must appear in the shared member layout');
        $this->assertTrue(str_contains($body, 'href="/arah-personal"'), 'Menu Arah Personal harus muncul di navigasi kiri');
        $this->assertTrue(!str_contains($body, 'class="personal-directions"'), 'Matriks arah personal tidak boleh memenuhi halaman kalender');

        $directionsResp = $this->calendarController->handle(
            'GET',
            '/arah-personal',
            [],
            [],
            [CalendarController::COOKIE_MEMBER_SESSION => $memberSessionToken]
        );
        $this->assertEquals(200, $directionsResp->getStatusCode());
        $directionsBody = $directionsResp->getBody();
        $this->assertTrue(str_contains($directionsBody, 'portal-nav-link active') && str_contains($directionsBody, 'href="/arah-personal"'), 'Menu Arah Personal harus aktif pada halamannya');
        $this->assertTrue(str_contains($directionsBody, 'class="personal-directions"'), 'Matriks arah personal harus muncul pada halaman khusus');
        $this->assertTrue(str_contains($directionsBody, 'Sheng Qi') && str_contains($directionsBody, 'Yong Shen') && str_contains($directionsBody, 'Gui Ren') && str_contains($directionsBody, 'Ji Shen'), 'Halaman arah harus memuat Ba Zhai, BaZi, dan pantangan');
    }

    public function testUnauthenticatedAccessRedirectsToLogin(): void
    {
        $resp = $this->calendarController->handle('GET', '/kalender');
        $this->assertEquals(303, $resp->getStatusCode());
        $this->assertEquals('/login', $resp->getHeader('Location'));
    }

    public function testPersonalDirectionsRequireExplicitEntitlement(): void
    {
        $memberId = 'member-no-directions';
        $username = 'tanpa.arah';
        $this->txManager->transactional(function (TransactionContext $ctx) use ($memberId, $username): void {
            $this->memberRepo->create($ctx, [
                'id' => $memberId,
                'username' => $username,
                'name' => 'Tanpa Arah Personal',
                'email' => 'tanpa.arah@example.com',
                'password_hash' => 'hash',
                'natal_day_pillar' => '甲子',
                'yong_shen' => ['fire'],
                'ji_shen' => ['water'],
                'sections' => ['hari_bisnis'],
                'active' => true,
            ]);
            $this->authIndex->registerSubject($ctx, $memberId, 'member', $username, 1, true);
        });
        $token = $this->txManager->transactional(fn(TransactionContext $ctx): string =>
            $this->sessionService->createMemberSession($ctx, $memberId, 1)
        );
        $cookies = [CalendarController::COOKIE_MEMBER_SESSION => $token];

        $calendar = $this->calendarController->handle('GET', '/kalender', ['mode' => 'bisnis'], [], $cookies);
        $this->assertEquals(200, $calendar->getStatusCode());
        $this->assertTrue(!str_contains($calendar->getBody(), 'href="/arah-personal"'));

        $directions = $this->calendarController->handle('GET', '/arah-personal', [], [], $cookies);
        $this->assertEquals(404, $directions->getStatusCode());
    }

    public function testAccessPeriodBlocksScheduledExpiredAndExistingSessions(): void
    {
        $password = 'AksesMember#123';
        $members = [
            'scheduled' => ['starts_on' => '2026-10-04', 'retention_months' => 6, 'expires_on' => '2027-04-04'],
            'expired' => ['starts_on' => '2026-04-03', 'retention_months' => 6, 'expires_on' => '2026-10-03'],
            'active' => ['starts_on' => '2026-04-04', 'retention_months' => 6, 'expires_on' => '2026-10-04'],
        ];

        $this->txManager->transactional(function (TransactionContext $ctx) use ($members, $password): void {
            foreach ($members as $label => $accessPeriod) {
                $memberId = 'member-period-' . $label;
                $username = 'period.' . $label;
                $this->memberRepo->create($ctx, [
                    'id' => $memberId,
                    'username' => $username,
                    'name' => ucfirst($label),
                    'email' => $label . '@example.com',
                    'password_hash' => password_hash($password, PASSWORD_BCRYPT),
                    'natal_day_pillar' => '甲子',
                    'yong_shen' => ['fire'],
                    'ji_shen' => ['water'],
                    'sections' => ['hari_bisnis'],
                    'active' => true,
                    'access_period' => $accessPeriod,
                ]);
                $this->authIndex->registerSubject($ctx, $memberId, 'member', $username, 1, true);
            }
        });

        foreach (['scheduled', 'expired'] as $label) {
            $loginPage = $this->calendarController->handle('GET', '/login');
            $csrf = $loginPage->getCookie(CalendarController::COOKIE_CSRF_NAME);
            $response = $this->calendarController->handle('POST', '/actions/member/login', [], [
                'csrf_token' => $csrf,
                'username' => 'period.' . $label,
                'password' => $password,
            ], [CalendarController::COOKIE_CSRF_NAME => $csrf]);
            $this->assertEquals(403, $response->getStatusCode());
        }

        $loginPage = $this->calendarController->handle('GET', '/login');
        $csrf = $loginPage->getCookie(CalendarController::COOKIE_CSRF_NAME);
        $login = $this->calendarController->handle('POST', '/actions/member/login', [], [
            'csrf_token' => $csrf,
            'username' => 'period.active',
            'password' => $password,
        ], [CalendarController::COOKIE_CSRF_NAME => $csrf]);
        $this->assertEquals(303, $login->getStatusCode());
        $sessionToken = $login->getCookie(CalendarController::COOKIE_MEMBER_SESSION);

        $this->clock->setUtc('2026-10-04T10:00:00Z');
        $afterExpiry = $this->calendarController->handle('GET', '/', [], [], [
            CalendarController::COOKIE_MEMBER_SESSION => $sessionToken,
        ]);
        $this->assertEquals(303, $afterExpiry->getStatusCode());
        $this->assertEquals('/login', $afterExpiry->getHeader('Location'));
    }

    public function testCalendarSummaryDisplaysAndExportsThreeMonthHorizon(): void
    {
        $memberId = 'member-summary-001';
        $username = 'ringkasan.tiga.bulan';
        $this->txManager->transactional(function (TransactionContext $ctx) use ($memberId, $username) {
            $this->memberRepo->create($ctx, [
                'id' => $memberId,
                'username' => $username,
                'name' => 'Ringkasan Tiga Bulan',
                'email' => 'ringkasan@example.com',
                'password_hash' => 'hash',
                'natal_day_pillar' => '甲子',
                'yong_shen' => ['fire'],
                'ji_shen' => ['water'],
                'verification' => ['status' => 'verified'],
                'sections' => ['hari_bisnis', 'beramal'],
                'active' => true,
            ]);
            $this->authIndex->registerSubject($ctx, $memberId, 'member', $username, 1, true);
        });

        $sessionToken = $this->txManager->transactional(function (TransactionContext $ctx) use ($memberId) {
            return $this->sessionService->createMemberSession($ctx, $memberId, 1);
        });
        $cookies = [CalendarController::COOKIE_MEMBER_SESSION => $sessionToken];

        $htmlResponse = $this->calendarController->handle(
            'GET',
            '/kalender/ringkasan',
            ['mode' => 'beramal'],
            [],
            $cookies
        );
        $this->assertEquals(200, $htmlResponse->getStatusCode());
        $html = $htmlResponse->getBody();
        $this->assertTrue(str_contains($html, 'Oktober 2026'));
        $this->assertTrue(str_contains($html, 'November 2026'));
        $this->assertTrue(str_contains($html, 'Desember 2026'));
        $this->assertTrue(str_contains($html, 'tanggal pilihan untuk 3 bulan'));

        $jsonResponse = $this->calendarController->handle(
            'GET',
            '/kalender/ringkasan',
            ['mode' => 'bisnis', 'format' => 'json'],
            [],
            $cookies
        );
        $this->assertEquals(200, $jsonResponse->getStatusCode());
        $payload = json_decode($jsonResponse->getBody(), true, 512, JSON_THROW_ON_ERROR);
        $this->assertEquals('2026-10', $payload['period']['start_month']);
        $this->assertEquals('2026-12', $payload['period']['end_month']);
        $this->assertEquals(3, count($payload['recommended_by_month']));
        $this->assertTrue(str_contains(
            $jsonResponse->getHeader('Content-Disposition'),
            'ringkasan-bisnis-3-bulan-2026-10-sd-2026-12.json'
        ));
        foreach (['operasi', 'diagnosa', 'renovasi_mulai', 'kontrak'] as $mode) {
            $query = ['mode' => $mode, 'format' => 'json'];
            if ($mode === 'renovasi_mulai') $query += ['door_direction' => 'north', 'renovation_area' => 'northeast'];
            $response = $this->calendarController->handle('GET', '/kalender/ringkasan', $query, [], $cookies);
            $this->assertEquals(200, $response->getStatusCode());
            $data = json_decode($response->getBody(), true, 512, JSON_THROW_ON_ERROR);
            $this->assertTrue(count($data['recommended_days']) > 0, 'Safe neutral dates should be exported');
            if ($mode === 'renovasi_mulai') $this->assertEquals(['door_direction' => 'north', 'renovation_area' => 'northeast'], $data['activity_context']);
            foreach ($data['recommended_days'] as $day) {
                $this->assertTrue(in_array($day['status'], ['Biasa', 'Bagus'], true));
                $branch = mb_substr($day['day_pillar'], 1, 1);
                $stem = mb_substr($day['day_pillar'], 0, 1);
                $this->assertTrue($branch !== '午', 'Natal 子 must never receive a 午 recommendation');
                $this->assertTrue(!in_array($stem, ['壬', '癸'], true), 'Ji water stem must never be exported');
                $this->assertTrue(is_int($day['score']) && $day['score'] >= 0 && $day['score'] <= 100);
            }
        }
        $invalidContext = $this->calendarController->handle('GET', '/kalender', ['mode' => 'renovasi_mulai', 'door_direction' => ['north']], [], $cookies);
        $this->assertEquals(400, $invalidContext->getStatusCode());
    }

    public function testFengShuiAnalysisDocumentUsesSamePrintablePage(): void
    {
        $memberId = 'member-fs-doc-001';
        $username = 'dokumen.fengshui';
        $this->txManager->transactional(function (TransactionContext $ctx) use ($memberId, $username) {
            $this->memberRepo->create($ctx, [
                'id' => $memberId,
                'username' => $username,
                'name' => 'Dokumen Feng Shui',
                'email' => 'fengshui@example.com',
                'password_hash' => 'hash',
                'natal_day_pillar' => '甲子',
                'yong_shen' => ['wood'],
                'ji_shen' => ['metal'],
                'ming_gua' => 1,
                'sections' => ['hari_bisnis', 'beramal', 'feng_shui_kerja'],
                'active' => true,
            ]);
            $this->authIndex->registerSubject($ctx, $memberId, 'member', $username, 1, true);
        });

        $sessionToken = $this->txManager->transactional(function (TransactionContext $ctx) use ($memberId) {
            return $this->sessionService->createMemberSession($ctx, $memberId, 1);
        });
        $cookies = [CalendarController::COOKIE_MEMBER_SESSION => $sessionToken];

        $documentsResp = $this->calendarController->handle('GET', '/dokumen', [], [], $cookies);
        $this->assertEquals(200, $documentsResp->getStatusCode());
        $documentsBody = $documentsResp->getBody();
        $this->assertTrue(str_contains($documentsBody, 'Analisa Feng Shui Kerja &amp; Lingkungan Fisik'));
        $this->assertTrue(str_contains($documentsBody, 'href="/dokumen/feng-shui-kerja"'));
        $this->assertTrue(str_contains($documentsBody, 'Kalender Amal 3 Bulan'));
        $this->assertTrue(str_contains($documentsBody, 'href="/kalender/ringkasan?mode=beramal"'));
        $this->assertTrue(str_contains($documentsBody, 'Kalender Buka Usaha 3 Bulan'));
        $this->assertTrue(str_contains($documentsBody, 'href="/kalender/ringkasan?mode=bisnis"'));

        $printableResp = $this->calendarController->handle('GET', '/dokumen/feng-shui-kerja', [], [], $cookies);
        $this->assertEquals(200, $printableResp->getStatusCode());
        $printableBody = $printableResp->getBody();
        $this->assertTrue(str_contains($printableBody, 'portal-nav-link active') && str_contains($printableBody, 'href="/dokumen"'));
        $this->assertTrue(str_contains($printableBody, 'data-print-page'));
        $this->assertTrue(str_contains($printableBody, 'Halaman 1'));
        $this->assertTrue(str_contains($printableBody, 'Nama profil: Dokumen Feng Shui'));
        $this->assertTrue(str_contains($printableBody, 'Halaman 2 / Guide'));
    }

    public function testHorizonOutOfRangeReturns403(): void
    {
        // Setup session
        $memberId = 'member-rt-002';
        $username = 'citra.kirana';
        $this->txManager->transactional(function (TransactionContext $ctx) use ($memberId, $username) {
            $this->memberRepo->create($ctx, [
                'id' => $memberId,
                'username' => $username,
                'name' => 'Citra Kirana',
                'email' => 'citra@example.com',
                'password_hash' => 'hash',
                'natal_day_pillar' => '甲子',
                'yong_shen' => ['fire'],
                'ji_shen' => ['water'],
                'sections' => ['hari_bisnis'],
                'active' => true,
            ]);
            $this->authIndex->registerSubject($ctx, $memberId, 'member', $username, 1, true);
        });

        $sessionToken = $this->txManager->transactional(function (TransactionContext $ctx) use ($memberId) {
            return $this->sessionService->createMemberSession($ctx, $memberId, 1);
        });

        // Bulan di luar horizon (2025-01)
        $resp = $this->calendarController->handle(
            'GET',
            '/kalender',
            ['bulan' => '2025-01'],
            [],
            [CalendarController::COOKIE_MEMBER_SESSION => $sessionToken]
        );

        $this->assertEquals(403, $resp->getStatusCode());
        $this->assertTrue(str_contains($resp->getBody(), '403 Akses Ditolak'), 'Must return 403 message');
    }

    public function testForbiddenModeReturns404(): void
    {
        $memberId = 'member-rt-003';
        $username = 'dani.pedrosa';
        $this->txManager->transactional(function (TransactionContext $ctx) use ($memberId, $username) {
            $this->memberRepo->create($ctx, [
                'id' => $memberId,
                'username' => $username,
                'name' => 'Dani Pedrosa',
                'email' => 'dani@example.com',
                'password_hash' => 'hash',
                'natal_day_pillar' => '甲子',
                'yong_shen' => ['fire'],
                'ji_shen' => ['water'],
                'sections' => ['hari_bisnis'], // Tidak punya section 'beramal'
                'active' => true,
            ]);
            $this->authIndex->registerSubject($ctx, $memberId, 'member', $username, 1, true);
        });

        $sessionToken = $this->txManager->transactional(function (TransactionContext $ctx) use ($memberId) {
            return $this->sessionService->createMemberSession($ctx, $memberId, 1);
        });

        // Mencoba akses mode beramal padahal tidak berhak
        $resp = $this->calendarController->handle(
            'GET',
            '/kalender',
            ['mode' => 'beramal'],
            [],
            [CalendarController::COOKIE_MEMBER_SESSION => $sessionToken]
        );

        $this->assertEquals(404, $resp->getStatusCode());
        $this->assertTrue(str_contains($resp->getBody(), '404 Mode Tidak Ditemukan'), 'Must return 404 error');
    }

    public function testCalendarSummaryForbiddenModeReturns404(): void
    {
        $memberId = 'member-rt-003b';
        $username = 'dani.pedrosa.summary';
        $this->txManager->transactional(function (TransactionContext $ctx) use ($memberId, $username) {
            $this->memberRepo->create($ctx, [
                'id' => $memberId,
                'username' => $username,
                'name' => 'Dani Summary',
                'email' => 'dani.summary@example.com',
                'password_hash' => 'hash',
                'natal_day_pillar' => '甲子',
                'yong_shen' => ['fire'],
                'ji_shen' => ['water'],
                'sections' => ['hari_bisnis'], // Tidak punya section 'beramal'
                'active' => true,
            ]);
            $this->authIndex->registerSubject($ctx, $memberId, 'member', $username, 1, true);
        });

        $sessionToken = $this->txManager->transactional(function (TransactionContext $ctx) use ($memberId) {
            return $this->sessionService->createMemberSession($ctx, $memberId, 1);
        });

        $resp = $this->calendarController->handle(
            'GET',
            '/kalender/ringkasan',
            ['mode' => 'beramal'],
            [],
            [CalendarController::COOKIE_MEMBER_SESSION => $sessionToken]
        );

        $this->assertEquals(404, $resp->getStatusCode());
        $this->assertTrue(str_contains($resp->getBody(), 'Mode Tidak Tersedia'));
        $this->assertTrue(str_contains($resp->getBody(), 'tidak aktif untuk akun Anda'));
    }


    public function testAdminPreviewCalendarAccess(): void
    {
        // 1. Buat admin
        $adminId = 'admin-rt-001';
        $this->txManager->transactional(function (TransactionContext $ctx) use ($adminId) {
            $this->adminRepo->create($ctx, [
                'id' => $adminId,
                'username' => 'owner.admin',
                'name' => 'DJ Nordhawk',
                'email' => 'owner@example.com',
                'role' => 'owner',
                'password_hash' => 'hash',
                'active' => true,
            ]);
            $this->authIndex->registerSubject($ctx, $adminId, 'admin', 'owner.admin', 1, true);
        });

        $adminToken = $this->txManager->transactional(function (TransactionContext $ctx) use ($adminId) {
            return $this->sessionService->createAdminSession($ctx, $adminId, 'owner', 1);
        });

        // 2. Buat member
        $memberId = 'member-rt-004';
        $this->txManager->transactional(function (TransactionContext $ctx) use ($memberId) {
            $this->memberRepo->create($ctx, [
                'id' => $memberId,
                'username' => 'elena.rodriguez',
                'name' => 'Elena Rodriguez',
                'email' => 'elena@example.com',
                'password_hash' => 'hash',
                'natal_day_pillar' => '甲子',
                'yong_shen' => ['fire'],
                'ji_shen' => ['water'],
                'sections' => ['hari_bisnis'],
                'active' => true,
            ]);
            $this->authIndex->registerSubject($ctx, $memberId, 'member', 'elena.rodriguez', 1, true);
        });

        // 3. Akses /kalender dengan cookie admin + query preview_member_id
        $resp = $this->calendarController->handle(
            'GET',
            '/kalender',
            ['preview_member_id' => $memberId, 'mode' => 'bisnis'],
            [],
            [CalendarController::COOKIE_ADMIN_SESSION => $adminToken]
        );

        $this->assertEquals(200, $resp->getStatusCode());
        $body = $resp->getBody();
        $this->assertTrue(str_contains($body, 'PRATINJAU ADMINISTRATOR'), 'Admin preview banner must be visible');
        $this->assertTrue(str_contains($body, 'Elena Rodriguez'), 'Must display target member name');
    }

    public function testMemberLogoutRevokesSession(): void
    {
        $memberId = 'member-rt-005';
        $username = 'fani.rahma';
        $this->txManager->transactional(function (TransactionContext $ctx) use ($memberId, $username) {
            $this->memberRepo->create($ctx, [
                'id' => $memberId,
                'username' => $username,
                'name' => 'Fani Rahma',
                'email' => 'fani@example.com',
                'password_hash' => 'hash',
                'natal_day_pillar' => '甲子',
                'yong_shen' => ['fire'],
                'ji_shen' => ['water'],
                'sections' => ['hari_bisnis'],
                'active' => true,
            ]);
            $this->authIndex->registerSubject($ctx, $memberId, 'member', $username, 1, true);
        });

        $sessionToken = $this->txManager->transactional(function (TransactionContext $ctx) use ($memberId) {
            return $this->sessionService->createMemberSession($ctx, $memberId, 1);
        });

        // Validasi sesi aktif
        $this->assertTrue($this->sessionService->validateSession($sessionToken, 'member') !== null);

        $missingCsrf = $this->calendarController->handle(
            'POST',
            '/actions/logout',
            [],
            [],
            [CalendarController::COOKIE_MEMBER_SESSION => $sessionToken]
        );
        $this->assertEquals(403, $missingCsrf->getStatusCode());
        $this->assertTrue(
            $this->sessionService->validateSession($sessionToken, 'member') !== null,
            'Logout tanpa CSRF tidak boleh merevoke sesi member'
        );

        // POST /actions/logout
        $resp = $this->calendarController->handle(
            'POST',
            '/actions/logout',
            [],
            ['csrf_token' => (new CsrfService((string)$this->config->get('OTP_HMAC_KEY')))->forSession($sessionToken, 'member')],
            [CalendarController::COOKIE_MEMBER_SESSION => $sessionToken]
        );

        $this->assertEquals(303, $resp->getStatusCode());
        $this->assertEquals('/login', $resp->getHeader('Location'));

        // Sesi sudah dibatalkan
        $this->assertTrue($this->sessionService->validateSession($sessionToken, 'member') === null);
    }
}
