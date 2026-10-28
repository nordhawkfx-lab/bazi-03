<?php

declare(strict_types=1);

namespace App\Admin;

use App\Audit\AuditLogger;
use App\Auth\AccessPolicy;
use App\Auth\MemberAccessPeriod;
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
    private const ALLOWED_ELEMENTS = ['wood', 'fire', 'earth', 'metal', 'water'];
    private TransactionManager $txManager;
    private MemberRepository $memberRepo;
    private AdminRepository $adminRepo;
    private AuthIndexRepository $authIndex;
    private SessionService $sessionService;
    private OtpChallengeService $otpService;
    private AuditLogger $auditLogger;
    private ClockInterface $clock;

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
        $gender = trim((string)($value['jenis_kelamin'] ?? ''));

        if ($date === '' && $time === '' && $timezone === '' && $place === '' && $gender === '') {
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
        if ($gender !== '' && !in_array($gender, ['laki-laki', 'perempuan'], true)) {
            throw new InvalidArgumentException("Jenis kelamin harus laki-laki atau perempuan.", 400);
        }

        return [
            'date' => $date,
            'time' => $time,
            'timezone' => $timezone !== '' ? $timezone : '+07:00',
            'place' => $place,
            'jenis_kelamin' => $gender,
        ];
    }

    private static function parseIndonesianNatalPillar(mixed $value, int $rowNumber): string
    {
        if (!is_array($value) || array_is_list($value)) {
            throw new InvalidArgumentException(
                "Baris {$rowNumber}: pilar_hari_natal harus berisi batang dan cabang dalam bahasa Indonesia.",
                400
            );
        }

        $stems = [
            'Kayu Yang' => '甲', 'Kayu Yin' => '乙', 'Api Yang' => '丙', 'Api Yin' => '丁',
            'Tanah Yang' => '戊', 'Tanah Yin' => '己', 'Logam Yang' => '庚', 'Logam Yin' => '辛',
            'Air Yang' => '壬', 'Air Yin' => '癸',
        ];
        $branches = [
            'Tikus' => '子', 'Kerbau' => '丑', 'Macan' => '寅', 'Kelinci' => '卯',
            'Naga' => '辰', 'Ular' => '巳', 'Kuda' => '午', 'Kambing' => '未',
            'Monyet' => '申', 'Ayam' => '酉', 'Anjing' => '戌', 'Babi' => '亥',
        ];
        $stem = $stems[(string)($value['batang'] ?? '')] ?? null;
        $branch = $branches[(string)($value['cabang'] ?? '')] ?? null;
        $pillar = $stem . $branch;
        if ($stem === null || $branch === null || !self::isValidNatalDayPillar($pillar)) {
            throw new InvalidArgumentException(
                "Baris {$rowNumber}: kombinasi batang dan cabang pilar hari natal tidak valid.",
                400
            );
        }
        return $pillar;
    }

    private static function calculateMingGua(string $date, string $time, string $timezone, string $gender): int
    {
        $parts = explode('-', $date);
        $year = (int)($parts[0] ?? 0);
        $month = (int)($parts[1] ?? 0);
        $day = (int)($parts[2] ?? 0);
        $solarYear = $year;
        if ($month === 1 || ($month === 2 && $day <= 2)) {
            $solarYear--;
        } elseif ($month === 2 && $day <= 5) {
            if ($time === '') {
                throw new InvalidArgumentException('Tanggal 3-5 Februari dekat Li Chun; isi birth_profile.time untuk menghitung Ming Gua.');
            }
            $birthLocal = new \DateTimeImmutable($date . ' ' . $time . ':00' . ($timezone !== '' ? $timezone : '+07:00'));
            $birthUtc = $birthLocal->setTimezone(new \DateTimeZone('UTC'));
            $liChunUtc = self::findLiChunUtc($year);
            $solarYear = $birthUtc < $liChunUtc ? $year - 1 : $year;
        }

        $digits = array_sum(str_split((string)abs($solarYear % 100)));
        while ($digits > 9) {
            $digits = array_sum(str_split((string)$digits));
        }
        $modernCentury = $solarYear >= 2000;
        $kua = $gender === 'perempuan'
            ? self::reduceToSingleDigit($digits + ($modernCentury ? 6 : 5))
            : ($modernCentury ? 9 : 10) - $digits;
        if ($kua <= 0) {
            $kua += 9;
        }
        $kua = self::reduceToSingleDigit($kua);
        if ($kua === 5) {
            return $gender === 'perempuan' ? 8 : 2;
        }
        return $kua;
    }

    private static function reduceToSingleDigit(int $value): int
    {
        $value = abs($value);
        while ($value > 9) {
            $value = array_sum(str_split((string)$value));
        }
        return $value;
    }

    private static function findLiChunUtc(int $year): \DateTimeImmutable
    {
        $low = (new \DateTimeImmutable(sprintf('%04d-02-02T00:00:00Z', $year)))->getTimestamp();
        $high = (new \DateTimeImmutable(sprintf('%04d-02-06T23:59:59Z', $year)))->getTimestamp();
        for ($iteration = 0; $iteration < 60; $iteration++) {
            $middle = (int)floor(($low + $high) / 2);
            $sunLongitude = self::apparentSolarLongitude($middle);
            if ($sunLongitude < 315) {
                $low = $middle;
            } else {
                $high = $middle;
            }
        }
        return (new \DateTimeImmutable('@' . $high))->setTimezone(new \DateTimeZone('UTC'));
    }

    private static function apparentSolarLongitude(int $timestamp): float
    {
        $julianDay = $timestamp / 86400 + 2440587.5;
        $centuries = ($julianDay - 2451545.0) / 36525;
        $l0 = self::normalizeDegrees(280.46646 + $centuries * (36000.76983 + $centuries * 0.0003032));
        $meanAnomaly = 357.52911 + $centuries * (35999.05029 - 0.0001537 * $centuries);
        $meanRadians = deg2rad($meanAnomaly);
        $equationOfCenter = sin($meanRadians) * (1.914602 - $centuries * (0.004817 + 0.000014 * $centuries))
            + sin(2 * $meanRadians) * (0.019993 - 0.000101 * $centuries)
            + sin(3 * $meanRadians) * 0.000289;
        $omega = 125.04 - 1934.136 * $centuries;
        return self::normalizeDegrees($l0 + $equationOfCenter - 0.00569 - 0.00478 * sin(deg2rad($omega)));
    }

    private static function normalizeDegrees(float $degrees): float
    {
        return fmod(fmod($degrees, 360) + 360, 360);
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

        $normalized = $this->normalizeNewMemberPayload($payload);
        $plainPassword = self::generateSecurePassword(18);
        $passwordHash = password_hash($plainPassword, PASSWORD_DEFAULT);
        $memberId = $payload['id'] ?? bin2hex(random_bytes(16));

        $createdMember = $this->txManager->transactional(
            fn (TransactionContext $ctx): array => $this->stageMemberCreation(
                $ctx,
                $actorSession,
                $normalized,
                (string)$memberId,
                $passwordHash
            )
        );

        unset($createdMember['password_hash']);

        return [
            'member' => $createdMember,
            'display_password' => $plainPassword, // Display-once
        ];
    }

    /**
     * Membuat banyak akun dalam satu transaksi. Seluruh baris divalidasi sebelum
     * penyimpanan; satu kesalahan menggagalkan seluruh batch.
     *
     * @param array<int,array<string,mixed>> $rows
     * @return array<int,array{member:array,display_password:string}>
     */
    public function importMembers(array $actorSession, array $rows): array
    {
        if (!AccessPolicy::canPerformAdminAction($actorSession, 'create_member')) {
            throw new AccessDeniedException("Akses ditolak: role tidak memiliki wewenang untuk mengimpor member.", 403);
        }
        if ($rows === [] || count($rows) > 100) {
            throw new InvalidArgumentException('File JSON harus memuat 1-100 member.', 400);
        }

        $allowedKeys = [
            'name', 'username', 'email', 'natal_day_pillar', 'pilar_hari_natal', 'yong_shen', 'ji_shen',
            'ming_gua', 'birth_profile', 'sections', 'active', 'access_start_date', 'retention_months',
        ];
        $prepared = [];
        $usernames = [];

        foreach ($rows as $index => $row) {
            $rowNumber = $index + 1;
            if (!is_array($row) || array_is_list($row)) {
                throw new InvalidArgumentException("Baris {$rowNumber}: data member harus berupa object JSON.", 400);
            }
            $unknownKeys = array_diff(array_keys($row), $allowedKeys);
            if ($unknownKeys !== []) {
                throw new InvalidArgumentException(
                    "Baris {$rowNumber}: field tidak dikenal: " . implode(', ', $unknownKeys) . '.',
                    400
                );
            }
            foreach (['name', 'username', 'email'] as $requiredString) {
                if (!array_key_exists($requiredString, $row) || !is_string($row[$requiredString])) {
                    throw new InvalidArgumentException(
                        "Baris {$rowNumber}: {$requiredString} wajib berupa string.",
                        400
                    );
                }
            }
            if (!array_key_exists('natal_day_pillar', $row) && !array_key_exists('pilar_hari_natal', $row)) {
                throw new InvalidArgumentException("Baris {$rowNumber}: pilar_hari_natal wajib diisi.", 400);
            }
            if (array_key_exists('natal_day_pillar', $row) && array_key_exists('pilar_hari_natal', $row)) {
                throw new InvalidArgumentException("Baris {$rowNumber}: isi pilar_hari_natal saja.", 400);
            }
            if (array_key_exists('pilar_hari_natal', $row) && !array_key_exists('natal_day_pillar', $row)) {
                $row['natal_day_pillar'] = self::parseIndonesianNatalPillar($row['pilar_hari_natal'], $rowNumber);
            }
            if (array_key_exists('natal_day_pillar', $row) && !is_string($row['natal_day_pillar'])) {
                throw new InvalidArgumentException("Baris {$rowNumber}: pilar natal harus berupa teks.", 400);
            }
            foreach (['yong_shen', 'ji_shen'] as $requiredArray) {
                if (!array_key_exists($requiredArray, $row) || !is_array($row[$requiredArray]) || !array_is_list($row[$requiredArray])) {
                    throw new InvalidArgumentException(
                        "Baris {$rowNumber}: {$requiredArray} wajib berupa array.",
                        400
                    );
                }
            }
            if (array_key_exists('active', $row) && !is_bool($row['active'])) {
                throw new InvalidArgumentException("Baris {$rowNumber}: active harus bernilai true atau false.", 400);
            }
            if (array_key_exists('access_start_date', $row) && !is_string($row['access_start_date'])) {
                throw new InvalidArgumentException("Baris {$rowNumber}: access_start_date harus berupa string YYYY-MM-DD.", 400);
            }
            if (array_key_exists('retention_months', $row) && !is_int($row['retention_months'])) {
                throw new InvalidArgumentException("Baris {$rowNumber}: retention_months harus berupa angka 6, 12, atau 24.", 400);
            }
            if (array_key_exists('ming_gua', $row) && $row['ming_gua'] !== null && !is_int($row['ming_gua'])) {
                throw new InvalidArgumentException("Baris {$rowNumber}: ming_gua harus berupa angka atau null.", 400);
            }
            if (array_key_exists('birth_profile', $row) && $row['birth_profile'] !== null) {
                $birthProfile = $row['birth_profile'];
                if (!is_array($birthProfile) || array_is_list($birthProfile)) {
                    throw new InvalidArgumentException("Baris {$rowNumber}: birth_profile harus berupa object atau null.", 400);
                }
                $unknownBirthKeys = array_diff(array_keys($birthProfile), ['date', 'time', 'timezone', 'place', 'jenis_kelamin']);
                if ($unknownBirthKeys !== []) {
                    throw new InvalidArgumentException(
                        "Baris {$rowNumber}: field birth_profile tidak dikenal: " . implode(', ', $unknownBirthKeys) . '.',
                        400
                    );
                }
                foreach ($birthProfile as $key => $value) {
                    if (!is_string($value)) {
                        throw new InvalidArgumentException(
                            "Baris {$rowNumber}: birth_profile.{$key} harus berupa string.",
                            400
                        );
                    }
                }
                if (isset($birthProfile['jenis_kelamin']) && !in_array($birthProfile['jenis_kelamin'], ['laki-laki', 'perempuan'], true)) {
                    throw new InvalidArgumentException("Baris {$rowNumber}: jenis_kelamin harus laki-laki atau perempuan.", 400);
                }
            }

            try {
                $normalized = $this->normalizeNewMemberPayload($row);
            } catch (InvalidArgumentException $error) {
                throw new InvalidArgumentException("Baris {$rowNumber}: {$error->getMessage()}", 400, $error);
            }
            if ($normalized['ming_gua'] === null && $normalized['birth_profile'] !== null) {
                $birthProfile = $normalized['birth_profile'];
                $sex = $birthProfile['jenis_kelamin'] ?? null;
                if ($birthProfile['date'] !== '' && $sex !== null) {
                    try {
                        $normalized['ming_gua'] = self::calculateMingGua(
                            $birthProfile['date'],
                            $birthProfile['time'],
                            $birthProfile['timezone'],
                            $sex
                        );
                    } catch (InvalidArgumentException $error) {
                        throw new InvalidArgumentException("Baris {$rowNumber}: {$error->getMessage()}", 400, $error);
                    }
                }
            }

            $username = $normalized['username'];
            if (isset($usernames[$username])) {
                throw new InvalidArgumentException(
                    "Baris {$rowNumber}: username '{$username}' juga dipakai pada baris {$usernames[$username]}.",
                    400
                );
            }
            $usernames[$username] = $rowNumber;
            $prepared[] = [
                'data' => $normalized,
                'id' => bin2hex(random_bytes(16)),
                'display_password' => self::generateSecurePassword(18),
            ];
        }

        return $this->txManager->transactional(function (TransactionContext $ctx) use ($prepared, $actorSession): array {
            $results = [];
            foreach ($prepared as $index => $entry) {
                try {
                    $record = $this->stageMemberCreation(
                        $ctx,
                        $actorSession,
                        $entry['data'],
                        $entry['id'],
                        password_hash($entry['display_password'], PASSWORD_DEFAULT)
                    );
                } catch (\Throwable $error) {
                    throw new InvalidArgumentException(
                        'Baris ' . ($index + 1) . ': ' . $error->getMessage(),
                        400,
                        $error
                    );
                }
                unset($record['password_hash']);
                $results[] = [
                    'member' => $record,
                    'display_password' => $entry['display_password'],
                ];
            }
            return $results;
        });
    }

    /** @return array<string,mixed> */
    private function normalizeNewMemberPayload(array $payload): array
    {
        $name = trim((string)($payload['name'] ?? ''));
        if ($name === '' || mb_strlen($name) > 100) {
            throw new InvalidArgumentException("Nama member wajib diisi dan maksimal 100 karakter.", 400);
        }

        $email = strtolower(trim((string)($payload['email'] ?? '')));
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException("Format email tidak sah.", 400);
        }

        $username = $this->authIndex->normalizeUsername((string)($payload['username'] ?? ''));
        if ($this->authIndex->findByUsername($username) !== null) {
            throw new InvalidArgumentException("Username '{$username}' sudah digunakan.", 400);
        }

        $natalDayPillar = trim((string)($payload['natal_day_pillar'] ?? ''));
        if (!self::isValidNatalDayPillar($natalDayPillar)) {
            throw new InvalidArgumentException("Pilar hari natal harus berupa pasangan Batang Langit dan Cabang Bumi yang valid.", 400);
        }

        $yongShen = $payload['yong_shen'] ?? [];
        $jiShen = $payload['ji_shen'] ?? [];
        if (!is_array($yongShen) || !array_is_list($yongShen) || !is_array($jiShen) || !array_is_list($jiShen)) {
            throw new InvalidArgumentException("Yong Shen dan Ji Shen harus berupa array.", 400);
        }
        $elementNames = [
            'kayu' => 'wood', 'api' => 'fire', 'tanah' => 'earth', 'logam' => 'metal', 'air' => 'water',
        ];
        $yongShen = array_map(static fn ($element) => $elementNames[mb_strtolower((string)$element)] ?? $element, $yongShen);
        $jiShen = array_map(static fn ($element) => $elementNames[mb_strtolower((string)$element)] ?? $element, $jiShen);
        if (count($yongShen) !== 1 || !in_array($yongShen[0], self::ALLOWED_ELEMENTS, true)) {
            throw new InvalidArgumentException('Yong Shen harus tepat 1 elemen sah (wood, fire, earth, metal, water).', 400);
        }
        if (count($jiShen) !== 1 || !in_array($jiShen[0], self::ALLOWED_ELEMENTS, true)) {
            throw new InvalidArgumentException('Ji Shen harus tepat 1 elemen sah (wood, fire, earth, metal, water).', 400);
        }
        if ($yongShen[0] === $jiShen[0]) {
            throw new InvalidArgumentException('Yong Shen dan Ji Shen harus berbeda.', 400);
        }

        $mingGua = null;
        if (array_key_exists('ming_gua', $payload) && $payload['ming_gua'] !== null && $payload['ming_gua'] !== '') {
            $parsedGua = filter_var($payload['ming_gua'], FILTER_VALIDATE_INT);
            if ($parsedGua === false || !in_array($parsedGua, [1, 2, 3, 4, 6, 7, 8, 9], true)) {
                throw new InvalidArgumentException("Ming Gua harus salah satu dari: 1, 2, 3, 4, 6, 7, 8, 9.", 400);
            }
            $mingGua = $parsedGua;
        }

        $sections = $payload['sections'] ?? [];
        if (!is_array($sections) || !array_is_list($sections)) {
            throw new InvalidArgumentException("Sections harus berupa array.", 400);
        }
        foreach ($sections as $section) {
            if (!is_string($section) || !MemberSectionCatalog::allows($section)) {
                $label = is_scalar($section) ? (string)$section : gettype($section);
                throw new InvalidArgumentException("Section '{$label}' tidak terdaftar dalam registry.", 400);
            }
        }

        $birthProfile = self::normalizeBirthProfile($payload['birth_profile'] ?? null);
        if ($mingGua === null && $birthProfile !== null && $birthProfile['date'] !== '' && ($birthProfile['jenis_kelamin'] ?? '') !== '') {
            $mingGua = self::calculateMingGua(
                $birthProfile['date'],
                $birthProfile['time'],
                $birthProfile['timezone'],
                $birthProfile['jenis_kelamin']
            );
        }

        $rawAccessPeriod = $payload['access_period'] ?? [
            'starts_on' => $payload['access_start_date'] ?? $this->clock->localDate(),
            'retention_months' => $payload['retention_months'] ?? 12,
        ];
        $accessPeriod = MemberAccessPeriod::normalize($rawAccessPeriod, $this->clock->localDate());

        return [
            'username' => $username,
            'name' => $name,
            'email' => $email,
            'natal_day_pillar' => $natalDayPillar,
            'yong_shen' => $yongShen,
            'ji_shen' => $jiShen,
            'ming_gua' => $mingGua,
            'birth_profile' => $birthProfile,
            'sections' => array_values(array_unique($sections)),
            'access_period' => $accessPeriod,
            'active' => array_key_exists('active', $payload) ? (bool)$payload['active'] : true,
            'verification' => $payload['verification'] ?? [
                'status' => 'verified',
                'analyzed_by' => null,
                'verified_at' => $this->clock->utcIso(),
                'method_note' => 'Aktif otomatis saat profil dibuat',
                'evidence_ref' => null,
            ],
        ];
    }

    /** @param array<string,mixed> $data */
    private function stageMemberCreation(
        TransactionContext $ctx,
        array $actorSession,
        array $data,
        string $memberId,
        string $passwordHash
    ): array {
        $record = $this->memberRepo->create($ctx, $data + [
            'id' => $memberId,
            'password_hash' => $passwordHash,
        ]);

        $this->authIndex->registerSubject(
            $ctx,
            $memberId,
            'member',
            $data['username'],
            $record['auth_version'],
            $record['active']
        );
        $this->auditLogger->log(
            $ctx,
            ['kind' => 'admin', 'id' => $actorSession['subject_id'] ?? 'admin'],
            'create_member',
            ['kind' => 'member', 'id' => $memberId],
            'success',
            ['profile_version' => $record['profile_version']]
        );

        return $record;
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

        if (array_key_exists('access_period', $updates)) {
            $updates['access_period'] = MemberAccessPeriod::normalize(
                $updates['access_period'],
                $this->clock->localDate()
            );
        }

        // Validasi sections jika disediakan
        if (isset($updates['sections'])) {
            if (!is_array($updates['sections'])) {
                throw new InvalidArgumentException("Sections harus berupa array.", 400);
            }
            foreach ($updates['sections'] as $sec) {
                if (!is_string($sec) || !MemberSectionCatalog::allows($sec)) {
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
            'admin_name' => $admin['identity']['name'] ?? $admin['name'] ?? $admin['username'] ?? 'Administrator',
            'email' => $admin['identity']['email'] ?? $admin['email'] ?? '',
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
            'admin_name' => $admin['identity']['name'] ?? $admin['name'] ?? $admin['username'] ?? 'Administrator',
            'email' => $admin['identity']['email'] ?? $admin['email'] ?? '',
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
