<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Auth\SessionService;
use App\Content\ContentController;
use App\Content\ContentService;
use App\Content\HtmlSanitizer;
use App\Core\Config;
use App\Core\FrozenClock;
use App\Storage\AuthIndexRepository;
use App\Storage\FlockMutex;
use App\Storage\MemberRepository;
use App\Storage\TransactionContext;
use App\Storage\TransactionManager;
use RuntimeException;

final class ContentAccessTest
{
    private string $tempStorage;
    private FrozenClock $clock;
    private FlockMutex $mutex;
    private TransactionManager $txManager;
    private MemberRepository $memberRepo;
    private AuthIndexRepository $authIndex;
    private SessionService $sessionService;
    private HtmlSanitizer $sanitizer;
    private ContentService $contentService;
    private ContentController $contentController;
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
        $this->tempStorage = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'bazi_content_test_' . bin2hex(random_bytes(6));
        mkdir($this->tempStorage . '/locks', 0750, true);
        mkdir($this->tempStorage . '/subjects/members', 0750, true);
        mkdir($this->tempStorage . '/index', 0750, true);
        mkdir($this->tempStorage . '/transactions', 0750, true);
        mkdir($this->tempStorage . '/security/sessions', 0750, true);

        $this->clock = new FrozenClock('2026-10-03T10:00:00Z');
        $this->mutex = new FlockMutex($this->tempStorage . '/locks');
        $this->txManager = new TransactionManager($this->tempStorage, $this->mutex, $this->clock);
        $this->memberRepo = new MemberRepository($this->tempStorage, $this->clock);
        $this->authIndex = new AuthIndexRepository($this->tempStorage, $this->clock);
        $this->sessionService = new SessionService($this->tempStorage, $this->clock, $this->authIndex);

        $baseConfig = require dirname(__DIR__, 2) . '/app/config/app.php';
        $baseConfig['PRIVATE_STORAGE_ROOT'] = $this->tempStorage;
        $this->config = new Config($baseConfig);

        $this->sanitizer = new HtmlSanitizer();
        $registryPath = dirname(__DIR__, 2) . '/app/data/registry.json';
        $contentRootDir = dirname(__DIR__, 2) . '/app/content';
        $this->contentService = new ContentService($registryPath, $contentRootDir, $this->sanitizer);

        $this->contentController = new ContentController(
            $this->contentService,
            $this->memberRepo,
            $this->sessionService,
            $this->config,
            null,
            null,
            $this->clock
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

    public function testSanitizerCleansDangerousScriptsAndAttributes(): void
    {
        $dirtyHtml = <<<'HTML'
        <h2>Judul Remedy Sah</h2>
        <script>alert('pwned');</script>
        <p onclick="stealCookies()" style="color:red; position:fixed; top:0;">Paragraf Berbahaya</p>
        <img src="https://example.com/tracking.jpg" onerror="evil()" alt="Contoh">
        <img src="/assets/safe.jpg" alt="Lokal">
        <a href="http://example.com/insecure">HTTP</a>
        <a href="javascript:alert(1)">Klik saya</a>
        <a href="https://example.com/ok">Tautan Aman</a>
        <svg><text>SVG Text</text></svg>
        <iframe src="https://attacker-domain.invalid/malicious.html"></iframe>
HTML;

        $clean = $this->sanitizer->sanitize($dirtyHtml);

        // Pastikan script, svg, iframe asing dibersihkan
        $this->assertTrue(!str_contains($clean, '<script>'), 'Must not contain script tags');
        $this->assertTrue(!str_contains($clean, 'alert('), 'Must not contain alert calls');
        $this->assertTrue(!str_contains($clean, 'onclick'), 'Must not contain onclick attributes');
        $this->assertTrue(!str_contains($clean, 'onerror'), 'Must not contain onerror attributes');
        $this->assertTrue(!str_contains($clean, 'style='), 'Must not contain inline style attributes');
        $this->assertTrue(!str_contains($clean, 'javascript:'), 'Must not contain javascript: URLs');
        $this->assertTrue(!str_contains($clean, '<svg>'), 'Must not contain svg tags');
        $this->assertTrue(!str_contains($clean, 'attacker-domain.invalid'), 'Must not allow untrusted iframes');
        $this->assertTrue(!str_contains($clean, 'tracking.jpg'), 'Remote tracking image must be removed');
        $this->assertTrue(!str_contains($clean, 'http://example.com'), 'Plain HTTP URL must be removed');
        $this->assertTrue(str_contains($clean, 'src="/assets/safe.jpg"'), 'Self-hosted image must remain');

        // Pastikan elemen sah dipertahankan
        $this->assertTrue(str_contains($clean, '<h2>Judul Remedy Sah</h2>'), 'Must keep valid h2');
        $this->assertTrue(str_contains($clean, '<p>Paragraf Berbahaya</p>'), 'Must keep paragraph content without attributes');
        $this->assertTrue(str_contains($clean, 'rel="noopener noreferrer"'), 'Links must have rel noopener');
        $this->assertTrue($this->sanitizer->hasHeading($clean), 'Must detect heading properly');
    }

    public function testClickToLoadVideoTransformation(): void
    {
        $htmlWithIframe = <<<'HTML'
        <h2>Panduan Video</h2>
        <p>Tonton video berikut:</p>
        <iframe src="https://www.youtube.com/embed/dQw4w9WgXcQ" title="Video Usaha"></iframe>
HTML;

        $clean = $this->sanitizer->sanitize($htmlWithIframe);

        // Iframe harus digantikan komponen click-to-load
        $this->assertTrue(!str_contains($clean, '<iframe'), 'Must not directly render iframe on initial view');
        $this->assertTrue(str_contains($clean, 'class="click-to-load-video"'), 'Must have click-to-load wrapper');
        $this->assertTrue(str_contains($clean, 'data-video-src="https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ"'), 'Must normalize video to privacy-enhanced YouTube');
        $this->assertTrue(str_contains($clean, 'Muat &amp; Putar Video'), 'Must have load button');
        $this->assertTrue(str_contains($clean, 'class="btn primary btn-load-video"'), 'Generated load button must survive sanitization');
    }

    public function testMemberWithoutSectionRemedyBisnisReceives404(): void
    {
        // Member hanya punya section 'hari_bisnis', tidak punya 'remedy_bisnis'
        $memberId = 'member-cnt-001';
        $username = 'member.no.remedy';
        $this->txManager->transactional(function (TransactionContext $ctx) use ($memberId, $username) {
            $this->memberRepo->create($ctx, [
                'id' => $memberId,
                'username' => $username,
                'name' => 'Member Tanpa Remedy',
                'password_hash' => 'hash',
                'natal_day_pillar' => '甲子',
                'yong_shen' => ['metal'],
                'ji_shen' => ['fire'],
                'sections' => ['hari_bisnis'],
                'active' => true,
            ]);
            $this->authIndex->registerSubject($ctx, $memberId, 'member', $username, 1, true);
        });

        $sessionToken = $this->txManager->transactional(function (TransactionContext $ctx) use ($memberId) {
            return $this->sessionService->createMemberSession($ctx, $memberId, 1);
        });

        // Akses langsung ke URL /panduan/remedy_bisnis
        $resp = $this->contentController->handle(
            'GET',
            '/panduan/remedy_bisnis',
            [],
            [],
            [ContentController::COOKIE_MEMBER_SESSION => $sessionToken]
        );

        $this->assertEquals(404, $resp->getStatusCode());
        $this->assertTrue(str_contains($resp->getBody(), '404 Panduan Tidak Ditemukan'), 'Must return generic 404');
    }

    public function testMoonAromaRemediesRequireIndependentEntitlements(): void
    {
        $scenarios = [
            [
                'member_id' => 'member-aroma-rahu',
                'username' => 'aroma.rahu',
                'granted_key' => 'vedic_remedy_aromaterapi_moon_rahu',
                'granted_title' => 'Remedy Aromaterapi untuk Moon–Rahu',
                'denied' => [
                    ['key' => 'vedic_remedy_aromaterapi_moon_ketu', 'title' => 'Remedy Aromatherapy Moon–Ketu'],
                    ['key' => 'vedic_remedy_aromaterapi_moon_saturn', 'title' => 'Remedy Aromatherapy Moon–Saturn'],
                ],
            ],
            [
                'member_id' => 'member-aroma-ketu',
                'username' => 'aroma.ketu',
                'granted_key' => 'vedic_remedy_aromaterapi_moon_ketu',
                'granted_title' => 'Remedy Aromatherapy Moon–Ketu',
                'denied' => [
                    ['key' => 'vedic_remedy_aromaterapi_moon_rahu', 'title' => 'Remedy Aromaterapi untuk Moon–Rahu'],
                    ['key' => 'vedic_remedy_aromaterapi_moon_saturn', 'title' => 'Remedy Aromatherapy Moon–Saturn'],
                ],
            ],
            [
                'member_id' => 'member-aroma-saturn',
                'username' => 'aroma.saturn',
                'granted_key' => 'vedic_remedy_aromaterapi_moon_saturn',
                'granted_title' => 'Remedy Aromatherapy Moon–Saturn',
                'denied' => [
                    ['key' => 'vedic_remedy_aromaterapi_moon_rahu', 'title' => 'Remedy Aromaterapi untuk Moon–Rahu'],
                    ['key' => 'vedic_remedy_aromaterapi_moon_ketu', 'title' => 'Remedy Aromatherapy Moon–Ketu'],
                ],
            ],
        ];

        foreach ($scenarios as $scenario) {
            $this->txManager->transactional(function (TransactionContext $ctx) use ($scenario) {
                $this->memberRepo->create($ctx, [
                    'id' => $scenario['member_id'],
                    'username' => $scenario['username'],
                    'name' => 'Member Aroma',
                    'password_hash' => 'hash',
                    'natal_day_pillar' => '甲子',
                    'yong_shen' => ['metal'],
                    'ji_shen' => ['fire'],
                    'sections' => [$scenario['granted_key']],
                    'active' => true,
                ]);
                $this->authIndex->registerSubject(
                    $ctx,
                    $scenario['member_id'],
                    'member',
                    $scenario['username'],
                    1,
                    true
                );
            });

            $sessionToken = $this->txManager->transactional(
                fn(TransactionContext $ctx): string => $this->sessionService->createMemberSession(
                    $ctx,
                    $scenario['member_id'],
                    1
                )
            );
            $cookies = [ContentController::COOKIE_MEMBER_SESSION => $sessionToken];

            $index = $this->contentController->handle('GET', '/insight', [], [], $cookies);
            $this->assertEquals(200, $index->getStatusCode());
            $this->assertTrue(str_contains($index->getBody(), '<h2>Remedy Aroma Therapy</h2>'));
            $this->assertTrue(str_contains($index->getBody(), $scenario['granted_title']));
            foreach ($scenario['denied'] as $deniedSection) {
                $this->assertTrue(!str_contains($index->getBody(), $deniedSection['title']));
            }

            $allowed = $this->contentController->handle('GET', '/insight/' . $scenario['granted_key'], [], [], $cookies);
            $this->assertEquals(200, $allowed->getStatusCode());

            foreach ($scenario['denied'] as $deniedSection) {
                $denied = $this->contentController->handle('GET', '/insight/' . $deniedSection['key'], [], [], $cookies);
                $this->assertEquals(404, $denied->getStatusCode());
            }
        }
    }

    public function testSadeSathiArticlesRequireIndependentEntitlements(): void
    {
        $articles = [
            'vedic_sade_sathi_pengenalan' => 'Mengenal Sade Sathi',
            'vedic_sade_sathi_remedy' => 'Remedy Sade Sathi',
            'vedic_sade_sathi_vastu' => 'Vastu Decluttering untuk Sade Sathi',
            'vedic_sade_sathi_aromaterapi' => 'Aromaterapi untuk Sade Sathi',
        ];

        foreach ($articles as $grantedKey => $grantedTitle) {
            $memberId = 'member-sade-' . str_replace('vedic_sade_sathi_', '', $grantedKey);
            $username = str_replace('_', '.', $memberId);
            $this->txManager->transactional(function (TransactionContext $ctx) use ($memberId, $username, $grantedKey) {
                $this->memberRepo->create($ctx, [
                    'id' => $memberId,
                    'username' => $username,
                    'name' => 'Member Sade Sathi',
                    'password_hash' => 'hash',
                    'natal_day_pillar' => '甲子',
                    'yong_shen' => ['metal'],
                    'ji_shen' => ['fire'],
                    'sections' => [$grantedKey],
                    'active' => true,
                ]);
                $this->authIndex->registerSubject($ctx, $memberId, 'member', $username, 1, true);
            });

            $sessionToken = $this->txManager->transactional(
                fn(TransactionContext $ctx): string => $this->sessionService->createMemberSession($ctx, $memberId, 1)
            );
            $cookies = [ContentController::COOKIE_MEMBER_SESSION => $sessionToken];

            $index = $this->contentController->handle('GET', '/insight', [], [], $cookies);
            $this->assertEquals(200, $index->getStatusCode());
            $this->assertTrue(str_contains($index->getBody(), '<h2>Remedy Sade Sathi</h2>'));
            $this->assertTrue(str_contains($index->getBody(), '<h3>' . $grantedTitle . '</h3>'));

            foreach ($articles as $key => $title) {
                if ($key !== $grantedKey) {
                    $this->assertTrue(!str_contains($index->getBody(), '<h3>' . $title . '</h3>'));
                }
                $detail = $this->contentController->handle('GET', '/insight/' . $key, [], [], $cookies);
                $this->assertEquals($key === $grantedKey ? 200 : 404, $detail->getStatusCode());
                if ($key === $grantedKey) {
                    $this->assertTrue(str_contains($detail->getBody(), 'data-print-page'), $key . ' insight must offer print/PDF action');
                    $panduan = $this->contentController->handle('GET', '/panduan/' . $key, [], [], $cookies);
                    $this->assertEquals(200, $panduan->getStatusCode());
                    $this->assertTrue(!str_contains($panduan->getBody(), 'data-print-page'), $key . ' guide must not expose the insight print action');
                }
            }
        }
    }

    public function testMemberWithSectionCanAccessContent(): void
    {
        // Member memiliki hak 'remedy_bisnis'
        $memberId = 'member-cnt-002';
        $username = 'member.with.remedy';
        $this->txManager->transactional(function (TransactionContext $ctx) use ($memberId, $username) {
            $this->memberRepo->create($ctx, [
                'id' => $memberId,
                'username' => $username,
                'name' => 'Member Berhak Remedy',
                'password_hash' => 'hash',
                'natal_day_pillar' => '甲子',
                'yong_shen' => ['metal'],
                'ji_shen' => ['fire'],
                'sections' => ['hari_bisnis', 'remedy_bisnis', 'fangsheng'],
                'active' => true,
            ]);
            $this->authIndex->registerSubject($ctx, $memberId, 'member', $username, 1, true);
        });

        $sessionToken = $this->txManager->transactional(function (TransactionContext $ctx) use ($memberId) {
            return $this->sessionService->createMemberSession($ctx, $memberId, 1);
        });

        $resp = $this->contentController->handle(
            'GET',
            '/panduan/remedy_bisnis',
            [],
            [],
            [ContentController::COOKIE_MEMBER_SESSION => $sessionToken]
        );

        $this->assertEquals(200, $resp->getStatusCode());
        $body = $resp->getBody();
        $this->assertTrue(str_contains($body, 'Remedy &amp; Penyelarasan Buka Bisnis') || str_contains($body, 'Remedy & Penyelarasan Buka Bisnis'), 'Must render remedy title');
        $this->assertTrue(str_contains($body, 'Penataan Arah dan Aliran Qi'), 'Must render article content');
        $this->assertTrue(str_contains($body, 'click-to-load-video'), 'Must contain click-to-load video wrapper');

        $fangshengInsight = $this->contentController->handle(
            'GET',
            '/insight/fangsheng',
            [],
            [],
            [ContentController::COOKIE_MEMBER_SESSION => $sessionToken]
        );
        $this->assertEquals(200, $fangshengInsight->getStatusCode());
        $this->assertTrue(str_contains($fangshengInsight->getBody(), 'data-print-page'), 'Fangsheng insight must offer print/PDF action');

        $fangshengPanduan = $this->contentController->handle(
            'GET',
            '/panduan/fangsheng',
            [],
            [],
            [ContentController::COOKIE_MEMBER_SESSION => $sessionToken]
        );
        $this->assertEquals(200, $fangshengPanduan->getStatusCode());
        $this->assertTrue(!str_contains($fangshengPanduan->getBody(), 'data-print-page'), 'Fangsheng guide must not expose the insight print action');
    }

    public function testPathTraversalAttemptBlocked(): void
    {
        $memberId = 'member-cnt-003';
        $username = 'traversal.user';
        $this->txManager->transactional(function (TransactionContext $ctx) use ($memberId, $username) {
            $this->memberRepo->create($ctx, [
                'id' => $memberId,
                'username' => $username,
                'name' => 'Traversal User',
                'password_hash' => 'hash',
                'natal_day_pillar' => '甲子',
                'yong_shen' => ['metal'],
                'ji_shen' => ['fire'],
                'sections' => ['hari_bisnis'],
                'active' => true,
            ]);
            $this->authIndex->registerSubject($ctx, $memberId, 'member', $username, 1, true);
        });

        $sessionToken = $this->txManager->transactional(function (TransactionContext $ctx) use ($memberId) {
            return $this->sessionService->createMemberSession($ctx, $memberId, 1);
        });

        // Mencoba path traversal
        $resp = $this->contentController->handle(
            'GET',
            '/panduan/..%2f..%2fetc%2fpasswd',
            [],
            [],
            [ContentController::COOKIE_MEMBER_SESSION => $sessionToken]
        );

        $this->assertEquals(404, $resp->getStatusCode());
    }

    public function testEntitlementsPollingApi(): void
    {
        $memberId = 'member-cnt-004';
        $username = 'poll.user';
        $this->txManager->transactional(function (TransactionContext $ctx) use ($memberId, $username) {
            $this->memberRepo->create($ctx, [
                'id' => $memberId,
                'username' => $username,
                'name' => 'Polling User',
                'password_hash' => 'hash',
                'natal_day_pillar' => '甲子',
                'yong_shen' => ['metal'],
                'ji_shen' => ['fire'],
                'sections' => ['hari_bisnis', 'tian_yi'],
                'active' => true,
            ]);
            $this->authIndex->registerSubject($ctx, $memberId, 'member', $username, 1, true);
        });

        $sessionToken = $this->txManager->transactional(function (TransactionContext $ctx) use ($memberId) {
            return $this->sessionService->createMemberSession($ctx, $memberId, 1);
        });

        // 1. GET /api/me/entitlements dengan sesi valid
        $resp = $this->contentController->handle(
            'GET',
            '/api/me/entitlements',
            [],
            [],
            [ContentController::COOKIE_MEMBER_SESSION => $sessionToken]
        );

        $this->assertEquals(200, $resp->getStatusCode());
        $data = json_decode($resp->getBody(), true);
        $this->assertTrue(is_array($data), 'Must return valid JSON');
        $this->assertEquals(true, $data['active']);
        $this->assertTrue(in_array('tian_yi', $data['sections'], true), 'Sections must contain tian_yi');

        // 2. GET /api/me/entitlements tanpa sesi -> 401
        $unauthResp = $this->contentController->handle('GET', '/api/me/entitlements');
        $this->assertEquals(401, $unauthResp->getStatusCode());
    }

    public function testExpiredMemberSessionCannotAccessContentOrEntitlements(): void
    {
        $memberId = 'member-cnt-expired';
        $username = 'expired.content';
        $this->txManager->transactional(function (TransactionContext $ctx) use ($memberId, $username): void {
            $this->memberRepo->create($ctx, [
                'id' => $memberId,
                'username' => $username,
                'name' => 'Expired Content',
                'password_hash' => 'hash',
                'natal_day_pillar' => '甲子',
                'yong_shen' => ['metal'],
                'ji_shen' => ['fire'],
                'sections' => ['remedy_bisnis'],
                'active' => true,
                'access_period' => [
                    'starts_on' => '2026-04-03',
                    'retention_months' => 6,
                    'expires_on' => '2026-10-03',
                ],
            ]);
            $this->authIndex->registerSubject($ctx, $memberId, 'member', $username, 1, true);
        });
        $token = $this->txManager->transactional(fn(TransactionContext $ctx): string =>
            $this->sessionService->createMemberSession($ctx, $memberId, 1)
        );
        $cookies = [ContentController::COOKIE_MEMBER_SESSION => $token];

        $detail = $this->contentController->handle('GET', '/panduan/remedy_bisnis', [], [], $cookies);
        $this->assertEquals(303, $detail->getStatusCode());
        $this->assertEquals('/login', $detail->getHeader('Location'));

        $entitlements = $this->contentController->handle('GET', '/api/me/entitlements', [], [], $cookies);
        $this->assertEquals(401, $entitlements->getStatusCode());
    }

    public function testPanduanIndexAndEmptyState(): void
    {
        // 1. Member dengan section panduan
        $memberId = 'member-cnt-005';
        $username = 'index.user';
        $this->txManager->transactional(function (TransactionContext $ctx) use ($memberId, $username) {
            $this->memberRepo->create($ctx, [
                'id' => $memberId,
                'username' => $username,
                'name' => 'Index User',
                'password_hash' => 'hash',
                'natal_day_pillar' => '甲子',
                'yong_shen' => ['metal'],
                'ji_shen' => ['fire'],
                'sections' => ['hari_bisnis', 'vedic_jupiter', 'vedic_aromaterapi', 'vedic_remedy_aromaterapi_moon_rahu', 'vedic_remedy_aromaterapi_moon_ketu', 'vedic_remedy_aromaterapi_moon_saturn', 'cara_berdoa', 'saat_terbaik_berdoa', 'ruang_ibadah', 'waktu_terbaik_berdoa', 'puasa_apit_weton'],
                'active' => true,
            ]);
            $this->authIndex->registerSubject($ctx, $memberId, 'member', $username, 1, true);
        });

        $sessionToken = $this->txManager->transactional(function (TransactionContext $ctx) use ($memberId) {
            return $this->sessionService->createMemberSession($ctx, $memberId, 1);
        });

        $resp = $this->contentController->handle(
            'GET',
            '/panduan',
            [],
            [],
            [ContentController::COOKIE_MEMBER_SESSION => $sessionToken]
        );

        $this->assertEquals(200, $resp->getStatusCode());
        $body = $resp->getBody();
        $this->assertTrue(str_contains($body, 'Penyelarasan Guru (Jupiter)'), 'Must list Jupiter section');
        $this->assertTrue(str_contains($body, '<h2>Remedy Aroma Therapy</h2>'), 'Must render a dedicated aroma remedy group');
        $this->assertTrue(str_contains($body, 'Remedy Aromaterapi untuk Moon–Rahu'), 'Must list Moon–Rahu in the aroma remedy group');
        $this->assertTrue(str_contains($body, 'Remedy Aromatherapy Moon–Ketu'), 'Must list Moon–Ketu in the aroma remedy group');
        $this->assertTrue(str_contains($body, 'Remedy Aromatherapy Moon–Saturn'), 'Must list Moon–Saturn in the aroma remedy group');
        $this->assertTrue(str_contains($body, 'Cara Berdoa: Langit, Manusia, Bumi'), 'Must list prayer insight section');
        $this->assertTrue(str_contains($body, 'Panduan Membuat Ruang Ibadah, Ruang Meditasi, atau Altar'), 'Must list member-only room article');
        $this->assertTrue(str_contains($body, 'Waktu Terbaik untuk Berdoa'), 'Must list member-only prayer time article');
        $this->assertTrue(str_contains($body, 'Tata Cara Puasa Apit Weton'), 'Must list apit weton fasting insight section');
        // Tidak memuat section yang tidak berhak
        $this->assertTrue(!str_contains($body, 'Fangsheng: Melepas Burung'), 'Must not list Fangsheng since unentitled');

        foreach (['vedic_aromaterapi', 'vedic_remedy_aromaterapi_moon_rahu', 'vedic_remedy_aromaterapi_moon_ketu', 'vedic_remedy_aromaterapi_moon_saturn'] as $aromatherapyKey) {
            $insight = $this->contentController->handle(
                'GET', '/insight/' . $aromatherapyKey, [], [], [ContentController::COOKIE_MEMBER_SESSION => $sessionToken]
            );
            $this->assertEquals(200, $insight->getStatusCode());
            $this->assertTrue(str_contains($insight->getBody(), 'data-print-page'), $aromatherapyKey . ' insight must offer print/PDF action');

            $panduan = $this->contentController->handle(
                'GET', '/panduan/' . $aromatherapyKey, [], [], [ContentController::COOKIE_MEMBER_SESSION => $sessionToken]
            );
            $this->assertEquals(200, $panduan->getStatusCode());
            $this->assertTrue(!str_contains($panduan->getBody(), 'data-print-page'), $aromatherapyKey . ' guide must not expose the insight print action');
        }

        $detailResp = $this->contentController->handle(
            'GET',
            '/insight/cara_berdoa',
            [],
            [],
            [ContentController::COOKIE_MEMBER_SESSION => $sessionToken]
        );
        $this->assertEquals(200, $detailResp->getStatusCode());
        $this->assertTrue(str_contains($detailResp->getBody(), 'Tian - Di - Ren'), 'Must render prayer insight content');
        $this->assertTrue(str_contains($detailResp->getBody(), 'data-print-page'), 'Prayer insight must offer print/PDF action');

        $bestPrayerTimeResp = $this->contentController->handle(
            'GET',
            '/insight/saat_terbaik_berdoa',
            [],
            [],
            [ContentController::COOKIE_MEMBER_SESSION => $sessionToken]
        );
        $this->assertEquals(200, $bestPrayerTimeResp->getStatusCode());
        $this->assertTrue(str_contains($bestPrayerTimeResp->getBody(), 'data-print-page'), 'Best prayer time insight must offer print/PDF action');

        foreach (['ruang_ibadah' => 'Timur Laut', 'waktu_terbaik_berdoa' => 'Brahma Muhurta'] as $key => $expectedText) {
            $privateRoute = '/insight/' . $key;
            $guestResponse = $this->contentController->handle('GET', $privateRoute);
            $this->assertEquals(303, $guestResponse->getStatusCode(), 'Guest must be redirected from private article');
            $this->assertEquals('/login', $guestResponse->getHeader('Location'));

            $memberResponse = $this->contentController->handle(
                'GET', $privateRoute, [], [], [ContentController::COOKIE_MEMBER_SESSION => $sessionToken]
            );
            $this->assertEquals(200, $memberResponse->getStatusCode());
            $this->assertTrue(str_contains($memberResponse->getBody(), $expectedText), 'Authorized member must see private article');
            if ($key === 'ruang_ibadah') {
                $this->assertTrue(str_contains($memberResponse->getBody(), 'data-print-page'), 'ruang_ibadah insight must offer print/PDF action');
                $guideResponse = $this->contentController->handle(
                    'GET', '/panduan/ruang_ibadah', [], [], [ContentController::COOKIE_MEMBER_SESSION => $sessionToken]
                );
                $this->assertEquals(200, $guideResponse->getStatusCode());
                $this->assertTrue(!str_contains($guideResponse->getBody(), 'data-print-page'), 'ruang_ibadah guide must not expose the insight print action');
            }
        }

        foreach ([
            '/insight-media/ruang_ibadah/hero' => 'image/png',
            '/insight-media/ruang_ibadah/denah' => 'image/svg+xml',
            '/insight-media/ruang_ibadah/altar' => 'image/svg+xml',
            '/insight-media/ruang_ibadah/altar-isometrik' => 'image/png',
            '/insight-media/ruang_ibadah/altar-arah' => 'image/svg+xml',
            '/insight-media/waktu_terbaik_berdoa/hero' => 'image/png',
        ] as $mediaPath => $mime) {
            $guestMedia = $this->contentController->handle('GET', $mediaPath);
            $this->assertEquals(303, $guestMedia->getStatusCode(), 'Guest image access must redirect to login');
            $memberMedia = $this->contentController->handle(
                'GET', $mediaPath, [], [], [ContentController::COOKIE_MEMBER_SESSION => $sessionToken]
            );
            $this->assertEquals(200, $memberMedia->getStatusCode(), 'Granted member must access article image');
            $this->assertEquals($mime, $memberMedia->getHeader('Content-Type'));
            $this->assertTrue(strlen($memberMedia->getBody()) > 100, 'Article image must contain data');
        }

        $fastingResp = $this->contentController->handle(
            'GET',
            '/insight/puasa_apit_weton',
            [],
            [],
            [ContentController::COOKIE_MEMBER_SESSION => $sessionToken]
        );
        $this->assertEquals(200, $fastingResp->getStatusCode());
        $this->assertTrue(str_contains($fastingResp->getBody(), 'Puasa Ngalong'), 'Must render apit weton fasting content');
        $this->assertTrue(!str_contains($fastingResp->getBody(), 'data-print-page'), 'Other insights must not inherit the prayer PDF action');

        // 2. Member tanpa section panduan apapun (hanya kalender)
        $memberId2 = 'member-cnt-006';
        $username2 = 'empty.user';
        $this->txManager->transactional(function (TransactionContext $ctx) use ($memberId2, $username2) {
            $this->memberRepo->create($ctx, [
                'id' => $memberId2,
                'username' => $username2,
                'name' => 'Empty User',
                'password_hash' => 'hash',
                'natal_day_pillar' => '甲子',
                'yong_shen' => ['metal'],
                'ji_shen' => ['fire'],
                'sections' => ['hari_bisnis'], // tidak ada section content
                'active' => true,
            ]);
            $this->authIndex->registerSubject($ctx, $memberId2, 'member', $username2, 1, true);
        });

        $sessionToken2 = $this->txManager->transactional(function (TransactionContext $ctx) use ($memberId2) {
            return $this->sessionService->createMemberSession($ctx, $memberId2, 1);
        });

        $emptyResp = $this->contentController->handle(
            'GET',
            '/panduan',
            [],
            [],
            [ContentController::COOKIE_MEMBER_SESSION => $sessionToken2]
        );

        $this->assertEquals(200, $emptyResp->getStatusCode());
        $this->assertTrue(str_contains($emptyResp->getBody(), 'Panduan untuk Akun Anda Belum Diaktifkan'), 'Must show SCR-08 empty state');
        foreach (['ruang_ibadah', 'waktu_terbaik_berdoa'] as $key) {
            $denied = $this->contentController->handle(
                'GET', '/insight/' . $key, [], [], [ContentController::COOKIE_MEMBER_SESSION => $sessionToken2]
            );
            $this->assertEquals(404, $denied->getStatusCode(), 'Member without article entitlement must be denied');
        }
        $deniedImage = $this->contentController->handle(
            'GET', '/insight-media/ruang_ibadah/denah', [], [], [ContentController::COOKIE_MEMBER_SESSION => $sessionToken2]
        );
        $this->assertEquals(404, $deniedImage->getStatusCode(), 'Member without article entitlement must not access image');
    }
}
