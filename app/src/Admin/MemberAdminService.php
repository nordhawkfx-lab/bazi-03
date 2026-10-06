<?php

declare(strict_types=1);

namespace App\Admin;

use App\Audit\AuditLogger;
use App\Auth\AccessPolicy;
use App\Auth\OtpChallengeService;
use App\Auth\SessionService;
use App\Core\ClockInterface;
use App\Storage\AdminRepository;
use App\Storage\AuthIndexRepository;
use App\Storage\MemberRepository;
use App\Storage\TransactionContext;
use App\Storage\TransactionManager;
use App\Storage\VersionConflictException;
use InvalidArgumentException;
use RuntimeException;

final class MemberAdminService
{
    private TransactionManager $txManager;
    private MemberRepository $memberRepo;
    private AdminRepository $adminRepo;
    private AuthIndexRepository $authIndex;
    private SessionService $sessionService;
    private OtpChallengeService $otpService;
    private AuditLogger $auditLogger;
    private ClockInterface $clock;

    // Registry section yang diizinkan untuk entitlement member
    public const ALLOWED_SECTIONS = [
        'hari_bisnis',
        'beramal',
        'tian_yi',
        'tai_ji',
        'wen_chang',
        'lu_shen',
        'yang_ren',
        'hong_yan',
        'remedy_bisnis',
        'remedy_relasi',
        'feng_shui_kerja',
    ];

    public function __construct(
        TransactionManager $txManager,
        MemberRepository $memberRepo,
        AdminRepository $adminRepo,
        AuthIndexRepository $authIndex,
        SessionService $sessionService,
        OtpChallengeService $otpService,
        AuditLogger $auditLogger,
        ClockInterface $clock
    ) {
        $this->txManager = $txManager;
        $this->memberRepo = $memberRepo;
        $this->adminRepo = $adminRepo;
        $this->authIndex = $authIndex;
        $this->sessionService = $sessionService;
        $this->otpService = $otpService;
        $this->auditLogger = $auditLogger;
        $this->clock = $clock;
    }

    /**
     * Menghasilkan kata sandi acak kriptografis minimal 16 karakter.
     */
    public static function generateSecurePassword(int $length = 18): string
    {
        $length = max(16, $length);
        $uppercase = 'ABCDEFGHJKLMNPQRSTUVWXYZ';
        $lowercase = 'abcdefghjkmnpqrstuvwxyz';
        $numbers = '23456789';
        $symbols = '!@#$%^&*_-+=';

        $all = $uppercase . $lowercase . $numbers . $symbols;
        $password = [
            $uppercase[random_int(0, strlen($uppercase) - 1)],
            $lowercase[random_int(0, strlen($lowercase) - 1)],
            $numbers[random_int(0, strlen($numbers) - 1)],
            $symbols[random_int(0, strlen($symbols) - 1)],
        ];

        $allLen = strlen($all) - 1;
        for ($i = 4; $i < $length; $i++) {
            $password[] = $all[random_int(0, $allLen)];
        }

        shuffle($password);
        return implode('', $password);
    }

    private static function isValidNatalDayPillar(string $pillar): bool
    {
        if (mb_strlen($pillar) !== 2) {
            return false;
        }

        $stems = ['甲', '乙', '丙', '丁', '戊', '己', '庚', '辛', '壬', '癸'];
        $branches = ['子', '丑', '寅', '卯', '辰', '巳', '午', '未', '申', '酉', '戌', '亥'];
        $stemIndex = array_search(mb_substr($pillar, 0, 1), $stems, true);
        $branchIndex = array_search(mb_substr($pillar, 1, 1), $branches, true);

        return $stemIndex !== false
            && $branchIndex !== false
            && $stemIndex % 2 === $branchIndex % 2;
    }

    private static function normalizeBirthProfile(mixed $value): ?array
    {
        if (!is_array($value)) {
            return null;
        }

        $date = trim((string)($value['date'] ?? ''));
        $time = trim((string)($value['time'] ?? ''));
        $timezone = trim((string)($value['timezone'] ?? ''));
        $place = trim((string)($value['place'] ?? ''));

        if ($date === '' && $time === '' && $timezone === '' && $place === '') {
            return null;
        }

        if ($date !== '') {
            $parts = explode('-', $date);
            if (
                count($parts) !== 3
                || !ctype_digit($parts[0] . $parts[1] . $parts[2])
                || (int)$parts[0] < 1900
                || (int)$parts[0] > 2100
                || !checkdate((int)$parts[1], (int)$parts[2], (int)$parts[0])
            ) {
                throw new InvalidArgumentException("Tanggal lahir harus berupa tanggal Masehi valid 1900-2100.", 400);
            }
        }

        if ($time !== '' && !preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $time)) {
            throw new InvalidArgumentException("Jam lahir harus memakai format HH:MM.", 400);
        }

        if ($timezone !== '' && !preg_match('/^[+-](?:0\d|1[0-4]):[0-5]\d$/', $timezone)) {
            throw new InvalidArgumentException("Zona waktu lahir tidak valid.", 400);
        }

        if (mb_strlen($place) > 120) {
            throw new InvalidArgumentException("Lokasi lahir maksimal 120 karakter.", 400);
        }

        return [
            'date' => $date,
            'time' => $time,
            'timezone' => $timezone !== '' ? $timezone : '+07:00',
            'place' => $place,
        ];
    }

    /**
     * Mengambil profil member berdasarkan ID.
     */
    public function getMember(array $actorSession, string $memberId): ?array
    {
        if (!AccessPolicy::canPerformAdminAction($actorSession, 'view_members')) {
            throw new AccessDeniedException("Akses ditolak: role tidak memiliki wewenang untuk melihat profil member.", 403);
        }

        $member = $this->memberRepo->findById($memberId);
        if ($member) {
            unset($member['password_hash']);
        }
        return $member;
    }

    /**
     * Mengambil daftar member aktif/nonaktif non-deleted.
     */
    public function listMembers(array $actorSession, array $criteria = []): array
    {
        if (!AccessPolicy::canPerformAdminAction($actorSession, 'view_members')) {
            throw new AccessDeniedException("Akses ditolak: role tidak memiliki wewenang untuk melihat daftar member.", 403);
        }

        return $this->memberRepo->listMembers($criteria);
    }

    /**
     * Mengambil daftar member yang sedang dalam masa soft-delete (Owner only).
     */
    public function listDeletedMembers(array $actorSession): array
    {
        if (!AccessPolicy::canPerformAdminAction($actorSession, 'restore_member')) {
            throw new AccessDeniedException("Akses ditolak: Hanya Owner yang dapat melihat daftar member terhapus.", 403);
        }

        return $this->memberRepo->listDeletedMembers();
    }

    /**
     * Membuat akun member baru secara atomik dan menghasilkan kredensial acak display-once.
     * Plaintext password HANYA dikembalikan sekali pada respons method ini.
     *
     * @return array{member: array, display_password: string}
     */
    public function createMember(array $actorSession, array $payload, ?string $idempotencyKey = null): array
    {
        if (!AccessPolicy::canPerformAdminAction($actorSession, 'create_member')) {
            throw new AccessDeniedException("Akses ditolak: role tidak memiliki wewenang untuk membuat member.", 403);
        }

        // Validasi input form
        $name = trim($payload['name'] ?? '');
        if ($name === '' || mb_strlen($name) > 100) {
            throw new InvalidArgumentException("Nama member wajib diisi dan maksimal 100 karakter.", 400);
        }

        $email = strtolower(trim($payload['email'] ?? ''));
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException("Format email tidak sah.", 400);
        }

        $username = $this->authIndex->normalizeUsername((string)($payload['username'] ?? ''));

        // Cek keunikan username di auth index
        $existing = $this->authIndex->findByUsername($username);
        if ($existing !== null) {
            throw new InvalidArgumentException("Username '{$username}' sudah digunakan.", 400);
        }

        $natalDayPillar = trim($payload['natal_day_pillar'] ?? '');
        if (!self::isValidNatalDayPillar($natalDayPillar)) {
            throw new InvalidArgumentException("Pilar hari natal harus berupa pasangan Batang Langit dan Cabang Bumi yang valid.", 400);
        }

        $yongShen = $payload['yong_shen'] ?? [];
        $jiShen = $payload['ji_shen'] ?? [];
        if (!is_array($yongShen) || !is_array($jiShen)) {
            throw new InvalidArgumentException("Yong Shen dan Ji Shen harus berupa array.", 400);
        }

        $mingGua = null;
        if (array_key_exists('ming_gua', $payload)) {
            $rawGua = $payload['ming_gua'];
            if ($rawGua !== null && $rawGua !== '') {
                $parsedGua = filter_var($rawGua, FILTER_VALIDATE_INT);
                if ($parsedGua === false || !in_array($parsedGua, [1, 2, 3, 4, 6, 7, 8, 9], true)) {
                    throw new InvalidArgumentException("Ming Gua harus salah satu dari: 1, 2, 3, 4, 6, 7, 8, 9.", 400);
                }
                $mingGua = $parsedGua;
            }
        }
        $birthProfile = self::normalizeBirthProfile($payload['birth_profile'] ?? null);

        // Validasi sections
        $sections = [];
        if (isset($payload['sections']) && is_array($payload['sections'])) {
            foreach ($payload['sections'] as $sec) {
                if (in_array($sec, self::ALLOWED_SECTIONS, true)) {
                    $sections[] = $sec;
                } else {
                    throw new InvalidArgumentException("Section '{$sec}' tidak terdaftar dalam registry.", 400);
                }
            }
        }
        $sections = array_values(array_unique($sections));

        // Buat kredensial acak display-once minimal 16 karakter
        $plainPassword = self::generateSecurePassword(18);
        $passwordHash = password_hash($plainPassword, PASSWORD_DEFAULT);

        $memberId = $payload['id'] ?? bin2hex(random_bytes(16));

        $createdMember = $this->txManager->transactional(function (TransactionContext $ctx) use (
            $memberId,
            $username,
            $name,
            $email,
            $passwordHash,
            $natalDayPillar,
            $yongShen,
            $jiShen,
            $mingGua,
            $birthProfile,
            $sections,
            $payload,
            $actorSession
        ) {
            $record = $this->memberRepo->create($ctx, [
                'id' => $memberId,
                'username' => $username,
                'name' => $name,
                'email' => $email,
                'password_hash' => $passwordHash,
                'natal_day_pillar' => $natalDayPillar,
                'yong_shen' => $yongShen,
                'ji_shen' => $jiShen,
                'ming_gua' => $mingGua,
                'birth_profile' => $birthProfile,
                'sections' => $sections,
                'active' => isset($payload['active']) ? (bool)$payload['active'] : true,
                'verification' => $payload['verification'] ?? [
                    'status' => 'verified',
                    'analyzed_by' => null,
                    'verified_at' => $this->clock->utcIso(),
                    'method_note' => 'Aktif otomatis saat profil dibuat',
                    'evidence_ref' => null,
                ],
            ]);

            $this->authIndex->registerSubject(
                $ctx,
                $memberId,
                'member',
                $username,
                $record['auth_version'],
                $record['active']
            );

            // Audit log tanpa secret/password/PII natal
            $this->auditLogger->log(
                $ctx,
                ['kind' => 'admin', 'id' => $actorSession['subject_id'] ?? 'admin'],
                'create_member',
                ['kind' => 'member', 'id' => $memberId],
                'success',
                ['profile_version' => $record['profile_version']]
            );

            return $record;
        });

        unset($createdMember['password_hash']);

        return [
            'member' => $createdMember,
            'display_password' => $plainPassword, // Display-once
        ];
    }

    /**
     * Memperbarui profil member dengan penegakan optimistic concurrency (expected_profile_version).
     * Perubahan pilar natal atau Yong/Ji langsung berlaku tanpa tahap verifikasi tambahan.
     */
    public function updateMember(
        array $actorSession,
        string $memberId,
        array $updates,
        int $expectedProfileVersion
    ): array {
        if (!AccessPolicy::canPerformAdminAction($actorSession, 'edit_member')) {
            throw new AccessDeniedException("Akses ditolak: role tidak memiliki wewenang untuk mengubah profil member.", 403);
        }

        if (isset($updates['username'])) {
            $updates['username'] = $this->authIndex->normalizeUsername((string)$updates['username']);
        }

        // Validasi format jika ada email
        if (isset($updates['email'])) {
            $email = strtolower(trim($updates['email']));
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                throw new InvalidArgumentException("Format email tidak sah.", 400);
            }
            $updates['email'] = $email;
        }

        if (isset($updates['natal_day_pillar'])) {
            $natalDayPillar = trim((string)$updates['natal_day_pillar']);
            if (!self::isValidNatalDayPillar($natalDayPillar)) {
                throw new InvalidArgumentException("Pilar hari natal harus berupa pasangan Batang Langit dan Cabang Bumi yang valid.", 400);
            }
            $updates['natal_day_pillar'] = $natalDayPillar;
        }

        if (array_key_exists('ming_gua', $updates)) {
            $rawGua = $updates['ming_gua'];
            if ($rawGua !== null && $rawGua !== '') {
                $parsedGua = filter_var($rawGua, FILTER_VALIDATE_INT);
                if ($parsedGua === false || !in_array($parsedGua, [1, 2, 3, 4, 6, 7, 8, 9], true)) {
                    throw new InvalidArgumentException("Ming Gua harus salah satu dari: 1, 2, 3, 4, 6, 7, 8, 9.", 400);
                }
                $updates['ming_gua'] = $parsedGua;
            } else {
                $updates['ming_gua'] = null;
            }
        }

        if (array_key_exists('birth_profile', $updates)) {
            $updates['birth_profile'] = self::normalizeBirthProfile($updates['birth_profile']);
        }

        // Validasi sections jika disediakan
        if (isset($updates['sections'])) {
            if (!is_array($updates['sections'])) {
                throw new InvalidArgumentException("Sections harus berupa array.", 400);
            }
            foreach ($updates['sections'] as $sec) {
                if (!in_array($sec, self::ALLOWED_SECTIONS, true)) {
                    throw new InvalidArgumentException("Section '{$sec}' tidak terdaftar dalam registry.", 400);
                }
            }
        }

        $updatedMember = $this->txManager->transactional(function (TransactionContext $ctx) use (
            $memberId,
            $updates,
            $expectedProfileVersion,
            $actorSession
        ) {
            $updated = $this->memberRepo->update($ctx, $memberId, $updates, $expectedProfileVersion);

            // Simpan perubahan kredensial dan pemetaan login dalam transaksi yang sama.
            $this->authIndex->updateSubject(
                $ctx,
                $memberId,
                $updated['auth_version'],
                $updated['active'],
                !empty($updated['deleted_at']),
                null,
                $updated['username_normalized']
            );

            $this->auditLogger->log(
                $ctx,
                ['kind' => 'admin', 'id' => $actorSession['subject_id'] ?? 'admin'],
                'edit_member',
                ['kind' => 'member', 'id' => $memberId],
                'success',
                ['profile_version' => $updated['profile_version']]
            );

            return $updated;
        });

        unset($updatedMember['password_hash']);
        return $updatedMember;
    }

    /**
     * Mengaktifkan atau menonaktifkan akun member.
     * Menonaktifkan akun akan langsung menaikkan auth_version sehingga membatalkan sesi aktif.
     */
    public function toggleActivation(
        array $actorSession,
        string $memberId,
        bool $active,
        int $expectedProfileVersion
    ): array {
        if (!AccessPolicy::canPerformAdminAction($actorSession, 'toggle_activation')) {
            throw new AccessDeniedException("Akses ditolak: role tidak memiliki wewenang untuk mengubah status aktivasi.", 403);
        }

        return $this->updateMember($actorSession, $memberId, ['active' => $active], $expectedProfileVersion);
    }

    /**
     * Mereset password member oleh Owner dengan syarat bukti autentikasi fresh (step-up ≤ 5 menit).
     * Menghasilkan kredensial baru display-once dan mencabut seluruh sesi member yang ada.
     *
     * @return array{member: array, display_password: string}
     */
    public function resetPassword(
        array $actorSession,
        string $memberId,
        int $expectedProfileVersion
    ): array {
        if (!AccessPolicy::canPerformAdminAction($actorSession, 'reset_password')) {
            throw new AccessDeniedException("Akses ditolak: Hanya Owner yang berwenang melakukan reset password member.", 403);
        }

        if (!AccessPolicy::hasFreshStepUpEvidence($this->clock, $actorSession)) {
            throw new StepUpRequiredException("Tindakan reset password memerlukan otentikasi ulang (step-up) fresh ≤ 5 menit.", 403);
        }

        $plainPassword = self::generateSecurePassword(18);
        $passwordHash = password_hash($plainPassword, PASSWORD_DEFAULT);

        $updated = $this->updateMember(
            $actorSession,
            $memberId,
            ['password_hash' => $passwordHash],
            $expectedProfileVersion
        );

        return [
            'member' => $updated,
            'display_password' => $plainPassword, // Display-once
        ];
    }

    /**
     * Soft delete member dengan retensi 30 hari sebelum purge.
     * Wajib dijalankan oleh Owner dengan bukti fresh step-up ≤ 5 menit.
     */
    public function softDeleteMember(
        array $actorSession,
        string $memberId,
        int $expectedProfileVersion
    ): array {
        if (!AccessPolicy::canPerformAdminAction($actorSession, 'delete_member')) {
            throw new AccessDeniedException("Akses ditolak: Hanya Owner yang berwenang menghapus member.", 403);
        }

        if (!AccessPolicy::hasFreshStepUpEvidence($this->clock, $actorSession)) {
            throw new StepUpRequiredException("Tindakan penghapusan member memerlukan otentikasi ulang (step-up) fresh ≤ 5 menit.", 403);
        }

        $deletedMember = $this->txManager->transactional(function (TransactionContext $ctx) use (
            $memberId,
            $expectedProfileVersion,
            $actorSession
        ) {
            $deleted = $this->memberRepo->softDelete($ctx, $memberId, $expectedProfileVersion);

            // Update auth index menjadi deleted
            $this->authIndex->updateSubject(
                $ctx,
                $memberId,
                $deleted['auth_version'],
                false, // active = false
                true   // deleted = true
            );

            // Audit event soft delete
            $this->auditLogger->log(
                $ctx,
                ['kind' => 'admin', 'id' => $actorSession['subject_id'] ?? 'admin'],
                'delete_member',
                ['kind' => 'member', 'id' => $memberId],
                'success',
                [
                    'profile_version' => $deleted['profile_version'],
                    'auth_version' => $deleted['auth_version'],
                ]
            );

            return $deleted;
        });

        unset($deletedMember['password_hash']);
        return $deletedMember;
    }

    /**
     * Memulihkan member yang berstatus soft-delete dalam jendela 30 hari.
     * Wajib dijalankan oleh Owner.
     */
    public function restoreMember(
        array $actorSession,
        string $memberId,
        int $expectedProfileVersion,
        array $updates = []
    ): array {
        if (!AccessPolicy::canPerformAdminAction($actorSession, 'restore_member')) {
            throw new AccessDeniedException("Akses ditolak: Hanya Owner yang berwenang memulihkan member.", 403);
        }

        $restoredMember = $this->txManager->transactional(function (TransactionContext $ctx) use (
            $memberId,
            $expectedProfileVersion,
            $updates,
            $actorSession
        ) {
            $restored = $this->memberRepo->restore($ctx, $memberId, $expectedProfileVersion, $updates);

            // Update auth index menjadi non-deleted
            $this->authIndex->updateSubject(
                $ctx,
                $memberId,
                $restored['auth_version'],
                $restored['active'],
                false // deleted = false
            );

            $this->auditLogger->log(
                $ctx,
                ['kind' => 'admin', 'id' => $actorSession['subject_id'] ?? 'admin'],
                'restore_member',
                ['kind' => 'member', 'id' => $memberId],
                'success',
                ['profile_version' => $restored['profile_version']]
            );

            return $restored;
        });

        unset($restoredMember['password_hash']);
        return $restoredMember;
    }

    /**
     * Menghasilkan DTO Preview member baca-saja.
     * Menegakkan:
     * - Identitas admin tercatat
     * - Watermark baca-saja
     * - Tidak mengeluarkan cookie member
     * - Tidak memicu antrean PDF
     * - Audit log dicatat
     */
    public function previewMember(array $actorSession, string $memberId): array
    {
        if (!AccessPolicy::canPerformAdminAction($actorSession, 'preview_member')) {
            throw new AccessDeniedException("Akses ditolak: role tidak memiliki wewenang untuk preview member.", 403);
        }

        $member = $this->memberRepo->findById($memberId);
        if (!$member) {
            throw new RuntimeException("Member dengan ID {$memberId} tidak ditemukan.", 404);
        }

        unset($member['password_hash']);

        // Catat audit akses preview
        $this->txManager->transactional(function (TransactionContext $ctx) use ($actorSession, $memberId, $member) {
            $this->auditLogger->log(
                $ctx,
                ['kind' => 'admin', 'id' => $actorSession['subject_id'] ?? 'admin'],
                'preview_member',
                ['kind' => 'member', 'id' => $memberId],
                'success',
                ['profile_version' => $member['profile_version']]
            );
        });

        return [
            'mode' => 'preview',
            'is_read_only' => true,
            'preview_banner' => "PRATINJAU · {$member['identity']['name']} ({$member['username_normalized']}) · Hanya Baca",
            'previewed_by' => [
                'admin_id' => $actorSession['subject_id'] ?? 'unknown',
                'role' => $actorSession['role'] ?? 'assistant',
            ],
            'previewed_at' => $this->clock->utcIso(),
            'member' => $member,
        ];
    }

    /**
     * Tahap 1 Login Admin: Verifikasi username & password, lalu membuat OTP challenge.
     */
    public function authenticateAdmin(string $username, string $password): array
    {
        $normalizedUsername = strtolower(trim($username));
        $subject = $this->authIndex->findByUsername($normalizedUsername);

        if (!$subject || ($subject['subject_kind'] ?? '') !== 'admin' || !($subject['active'] ?? false) || ($subject['deleted'] ?? false)) {
            throw new InvalidArgumentException("Kredensial admin tidak valid.", 401);
        }

        $admin = $this->adminRepo->findById($subject['subject_id']);
        if (!$admin || !password_verify($password, $admin['password_hash'] ?? '')) {
            throw new InvalidArgumentException("Kredensial admin tidak valid.", 401);
        }

        // Buat challenge OTP untuk admin login
        $challenge = $this->txManager->transactional(function (TransactionContext $ctx) use ($admin) {
            return $this->otpService->createChallenge(
                $ctx,
                $admin['id'],
                OtpChallengeService::PURPOSE_ADMIN_LOGIN,
                $admin['role']
            );
        });

        return [
            'challenge_id' => $challenge['challenge_id'],
            'admin_id' => $admin['id'],
            'admin_name' => $admin['name'] ?? $admin['username'] ?? 'Administrator',
            'email' => $admin['email'] ?? '',
            'role' => $admin['role'],
            'code' => $challenge['code'], // Hanya untuk test runner / email dispatcher
            'expires_at' => $challenge['expires_at'],
        ];
    }

    /**
     * Tahap 2 Login Admin: Verifikasi kode OTP dan terbitkan sesi admin.
     */
    public function verifyAdminOtp(string $challengeId, string $code): array
    {
        return $this->txManager->transactional(function (TransactionContext $ctx) use ($challengeId, $code) {
            $verificationResult = $this->otpService->verifyCode(
                $ctx,
                $challengeId,
                $code,
                OtpChallengeService::PURPOSE_ADMIN_LOGIN
            );

            if ($verificationResult !== 'SUCCESS') {
                throw new InvalidArgumentException("Verifikasi kode OTP gagal: {$verificationResult}", 401);
            }

            $challengePath = $this->otpService->getChallengePath($challengeId);
            $challenge = $ctx->readJson($challengePath);
            if (!$challenge) {
                throw new RuntimeException("Data challenge tidak ditemukan.", 500);
            }

            $adminId = $challenge['subject_id'];
            $admin = $this->adminRepo->findById($adminId);
            if (!$admin || !($admin['active'] ?? false) || !empty($admin['deleted_at'])) {
                throw new AccessDeniedException("Akun admin tidak aktif.", 403);
            }

            $sessionToken = $this->sessionService->createAdminSession(
                $ctx,
                $adminId,
                $admin['role'],
                $admin['auth_version']
            );

            $this->auditLogger->log(
                $ctx,
                ['kind' => 'admin', 'id' => $adminId],
                'admin_login',
                ['kind' => 'admin', 'id' => $adminId],
                'success',
                ['auth_version' => $admin['auth_version']]
            );

            unset($admin['password_hash']);

            return [
                'token' => $sessionToken,
                'admin' => $admin,
            ];
        });
    }

    /**
     * Memulai alur step-up untuk Owner (tindakan sensitif).
     */
    public function startStepUp(array $actorSession, string $password): array
    {
        if (($actorSession['role'] ?? '') !== 'owner') {
            throw new AccessDeniedException("Step-up hanya berlaku untuk Owner.", 403);
        }

        $adminId = $actorSession['subject_id'];
        $admin = $this->adminRepo->findById($adminId);
        if (!$admin || !password_verify($password, $admin['password_hash'] ?? '')) {
            throw new InvalidArgumentException("Password Owner tidak valid.", 401);
        }

        $challenge = $this->txManager->transactional(function (TransactionContext $ctx) use ($adminId) {
            return $this->otpService->createChallenge(
                $ctx,
                $adminId,
                OtpChallengeService::PURPOSE_ADMIN_STEP_UP
            );
        });

        return [
            'challenge_id' => $challenge['challenge_id'],
            'admin_id' => $admin['id'],
            'admin_name' => $admin['name'] ?? $admin['username'] ?? 'Administrator',
            'email' => $admin['email'] ?? '',
            'code' => $challenge['code'], // Untuk email dispatch / test
            'expires_at' => $challenge['expires_at'],
        ];
    }

    /**
     * Memverifikasi kode OTP step-up dan memperbarui fresh_evidence_until pada sesi.
     */
    public function verifyStepUp(
        array $actorSession,
        string $challengeId,
        string $code,
        string $rawSessionToken
    ): bool {
        if (($actorSession['role'] ?? '') !== 'owner') {
            throw new AccessDeniedException("Step-up hanya berlaku untuk Owner.", 403);
        }

        $success = $this->txManager->transactional(function (TransactionContext $ctx) use (
            $challengeId,
            $code,
            $rawSessionToken,
            $actorSession
        ) {
            $result = $this->otpService->verifyCode(
                $ctx,
                $challengeId,
                $code,
                OtpChallengeService::PURPOSE_ADMIN_STEP_UP
            );

            if ($result !== 'SUCCESS') {
                return false;
            }

            // Segarkan fresh evidence selama 300 detik (5 menit)
            $this->sessionService->refreshFreshEvidence($ctx, $rawSessionToken, 300);

            $this->auditLogger->log(
                $ctx,
                ['kind' => 'admin', 'id' => $actorSession['subject_id']],
                'step_up_verified',
                null,
                'success'
            );

            return true;
        });

        return $success;
    }
}
