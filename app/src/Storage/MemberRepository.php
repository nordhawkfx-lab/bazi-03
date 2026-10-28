<?php

declare(strict_types=1);

namespace App\Storage;

use App\Core\ClockInterface;
use InvalidArgumentException;
use RuntimeException;

final class MemberRepository
{
    private string $storageRoot;
    private ClockInterface $clock;
    private const ALLOWED_ELEMENTS = ['wood', 'fire', 'earth', 'metal', 'water'];

    public function __construct(string $storageRoot, ClockInterface $clock)
    {
        $this->storageRoot = rtrim($storageRoot, '/\\');
        $this->clock = $clock;
    }

    public function getMemberPath(string $id): string
    {
        $id = SafeStoragePath::identifier($id);
        return "subjects/members/{$id}.json";
    }

    public function findById(string $id): ?array
    {
        try {
            $id = SafeStoragePath::identifier($id);
        } catch (InvalidArgumentException) {
            return null;
        }
        $fullPath = $this->storageRoot . DIRECTORY_SEPARATOR . 'subjects' . DIRECTORY_SEPARATOR . 'members' . DIRECTORY_SEPARATOR . "{$id}.json";
        if (!file_exists($fullPath)) {
            return null;
        }

        $content = file_get_contents($fullPath);
        $data = json_decode($content ?: '', true);
        return is_array($data) ? $data : null;
    }

    /**
     * Membuat member baru dalam transaksi atomik.
     */
    public function create(TransactionContext $ctx, array $data): array
    {
        $this->validateElements($data['yong_shen'] ?? [], $data['ji_shen'] ?? []);

        $now = $this->clock->utcIso();
        $id = $data['id'] ?? bin2hex(random_bytes(16));

        $record = [
            'schema_version' => '1.0.0',
            'id' => $id,
            'username_normalized' => strtolower(trim($data['username'])),
            'identity' => [
                'name' => trim($data['name'] ?? ''),
                'email' => strtolower(trim($data['email'] ?? '')),
            ],
            'password_hash' => $data['password_hash'],
            'natal_day_pillar' => $data['natal_day_pillar'],
            'yong_shen' => $data['yong_shen'],
            'ji_shen' => $data['ji_shen'],
            'feng_shui_profile' => isset($data['feng_shui_profile']) && is_array($data['feng_shui_profile'])
                ? $data['feng_shui_profile']
                : (isset($data['ming_gua']) && $data['ming_gua'] !== null && $data['ming_gua'] !== ''
                    ? ['ming_gua' => (int)$data['ming_gua'], 'source' => 'admin_manual']
                    : null),
            'birth_profile' => isset($data['birth_profile']) && is_array($data['birth_profile'])
                ? $data['birth_profile']
                : null,
            'verification' => $data['verification'] ?? [
                'status' => 'verified',
                'analyzed_by' => null,
                'verified_at' => $now,
                'method_note' => 'Aktif otomatis saat profil dibuat',
                'evidence_ref' => null,
            ],
            'sections' => array_values(array_unique($data['sections'] ?? [])),
            'access_period' => isset($data['access_period']) && is_array($data['access_period'])
                ? $data['access_period']
                : null,
            'active' => (bool)($data['active'] ?? true),
            'deleted_at' => null,
            'purge_after' => null,
            'profile_version' => 1,
            'auth_version' => 1,
            'entitlement_version' => 1,
            'created_at' => $now,
            'updated_at' => $now,
            'last_tx_id' => $ctx->getTxId(),
        ];

        $ctx->writeJson($this->getMemberPath($id), $record);
        return $record;
    }

    /**
     * Memperbarui profil member dengan penegakan optimistic concurrency (expected_profile_version).
     */
    public function update(TransactionContext $ctx, string $id, array $updates, int $expectedProfileVersion): array
    {
        $path = $this->getMemberPath($id);
        $current = $ctx->readJson($path) ?? $this->findById($id);

        if (!$current) {
            throw new RuntimeException("Member dengan ID {$id} tidak ditemukan.");
        }

        $currentVersion = (int)($current['profile_version'] ?? 1);
        if ($currentVersion !== $expectedProfileVersion) {
            throw new VersionConflictException($expectedProfileVersion, $currentVersion);
        }

        if (isset($updates['natal_day_pillar']) && $updates['natal_day_pillar'] !== $current['natal_day_pillar']) {
            $current['natal_day_pillar'] = $updates['natal_day_pillar'];
        }

        if (isset($updates['yong_shen']) || isset($updates['ji_shen'])) {
            $newYong = $updates['yong_shen'] ?? $current['yong_shen'];
            $newJi = $updates['ji_shen'] ?? $current['ji_shen'];
            $this->validateElements($newYong, $newJi);

            if ($newYong !== $current['yong_shen'] || $newJi !== $current['ji_shen']) {
                $current['yong_shen'] = $newYong;
                $current['ji_shen'] = $newJi;
            }
        }

        if (array_key_exists('feng_shui_profile', $updates)) {
            $current['feng_shui_profile'] = $updates['feng_shui_profile'];
        } elseif (array_key_exists('ming_gua', $updates)) {
            $mingGua = $updates['ming_gua'];
            if ($mingGua !== null && $mingGua !== '') {
                $current['feng_shui_profile'] = [
                    'ming_gua' => (int)$mingGua,
                    'source' => 'admin_manual',
                ];
            } else {
                $current['feng_shui_profile'] = null;
            }
        }

        if (isset($updates['verification'])) {
            $current['verification'] = $updates['verification'];
        }

        if (array_key_exists('birth_profile', $updates)) {
            $current['birth_profile'] = $updates['birth_profile'];
        }

        if (isset($updates['name'])) {
            $current['identity']['name'] = trim($updates['name']);
        }

        if (isset($updates['username']) && $updates['username'] !== $current['username_normalized']) {
            $current['username_normalized'] = $updates['username'];
            $current['auth_version'] = ($current['auth_version'] ?? 1) + 1;
        }

        if (isset($updates['email'])) {
            $email = strtolower(trim($updates['email']));
            if ($email !== $current['identity']['email']) {
                $current['identity']['email'] = $email;
                $current['auth_version'] = ($current['auth_version'] ?? 1) + 1;
            }
        }

        if (isset($updates['password_hash'])) {
            $current['password_hash'] = $updates['password_hash'];
            $current['auth_version'] = ($current['auth_version'] ?? 1) + 1;
        }

        if (isset($updates['active'])) {
            $activeVal = (bool)$updates['active'];
            if ($activeVal !== $current['active']) {
                $current['active'] = $activeVal;
                $current['auth_version'] = ($current['auth_version'] ?? 1) + 1;
            }
        }

        if (isset($updates['sections'])) {
            $newSections = array_values(array_unique($updates['sections']));
            if ($newSections !== $current['sections']) {
                $current['sections'] = $newSections;
                $current['auth_version'] = ($current['auth_version'] ?? 1) + 1;
                $current['entitlement_version'] = ($current['entitlement_version'] ?? 1) + 1;
            }
        }

        if (array_key_exists('access_period', $updates)) {
            $newAccessPeriod = $updates['access_period'];
            if ($newAccessPeriod !== ($current['access_period'] ?? null)) {
                $current['access_period'] = $newAccessPeriod;
                $current['auth_version'] = ($current['auth_version'] ?? 1) + 1;
            }
        }

        $current['profile_version'] = $currentVersion + 1;
        $current['updated_at'] = $this->clock->utcIso();
        $current['last_tx_id'] = $ctx->getTxId();

        $ctx->writeJson($path, $current);
        return $current;
    }

    /**
     * Soft delete member dengan jendela pemulihan 30 hari.
     */
    public function softDelete(TransactionContext $ctx, string $id, int $expectedProfileVersion): array
    {
        $path = $this->getMemberPath($id);
        $current = $ctx->readJson($path) ?? $this->findById($id);

        if (!$current) {
            throw new RuntimeException("Member dengan ID {$id} tidak ditemukan.");
        }

        $currentVersion = (int)($current['profile_version'] ?? 1);
        if ($currentVersion !== $expectedProfileVersion) {
            throw new VersionConflictException($expectedProfileVersion, $currentVersion);
        }

        $now = $this->clock->nowUtc();
        $purgeAfter = $now->modify('+30 days');

        $current['active'] = false;
        $current['deleted_at'] = $now->format('Y-m-d\TH:i:s\Z');
        $current['purge_after'] = $purgeAfter->format('Y-m-d\TH:i:s\Z');
        $current['profile_version'] = $currentVersion + 1;
        $current['auth_version'] = ($current['auth_version'] ?? 1) + 1;
        $current['entitlement_version'] = ($current['entitlement_version'] ?? 1) + 1;
        $current['updated_at'] = $this->clock->utcIso();
        $current['last_tx_id'] = $ctx->getTxId();

        $ctx->writeJson($path, $current);
        return $current;
    }

    /**
     * Restore member yang soft-deleted dalam jendela 30 hari.
     */
    public function restore(TransactionContext $ctx, string $id, int $expectedProfileVersion, array $updates = []): array
    {
        $path = $this->getMemberPath($id);
        $current = $ctx->readJson($path) ?? $this->findById($id);

        if (!$current) {
            throw new RuntimeException("Member dengan ID {$id} tidak ditemukan.");
        }

        $currentVersion = (int)($current['profile_version'] ?? 1);
        if ($currentVersion !== $expectedProfileVersion) {
            throw new VersionConflictException($expectedProfileVersion, $currentVersion);
        }

        if (empty($current['deleted_at'])) {
            throw new RuntimeException("Member dengan ID {$id} tidak dalam status soft-delete.");
        }

        $now = $this->clock->nowUtc();
        if (!empty($current['purge_after'])) {
            $purgeLimit = new \DateTimeImmutable($current['purge_after']);
            if ($now > $purgeLimit) {
                throw new RuntimeException("Jendela pemulihan 30 hari telah berakhir. Data tidak dapat dipulihkan.");
            }
        }

        $current['deleted_at'] = null;
        $current['purge_after'] = null;
        $current['active'] = isset($updates['active']) ? (bool)$updates['active'] : true;
        if (isset($updates['sections'])) {
            $current['sections'] = array_values(array_unique($updates['sections']));
        }
        if (isset($updates['verification'])) {
            $current['verification'] = $updates['verification'];
        }

        $current['profile_version'] = $currentVersion + 1;
        $current['auth_version'] = ($current['auth_version'] ?? 1) + 1;
        $current['entitlement_version'] = ($current['entitlement_version'] ?? 1) + 1;
        $current['updated_at'] = $this->clock->utcIso();
        $current['last_tx_id'] = $ctx->getTxId();

        $ctx->writeJson($path, $current);
        return $current;
    }

    /**
     * Mengambil daftar seluruh berkas member aktif/nonaktif non-deleted dengan filter dan paginasi.
     */
    public function listMembers(array $criteria = []): array
    {
        $dir = $this->storageRoot . DIRECTORY_SEPARATOR . 'subjects' . DIRECTORY_SEPARATOR . 'members';
        if (!is_dir($dir)) {
            return ['items' => [], 'total' => 0, 'page' => 1, 'per_page' => 15, 'total_pages' => 1];
        }

        $files = glob($dir . DIRECTORY_SEPARATOR . '*.json') ?: [];
        $records = [];

        $q = isset($criteria['q']) ? strtolower(trim((string)$criteria['q'])) : '';
        $status = $criteria['status'] ?? 'all';
        $section = $criteria['section'] ?? '';
        $sort = $criteria['sort'] ?? 'updated';
        $page = max(1, (int)($criteria['page'] ?? 1));
        $perPage = max(1, min(100, (int)($criteria['per_page'] ?? 15)));

        foreach ($files as $file) {
            $data = json_decode(file_get_contents($file) ?: '', true);
            if (!is_array($data) || !empty($data['deleted_at'])) {
                continue; // Jangan sertakan soft-deleted di daftar member utama
            }

            // Filter search q (nama atau username)
            if ($q !== '') {
                $name = strtolower($data['identity']['name'] ?? '');
                $username = strtolower($data['username_normalized'] ?? '');
                if (!str_contains($name, $q) && !str_contains($username, $q)) {
                    continue;
                }
            }

            // Filter status
            if ($status === 'active' && !($data['active'] ?? false)) {
                continue;
            }
            if ($status === 'inactive' && ($data['active'] ?? false)) {
                continue;
            }

            // Filter section
            if ($section !== '' && !in_array($section, $data['sections'] ?? [], true)) {
                continue;
            }

            // Hilangkan password_hash sebelum dikembalikan ke presenter/caller
            unset($data['password_hash']);
            $records[] = $data;
        }

        // Sorting
        usort($records, function (array $a, array $b) use ($sort) {
            if ($sort === 'name') {
                return strcasecmp($a['identity']['name'] ?? '', $b['identity']['name'] ?? '');
            }
            if ($sort === 'username') {
                return strcasecmp($a['username_normalized'] ?? '', $b['username_normalized'] ?? '');
            }
            // default 'updated' desc
            return strcmp($b['updated_at'] ?? '', $a['updated_at'] ?? '');
        });

        $total = count($records);
        $totalPages = (int)ceil($total / $perPage);
        if ($totalPages < 1) {
            $totalPages = 1;
        }

        $offset = ($page - 1) * $perPage;
        $items = array_slice($records, $offset, $perPage);

        return [
            'items' => $items,
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
            'total_pages' => $totalPages,
        ];
    }

    /**
     * Mengambil daftar member yang sedang dalam masa soft-delete (belum dipurge).
     */
    public function listDeletedMembers(): array
    {
        $dir = $this->storageRoot . DIRECTORY_SEPARATOR . 'subjects' . DIRECTORY_SEPARATOR . 'members';
        if (!is_dir($dir)) {
            return [];
        }

        $files = glob($dir . DIRECTORY_SEPARATOR . '*.json') ?: [];
        $records = [];
        $now = $this->clock->nowUtc();

        foreach ($files as $file) {
            $data = json_decode(file_get_contents($file) ?: '', true);
            if (!is_array($data) || empty($data['deleted_at'])) {
                continue;
            }

            $purgeAfter = new \DateTimeImmutable($data['purge_after'] ?? '1970-01-01T00:00:00Z');
            $diff = $now->diff($purgeAfter);
            $daysLeft = $diff->invert ? 0 : $diff->days;

            unset($data['password_hash']);
            $data['days_left_until_purge'] = $daysLeft;
            $records[] = $data;
        }

        usort($records, fn($a, $b) => strcmp($b['deleted_at'] ?? '', $a['deleted_at'] ?? ''));
        return $records;
    }

    private function validateElements(array $yong, array $ji): void
    {
        if (count($yong) !== 1 || !in_array($yong[0], self::ALLOWED_ELEMENTS, true)) {
            throw new InvalidArgumentException("Yong Shen harus tepat 1 elemen sah (wood, fire, earth, metal, water)");
        }
        if (count($ji) !== 1 || !in_array($ji[0], self::ALLOWED_ELEMENTS, true)) {
            throw new InvalidArgumentException("Ji Shen harus tepat 1 elemen sah (wood, fire, earth, metal, water)");
        }
        if ($yong[0] === $ji[0]) {
            throw new InvalidArgumentException("Yong Shen dan Ji Shen harus memiliki elemen yang berbeda");
        }
    }
}
