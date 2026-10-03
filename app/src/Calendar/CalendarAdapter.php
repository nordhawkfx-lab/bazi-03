<?php

declare(strict_types=1);

namespace App\Calendar;

use App\RuleEngine\RuleEvaluator;
use RuntimeException;

final class CalendarAdapter
{
    private bool $methodsApproved;

    public function __construct(bool $methodsApproved = true)
    {
        $this->methodsApproved = $methodsApproved;
    }

    /**
     * Membaca dan menormalisasi berkas kalender mentah upstream (tongshu-*.json).
     *
     * @param string $filePath Path lengkap berkas JSON kalender
     * @return array Data kalender ter-normalisasi
     */
    public function loadMonthFile(string $filePath): array
    {
        if (!file_exists($filePath)) {
            throw new RuntimeException("Berkas kalender tidak ditemukan: {$filePath}");
        }

        $rawBytes = file_get_contents($filePath);
        if ($rawBytes === false) {
            throw new RuntimeException("Gagal membaca berkas kalender: {$filePath}");
        }

        $sha256 = hash('sha256', $rawBytes);
        $data = json_decode($rawBytes, true);
        if (!is_array($data) || !isset($data['month'], $data['days'])) {
            throw new RuntimeException("Format berkas kalender tidak sesuai schema upstream: {$filePath}");
        }

        $monthStr = $data['month'];
        $days = [];

        foreach ($data['days'] as $rawDay) {
            $days[] = $this->normalizeDay($rawDay);
        }

        return [
            'schema_version' => '1.0.0',
            'month' => $monthStr,
            'source_sha256' => $sha256,
            'total_days' => count($days),
            'days' => $days,
        ];
    }

    /**
     * Menormalisasi satu rekaman harian dari sumber upstream.
     */
    public function normalizeDay(array $rawDay): array
    {
        $date = $rawDay['date'] ?? '';
        $pillars = $rawDay['pillars'] ?? [];
        $tongshu = $rawDay['tongshu'] ?? [];

        $dayPillar = $pillars['day']['ganzhi'] ?? '';
        $dayOfficer = $tongshu['day_officer']['hanzi'] ?? '';
        $dayDeity = $tongshu['day_deity'] ?? [];
        $deityName = $dayDeity['name_zh'] ?? null;
        $deityPath = $dayDeity['path'] ?? null;

        // Ekstraksi aktivitas Yi dan Ji dengan pembersihan prefix 'activity_'
        $cleanActivityIds = function (array $items): array {
            $cleaned = [];
            foreach ($items as $item) {
                $idStr = is_string($item) ? $item : (string)$item;
                $cleaned[] = str_replace('activity_', '', $idStr);
            }
            return array_values(array_unique($cleaned));
        };

        $yiItems = $tongshu['yi']['items'] ?? [];
        $jiItems = $tongshu['ji']['items'] ?? [];
        $yiIds = $cleanActivityIds($yiItems);
        $jiIds = $cleanActivityIds($jiItems);

        $forbidAll = (bool)($tongshu['yi']['avoid_all_major_activities'] ?? false)
            || (bool)($tongshu['ji']['avoid_all_major_activities'] ?? false);

        // Candidate month branch dari month_ganzhi_by_jie_date (karakter kedua)
        $monthGanzhi = $tongshu['month_ganzhi_by_jie_date'] ?? '';
        $monthBranch = mb_strlen($monthGanzhi) >= 2 ? mb_substr($monthGanzhi, 1, 1) : '';

        // Candidate year branches dari segmen tahun
        $segments = $pillars['year_month_segments'] ?? [];
        $yearBranches = [];
        foreach ($segments as $seg) {
            $b = $seg['year']['branch']['hanzi'] ?? null;
            if ($b && in_array($b, RuleEvaluator::BRANCHES, true) && !in_array($b, $yearBranches, true)) {
                $yearBranches[] = $b;
            }
        }
        if (empty($yearBranches) && isset($pillars['year']['branch']['hanzi'])) {
            $b = $pillars['year']['branch']['hanzi'];
            if (in_array($b, RuleEvaluator::BRANCHES, true)) {
                $yearBranches[] = $b;
            }
        }

        return [
            'calendar_date' => $date,
            'day_pillar' => $dayPillar,
            'deity_name' => $deityName,
            'path' => $deityPath,
            'officer_code' => $dayOfficer,
            'yi_ids' => $yiIds,
            'ji_ids' => $jiIds,
            'forbid_all' => $forbidAll,
            'month_branch' => $monthBranch,
            'year_branches' => $yearBranches,
            'month_method_id' => 'tongshu_jie_calendar_date_v1',
            'year_method_id' => 'bazi_year_segments_any_clash_v1',
            'month_method_approved' => $this->methodsApproved,
            'year_method_approved' => $this->methodsApproved,
            'pengzu_taboos' => $tongshu['pengzu_taboos_zh'] ?? [],
            'wealth_direction' => $tongshu['directions']['wealth'] ?? [],
        ];
    }
}
