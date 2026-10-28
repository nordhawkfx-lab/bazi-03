<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Admin\AccessDeniedException;
use App\Admin\MemberAdminService;
use App\Admin\StepUpRequiredException;
use App\Audit\AuditLogger;
use App\Auth\OtpChallengeService;
use App\Auth\SessionService;
use App\Core\FrozenClock;
use App\Storage\AdminRepository;
use App\Storage\AuthIndexRepository;
use App\Storage\FlockMutex;
use App\Storage\MemberRepository;
use App\Storage\TransactionContext;
use App\Storage\TransactionManager;
use App\Storage\VersionConflictException;
use InvalidArgumentException;
use RuntimeException;

final class AdminMemberServiceTest
{
    private string $tempStorage;
    private FrozenClock $clock;
    private FlockMutex $mutex;
    private TransactionManager $txManager;
    private MemberRepository $memberRepo;
    private AdminRepository $adminRepo;
    private AuthIndexRepository $authIndex;
    private SessionService $sessionService;
    private OtpChallengeService $otpService;
    private AuditLogger $auditLogger;
    private MemberAdminService $adminService;

    // Sesi simulasi
    private array $ownerSession;
    private array $assistantSession;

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
        $this->tempStorage = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'bazi_admin_test_' . bin2hex(random_bytes(6));
        mkdir($this->tempStorage . '/locks', 0750, true);
        mkdir($this->tempStorage . '/subjects/members', 0750, true);
        mkdir($this->tempStorage . '/subjects/admins', 0750, true);
        mkdir($this->tempStorage . '/index', 0750, true);
        mkdir($this->tempStorage . '/transactions', 0750, true);
        mkdir($this->tempStorage . '/security/sessions', 0750, true);
        mkdir($this->tempStorage . '/security/otp', 0750, true);
        mkdir($this->tempStorage . '/audit', 0750, true);

        $this->clock = new FrozenClock('2026-10-03T10:00:00Z');
        $this->mutex = new FlockMutex($this->tempStorage . '/locks');
        $this->txManager = new TransactionManager($this->tempStorage, $this->mutex, $this->clock);
        $this->memberRepo = new MemberRepository($this->tempStorage, $this->clock);
        $this->adminRepo = new AdminRepository($this->tempStorage, $this->clock);
        $this->authIndex = new AuthIndexRepository($this->tempStorage, $this->clock);
        $this->sessionService = new SessionService($this->tempStorage, $this->clock, $this->authIndex);
        $this->otpService = new OtpChallengeService($this->tempStorage, $this->clock, 'test-secret-hmac-32-chars-key!!');
        $this->auditLogger = new AuditLogger($this->tempStorage, $this->clock);

        $this->adminService = new MemberAdminService(
            $this->txManager,
            $this->memberRepo,
            $this->adminRepo,
            $this->authIndex,
            $this->sessionService,
            $this->otpService,
            $this->auditLogger,
            $this->clock
        );

        // Buat akun admin di storage
        $this->txManager->transactional(function (TransactionContext $ctx) {
            $this->adminRepo->create($ctx, [
                'id' => 'admin-owner-001',
                'username' => 'dj.nordhawk',
                'name' => 'DJ Nordhawk',
                'email' => 'advisory@bazilifepath.com',
                'role' => 'owner',
                'password_hash' => password_hash('owner-password-123', PASSWORD_DEFAULT),
            ]);
            $this->authIndex->registerSubject($ctx, 'admin-owner-001', 'admin', 'dj.nordhawk', 1, true);

            $this->adminRepo->create($ctx, [
                'id' => 'admin-asst-001',
                'username' => 'asisten.bazi',
                'name' => 'Asisten BaZi',
                'email' => 'asisten@bazilifepath.com',
                'role' => 'assistant',
                'password_hash' => password_hash('asst-password-123', PASSWORD_DEFAULT),
            ]);
            $this->authIndex->registerSubject($ctx, 'admin-asst-001', 'admin', 'asisten.bazi', 1, true);
        });

        // Sesi Owner dengan fresh evidence aktif (5 menit)
        $this->ownerSession = [
            'subject_id' => 'admin-owner-001',
            'subject_kind' => 'admin',
            'role' => 'owner',
            'auth_version' => 1,
            'fresh_evidence_until' => '2026-10-03T10:05:00Z',
        ];

        // Sesi Asisten
        $this->assistantSession = [
            'subject_id' => 'admin-asst-001',
            'subject_kind' => 'admin',
            'role' => 'assistant',
            'auth_version' => 1,
        ];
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

    /**
     * 1. Pembuatan akun member menghasilkan kredensial acak display-once.
     */
    public function testMemberCreationGeneratesDisplayOncePassword(): void
    {
        $payload = [
            'name' => 'Budi Santoso',
            'email' => 'budi.santoso@example.com',
            'username' => 'budi.santoso',
            'natal_day_pillar' => '甲子',
            'yong_shen' => ['fire'],
            'ji_shen' => ['water'],
            'sections' => ['hari_bisnis', 'beramal'],
            'access_period' => [
                'starts_on' => '2026-10-03',
                'retention_months' => 6,
            ],
        ];

        $res = $this->adminService->createMember($this->assistantSession, $payload);

        $this->assertTrue(isset($res['display_password']), 'Respons create wajib menyertakan display_password');
        $displayPassword = $res['display_password'];
        $this->assertTrue(strlen($displayPassword) >= 16, 'Password acak wajib memiliki panjang minimal 16 karakter');

        // Pastikan password plaintext TIDAK tersimpan di berkas member di disk
        $memberInDb = $this->memberRepo->findById($res['member']['id']);
        $this->assertTrue($memberInDb !== null, 'Berkas member harus ada di disk');
        $this->assertTrue(!isset($memberInDb['display_password']), 'Berkas member di disk tidak boleh menyimpan display_password');
        $this->assertTrue(password_verify($displayPassword, $memberInDb['password_hash']), 'Hash di berkas harus cocok dengan display_password');
        $this->assertEquals([
            'starts_on' => '2026-10-03',
            'retention_months' => 6,
            'expires_on' => '2027-04-03',
        ], $memberInDb['access_period']);

        // Subsequent GET via getMember tidak mengembalikan password sama sekali
        $retrieved = $this->adminService->getMember($this->assistantSession, $res['member']['id']);
        $this->assertTrue(!isset($retrieved['password_hash']), 'getMember tidak boleh mengembalikan password_hash');
        $this->assertTrue(!isset($retrieved['display_password']), 'getMember tidak boleh mengembalikan display_password');
    }

    /**
     * 2. Asisten ditolak saat mencoba aksi reset password / hapus member.
     */
    public function testAssistantForbiddenFromDestructiveActions(): void
    {
        // Buat satu member dahulu oleh asisten
        $res = $this->adminService->createMember($this->assistantSession, [
            'name' => 'Dewi Sartika',
            'email' => 'dewi@example.com',
            'username' => 'dewi.sartika',
            'natal_day_pillar' => '丙寅',
            'yong_shen' => ['earth'],
            'ji_shen' => ['wood'],
        ]);
        $memberId = $res['member']['id'];

        // Percobaan 1: Asisten mencoba reset password -> WAJIB dilempar AccessDeniedException (403)
        $resetBlocked = false;
        try {
            $this->adminService->resetPassword($this->assistantSession, $memberId, 1);
        } catch (AccessDeniedException $e) {
            $resetBlocked = true;
            $this->assertEquals(403, $e->getCode());
        }
        $this->assertTrue($resetBlocked, 'Asisten harus ditolak (403) saat mencoba aksi reset password');

        // Percobaan 2: Asisten mencoba hapus member -> WAJIB dilempar AccessDeniedException (403)
        $deleteBlocked = false;
        try {
            $this->adminService->softDeleteMember($this->assistantSession, $memberId, 1);
        } catch (AccessDeniedException $e) {
            $deleteBlocked = true;
            $this->assertEquals(403, $e->getCode());
        }
        $this->assertTrue($deleteBlocked, 'Asisten harus ditolak (403) saat mencoba aksi soft delete member');

        // Percobaan 3: Asisten mencoba melihat daftar member terhapus -> WAJIB dilempar AccessDeniedException (403)
        $listDeletedBlocked = false;
        try {
            $this->adminService->listDeletedMembers($this->assistantSession);
        } catch (AccessDeniedException $e) {
            $listDeletedBlocked = true;
            $this->assertEquals(403, $e->getCode());
        }
        $this->assertTrue($listDeletedBlocked, 'Asisten harus ditolak (403) saat mencoba melihat daftar member terhapus');
    }

    /**
     * 3. Percobaan edit beruntun dengan versi basi menghasilkan HTTP 409.
     */
    public function testOptimisticLockingConflictThrows409(): void
    {
        $res = $this->adminService->createMember($this->ownerSession, [
            'name' => 'Agus Pratama',
            'email' => 'agus@example.com',
            'username' => 'agus.pratama',
            'natal_day_pillar' => '丁卯',
            'yong_shen' => ['metal'],
            'ji_shen' => ['water'],
        ]);
        $memberId = $res['member']['id'];

        // Admin A sukses update dengan expected_profile_version = 1
        $updatedA = $this->adminService->updateMember($this->assistantSession, $memberId, [
            'name' => 'Agus Pratama Nugraha',
        ], 1);
        $this->assertEquals(2, $updatedA['profile_version'], 'Profil harus naik ke versi 2');

        // Admin B mencoba update dari form lama yang masih membawa expected_profile_version = 1
        $conflictThrown = false;
        try {
            $this->adminService->updateMember($this->ownerSession, $memberId, [
                'name' => 'Agus P.',
            ], 1);
        } catch (VersionConflictException $e) {
            $conflictThrown = true;
            $this->assertEquals(409, $e->getCode());
            $this->assertEquals(1, $e->getExpectedVersion());
            $this->assertEquals(2, $e->getCurrentVersion());
        }

        $this->assertTrue($conflictThrown, 'Harus melempar VersionConflictException (HTTP 409) pada versi basi');
    }

    /**
     * 4. Soft delete mengisi deleted_at dan purge_after = +30 hari.
     */
    public function testSoftDeleteSetsDeletedAtAndPurgeWindow(): void
    {
        $res = $this->adminService->createMember($this->ownerSession, [
            'name' => 'Ratna Sari',
            'email' => 'ratna@example.com',
            'username' => 'ratna.sari',
            'natal_day_pillar' => '戊辰',
            'yong_shen' => ['earth'],
            'ji_shen' => ['wood'],
        ]);
        $memberId = $res['member']['id'];

        $deleted = $this->adminService->softDeleteMember($this->ownerSession, $memberId, 1);

        $this->assertTrue(!$deleted['active'], 'Member soft-deleted harus memiliki active=false');
        $this->assertEquals('2026-10-03T10:00:00Z', $deleted['deleted_at']);
        $this->assertEquals('2026-11-02T10:00:00Z', $deleted['purge_after'], 'Purge after harus tepat +30 hari');

        // Pastikan auth index statusnya deleted
        $subject = $this->authIndex->findByUsername('ratna.sari');
        $this->assertTrue($subject['deleted'] ?? false, 'Subject di auth index harus berstatus deleted=true');

        // Verifikasi muncul di daftar deleted members
        $deletedList = $this->adminService->listDeletedMembers($this->ownerSession);
        $this->assertEquals(1, count($deletedList));
        $this->assertEquals($memberId, $deletedList[0]['id']);
        $this->assertEquals(30, $deletedList[0]['days_left_until_purge']);
    }

    /**
     * 5. Step-up authentication Owner: Tindakan destruktif ditolak jika fresh evidence > 5 menit.
     */
    public function testOwnerDestructiveActionsRequireFreshStepUp(): void
    {
        $res = $this->adminService->createMember($this->ownerSession, [
            'name' => 'Eko Prasetyo',
            'email' => 'eko@example.com',
            'username' => 'eko.prasetyo',
            'natal_day_pillar' => '己巳',
            'yong_shen' => ['fire'],
            'ji_shen' => ['metal'],
        ]);
        $memberId = $res['member']['id'];

        // Sesi Owner dengan fresh evidence kadaluarsa (sudah lebih dari 5 menit lalu)
        $staleOwnerSession = [
            'subject_id' => 'admin-owner-001',
            'subject_kind' => 'admin',
            'role' => 'owner',
            'auth_version' => 1,
            'fresh_evidence_until' => '2026-10-03T09:50:00Z', // 10 menit lalu
        ];

        // Reset password harus ditolak karena step-up expired
        $stepUpRequiredCaught = false;
        try {
            $this->adminService->resetPassword($staleOwnerSession, $memberId, 1);
        } catch (StepUpRequiredException $e) {
            $stepUpRequiredCaught = true;
            $this->assertEquals(403, $e->getCode());
        }
        $this->assertTrue($stepUpRequiredCaught, 'Owner tanpa fresh evidence harus ditolak dengan StepUpRequiredException');

        // Lakukan alur step-up untuk merefresh evidence
        $stepUpChallenge = $this->adminService->startStepUp($staleOwnerSession, 'owner-password-123');
        $this->assertTrue(isset($stepUpChallenge['challenge_id']));

        // Buat sesi admin aktual di storage untuk memvalidasi refresh token
        $adminToken = '';
        $this->txManager->transactional(function (TransactionContext $ctx) use (&$adminToken) {
            $adminToken = $this->sessionService->createAdminSession($ctx, 'admin-owner-001', 'owner', 1);
        });

        $verified = $this->adminService->verifyStepUp(
            $staleOwnerSession,
            $stepUpChallenge['challenge_id'],
            $stepUpChallenge['code'],
            $adminToken
        );
        $this->assertTrue($verified, 'Verifikasi step-up harus sukses');

        // Setelah step-up, reset password oleh sesi yang fresh berhasil
        $freshSession = $this->sessionService->validateSession($adminToken, SessionService::PRINCIPAL_ADMIN);
        $resetResult = $this->adminService->resetPassword($freshSession, $memberId, 1);
        $this->assertTrue(isset($resetResult['display_password']));
    }

    /**
     * 6. Restore member soft-deleted dalam jendela 30 hari.
     */
    public function testRestoreSoftDeletedMember(): void
    {
        $res = $this->adminService->createMember($this->ownerSession, [
            'name' => 'Lestari Indah',
            'email' => 'lestari@example.com',
            'username' => 'lestari.indah',
            'natal_day_pillar' => '庚午',
            'yong_shen' => ['water'],
            'ji_shen' => ['fire'],
        ]);
        $memberId = $res['member']['id'];

        // Soft delete (version 1 -> 2)
        $this->adminService->softDeleteMember($this->ownerSession, $memberId, 1);

        // Restore oleh Owner (version 2 -> 3)
        $restored = $this->adminService->restoreMember($this->ownerSession, $memberId, 2, [
            'active' => true,
            'sections' => ['hari_bisnis'],
        ]);

        $this->assertTrue($restored['active'], 'Member yang di-restore harus aktif');
        $this->assertEquals(null, $restored['deleted_at'], 'deleted_at harus null');
        $this->assertEquals(3, $restored['profile_version'], 'Profile version harus naik');

        // Pastikan tidak ada lagi di listDeletedMembers
        $deletedList = $this->adminService->listDeletedMembers($this->ownerSession);
        $this->assertEquals(0, count($deletedList));
    }

    /**
     * 7. Preview member: Hanya baca, watermark tampil, tanpa cookie/PDF queue.
     */
    public function testPreviewMemberReadOnlyBanner(): void
    {
        $res = $this->adminService->createMember($this->assistantSession, [
            'name' => 'Ferry Gunawan',
            'email' => 'ferry@example.com',
            'username' => 'ferry.gunawan',
            'natal_day_pillar' => '辛未',
            'yong_shen' => ['wood'],
            'ji_shen' => ['metal'],
        ]);
        $memberId = $res['member']['id'];

        $preview = $this->adminService->previewMember($this->assistantSession, $memberId);

        $this->assertEquals('preview', $preview['mode']);
        $this->assertTrue($preview['is_read_only']);
        $this->assertTrue(str_contains($preview['preview_banner'], 'PRATINJAU'));
        $this->assertEquals('admin-asst-001', $preview['previewed_by']['admin_id']);
        $this->assertEquals('Ferry Gunawan', $preview['member']['identity']['name']);
        $this->assertTrue(!isset($preview['member']['password_hash']));
    }

    public function testChangingUsernameAndEmailRevokesOldLoginSession(): void
    {
        $created = $this->adminService->createMember($this->assistantSession, [
            'name' => 'Sari Wulandari',
            'email' => 'sari@example.com',
            'username' => 'sari.lama',
            'natal_day_pillar' => '甲子',
            'yong_shen' => ['fire'],
            'ji_shen' => ['water'],
        ]);
        $memberId = $created['member']['id'];
        $token = $this->txManager->transactional(fn (TransactionContext $ctx) =>
            $this->sessionService->createMemberSession($ctx, $memberId, 1)
        );
        $this->assertTrue($this->sessionService->validateSession($token, SessionService::PRINCIPAL_MEMBER) !== null);

        $updated = $this->adminService->updateMember($this->assistantSession, $memberId, [
            'username' => 'SARI.BARU',
            'email' => 'SARI.BARU@example.com',
        ], 1);

        $this->assertEquals('sari.baru', $updated['username_normalized']);
        $this->assertEquals('sari.baru@example.com', $updated['identity']['email']);
        $this->assertEquals(3, $updated['auth_version']);
        $this->assertEquals(null, $this->authIndex->findByUsername('sari.lama'));
        $this->assertEquals($memberId, $this->authIndex->findByUsername('sari.baru')['subject_id']);
        $this->assertEquals(null, $this->sessionService->validateSession($token, SessionService::PRINCIPAL_MEMBER));
    }

    public function testDuplicateUsernameLeavesMemberAndLoginIndexUnchanged(): void
    {
        $first = $this->adminService->createMember($this->assistantSession, [
            'name' => 'Member Pertama',
            'email' => 'pertama@example.com',
            'username' => 'member.pertama',
            'natal_day_pillar' => '甲子',
            'yong_shen' => ['fire'],
            'ji_shen' => ['water'],
        ]);
        $second = $this->adminService->createMember($this->assistantSession, [
            'name' => 'Member Kedua',
            'email' => 'kedua@example.com',
            'username' => 'member.kedua',
            'natal_day_pillar' => '甲子',
            'yong_shen' => ['fire'],
            'ji_shen' => ['water'],
        ]);

        $rejected = false;
        try {
            $this->adminService->updateMember($this->assistantSession, $second['member']['id'], [
                'username' => 'MEMBER.PERTAMA',
                'email' => 'gagal@example.com',
            ], 1);
        } catch (InvalidArgumentException $e) {
            $rejected = true;
            $this->assertEquals(400, $e->getCode());
        }

        $this->assertTrue($rejected, 'Username milik akun lain harus ditolak');
        $unchanged = $this->memberRepo->findById($second['member']['id']);
        $this->assertEquals('member.kedua', $unchanged['username_normalized']);
        $this->assertEquals('kedua@example.com', $unchanged['identity']['email']);
        $this->assertEquals(1, $unchanged['profile_version']);
        $this->assertEquals($first['member']['id'], $this->authIndex->findByUsername('member.pertama')['subject_id']);
        $this->assertEquals($second['member']['id'], $this->authIndex->findByUsername('member.kedua')['subject_id']);
    }

    public function testBulkImportCreatesMembersInOneBatch(): void
    {
        $results = $this->adminService->importMembers($this->assistantSession, [
            [
                'name' => 'Impor Satu',
                'username' => 'impor.satu',
                'email' => 'satu@example.com',
                'natal_day_pillar' => '甲子',
                'yong_shen' => ['fire'],
                'ji_shen' => ['water'],
                'sections' => ['hari_bisnis'],
                'active' => true,
            ],
            [
                'name' => 'Impor Dua',
                'username' => 'impor.dua',
                'email' => 'dua@example.com',
                'natal_day_pillar' => '丙寅',
                'yong_shen' => ['earth'],
                'ji_shen' => ['wood'],
            ],
        ]);

        $this->assertEquals(2, count($results));
        foreach ($results as $result) {
            $this->assertTrue(strlen($result['display_password']) >= 16);
            $stored = $this->memberRepo->findById($result['member']['id']);
            $this->assertTrue($stored !== null);
            $this->assertTrue(password_verify($result['display_password'], $stored['password_hash']));
        }
        $this->assertTrue($this->authIndex->findByUsername('impor.satu') !== null);
        $this->assertTrue($this->authIndex->findByUsername('impor.dua') !== null);
    }

    public function testBulkImportRollsBackEntireBatchWhenOneRowFails(): void
    {
        $rejected = false;
        try {
            $this->adminService->importMembers($this->assistantSession, [
                [
                    'name' => 'Valid Tetapi Harus Rollback',
                    'username' => 'batch.valid',
                    'email' => 'valid@example.com',
                    'natal_day_pillar' => '甲子',
                    'yong_shen' => ['fire'],
                    'ji_shen' => ['water'],
                ],
                [
                    'name' => 'Elemen Tidak Valid',
                    'username' => 'batch.invalid',
                    'email' => 'invalid@example.com',
                    'natal_day_pillar' => '丙寅',
                    'yong_shen' => ['elemen_palsu'],
                    'ji_shen' => ['wood'],
                ],
            ]);
        } catch (InvalidArgumentException $error) {
            $rejected = true;
            $this->assertTrue(str_contains($error->getMessage(), 'Baris 2'));
        }

        $this->assertTrue($rejected, 'Batch tidak valid harus ditolak');
        $this->assertEquals(0, $this->memberRepo->listMembers()['total']);
        $this->assertEquals(null, $this->authIndex->findByUsername('batch.valid'));
        $this->assertEquals(null, $this->authIndex->findByUsername('batch.invalid'));
    }
}
