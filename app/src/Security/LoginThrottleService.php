<?php

declare(strict_types=1);

namespace App\Security;

use App\Core\ClockInterface;
use RuntimeException;

final class LoginThrottleService
{
    private string $directory;
    private string $lockPath;

    public function __construct(string $storageRoot, private readonly ClockInterface $clock)
    {
        $root = rtrim($storageRoot, '/\\');
        $this->directory = $root . DIRECTORY_SEPARATOR . 'security' . DIRECTORY_SEPARATOR . 'throttle';
        $this->lockPath = $root . DIRECTORY_SEPARATOR . 'locks' . DIRECTORY_SEPARATOR . 'login-throttle.lock';
    }

    public function retryAfter(string $principal, string $clientIp): int
    {
        return $this->withLock(function () use ($principal, $clientIp): int {
            $record = $this->read($this->key($principal, $clientIp));
            if ($record === []) {
                return 0;
            }
            $now = $this->clock->nowUtc()->getTimestamp();
            $lockUntil = (new \DateTimeImmutable((string)($record['lock_until'] ?? '1970-01-01T00:00:00Z')))->getTimestamp();
            return max(0, $lockUntil - $now);
        });
    }

    public function recordFailure(string $principal, string $clientIp): int
    {
        return $this->withLock(function () use ($principal, $clientIp): int {
            $key = $this->key($principal, $clientIp);
            $record = $this->read($key);
            $now = $this->clock->nowUtc();
            $windowStart = new \DateTimeImmutable((string)($record['window_started_at'] ?? '1970-01-01T00:00:00Z'));
            $attempts = ($now->getTimestamp() - $windowStart->getTimestamp()) > 900
                ? 1
                : ((int)($record['attempts'] ?? 0) + 1);
            $windowStart = $attempts === 1 ? $now : $windowStart;
            $delay = $attempts >= 5 ? min(900, 30 * (2 ** min(5, $attempts - 5))) : 0;
            $this->write($key, [
                'attempts' => $attempts,
                'window_started_at' => $windowStart->format('Y-m-d\TH:i:s\Z'),
                'last_failure_at' => $now->format('Y-m-d\TH:i:s\Z'),
                'lock_until' => $now->modify('+' . $delay . ' seconds')->format('Y-m-d\TH:i:s\Z'),
            ]);
            return $delay;
        });
    }

    public function clear(string $principal, string $clientIp): void
    {
        $this->withLock(function () use ($principal, $clientIp): void {
            @unlink($this->path($this->key($principal, $clientIp)));
        });
    }

    private function key(string $principal, string $clientIp): string
    {
        return hash('sha256', mb_strtolower(trim($principal)) . "\0" . trim($clientIp));
    }

    /** @return array<string,mixed> */
    private function read(string $key): array
    {
        $path = $this->path($key);
        if (!is_file($path)) {
            return [];
        }
        $decoded = json_decode((string)file_get_contents($path), true);
        return is_array($decoded) ? $decoded : [];
    }

    /** @param array<string,mixed> $data */
    private function write(string $key, array $data): void
    {
        $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        if ($json === false || file_put_contents($this->path($key), $json . PHP_EOL, LOCK_EX) === false) {
            throw new RuntimeException('Gagal menulis throttle record.');
        }
        @chmod($this->path($key), 0600);
    }

    private function path(string $key): string
    {
        return $this->directory . DIRECTORY_SEPARATOR . $key . '.json';
    }

    private function withLock(callable $callback): mixed
    {
        foreach ([$this->directory, dirname($this->lockPath)] as $dir) {
            if (!is_dir($dir) && !mkdir($dir, 0750, true) && !is_dir($dir)) {
                throw new RuntimeException('Direktori throttle tidak dapat dibuat.');
            }
        }
        $handle = fopen($this->lockPath, 'c+');
        if ($handle === false || !flock($handle, LOCK_EX)) {
            throw new RuntimeException('Throttle lock gagal.');
        }
        try {
            return $callback();
        } finally {
            flock($handle, LOCK_UN);
            fclose($handle);
        }
    }
}
