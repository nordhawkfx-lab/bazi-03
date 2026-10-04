<?php

declare(strict_types=1);

namespace App\Security;

use App\Core\ClockInterface;
use RuntimeException;

final class SecretFlashService
{
    private string $directory;
    private string $lockPath;
    private string $key;

    public function __construct(string $storageRoot, string $masterSecret, private readonly ClockInterface $clock)
    {
        $root = rtrim($storageRoot, '/\\');
        $this->directory = $root . DIRECTORY_SEPARATOR . 'security' . DIRECTORY_SEPARATOR . 'secret-flash';
        $this->lockPath = $root . DIRECTORY_SEPARATOR . 'locks' . DIRECTORY_SEPARATOR . 'secret-flash.lock';
        $this->key = hash_hkdf('sha256', $masterSecret, 32, 'blp-secret-flash-v1');
    }

    public function issue(string $rawAdminSession, string $memberId, string $secret, int $ttlSeconds = 300): string
    {
        if ($rawAdminSession === '' || $secret === '') {
            throw new RuntimeException('Secret flash tidak dapat dibuat.');
        }

        return $this->withLock(function () use ($rawAdminSession, $memberId, $secret, $ttlSeconds): string {
            $this->purgeExpiredUnlocked();
            $reference = bin2hex(random_bytes(32));
            $iv = random_bytes(12);
            $tag = '';
            $ciphertext = openssl_encrypt($secret, 'aes-256-gcm', $this->key, OPENSSL_RAW_DATA, $iv, $tag);
            if ($ciphertext === false) {
                throw new RuntimeException('Enkripsi secret flash gagal.');
            }

            $record = [
                'schema_version' => 1,
                'session_hash' => hash('sha256', $rawAdminSession),
                'member_id' => $memberId,
                'ciphertext' => base64_encode($ciphertext),
                'iv' => base64_encode($iv),
                'tag' => base64_encode($tag),
                'expires_at' => $this->clock->nowUtc()->modify('+' . max(30, $ttlSeconds) . ' seconds')->format('Y-m-d\TH:i:s\Z'),
            ];
            $this->write($reference, $record);
            return $reference;
        });
    }

    /** @return array{secret:string, member_id:string}|null */
    public function consume(string $reference, string $rawAdminSession): ?array
    {
        if (!preg_match('/^[a-f0-9]{64}$/', $reference) || $rawAdminSession === '') {
            return null;
        }

        return $this->withLock(function () use ($reference, $rawAdminSession): ?array {
            $path = $this->path($reference);
            if (!is_file($path)) {
                return null;
            }
            $record = json_decode((string)file_get_contents($path), true);
            // Hapus sebelum decrypt: referensi selalu satu-kali-baca, termasuk record rusak.
            @unlink($path);
            if (!is_array($record)
                || !hash_equals((string)($record['session_hash'] ?? ''), hash('sha256', $rawAdminSession))
                || $this->clock->nowUtc() > new \DateTimeImmutable((string)($record['expires_at'] ?? '1970-01-01T00:00:00Z'))
            ) {
                return null;
            }

            $plaintext = openssl_decrypt(
                (string)base64_decode((string)($record['ciphertext'] ?? ''), true),
                'aes-256-gcm',
                $this->key,
                OPENSSL_RAW_DATA,
                (string)base64_decode((string)($record['iv'] ?? ''), true),
                (string)base64_decode((string)($record['tag'] ?? ''), true)
            );
            if (!is_string($plaintext)) {
                return null;
            }
            return ['secret' => $plaintext, 'member_id' => (string)($record['member_id'] ?? '')];
        });
    }

    private function purgeExpiredUnlocked(): void
    {
        foreach (glob($this->directory . DIRECTORY_SEPARATOR . '*.json') ?: [] as $path) {
            $record = json_decode((string)file_get_contents($path), true);
            $expires = is_array($record) ? (string)($record['expires_at'] ?? '') : '';
            if ($expires === '' || $this->clock->nowUtc() > new \DateTimeImmutable($expires)) {
                @unlink($path);
            }
        }
    }

    /** @param array<string,mixed> $data */
    private function write(string $reference, array $data): void
    {
        $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        if ($json === false || file_put_contents($this->path($reference), $json . PHP_EOL, LOCK_EX) === false) {
            throw new RuntimeException('Gagal menyimpan secret flash.');
        }
        @chmod($this->path($reference), 0600);
    }

    private function path(string $reference): string
    {
        return $this->directory . DIRECTORY_SEPARATOR . $reference . '.json';
    }

    private function withLock(callable $callback): mixed
    {
        foreach ([$this->directory, dirname($this->lockPath)] as $dir) {
            if (!is_dir($dir) && !mkdir($dir, 0750, true) && !is_dir($dir)) {
                throw new RuntimeException('Direktori secret flash tidak dapat dibuat.');
            }
        }
        $handle = fopen($this->lockPath, 'c+');
        if ($handle === false || !flock($handle, LOCK_EX)) {
            throw new RuntimeException('Secret flash lock gagal.');
        }
        try {
            return $callback();
        } finally {
            flock($handle, LOCK_UN);
            fclose($handle);
        }
    }
}
