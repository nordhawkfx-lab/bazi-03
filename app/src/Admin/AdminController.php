<?php

declare(strict_types=1);

namespace App\Admin;

use App\Auth\AccessPolicy;
use App\Auth\OtpChallengeService;
use App\Auth\SessionService;
use App\Core\ClockInterface;
use App\Core\Config;
use App\Email\EmailLogRepository;
use App\Email\OtpEmailService;
use App\Http\Response;
use App\Security\CsrfService;
use App\Security\ErrorReporter;
use App\Security\LoginThrottleService;
use App\Security\SecretFlashService;
use App\Storage\TransactionContext;
use App\Storage\TransactionManager;
use App\Storage\VersionConflictException;
use InvalidArgumentException;
use Throwable;

final class AdminController
{
    private MemberAdminService $adminService;
    private SessionService $sessionService;
    private Config $config;
    private ClockInterface $clock;
    private ?OtpEmailService $otpEmailService;
    private ?EmailLogRepository $emailLogs;
    private CsrfService $csrf;
    private SecretFlashService $secretFlash;
    private LoginThrottleService $throttle;
    private ?TransactionManager $txManager;
    /** @var array<string,string> */
    private array $requestCookies = [];
    private string $clientIp = 'unknown';
    private string $viewsDir;

    public const COOKIE_SESSION_NAME = 'blp_admin_sess';
    public const COOKIE_CHALLENGE_NAME = 'blp_admin_challenge';
    public const COOKIE_PREAUTH_CSRF = 'blp_admin_csrf';
    public const COOKIE_FLASH_REFERENCE = 'blp_display_ref';

    public function __construct(
        MemberAdminService $adminService,
        SessionService $sessionService,
        Config $config,
        ClockInterface $clock,
        ?OtpEmailService $otpEmailService = null,
        ?EmailLogRepository $emailLogs = null,
        ?CsrfService $csrf = null,
        ?SecretFlashService $secretFlash = null,
        ?LoginThrottleService $throttle = null,
        ?TransactionManager $txManager = null
    ) {
        $this->adminService = $adminService;
        $this->sessionService = $sessionService;
        $this->config = $config;
        $this->clock = $clock;
        $this->otpEmailService = $otpEmailService;
        $this->emailLogs = $emailLogs;
        $storageRoot = (string)$config->get('PRIVATE_STORAGE_ROOT');
        $masterSecret = (string)$config->get('OTP_HMAC_KEY');
        $this->csrf = $csrf ?? new CsrfService($masterSecret);
        $this->secretFlash = $secretFlash ?? new SecretFlashService($storageRoot, $masterSecret, $clock);
        $this->throttle = $throttle ?? new LoginThrottleService($storageRoot, $clock);
        $this->txManager = $txManager;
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
        array $cookies = [],
        string $clientIp = 'unknown',
        array $files = []
    ): Response {
        $this->requestCookies = $cookies;
        $this->clientIp = $clientIp !== '' ? $clientIp : 'unknown';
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
            if (!$this->validPreAuthCsrf($body, $cookies)) {
                return $this->csrfFailure();
            }
            return $this->handleLogin($body);
        }
        if ($method === 'GET' && $path === '/admin/verifikasi') {
            return $this->showVerify($cookies);
        }
        if ($method === 'POST' && $path === '/actions/admin/otp/verify') {
            if (!$this->validPreAuthCsrf($body, $cookies)) {
                return $this->csrfFailure();
            }
            return $this->handleVerify($body, $cookies);
        }
        if ($method === 'POST' && $path === '/actions/logout') {
            if (!$this->validSessionCsrf($body, $cookies)) {
                return $this->csrfFailure();
            }
            return $this->handleLogout($cookies);
        }

        // 2. Seluruh rute di bawah ini memerlukan otentikasi admin
        $adminSession = $this->resolveAdminSession($cookies);
        if (!$adminSession) {
            return Response::redirect('/admin/login', 303);
        }
        if ($method === 'POST' && !$this->validSessionCsrf($body, $cookies)) {
            return $this->csrfFailure();
        }

        // Rute Literal Member didahulukan sebelum regex parameter
        if ($method === 'GET' && $path === '/admin/hari-de') {
            return $this->showDeRemedyCalendar($adminSession, $query);
        }
        if ($method === 'GET' && $path === '/admin/members') {
            return $this->showMembersList($adminSession, $query, $cookies);
        }
        if ($method === 'GET' && $path === '/admin/members/new') {
            return $this->showMemberNew($adminSession);
        }
        if ($method === 'GET' && $path === '/admin/members/import') {
            return $this->showMemberImport($adminSession);
        }
        if ($method === 'GET' && $path === '/admin/members/import/example') {
            return $this->downloadMemberImportExample();
        }
        if ($method === 'POST' && $path === '/actions/admin/members/create') {
            return $this->handleMemberCreate($adminSession, $body);
        }
        if ($method === 'POST' && $path === '/actions/admin/members/import') {
            return $this->handleMemberImport($adminSession, $files['json_file'] ?? null);
        }
        if ($method === 'GET' && $path === '/admin/members/deleted') {
            return $this->showDeletedMembers($adminSession);
        }
        if ($method === 'GET' && $path === '/admin/email') {
            return $this->showEmailLog($adminSession);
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

    private function showLogin(array $cookies, ?string $flashError = null, int $status = 200): Response
    {
        if ($this->resolveAdminSession($cookies)) {
            return Response::redirect('/admin/members', 303);
        }

        $csrfToken = (string)($cookies[self::COOKIE_PREAUTH_CSRF] ?? '');
        if (!$this->csrf->isWellFormed($csrfToken)) {
            $csrfToken = $this->csrf->newToken();
        }
        $html = $this->renderView('login.php', [
            'title' => 'Login Admin',
            'csrfToken' => $csrfToken,
            'flashError' => $flashError,
        ]);
        return Response::html($html, $status)
            ->withCookie(self::COOKIE_PREAUTH_CSRF, $csrfToken, time() + 86400, '/', '', true, true, 'Lax');
    }

    private function handleLogin(array $body): Response
    {
        $username = trim($body['username'] ?? '');
        $password = $body['password'] ?? '';
        $throttleKey = 'admin-password:' . mb_strtolower($username);
        $retryAfter = $this->throttle->retryAfter($throttleKey, $this->clientIp);
        if ($retryAfter > 0) {
            return Response::html('<h1>Terlalu banyak percobaan</h1><p>Silakan tunggu sebelum mencoba kembali.</p>', 429)
                ->withHeader('Retry-After', (string)$retryAfter);
        }

        try {
            $result = $this->adminService->authenticateAdmin($username, $password);
            $this->throttle->clear($throttleKey, $this->clientIp);
        } catch (Throwable) {
            $this->throttle->recordFailure($throttleKey, $this->clientIp);
            $html = $this->renderView('login.php', [
                'title' => 'Login Admin',
                'csrfToken' => $this->getCsrfToken(),
                'flashError' => 'Username atau password admin salah.',
            ]);
            return Response::html($html, 401);
        }

        if ((bool)$this->config->get('EMAIL_DELIVERY_ENABLED', false)) {
            try {
                if ($this->otpEmailService === null) {
                    throw new \RuntimeException('Layanan email belum tersedia.');
                }
                $this->otpEmailService->sendAdminLoginOtp(
                    (string)($result['email'] ?? ''),
                    (string)($result['admin_name'] ?? ''),
                    (string)$result['code'],
                    (string)$result['expires_at'],
                    (string)$result['admin_id']
                );
            } catch (Throwable $mailError) {
                if ($this->config->get('APP_ENV') === 'production') {
                    $html = $this->renderView('login.php', [
                        'title' => 'Login Admin',
                        'csrfToken' => $this->getCsrfToken(),
                        'flashError' => 'Kode OTP belum dapat dikirim. Silakan coba lagi beberapa saat.',
                    ]);
                    return Response::html($html, 503);
                }
                error_log('[DEV WARNING] Pengiriman email OTP gagal di non-production: ' . $mailError->getMessage());
            }
        }

        // Simpan challenge_id di cookie sementara (pre-auth)
        $nextCsrf = $this->csrf->newToken();
        $response = Response::redirect('/admin/verifikasi', 303)
            ->withCookie(self::COOKIE_CHALLENGE_NAME, $result['challenge_id'], time() + 3600, '/', '', true, true, 'Lax')
            ->withCookie(self::COOKIE_PREAUTH_CSRF, $nextCsrf, time() + 86400, '/', '', true, true, 'Lax');

        if ($this->config->get('APP_ENV') !== 'production' && !empty($result['code'])) {
            $response = $response->withCookie('blp_dev_otp', $result['code'], time() + 3600);
        }

        return $response;
    }

    private function showVerify(array $cookies, ?string $flashError = null, int $status = 200): Response
    {
        $challengeId = $cookies[self::COOKIE_CHALLENGE_NAME] ?? '';
        if ($challengeId === '') {
            return Response::redirect('/admin/login', 303);
        }

        $devOtp = ($this->config->get('APP_ENV') !== 'production') ? ($cookies['blp_dev_otp'] ?? null) : null;
        $csrfToken = (string)($cookies[self::COOKIE_PREAUTH_CSRF] ?? '');
        if (!$this->csrf->isWellFormed($csrfToken)) {
            $csrfToken = $this->csrf->newToken();
        }

        $html = $this->renderView('verify.php', [
            'title' => 'Verifikasi OTP Admin',
            'challengeId' => $challengeId,
            'devOtp' => $devOtp,
            'csrfToken' => $csrfToken,
            'flashError' => $flashError,
        ]);
        return Response::html($html, $status)
            ->withCookie(self::COOKIE_PREAUTH_CSRF, $csrfToken, time() + 86400, '/', '', true, true, 'Lax');
    }

    private function handleVerify(array $body, array $cookies): Response
    {
        $challengeId = $body['challenge_id'] ?? $cookies[self::COOKIE_CHALLENGE_NAME] ?? '';
        $code = trim($body['code'] ?? '');
        $throttleKey = 'admin-otp:' . $challengeId;
        $retryAfter = $this->throttle->retryAfter($throttleKey, $this->clientIp);
        if ($retryAfter > 0) {
            return Response::html('<h1>Terlalu banyak percobaan</h1><p>Silakan tunggu sebelum mencoba kembali.</p>', 429)
                ->withHeader('Retry-After', (string)$retryAfter);
        }

        try {
            $sessionResult = $this->adminService->verifyAdminOtp($challengeId, $code);
            $token = $sessionResult['token'];
            $this->throttle->clear($throttleKey, $this->clientIp);

            return Response::redirect('/admin/members', 303)
                ->withCookie(self::COOKIE_SESSION_NAME, $token, time() + SessionService::ADMIN_ABSOLUTE_TTL)
                ->withCookie(self::COOKIE_CHALLENGE_NAME, '', time() - 3600)
                ->withCookie(self::COOKIE_PREAUTH_CSRF, '', time() - 3600)
                ->withCookie('blp_dev_otp', '', time() - 3600); // Bersihkan challenge & dev OTP
        } catch (Throwable) {
            $this->throttle->recordFailure($throttleKey, $this->clientIp);
            $devOtp = ($this->config->get('APP_ENV') !== 'production') ? ($cookies['blp_dev_otp'] ?? null) : null;
            $html = $this->renderView('verify.php', [
                'title' => 'Verifikasi OTP Admin',
                'challengeId' => $challengeId,
                'devOtp' => $devOtp,
                'csrfToken' => $this->getCsrfToken(),
                'flashError' => 'Kode OTP salah atau telah kadaluarsa.',
            ]);
            return Response::html($html, 401);
        }
    }

    private function handleLogout(array $cookies): Response
    {
        $rawToken = (string)($cookies[self::COOKIE_SESSION_NAME] ?? '');
        if ($rawToken !== '' && $this->txManager !== null) {
            try {
                $this->txManager->transactional(function (TransactionContext $ctx) use ($rawToken): void {
                    $this->sessionService->revokeSession($ctx, $rawToken);
                });
            } catch (Throwable) {
                // Cookie tetap dibersihkan; sesi akan kedaluwarsa bila storage sedang bermasalah.
            }
        }
        return Response::redirect('/admin/login', 303)
            ->withCookie(self::COOKIE_SESSION_NAME, '', time() - 3600)
            ->withCookie(self::COOKIE_CHALLENGE_NAME, '', time() - 3600)
            ->withCookie(self::COOKIE_PREAUTH_CSRF, '', time() - 3600);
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

        // Cookie hanya berisi reference acak. Secret terenkripsi di server dan langsung dihapus saat dibaca.
        $flashReference = (string)($cookies[self::COOKIE_FLASH_REFERENCE] ?? '');
        $displayPassword = null;
        $bulkImportResult = null;
        if ($flashReference !== '') {
            $flash = $this->secretFlash->consume(
                $flashReference,
                (string)($cookies[self::COOKIE_SESSION_NAME] ?? '')
            );
            $displayPassword = $flash['secret'] ?? null;
            if (is_string($displayPassword)) {
                $decoded = json_decode($displayPassword, true);
                if (is_array($decoded) && ($decoded['type'] ?? '') === 'bulk_member_import_v1') {
                    $bulkImportResult = $decoded;
                    $displayPassword = null;
                }
            }
        }

        $html = $this->renderView('members_list.php', [
            'title' => 'Daftar Member',
            'activeNav' => 'members',
            'currentAdmin' => $adminSession,
            'members' => $members,
            'filters' => $filters,
            'displayPassword' => $displayPassword,
            'bulkImportResult' => $bulkImportResult,
            'invitationStatus' => in_array(($query['invite'] ?? ''), ['sent', 'failed', 'disabled', 'credential_error'], true)
                ? (string)$query['invite']
                : null,
            'importStatus' => in_array(($query['import'] ?? ''), ['credential_error'], true)
                ? (string)$query['import']
                : null,
            'csrfToken' => $this->getCsrfToken(),
        ]);

        $response = Response::html($html);
        if ($flashReference !== '') {
            $response = $response->withCookie(self::COOKIE_FLASH_REFERENCE, '', time() - 3600);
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
            'defaultAccessStart' => $this->clock->localDate(),
            'csrfToken' => $this->getCsrfToken(),
        ]);
        return Response::html($html);
    }

    private function showMemberImport(array $adminSession, ?string $flashError = null, int $status = 200): Response
    {
        $html = $this->renderView('member_import.php', [
            'title' => 'Impor Member dari JSON',
            'activeNav' => 'members',
            'currentAdmin' => $adminSession,
            'flashError' => $flashError,
            'csrfToken' => $this->getCsrfToken(),
        ]);
        return Response::html($html, $status);
    }

    private function downloadMemberImportExample(): Response
    {
        $example = [
            'schema_version' => '1.0',
            'members' => [[
                'name' => 'Budi Santoso',
                'username' => 'budi.santoso',
                'email' => 'budi@example.com',
                'pilar_hari_natal' => [
                    'batang' => 'Kayu Yang',
                    'cabang' => 'Tikus',
                ],
                'yong_shen' => ['api'],
                'ji_shen' => ['air'],
                'birth_profile' => [
                    'date' => '1990-05-17',
                    'time' => '08:30',
                    'timezone' => '+07:00',
                    'place' => 'Jakarta',
                    'jenis_kelamin' => 'laki-laki',
                ],
                'access_start_date' => $this->clock->localDate(),
                'retention_months' => 12,
                'sections' => ['hari_bisnis', 'feng_shui_kerja'],
                'active' => true,
            ]],
        ];

        return Response::json($example)->withHeader(
            'Content-Disposition',
            'attachment; filename="contoh-import-member.json"'
        );
    }

    private function handleMemberImport(array $adminSession, mixed $upload): Response
    {
        try {
            $rows = $this->readMemberImportUpload($upload);
            $results = $this->adminService->importMembers($adminSession, $rows);
            $credentials = [];

            foreach ($results as $result) {
                $member = $result['member'];
                $invitationStatus = 'disabled';
                if ((bool)$this->config->get('EMAIL_DELIVERY_ENABLED', false)) {
                    try {
                        if ($this->otpEmailService === null) {
                            throw new \RuntimeException('Layanan email belum tersedia.');
                        }
                        $this->otpEmailService->sendMemberInvitation(
                            (string)($member['identity']['email'] ?? ''),
                            (string)($member['identity']['name'] ?? ''),
                            (string)($member['username_normalized'] ?? ''),
                            (string)$result['display_password'],
                            rtrim((string)$this->config->get('APP_BASE_URL'), '/') . '/login',
                            (string)($member['id'] ?? '')
                        );
                        $invitationStatus = 'sent';
                    } catch (Throwable $error) {
                        ErrorReporter::report($error, 'admin.member_import_invitation');
                        $invitationStatus = 'failed';
                    }
                }

                $credentials[] = [
                    'name' => (string)($member['identity']['name'] ?? ''),
                    'username' => (string)($member['username_normalized'] ?? ''),
                    'email' => (string)($member['identity']['email'] ?? ''),
                    'password' => (string)$result['display_password'],
                    'invitation_status' => $invitationStatus,
                ];
            }

            try {
                $secret = json_encode([
                    'type' => 'bulk_member_import_v1',
                    'created_count' => count($credentials),
                    'credentials' => $credentials,
                ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
                $reference = $this->secretFlash->issue(
                    (string)($this->requestCookies[self::COOKIE_SESSION_NAME] ?? ''),
                    'bulk-' . bin2hex(random_bytes(8)),
                    $secret
                );
            } catch (Throwable $error) {
                ErrorReporter::report($error, 'admin.member_import_secret_flash');
                return Response::redirect(
                    '/admin/members?import=credential_error&imported=' . count($credentials),
                    303
                );
            }

            return Response::redirect('/admin/members?imported=' . count($credentials), 303)
                ->withCookie(self::COOKIE_FLASH_REFERENCE, $reference, time() + 300, '/', '', true, true, 'Strict');
        } catch (InvalidArgumentException $error) {
            return $this->showMemberImport($adminSession, $error->getMessage(), 400);
        } catch (Throwable $error) {
            ErrorReporter::report($error, 'admin.member_import');
            return Response::html(
                '<h1>Impor tidak dapat diproses</h1><p>Terjadi kesalahan internal. Tidak ada data parsial yang disimpan.</p>',
                500
            );
        }
    }

    /** @return array<int,array<string,mixed>> */
    private function readMemberImportUpload(mixed $upload): array
    {
        if (!is_array($upload)) {
            throw new InvalidArgumentException('Pilih file JSON yang akan diimpor.', 400);
        }
        $errorCode = (int)($upload['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($errorCode !== UPLOAD_ERR_OK) {
            $message = $errorCode === UPLOAD_ERR_INI_SIZE || $errorCode === UPLOAD_ERR_FORM_SIZE
                ? 'Ukuran file melewati batas 1 MB.'
                : 'File JSON gagal diunggah. Pilih ulang file lalu coba lagi.';
            throw new InvalidArgumentException($message, 400);
        }
        $size = (int)($upload['size'] ?? 0);
        if ($size < 1 || $size > 1024 * 1024) {
            throw new InvalidArgumentException('Ukuran file harus antara 1 byte dan 1 MB.', 400);
        }
        $name = (string)($upload['name'] ?? '');
        if (strtolower(pathinfo($name, PATHINFO_EXTENSION)) !== 'json') {
            throw new InvalidArgumentException('Ekstensi file harus .json.', 400);
        }
        $tmpName = (string)($upload['tmp_name'] ?? '');
        if ($tmpName === '' || !is_file($tmpName) || (PHP_SAPI !== 'cli' && !is_uploaded_file($tmpName))) {
            throw new InvalidArgumentException('File unggahan tidak dapat dibaca.', 400);
        }
        $contents = file_get_contents($tmpName);
        if (!is_string($contents)) {
            throw new InvalidArgumentException('File unggahan tidak dapat dibaca.', 400);
        }
        if (str_starts_with($contents, "\xEF\xBB\xBF")) {
            $contents = substr($contents, 3);
        }

        try {
            $document = json_decode($contents, true, 64, JSON_THROW_ON_ERROR);
        } catch (\JsonException $error) {
            throw new InvalidArgumentException('JSON tidak valid: ' . $error->getMessage(), 400, $error);
        }
        if (!is_array($document) || array_is_list($document)) {
            throw new InvalidArgumentException('Akar JSON harus berupa object.', 400);
        }
        $unknownRootKeys = array_diff(array_keys($document), ['schema_version', 'members']);
        if ($unknownRootKeys !== []) {
            throw new InvalidArgumentException('Field akar tidak dikenal: ' . implode(', ', $unknownRootKeys) . '.', 400);
        }
        if (($document['schema_version'] ?? null) !== '1.0') {
            throw new InvalidArgumentException('schema_version harus "1.0".', 400);
        }
        if (!isset($document['members']) || !is_array($document['members']) || !array_is_list($document['members'])) {
            throw new InvalidArgumentException('Field members harus berupa array.', 400);
        }
        if ($document['members'] === [] || count($document['members']) > 100) {
            throw new InvalidArgumentException('File JSON harus memuat 1-100 member.', 400);
        }

        return $document['members'];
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
                'ming_gua' => isset($body['ming_gua']) && $body['ming_gua'] !== '' ? $body['ming_gua'] : null,
                'birth_profile' => [
                    'date' => $body['birth_date'] ?? '',
                    'time' => $body['birth_time'] ?? '',
                    'timezone' => $body['birth_timezone'] ?? '',
                    'place' => $body['birth_place'] ?? '',
                ],
                'sections' => (array)($body['sections'] ?? []),
                'active' => isset($body['active']),
            ];
            if (array_key_exists('access_start_date', $body) || array_key_exists('retention_months', $body)) {
                $payload['access_period'] = [
                    'starts_on' => $body['access_start_date'] ?? '',
                    'retention_months' => $body['retention_months'] ?? '',
                ];
            }

            $result = $this->adminService->createMember($adminSession, $payload);
            try {
                $reference = $this->secretFlash->issue(
                    (string)($this->requestCookies[self::COOKIE_SESSION_NAME] ?? ''),
                    (string)($result['member']['id'] ?? ''),
                    (string)$result['display_password']
                );
            } catch (Throwable $error) {
                ErrorReporter::report($error, 'admin.member_create_secret_flash');
                return Response::redirect('/admin/members?invite=credential_error', 303);
            }

            $invitationStatus = 'disabled';
            if ((bool)$this->config->get('EMAIL_DELIVERY_ENABLED', false)) {
                try {
                    if ($this->otpEmailService === null) {
                        throw new \RuntimeException('Layanan email belum tersedia.');
                    }
                    $this->otpEmailService->sendMemberInvitation(
                        (string)($result['member']['identity']['email'] ?? $payload['email']),
                        (string)($result['member']['identity']['name'] ?? $payload['name']),
                        (string)($result['member']['username_normalized'] ?? $payload['username']),
                        (string)$result['display_password'],
                        rtrim((string)$this->config->get('APP_BASE_URL'), '/') . '/login',
                        (string)($result['member']['id'] ?? '')
                    );
                    $invitationStatus = 'sent';
                } catch (Throwable $error) {
                    ErrorReporter::report($error, 'admin.member_invitation');
                    $invitationStatus = 'failed';
                }
            }

            return Response::redirect('/admin/members?invite=' . $invitationStatus, 303)
                ->withCookie(self::COOKIE_FLASH_REFERENCE, $reference, time() + 300, '/', '', true, true, 'Strict');
        } catch (InvalidArgumentException $e) {
            $html = $this->renderView('member_form.php', [
                'title' => 'Tambah Member Baru',
                'activeNav' => 'members',
                'currentAdmin' => $adminSession,
                'member' => $body,
                'defaultAccessStart' => $this->clock->localDate(),
                'flashError' => $e->getMessage(),
                'csrfToken' => $this->getCsrfToken(),
            ]);
            return Response::html($html, 400);
        } catch (Throwable $error) {
            $reference = ErrorReporter::report($error, 'admin.member_create');
            return Response::html("<h1>Permintaan tidak dapat diproses</h1><p>Terjadi kesalahan internal. Referensi: {$reference}</p>", 500);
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
            'defaultAccessStart' => $this->clock->localDate(),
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
            'ming_gua' => isset($body['ming_gua']) && $body['ming_gua'] !== '' ? $body['ming_gua'] : null,
            'birth_profile' => [
                'date' => $body['birth_date'] ?? '',
                'time' => $body['birth_time'] ?? '',
                'timezone' => $body['birth_timezone'] ?? '',
                'place' => $body['birth_place'] ?? '',
            ],
            'sections' => (array)($body['sections'] ?? []),
            'active' => isset($body['active']),
        ];
        if (array_key_exists('access_start_date', $body) || array_key_exists('retention_months', $body)) {
            $updates['access_period'] = [
                'starts_on' => $body['access_start_date'] ?? '',
                'retention_months' => $body['retention_months'] ?? '',
            ];
        }
        if (array_key_exists('username', $body)) {
            $updates['username'] = $body['username'];
        }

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
                'member' => $this->memberFormDraft($currentMember ?: [], $updates, $memberId),
                'defaultAccessStart' => $this->clock->localDate(),
                'conflict' => [
                    'expected_version' => $e->getExpectedVersion(),
                    'current_version' => $e->getCurrentVersion(),
                ],
                'csrfToken' => $this->getCsrfToken(),
            ]);
            return Response::html($html, 409);
        } catch (InvalidArgumentException $e) {
            $currentMember = $this->adminService->getMember($adminSession, $memberId);
            $html = $this->renderView('member_form.php', [
                'title' => 'Edit Member',
                'activeNav' => 'members',
                'currentAdmin' => $adminSession,
                'member' => $this->memberFormDraft($currentMember ?: [], $updates, $memberId),
                'defaultAccessStart' => $this->clock->localDate(),
                'flashError' => $e->getMessage(),
                'csrfToken' => $this->getCsrfToken(),
            ]);
            return Response::html($html, 400);
        } catch (Throwable $error) {
            $reference = ErrorReporter::report($error, 'admin.member_save');
            return Response::html("<h1>Permintaan tidak dapat diproses</h1><p>Terjadi kesalahan internal. Referensi: {$reference}</p>", 500);
        }
    }

    private function memberFormDraft(array $currentMember, array $updates, string $memberId): array
    {
        $draft = array_merge($currentMember, $updates);
        $draft['id'] = $memberId;
        $draft['username_normalized'] = $updates['username'] ?? ($currentMember['username_normalized'] ?? '');
        $draft['identity'] = array_merge($currentMember['identity'] ?? [], [
            'name' => $updates['name'] ?? ($currentMember['identity']['name'] ?? ''),
            'email' => $updates['email'] ?? ($currentMember['identity']['email'] ?? ''),
        ]);
        return $draft;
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
                'csrfToken' => $this->getCsrfToken(),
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
        } catch (Throwable $error) {
            ErrorReporter::report($error, 'admin.member_activation');
            return Response::redirect('/admin/members', 303);
        }
    }

    private function handleMemberResetPassword(array $adminSession, string $memberId, array $body): Response
    {
        $expectedVersion = (int)($body['expected_profile_version'] ?? 1);

        try {
            $result = $this->adminService->resetPassword($adminSession, $memberId, $expectedVersion);
            $reference = $this->secretFlash->issue(
                (string)($this->requestCookies[self::COOKIE_SESSION_NAME] ?? ''),
                $memberId,
                (string)$result['display_password']
            );

            return Response::redirect('/admin/members', 303)
                ->withCookie(self::COOKIE_FLASH_REFERENCE, $reference, time() + 300, '/', '', true, true, 'Strict');
        } catch (StepUpRequiredException $e) {
            return Response::html("<h1>Otentikasi Ulang Diperlukan (Step-Up)</h1><p>Aksi reset password memerlukan otentikasi ulang Owner ≤ 5 menit.</p><a href='/admin/members'>Kembali</a>", 403);
        } catch (AccessDeniedException $e) {
            return Response::html('<h1>403 Akses Ditolak</h1><p>Aksi ini tidak diizinkan.</p>', 403);
        } catch (Throwable $error) {
            ErrorReporter::report($error, 'admin.member_password_reset');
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
            return Response::html('<h1>403 Akses Ditolak</h1><p>Aksi ini tidak diizinkan.</p>', 403);
        } catch (Throwable $error) {
            ErrorReporter::report($error, 'admin.member_delete');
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

    private function showDeRemedyCalendar(array $adminSession, array $query): Response
    {
        $clientName = is_string($query['client_name'] ?? null) ? trim($query['client_name']) : '';
        $branch = is_string($query['branch'] ?? null) ? $query['branch'] : '';
        $startDate = is_string($query['start'] ?? null) ? $query['start'] : $this->clock->localDate();
        $report = null;
        $error = null;
        if ($query !== []) {
            try {
                if ((isset($query['client_name']) && !is_string($query['client_name'])) || mb_strlen($clientName) > 120) {
                    throw new \InvalidArgumentException('Nama klien maksimal 120 karakter.');
                }
                if ((isset($query['start']) && !is_string($query['start'])) || (isset($query['branch']) && !is_string($query['branch']))) {
                    throw new \InvalidArgumentException('Pilih shio DE dan masukkan tanggal mulai yang valid.');
                }
                $report = (new DeRemedyCalendarService(dirname(__DIR__, 2) . '/data/calendar'))->search($branch, $startDate);
            } catch (\InvalidArgumentException $e) {
                $error = $e->getMessage();
            }
        }
        return Response::html($this->renderView('de_remedy_calendar.php', [
            'title' => 'Hari DE untuk Amal & Doa',
            'activeNav' => 'hari-de',
            'currentAdmin' => $adminSession,
            'csrfToken' => $this->getCsrfToken(),
            'branches' => array_map([\App\Calendar\TongshuTranslator::class, 'branch'], DeRemedyCalendarService::BRANCHES),
            'selectedBranch' => $branch,
            'clientName' => $clientName,
            'startDate' => $startDate,
            'report' => $report,
            'error' => $error,
        ]), $error === null ? 200 : 422)->withHeader('Cache-Control', 'private, no-store');
    }

    private function showEmailLog(array $adminSession): Response
    {
        if (($adminSession['role'] ?? '') !== 'owner') {
            return Response::html('<h1>403 Akses Ditolak</h1><p>Hanya Owner yang dapat melihat riwayat email.</p>', 403);
        }

        $html = $this->renderView('email_log.php', [
            'title' => 'Riwayat Email',
            'activeNav' => 'email',
            'currentAdmin' => $adminSession,
            'emailLogs' => $this->emailLogs?->listRecent(100) ?? [],
            'csrfToken' => $this->getCsrfToken(),
        ]);
        return Response::html($html);
    }

    private function handleMemberRestore(array $adminSession, string $memberId, array $body): Response
    {
        $expectedVersion = (int)($body['expected_profile_version'] ?? 1);

        try {
            $this->adminService->restoreMember($adminSession, $memberId, $expectedVersion);
            return Response::redirect('/admin/members/deleted', 303);
        } catch (AccessDeniedException $e) {
            return Response::html('<h1>403 Akses Ditolak</h1><p>Aksi ini tidak diizinkan.</p>', 403);
        } catch (Throwable $error) {
            ErrorReporter::report($error, 'admin.member_restore');
            return Response::redirect('/admin/members/deleted', 303);
        }
    }

    private function handleStepUpStart(array $adminSession, array $body): Response
    {
        $password = $body['password'] ?? '';
        try {
            $res = $this->adminService->startStepUp($adminSession, $password);
            if ((bool)$this->config->get('EMAIL_DELIVERY_ENABLED', false)) {
                if ($this->otpEmailService === null) {
                    throw new \RuntimeException('Layanan email belum tersedia.');
                }
                $this->otpEmailService->sendAdminStepUpOtp(
                    (string)($res['email'] ?? ''),
                    (string)($res['admin_name'] ?? ''),
                    (string)$res['code'],
                    (string)$res['expires_at'],
                    (string)$res['admin_id']
                );
            }
            // Kode OTP tidak boleh keluar lewat respons JSON.
            return Response::json([
                'challenge_id' => $res['challenge_id'],
                'expires_at' => $res['expires_at'],
            ]);
        } catch (Throwable) {
            return Response::json(['error' => 'Kode konfirmasi belum dapat dikirim.'], 503);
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
        } catch (Throwable) {
            return Response::json(['error' => 'Kode OTP salah atau kadaluarsa.'], 400);
        }
    }

    private function getCsrfToken(): string
    {
        $rawSession = (string)($this->requestCookies[self::COOKIE_SESSION_NAME] ?? '');
        if ($rawSession !== '') {
            return $this->csrf->forSession($rawSession, 'admin');
        }
        $preAuth = (string)($this->requestCookies[self::COOKIE_PREAUTH_CSRF] ?? '');
        return $this->csrf->isWellFormed($preAuth) ? $preAuth : $this->csrf->newToken();
    }

    private function validPreAuthCsrf(array $body, array $cookies): bool
    {
        $submitted = (string)($body['csrf_token'] ?? '');
        $cookieToken = (string)($cookies[self::COOKIE_PREAUTH_CSRF] ?? '');
        $valid = $this->csrf->verifyDoubleSubmit($submitted, $cookieToken);
        if (!$valid && $this->config->get('APP_ENV') !== 'production') {
            error_log(sprintf(
                "[CSRF FAIL] PreAuth CSRF mismatch. Form token len: %d, Cookie token len: %d",
                strlen($submitted),
                strlen($cookieToken)
            ));
        }
        return $valid;
    }

    private function validSessionCsrf(array $body, array $cookies): bool
    {
        return $this->csrf->verifySession(
            (string)($body['csrf_token'] ?? ''),
            (string)($cookies[self::COOKIE_SESSION_NAME] ?? ''),
            'admin'
        );
    }

    private function csrfFailure(): Response
    {
        return Response::html(
            '<div style="max-width:440px;margin:50px auto;font-family:-apple-system,sans-serif;background:#161b22;color:#c9d1d9;padding:24px;border-radius:8px;border:1px solid #30363d;text-align:center;">'
            . '<h1 style="font-size:1.4rem;color:#f85149;margin-bottom:12px;">403 Permintaan Ditolak</h1>'
            . '<p style="color:#8b949e;margin-bottom:20px;">Sesi keamanan form tidak valid.</p>'
            . '<a href="/admin/login" style="display:inline-block;background:#238636;color:#fff;padding:8px 16px;border-radius:6px;text-decoration:none;font-weight:600;">Kembali ke Halaman Login</a>'
            . '</div>',
            403
        );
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
