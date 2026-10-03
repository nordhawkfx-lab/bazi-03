<?php

declare(strict_types=1);

namespace App\Calendar;

use App\Auth\SessionService;
use App\Core\ClockInterface;
use App\Core\Config;
use App\Http\Response;
use App\Storage\AuthIndexRepository;
use App\Storage\MemberRepository;
use App\Storage\TransactionContext;
use App\Storage\TransactionManager;
use InvalidArgumentException;
use Throwable;

final class CalendarController
{
    private CalendarPresenter $presenter;
    private MemberRepository $memberRepo;
    private AuthIndexRepository $authIndex;
    private SessionService $sessionService;
    private TransactionManager $txManager;
    private ClockInterface $clock;
    private Config $config;
    private string $viewsDir;

    public const COOKIE_MEMBER_SESSION = 'blp_member_sess';
    public const COOKIE_ADMIN_SESSION = 'blp_admin_sess';
    public const COOKIE_CSRF_NAME = 'blp_csrf_token';

    public function __construct(
        CalendarPresenter $presenter,
        MemberRepository $memberRepo,
        AuthIndexRepository $authIndex,
        SessionService $sessionService,
        TransactionManager $txManager,
        ClockInterface $clock,
        Config $config
    ) {
        $this->presenter = $presenter;
        $this->memberRepo = $memberRepo;
        $this->authIndex = $authIndex;
        $this->sessionService = $sessionService;
        $this->txManager = $txManager;
        $this->clock = $clock;
        $this->config = $config;
        $this->viewsDir = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'views' . DIRECTORY_SEPARATOR . 'member';
    }

    /**
     * Dispatcher utama untuk seluruh rute member dan kalender.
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

        return match (true) {
            $path === '/' && $method === 'GET' => $this->handleLanding($cookies),
            $path === '/login' && $method === 'GET' => $this->showLogin($query, $cookies),
            $path === '/actions/member/login' && $method === 'POST' => $this->handleLogin($body, $cookies),
            $path === '/actions/logout' && $method === 'POST' => $this->handleLogout($body, $cookies),
            $path === '/kalender' && $method === 'GET' => $this->showCalendar($query, $cookies),
            $path === '/bantuan' && $method === 'GET' => $this->showBantuan($cookies),
            $path === '/privasi' && $method === 'GET' => $this->showPrivasi($cookies),
            default => Response::html("<h1>404 Halaman Tidak Ditemukan</h1><p>Halaman yang Anda tuju tidak tersedia.</p><a href='/'>Kembali ke Beranda</a>", 404),
        };
    }

    /**
     * Menangani pendaratan (landing) berdasarkan status login dan entitlement member.
     */
    private function handleLanding(array $cookies): Response
    {
        $session = $this->resolveMemberSession($cookies);
        if (!$session) {
            return Response::redirect('/login', 303);
        }

        $member = $this->memberRepo->findById($session['subject_id']);
        if (!$member || empty($member['active'])) {
            return Response::redirect('/login', 303);
        }

        $sections = $member['sections'] ?? [];
        if (in_array('beramal', $sections, true)) {
            return Response::redirect('/kalender?mode=beramal', 303);
        }
        if (in_array('hari_bisnis', $sections, true)) {
            return Response::redirect('/kalender?mode=bisnis', 303);
        }

        return Response::redirect('/bantuan', 303);
    }

    /**
     * Menampilkan form login member.
     */
    private function showLogin(array $query, array $cookies, ?string $flashError = null, int $status = 200): Response
    {
        $session = $this->resolveMemberSession($cookies);
        if ($session) {
            return Response::redirect('/kalender', 303);
        }

        $csrfToken = $this->getOrCreateCsrfToken($cookies);
        $html = $this->renderView('login.php', [
            'title' => 'Masuk ke Portal Member',
            'activeNav' => 'login',
            'flashError' => $flashError,
            'username' => $query['username'] ?? '',
            'csrfToken' => $csrfToken,
        ]);

        return Response::html($html, $status)
            ->withCookie(self::COOKIE_CSRF_NAME, $csrfToken, time() + 3600);
    }

    /**
     * Memproses autentikasi member.
     */
    private function handleLogin(array $body, array $cookies): Response
    {
        $submittedCsrf = $body['csrf_token'] ?? '';
        $cookieCsrf = $cookies[self::COOKIE_CSRF_NAME] ?? '';
        if ($submittedCsrf === '' || !hash_equals($cookieCsrf, $submittedCsrf)) {
            return $this->showLogin([], $cookies, 'Sesi form Anda telah berakhir. Silakan coba kembali.', 400);
        }

        $username = trim($body['username'] ?? '');
        $password = (string)($body['password'] ?? '');

        if ($username === '' || $password === '') {
            return $this->showLogin(['username' => $username], $cookies, 'Username dan password wajib diisi.', 400);
        }

        $subject = $this->authIndex->findByUsername($username);
        if (!$subject || ($subject['subject_kind'] ?? '') !== SessionService::PRINCIPAL_MEMBER || !empty($subject['deleted'])) {
            // Dummy hash timing protection
            password_verify('dummy_pass', '$2y$10$abcdefghijklmnopqrstuuabcdefghijklmnopqrstuuabcdefghijklm');
            return $this->showLogin(['username' => $username], $cookies, 'Username atau password salah.', 400);
        }

        $memberId = $subject['subject_id'];
        $member = $this->memberRepo->findById($memberId);
        if (!$member || !password_verify($password, $member['password_hash'] ?? '')) {
            return $this->showLogin(['username' => $username], $cookies, 'Username atau password salah.', 400);
        }

        if (empty($member['active'])) {
            return $this->showLogin(['username' => $username], $cookies, 'Akun Anda dinonaktifkan. Silakan hubungi admin.', 403);
        }

        // Buat sesi member baru dalam transaksi atomik (menjamin single-active-session)
        $rawToken = $this->txManager->transactional(function (TransactionContext $ctx) use ($memberId, $member) {
            return $this->sessionService->createMemberSession($ctx, $memberId, (int)($member['auth_version'] ?? 1));
        });

        // 30 hari TTL
        $expires = time() + SessionService::MEMBER_SESSION_TTL;

        return Response::redirect('/', 303)
            ->withCookie(self::COOKIE_MEMBER_SESSION, $rawToken, $expires);
    }

    /**
     * Memproses logout member.
     */
    private function handleLogout(array $body, array $cookies): Response
    {
        $rawToken = $cookies[self::COOKIE_MEMBER_SESSION] ?? null;
        if ($rawToken) {
            try {
                $this->txManager->transactional(function (TransactionContext $ctx) use ($rawToken) {
                    $this->sessionService->revokeSession($ctx, $rawToken);
                });
            } catch (Throwable) {
                // Abaikan kesalahan pembatalan berkas jika sudah hilang
            }
        }

        return Response::redirect('/login', 303)
            ->withCookie(self::COOKIE_MEMBER_SESSION, '', time() - 3600);
    }

    /**
     * Menampilkan kalender member (SCR-04 / SCR-05).
     */
    private function showCalendar(array $query, array $cookies): Response
    {
        // 1. Periksa sesi member atau mode admin preview
        $previewData = $this->resolveAdminPreview($query, $cookies);
        $member = null;
        $isPreview = false;
        $previewBanner = null;

        if ($previewData) {
            $member = $previewData['member'];
            $isPreview = true;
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

        // 2. Ambil parameter permintaan
        $requestedMode = isset($query['mode']) ? (string)$query['mode'] : null;
        $requestedMonth = isset($query['bulan']) ? (string)$query['bulan'] : null;
        $requestedDate = isset($query['tanggal']) ? (string)$query['tanggal'] : null;
        $tampilan = in_array($query['tampilan'] ?? '', ['hasil', 'semua'], true) ? (string)$query['tampilan'] : 'hasil';
        $viewMode = in_array($query['view'] ?? '', ['list', 'grid'], true) ? (string)$query['view'] : 'list';

        // 3. Bangun DTO melalui CalendarPresenter
        try {
            $dto = $this->presenter->buildCalendarDto(
                $member,
                $requestedMode,
                $requestedMonth,
                $requestedDate
            );
        } catch (HorizonAccessDeniedException $e) {
            $html = $this->renderView('error.php', [
                'title' => 'Akses Ditolak - Di Luar Horizon',
                'heading' => '403 Akses Ditolak',
                'message' => "Bulan {$e->getMonth()} berada di luar horizon akses akun Anda (3 bulan WIB).",
            ]);
            return Response::html($html, 403);
        } catch (ModeNotPermittedException $e) {
            $html = $this->renderView('error.php', [
                'title' => 'Mode Tidak Tersedia',
                'heading' => '404 Mode Tidak Ditemukan',
                'message' => $e->getMessage(),
            ]);
            return Response::html($html, 404);
        } catch (CalendarUnavailableException $e) {
            $html = $this->renderView('error.php', [
                'title' => 'Data Kalender Belum Tersedia',
                'heading' => '503 Data Belum Tersedia',
                'message' => "Data kalender untuk bulan {$e->getMonth()} sedang dipersiapkan dan belum tersedia.",
            ]);
            return Response::html($html, 503);
        } catch (InvalidArgumentException $e) {
            $html = $this->renderView('error.php', [
                'title' => 'Parameter Tidak Sah',
                'heading' => '400 Permintaan Tidak Sah',
                'message' => $e->getMessage(),
            ]);
            return Response::html($html, 400);
        }

        $csrfToken = $this->getOrCreateCsrfToken($cookies);

        $html = $this->renderView('calendar.php', [
            'title' => ($dto['mode'] === 'bisnis' ? 'Buka Bisnis' : 'Beramal') . ' - Kalender Pribadi',
            'activeNav' => 'kalender',
            'currentMember' => $member,
            'dto' => $dto,
            'tampilan' => $tampilan,
            'viewMode' => $viewMode,
            'previewBanner' => $previewBanner,
            'csrfToken' => $csrfToken,
        ]);

        return Response::html($html);
    }

    /**
     * Menampilkan halaman Bantuan.
     */
    private function showBantuan(array $cookies): Response
    {
        $session = $this->resolveMemberSession($cookies);
        $member = $session ? $this->memberRepo->findById($session['subject_id']) : null;
        $csrfToken = $this->getOrCreateCsrfToken($cookies);

        $html = $this->renderView('bantuan.php', [
            'title' => 'Pusat Bantuan',
            'activeNav' => 'bantuan',
            'currentMember' => $member,
            'csrfToken' => $csrfToken,
        ]);

        return Response::html($html);
    }

    /**
     * Menampilkan halaman Kebijakan Privasi.
     */
    private function showPrivasi(array $cookies): Response
    {
        $session = $this->resolveMemberSession($cookies);
        $member = $session ? $this->memberRepo->findById($session['subject_id']) : null;
        $csrfToken = $this->getOrCreateCsrfToken($cookies);

        $html = $this->renderView('privasi.php', [
            'title' => 'Kebijakan Privasi',
            'activeNav' => '',
            'currentMember' => $member,
            'csrfToken' => $csrfToken,
        ]);

        return Response::html($html);
    }

    /**
     * Memvalidasi sesi member dari cookie.
     */
    private function resolveMemberSession(array $cookies): ?array
    {
        $rawToken = $cookies[self::COOKIE_MEMBER_SESSION] ?? null;
        if (!$rawToken) {
            return null;
        }

        return $this->sessionService->validateSession($rawToken, SessionService::PRINCIPAL_MEMBER);
    }

    /**
     * Memeriksa apakah request berasal dari sesi Admin yang melakukan preview.
     */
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

    private function getOrCreateCsrfToken(array $cookies): string
    {
        $token = $cookies[self::COOKIE_CSRF_NAME] ?? null;
        if (!$token || strlen($token) !== 64) {
            $token = bin2hex(random_bytes(32));
        }
        return $token;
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
