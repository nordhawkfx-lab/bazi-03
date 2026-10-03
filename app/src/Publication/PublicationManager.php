<?php

declare(strict_types=1);

namespace App\Publication;

use App\Audit\AuditLogger;
use App\Core\ClockInterface;
use App\Storage\TransactionContext;
use App\Storage\TransactionManager;
use InvalidArgumentException;
use RuntimeException;

final class PublicationManager
{
    private string $storageRoot;
    private TransactionManager $txManager;
    private AuditLogger $auditLogger;
    private ClockInterface $clock;

    public function __construct(
        string $storageRoot,
        TransactionManager $txManager,
        AuditLogger $auditLogger,
        ClockInterface $clock
    ) {
        $this->storageRoot = rtrim($storageRoot, '/\\');
        $this->txManager = $txManager;
        $this->auditLogger = $auditLogger;
        $this->clock = $clock;
    }

    public function getPublicationsDir(): string
    {
        return $this->storageRoot . DIRECTORY_SEPARATOR . 'publications';
    }

    public function getCurrentPointerPath(): string
    {
        return 'publications/current.json';
    }

    /**
     * Membaca informasi publikasi manifest yang sedang aktif saat ini.
     */
    public function getCurrentPublication(): ?array
    {
        $fullPath = $this->storageRoot . DIRECTORY_SEPARATOR . 'publications' . DIRECTORY_SEPARATOR . 'current.json';
        if (!file_exists($fullPath)) {
            return null;
        }

        $content = file_get_contents($fullPath);
        $data = json_decode($content ?: '', true);
        return is_array($data) ? $data : null;
    }

    /**
     * Menerbitkan generasi manifest publikasi baru secara atomik.
     * Tidak mengubah berkas data member atau transaksi yang ada.
     *
     * @param array $manifestData Metadata isi publikasi (checksum, rules_version, calendar_version, dll)
     * @param string $actorId ID actor pembuat (Owner)
     */
    public function publishNewGeneration(array $manifestData, string $actorId = 'owner'): array
    {
        return $this->txManager->transactional(function (TransactionContext $ctx) use ($manifestData, $actorId) {
            $current = $ctx->readJson($this->getCurrentPointerPath());
            $lastGen = (int)($current['generation'] ?? 0);
            $newGen = $lastGen + 1;

            $nowUtcIso = $this->clock->utcIso();
            $genDirRelative = "publications/gen_{$newGen}";
            $manifestPathRelative = "{$genDirRelative}/manifest.json";

            $manifestRecord = array_merge($manifestData, [
                'schema_version' => '1.0.0',
                'generation' => $newGen,
                'published_at' => $nowUtcIso,
                'published_by' => $actorId,
                'tx_id' => $ctx->getTxId(),
            ]);

            $checksum = hash('sha256', json_encode($manifestRecord, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
            $manifestRecord['manifest_sha256'] = $checksum;

            // Tulis manifest di direktori generasi immutable
            $ctx->writeJson($manifestPathRelative, $manifestRecord);

            // Perbarui pointer atomik current.json
            $currentPointer = [
                'schema_version' => '1.0.0',
                'generation' => $newGen,
                'active_generation_dir' => $genDirRelative,
                'manifest_path' => $manifestPathRelative,
                'manifest_sha256' => $checksum,
                'updated_at' => $nowUtcIso,
                'updated_by' => $actorId,
                'tx_id' => $ctx->getTxId(),
            ];

            $ctx->writeJson($this->getCurrentPointerPath(), $currentPointer);

            // Audit
            $this->auditLogger->log(
                $ctx,
                ['kind' => 'admin', 'id' => $actorId],
                'publish_generation',
                ['kind' => 'publication', 'id' => "gen_{$newGen}"],
                'success',
                [
                    'generation' => $newGen,
                    'checksum' => $checksum,
                ]
            );

            return $currentPointer;
        });
    }

    /**
     * Melakukan rollback manifest ke generasi sebelumnya secara atomik.
     * Mengikat generasi target tanpa menulis ulang direktori immutable generasi lama.
     */
    public function rollbackToGeneration(int $targetGeneration, string $actorId = 'owner'): array
    {
        return $this->txManager->transactional(function (TransactionContext $ctx) use ($targetGeneration, $actorId) {
            $targetManifestPath = "publications/gen_{$targetGeneration}/manifest.json";
            $targetManifest = $ctx->readJson($targetManifestPath);

            if (!$targetManifest) {
                $fullPath = $this->storageRoot . DIRECTORY_SEPARATOR . 'publications' . DIRECTORY_SEPARATOR . "gen_{$targetGeneration}" . DIRECTORY_SEPARATOR . 'manifest.json';
                if (file_exists($fullPath)) {
                    $targetManifest = json_decode(file_get_contents($fullPath) ?: '', true);
                }
            }

            if (!is_array($targetManifest)) {
                throw new InvalidArgumentException("Generasi target gen_{$targetGeneration} tidak ditemukan di sistem.");
            }

            $current = $ctx->readJson($this->getCurrentPointerPath());
            $lastGen = (int)($current['generation'] ?? 0);
            $newRollbackGen = $lastGen + 1;
            $nowUtcIso = $this->clock->utcIso();

            // Sesuai kontrak 06: Rollback manifest menaikkan generation baru yang mengikat manifest target
            $rollbackRecord = [
                'schema_version' => '1.0.0',
                'generation' => $newRollbackGen,
                'is_rollback' => true,
                'rolled_back_to_generation' => $targetGeneration,
                'manifest_sha256' => $targetManifest['manifest_sha256'] ?? '',
                'active_generation_dir' => "publications/gen_{$targetGeneration}",
                'manifest_path' => $targetManifestPath,
                'updated_at' => $nowUtcIso,
                'updated_by' => $actorId,
                'tx_id' => $ctx->getTxId(),
            ];

            $ctx->writeJson($this->getCurrentPointerPath(), $rollbackRecord);

            // Audit
            $this->auditLogger->log(
                $ctx,
                ['kind' => 'admin', 'id' => $actorId],
                'rollback_generation',
                ['kind' => 'publication', 'id' => "gen_{$targetGeneration}"],
                'success',
                [
                    'target_generation' => $targetGeneration,
                    'new_generation' => $newRollbackGen,
                ]
            );

            return $rollbackRecord;
        });
    }
}
