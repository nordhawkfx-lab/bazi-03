<?php

declare(strict_types=1);

namespace App\Storage;

use App\Core\ClockInterface;
use InvalidArgumentException;
use RuntimeException;

final class AuthIndexRepository
{
    private string $storageRoot;
    private ClockInterface $clock;
    private const FILE_PATH = 'index/auth.json';

    public function __construct(string $storageRoot, ClockInterface $clock)
    {
        $this->storageRoot = rtrim($storageRoot, '/\\');
        $this->clock = $clock;
    }

    public function normalizeUsername(string $username): string
    {
        $normalized = strtolower(trim($username));
        if (!preg_match('/^[a-z0-9._-]{4,30}$/', $normalized)) {
            throw new InvalidArgumentException(
                "Username harus 4-30 karakter (hanya huruf kecil, angka, titik, underscore, dan strip): {$username}"
            );
        }
        return $normalized;
    }

    public function getIndex(): array
    {
        $fullPath = $this->storageRoot . DIRECTORY_SEPARATOR . 'index' . DIRECTORY_SEPARATOR . 'auth.json';
        if (!file_exists($fullPath)) {
            return [
                'schema_version' => '1.0.0',
                'generation' => 1,
                'updated_at' => $this->clock->utcIso(),
                'subjects_by_username' => [],
                'subjects' => [],
            ];
        }

        $content = file_get_contents($fullPath);
        $data = json_decode($content ?: '', true);
        if (!is_array($data)) {
            throw new RuntimeException("Berkas auth.json rusak/korup");
        }
        return $data;
    }

    public function isUsernameAvailable(string $username, ?string $excludeSubjectId = null): bool
    {
        $normalized = $this->normalizeUsername($username);
        $index = $this->getIndex();
        if (!isset($index['subjects_by_username'][$normalized])) {
            return true;
        }

        $existingSubjectId = $index['subjects_by_username'][$normalized]['subject_id'] ?? null;
        return $excludeSubjectId !== null && $existingSubjectId === $excludeSubjectId;
    }

    public function findByUsername(string $username): ?array
    {
        $normalized = strtolower(trim($username));
        $index = $this->getIndex();
        $mapping = $index['subjects_by_username'][$normalized] ?? null;
        if (!$mapping) {
            return null;
        }

        $subjectId = $mapping['subject_id'];
        return $index['subjects'][$subjectId] ?? null;
    }

    public function getSubject(string $subjectId): ?array
    {
        $index = $this->getIndex();
        return $index['subjects'][$subjectId] ?? null;
    }

    public function registerSubject(
        TransactionContext $ctx,
        string $id,
        string $kind,
        string $username,
        int $authVersion,
        bool $active,
        ?string $role = null
    ): void {
        $normalized = $this->normalizeUsername($username);
        $index = $ctx->readJson(self::FILE_PATH) ?? $this->getIndex();

        if (isset($index['subjects_by_username'][$normalized])) {
            $existingId = $index['subjects_by_username'][$normalized]['subject_id'];
            if ($existingId !== $id) {
                throw new RuntimeException("Username '{$normalized}' sudah digunakan oleh akun lain.");
            }
        }

        $index['generation'] = ($index['generation'] ?? 0) + 1;
        $index['updated_at'] = $this->clock->utcIso();

        $index['subjects_by_username'][$normalized] = [
            'subject_id' => $id,
            'subject_kind' => $kind,
        ];

        $index['subjects'][$id] = [
            'subject_id' => $id,
            'subject_kind' => $kind,
            'username_normalized' => $normalized,
            'auth_version' => $authVersion,
            'active' => $active,
            'deleted' => false,
            'role' => $role,
            'active_session_token_hash' => null,
        ];

        $ctx->writeJson(self::FILE_PATH, $index);
    }

    public function updateSubject(
        TransactionContext $ctx,
        string $id,
        int $authVersion,
        bool $active,
        bool $deleted,
        ?string $sessionTokenHash = null,
        ?string $username = null
    ): void {
        $index = $ctx->readJson(self::FILE_PATH) ?? $this->getIndex();
        if (!isset($index['subjects'][$id])) {
            throw new RuntimeException("Subject ID {$id} tidak ditemukan di auth index");
        }

        $index['generation'] = ($index['generation'] ?? 0) + 1;
        $index['updated_at'] = $this->clock->utcIso();

        if ($username !== null) {
            $normalized = $this->normalizeUsername($username);
            $oldUsername = $index['subjects'][$id]['username_normalized'];
            if ($normalized !== $oldUsername) {
                $owner = $index['subjects_by_username'][$normalized]['subject_id'] ?? null;
                if ($owner !== null && $owner !== $id) {
                    throw new InvalidArgumentException("Username '{$normalized}' sudah digunakan.", 400);
                }
                unset($index['subjects_by_username'][$oldUsername]);
                $index['subjects_by_username'][$normalized] = [
                    'subject_id' => $id,
                    'subject_kind' => $index['subjects'][$id]['subject_kind'],
                ];
                $index['subjects'][$id]['username_normalized'] = $normalized;
            }
        }

        $index['subjects'][$id]['auth_version'] = $authVersion;
        $index['subjects'][$id]['active'] = $active;
        $index['subjects'][$id]['deleted'] = $deleted;
        if ($sessionTokenHash !== null) {
            $index['subjects'][$id]['active_session_token_hash'] = $sessionTokenHash;
        }

        $ctx->writeJson(self::FILE_PATH, $index);
    }

    /**
     * Menghapus pemetaan username dan menandai subject telah dipurge secara permanen.
     */
    public function purgeSubject(TransactionContext $ctx, string $id): void
    {
        $index = $ctx->readJson(self::FILE_PATH) ?? $this->getIndex();
        if (!isset($index['subjects'][$id])) {
            return;
        }

        $index['generation'] = ($index['generation'] ?? 0) + 1;
        $index['updated_at'] = $this->clock->utcIso();

        $normalized = $index['subjects'][$id]['username_normalized'] ?? null;
        if ($normalized && isset($index['subjects_by_username'][$normalized])) {
            unset($index['subjects_by_username'][$normalized]);
        }

        $index['subjects'][$id]['deleted'] = true;
        $index['subjects'][$id]['active'] = false;
        $index['subjects'][$id]['active_session_token_hash'] = null;
        $index['subjects'][$id]['purged'] = true;

        $ctx->writeJson(self::FILE_PATH, $index);
    }
}
