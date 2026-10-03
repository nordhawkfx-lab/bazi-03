<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Auth\AccessPolicy;
use App\Auth\OtpChallengeService;
use App\Auth\SessionService;
use App\Core\FrozenClock;
use App\Storage\AuthIndexRepository;
use App\Storage\FlockMutex;
use App\Storage\MemberRepository;
use App\Storage\TransactionContext;
use App\Storage\TransactionManager;
use RuntimeException;

final class AuthPolicyTest
{
    private string $tempStorage;
    private FrozenClock $clock;
    private FlockMutex $mutex;
    private TransactionManager $txManager;
    private MemberRepository $memberRepo;
    private AuthIndexRepository $authIndex;
    private SessionService $sessionService;
    private OtpChallengeService $otpService;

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
        $this->tempStorage = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'bazi_auth_test_' . bin2hex(random_bytes(6));
        mkdir($this->tempStorage . '/locks', 0750, true);
        mkdir($this->tempStorage . '/subjects/members', 0750, true);
        mkdir($this->tempStorage . '/subjects/admins', 0750, true);
        mkdir($this->tempStorage . '/index', 0750, true);
        mkdir($this->tempStorage . '/transactions', 0750, true);
        mkdir($this->tempStorage . '/security/sessions', 0750, true);
        mkdir($this->tempStorage . '/security/otp', 0750, true);

        $this->clock = new FrozenClock('2026-10-03T10:00:00Z');
        $this->mutex = new FlockMutex($this->tempStorage . '/locks');
        $this->txManager = new TransactionManager($this->tempStorage, $this->mutex, $this->clock);
        $this->memberRepo = new MemberRepository($this->tempStorage, $this->clock);
        $this->authIndex = new AuthIndexRepository($this->tempStorage, $this->clock);
        $this->sessionService = new SessionService($this->tempStorage, $this->clock, $this->authIndex);
        $this->otpService = new OtpChallengeService($this->tempStorage, $this->clock, 'test-pepper-secret-32-chars-long!');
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

    public function testSingleActiveMemberSession(): void
    {
        $memberId = 'member-sess-001';
        $username = 'dewi.lestari';

        $this->txManager->transactional(function (TransactionContext $ctx) use ($memberId, $username) {
            $this->memberRepo->create($ctx, [
                'id' => $memberId,
                'username' => $username,
                'natal_day_pillar' => '甲子',
                'yong_shen' => ['fire'],
                'ji_shen' => ['water'],
                'password_hash' => 'hash',
            ]);
            $this->authIndex->registerSubject($ctx, $memberId, 'member', $username, 1, true);
        });

        // Login pertama di Device A
        $tokenA = $this->txManager->transactional(function (TransactionContext $ctx) use ($memberId) {
            return $this->sessionService->createMemberSession($ctx, $memberId, 1);
        });

        $sessionA = $this->sessionService->validateSession($tokenA, SessionService::PRINCIPAL_MEMBER);
        $this->assertTrue($sessionA !== null, 'Sesi A harus valid');

        // Login kedua di Device B -> Sesi A harus otomatis gugur
        $tokenB = $this->txManager->transactional(function (TransactionContext $ctx) use ($memberId) {
            return $this->sessionService->createMemberSession($ctx, $memberId, 1);
        });

        $sessionB = $this->sessionService->validateSession($tokenB, SessionService::PRINCIPAL_MEMBER);
        $this->assertTrue($sessionB !== null, 'Sesi B harus valid');

        $sessionAAfter = $this->sessionService->validateSession($tokenA, SessionService::PRINCIPAL_MEMBER);
        $this->assertTrue($sessionAAfter === null, 'Sesi A lama harus gugur setelah login baru');
    }

    public function testOtpAttemptsBudgetAndAtomicConsume(): void
    {
        $challengeId = '';
        $code = '';

        $this->txManager->transactional(function (TransactionContext $ctx) use (&$challengeId, &$code) {
            $created = $this->otpService->createChallenge($ctx, 'subject-123', OtpChallengeService::PURPOSE_MEMBER_RECOVERY);
            $challengeId = $created['challenge_id'];
            $code = $created['code'];
        });

        $this->assertTrue(strlen($code) === 6, 'Kode OTP harus tepat 6 digit');

        // Percobaan kode salah
        $resWrong = $this->txManager->transactional(function (TransactionContext $ctx) use ($challengeId) {
            return $this->otpService->verifyCode($ctx, $challengeId, '000000', OtpChallengeService::PURPOSE_MEMBER_RECOVERY);
        });
        $this->assertEquals('INVALID_CODE', $resWrong);

        // Percobaan kode benar
        $resRight = $this->txManager->transactional(function (TransactionContext $ctx) use ($challengeId, $code) {
            return $this->otpService->verifyCode($ctx, $challengeId, $code, OtpChallengeService::PURPOSE_MEMBER_RECOVERY);
        });
        $this->assertEquals('SUCCESS', $resRight);

        // Percobaan konsumsi ulang (Replay Attack) -> Harus ditolak ALREADY_CONSUMED
        $resReplay = $this->txManager->transactional(function (TransactionContext $ctx) use ($challengeId, $code) {
            return $this->otpService->verifyCode($ctx, $challengeId, $code, OtpChallengeService::PURPOSE_MEMBER_RECOVERY);
        });
        $this->assertEquals('ALREADY_CONSUMED', $resReplay);
    }

    public function testAccessPolicyRoleAndHorizonGuards(): void
    {
        $assistantSession = ['role' => 'assistant'];
        $ownerSession = ['role' => 'owner'];

        $this->assertTrue(AccessPolicy::canPerformAdminAction($assistantSession, 'edit_member'));
        $this->assertTrue(!AccessPolicy::canPerformAdminAction($assistantSession, 'reset_password'), 'Asisten dilarang reset password');
        $this->assertTrue(!AccessPolicy::canPerformAdminAction($assistantSession, 'delete_member'), 'Asisten dilarang hapus member');
        $this->assertTrue(AccessPolicy::canPerformAdminAction($ownerSession, 'reset_password'), 'Owner boleh reset password');

        // Uji Horizon 3 bulan: Pada 3 Oktober 2026 WIB -> Oktober, November, Desember 2026 diizinkan
        $this->assertTrue(AccessPolicy::canAccessHorizon($this->clock, '2026-10'));
        $this->assertTrue(AccessPolicy::canAccessHorizon($this->clock, '2026-11'));
        $this->assertTrue(AccessPolicy::canAccessHorizon($this->clock, '2026-12'));
        $this->assertTrue(!AccessPolicy::canAccessHorizon($this->clock, '2027-01'), 'Bulan Januari 2027 di luar jendela 3 bulan');
        $this->assertTrue(!AccessPolicy::canAccessHorizon($this->clock, '2027-03'), 'Bulan Maret 2027 di luar jendela 3 bulan');
    }
}
