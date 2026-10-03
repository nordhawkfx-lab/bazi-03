<?php

declare(strict_types=1);

namespace App\Storage;

use App\Core\ClockInterface;
use RuntimeException;
use Throwable;

final class TransactionManager
{
    private string $storageRoot;
    private FlockMutex $mutex;
    private ClockInterface $clock;
    private RecoveryService $recovery;

    public function __construct(string $storageRoot, FlockMutex $mutex, ClockInterface $clock)
    {
        $this->storageRoot = rtrim($storageRoot, '/\\');
        $this->mutex = $mutex;
        $this->clock = $clock;
        $this->recovery = new RecoveryService($this->storageRoot, $this->mutex);
    }

    /**
     * Menjalankan mutasi berkas terisolasi dalam satu transaksi atomik.
     *
     * @param callable(TransactionContext): mixed $callback
     * @return mixed Hasil dari callback
     */
    public function transactional(callable $callback): mixed
    {
        $this->mutex->acquireExclusive('mutation');
        try {
            // Jalankan recovery jika ada transaksi PREPARED yang menggantung
            $this->recovery->recoverIncompleteTransactions();

            $txId = bin2hex(random_bytes(16));
            $txDir = $this->storageRoot . DIRECTORY_SEPARATOR . 'transactions' . DIRECTORY_SEPARATOR . $txId;
            $stagedDir = $txDir . DIRECTORY_SEPARATOR . 'staged';

            if (!mkdir($stagedDir, 0750, true) && !is_dir($stagedDir)) {
                throw new RuntimeException("Gagal membuat direktori transaksi: {$stagedDir}");
            }

            $context = new TransactionContext($this->storageRoot, $stagedDir, $txId);

            // Eksekusi operasi bisnis
            $result = $callback($context);

            // Jika ada operasi yang didaftarkan, komit transaksi
            if ($context->hasOperations()) {
                $this->commit($context, $txDir);
            } else {
                $this->cleanupDir($txDir);
            }

            return $result;
        } finally {
            $this->mutex->release('mutation');
        }
    }

    private function commit(TransactionContext $context, string $txDir): void
    {
        $operations = $context->getOperations();
        $journal = [
            'tx_id' => $context->getTxId(),
            'status' => 'PREPARED',
            'created_at' => $this->clock->utcIso(),
            'targets' => [],
        ];

        foreach ($operations as $relPath => $op) {
            $journal['targets'][$relPath] = [
                'intent' => $op['intent'],
                'old_hash' => $op['old_hash'],
                'new_hash' => $op['new_hash'],
                'staged_file' => $op['staged_file'],
            ];
        }

        // 1. Tulis jurnal PREPARED
        $journalFile = $txDir . DIRECTORY_SEPARATOR . 'journal.json';
        file_put_contents($journalFile, json_encode($journal, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES), LOCK_EX);

        // 2. Terapkan staged files ke target asli (Redo)
        $this->recovery->applyPreparedJournal($journalFile, $context->getTxId());

        // 3. Bersihkan direktori transaksi setelah selesai
        $this->cleanupDir($txDir);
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
