<?php

declare(strict_types=1);

namespace App\Storage;

use App\Audit\AuditLogger;
use App\Core\ClockInterface;
use DateTimeImmutable;
use RuntimeException;

final class PurgeService
{
    private string $storageRoot;
    private TransactionManager $txManager;
    private MemberRepository $memberRepo;
    private AuthIndexRepository $authIndex;
    private AuditLogger $auditLogger;
    private ClockInterface $clock;

    public const LEDGER_PATH = 'ledger/deletions.json';

    public function __construct(
        string $storageRoot,
        TransactionManager $txManager,
        MemberRepository $memberRepo,
        AuthIndexRepository $authIndex,
        AuditLogger $auditLogger,
        ClockInterface $clock
    ) {
        $this->storageRoot = rtrim($storageRoot, '/\\');
        $this->txManager = $txManager;
        $this->memberRepo = $memberRepo;
        $this->authIndex = $authIndex;
        $this->auditLogger = $auditLogger;
        $this->clock = $clock;
    }

    /**
     * Memeriksa dan membersihkan record soft-delete yang telah melewati jendela 30 hari (purge_after <= now).
     * Seluruh operasi dicatat dalam Deletion Ledger independen dan audit trail.
     *
     * @return array{
     *   purged_count: int,
     *   purged_members: array<string>,
     *   ledger_entries: array<array>
     * }
     */
    public function purgeExpiredRecords(): array
    {
        $nowUtc = $this->clock->nowUtc();
        $nowUtcIso = $nowUtc->format('Y-m-d\TH:i:s\Z');

        $membersDir = $this->storageRoot . DIRECTORY_SEPARATOR . 'subjects' . DIRECTORY_SEPARATOR . 'members';
        if (!is_dir($membersDir)) {
            return ['purged_count' => 0, 'purged_members' => [], 'ledger_entries' => []];
        }

        $files = glob($membersDir . DIRECTORY_SEPARATOR . '*.json') ?: [];
        $candidatesToPurge = [];

        foreach ($files as $file) {
            $content = file_get_contents($file);
            $member = json_decode($content ?: '', true);

            if (!is_array($member) || empty($member['deleted_at'])) {
                continue;
            }

            $purgeAfter = $member['purge_after'] ?? null;
            if (!$purgeAfter) {
                continue;
            }

            $purgeAfterDt = new DateTimeImmutable($purgeAfter);
            if ($nowUtc >= $purgeAfterDt) {
                $candidatesToPurge[] = $member;
            }
        }

        if (empty($candidatesToPurge)) {
            return ['purged_count' => 0, 'purged_members' => [], 'ledger_entries' => []];
        }

        $purgedMembers = [];
        $newLedgerEntries = [];

        // Eksekusi pembersihan secara transaksional
        $this->txManager->transactional(function (TransactionContext $ctx) use ($candidatesToPurge, $nowUtcIso, &$purgedMembers, &$newLedgerEntries) {
            // Muat ledger deletions lama
            $ledger = $ctx->readJson(self::LEDGER_PATH) ?? [
                'schema_version' => '1.0.0',
                'entries' => [],
            ];

            foreach ($candidatesToPurge as $member) {
                $memberId = $member['id'];
                $username = $member['username_normalized'] ?? '';

                // 1. Hapus berkas fisik subject member
                $memberFilePath = $this->memberRepo->getMemberPath($memberId);
                $ctx->deleteFile($memberFilePath);

                // 2. Hapus sesi aktif jika ada
                $subjectIndex = $this->authIndex->getSubject($memberId);
                $activeSessionHash = $subjectIndex['active_session_token_hash'] ?? null;
                if ($activeSessionHash) {
                    $ctx->deleteFile("security/sessions/{$activeSessionHash}.json");
                }

                // 3. Catat entri tombstone di Deletion Ledger (minimal: opaque ID, timestamps, tx_id)
                $ledgerEntry = [
                    'member_id' => $memberId,
                    'deleted_at' => $member['deleted_at'],
                    'purged_at' => $nowUtcIso,
                    'tx_id' => $ctx->getTxId(),
                ];

                $ledger['entries'][] = $ledgerEntry;
                $newLedgerEntries[] = $ledgerEntry;
                $purgedMembers[] = $memberId;

                // 4. Update auth index: lepaskan pemetaan username dan tandai purged
                $this->authIndex->purgeSubject($ctx, $memberId);

                // 5. Catat event audit append-only
                $this->auditLogger->log(
                    $ctx,
                    ['kind' => 'system', 'id' => 'purge_worker'],
                    'purge_member',
                    ['kind' => 'member', 'id' => $memberId],
                    'success',
                    [
                        'profile_version' => (int)($member['profile_version'] ?? 1),
                        'auth_version' => (int)($member['auth_version'] ?? 1),
                    ]
                );
            }

            // Tulis kembali ledger deletions
            $ctx->writeJson(self::LEDGER_PATH, $ledger);
        });

        return [
            'purged_count' => count($purgedMembers),
            'purged_members' => $purgedMembers,
            'ledger_entries' => $newLedgerEntries,
        ];
    }
}
