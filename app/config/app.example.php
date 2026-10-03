<?php

declare(strict_types=1);

/**
 * Contoh Konfigurasi Portal Member BaZi Life Path v0.5
 * Salin berkas ini ke app/config/app.php dan isi dengan konfigurasi lingkungan sebenarnya.
 * JANGAN PERNAH commit berkas app/config/app.php ke dalam git repository!
 */

return [
    // Lingkungan aplikasi: 'production', 'staging', atau 'test'
    'APP_ENV' => getenv('APP_ENV') ?: 'test',

    // Base URL resmi aplikasi
    'APP_BASE_URL' => getenv('APP_BASE_URL') ?: 'https://bazilifepath.com',

    // Path fisik ke direktori privat (di luar web root document)
    'PRIVATE_STORAGE_ROOT' => getenv('PRIVATE_STORAGE_ROOT') ?: dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'private',

    // Konfigurasi Zona Waktu
    'CLOCK_TIMEZONE_LOCAL' => 'Asia/Jakarta',
    'CALENDAR_TIMEZONE' => 'Asia/Shanghai',

    // Sesi & Keamanan
    'SESSION_SECRET_VERSION' => 1,
    'SESSION_COOKIE_NAME' => '__Secure-blp_sess',
    'SESSION_IDLE_TIMEOUT_SECONDS' => 1800, // 30 menit (admin) / 30 hari (member)
    'OTP_HMAC_KEY' => getenv('OTP_HMAC_KEY') ?: 'secret-pepper-change-in-production-min32chars',

    // Antrean Email & Notifikasi
    'MAIL_PAYLOAD_ENCRYPTION_KEY' => getenv('MAIL_PAYLOAD_ENCRYPTION_KEY') ?: '32-bytes-encryption-key-sample!',
    'SMTP_HOST' => getenv('SMTP_HOST') ?: 'smtp.example.com',
    'SMTP_PORT' => (int)(getenv('SMTP_PORT') ?: 587),
    'SMTP_USER' => getenv('SMTP_USER') ?: 'advisory@bazilifepath.com',
    'SMTP_SECRET' => getenv('SMTP_SECRET') ?: '',
    'SENDER_EMAIL' => 'advisory@bazilifepath.com',
    'SENDER_NAME' => 'DJ Nordhawk Advisory',

    // Konfigurasi Pemrosesan PDF
    'PDF_MAX_WORKERS' => 2,
    'PDF_WAIT_TIMEOUT_SECONDS' => 60,
    'PDF_PROCESSING_DEADLINE_SECONDS' => 30,
];
