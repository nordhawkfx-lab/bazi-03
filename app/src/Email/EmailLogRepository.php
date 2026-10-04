<?php

declare(strict_types=1);

namespace App\Email;

use App\Core\ClockInterface;
use RuntimeException;

final class EmailLogRepository
{
    private string $logsDir;
    private string $indexDir;
    private string $lockPath;

    public function __construct(
        private readonly string $storageRoot,
        private readonly ClockInterface $clock
    ) {
        $emailRoot = rtrim($this->storageRoot, '/\\') . DIRECTORY_SEPARATOR . 'email';
        $this->logsDir = $emailRoot . DIRECTORY_SEPARATOR . 'logs';
        $this->indexDir = $emailRoot . DIRECTORY_SEPARATOR . 'provider-index';
        $this->lockPath = rtrim($this->storageRoot, '/\\') . DIRECTORY_SEPARATOR . 'locks' . DIRECTORY_SEPARATOR . 'email-log.lock';
    }

    /**
     * @param array<string, mixed> $metadata
     */
    public function begin(
        string $recipient,
        string $purpose,
        string $subject,
        string $contentSummary,
        array $metadata = []
    ): string {
        return $this->withLock(function () use ($recipient, $purpose, $subject, $contentSummary, $metadata): string {
            $id = 'email-' . $this->clock->nowUtc()->format('YmdHis') . '-' . bin2hex(random_bytes(8));
            $record = [
                'schema_version' => 1,
                'id' => $id,
                'provider' => 'resend',
                'provider_id' => null,
                'recipient' => strtolower(trim($recipient)),
                'purpose' => $purpose,
                'subject' => $subject,
                // Isi rahasia (OTP/password) tidak pernah disimpan.
                'content_summary' => $contentSummary,
                'status' => 'sending',
                'requested_at' => $this->clock->utcIso(),
                'accepted_at' => null,
                'last_event_at' => null,
                'error' => null,
                'metadata' => $metadata,
                'events' => [],
            ];
            $this->writeJson($this->logPath($id), $record);
            return $id;
        });
    }

    public function markAccepted(string $id, string $providerId): void
    {
        $this->withLock(function () use ($id, $providerId): void {
            $record = $this->readById($id);
            $record['provider_id'] = $providerId;
            $record['status'] = 'accepted';
            $record['accepted_at'] = $this->clock->utcIso();
            $record['last_event_at'] = $record['accepted_at'];
            $record['events'][] = [
                'id' => null,
                'type' => 'api.accepted',
                'at' => $record['accepted_at'],
            ];
            $this->writeJson($this->logPath($id), $record);
            $this->writeJson($this->indexPath($providerId), ['log_id' => $id]);
        });
    }

    public function markFailed(string $id, string $safeError): void
    {
        $this->withLock(function () use ($id, $safeError): void {
            $record = $this->readById($id);
            $record['status'] = 'failed';
            $record['last_event_at'] = $this->clock->utcIso();
            $record['error'] = mb_substr(trim($safeError), 0, 300);
            $record['events'][] = [
                'id' => null,
                'type' => 'api.failed',
                'at' => $record['last_event_at'],
            ];
            $this->writeJson($this->logPath($id), $record);
        });
    }

    public function applyProviderEvent(
        string $providerId,
        string $eventType,
        string $eventAt,
        ?string $eventId = null,
        ?string $safeError = null
    ): bool {
        return $this->withLock(function () use ($providerId, $eventType, $eventAt, $eventId, $safeError): bool {
            $index = $this->readJson($this->indexPath($providerId));
            $logId = (string)($index['log_id'] ?? '');
            if ($logId === '') {
                return false;
            }

            $record = $this->readById($logId);
            foreach ((array)($record['events'] ?? []) as $event) {
                if ($eventId !== null && ($event['id'] ?? null) === $eventId) {
                    return true;
                }
            }

            $statusMap = [
                'email.sent' => 'sent',
                'email.delivered' => 'delivered',
                'email.delivery_delayed' => 'delayed',
                'email.bounced' => 'bounced',
                'email.complained' => 'complained',
                'email.failed' => 'failed',
                'email.suppressed' => 'suppressed',
            ];
            if (isset($statusMap[$eventType])) {
                $record['status'] = $statusMap[$eventType];
            }
            $record['last_event_at'] = $eventAt !== '' ? $eventAt : $this->clock->utcIso();
            if ($safeError !== null && $safeError !== '') {
                $record['error'] = mb_substr($safeError, 0, 300);
            }
            $record['events'][] = [
                'id' => $eventId,
                'type' => $eventType,
                'at' => $record['last_event_at'],
            ];
            $record['events'] = array_slice($record['events'], -30);
            $this->writeJson($this->logPath($logId), $record);
            return true;
        });
    }

    /** @return array<int, array<string, mixed>> */
    public function listRecent(int $limit = 100): array
    {
        $this->ensureDirectories();
        $records = [];
        foreach (glob($this->logsDir . DIRECTORY_SEPARATOR . '*.json') ?: [] as $path) {
            $record = $this->readJson($path);
            if ($record !== []) {
                $records[] = $record;
            }
        }
        usort($records, static fn(array $a, array $b): int => strcmp(
            (string)($b['requested_at'] ?? ''),
            (string)($a['requested_at'] ?? '')
        ));
        return array_slice($records, 0, max(1, min($limit, 500)));
    }

    /** @return array<string, mixed> */
    private function readById(string $id): array
    {
        if (!preg_match('/^email-[a-zA-Z0-9-]+$/', $id)) {
            throw new RuntimeException('ID log email tidak valid.');
        }
        $record = $this->readJson($this->logPath($id));
        if ($record === []) {
            throw new RuntimeException('Log email tidak ditemukan.');
        }
        return $record;
    }

    private function logPath(string $id): string
    {
        return $this->logsDir . DIRECTORY_SEPARATOR . $id . '.json';
    }

    private function indexPath(string $providerId): string
    {
        return $this->indexDir . DIRECTORY_SEPARATOR . hash('sha256', $providerId) . '.json';
    }

    /** @return array<string, mixed> */
    private function readJson(string $path): array
    {
        if (!is_file($path)) {
            return [];
        }
        $decoded = json_decode((string)file_get_contents($path), true);
        return is_array($decoded) ? $decoded : [];
    }

    /** @param array<string, mixed> $data */
    private function writeJson(string $path, array $data): void
    {
        $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        if ($json === false || file_put_contents($path, $json . PHP_EOL, LOCK_EX) === false) {
            throw new RuntimeException('Gagal menulis log email.');
        }
        @chmod($path, 0640);
    }

    private function ensureDirectories(): void
    {
        foreach ([$this->logsDir, $this->indexDir, dirname($this->lockPath)] as $dir) {
            if (!is_dir($dir) && !mkdir($dir, 0750, true) && !is_dir($dir)) {
                throw new RuntimeException('Gagal membuat direktori log email.');
            }
        }
    }

    private function withLock(callable $callback): mixed
    {
        $this->ensureDirectories();
        $handle = fopen($this->lockPath, 'c+');
        if ($handle === false || !flock($handle, LOCK_EX)) {
            throw new RuntimeException('Gagal mengunci log email.');
        }
        try {
            return $callback();
        } finally {
            flock($handle, LOCK_UN);
            fclose($handle);
        }
    }
}
