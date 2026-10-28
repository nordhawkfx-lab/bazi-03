<?php

declare(strict_types=1);

namespace App\Core;

use InvalidArgumentException;
use RuntimeException;

final class Config
{
    private array $data;

    private const REQUIRED_KEYS = [
        'APP_ENV',
        'APP_BASE_URL',
        'PRIVATE_STORAGE_ROOT',
        'CLOCK_TIMEZONE_LOCAL',
        'CALENDAR_TIMEZONE',
        'SESSION_SECRET_VERSION',
        'OTP_HMAC_KEY',
    ];

    public function __construct(array $data)
    {
        $this->validate($data);
        $this->data = $data;
    }

    public static function load(string $configPath): self
    {
        if (!file_exists($configPath)) {
            throw new RuntimeException("Berkas konfigurasi tidak ditemukan: {$configPath}");
        }

        $data = require $configPath;
        if (!is_array($data)) {
            throw new RuntimeException("Berkas konfigurasi harus mengembalikan array");
        }

        return new self($data);
    }

    private function validate(array $data): void
    {
        foreach (self::REQUIRED_KEYS as $key) {
            if (!isset($data[$key]) || (is_string($data[$key]) && trim($data[$key]) === '')) {
                throw new InvalidArgumentException("Konfigurasi wajib tidak boleh kosong: {$key}");
            }
        }

        $storageRoot = $data['PRIVATE_STORAGE_ROOT'];
        if (!is_dir($storageRoot) && !@mkdir($storageRoot, 0750, true) && !is_dir($storageRoot)) {
            throw new RuntimeException("Direktori PRIVATE_STORAGE_ROOT tidak dapat diakses atau dibuat: {$storageRoot}");
        }

        if (strlen((string)($data['OTP_HMAC_KEY'] ?? '')) < 16) {
            throw new InvalidArgumentException("OTP_HMAC_KEY minimal harus 16 karakter untuk keamanan.");
        }

        $environment = (string)($data['APP_ENV'] ?? '');
        if (!in_array($environment, ['production', 'staging', 'test'], true)) {
            throw new InvalidArgumentException('APP_ENV hanya boleh production, staging, atau test.');
        }

        $baseUrl = (string)($data['APP_BASE_URL'] ?? '');
        $urlParts = parse_url($baseUrl);
        if (!is_array($urlParts) || empty($urlParts['scheme']) || empty($urlParts['host'])
            || isset($urlParts['user']) || isset($urlParts['pass']) || isset($urlParts['query']) || isset($urlParts['fragment'])) {
            throw new InvalidArgumentException('APP_BASE_URL tidak valid.');
        }

        if ($environment === 'production') {
            if (($urlParts['scheme'] ?? '') !== 'https') {
                throw new InvalidArgumentException('APP_BASE_URL production wajib HTTPS.');
            }
            $otpSecret = (string)($data['OTP_HMAC_KEY'] ?? '');
            $placeholderPattern = '/(?:change|sample|example|test|secret-pepper)/i';
            if (strlen($otpSecret) < 32 || preg_match($placeholderPattern, $otpSecret)) {
                throw new InvalidArgumentException('OTP_HMAC_KEY production wajib acak minimal 32 karakter dan tidak boleh placeholder.');
            }

            $resolvedStorage = realpath((string)$storageRoot);
            $publicRoot = realpath(dirname(__DIR__, 3) . DIRECTORY_SEPARATOR . 'public_html');
            if ($resolvedStorage === false || $publicRoot === false) {
                throw new InvalidArgumentException('Path storage atau public webroot tidak dapat di-resolve.');
            }
            $normalize = static fn(string $path): string => strtolower(rtrim(str_replace('\\', '/', $path), '/'));
            $storageNormalized = $normalize($resolvedStorage);
            $publicNormalized = $normalize($publicRoot);
            if ($storageNormalized === $publicNormalized || str_starts_with($storageNormalized . '/', $publicNormalized . '/')) {
                throw new InvalidArgumentException('PRIVATE_STORAGE_ROOT production harus berada di luar public_html.');
            }
            if (DIRECTORY_SEPARATOR === '/' && ((fileperms($resolvedStorage) ?: 0) & 0002) !== 0) {
                throw new InvalidArgumentException('PRIVATE_STORAGE_ROOT production tidak boleh world-writable.');
            }

            if (($data['EMAIL_DELIVERY_ENABLED'] ?? false) !== true) {
                throw new InvalidArgumentException('EMAIL_DELIVERY_ENABLED wajib aktif di production.');
            }
            foreach (['RESEND_API_KEY', 'RESEND_WEBHOOK_SECRET', 'SENDER_EMAIL', 'SENDER_NAME'] as $key) {
                if (trim((string)($data[$key] ?? '')) === '') {
                    throw new InvalidArgumentException("Konfigurasi Resend wajib di production: {$key}");
                }
            }
            if (!str_starts_with((string)$data['RESEND_API_KEY'], 're_')) {
                throw new InvalidArgumentException('RESEND_API_KEY production tidak valid.');
            }
            if (!str_starts_with((string)$data['RESEND_WEBHOOK_SECRET'], 'whsec_')) {
                throw new InvalidArgumentException('RESEND_WEBHOOK_SECRET production tidak valid.');
            }
            if (preg_match('/(?:change[-_ ]?me|ganti|example[-_ ]?key)/i', (string)$data['RESEND_API_KEY']) === 1
                || preg_match('/(?:change[-_ ]?me|ganti|example[-_ ]?secret)/i', (string)$data['RESEND_WEBHOOK_SECRET']) === 1
            ) {
                throw new InvalidArgumentException('Konfigurasi Resend production masih memakai placeholder.');
            }
            if (!filter_var((string)$data['SENDER_EMAIL'], FILTER_VALIDATE_EMAIL)) {
                throw new InvalidArgumentException('SENDER_EMAIL production tidak valid.');
            }
            $senderName = (string)$data['SENDER_NAME'];
            if (strlen(trim($senderName)) > 80 || preg_match('/[\r\n]/', $senderName) === 1) {
                throw new InvalidArgumentException('SENDER_NAME production tidak valid.');
            }
        }
    }

    public function get(string $key, mixed $default = null): mixed
    {
        return $this->data[$key] ?? $default;
    }

    public function isProduction(): bool
    {
        return ($this->data['APP_ENV'] ?? '') === 'production';
    }

    public function isTest(): bool
    {
        return ($this->data['APP_ENV'] ?? '') === 'test';
    }

    public function storageRoot(): string
    {
        return rtrim((string)$this->data['PRIVATE_STORAGE_ROOT'], '/\\');
    }

    public function getPath(string $subpath): string
    {
        return $this->storageRoot() . DIRECTORY_SEPARATOR . ltrim($subpath, '/\\');
    }

    /**
     * Mencegah secret bocor saat var_dump / debugging
     */
    public function __debugInfo(): array
    {
        $sanitized = $this->data;
        // Pertahankan redaksi key legacy agar konfigurasi lama tidak pernah bocor saat debug.
        $secretKeys = [
            'OTP_HMAC_KEY',
            'RESEND_API_KEY',
            'RESEND_WEBHOOK_SECRET',
            'SMTP_PASSWORD',
            'SMTP_SECRET',
            'MAIL_PAYLOAD_ENCRYPTION_KEY',
        ];
        foreach ($secretKeys as $secret) {
            if (isset($sanitized[$secret])) {
                $sanitized[$secret] = '***REDACTED***';
            }
        }
        return $sanitized;
    }
}
