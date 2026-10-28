<?php

declare(strict_types=1);

namespace App\Storage;

use RuntimeException;

final class TransactionContext
{
    private string $storageRoot;
    private string $stagedDir;
    private string $txId;
    /** @var array<string, array{intent: string, old_hash: ?string, new_hash: ?string, staged_file: ?string}> */
    private array $operations = [];

    public function __construct(string $storageRoot, string $stagedDir, string $txId)
    {
        $this->storageRoot = $storageRoot;
        $this->stagedDir = $stagedDir;
        $this->txId = $txId;
    }

    public function getTxId(): string
    {
        return $this->txId;
    }

    public function hasOperations(): bool
    {
        return !empty($this->operations);
    }

    public function getOperations(): array
    {
        return $this->operations;
    }

    /**
     * Membaca berkas JSON dari storage privat. Memeriksa berkas staged terlebih dahulu jika sudah pernah ditulis dalam transaksi.
     */
    public function readJson(string $relativePath): ?array
    {
        $cleanRelPath = SafeStoragePath::relative($relativePath);
        $stagedFileName = str_replace(['/', '\\'], '__', $cleanRelPath);
        $stagedFilePath = $this->stagedDir . DIRECTORY_SEPARATOR . $stagedFileName;

        if (file_exists($stagedFilePath)) {
            $contents = file_get_contents($stagedFilePath);
            if ($contents === false) {
                throw new RuntimeException("Gagal membaca berkas staged: {$stagedFilePath}");
            }
            $decoded = json_decode($contents, true);
            if (!is_array($decoded)) {
                throw new RuntimeException("Format JSON korup pada berkas staged: {$stagedFilePath}");
            }
            return $decoded;
        }

        $fullPath = $this->storageRoot . DIRECTORY_SEPARATOR
            . str_replace('/', DIRECTORY_SEPARATOR, $cleanRelPath);
        if (!file_exists($fullPath)) {
            return null;
        }
        $contents = file_get_contents($fullPath);
        if ($contents === false) {
            throw new RuntimeException("Gagal membaca berkas: {$fullPath}");
        }
        $decoded = json_decode($contents, true);
        if (!is_array($decoded)) {
            throw new RuntimeException("Format JSON korup pada berkas: {$fullPath}");
        }
        return $decoded;
    }

    /**
     * Mendaftarkan penulisan/pembaruan berkas JSON secara staged.
     */
    public function writeJson(string $relativePath, array $data): void
    {
        $cleanRelPath = SafeStoragePath::relative($relativePath);
        $targetFullPath = $this->storageRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $cleanRelPath);

        $oldHash = null;
        $intent = 'create';
        if (file_exists($targetFullPath)) {
            $intent = 'update';
            $oldHash = hash_file('sha256', $targetFullPath);
        }

        $encoded = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n";
        $newHash = hash('sha256', $encoded);

        // Simpan ke staged file
        $stagedFileName = str_replace(['/', '\\'], '__', $cleanRelPath);
        $stagedFilePath = $this->stagedDir . DIRECTORY_SEPARATOR . $stagedFileName;
        file_put_contents($stagedFilePath, $encoded, LOCK_EX);

        $this->operations[$cleanRelPath] = [
            'intent' => $intent,
            'old_hash' => $oldHash,
            'new_hash' => $newHash,
            'staged_file' => $stagedFilePath,
        ];
    }

    /**
     * Mendaftarkan penghapusan berkas.
     */
    public function deleteFile(string $relativePath): void
    {
        $cleanRelPath = SafeStoragePath::relative($relativePath);
        $targetFullPath = $this->storageRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $cleanRelPath);

        if (!file_exists($targetFullPath)) {
            return;
        }

        $oldHash = hash_file('sha256', $targetFullPath);
        $this->operations[$cleanRelPath] = [
            'intent' => 'delete',
            'old_hash' => $oldHash,
            'new_hash' => null,
            'staged_file' => null,
        ];
    }
}
