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
        $secretKeys = ['OTP_HMAC_KEY', 'SMTP_SECRET', 'MAIL_PAYLOAD_ENCRYPTION_KEY'];
        foreach ($secretKeys as $secret) {
            if (isset($sanitized[$secret])) {
                $sanitized[$secret] = '***REDACTED***';
            }
        }
        return $sanitized;
    }
}
