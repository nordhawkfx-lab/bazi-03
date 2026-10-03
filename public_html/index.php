<?php

declare(strict_types=1);

/**
 * Public Webroot Entry Point - Portal Member BaZi Life Path (v0.5)
 */

require_once dirname(__DIR__) . '/vendor/autoload.php';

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
use App\RuleEngine\RuleEvaluator;
use App\Storage\AdminRepository;
use App\Storage\AuthIndexRepository;
use App\Storage\FlockMutex;
use App\Storage\MemberRepository;
use App\Storage\TransactionManager;

$config = Config::load(dirname(__DIR__) . '/app/config/app.php');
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
    $clock
);

// Inisialisasi Controller Kalender
$calendarSourceDir = dirname(__DIR__) . '/docs/BaZi-Antigravity-v0_5/source-calendar';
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
    $config
);

// Inisialisasi Controller Panduan & Konten Eksklusif
$registryPath = dirname(__DIR__) . '/app/data/registry.json';
$contentRootDir = dirname(__DIR__) . '/app/content';
$htmlSanitizer = new HtmlSanitizer();
$contentService = new ContentService($registryPath, $contentRootDir, $htmlSanitizer);

$contentController = new ContentController(
    $contentService,
    $memberRepo,
    $sessionService,
    $config
);

// Routing dispatch
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$uri = $_SERVER['REQUEST_URI'] ?? '/';
$cookies = $_COOKIE ?? [];

// Rute Admin
if (str_starts_with($uri, '/admin') || str_starts_with($uri, '/actions/admin')) {
    $response = $adminController->handle($method, $uri, $_GET, $_POST, $cookies);
    $response->send();
    exit;
}

// Rute Logout: Cek apakah sesi aktif adalah admin atau member
if ($uri === '/actions/logout') {
    if (isset($cookies[AdminController::COOKIE_SESSION_NAME]) && !isset($cookies[CalendarController::COOKIE_MEMBER_SESSION])) {
        $response = $adminController->handle($method, $uri, $_GET, $_POST, $cookies);
    } else {
        $response = $calendarController->handle($method, $uri, $_GET, $_POST, $cookies);
    }
    $response->send();
    exit;
}

// Rute Panduan & Live Revocation Polling API
if (str_starts_with($uri, '/panduan') || $uri === '/api/me/entitlements') {
    $response = $contentController->handle($method, $uri, $_GET, $_POST, $cookies);
    $response->send();
    exit;
}

// Rute Member Kalender & Publik
$response = $calendarController->handle($method, $uri, $_GET, $_POST, $cookies);
$response->send();
