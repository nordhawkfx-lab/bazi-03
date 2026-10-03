<?php

declare(strict_types=1);

namespace App\Admin;

use App\Auth\AccessPolicy;
use App\Auth\OtpChallengeService;
use App\Auth\SessionService;
use App\Core\ClockInterface;
use App\Core\Config;
use App\Http\Response;
use App\Storage\VersionConflictException;
use InvalidArgumentException;
use Throwable;

final class AdminController
{
    private MemberAdminService $adminService;
    private SessionService $sessionService;
    private Config $config;
    private ClockInterface $clock;
    private string $viewsDir;

    public const COOKIE_SESSION_NAME = 'blp_admin_sess';
    public const COOKIE_CHALLENGE_NAME = 'blp_admin_challenge';
    public const COOKIE_FLASH_PASSWORD = 'blp_display_pwd';

    public function __construct(
        MemberAdminService $adminService,
        SessionService $sessionService,
        Config $config,
        ClockInterface $clock
    ) {
        $this->adminService = $adminService;
        $this->sessionService = $sessionService;
        $this->config = $config;
        $this->clock = $clock;
        $this->viewsDir = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'views' . DIRECTORY_SEPARATOR . 'admin';
    }

    /**
     * Dispatcher utama untuk seluruh rute admin.
     *
     * @param string $method HTTP Method (GET, POST)
     * @param string $uri Request URI path (e.g. /admin/members)
     * @param array $query Query parameters ($_GET)
     * @param array $body Request body ($_POST)
     * @param array $cookies Cookies ($_COOKIE)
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
        if ($path === '') {
            $path = '/';
        }

        // 1. Rute Publik Admin (Login & Verifikasi)
        if ($method === 'GET' && $path === '/admin/login') {
            return $this->showLogin($cookies);
        }
        if ($method === 'POST' && $path === '/actions/admin/login') {
            return $this->handleLogin($body);
        }
        if ($method === 'GET' && $path === '/admin/verifikasi') {
            return $this->showVerify($cookies);
        }
        if ($method === 'POST' && $path === '/actions/admin/otp/verify') {
            return $this->handleVerify($body, $cookies);
        }
        if ($method === 'POST' && $path === '/actions/logout') {
            return $this->handleLogout($cookies);
        }

        // 2. Seluruh rute di bawah ini memerlukan otentikasi admin
        $adminSession = $this->resolveAdminSession($cookies);
        if (!$adminSession) {
            return Response::redirect('/admin/login', 303);
        }

        // Rute Literal Member didahulukan sebelum regex parameter
        if ($method === 'GET' && $path === '/admin/members') {
            return $this->showMembersList($adminSession, $query, $cookies);
        }
        if ($method === 'GET' && $path === '/admin/members/new') {
            return $this->showMemberNew($adminSession);
        }
        if ($method === 'POST' && $path === '/actions/admin/members/create') {
            return $this->handleMemberCreate($adminSession, $body);
        }
        if ($method === 'GET' && $path === '/admin/members/deleted') {
            return $this->showDeletedMembers($adminSession);
        }

        // Rute Step-Up Owner
        if ($method === 'POST' && $path === '/actions/admin/step-up/start') {
            return $this->handleStepUpStart($adminSession, $body);
        }
        if ($method === 'POST' && $path === '/actions/admin/step-up/verify') {
            return $this->handleStepUpVerify($adminSession, $body, $cookies);
        }

        // Rute Parameter: /admin/members/{id}/edit, /preview, save, activation, reset-password, delete, restore
        if (preg_match('#^/admin/members/([^/]+)/edit$#', $path, $matches)) {
            $memberId = urldecode($matches[1]);
            return $this->showMemberEdit($adminSession, $memberId);
        }
        if (preg_match('#^/admin/members/([^/]+)/preview$#', $path, $matches)) {
            $memberId = urldecode($matches[1]);
            return $this->showMemberPreview($adminSession, $memberId);
        }
        if ($method === 'POST' && preg_match('#^/actions/admin/members/([^/]+)/save$#', $path, $matches)) {
            $memberId = urldecode($matches[1]);
            return $this->handleMemberSave($adminSession, $memberId, $body);
        }
        if ($method === 'POST' && preg_match('#^/actions/admin/members/([^/]+)/activation$#', $path, $matches)) {
            $memberId = urldecode($matches[1]);
            return $this->handleMemberActivation($adminSession, $memberId, $body);
        }
        if ($method === 'POST' && preg_match('#^/actions/admin/members/([^/]+)/reset-password$#', $path, $matches)) {
            $memberId = urldecode($matches[1]);
            return $this->handleMemberResetPassword($adminSession, $memberId, $body);
        }
        if ($method === 'POST' && preg_match('#^/actions/admin/members/([^/]+)/delete$#', $path, $matches)) {
            $memberId = urldecode($matches[1]);
            return $this->handleMemberDelete($adminSession, $memberId, $body);
        }
        if ($method === 'POST' && preg_match('#^/actions/admin/members/([^/]+)/restore$#', $path, $matches)) {
            $memberId = urldecode($matches[1]);
            return $this->handleMemberRestore($adminSession, $memberId, $body);
        }

        return Response::html("<h1>404 Halaman Tidak Ditemukan</h1>", 404);
    }

    private function resolveAdminSession(array $cookies): ?array
    {
        $rawToken = $cookies[self::COOKIE_SESSION_NAME] ?? '';
        if ($rawToken === '') {
            return null;
        }
        return $this->sessionService->validateSession($rawToken, SessionService::PRINCIPAL_ADMIN);
    }

    private function showLogin(array $cookies): Response
    {
        if ($this->resolveAdminSession($cookies)) {
            return Response::redirect('/admin/members', 303);
        }

        $html = $this->renderView('login.php', [
            'title' => 'Login Admin',
            'csrfToken' => $this->getCsrfToken(),
        ]);
        return Response::html($html);
    }

    private function handleLogin(array $body): Response
    {
        $username = trim($body['username'] ?? '');
        $password = $body['password'] ?? '';

        try {
            $result = $this->adminService->authenticateAdmin($username, $password);

            // Simpan challenge_id di cookie sementara (pre-auth)
            $response = Response::redirect('/admin/verifikasi', 303)
                ->withCookie(self::COOKIE_CHALLENGE_NAME, $result['challenge_id'], time() + 600);

            if ($this->config->get('APP_ENV') !== 'production' && !empty($result['code'])) {
                $response = $response->withCookie('blp_dev_otp', $result['code'], time() + 600);
            }

            return $response;
        } catch (Throwable $e) {
            $html = $this->renderView('login.php', [
                'title' => 'Login Admin',
                'csrfToken' => $this->getCsrfToken(),
                'flashError' => 'Username atau password admin salah.',
            ]);
            return Response::html($html, 401);
        }
    }

    private function showVerify(array $cookies): Response
    {
        $challengeId = $cookies[self::COOKIE_CHALLENGE_NAME] ?? '';
        if ($challengeId === '') {
            return Response::redirect('/admin/login', 303);
        }

        $devOtp = ($this->config->get('APP_ENV') !== 'production') ? ($cookies['blp_dev_otp'] ?? null) : null;

        $html = $this->renderView('verify.php', [
            'title' => 'Verifikasi OTP Admin',
            'challengeId' => $challengeId,
            'devOtp' => $devOtp,
            'csrfToken' => $this->getCsrfToken(),
        ]);
        return Response::html($html);
    }

    private function handleVerify(array $body, array $cookies): Response
    {
        $challengeId = $body['challenge_id'] ?? $cookies[self::COOKIE_CHALLENGE_NAME] ?? '';
        $code = trim($body['code'] ?? '');

        try {
            $sessionResult = $this->adminService->verifyAdminOtp($challengeId, $code);
            $token = $sessionResult['token'];

            return Response::redirect('/admin/members', 303)
                ->withCookie(self::COOKIE_SESSION_NAME, $token, time() + SessionService::ADMIN_ABSOLUTE_TTL)
                ->withCookie(self::COOKIE_CHALLENGE_NAME, '', time() - 3600)
                ->withCookie('blp_dev_otp', '', time() - 3600); // Bersihkan challenge & dev OTP
        } catch (Throwable $e) {
            $html = $this->renderView('verify.php', [
                'title' => 'Verifikasi OTP Admin',
                'challengeId' => $challengeId,
                'csrfToken' => $this->getCsrfToken(),
                'flashError' => 'Kode OTP salah atau telah kadaluarsa.',
            ]);
            return Response::html($html, 401);
        }
    }

    private function handleLogout(array $cookies): Response
    {
        return Response::redirect('/admin/login', 303)
            ->withCookie(self::COOKIE_SESSION_NAME, '', time() - 3600)
            ->withCookie(self::COOKIE_CHALLENGE_NAME, '', time() - 3600);
    }

    private function showMembersList(array $adminSession, array $query, array $cookies): Response
    {
        $filters = [
            'q' => substr(trim($query['q'] ?? ''), 0, 100),
            'status' => in_array($query['status'] ?? '', ['active', 'inactive', 'all'], true) ? $query['status'] : 'all',
            'sort' => in_array($query['sort'] ?? '', ['name', 'username', 'updated'], true) ? $query['sort'] : 'updated',
            'page' => max(1, (int)($query['page'] ?? 1)),
        ];

        $members = $this->adminService->listMembers($adminSession, $filters);

        // Ambil display password flash jika ada (dan langsung bersihkan)
        $displayPassword = $cookies[self::COOKIE_FLASH_PASSWORD] ?? null;

        $html = $this->renderView('members_list.php', [
            'title' => 'Daftar Member',
            'activeNav' => 'members',
            'currentAdmin' => $adminSession,
            'members' => $members,
            'filters' => $filters,
            'displayPassword' => $displayPassword,
            'csrfToken' => $this->getCsrfToken(),
        ]);

        $response = Response::html($html);
        if ($displayPassword !== null) {
            // Hapus flash cookie
            $response = $response->withCookie(self::COOKIE_FLASH_PASSWORD, '', time() - 3600);
        }
        return $response;
    }

    private function showMemberNew(array $adminSession): Response
    {
        $html = $this->renderView('member_form.php', [
            'title' => 'Tambah Member Baru',
            'activeNav' => 'members',
            'currentAdmin' => $adminSession,
            'member' => [],
            'csrfToken' => $this->getCsrfToken(),
        ]);
        return Response::html($html);
    }

    private function handleMemberCreate(array $adminSession, array $body): Response
    {
        try {
            $payload = [
                'name' => $body['name'] ?? '',
                'username' => $body['username'] ?? '',
                'email' => $body['email'] ?? '',
                'natal_day_pillar' => $body['natal_day_pillar'] ?? '',
                'yong_shen' => (array)($body['yong_shen'] ?? []),
                'ji_shen' => (array)($body['ji_shen'] ?? []),
                'sections' => (array)($body['sections'] ?? []),
                'active' => isset($body['active']),
            ];

            $result = $this->adminService->createMember($adminSession, $payload);
            $displayPassword = $result['display_password'];

            return Response::redirect('/admin/members', 303)
                ->withCookie(self::COOKIE_FLASH_PASSWORD, $displayPassword, time() + 300);
        } catch (Throwable $e) {
            $html = $this->renderView('member_form.php', [
                'title' => 'Tambah Member Baru',
                'activeNav' => 'members',
                'currentAdmin' => $adminSession,
                'member' => $body,
                'flashError' => $e->getMessage(),
                'csrfToken' => $this->getCsrfToken(),
            ]);
            return Response::html($html, 400);
        }
    }

    private function showMemberEdit(array $adminSession, string $memberId): Response
    {
        $member = $this->adminService->getMember($adminSession, $memberId);
        if (!$member) {
            return Response::html("<h1>Member tidak ditemukan</h1>", 404);
        }

        $html = $this->renderView('member_form.php', [
            'title' => 'Edit Member: ' . ($member['identity']['name'] ?? ''),
            'activeNav' => 'members',
            'currentAdmin' => $adminSession,
            'member' => $member,
            'csrfToken' => $this->getCsrfToken(),
        ]);
        return Response::html($html);
    }

    private function handleMemberSave(array $adminSession, string $memberId, array $body): Response
    {
        $expectedVersion = (int)($body['expected_profile_version'] ?? 1);
        $updates = [
            'name' => $body['name'] ?? '',
            'email' => $body['email'] ?? '',
            'natal_day_pillar' => $body['natal_day_pillar'] ?? '',
            'yong_shen' => (array)($body['yong_shen'] ?? []),
            'ji_shen' => (array)($body['ji_shen'] ?? []),
            'sections' => (array)($body['sections'] ?? []),
            'active' => isset($body['active']),
        ];

        try {
            $this->adminService->updateMember($adminSession, $memberId, $updates, $expectedVersion);
            return Response::redirect('/admin/members', 303);
        } catch (VersionConflictException $e) {
            // HTTP 409: Pertahankan draft pengguna dan tampilkan antarmuka perbandingan
            $currentMember = $this->adminService->getMember($adminSession, $memberId);
            $html = $this->renderView('member_form.php', [
                'title' => 'Konflik Versi - Edit Member',
                'activeNav' => 'members',
                'currentAdmin' => $adminSession,
                'member' => array_merge($currentMember ?: [], $updates, [
                    'profile_version' => $e->getCurrentVersion(),
                ]),
                'conflict' => [
                    'expected_version' => $e->getExpectedVersion(),
                    'current_version' => $e->getCurrentVersion(),
                ],
                'csrfToken' => $this->getCsrfToken(),
            ]);
            return Response::html($html, 409);
        } catch (Throwable $e) {
            $html = $this->renderView('member_form.php', [
                'title' => 'Edit Member',
                'activeNav' => 'members',
                'currentAdmin' => $adminSession,
                'member' => array_merge($body, ['id' => $memberId]),
                'flashError' => $e->getMessage(),
                'csrfToken' => $this->getCsrfToken(),
            ]);
            return Response::html($html, 400);
        }
    }

    private function showMemberPreview(array $adminSession, string $memberId): Response
    {
        try {
            $preview = $this->adminService->previewMember($adminSession, $memberId);
            $html = $this->renderView('member_preview.php', [
                'title' => 'Pratinjau Member',
                'activeNav' => 'members',
                'previewBanner' => $preview['preview_banner'],
                'currentAdmin' => $adminSession,
                'preview' => $preview,
                'member' => $preview['member'],
            ]);
            return Response::html($html);
        } catch (Throwable $e) {
            return Response::html("<h1>Member tidak ditemukan</h1>", 404);
        }
    }

    private function handleMemberActivation(array $adminSession, string $memberId, array $body): Response
    {
        $expectedVersion = (int)($body['expected_profile_version'] ?? 1);
        $active = ($body['active'] ?? '0') === '1';

        try {
            $this->adminService->toggleActivation($adminSession, $memberId, $active, $expectedVersion);
            return Response::redirect('/admin/members', 303);
        } catch (Throwable $e) {
            return Response::redirect('/admin/members', 303);
        }
    }

    private function handleMemberResetPassword(array $adminSession, string $memberId, array $body): Response
    {
        $expectedVersion = (int)($body['expected_profile_version'] ?? 1);

        try {
            $result = $this->adminService->resetPassword($adminSession, $memberId, $expectedVersion);
            $displayPassword = $result['display_password'];

            return Response::redirect('/admin/members', 303)
                ->withCookie(self::COOKIE_FLASH_PASSWORD, $displayPassword, time() + 300);
        } catch (StepUpRequiredException $e) {
            return Response::html("<h1>Otentikasi Ulang Diperlukan (Step-Up)</h1><p>Aksi reset password memerlukan otentikasi ulang Owner ≤ 5 menit.</p><a href='/admin/members'>Kembali</a>", 403);
        } catch (AccessDeniedException $e) {
            return Response::html("<h1>403 Akses Ditolak</h1><p>{$e->getMessage()}</p>", 403);
        } catch (Throwable $e) {
            return Response::redirect('/admin/members', 303);
        }
    }

    private function handleMemberDelete(array $adminSession, string $memberId, array $body): Response
    {
        $expectedVersion = (int)($body['expected_profile_version'] ?? 1);

        try {
            $this->adminService->softDeleteMember($adminSession, $memberId, $expectedVersion);
            return Response::redirect('/admin/members', 303);
        } catch (StepUpRequiredException $e) {
            return Response::html("<h1>Otentikasi Ulang Diperlukan (Step-Up)</h1><p>Penghapusan akun memerlukan otentikasi ulang Owner ≤ 5 menit.</p><a href='/admin/members'>Kembali</a>", 403);
        } catch (AccessDeniedException $e) {
            return Response::html("<h1>403 Akses Ditolak</h1><p>{$e->getMessage()}</p>", 403);
        } catch (Throwable $e) {
            return Response::redirect('/admin/members', 303);
        }
    }

    private function showDeletedMembers(array $adminSession): Response
    {
        try {
            $deleted = $this->adminService->listDeletedMembers($adminSession);
            $html = $this->renderView('deleted_members.php', [
                'title' => 'Member Terhapus',
                'activeNav' => 'deleted',
                'currentAdmin' => $adminSession,
                'deletedMembers' => $deleted,
                'csrfToken' => $this->getCsrfToken(),
            ]);
            return Response::html($html);
        } catch (AccessDeniedException $e) {
            return Response::html("<h1>403 Akses Ditolak</h1><p>Hanya Owner yang dapat mengakses daftar member terhapus.</p>", 403);
        }
    }

    private function handleMemberRestore(array $adminSession, string $memberId, array $body): Response
    {
        $expectedVersion = (int)($body['expected_profile_version'] ?? 1);

        try {
            $this->adminService->restoreMember($adminSession, $memberId, $expectedVersion);
            return Response::redirect('/admin/members/deleted', 303);
        } catch (AccessDeniedException $e) {
            return Response::html("<h1>403 Akses Ditolak</h1><p>{$e->getMessage()}</p>", 403);
        } catch (Throwable $e) {
            return Response::redirect('/admin/members/deleted', 303);
        }
    }

    private function handleStepUpStart(array $adminSession, array $body): Response
    {
        $password = $body['password'] ?? '';
        try {
            $res = $this->adminService->startStepUp($adminSession, $password);
            return Response::json($res);
        } catch (Throwable $e) {
            return Response::json(['error' => $e->getMessage()], 400);
        }
    }

    private function handleStepUpVerify(array $adminSession, array $body, array $cookies): Response
    {
        $challengeId = $body['challenge_id'] ?? '';
        $code = trim($body['code'] ?? '');
        $token = $cookies[self::COOKIE_SESSION_NAME] ?? '';

        try {
            $success = $this->adminService->verifyStepUp($adminSession, $challengeId, $code, $token);
            if ($success) {
                return Response::json(['status' => 'success']);
            }
            return Response::json(['error' => 'Kode OTP salah atau kadaluarsa.'], 400);
        } catch (Throwable $e) {
            return Response::json(['error' => $e->getMessage()], 400);
        }
    }

    private function getCsrfToken(): string
    {
        return hash_hmac('sha256', 'blp_admin_csrf', (string)$this->config->get('OTP_HMAC_KEY'));
    }

    private function renderView(string $viewFile, array $data = []): string
    {
        extract($data);
        ob_start();
        require $this->viewsDir . DIRECTORY_SEPARATOR . $viewFile;
        $content = ob_get_clean();

        ob_start();
        require $this->viewsDir . DIRECTORY_SEPARATOR . 'layout.php';
        return ob_get_clean() ?: '';
    }
}
