<?php

declare(strict_types=1);

namespace App\Audit;

use RuntimeException;

final class AuditVerifier
{
    private string $storageRoot;

    public function __construct(string $storageRoot)
    {
        $this->storageRoot = rtrim($storageRoot, '/\\');
    }

    /**
     * Memverifikasi integritas seluruh berkas log audit dan rantai hash SHA-256.
     *
     * @return array{
     *   valid: bool,
     *   total_events: int,
     *   errors: array<string>,
     *   head_hash: ?string,
     *   date_range: array{start: ?string, end: ?string}
     * }
     */
    public function verify(): array
    {
        $auditDir = $this->storageRoot . DIRECTORY_SEPARATOR . 'audit';
        if (!is_dir($auditDir)) {
            return [
                'valid' => true,
                'total_events' => 0,
                'errors' => [],
                'head_hash' => null,
                'date_range' => ['start' => null, 'end' => null],
            ];
        }

        // Kumpulkan semua berkas audit
        $files = [];
        $dayDirs = glob($auditDir . DIRECTORY_SEPARATOR . '*', GLOB_ONLYDIR) ?: [];
        sort($dayDirs);

        foreach ($dayDirs as $dayDir) {
            $dayFiles = glob($dayDir . DIRECTORY_SEPARATOR . '*.json') ?: [];
            foreach ($dayFiles as $df) {
                $files[] = $df;
            }
        }

        if (empty($files)) {
            return [
                'valid' => true,
                'total_events' => 0,
                'errors' => [],
                'head_hash' => null,
                'date_range' => ['start' => null, 'end' => null],
            ];
        }

        // Muat seluruh event dan urutkan berdasarkan occurred_at
        $events = [];
        $errors = [];

        foreach ($files as $file) {
            $content = file_get_contents($file);
            $data = json_decode($content ?: '', true);

            if (!is_array($data) || !isset($data['event_id'], $data['occurred_at'], $data['event_sha256'])) {
                $errors[] = "Berkas audit korup atau struktur tidak sah: {$file}";
                continue;
            }

            $events[] = [
                'file' => $file,
                'data' => $data,
            ];
        }

        // Topological sort: pastikan parent (previous_event_sha256) selalu berada sebelum child
        $hashToIdx = [];
        $children = [];
        $inDegree = [];

        foreach ($events as $idx => $item) {
            $h = $item['data']['event_sha256'] ?? '';
            $hashToIdx[$h] = $idx;
            $children[$idx] = [];
            $inDegree[$idx] = 0;
        }

        foreach ($events as $idx => $item) {
            $prev = $item['data']['previous_event_sha256'] ?? null;
            if ($prev !== null && isset($hashToIdx[$prev])) {
                $parentIdx = $hashToIdx[$prev];
                $children[$parentIdx][] = $idx;
                $inDegree[$idx]++;
            }
        }

        $ready = [];
        foreach ($events as $idx => $item) {
            if ($inDegree[$idx] === 0) {
                $ready[] = $idx;
            }
        }

        // Urutkan simpul akar berdasarkan occurred_at
        usort($ready, function (int $a, int $b) use ($events): int {
            return strcmp($events[$a]['data']['occurred_at'], $events[$b]['data']['occurred_at']);
        });

        $sortedEvents = [];
        while (!empty($ready)) {
            $curr = array_shift($ready);
            $sortedEvents[] = $events[$curr];

            foreach ($children[$curr] as $child) {
                $inDegree[$child]--;
                if ($inDegree[$child] === 0) {
                    $ready[] = $child;
                    usort($ready, function (int $a, int $b) use ($events): int {
                        return strcmp($events[$a]['data']['occurred_at'], $events[$b]['data']['occurred_at']);
                    });
                }
            }
        }

        if (count($sortedEvents) < count($events)) {
            foreach ($events as $item) {
                if (!in_array($item, $sortedEvents, true)) {
                    $sortedEvents[] = $item;
                }
            }
        }

        $events = $sortedEvents;

        $previousExpectedHash = null;
        $totalValid = 0;
        $firstTimestamp = null;
        $lastTimestamp = null;

        foreach ($events as $index => $item) {
            $event = $item['data'];
            $file = $item['file'];
            $storedHash = $event['event_sha256'] ?? '';

            if ($firstTimestamp === null) {
                $firstTimestamp = $event['occurred_at'];
            }
            $lastTimestamp = $event['occurred_at'];

            // 1. Verifikasi kalkulasi hash payload event itu sendiri
            $payloadToVerify = $event;
            unset($payloadToVerify['event_sha256']);
            $expectedEventHash = hash('sha256', json_encode($payloadToVerify, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));

            if (!hash_equals($expectedEventHash, $storedHash)) {
                $errors[] = "Integritas hash terlanggar pada event {$event['event_id']} ({$file}): hash tersimpan {$storedHash} != dihitung {$expectedEventHash}";
            }

            // 2. Verifikasi keterikatan rantai hash terhadap event sebelumnya
            $prevHashInEvent = $event['previous_event_sha256'] ?? null;
            if ($previousExpectedHash !== null) {
                if ($prevHashInEvent !== $previousExpectedHash) {
                    $errors[] = "Rantai hash terputus pada event {$event['event_id']} ({$file}): previous_event_sha256 ({$prevHashInEvent}) != hash event sebelumnya ({$previousExpectedHash})";
                }
            } else {
                // Event pertama: harus null jika rantai sah sejak awal
                if ($prevHashInEvent !== null) {
                    $errors[] = "Rantai hash terputus pada event awal {$event['event_id']} ({$file}): previous_event_sha256 ({$prevHashInEvent}) tidak memiliki pendahulu yang sah";
                }
            }

            $previousExpectedHash = $storedHash;
            $totalValid++;
        }

        return [
            'valid' => empty($errors),
            'total_events' => $totalValid,
            'errors' => $errors,
            'head_hash' => $previousExpectedHash,
            'date_range' => [
                'start' => $firstTimestamp,
                'end' => $lastTimestamp,
            ],
        ];
    }
}
