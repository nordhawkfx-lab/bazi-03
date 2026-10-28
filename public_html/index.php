<?php

declare(strict_types=1);

/**
 * Public Webroot Entry Point - Portal Member BaZi Life Path (v0.5)
 */

if (PHP_SAPI === 'cli-server') {
    $filePath = __DIR__ . parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);
    if (is_file($filePath)) {
        return false;
    }
}

// Fail closed sebelum autoload/config: detail bootstrap tidak pernah dikirim ke browser.
ini_set('display_errors', '0');
ini_set('log_errors', '1');

$rootCandidates = [];
$configuredRoot = getenv('BAZI_PORTAL_ROOT');
if (is_string($configuredRoot) && trim($configuredRoot) !== '') {
    $rootCandidates[] = trim($configuredRoot);
}
$rootCandidates[] = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'bazi-portal';
$rootCandidates[] = dirname(__DIR__);
$applicationRoot = null;
foreach ($rootCandidates as $candidate) {
    $resolved = realpath($candidate);
    if ($resolved !== false
        && is_file($resolved . DIRECTORY_SEPARATOR . 'vendor' . DIRECTORY_SEPARATOR . 'autoload.php')
        && is_dir($resolved . DIRECTORY_SEPARATOR . 'app')
    ) {
        $applicationRoot = $resolved;
        break;
    }
}
if ($applicationRoot === null) {
    http_response_code(503);
    error_log('[blp-bootstrap] Root aplikasi portal tidak ditemukan.');
    echo 'Portal sedang tidak tersedia.';
    exit;
}

require_once $applicationRoot . '/vendor/autoload.php';

use App\Admin\AdminController;
use App\Admin\MemberAdminService;
use App\Audit\AuditLogger;
use App\Auth\OtpChallengeService;
use App\Auth\SessionService;
use App\Calendar\CalendarAdapter;
use App\Calendar\CalendarController;
use App\Calendar\CalendarPresenter;
use App\Content\ContentController;
use App\Content\ContentService;
use App\Content\HtmlSanitizer;
use App\Core\Config;
use App\Core\SystemClock;
use App\Email\EmailLogRepository;
use App\Email\OtpEmailService;
use App\Email\ResendTransport;
use App\Email\SmtpTransport;
use App\Email\ResendWebhookController;
use App\FengShui\FengShuiWorkService;
use App\RuleEngine\RuleEvaluator;
use App\Security\CsrfService;
use App\Security\LoginThrottleService;
use App\Security\SecretFlashService;
use App\Storage\AdminRepository;
use App\Storage\AuthIndexRepository;
use App\Storage\FlockMutex;
use App\Storage\MemberRepository;
use App\Storage\TransactionManager;

$config = Config::load($applicationRoot . '/app/config/app.php');
$isProduction = $config->isProduction();
ini_set('display_errors', $isProduction ? '0' : '1');
$storageRoot = (string)$config->get('PRIVATE_STORAGE_ROOT');
$clock = new SystemClock();

// Inisialisasi Storage & Services
$mutex = new FlockMutex($storageRoot . DIRECTORY_SEPARATOR . 'locks');
$txManager = new TransactionManager($storageRoot, $mutex, $clock);
$memberRepo = new MemberRepository($storageRoot, $clock);
$adminRepo = new AdminRepository($storageRoot, $clock);
$authIndex = new AuthIndexRepository($storageRoot, $clock);
$sessionService = new SessionService($storageRoot, $clock, $authIndex);
$otpService = new OtpChallengeService($storageRoot, $clock, (string)$config->get('OTP_HMAC_KEY'));
$auditLogger = new AuditLogger($storageRoot, $clock);
$csrfService = new CsrfService((string)$config->get('OTP_HMAC_KEY'));
$loginThrottle = new LoginThrottleService($storageRoot, $clock);
$secretFlash = new SecretFlashService($storageRoot, (string)$config->get('OTP_HMAC_KEY'), $clock);
$emailLogs = new EmailLogRepository($storageRoot, $clock);
$otpEmailService = null;
if ((bool)$config->get('EMAIL_DELIVERY_ENABLED', false)) {
    $smtpHost = (string)$config->get('SMTP_HOST', '');
    if ($smtpHost !== '') {
        $emailTransport = new SmtpTransport(
            $smtpHost,
            (int)$config->get('SMTP_PORT', 465),
            (string)$config->get('SMTP_USERNAME', ''),
            (string)$config->get('SMTP_PASSWORD', ''),
            (string)$config->get('SENDER_EMAIL', ''),
            (string)$config->get('SENDER_NAME', 'Life Path Private')
        );
    } else {
        $emailTransport = new ResendTransport(
            (string)$config->get('RESEND_API_KEY', ''),
            (string)$config->get('SENDER_EMAIL', ''),
            (string)$config->get('SENDER_NAME', 'Life Path Private')
        );
    }
    $otpEmailService = new OtpEmailService($emailTransport, $emailLogs);
}
$resendWebhookController = new ResendWebhookController(
    $emailLogs,
    (string)$config->get('RESEND_WEBHOOK_SECRET', '')
);

// Inisialisasi Controller Admin
$memberAdminService = new MemberAdminService(
    $txManager,
    $memberRepo,
    $adminRepo,
    $authIndex,
    $sessionService,
    $otpService,
    $auditLogger,
    $clock
);

$adminController = new AdminController(
    $memberAdminService,
    $sessionService,
    $config,
    $clock,
    $otpEmailService,
    $emailLogs,
    $csrfService,
    $secretFlash,
    $loginThrottle,
    $txManager
);

// Inisialisasi Controller Kalender
$calendarSourceDir = $applicationRoot . '/app/data/calendar';
$calendarAdapter = new CalendarAdapter();
$ruleEvaluator = new RuleEvaluator();
$calendarPresenter = new CalendarPresenter(
    $calendarAdapter,
    $ruleEvaluator,
    $clock,
    $calendarSourceDir
);

$calendarController = new CalendarController(
    $calendarPresenter,
    $memberRepo,
    $authIndex,
    $sessionService,
    $txManager,
    $clock,
    $config,
    $csrfService,
    $loginThrottle
);

// Inisialisasi Controller Panduan & Konten Eksklusif
$registryPath = $applicationRoot . '/app/data/registry.json';
$contentRootDir = $applicationRoot . '/app/content';
$htmlSanitizer = new HtmlSanitizer();
$contentService = new ContentService($registryPath, $contentRootDir, $htmlSanitizer);
$fengShuiService = new FengShuiWorkService();

$contentController = new ContentController(
    $contentService,
    $memberRepo,
    $sessionService,
    $config,
    $fengShuiService,
    $csrfService,
    $clock
);

// Routing dispatch
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$uri = $_SERVER['REQUEST_URI'] ?? '/';
$cookies = $_COOKIE ?? [];
$path = parse_url($uri, PHP_URL_PATH) ?: '/';
$clientIp = (string)($_SERVER['REMOTE_ADDR'] ?? 'unknown');

// Webhook publik Resend. Otorisasi menggunakan signature Svix tanpa sesi browser.
if ($path === '/webhooks/resend') {
    $headers = function_exists('getallheaders') ? getallheaders() : [];
    if (!is_array($headers)) {
        $headers = [];
    }
    foreach ($_SERVER as $key => $value) {
        if (str_starts_with($key, 'HTTP_')) {
            $name = str_replace(' ', '-', ucwords(strtolower(str_replace('_', ' ', substr($key, 5)))));
            $headers[$name] = (string)$value;
        }
    }
    $response = $resendWebhookController->handle($method, (string)file_get_contents('php://input'), $headers);
    $response->send();
    exit;
}

// Rute Admin
if (str_starts_with($uri, '/admin') || str_starts_with($uri, '/actions/admin')) {
    $response = $adminController->handle($method, $uri, $_GET, $_POST, $cookies, $clientIp, $_FILES ?? []);
    $response->send();
    exit;
}

// Rute Logout: Cek apakah sesi aktif adalah admin atau member
if ($uri === '/actions/logout') {
    if (isset($cookies[AdminController::COOKIE_SESSION_NAME]) && !isset($cookies[CalendarController::COOKIE_MEMBER_SESSION])) {
        $response = $adminController->handle($method, $uri, $_GET, $_POST, $cookies, $clientIp);
    } else {
        $response = $calendarController->handle($method, $uri, $_GET, $_POST, $cookies, $clientIp);
    }
    $response->send();
    exit;
}

// Rute Panduan & Live Revocation Polling API
if (str_starts_with($uri, '/panduan') || str_starts_with($uri, '/insight') || $uri === '/api/me/entitlements') {
    $response = $contentController->handle($method, $uri, $_GET, $_POST, $cookies);
    $response->send();
    exit;
}

// Rute Member Kalender & Publik
$response = $calendarController->handle($method, $uri, $_GET, $_POST, $cookies, $clientIp);
$response->send();
