<?php

declare(strict_types=1);

namespace App\Content;

use App\Auth\SessionService;
use App\Core\Config;
use App\Http\Response;
use App\Storage\MemberRepository;
use Throwable;

final class ContentController
{
    private ContentService $contentService;
    private MemberRepository $memberRepo;
    private SessionService $sessionService;
    private Config $config;
    private string $viewsDir;

    public const COOKIE_MEMBER_SESSION = 'blp_member_sess';
    public const COOKIE_ADMIN_SESSION = 'blp_admin_sess';
    public const COOKIE_CSRF_NAME = 'blp_csrf_token';

    public function __construct(
        ContentService $contentService,
        MemberRepository $memberRepo,
        SessionService $sessionService,
        Config $config
    ) {
        $this->contentService = $contentService;
        $this->memberRepo = $memberRepo;
        $this->sessionService = $sessionService;
        $this->config = $config;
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
        $path = parse_url($uri, PHP_URL_PATH) ?: '/';
        $path = rtrim($path, '/');

        // 1. Polling API Live Revocation: GET /api/me/entitlements
        if ($path === '/api/me/entitlements' && $method === 'GET') {
            return $this->handleEntitlementsApi($cookies);
        }

        // 2. Index Panduan: GET /panduan
        if ($path === '/panduan' && $method === 'GET') {
            return $this->showPanduanIndex($query, $cookies);
        }

        // 3. Detail Artikel Panduan: GET /panduan/{section_key}
        if (str_starts_with($path, '/panduan/') && $method === 'GET') {
            $sectionKey = substr($path, strlen('/panduan/'));
            return $this->showPanduanDetail($sectionKey, $query, $cookies);
        }

        return Response::html("<h1>404 Halaman Tidak Ditemukan</h1><p>Halaman panduan yang Anda tuju tidak tersedia.</p><a href='/panduan'>Kembali ke Panduan</a>", 404);
    }

    /**
     * Menampilkan daftar modul panduan yang diizinkan untuk member (SCR-06).
     */
    private function showPanduanIndex(array $query, array $cookies): Response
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
            'title' => 'Panduan Saya',
            'activeNav' => 'panduan',
            'currentMember' => $member,
            'groupedSections' => $groupedSections,
            'previewBanner' => $previewBanner,
        ]);

        return Response::html($html);
    }

    /**
     * Menampilkan isi artikel panduan yang diizinkan untuk member.
     */
    private function showPanduanDetail(string $sectionKey, array $query, array $cookies): Response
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
            'title' => $contentData['title'] . ' - Panduan Saya',
            'activeNav' => 'panduan',
            'currentMember' => $member,
            'contentData' => $contentData,
            'previewBanner' => $previewBanner,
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

        return $this->sessionService->validateSession($rawToken, SessionService::PRINCIPAL_MEMBER);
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
