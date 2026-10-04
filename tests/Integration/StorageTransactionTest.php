<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Core\FrozenClock;
use App\Storage\AdminRepository;
use App\Storage\AuthIndexRepository;
use App\Storage\FlockMutex;
use App\Storage\MemberRepository;
use App\Storage\RecoveryService;
use App\Storage\TransactionContext;
use App\Storage\TransactionManager;
use App\Storage\VersionConflictException;
use RuntimeException;

final class StorageTransactionTest
{
    private string $tempStorage;
    private FrozenClock $clock;
    private FlockMutex $mutex;
    private TransactionManager $txManager;
    private MemberRepository $memberRepo;
    private AuthIndexRepository $authIndex;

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
        $this->tempStorage = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'bazi_test_' . bin2hex(random_bytes(6));
        mkdir($this->tempStorage . '/locks', 0750, true);
        mkdir($this->tempStorage . '/subjects/members', 0750, true);
        mkdir($this->tempStorage . '/subjects/admins', 0750, true);
        mkdir($this->tempStorage . '/index', 0750, true);
        mkdir($this->tempStorage . '/transactions', 0750, true);

        $this->clock = new FrozenClock('2026-10-03T10:00:00Z');
        $this->mutex = new FlockMutex($this->tempStorage . '/locks');
        $this->txManager = new TransactionManager($this->tempStorage, $this->mutex, $this->clock);
        $this->memberRepo = new MemberRepository($this->tempStorage, $this->clock);
        $this->authIndex = new AuthIndexRepository($this->tempStorage, $this->clock);
    }

    public function tearDown(): void
    {
        $this->mutex->releaseAll();
        // Bersihkan temp directory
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

    public function testAtomicMemberCreationAndAuthIndex(): void
    {
        $memberId = 'test-member-001';
        $username = 'budi.santoso';

        $this->txManager->transactional(function (TransactionContext $ctx) use ($memberId, $username) {
            $created = $this->memberRepo->create($ctx, [
                'id' => $memberId,
                'username' => $username,
                'name' => 'Budi Santoso',
                'email' => 'budi@example.com',
                'password_hash' => 'hash123',
                'natal_day_pillar' => '甲子',
                'yong_shen' => ['fire'],
                'ji_shen' => ['water'],
                'sections' => ['hari_bisnis'],
            ]);

            $this->authIndex->registerSubject(
                $ctx,
                $memberId,
                'member',
                $username,
                $created['auth_version'],
                $created['active']
            );
        });

        // Verifikasi berkas tersimpan
        $member = $this->memberRepo->findById($memberId);
        $this->assertTrue($member !== null, 'Member harus tersimpan di disk');
        $this->assertEquals('budi.santoso', $member['username_normalized']);
        $this->assertEquals(1, $member['profile_version']);
        $this->assertEquals('verified', $member['verification']['status']);

        // Verifikasi auth index
        $subject = $this->authIndex->findByUsername('budi.santoso');
        $this->assertTrue($subject !== null, 'Username harus terdaftar di auth.json');
        $this->assertEquals($memberId, $subject['subject_id']);
    }

    public function testOptimisticLockingThrows409OnStaleVersion(): void
    {
        $memberId = 'test-member-002';
        $username = 'siti.rahma';

        $this->txManager->transactional(function (TransactionContext $ctx) use ($memberId, $username) {
            $created = $this->memberRepo->create($ctx, [
                'id' => $memberId,
                'username' => $username,
                'name' => 'Siti Rahma',
                'password_hash' => 'hash123',
                'natal_day_pillar' => '丙寅',
                'yong_shen' => ['metal'],
                'ji_shen' => ['wood'],
            ]);
            $this->authIndex->registerSubject($ctx, $memberId, 'member', $username, 1, true);
        });

        // Edit pertama (sukses) - expected_profile_version = 1
        $this->txManager->transactional(function (TransactionContext $ctx) use ($memberId) {
            $this->memberRepo->update($ctx, $memberId, ['name' => 'Siti Rahmawati'], 1);
        });

        $updated = $this->memberRepo->findById($memberId);
        $this->assertEquals(2, $updated['profile_version'], 'Profile version harus naik menjadi 2');

        // Edit kedua oleh admin lain dengan versi stale (expected = 1) -> Wajib lempar VersionConflictException
        $conflictCaught = false;
        try {
            $this->txManager->transactional(function (TransactionContext $ctx) use ($memberId) {
                $this->memberRepo->update($ctx, $memberId, ['name' => 'Siti R.'], 1);
            });
        } catch (VersionConflictException $e) {
            $conflictCaught = true;
            $this->assertEquals(409, $e->getCode());
            $this->assertEquals(1, $e->getExpectedVersion());
            $this->assertEquals(2, $e->getCurrentVersion());
        }

        $this->assertTrue($conflictCaught, 'Harus melempar VersionConflictException (HTTP 409)');
    }

    public function testProfileChangesApplyWithoutResettingStatus(): void
    {
        $memberId = 'test-member-003';
        $username = 'hendra.wijaya';

        $this->txManager->transactional(function (TransactionContext $ctx) use ($memberId, $username) {
            $this->memberRepo->create($ctx, [
                'id' => $memberId,
                'username' => $username,
                'natal_day_pillar' => '戊辰',
                'yong_shen' => ['earth'],
                'ji_shen' => ['wood'],
                'password_hash' => 'hash123',
                'verification' => [
                    'status' => 'verified',
                    'analyzed_by' => 'DJ Nordhawk',
                    'verified_at' => '2026-10-01T00:00:00Z',
                ],
            ]);
            $this->authIndex->registerSubject($ctx, $memberId, 'member', $username, 1, true);
        });

        // Ubah Ji Shen dari wood menjadi water
        $this->txManager->transactional(function (TransactionContext $ctx) use ($memberId) {
            $this->memberRepo->update($ctx, $memberId, ['ji_shen' => ['water']], 1);
        });

        $updated = $this->memberRepo->findById($memberId);
        $this->assertEquals('verified', $updated['verification']['status'], 'Perubahan Ji Shen harus langsung berlaku tanpa mereset status profil');
    }

    public function testCrashRecoveryAppliesPreparedJournal(): void
    {
        // Simulasikan crash di mana berkas staged dan jurnal PREPARED tertulis tapi proses crash sebelum commit selesai
        $txId = 'crash-tx-999';
        $txDir = $this->tempStorage . '/transactions/' . $txId;
        $stagedDir = $txDir . '/staged';
        mkdir($stagedDir, 0750, true);

        $targetRelPath = 'subjects/members/recovered-member.json';
        $stagedFilePath = $stagedDir . '/subjects__members__recovered-member.json';

        $recoveredData = [
            'id' => 'recovered-member',
            'name' => 'Recovered From Crash',
            'status' => 'rescued',
        ];
        file_put_contents($stagedFilePath, json_encode($recoveredData));

        $journal = [
            'tx_id' => $txId,
            'status' => 'PREPARED',
            'created_at' => $this->clock->utcIso(),
            'targets' => [
                $targetRelPath => [
                    'intent' => 'create',
                    'old_hash' => null,
                    'new_hash' => hash('sha256', json_encode($recoveredData)),
                    'staged_file' => $stagedFilePath,
                ],
            ],
        ];
        file_put_contents($txDir . '/journal.json', json_encode($journal));

        // Jalankan RecoveryService
        $recovery = new RecoveryService($this->tempStorage, $this->mutex);
        $recoveredCount = $recovery->recoverIncompleteTransactions();

        $this->assertEquals(1, $recoveredCount, 'Satu transaksi PREPARED harus berhasil dipulihkan');

        // Pastikan berkas target sekarang ada dan berisi data yang benar
        $targetFullPath = $this->tempStorage . '/' . $targetRelPath;
        $this->assertTrue(file_exists($targetFullPath), 'Berkas target harus sudah tercipta melalui roll-forward redo');
        $content = json_decode(file_get_contents($targetFullPath), true);
        $this->assertEquals('Recovered From Crash', $content['name']);
    }

    public function testSoftDeleteWindow(): void
    {
        $memberId = 'test-member-004';
        $username = 'ratna.sari';

        $this->txManager->transactional(function (TransactionContext $ctx) use ($memberId, $username) {
            $this->memberRepo->create($ctx, [
                'id' => $memberId,
                'username' => $username,
                'natal_day_pillar' => '庚申',
                'yong_shen' => ['water'],
                'ji_shen' => ['fire'],
                'password_hash' => 'hash123',
            ]);
            $this->authIndex->registerSubject($ctx, $memberId, 'member', $username, 1, true);
        });

        $this->txManager->transactional(function (TransactionContext $ctx) use ($memberId) {
            $this->memberRepo->softDelete($ctx, $memberId, 1);
        });

        $deleted = $this->memberRepo->findById($memberId);
        $this->assertTrue(!$deleted['active'], 'Member soft-deleted harus berstatus active=false');
        $this->assertEquals('2026-10-03T10:00:00Z', $deleted['deleted_at']);
        $this->assertEquals('2026-11-02T10:00:00Z', $deleted['purge_after'], 'Purge after harus tepat 30 hari sesudah deleted_at');
    }
}
