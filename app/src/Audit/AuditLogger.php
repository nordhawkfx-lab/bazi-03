<?php

declare(strict_types=1);

namespace App\Audit;

use App\Core\ClockInterface;
use App\Storage\TransactionContext;

final class AuditLogger
{
    private string $storageRoot;
    private ClockInterface $clock;
    private ?string $lastEventHash = null;

    public function __construct(string $storageRoot, ClockInterface $clock)
    {
        $this->storageRoot = rtrim($storageRoot, '/\\');
        $this->clock = $clock;
    }

    public function getAuditPath(string $dateUtc, string $eventId): string
    {
        return "audit/{$dateUtc}/{$eventId}.json";
    }

    /**
     * Mencatat event audit ke dalam transaksi aktif.
     * Tidak mencatat password, OTP, nama lengkap, email, atau isi remedy.
     */
    public function log(
        TransactionContext $ctx,
        array $actor,
        string $action,
        ?array $target,
        string $outcome,
        array $versions = [],
        ?string $correlationId = null
    ): array {
        $now = $this->clock->nowUtc();
        $dateUtc = $now->format('Y-m-d');
        $occurredAt = $now->format('Y-m-d\TH:i:s\Z');
        $eventId = bin2hex(random_bytes(16));
        $corrId = $correlationId ?? bin2hex(random_bytes(16));

        $previousHash = $this->resolvePreviousHash($dateUtc);

        $eventPayload = [
            'schema_version' => '1.0.0',
            'event_id' => $eventId,
            'tx_id' => $ctx->getTxId(),
            'occurred_at' => $occurredAt,
            'actor' => [
                'kind' => $actor['kind'] ?? 'admin',
                'id' => $actor['id'] ?? 'unknown',
            ],
            'action' => $action,
            'target' => $target ? [
                'kind' => $target['kind'] ?? 'member',
                'id' => $target['id'] ?? 'unknown',
            ] : null,
            'outcome' => $outcome,
            'versions' => $versions,
            'correlation_id' => $corrId,
            'previous_event_sha256' => $previousHash,
        ];

        $eventPayload['event_sha256'] = hash('sha256', json_encode($eventPayload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
        $this->lastEventHash = $eventPayload['event_sha256'];

        $ctx->writeJson($this->getAuditPath($dateUtc, $eventId), $eventPayload);
        return $eventPayload;
    }

    private function resolvePreviousHash(string $dateUtc): ?string
    {
        if ($this->lastEventHash !== null) {
            return $this->lastEventHash;
        }

        $auditBaseDir = $this->storageRoot . DIRECTORY_SEPARATOR . 'audit';
        if (!is_dir($auditBaseDir)) {
            return null;
        }

        $dayDirs = glob($auditBaseDir . DIRECTORY_SEPARATOR . '*', GLOB_ONLYDIR) ?: [];
        if (empty($dayDirs)) {
            return null;
        }

        // Urutkan direktori tanggal secara descending (terbaru lebih dahulu)
        rsort($dayDirs);

        foreach ($dayDirs as $dayDir) {
            $files = glob($dayDir . DIRECTORY_SEPARATOR . '*.json') ?: [];
            if (empty($files)) {
                continue;
            }

            // Ambil berkas audit dengan occurred_at terbaru
            $latestEvent = null;
            $latestTime = null;

            foreach ($files as $file) {
                $content = json_decode(file_get_contents($file) ?: '', true);
                if (is_array($content) && isset($content['occurred_at'], $content['event_sha256'])) {
                    if ($latestTime === null || strcmp($content['occurred_at'], $latestTime) > 0) {
                        $latestTime = $content['occurred_at'];
                        $latestEvent = $content;
                    }
                }
            }

            if ($latestEvent !== null) {
                return $latestEvent['event_sha256'] ?? null;
            }
        }

        return null;
    }
}
