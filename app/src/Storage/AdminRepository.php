<?php

declare(strict_types=1);

namespace App\Storage;

use App\Core\ClockInterface;
use InvalidArgumentException;
use RuntimeException;

final class AdminRepository
{
    private string $storageRoot;
    private ClockInterface $clock;

    public function __construct(string $storageRoot, ClockInterface $clock)
    {
        $this->storageRoot = rtrim($storageRoot, '/\\');
        $this->clock = $clock;
    }

    public function getAdminPath(string $id): string
    {
        $id = SafeStoragePath::identifier($id);
        return "subjects/admins/{$id}.json";
    }

    public function findById(string $id): ?array
    {
        try {
            $id = SafeStoragePath::identifier($id);
        } catch (InvalidArgumentException) {
            return null;
        }
        $fullPath = $this->storageRoot . DIRECTORY_SEPARATOR . 'subjects' . DIRECTORY_SEPARATOR . 'admins' . DIRECTORY_SEPARATOR . "{$id}.json";
        if (!file_exists($fullPath)) {
            return null;
        }

        $content = file_get_contents($fullPath);
        $data = json_decode($content ?: '', true);
        return is_array($data) ? $data : null;
    }

    public function create(TransactionContext $ctx, array $data): array
    {
        $role = $data['role'] ?? 'assistant';
        if (!in_array($role, ['owner', 'assistant'], true)) {
            throw new InvalidArgumentException("Role admin harus 'owner' atau 'assistant'");
        }

        $now = $this->clock->utcIso();
        $id = $data['id'] ?? bin2hex(random_bytes(16));

        $record = [
            'schema_version' => '1.0.0',
            'id' => $id,
            'username_normalized' => strtolower(trim($data['username'])),
            'identity' => [
                'name' => trim($data['name'] ?? ''),
                'email' => strtolower(trim($data['email'] ?? '')),
            ],
            'role' => $role,
            'password_hash' => $data['password_hash'],
            'active' => (bool)($data['active'] ?? true),
            'deleted_at' => null,
            'record_version' => 1,
            'auth_version' => 1,
            'created_at' => $now,
            'updated_at' => $now,
            'last_tx_id' => $ctx->getTxId(),
        ];

        $ctx->writeJson($this->getAdminPath($id), $record);
        return $record;
    }

    /**
     * Memastikan setidaknya ada satu Owner aktif yang tersisa.
     */
    public function ensureAtLeastOneActiveOwner(string $excludeId = ''): void
    {
        $adminDir = $this->storageRoot . DIRECTORY_SEPARATOR . 'subjects' . DIRECTORY_SEPARATOR . 'admins';
        if (!is_dir($adminDir)) {
            return;
        }

        $files = glob($adminDir . DIRECTORY_SEPARATOR . '*.json') ?: [];
        $activeOwners = 0;

        foreach ($files as $file) {
            $data = json_decode(file_get_contents($file) ?: '', true);
            if (is_array($data) && ($data['role'] ?? '') === 'owner' && ($data['active'] ?? false) && empty($data['deleted_at'])) {
                if (($data['id'] ?? '') !== $excludeId) {
                    $activeOwners++;
                }
            }
        }

        if ($activeOwners < 1) {
            throw new RuntimeException("Tindakan ditolak: Sistem harus mempertahankan minimal satu akun Owner aktif non-deleted.");
        }
    }
}
