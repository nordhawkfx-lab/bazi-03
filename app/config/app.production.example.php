<?php

declare(strict_types=1);

/**
 * Template konfigurasi production tanpa secret.
 * Salin sebagai app/config/app.php pada server dan isi environment cPanel.
 */

$requiredEnv = static function (string $key): string {
    $value = getenv($key);
    if (!is_string($value) || trim($value) === '') {
        throw new RuntimeException("Environment variable wajib belum diisi: {$key}");
    }
    return trim($value);
};

return [
    'APP_ENV' => 'production',
    'APP_BASE_URL' => $requiredEnv('APP_BASE_URL'),
    'PRIVATE_STORAGE_ROOT' => $requiredEnv('PRIVATE_STORAGE_ROOT'),
    'CLOCK_TIMEZONE_LOCAL' => 'Asia/Jakarta',
    'CALENDAR_TIMEZONE' => 'Asia/Shanghai',

    'SESSION_SECRET_VERSION' => 1,
    'SESSION_COOKIE_NAME' => '__Host-blp_sess',
    'SESSION_IDLE_TIMEOUT_SECONDS' => 1800,
    'OTP_HMAC_KEY' => $requiredEnv('OTP_HMAC_KEY'),

    'EMAIL_DELIVERY_ENABLED' => true,
    'RESEND_API_KEY' => $requiredEnv('RESEND_API_KEY'),
    'RESEND_WEBHOOK_SECRET' => $requiredEnv('RESEND_WEBHOOK_SECRET'),
    'SENDER_EMAIL' => $requiredEnv('SENDER_EMAIL'),
    'SENDER_NAME' => getenv('SENDER_NAME') ?: 'Life Path Private',

    'PDF_MAX_WORKERS' => 2,
    'PDF_WAIT_TIMEOUT_SECONDS' => 60,
    'PDF_PROCESSING_DEADLINE_SECONDS' => 30,
];
