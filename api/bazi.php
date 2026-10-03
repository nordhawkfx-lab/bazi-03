<?php
/**
 * BaZi API Proxy Endpoint
 * Bazi Life Path — DJ Nordhawk Advisory
 */

declare(strict_types=1);

// Global Exception & Error Handler to prevent blank 500s
error_reporting(E_ALL);
ini_set('display_errors', '0');

set_error_handler(function ($severity, $message, $file, $line) {
    if (!(error_reporting() & $severity)) {
        return false;
    }
    sendJsonError('PHP_RUNTIME_ERROR', "Server error: {$message} at line {$line}", 500);
});

set_exception_handler(function ($exception) {
    sendJsonError('UNHANDLED_EXCEPTION', $exception->getMessage(), 500);
});

// Set JSON Response Header
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');

// Helper: Standardized JSON Error Response
function sendJsonError(string $code, string $message, int $httpStatus = 400, array $details = []): void {
    http_response_code($httpStatus);
    $response = [
        'success' => false,
        'error' => [
            'code' => $code,
            'message' => $message
        ]
    ];
    if (!empty($details)) {
        $response['error']['details'] = $details;
    }
    echo json_encode($response, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

try {
    define('BAZI_API_INIT', true);
    $configFile = __DIR__ . '/config.php';
    if (!file_exists($configFile)) {
        sendJsonError('CONFIG_NOT_FOUND', 'File konfigurasi api/config.php tidak ditemukan.', 500);
    }
    $config = require $configFile;

    // ── 1. CORS Management ──
    $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
    $allowedOrigins = $config['allowed_origins'] ?? [];

    if ($origin && (in_array($origin, $allowedOrigins, true) || preg_match('/^https?:\/\/(localhost|127\.0\.0\.1)(:\d+)?$/', $origin))) {
        header("Access-Control-Allow-Origin: {$origin}");
        header('Access-Control-Allow-Methods: POST, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type, X-Requested-With, Accept, x-api-key');
        header('Access-Control-Max-Age: 86400');
    }

    // Handle preflight OPTIONS request
    if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
        http_response_code(204);
        exit;
    }

    // ── 2. Request Method & Content-Type Validation ──
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        sendJsonError('METHOD_NOT_ALLOWED', 'Hanya metode POST yang diizinkan.', 405);
    }

    $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
    if (!empty($contentType) && stripos($contentType, 'application/json') === false && stripos($contentType, 'text/plain') === false) {
        sendJsonError('INVALID_CONTENT_TYPE', 'Format request harus application/json.', 415);
    }

    // ── 3. Client IP Extraction & Rate Limiting ──
    function getClientIp(): string {
        $headers = [
            'HTTP_CF_CONNECTING_IP',
            'HTTP_X_FORWARDED_FOR',
            'HTTP_X_REAL_IP',
            'REMOTE_ADDR'
        ];
        foreach ($headers as $header) {
            if (!empty($_SERVER[$header])) {
                $ips = explode(',', (string)$_SERVER[$header]);
                $ip = trim($ips[0]);
                if (filter_var($ip, FILTER_VALIDATE_IP)) {
                    return $ip;
                }
            }
        }
        return '127.0.0.1';
    }

    $clientIp = getClientIp();
    $rateLimitCfg = $config['rate_limit'] ?? [];

    if (!empty($rateLimitCfg['enabled'])) {
        $storageDir = $rateLimitCfg['storage_dir'] ?? (sys_get_temp_dir() . '/bazi_rate_limits');
        if (!is_dir($storageDir)) {
            @mkdir($storageDir, 0777, true);
        }

        if (is_dir($storageDir) && is_writable($storageDir)) {
            $ipHash = hash('sha256', $clientIp . 'bazi_salt_2026');
            $rateFile = $storageDir . DIRECTORY_SEPARATOR . "rate_{$ipHash}.json";
            $currentTime = time();

            $rateData = [
                'last_request' => 0,
                'requests' => []
            ];

            if (file_exists($rateFile)) {
                $raw = @file_get_contents($rateFile);
                if ($raw) {
                    $decoded = json_decode($raw, true);
                    if (is_array($decoded)) {
                        $rateData = $decoded;
                    }
                }
            }

            // Cooldown check (min 10s between requests)
            $cooldown = (int)($rateLimitCfg['cooldown_seconds'] ?? 10);
            if ($currentTime - ($rateData['last_request'] ?? 0) < $cooldown) {
                $remainingCooldown = $cooldown - ($currentTime - $rateData['last_request']);
                sendJsonError('RATE_LIMIT_COOLDOWN', "Mohon tunggu {$remainingCooldown} detik sebelum melakukan perhitungan berikutnya.", 429);
            }

            // Window limit check (max 10 reqs per 10 mins)
            $windowSecs = (int)($rateLimitCfg['window_seconds'] ?? 600);
            $maxReqs = (int)($rateLimitCfg['max_requests'] ?? 10);

            $recentRequests = [];
            foreach ($rateData['requests'] ?? [] as $ts) {
                if (($currentTime - (int)$ts) < $windowSecs) {
                    $recentRequests[] = (int)$ts;
                }
            }
            $rateData['requests'] = $recentRequests;

            if (count($rateData['requests']) >= $maxReqs) {
                sendJsonError('RATE_LIMIT_EXCEEDED', 'Batas perhitungan telah tercapai untuk sesi ini. Silakan coba lagi setelah beberapa menit.', 429);
            }

            // Record this request
            $rateData['last_request'] = $currentTime;
            $rateData['requests'][] = $currentTime;
            @file_put_contents($rateFile, json_encode($rateData), LOCK_EX);
        }
    }

    // ── 4. Read & Parse JSON Body ──
    $rawInput = file_get_contents('php://input');
    if (!$rawInput || strlen($rawInput) > 32768) {
        sendJsonError('BAD_REQUEST', 'Payload request kosong atau terlalu besar.', 400);
    }

    $input = json_decode($rawInput, true);
    if (!is_array($input)) {
        sendJsonError('INVALID_JSON', 'Format JSON tidak valid.', 400);
    }

    // ── 5. Input Validation & Normalization ──
    $year = filter_var($input['year'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1900, 'max_range' => 2100]]);
    $month = filter_var($input['month'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 12]]);
    $day = filter_var($input['day'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 31]]);
    $hour = filter_var($input['hour'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 23]]);
    $minute = filter_var($input['minute'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 59]]);

    if ($year === false || $month === false || $day === false) {
        sendJsonError('INVALID_DATE', 'Tanggal lahir harus valid antara tahun 1900 dan 2100.', 422);
    }

    if (!checkdate((int)$month, (int)$day, (int)$year)) {
        sendJsonError('INVALID_CALENDAR_DATE', 'Kombinasi tanggal tidak ditemukan dalam kalender.', 422);
    }

    if ($hour === false || $minute === false) {
        sendJsonError('INVALID_TIME', 'Jam lahir harus antara 0–23 dan menit 0–59.', 422);
    }

    $sex = strtoupper(trim((string)($input['sex'] ?? 'M')));
    if (!in_array($sex, ['M', 'F'], true)) {
        $sex = 'M';
    }

    $timeStandard = strtolower(trim((string)($input['time_standard'] ?? 'civil')));
    if (!in_array($timeStandard, ['civil', 'true_solar', 'true_solar_absolute'], true)) {
        $timeStandard = 'civil';
    }

    $calendar = 'gregorian';
    $tzStr = trim((string)($input['tz_str'] ?? 'Asia/Jakarta'));
    if (!preg_match('/^[A-Za-z0-9_\-\/+]+$/', $tzStr)) {
        $tzStr = 'Asia/Jakarta';
    }

    $city = trim(strip_tags((string)($input['city'] ?? 'Jakarta')));
    if (strlen($city) > 80) $city = substr($city, 0, 80);
    if ($city === '') $city = 'Jakarta';

    $lat = isset($input['lat']) ? filter_var($input['lat'], FILTER_VALIDATE_FLOAT) : null;
    $lng = isset($input['lng']) ? filter_var($input['lng'], FILTER_VALIDATE_FLOAT) : null;

    if ($lat !== false && $lat !== null && ($lat < -90.0 || $lat > 90.0)) $lat = null;
    if ($lng !== false && $lng !== null && ($lng < -180.0 || $lng > 180.0)) $lng = null;

    // ── 6. Build Upstream FreeAstroAPI Payload ──
    $upstreamPayload = [
        'year' => (int)$year,
        'month' => (int)$month,
        'day' => (int)$day,
        'hour' => (int)$hour,
        'minute' => (int)$minute,
        'city' => $city,
        'sex' => $sex,
        'time_standard' => $timeStandard,
        'calendar' => $calendar,
        'tz_str' => $tzStr,
        'include_ten_gods' => true,
        'include_pinyin' => true,
        'include_stars' => true,
        'include_interactions' => true,
        'include_professional' => true,
        'include_debug' => false,
        'include_current_flow' => false
    ];

    if ($lat !== null && $lng !== null) {
        $upstreamPayload['lat'] = (float)$lat;
        $upstreamPayload['lng'] = (float)$lng;
    }

    // ── 7. Call FreeAstroAPI ──
    $apiKey = $config['api_key'] ?? '32e090c5accd80220be92237c3f03661360c40b694c0b7472615496b6c0fc0c5';
    $baseUrl = $config['base_url'] ?? 'https://api.freeastroapi.com';
    $timeout = (int)($config['timeout'] ?? 20);
    $endpoint = $baseUrl . '/api/v1/chinese/bazi';

    $payloadJson = json_encode($upstreamPayload);

    if (function_exists('curl_init')) {
        $ch = curl_init($endpoint);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $payloadJson,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'Accept: application/json',
                'x-api-key: ' . $apiKey
            ],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => $timeout,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => 0,
            CURLOPT_FOLLOWLOCATION => false
        ]);

        $rawResponse = curl_exec($ch);
        $curlError = curl_error($ch);
        $httpStatus = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($rawResponse === false || !empty($curlError)) {
            sendJsonError('PROVIDER_TIMEOUT', 'Permintaan perhitungan BaZi timeout atau error: ' . ($curlError ?: 'Gagal menghubungi upstream'), 504);
        }
    } else {
        // Fallback using stream_context if cURL extension is missing
        $opts = [
            'http' => [
                'method' => 'POST',
                'header' => "Content-Type: application/json\r\n" .
                            "Accept: application/json\r\n" .
                            "x-api-key: {$apiKey}\r\n",
                'content' => $payloadJson,
                'timeout' => $timeout,
                'ignore_errors' => true
            ],
            'ssl' => [
                'verify_peer' => false,
                'verify_peer_name' => false,
                'allow_self_signed' => true
            ]
        ];
        $context = stream_context_create($opts);
        $rawResponse = @file_get_contents($endpoint, false, $context);
        $httpStatus = 200;
        if (isset($http_response_header[0]) && preg_match('{HTTP\/\S*\s(\d{3})}', $http_response_header[0], $m)) {
            $httpStatus = (int)$m[1];
        }

        if ($rawResponse === false) {
            $lastErr = error_get_last();
            sendJsonError('PROVIDER_CONNECTION_FAILED', 'Gagal menghubungi server perhitungan: ' . ($lastErr['message'] ?? 'Koneksi gagal'), 502);
        }
    }

    if ($httpStatus === 429) {
        sendJsonError('UPSTREAM_RATE_LIMIT', 'Kapasitas server perhitungan sedang penuh. Silakan coba kembali sesaat lagi.', 429);
    }

    if ($httpStatus >= 400 && $httpStatus < 500) {
        $errDecoded = json_decode((string)$rawResponse, true);
        $upstreamMsg = is_array($errDecoded) && isset($errDecoded['message']) ? (string)$errDecoded['message'] : 'Parameter data kelahiran tidak dapat diproses.';
        sendJsonError('UPSTREAM_VALIDATION_ERROR', $upstreamMsg, $httpStatus);
    }

    if ($httpStatus >= 500) {
        sendJsonError('PROVIDER_UNAVAILABLE', 'Layanan perhitungan astronomi sedang dalam pemeliharaan.', 502);
    }

    $data = json_decode((string)$rawResponse, true);
    if (!is_array($data)) {
        sendJsonError('INVALID_PROVIDER_RESPONSE', 'Format respon data perhitungan tidak valid.', 502);
    }

    unset($data['debug'], $data['x_api_key'], $data['internal_latency']);

    // ── 8. Success Response ──
    http_response_code(200);
    echo json_encode([
        'success' => true,
        'data' => $data,
        'meta' => [
            'time_standard' => $timeStandard,
            'timezone' => $tzStr,
            'city' => $city,
            'calculated_at' => date('c')
        ]
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;

} catch (\Throwable $e) {
    sendJsonError('SERVER_EXCEPTION', $e->getMessage(), 500);
}
