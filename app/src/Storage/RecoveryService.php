<?php

declare(strict_types=1);

namespace App\Storage;

use RuntimeException;

final class RecoveryService
{
    private string $storageRoot;
    private FlockMutex $mutex;

    public function __construct(string $storageRoot, FlockMutex $mutex)
    {
        $this->storageRoot = rtrim($storageRoot, '/\\');
        $this->mutex = $mutex;
    }

    /**
     * Memulihkan seluruh transaksi berstatus PREPARED yang belum tuntas.
     */
    public function recoverIncompleteTransactions(): int
    {
        $txBaseDir = $this->storageRoot . DIRECTORY_SEPARATOR . 'transactions';
        if (!is_dir($txBaseDir)) {
            return 0;
        }

        $recovered = 0;
        $dirs = glob($txBaseDir . DIRECTORY_SEPARATOR . '*', GLOB_ONLYDIR) ?: [];

        foreach ($dirs as $txDir) {
            $journalFile = $txDir . DIRECTORY_SEPARATOR . 'journal.json';
            if (file_exists($journalFile)) {
                $content = file_get_contents($journalFile);
                $journal = json_decode($content ?: '', true);
                if (is_array($journal) && ($journal['status'] ?? '') === 'PREPARED') {
                    $this->applyPreparedJournal($journalFile, basename($txDir));
                    $this->cleanupDir($txDir);
                    $recovered++;
                }
            }
        }

        return $recovered;
    }

    public function applyPreparedJournal(string $journalFile, string $txId): void
    {
        $content = file_get_contents($journalFile);
        $journal = json_decode($content ?: '', true);
        if (!is_array($journal) || !isset($journal['targets'])) {
            throw new RuntimeException("Jurnal korup atau tidak valid: {$journalFile}");
        }

        foreach ($journal['targets'] as $relPath => $op) {
            $safeRelPath = SafeStoragePath::relative((string)$relPath);
            $cleanRelPath = str_replace('/', DIRECTORY_SEPARATOR, $safeRelPath);
            $targetFullPath = $this->storageRoot . DIRECTORY_SEPARATOR . $cleanRelPath;

            if ($op['intent'] === 'delete') {
                if (file_exists($targetFullPath)) {
                    @unlink($targetFullPath);
                }
                continue;
            }

            // create atau update
            $stagedFile = $op['staged_file'] ?? null;
            if (!$stagedFile || !file_exists($stagedFile)) {
                throw new RuntimeException("Berkas staged tidak ditemukan untuk target {$relPath} pada transaksi {$txId}");
            }

            $targetDir = dirname($targetFullPath);
            if (!is_dir($targetDir) && !@mkdir($targetDir, 0750, true) && !is_dir($targetDir)) {
                throw new RuntimeException("Gagal membuat direktori target: {$targetDir}");
            }

            // Tulis melalui berkas sementara di direktori yang sama lalu rename (komit atomik)
            $tmpFile = $targetDir . DIRECTORY_SEPARATOR . '.tmp_' . bin2hex(random_bytes(8));
            if (!@copy($stagedFile, $tmpFile)) {
                throw new RuntimeException("Gagal menyalin berkas staged ke file sementara: {$tmpFile}");
            }

            // Rename atomik pada filesystem yang sama
            if (!@rename($tmpFile, $targetFullPath)) {
                // Di Windows jika target sudah ada, unlink dulu jika rename gagal
                @unlink($targetFullPath);
                if (!@rename($tmpFile, $targetFullPath)) {
                    @unlink($tmpFile);
                    throw new RuntimeException("Gagal merename file sementara ke target: {$targetFullPath}");
                }
            }
        }
    }

    private function cleanupDir(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }
        $items = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($items as $item) {
            if ($item->isDir()) {
                @rmdir($item->getRealPath());
            } else {
                @unlink($item->getRealPath());
            }
        }
        @rmdir($dir);
    }
}
