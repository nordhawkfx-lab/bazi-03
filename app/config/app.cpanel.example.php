<?php

declare(strict_types=1);

/**
 * Template production untuk shared hosting cPanel tanpa environment variables.
 * Salin menjadi app.php, isi semua nilai, lalu set permission 0640.
 * File ini wajib tetap berada di luar public_html.
 */

return [
    'APP_ENV' => 'production',
    'APP_BASE_URL' => 'https://bazilifepath.com',
    'PRIVATE_STORAGE_ROOT' => '/home/CPANEL_USER/bazi-portal-private',
    'CLOCK_TIMEZONE_LOCAL' => 'Asia/Jakarta',
    'CALENDAR_TIMEZONE' => 'Asia/Shanghai',

    'SESSION_SECRET_VERSION' => 1,
    'SESSION_COOKIE_NAME' => '__Host-blp_sess',
    'SESSION_IDLE_TIMEOUT_SECONDS' => 1800,
    'OTP_HMAC_KEY' => 'change-me-generate-random-64-hex-characters',

    'EMAIL_DELIVERY_ENABLED' => true,
    'RESEND_API_KEY' => 're_change_me',
    'RESEND_WEBHOOK_SECRET' => 'whsec_change_me',
    'SENDER_EMAIL' => '',
    'SENDER_NAME' => 'Life Path Private',

    'PDF_MAX_WORKERS' => 2,
    'PDF_WAIT_TIMEOUT_SECONDS' => 60,
    'PDF_PROCESSING_DEADLINE_SECONDS' => 30,
];
