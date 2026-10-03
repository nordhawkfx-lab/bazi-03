<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Audit\AuditLogger;
use App\Audit\AuditVerifier;
use App\Core\FrozenClock;
use App\Publication\PublicationManager;
use App\Storage\AuthIndexRepository;
use App\Storage\FlockMutex;
use App\Storage\MemberRepository;
use App\Storage\PurgeService;
use App\Storage\TransactionContext;
use App\Storage\TransactionManager;
use RuntimeException;

final class AuditChainTest
{
    private string $tempStorage;
    private FrozenClock $clock;
    private FlockMutex $mutex;
    private TransactionManager $txManager;
    private MemberRepository $memberRepo;
    private AuthIndexRepository $authIndex;
    private AuditLogger $auditLogger;
    private AuditVerifier $auditVerifier;
    private PurgeService $purgeService;
    private PublicationManager $pubManager;

    private function assertTrue(bool $condition, string $msg = 'Assertion failed'): void
    {
        if (!$condition) {
            throw new RuntimeException($msg);
        }
    }

    private function assertEquals(mixed $expected, mixed $actual, string $msg = ''): void
    {
        if ($expected !== $actual) {
            throw new RuntimeException(
                ($msg ? $msg . ': ' : '') . "Expected " . var_export($expected, true) . ", got " . var_export($actual, true)
            );
        }
    }

    public function setUp(): void
    {
        $this->tempStorage = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'bazi_audit_test_' . bin2hex(random_bytes(6));
        mkdir($this->tempStorage . '/locks', 0750, true);
        mkdir($this->tempStorage . '/subjects/members', 0750, true);
        mkdir($this->tempStorage . '/index', 0750, true);
        mkdir($this->tempStorage . '/transactions', 0750, true);
        mkdir($this->tempStorage . '/security/sessions', 0750, true);
        mkdir($this->tempStorage . '/audit', 0750, true);
        mkdir($this->tempStorage . '/ledger', 0750, true);
        mkdir($this->tempStorage . '/publications', 0750, true);

        $this->clock = new FrozenClock('2026-10-03T10:00:00Z');
        $this->mutex = new FlockMutex($this->tempStorage . '/locks');
        $this->txManager = new TransactionManager($this->tempStorage, $this->mutex, $this->clock);
        $this->memberRepo = new MemberRepository($this->tempStorage, $this->clock);
        $this->authIndex = new AuthIndexRepository($this->tempStorage, $this->clock);
        $this->auditLogger = new AuditLogger($this->tempStorage, $this->clock);
        $this->auditVerifier = new AuditVerifier($this->tempStorage);

        $this->purgeService = new PurgeService(
            $this->tempStorage,
            $this->txManager,
            $this->memberRepo,
            $this->authIndex,
            $this->auditLogger,
            $this->clock
        );

        $this->pubManager = new PublicationManager(
            $this->tempStorage,
            $this->txManager,
            $this->auditLogger,
            $this->clock
        );
    }

    public function tearDown(): void
    {
        $this->mutex->releaseAll();
        $it = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($this->tempStorage, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($it as $file) {
            if ($file->isDir()) {
                @rmdir($file->getRealPath());
            } else {
                @unlink($file->getRealPath());
            }
        }
        @rmdir($this->tempStorage);
    }

    public function testAuditChainIntactPassesVerification(): void
    {
        // Catat 3 event audit berurutan
        $this->txManager->transactional(function (TransactionContext $ctx) {
            $this->auditLogger->log(
                $ctx,
                ['kind' => 'admin', 'id' => 'admin-1'],
                'create_member',
                ['kind' => 'member', 'id' => 'member-1'],
                'success'
            );
        });

        $this->txManager->transactional(function (TransactionContext $ctx) {
            $this->auditLogger->log(
                $ctx,
                ['kind' => 'admin', 'id' => 'admin-1'],
                'update_member',
                ['kind' => 'member', 'id' => 'member-1'],
                'success'
            );
        });

        $this->txManager->transactional(function (TransactionContext $ctx) {
            $this->auditLogger->log(
                $ctx,
                ['kind' => 'admin', 'id' => 'owner-1'],
                'reset_password',
                ['kind' => 'member', 'id' => 'member-1'],
                'success'
            );
        });

        $report = $this->auditVerifier->verify();

        $this->assertTrue($report['valid'], 'Intact audit chain must be valid');
        $this->assertEquals(3, $report['total_events']);
        $this->assertTrue(empty($report['errors']), 'Errors array must be empty');
        $this->assertTrue($report['head_hash'] !== null, 'Head hash must be present');
    }

    public function testAuditChainDetectsTamperedPayload(): void
    {
        // Catat 2 event
        $this->txManager->transactional(function (TransactionContext $ctx) {
            $this->auditLogger->log(
                $ctx,
                ['kind' => 'admin', 'id' => 'admin-1'],
                'create_member',
                ['kind' => 'member', 'id' => 'member-1'],
                'success'
            );
        });

        $this->txManager->transactional(function (TransactionContext $ctx) {
            $this->auditLogger->log(
                $ctx,
                ['kind' => 'admin', 'id' => 'admin-1'],
                'update_member',
                ['kind' => 'member', 'id' => 'member-1'],
                'success'
            );
        });

        // Verifikasi dulu valid
        $this->assertTrue($this->auditVerifier->verify()['valid']);

        // Tamper: ubah isi salah satu berkas audit secara ilegal di disk
        $auditFiles = glob($this->tempStorage . '/audit/*/*.json') ?: [];
        $this->assertTrue(count($auditFiles) >= 2);

        $targetFile = $auditFiles[0];
        $content = json_decode(file_get_contents($targetFile), true);
        $content['action'] = 'malicious_tampered_action'; // ubah action tanpa update event_sha256
        file_put_contents($targetFile, json_encode($content));

        // Verifikasi ulang: harus mendeteksi pelanggaran integritas
        $tamperedReport = $this->auditVerifier->verify();
        $this->assertTrue(!$tamperedReport['valid'], 'Tampered audit log must fail verification');
        $this->assertTrue(!empty($tamperedReport['errors']), 'Must report tampering errors');
    }

    public function testAuditChainDetectsInjectedOrBrokenChain(): void
    {
        // Catat 2 event sah
        $this->txManager->transactional(function (TransactionContext $ctx) {
            $this->auditLogger->log(
                $ctx,
                ['kind' => 'admin', 'id' => 'admin-1'],
                'create_member',
                ['kind' => 'member', 'id' => 'member-1'],
                'success'
            );
        });

        $this->txManager->transactional(function (TransactionContext $ctx) {
            $this->auditLogger->log(
                $ctx,
                ['kind' => 'admin', 'id' => 'admin-1'],
                'update_member',
                ['kind' => 'member', 'id' => 'member-1'],
                'success'
            );
        });

        // Injeksi event palsu dengan previous_event_sha256 sembarangan
        $injectedFile = $this->tempStorage . '/audit/2026-10-03/fake_event_' . bin2hex(random_bytes(8)) . '.json';
        $fakeEvent = [
            'schema_version' => '1.0.0',
            'event_id' => 'fake-001',
            'tx_id' => 'tx-fake',
            'occurred_at' => '2026-10-03T10:00:01Z',
            'actor' => ['kind' => 'hacker', 'id' => 'intruder'],
            'action' => 'inject_data',
            'target' => null,
            'outcome' => 'success',
            'versions' => [],
            'correlation_id' => 'fake-corr',
            'previous_event_sha256' => 'deadbeefcafebabe000000000000000000000000000000000000000000000000',
        ];
        $fakeEvent['event_sha256'] = hash('sha256', json_encode($fakeEvent, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
        file_put_contents($injectedFile, json_encode($fakeEvent));

        $report = $this->auditVerifier->verify();
        $this->assertTrue(!$report['valid'], 'Injected event must break the hash chain');
    }

    public function testPurgeServiceHardDeletesExpiredSoftDeletedRecordsAndWritesLedger(): void
    {
        // Member 1: Soft-deleted dan SUDAH kadaluwarsa (purge_after = 2026-10-01, clock = 2026-10-03)
        $m1 = 'member-expired-001';
        $this->txManager->transactional(function (TransactionContext $ctx) use ($m1) {
            $this->memberRepo->create($ctx, [
                'id' => $m1,
                'username' => 'expired.user',
                'name' => 'Expired User',
                'password_hash' => 'hash',
                'natal_day_pillar' => '甲子',
                'yong_shen' => ['fire'],
                'ji_shen' => ['water'],
                'sections' => ['hari_bisnis'],
                'active' => false,
            ]);
            $this->authIndex->registerSubject($ctx, $m1, 'member', 'expired.user', 1, false);

            // Set soft-deleted status
            $memberData = $ctx->readJson($this->memberRepo->getMemberPath($m1));
            $memberData['deleted_at'] = '2026-09-01T10:00:00Z';
            $memberData['purge_after'] = '2026-10-01T10:00:00Z'; // kadaluwarsa
            $ctx->writeJson($this->memberRepo->getMemberPath($m1), $memberData);
        });

        // Member 2: Soft-deleted tetapi BELUM kadaluwarsa (purge_after = 2026-10-25)
        $m2 = 'member-pending-purge-002';
        $this->txManager->transactional(function (TransactionContext $ctx) use ($m2) {
            $this->memberRepo->create($ctx, [
                'id' => $m2,
                'username' => 'pending.user',
                'name' => 'Pending Purge User',
                'password_hash' => 'hash',
                'natal_day_pillar' => '甲子',
                'yong_shen' => ['fire'],
                'ji_shen' => ['water'],
                'sections' => ['hari_bisnis'],
                'active' => false,
            ]);
            $this->authIndex->registerSubject($ctx, $m2, 'member', 'pending.user', 1, false);

            $memberData = $ctx->readJson($this->memberRepo->getMemberPath($m2));
            $memberData['deleted_at'] = '2026-09-25T10:00:00Z';
            $memberData['purge_after'] = '2026-10-25T10:00:00Z'; // belum kadaluwarsa
            $ctx->writeJson($this->memberRepo->getMemberPath($m2), $memberData);
        });

        // Jalankan purge
        $result = $this->purgeService->purgeExpiredRecords();

        $this->assertEquals(1, $result['purged_count'], 'Only expired member must be purged');
        $this->assertTrue(in_array($m1, $result['purged_members'], true));

        // Verifikasi fisik: file m1 terhapus
        $m1File = $this->tempStorage . '/subjects/members/' . $m1 . '.json';
        $this->assertTrue(!file_exists($m1File), 'Expired member file must be hard-deleted');

        // Verifikasi fisik: file m2 masih ada
        $m2File = $this->tempStorage . '/subjects/members/' . $m2 . '.json';
        $this->assertTrue(file_exists($m2File), 'Unexpired member file must be preserved');

        // Verifikasi Deletion Ledger (minimal, tanpa PII)
        $ledgerFile = $this->tempStorage . '/' . PurgeService::LEDGER_PATH;
        $this->assertTrue(file_exists($ledgerFile), 'Deletion ledger must be created');
        $ledger = json_decode(file_get_contents($ledgerFile), true);
        $this->assertEquals(1, count($ledger['entries']));
        $this->assertEquals($m1, $ledger['entries'][0]['member_id']);
        $this->assertTrue(!isset($ledger['entries'][0]['username_normalized']), 'Ledger must not contain username');

        // Verifikasi pemetaan username telah dilepaskan dari auth index
        $this->assertTrue($this->authIndex->isUsernameAvailable('expired.user'), 'Purged username must become available again');
    }

    public function testPublicationManagerAtomicPublishAndRollback(): void
    {
        // 1. Publikasi generasi 1
        $pub1 = $this->pubManager->publishNewGeneration([
            'rules_version' => '0.5.0',
            'calendar_coverage' => '2026-10 to 2026-12',
            'manifest_notes' => 'Generasi rilis awal',
        ], 'owner');

        $this->assertEquals(1, $pub1['generation']);
        $current = $this->pubManager->getCurrentPublication();
        $this->assertEquals(1, $current['generation']);

        // 2. Publikasi generasi 2
        $pub2 = $this->pubManager->publishNewGeneration([
            'rules_version' => '0.5.1',
            'calendar_coverage' => '2026-10 to 2027-03',
            'manifest_notes' => 'Pembaruan ekspansi horizon',
        ], 'owner');

        $this->assertEquals(2, $pub2['generation']);
        $current = $this->pubManager->getCurrentPublication();
        $this->assertEquals(2, $current['generation']);

        // 3. Rollback ke generasi 1
        $rollback = $this->pubManager->rollbackToGeneration(1, 'owner');

        $this->assertEquals(3, $rollback['generation'], 'Rollback creates new generation pointer');
        $this->assertEquals(1, $rollback['rolled_back_to_generation']);
        $this->assertTrue($rollback['is_rollback']);

        $currentAfter = $this->pubManager->getCurrentPublication();
        $this->assertEquals(3, $currentAfter['generation']);
        $this->assertEquals(1, $currentAfter['rolled_back_to_generation']);
    }

    public function testAuditChainAcrossMidnightDayBoundary(): void
    {
        // 1. Catat event pada 2026-10-03 (sebelum tengah malam)
        $this->clock->setUtc('2026-10-03T23:59:50Z');
        $this->txManager->transactional(function (TransactionContext $ctx) {
            $this->auditLogger->log(
                $ctx,
                ['kind' => 'admin', 'id' => 'admin-1'],
                'day1_event',
                ['kind' => 'member', 'id' => 'member-1'],
                'success'
            );
        });

        // 2. Simulasikan proses PHP baru (instance AuditLogger baru tanpa cache memory)
        $newLogger = new AuditLogger($this->tempStorage, $this->clock);

        // 3. Waktu berpindah ke hari berikutnya 2026-10-04 (sesudah tengah malam)
        $this->clock->setUtc('2026-10-04T00:00:15Z');
        $this->txManager->transactional(function (TransactionContext $ctx) use ($newLogger) {
            $newLogger->log(
                $ctx,
                ['kind' => 'admin', 'id' => 'admin-1'],
                'day2_event_after_midnight',
                ['kind' => 'member', 'id' => 'member-1'],
                'success'
            );
        });

        // 4. Verifikasi seluruh rantai audit: harus valid dan terikat lintas hari
        $report = $this->auditVerifier->verify();
        $this->assertTrue($report['valid'], 'Cross-day midnight audit chain must be valid');
        $this->assertEquals(2, $report['total_events']);
        $this->assertTrue(empty($report['errors']));
    }
}
