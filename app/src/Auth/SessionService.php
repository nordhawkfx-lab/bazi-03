<?php

declare(strict_types=1);

namespace App\Auth;

use App\Core\ClockInterface;
use App\Storage\AuthIndexRepository;
use App\Storage\TransactionContext;
use RuntimeException;

final class SessionService
{
    private string $storageRoot;
    private ClockInterface $clock;
    private AuthIndexRepository $authIndex;

    public const PRINCIPAL_MEMBER = 'member';
    public const PRINCIPAL_ADMIN = 'admin';

    // Member: 30 hari idle/absolute
    public const MEMBER_SESSION_TTL = 30 * 24 * 3600;
    // Admin: 30 menit idle, 8 jam absolute
    public const ADMIN_IDLE_TTL = 1800;
    public const ADMIN_ABSOLUTE_TTL = 8 * 3600;

    public function __construct(string $storageRoot, ClockInterface $clock, AuthIndexRepository $authIndex)
    {
        $this->storageRoot = rtrim($storageRoot, '/\\');
        $this->clock = $clock;
        $this->authIndex = $authIndex;
    }

    public function getSessionPath(string $tokenHash): string
    {
        return "security/sessions/{$tokenHash}.json";
    }

    /**
     * Membuat sesi member baru dalam transaksi. Menjamin single-active-session.
     * Mengembalikan raw token untuk cookie.
     */
    public function createMemberSession(TransactionContext $ctx, string $memberId, int $authVersion): string
    {
        $rawToken = bin2hex(random_bytes(32)); // 256 bits
        $tokenHash = hash('sha256', $rawToken);

        $now = $this->clock->nowUtc();
        $expiresAt = $now->modify('+' . self::MEMBER_SESSION_TTL . ' seconds')->format('Y-m-d\TH:i:s\Z');

        $sessionData = [
            'schema_version' => '1.0.0',
            'token_hash' => $tokenHash,
            'subject_id' => $memberId,
            'subject_kind' => self::PRINCIPAL_MEMBER,
            'auth_version' => $authVersion,
            'role' => null,
            'issued_at' => $now->format('Y-m-d\TH:i:s\Z'),
            'last_seen_at' => $now->format('Y-m-d\TH:i:s\Z'),
            'absolute_expires_at' => $expiresAt,
            'status' => 'active',
        ];

        // Revoke sesi lama jika ada di auth index
        $subject = $this->authIndex->getSubject($memberId);
        $oldTokenHash = $subject['active_session_token_hash'] ?? null;
        if ($oldTokenHash) {
            $ctx->deleteFile($this->getSessionPath($oldTokenHash));
        }

        // Tulis sesi baru
        $ctx->writeJson($this->getSessionPath($tokenHash), $sessionData);

        // Update auth index pointer
        $this->authIndex->updateSubject(
            $ctx,
            $memberId,
            $authVersion,
            $subject['active'] ?? true,
            $subject['deleted'] ?? false,
            $tokenHash
        );

        return $rawToken;
    }

    /**
     * Membuat sesi admin baru (Owner / Asisten).
     */
    public function createAdminSession(TransactionContext $ctx, string $adminId, string $role, int $authVersion): string
    {
        $rawToken = bin2hex(random_bytes(32));
        $tokenHash = hash('sha256', $rawToken);

        $now = $this->clock->nowUtc();
        $absExpiresAt = $now->modify('+' . self::ADMIN_ABSOLUTE_TTL . ' seconds')->format('Y-m-d\TH:i:s\Z');

        $sessionData = [
            'schema_version' => '1.0.0',
            'token_hash' => $tokenHash,
            'subject_id' => $adminId,
            'subject_kind' => self::PRINCIPAL_ADMIN,
            'auth_version' => $authVersion,
            'role' => $role,
            'issued_at' => $now->format('Y-m-d\TH:i:s\Z'),
            'last_seen_at' => $now->format('Y-m-d\TH:i:s\Z'),
            'absolute_expires_at' => $absExpiresAt,
            'fresh_evidence_until' => $now->modify('+300 seconds')->format('Y-m-d\TH:i:s\Z'), // 5 menit fresh
            'status' => 'active',
        ];

        $ctx->writeJson($this->getSessionPath($tokenHash), $sessionData);
        return $rawToken;
    }

    /**
     * Memvalidasi sesi dari raw cookie token.
     */
    public function validateSession(string $rawToken, ?string $expectedKind = null): ?array
    {
        $tokenHash = hash('sha256', $rawToken);
        $fullPath = $this->storageRoot . DIRECTORY_SEPARATOR . 'security' . DIRECTORY_SEPARATOR . 'sessions' . DIRECTORY_SEPARATOR . "{$tokenHash}.json";

        if (!file_exists($fullPath)) {
            return null;
        }

        $session = json_decode(file_get_contents($fullPath) ?: '', true);
        if (!is_array($session) || ($session['status'] ?? '') !== 'active') {
            return null;
        }

        if ($expectedKind !== null && ($session['subject_kind'] ?? '') !== $expectedKind) {
            return null;
        }

        $now = $this->clock->nowUtc();
        $absExp = new \DateTimeImmutable($session['absolute_expires_at'] ?? '1970-01-01T00:00:00Z');
        if ($now > $absExp) {
            return null;
        }

        // Cek idle timeout untuk admin
        if ($session['subject_kind'] === self::PRINCIPAL_ADMIN) {
            $lastSeen = new \DateTimeImmutable($session['last_seen_at'] ?? '1970-01-01T00:00:00Z');
            if (($now->getTimestamp() - $lastSeen->getTimestamp()) > self::ADMIN_IDLE_TTL) {
                return null;
            }
        }

        // Cek auth version terhadap auth index saat ini
        $subject = $this->authIndex->getSubject($session['subject_id']);
        if (!$subject || !($subject['active'] ?? false) || ($subject['deleted'] ?? false)) {
            return null;
        }

        if (($subject['auth_version'] ?? 0) !== ($session['auth_version'] ?? 0)) {
            return null; // Auth telah di-revoke (password/privilege/security change)
        }

        // Khusus member, pastikan token ini adalah active_session_token_hash terkini
        if ($session['subject_kind'] === self::PRINCIPAL_MEMBER) {
            if (($subject['active_session_token_hash'] ?? null) !== $tokenHash) {
                return null; // Digugurkan oleh login baru di sesi lain
            }
        }

        return $session;
    }

    public function revokeSession(TransactionContext $ctx, string $rawToken): void
    {
        $tokenHash = hash('sha256', $rawToken);
        $ctx->deleteFile($this->getSessionPath($tokenHash));
    }

    /**
     * Memperbarui bukti otentikasi fresh (step-up) pada sesi admin yang sedang aktif.
     */
    public function refreshFreshEvidence(TransactionContext $ctx, string $rawToken, int $ttlSeconds = 300): void
    {
        $tokenHash = hash('sha256', $rawToken);
        $path = $this->getSessionPath($tokenHash);
        $session = $ctx->readJson($path);

        if (!$session) {
            $fullPath = $this->storageRoot . DIRECTORY_SEPARATOR . 'security' . DIRECTORY_SEPARATOR . 'sessions' . DIRECTORY_SEPARATOR . "{$tokenHash}.json";
            if (file_exists($fullPath)) {
                $session = json_decode(file_get_contents($fullPath) ?: '', true);
            }
        }

        if (is_array($session) && ($session['subject_kind'] ?? '') === self::PRINCIPAL_ADMIN) {
            $now = $this->clock->nowUtc();
            $session['fresh_evidence_until'] = $now->modify('+' . $ttlSeconds . ' seconds')->format('Y-m-d\TH:i:s\Z');
            $session['last_seen_at'] = $now->format('Y-m-d\TH:i:s\Z');
            $ctx->writeJson($path, $session);
        }
    }
}
