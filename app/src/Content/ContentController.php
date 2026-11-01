<?php

declare(strict_types=1);

namespace App\Content;

use App\Auth\MemberAccessPeriod;
use App\Auth\SessionService;
use App\Core\ClockInterface;
use App\Core\Config;
use App\Core\SystemClock;
use App\FengShui\FengShuiWorkService;
use App\Http\Response;
use App\Security\CsrfService;
use App\Storage\MemberRepository;
use Throwable;

final class ContentController
{
    private ContentService $contentService;
    private MemberRepository $memberRepo;
    private SessionService $sessionService;
    private Config $config;
    private FengShuiWorkService $fengShuiService;
    private CsrfService $csrf;
    private ClockInterface $clock;
    /** @var array<string,string> */
    private array $requestCookies = [];
    private string $viewsDir;

    public const COOKIE_MEMBER_SESSION = 'blp_member_sess';
    public const COOKIE_ADMIN_SESSION = 'blp_admin_sess';
    public const COOKIE_CSRF_NAME = 'blp_csrf_token';

    public function __construct(
        ContentService $contentService,
        MemberRepository $memberRepo,
        SessionService $sessionService,
        Config $config,
        ?FengShuiWorkService $fengShuiService = null,
        ?CsrfService $csrf = null,
        ?ClockInterface $clock = null
    ) {
        $this->contentService = $contentService;
        $this->memberRepo = $memberRepo;
        $this->sessionService = $sessionService;
        $this->config = $config;
        $this->fengShuiService = $fengShuiService ?? new FengShuiWorkService();
        $this->csrf = $csrf ?? new CsrfService((string)$config->get('OTP_HMAC_KEY'));
        $this->clock = $clock ?? new SystemClock();
        $this->viewsDir = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'views' . DIRECTORY_SEPARATOR . 'member';
    }

    /**
     * Dispatcher utama untuk seluruh rute panduan dan polling izin member.
     */
    public function handle(
        string $method,
        string $uri,
        array $query = [],
        array $body = [],
        array $cookies = []
    ): Response {
        $this->requestCookies = $cookies;
        $path = parse_url($uri, PHP_URL_PATH) ?: '/';
        $path = rtrim($path, '/');

        // 1. Polling API Live Revocation: GET /api/me/entitlements
        if ($path === '/api/me/entitlements' && $method === 'GET') {
            return $this->handleEntitlementsApi($cookies);
        }

        // 2. Index Panduan: GET /panduan
        if ($path === '/panduan' && $method === 'GET') {
            return $this->showPanduanIndex($query, $cookies, '/panduan');
        }

        // Alias produk: modul panduan tampil sebagai Insight di portal klien.
        if ($path === '/insight' && $method === 'GET') {
            return $this->showPanduanIndex($query, $cookies, '/insight');
        }

        if (str_starts_with($path, '/insight-media/') && $method === 'GET') {
            return $this->showPrivateIllustration($path, $cookies);
        }

        // 3. Detail Artikel Panduan: GET /panduan/{section_key}
        if (str_starts_with($path, '/panduan/') && $method === 'GET') {
            $sectionKey = substr($path, strlen('/panduan/'));
            return $this->showPanduanDetail($sectionKey, $query, $cookies, '/panduan');
        }

        if (str_starts_with($path, '/insight/') && $method === 'GET') {
            $sectionKey = substr($path, strlen('/insight/'));
            return $this->showPanduanDetail($sectionKey, $query, $cookies, '/insight');
        }

        return Response::html("<h1>404 Halaman Tidak Ditemukan</h1><p>Halaman panduan yang Anda tuju tidak tersedia.</p><a href='/panduan'>Kembali ke Panduan</a>", 404);
    }

    /** Images live outside public_html and use the same login + section grant as their article. */
    private function showPrivateIllustration(string $path, array $cookies): Response
    {
        $assets = [
            '/insight-media/ruang_ibadah/hero' => ['ruang_ibadah', 'ruang-ibadah.png', 'image/png'],
            '/insight-media/ruang_ibadah/denah' => ['ruang_ibadah', 'denah-ruang-ibadah.svg', 'image/svg+xml'],
            '/insight-media/ruang_ibadah/altar' => ['ruang_ibadah', 'altar-tionghoa-denah-2d.svg', 'image/svg+xml'],
            '/insight-media/ruang_ibadah/altar-isometrik' => ['ruang_ibadah', 'altar-tionghoa-isometrik.png', 'image/png'],
            '/insight-media/ruang_ibadah/altar-arah' => ['ruang_ibadah', 'altar-tionghoa-isometrik-arah.svg', 'image/svg+xml'],
            '/insight-media/waktu_terbaik_berdoa/hero' => ['waktu_terbaik_berdoa', 'waktu-berdoa.png', 'image/png'],
        ];
        if (!isset($assets[$path])) {
            return Response::html('Tidak ditemukan.', 404);
        }
        $session = $this->resolveMemberSession($cookies);
        if (!$session) {
            return Response::redirect('/login', 303);
        }
        $member = $this->memberRepo->findById($session['subject_id']);
        [$sectionKey, $fileName, $mimeType] = $assets[$path];
        $section = $this->contentService->findSection($sectionKey);
        if (!$member || empty($member['active']) || !$section || empty($section['active'])
            || !in_array($sectionKey, $member['sections'] ?? [], true)) {
            return Response::html('Tidak ditemukan.', 404);
        }
        $assetPath = dirname(__DIR__, 2) . '/content/filosofi/images/' . $fileName;
        $bytes = @file_get_contents($assetPath);
        if ($bytes === false) {
            return Response::html('Tidak ditemukan.', 404);
        }
        return Response::html($bytes)->withHeader('Content-Type', $mimeType);
    }

    /**
     * Menampilkan daftar modul panduan yang diizinkan untuk member (SCR-06).
     */
    private function showPanduanIndex(array $query, array $cookies, string $routeBase): Response
    {
        $previewData = $this->resolveAdminPreview($query, $cookies);
        $member = null;
        $previewBanner = null;

        if ($previewData) {
            $member = $previewData['member'];
            $previewBanner = "Mode Pratinjau Member: " . ($member['identity']['name'] ?? '') . " (" . ($member['username_normalized'] ?? '') . ")";
        } else {
            $session = $this->resolveMemberSession($cookies);
            if (!$session) {
                return Response::redirect('/login', 303);
            }

            $member = $this->memberRepo->findById($session['subject_id']);
            if (!$member || empty($member['active'])) {
                return Response::redirect('/login', 303);
            }
        }

        $groupedSections = $this->contentService->getGroupedContentSections($member);

        $html = $this->renderView('panduan_index.php', [
            'title' => $routeBase === '/insight' ? 'Insight' : 'Panduan Saya',
            'activeNav' => $routeBase === '/insight' ? 'insight' : 'panduan',
            'currentMember' => $member,
            'groupedSections' => $groupedSections,
            'previewBanner' => $previewBanner,
            'routeBase' => $routeBase,
            'csrfToken' => $this->getCsrfToken(),
        ]);

        return Response::html($html);
    }

    /**
     * Menampilkan isi artikel panduan yang diizinkan untuk member.
     */
    private function showPanduanDetail(string $sectionKey, array $query, array $cookies, string $routeBase): Response
    {
        // Validasi karakter aman pada sectionKey
        if (!preg_match('/^[a-zA-Z0-9_.-]+$/', $sectionKey)) {
            return Response::html("<h1>404 Panduan Tidak Ditemukan</h1><p>Panduan yang diminta tidak tersedia.</p><a href='/panduan'>Kembali</a>", 404);
        }

        $previewData = $this->resolveAdminPreview($query, $cookies);
        $member = null;
        $previewBanner = null;

        if ($previewData) {
            $member = $previewData['member'];
            $previewBanner = "Mode Pratinjau Member: " . ($member['identity']['name'] ?? '') . " (" . ($member['username_normalized'] ?? '') . ")";
        } else {
            $session = $this->resolveMemberSession($cookies);
            if (!$session) {
                return Response::redirect('/login', 303);
            }

            $member = $this->memberRepo->findById($session['subject_id']);
            if (!$member || empty($member['active'])) {
                return Response::redirect('/login', 303);
            }
        }

        // Validasi section terdaftar dan aktif
        $section = $this->contentService->findSection($sectionKey);
        if (!$section || empty($section['active'])) {
            return Response::html("<h1>404 Panduan Tidak Ditemukan</h1><p>Panduan yang diminta tidak tersedia.</p><a href='/panduan'>Kembali</a>", 404);
        }

        // Entitlement guard: jika member tidak memiliki section ini -> 404 generik
        $memberSections = $member['sections'] ?? [];
        if (!in_array($sectionKey, $memberSections, true)) {
            return Response::html("<h1>404 Panduan Tidak Ditemukan</h1><p>Panduan ini tidak tersedia untuk akun Anda.</p><a href='/panduan'>Kembali ke Panduan Saya</a>", 404);
        }

        // Jika section adalah computed (dinamis)
        if (($section['type'] ?? '') === 'computed') {
            if (($section['renderer'] ?? '') === 'feng_shui_kerja') {
                $dto = $this->fengShuiService->buildForMember($member);
                $html = $this->renderView('feng_shui_kerja.php', [
                    'title' => $section['title'] . ($routeBase === '/insight' ? ' - Insight' : ' - Panduan Saya'),
                    'activeNav' => $routeBase === '/insight' ? 'insight' : 'panduan',
                    'currentMember' => $member,
                    'section' => $section,
                    'dto' => $dto,
                    'previewBanner' => $previewBanner,
                    'routeBase' => $routeBase,
                    'csrfToken' => $this->getCsrfToken(),
                ]);
                return Response::html($html);
            }
            return Response::html("<h1>404 Panduan Tidak Ditemukan</h1><p>Renderer panduan belum tersedia.</p><a href='/panduan'>Kembali</a>", 404);
        }

        // Muat isi konten melalui ContentService (akan memeriksa entitlement)
        try {
            $contentData = $this->contentService->loadSectionContent($member, $sectionKey);
        } catch (Throwable) {
            return Response::html("<h1>404 Panduan Tidak Ditemukan</h1><p>Panduan yang diminta tidak tersedia.</p><a href='/panduan'>Kembali</a>", 404);
        }

        if ($contentData === null) {
            // Entitlement guard: jika member tidak memiliki section ini -> 404 generik
            return Response::html("<h1>404 Panduan Tidak Ditemukan</h1><p>Panduan ini tidak tersedia untuk akun Anda.</p><a href='/panduan'>Kembali ke Panduan Saya</a>", 404);
        }

        $html = $this->renderView('panduan_detail.php', [
            'title' => $contentData['title'] . ($routeBase === '/insight' ? ' - Insight' : ' - Panduan Saya'),
            'activeNav' => $routeBase === '/insight' ? 'insight' : 'panduan',
            'currentMember' => $member,
            'contentData' => $contentData,
            'previewBanner' => $previewBanner,
            'routeBase' => $routeBase,
            'csrfToken' => $this->getCsrfToken(),
        ]);

        return Response::html($html);
    }

    /**
     * Endpoint API JSON untuk Live Revocation Polling.
     */
    private function handleEntitlementsApi(array $cookies): Response
    {
        $session = $this->resolveMemberSession($cookies);
        if (!$session) {
            return Response::json(['error' => 'UNAUTHENTICATED'], 401);
        }

        $member = $this->memberRepo->findById($session['subject_id']);
        if (!$member || empty($member['active'])) {
            return Response::json(['error' => 'INACTIVE_OR_REVOKED'], 401);
        }

        return Response::json([
            'active' => true,
            'auth_version' => (int)($member['auth_version'] ?? 1),
            'sections' => array_values($member['sections'] ?? []),
        ]);
    }

    private function resolveMemberSession(array $cookies): ?array
    {
        $rawToken = $cookies[self::COOKIE_MEMBER_SESSION] ?? null;
        if (!$rawToken) {
            return null;
        }

        $session = $this->sessionService->validateSession($rawToken, SessionService::PRINCIPAL_MEMBER);
        if (!$session) {
            return null;
        }

        $member = $this->memberRepo->findById((string)$session['subject_id']);
        if (!$member || empty($member['active']) || !MemberAccessPeriod::canLogin($member, $this->clock->localDate())) {
            return null;
        }

        return $session;
    }

    private function getCsrfToken(): string
    {
        $rawMember = (string)($this->requestCookies[self::COOKIE_MEMBER_SESSION] ?? '');
        if ($rawMember !== '') {
            return $this->csrf->forSession($rawMember, 'member');
        }
        $rawAdmin = (string)($this->requestCookies[self::COOKIE_ADMIN_SESSION] ?? '');
        return $rawAdmin !== '' ? $this->csrf->forSession($rawAdmin, 'admin') : '';
    }

    private function resolveAdminPreview(array $query, array $cookies): ?array
    {
        $previewMemberId = $query['preview_member_id'] ?? null;
        if (!$previewMemberId) {
            return null;
        }

        $rawAdminToken = $cookies[self::COOKIE_ADMIN_SESSION] ?? null;
        if (!$rawAdminToken) {
            return null;
        }

        $adminSession = $this->sessionService->validateSession($rawAdminToken, SessionService::PRINCIPAL_ADMIN);
        if (!$adminSession) {
            return null;
        }

        $member = $this->memberRepo->findById((string)$previewMemberId);
        if (!$member) {
            return null;
        }

        return [
            'admin_session' => $adminSession,
            'member' => $member,
        ];
    }

    private function renderView(string $viewFile, array $data = []): string
    {
        $fullPath = $this->viewsDir . DIRECTORY_SEPARATOR . $viewFile;
        if (!file_exists($fullPath)) {
            return "View {$viewFile} tidak ditemukan.";
        }

        extract($data);
        ob_start();
        include $fullPath;
        $content = ob_get_clean() ?: '';

        // Masukkan ke layout utama member
        $layoutPath = $this->viewsDir . DIRECTORY_SEPARATOR . 'layout.php';
        if (file_exists($layoutPath)) {
            ob_start();
            include $layoutPath;
            return ob_get_clean() ?: $content;
        }

        return $content;
    }
}
