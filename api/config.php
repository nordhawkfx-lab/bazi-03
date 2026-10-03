<?php
/**
 * Configuration for BaZi API Proxy
 * Bazi Life Path — DJ Nordhawk Advisory
 */

declare(strict_types=1);

// Prevent direct script execution if requested outside include, though config is safe
if (!defined('BAZI_API_INIT')) {
    define('BAZI_API_INIT', true);
}

return [
    // FreeAstroAPI Credentials & Base URL
    'bazi_api_key' => getenv('FREEASTRO_BAZI_API_KEY') ?: (getenv('FREEASTRO_API_KEY') ?: '32e090c5accd80220be92237c3f03661360c40b694c0b7472615496b6c0fc0c5'),
    'taysuy_api_key' => getenv('FREEASTRO_TAYSUY_API_KEY') ?: '4c92fcf38bc9bd29c7f24e94a05e5af781818eda95db09c0b793d2003a234731',
    'api_key' => getenv('FREEASTRO_API_KEY') ?: '32e090c5accd80220be92237c3f03661360c40b694c0b7472615496b6c0fc0c5',
    'base_url' => rtrim(getenv('FREEASTRO_BASE_URL') ?: 'https://api.freeastroapi.com', '/'),
    'timeout' => (int)(getenv('BAZI_API_TIMEOUT') ?: 20),

    // Cloudflare Turnstile (Anti-bot)
    'turnstile_secret_key' => getenv('TURNSTILE_SECRET_KEY') ?: '',

    // Rate Limiting Settings
    'rate_limit' => [
        'enabled' => true,
        'cooldown_seconds' => 10,        // Min interval between requests per IP/session
        'window_seconds' => 600,         // 10 minutes window
        'max_requests' => 10,            // Max requests per window
        'storage_dir' => sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'bazi_rate_limits',
    ],

    // Security & CORS
    'allowed_origins' => [
        'https://bazilifepath.com',
        'https://www.bazilifepath.com',
        'http://localhost',
        'http://localhost:8000',
        'http://localhost:3000',
        'http://127.0.0.1',
        'http://127.0.0.1:8000'
    ]
];
