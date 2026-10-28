<?php

declare(strict_types=1);

namespace App\Auth;

use App\Core\ClockInterface;
use App\Storage\TransactionContext;
use App\Storage\SafeStoragePath;
use InvalidArgumentException;
use RuntimeException;

final class OtpChallengeService
{
    private string $storageRoot;
    private ClockInterface $clock;
    private string $hmacKey;

    public const PURPOSE_MEMBER_RECOVERY = 'member_recovery';
    public const PURPOSE_ADMIN_LOGIN = 'admin_login';
    public const PURPOSE_ADMIN_STEP_UP = 'admin_step_up';

    public const OTP_TTL_SECONDS = 600; // 10 menit
    public const MAX_ATTEMPTS = 5;

    public function __construct(string $storageRoot, ClockInterface $clock, string $hmacKey)
    {
        $this->storageRoot = rtrim($storageRoot, '/\\');
        $this->clock = $clock;
        $this->hmacKey = $hmacKey;
    }

    public function getChallengePath(string $id): string
    {
        $id = SafeStoragePath::identifier($id);
        return "security/otp/{$id}.json";
    }

    /**
     * Membuat challenge OTP baru.
     * Mengembalikan array ['challenge_id' => ..., 'plaintext_code' => ...].
     * PENTING: plaintext_code HANYA dikembalikan untuk dikirim via email, tidak pernah disimpan ke file/log.
     */
    public function createChallenge(
        TransactionContext $ctx,
        string $subjectId,
        string $purpose,
        ?string $contextSafe = null
    ): array {
        if (!in_array($purpose, [self::PURPOSE_MEMBER_RECOVERY, self::PURPOSE_ADMIN_LOGIN, self::PURPOSE_ADMIN_STEP_UP], true)) {
            throw new InvalidArgumentException("Purpose OTP tidak valid: {$purpose}");
        }

        $challengeId = bin2hex(random_bytes(16));
        $code = sprintf('%06d', random_int(0, 999999));
        $codeHash = hash_hmac('sha256', $code, $this->hmacKey);

        $now = $this->clock->nowUtc();
        $expiresAt = $now->modify('+' . self::OTP_TTL_SECONDS . ' seconds')->format('Y-m-d\TH:i:s\Z');

        $record = [
            'schema_version' => '1.0.0',
            'id' => $challengeId,
            'subject_id' => $subjectId,
            'purpose' => $purpose,
            'context_safe' => $contextSafe,
            'code_hash' => $codeHash,
            'attempts_left' => self::MAX_ATTEMPTS,
            'created_at' => $now->format('Y-m-d\TH:i:s\Z'),
            'expires_at' => $expiresAt,
            'status' => 'pending',
            'consumed_at' => null,
        ];

        $ctx->writeJson($this->getChallengePath($challengeId), $record);

        return [
            'challenge_id' => $challengeId,
            'code' => $code, // Dikembalikan HANYA untuk email dispatcher transient
            'expires_at' => $expiresAt,
        ];
    }

    /**
     * Memverifikasi kode OTP dalam transaksi atomik.
     * Mengembalikan status: 'SUCCESS', 'INVALID_CODE', 'EXPIRED', 'BUDGET_EXCEEDED', atau 'ALREADY_CONSUMED'.
     */
    public function verifyCode(
        TransactionContext $ctx,
        string $challengeId,
        string $code,
        string $expectedPurpose
    ): string {
        $path = $this->getChallengePath($challengeId);
        $record = $ctx->readJson($path);

        if (!$record) {
            return 'NOT_FOUND';
        }

        if (($record['purpose'] ?? '') !== $expectedPurpose) {
            return 'PURPOSE_MISMATCH';
        }

        if (($record['status'] ?? '') === 'consumed') {
            return 'ALREADY_CONSUMED';
        }

        $now = $this->clock->nowUtc();
        $expiresAt = new \DateTimeImmutable($record['expires_at'] ?? '1970-01-01T00:00:00Z');
        if ($now > $expiresAt) {
            $record['status'] = 'expired';
            $ctx->writeJson($path, $record);
            return 'EXPIRED';
        }

        $attemptsLeft = (int)($record['attempts_left'] ?? 0);
        if ($attemptsLeft <= 0) {
            $record['status'] = 'locked';
            $ctx->writeJson($path, $record);
            return 'BUDGET_EXCEEDED';
        }

        $computedHash = hash_hmac('sha256', trim($code), $this->hmacKey);
        if (!hash_equals($record['code_hash'], $computedHash)) {
            $record['attempts_left'] = $attemptsLeft - 1;
            if ($record['attempts_left'] <= 0) {
                $record['status'] = 'locked';
            }
            $ctx->writeJson($path, $record);
            return 'INVALID_CODE';
        }

        // Kode benar -> Consume secara atomik
        $record['status'] = 'consumed';
        $record['consumed_at'] = $now->format('Y-m-d\TH:i:s\Z');
        $ctx->writeJson($path, $record);

        return 'SUCCESS';
    }
}
