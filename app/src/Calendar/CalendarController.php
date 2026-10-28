<?php

declare(strict_types=1);

namespace App\Calendar;

use App\Auth\MemberAccessPeriod;
use App\Auth\SessionService;
use App\Core\ClockInterface;
use App\Core\Config;
use App\FengShui\FengShuiWorkService;
use App\Http\Response;
use App\RuleEngine\RuleEvaluator;
use App\Security\CsrfService;
use App\Security\ErrorReporter;
use App\Security\LoginThrottleService;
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
    private CsrfService $csrf;
    private LoginThrottleService $throttle;
    private FengShuiWorkService $fengShuiService;
    private string $clientIp = 'unknown';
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
        Config $config,
        ?CsrfService $csrf = null,
        ?LoginThrottleService $throttle = null,
        ?FengShuiWorkService $fengShuiService = null
    ) {
        $this->presenter = $presenter;
        $this->memberRepo = $memberRepo;
        $this->authIndex = $authIndex;
        $this->sessionService = $sessionService;
        $this->txManager = $txManager;
        $this->clock = $clock;
        $this->config = $config;
        $this->csrf = $csrf ?? new CsrfService((string)$config->get('OTP_HMAC_KEY'));
        $this->throttle = $throttle ?? new LoginThrottleService((string)$config->get('PRIVATE_STORAGE_ROOT'), $clock);
        $this->fengShuiService = $fengShuiService ?? new FengShuiWorkService();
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
        array $cookies = [],
        string $clientIp = 'unknown'
    ): Response {
        $this->clientIp = $clientIp !== '' ? $clientIp : 'unknown';
        $path = parse_url($uri, PHP_URL_PATH) ?: '/';
        $path = rtrim($path, '/');
        if ($path === '') {
            $path = '/';
        }

        return match (true) {
            ($path === '/' || $path === '/portal') && $method === 'GET' => $this->handleLanding($cookies),
            $path === '/login' && $method === 'GET' => $this->showLogin($query, $cookies),
            $path === '/actions/member/login' && $method === 'POST' => $this->handleLogin($body, $cookies),
            $path === '/actions/logout' && $method === 'POST' => $this->handleLogout($body, $cookies),
            $path === '/kalender/ringkasan' && $method === 'GET' => $this->showCalendarSummary($query, $cookies),
            $path === '/kalender' && $method === 'GET' => $this->showCalendar($query, $cookies),
            $path === '/arah-personal' && $method === 'GET' => $this->showPersonalDirections($query, $cookies),
            $path === '/dokumen' && $method === 'GET' => $this->showDocuments($query, $cookies),
            $path === '/dokumen/feng-shui-kerja' && $method === 'GET' => $this->showFengShuiDocument($query, $cookies),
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
        if (in_array('arah_personal', $sections, true)) {
            return Response::redirect('/arah-personal', 303);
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
            ->withCookie(self::COOKIE_CSRF_NAME, $csrfToken, time() + 86400);
    }

    /**
     * Memproses autentikasi member.
     */
    private function handleLogin(array $body, array $cookies): Response
    {
        $submittedCsrf = $body['csrf_token'] ?? '';
        $cookieCsrf = $cookies[self::COOKIE_CSRF_NAME] ?? '';
        if (!$this->csrf->verifyDoubleSubmit((string)$submittedCsrf, (string)$cookieCsrf)) {
            return $this->showLogin([], $cookies, 'Sesi form Anda telah berakhir. Silakan coba kembali.', 403);
        }

        $username = trim($body['username'] ?? '');
        $password = (string)($body['password'] ?? '');
        $throttleKey = 'member-password:' . mb_strtolower($username);
        $retryAfter = $this->throttle->retryAfter($throttleKey, $this->clientIp);
        if ($retryAfter > 0) {
            return $this->showLogin(
                ['username' => $username],
                $cookies,
                'Terlalu banyak percobaan. Silakan tunggu sebelum mencoba kembali.',
                429
            )->withHeader('Retry-After', (string)$retryAfter);
        }

        if ($username === '' || $password === '') {
            return $this->showLogin(['username' => $username], $cookies, 'Username dan password wajib diisi.', 400);
        }

        $subject = $this->authIndex->findByUsername($username);
        if (!$subject || ($subject['subject_kind'] ?? '') !== SessionService::PRINCIPAL_MEMBER || !empty($subject['deleted'])) {
            // Dummy hash timing protection
            password_verify('dummy_pass', '$2y$10$abcdefghijklmnopqrstuuabcdefghijklmnopqrstuuabcdefghijklm');
            $this->throttle->recordFailure($throttleKey, $this->clientIp);
            return $this->showLogin(['username' => $username], $cookies, 'Username atau password salah.', 401);
        }

        $memberId = $subject['subject_id'];
        $member = $this->memberRepo->findById($memberId);
        if (!$member || !password_verify($password, $member['password_hash'] ?? '')) {
            $this->throttle->recordFailure($throttleKey, $this->clientIp);
            return $this->showLogin(['username' => $username], $cookies, 'Username atau password salah.', 401);
        }

        if (empty($member['active'])) {
            $this->throttle->recordFailure($throttleKey, $this->clientIp);
            return $this->showLogin(['username' => $username], $cookies, 'Akun Anda dinonaktifkan. Silakan hubungi admin.', 403);
        }

        $accessState = MemberAccessPeriod::state($member, $this->clock->localDate());
        if ($accessState === 'scheduled') {
            return $this->showLogin(
                ['username' => $username],
                $cookies,
                'Masa akses akun belum dimulai. Akun dapat digunakan mulai '
                    . (string)($member['access_period']['starts_on'] ?? '') . '.',
                403
            );
        }
        if (!MemberAccessPeriod::canLogin($member, $this->clock->localDate())) {
            return $this->showLogin(
                ['username' => $username],
                $cookies,
                'Masa akses akun telah berakhir. Silakan hubungi admin.',
                403
            );
        }

        $this->throttle->clear($throttleKey, $this->clientIp);

        // Buat sesi member baru dalam transaksi atomik (menjamin single-active-session)
        $rawToken = $this->txManager->transactional(function (TransactionContext $ctx) use ($memberId, $member) {
            return $this->sessionService->createMemberSession($ctx, $memberId, (int)($member['auth_version'] ?? 1));
        });

        // 30 hari TTL
        $expires = time() + SessionService::MEMBER_SESSION_TTL;

        return Response::redirect('/portal', 303)
            ->withCookie(self::COOKIE_MEMBER_SESSION, $rawToken, $expires)
            ->withCookie(self::COOKIE_CSRF_NAME, '', time() - 3600);
    }

    /**
     * Memproses logout member.
     */
    private function handleLogout(array $body, array $cookies): Response
    {
        $rawToken = $cookies[self::COOKIE_MEMBER_SESSION] ?? null;
        if (!$rawToken || !$this->csrf->verifySession(
            (string)($body['csrf_token'] ?? ''),
            (string)$rawToken,
            'member'
        )) {
            return Response::html('<h1>403 Permintaan Ditolak</h1><p>Sesi keamanan form tidak valid.</p>', 403);
        }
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
        $tampilan = in_array($query['tampilan'] ?? '', ['hasil', 'semua'], true) ? (string)$query['tampilan'] : 'semua';
        $viewMode = in_array($query['view'] ?? '', ['list', 'grid'], true) ? (string)$query['view'] : 'grid';

        // 3. Bangun DTO melalui CalendarPresenter
        try {
            $dto = $this->presenter->buildCalendarDto(
                $member,
                $requestedMode,
                $requestedMonth,
                $requestedDate,
                $tampilan,
                ActivityContext::fromQuery($query)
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
            'title' => (string)($dto['mode_meta']['label'] ?? ($dto['mode'] === 'bisnis' ? 'Buka Usaha' : 'Beramal')) . ' - Kalender Pribadi',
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

    private function showPersonalDirections(array $query, array $cookies): Response
    {
        $previewData = $this->resolveAdminPreview($query, $cookies);
        $member = $previewData['member'] ?? null;
        $previewBanner = $previewData
            ? "Mode Pratinjau Member: " . ($member['identity']['name'] ?? '') . " (" . ($member['username_normalized'] ?? '') . ")"
            : null;

        if (!$member) {
            $session = $this->resolveMemberSession($cookies);
            if (!$session) {
                return Response::redirect('/login', 303);
            }
            $member = $this->memberRepo->findById($session['subject_id']);
            if (!$member || empty($member['active'])) {
                return Response::redirect('/login', 303);
            }
        }

        if (!in_array('arah_personal', $member['sections'] ?? [], true)) {
            $html = $this->renderView('error.php', [
                'title' => 'Arah Personal Tidak Tersedia',
                'heading' => '404 Halaman Tidak Ditemukan',
                'message' => 'Arah Personal tidak tersedia untuk akun Anda.',
            ]);
            return Response::html($html, 404);
        }

        $html = $this->renderView('arah_personal.php', [
            'title' => 'Arah Personal',
            'activeNav' => 'arah-personal',
            'currentMember' => $member,
            'fengShui' => $this->fengShuiService->buildForMember($member),
            'previewBanner' => $previewBanner,
            'csrfToken' => $this->getOrCreateCsrfToken($cookies),
        ]);

        return Response::html($html);
    }

    /**
     * Ringkasan hari rekomendasi yang bisa dicetak atau diunduh sebagai JSON.
     */
    private function showCalendarSummary(array $query, array $cookies): Response
    {
        $previewData = $this->resolveAdminPreview($query, $cookies);
        $member = $previewData['member'] ?? null;
        $previewBanner = $previewData
            ? "Mode Pratinjau Member: " . ($member['identity']['name'] ?? '') . " (" . ($member['username_normalized'] ?? '') . ")"
            : null;

        if (!$member) {
            $session = $this->resolveMemberSession($cookies);
            if (!$session) {
                return Response::redirect('/login', 303);
            }
            $member = $this->memberRepo->findById($session['subject_id']);
        }

        if (!$member || empty($member['active'])) {
            return Response::redirect('/login', 303);
        }

        $mode = isset($query['mode']) ? (string)$query['mode'] : null;
        $allowedMonths = RuleEvaluator::accessMonths($this->clock->utcIso());
        $monthDtos = [];
        $recommendedByMonth = [];
        $recommendedDays = [];

        try {
            foreach ($allowedMonths as $month) {
                $monthDto = $this->presenter->buildCalendarDto($member, $mode, $month, null, 'hasil', ActivityContext::fromQuery($query));
                $monthRecommendedDays = array_values(array_filter(
                    $monthDto['days'],
                    static function (array $day) use ($monthDto): bool {
                        if ($monthDto['mode'] === 'bisnis') {
                            return ($day['business_eligibility'] ?? '') === 'ELIGIBLE';
                        }
                        if (!empty($monthDto['is_activity_mode'])) {
                            return in_array($day['selection_status'] ?? '', ['good', 'neutral'], true);
                        }
                        return in_array($day['selection_status'] ?? '', ['good', 'neutral'], true);
                    }
                ));

                $monthDtos[] = $monthDto;
                $recommendedByMonth[] = [
                    'month' => $monthDto['month'],
                    'month_label' => $monthDto['month_label'],
                    'days' => $monthRecommendedDays,
                ];
                array_push($recommendedDays, ...$monthRecommendedDays);
                $mode = $monthDto['mode'];
            }
        } catch (ModeNotPermittedException $e) {
            $html = $this->renderView('error.php', [
                'title' => 'Mode Tidak Tersedia',
                'heading' => 'Mode Tidak Tersedia',
                'message' => $e->getMessage(),
                'currentMember' => $member,
            ]);
            return Response::html($html, 404);
        } catch (HorizonAccessDeniedException $e) {
            $html = $this->renderView('error.php', [
                'title' => 'Akses Ditolak - Di Luar Horizon',
                'heading' => '403 Akses Ditolak',
                'message' => "Bulan {$e->getMonth()} berada di luar horizon akses akun Anda (3 bulan WIB).",
                'currentMember' => $member,
            ]);
            return Response::html($html, 403);
        } catch (CalendarUnavailableException $e) {
            $html = $this->renderView('error.php', [
                'title' => 'Data Kalender Belum Tersedia',
                'heading' => '503 Data Belum Tersedia',
                'message' => "Data kalender untuk bulan {$e->getMonth()} sedang dipersiapkan dan belum tersedia.",
                'currentMember' => $member,
            ]);
            return Response::html($html, 503);
        } catch (InvalidArgumentException $e) {
            $html = $this->renderView('error.php', [
                'title' => 'Parameter Tidak Sah',
                'heading' => '400 Permintaan Tidak Sah',
                'message' => $e->getMessage(),
                'currentMember' => $member,
            ]);
            return Response::html($html, 400);
        } catch (Throwable $error) {
            $reference = ErrorReporter::report($error, 'member.calendar_summary');
            $html = $this->renderView('error.php', [
                'title' => 'Ringkasan Tidak Tersedia',
                'heading' => 'Ringkasan belum dapat dibuat',
                'message' => "Terjadi kesalahan internal. Referensi: {$reference}",
                'currentMember' => $member,
            ]);
            return Response::html($html, 500);
        }

        $dto = $monthDtos[0];
        $periodStart = $monthDtos[0]['month_label'];
        $periodEnd = $monthDtos[count($monthDtos) - 1]['month_label'];

        $payload = [
            'schema_version' => '1.1.0',
            'member_id' => $member['id'] ?? null,
            'member_name' => $member['identity']['name'] ?? '',
            'mode' => $dto['mode'],
            'activity_context' => $dto['activity_context'],
            'period' => [
                'start_month' => $allowedMonths[0],
                'end_month' => $allowedMonths[count($allowedMonths) - 1],
                'label' => "{$periodStart} – {$periodEnd}",
                'months' => array_map(static fn(array $monthDto): array => [
                    'month' => $monthDto['month'],
                    'month_label' => $monthDto['month_label'],
                ], $monthDtos),
            ],
            'generated_at' => $this->clock->utcIso(),
            'recommended_by_month' => array_map(static fn(array $monthGroup): array => [
                'month' => $monthGroup['month'],
                'month_label' => $monthGroup['month_label'],
                'recommended_days' => array_map(static fn(array $day): array => [
                    'date' => $day['calendar_date'],
                    'day_name' => $day['day_name_id'],
                    'status' => $day['status_label'],
                    'quality_tier' => $day['status_label'],
                    'score' => $day['activity_score'] ?? null,
                    'wib_interval' => $day['wib_interval_label'],
                    'day_pillar' => $day['day_pillar'],
                ], $monthGroup['days']),
            ], $recommendedByMonth),
            'recommended_days' => array_map(static fn(array $day): array => [
                'date' => $day['calendar_date'],
                'day_name' => $day['day_name_id'],
                'status' => $day['status_label'],
                'quality_tier' => $day['status_label'],
                'score' => $day['activity_score'] ?? null,
                'wib_interval' => $day['wib_interval_label'],
                'day_pillar' => $day['day_pillar'],
            ], $recommendedDays),
        ];

        if (($query['format'] ?? '') === 'json') {
            $filename = "ringkasan-{$dto['mode']}-3-bulan-{$allowedMonths[0]}-sd-{$allowedMonths[count($allowedMonths) - 1]}.json";
            return Response::json($payload)
                ->withHeader('Content-Disposition', 'attachment; filename="' . $filename . '"');
        }

        $csrfToken = $this->getOrCreateCsrfToken($cookies);
        $html = $this->renderView('calendar_summary.php', [
            'title' => 'Ringkasan 3 Bulan ' . (string)($dto['mode_meta']['label'] ?? ($dto['mode'] === 'bisnis' ? 'Buka Usaha' : 'Beramal')),
            'activeNav' => 'kalender',
            'currentMember' => $member,
            'dto' => $dto,
            'recommendedDays' => $recommendedDays,
            'recommendedByMonth' => $recommendedByMonth,
            'periodLabel' => "{$periodStart} – {$periodEnd}",
            'previewBanner' => $previewBanner,
            'csrfToken' => $csrfToken,
        ]);
        return Response::html($html);
    }

    /**
     * Arsip dokumen privat per member. Metadata disimpan di luar public webroot.
     */
    private function showDocuments(array $query, array $cookies): Response
    {
        $previewData = $this->resolveAdminPreview($query, $cookies);
        $member = $previewData['member'] ?? null;
        $previewBanner = $previewData
            ? "Mode Pratinjau Member: " . ($member['identity']['name'] ?? '') . " (" . ($member['username_normalized'] ?? '') . ")"
            : null;

        if (!$member) {
            $session = $this->resolveMemberSession($cookies);
            if (!$session) {
                return Response::redirect('/login', 303);
            }
            $member = $this->memberRepo->findById($session['subject_id']);
        }

        if (!$member || empty($member['active'])) {
            return Response::redirect('/login', 303);
        }

        $documents = $this->loadMemberDocuments((string)$member['id']);
        $previewSuffix = $previewData
            ? '&preview_member_id=' . rawurlencode((string)($member['id'] ?? ''))
            : '';
        if (in_array('beramal', $member['sections'] ?? [], true)) {
            array_unshift($documents, [
                'id' => 'live-calendar-beramal-3-months',
                'type' => 'summary',
                'format' => 'LIVE',
                'title' => 'Kalender Amal 3 Bulan',
                'description' => 'Ringkasan hari baik amal untuk 3 bulan berjalan. Buka lalu klik Cetak / Simpan PDF.',
                'updated_at_label' => 'Live',
                'size_label' => 'Siap cetak PDF',
                'href' => '/kalender/ringkasan?mode=beramal' . $previewSuffix,
            ]);
        }
        if (in_array('hari_bisnis', $member['sections'] ?? [], true)) {
            array_unshift($documents, [
                'id' => 'live-calendar-business-3-months',
                'type' => 'summary',
                'format' => 'LIVE',
                'title' => 'Kalender Buka Usaha 3 Bulan',
                'description' => 'Ringkasan hari baik untuk membuka usaha selama 3 bulan. Buka lalu pilih Cetak / Simpan PDF.',
                'updated_at_label' => 'Live',
                'size_label' => 'Siap cetak PDF',
                'href' => '/kalender/ringkasan?mode=bisnis' . $previewSuffix,
            ]);
        }
        if (in_array('feng_shui_kerja', $member['sections'] ?? [], true)) {
            $previewQuery = $previewData
                ? '?preview_member_id=' . rawurlencode((string)($member['id'] ?? ''))
                : '';
            array_unshift($documents, [
                'id' => 'live-feng-shui-kerja',
                'type' => 'analysis',
                'format' => 'LIVE',
                'title' => 'Analisa Feng Shui Kerja & Lingkungan Fisik',
                'description' => 'Dokumen hidup yang sama dengan halaman cetak. Buka lalu klik Cetak / Simpan PDF.',
                'updated_at_label' => 'Live',
                'size_label' => 'Siap cetak PDF',
                'href' => '/dokumen/feng-shui-kerja' . $previewQuery,
            ]);
        }

        $csrfToken = $this->getOrCreateCsrfToken($cookies);
        $html = $this->renderView('documents.php', [
            'title' => 'Dokumen',
            'activeNav' => 'dokumen',
            'currentMember' => $member,
            'documents' => $documents,
            'previewBanner' => $previewBanner,
            'csrfToken' => $csrfToken,
        ]);
        return Response::html($html);
    }

    private function showFengShuiDocument(array $query, array $cookies): Response
    {
        $previewData = $this->resolveAdminPreview($query, $cookies);
        $member = $previewData['member'] ?? null;
        $previewBanner = $previewData
            ? "Mode Pratinjau Member: " . ($member['identity']['name'] ?? '') . " (" . ($member['username_normalized'] ?? '') . ")"
            : null;

        if (!$member) {
            $session = $this->resolveMemberSession($cookies);
            if (!$session) {
                return Response::redirect('/login', 303);
            }
            $member = $this->memberRepo->findById($session['subject_id']);
        }

        if (!$member || empty($member['active'])) {
            return Response::redirect('/login', 303);
        }

        if (!in_array('feng_shui_kerja', $member['sections'] ?? [], true)) {
            return Response::html("<h1>404 Dokumen Tidak Ditemukan</h1><p>Dokumen ini tidak tersedia untuk akun Anda.</p><a href='/dokumen'>Kembali ke Dokumen</a>", 404);
        }

        $section = [
            'key' => 'feng_shui_kerja',
            'title' => 'Analisa Feng Shui Kerja & Lingkungan Fisik',
        ];

        $html = $this->renderView('feng_shui_kerja.php', [
            'title' => 'Analisa Feng Shui Kerja',
            'activeNav' => 'dokumen',
            'currentMember' => $member,
            'section' => $section,
            'dto' => $this->fengShuiService->buildForMember($member),
            'previewBanner' => $previewBanner,
            'routeBase' => '/dokumen',
            'csrfToken' => $this->getOrCreateCsrfToken($cookies),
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
        $rawSession = (string)($cookies[self::COOKIE_MEMBER_SESSION] ?? '');
        if ($rawSession !== '') {
            return $this->csrf->forSession($rawSession, 'member');
        }
        $token = $cookies[self::COOKIE_CSRF_NAME] ?? null;
        if (!$token || !$this->csrf->isWellFormed((string)$token)) {
            $token = bin2hex(random_bytes(32));
        }
        return $token;
    }

    private function loadMemberDocuments(string $memberId): array
    {
        if (!preg_match('/^[a-zA-Z0-9_-]+$/', $memberId)) {
            return [];
        }

        $path = rtrim((string)$this->config->get('PRIVATE_STORAGE_ROOT'), '/\\')
            . DIRECTORY_SEPARATOR . 'member-content'
            . DIRECTORY_SEPARATOR . 'documents'
            . DIRECTORY_SEPARATOR . $memberId . '.json';

        if (!is_file($path)) {
            return [];
        }

        $decoded = json_decode((string)file_get_contents($path), true);
        return is_array($decoded['documents'] ?? null) ? array_values($decoded['documents']) : [];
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
