<?php

declare(strict_types=1);

namespace App\Storage;

use RuntimeException;

/**
 * FlockMutex - Pengelola lock berkas flock sesuai hirarki kunci 03-Data-Storage-Spec:
 * 1. mutation.lock (global)
 * 2. record lock (lexicographic)
 * 3. publication.lock
 * 4. audit-head.lock
 */
final class FlockMutex
{
    private string $lockDir;
    /** @var array<string, resource> */
    private array $handles = [];

    public function __construct(string $lockDir)
    {
        $this->lockDir = rtrim($lockDir, '/\\');
        if (!is_dir($this->lockDir) && !@mkdir($this->lockDir, 0750, true) && !is_dir($this->lockDir)) {
            throw new RuntimeException("Direktori locks tidak dapat dibuat: {$this->lockDir}");
        }
    }

    /**
     * Memperoleh exclusive lock (LOCK_EX) untuk penulisan/mutasi.
     */
    public function acquireExclusive(string $lockName, int $timeoutSeconds = 5): void
    {
        $this->acquire($lockName, LOCK_EX, $timeoutSeconds);
    }

    /**
     * Memperoleh shared lock (LOCK_SH) untuk pembacaan data konsisten.
     */
    public function acquireShared(string $lockName, int $timeoutSeconds = 5): void
    {
        $this->acquire($lockName, LOCK_SH, $timeoutSeconds);
    }

    private function acquire(string $lockName, int $type, int $timeoutSeconds): void
    {
        if (isset($this->handles[$lockName])) {
            return; // Re-entrant per process
        }

        $filePath = $this->lockDir . DIRECTORY_SEPARATOR . $lockName . '.lock';
        $handle = @fopen($filePath, 'c+');
        if ($handle === false) {
            throw new RuntimeException("Gagal membuka berkas lock: {$filePath}");
        }

        $startTime = microtime(true);
        $acquired = false;

        while ((microtime(true) - $startTime) < $timeoutSeconds) {
            if (flock($handle, $type | LOCK_NB)) {
                $acquired = true;
                break;
            }
            usleep(10000); // Tunggu 10ms
        }

        if (!$acquired) {
            fclose($handle);
            throw new RuntimeException("Timeout saat mencoba memperoleh lock {$lockName} ({$timeoutSeconds}s)");
        }

        $this->handles[$lockName] = $handle;
    }

    public function release(string $lockName): void
    {
        if (isset($this->handles[$lockName])) {
            flock($this->handles[$lockName], LOCK_UN);
            fclose($this->handles[$lockName]);
            unset($this->handles[$lockName]);
        }
    }

    public function releaseAll(): void
    {
        foreach (array_keys($this->handles) as $lockName) {
            $this->release($lockName);
        }
    }

    public function __destruct()
    {
        $this->releaseAll();
    }
}
