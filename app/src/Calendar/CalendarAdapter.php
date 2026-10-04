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
            'metadata' => is_array($data['metadata'] ?? null) ? $data['metadata'] : [],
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
            'weekday_source' => is_array($rawDay['weekday'] ?? null) ? $rawDay['weekday'] : [],
            'lunar' => is_array($rawDay['lunar'] ?? null) ? $rawDay['lunar'] : [],
            'zodiac' => is_array($rawDay['zodiac'] ?? null) ? $rawDay['zodiac'] : [],
            'day_pillar' => $dayPillar,
            'day_pillar_detail' => is_array($pillars['day'] ?? null) ? $pillars['day'] : [],
            'lunar_year_pillar' => is_array($pillars['lunar_year'] ?? null) ? $pillars['lunar_year'] : [],
            'bazi_year_pillar' => is_array($pillars['bazi_year_at_noon'] ?? null) ? $pillars['bazi_year_at_noon'] : [],
            'solar_month_pillar' => is_array($pillars['solar_month_at_noon'] ?? null) ? $pillars['solar_month_at_noon'] : [],
            'late_zi_alternative' => is_array($pillars['late_zi_23h_alternative'] ?? null) ? $pillars['late_zi_23h_alternative'] : [],
            'elements' => is_array($rawDay['elements'] ?? null) ? $rawDay['elements'] : [],
            'tian_yi_gui_ren' => is_array($rawDay['tian_yi_gui_ren'] ?? null) ? $rawDay['tian_yi_gui_ren'] : [],
            'solar_terms' => is_array($rawDay['solar_terms'] ?? null) ? $rawDay['solar_terms'] : [],
            'deity_name' => $deityName,
            'path' => $deityPath,
            'deity_luck' => $dayDeity['luck'] ?? null,
            'officer_code' => $dayOfficer,
            'officer_id' => $tongshu['day_officer']['id'] ?? null,
            'officer_name_id' => $tongshu['day_officer']['name_id'] ?? null,
            'yi_ids' => $yiIds,
            'ji_ids' => $jiIds,
            'yi_raw' => array_values($tongshu['yi']['raw_zh'] ?? []),
            'ji_raw' => array_values($tongshu['ji']['raw_zh'] ?? []),
            'yi_flags' => [
                'no_entries' => (bool)($tongshu['yi']['no_entries'] ?? false),
                'avoid_all_major_activities' => (bool)($tongshu['yi']['avoid_all_major_activities'] ?? false),
                'avoid_other_activities' => (bool)($tongshu['yi']['avoid_other_activities'] ?? false),
            ],
            'ji_flags' => [
                'no_entries' => (bool)($tongshu['ji']['no_entries'] ?? false),
                'avoid_all_major_activities' => (bool)($tongshu['ji']['avoid_all_major_activities'] ?? false),
                'avoid_other_activities' => (bool)($tongshu['ji']['avoid_other_activities'] ?? false),
            ],
            'forbid_all' => $forbidAll,
            'month_branch' => $monthBranch,
            'year_branches' => $yearBranches,
            'month_method_id' => 'tongshu_jie_calendar_date_v1',
            'year_method_id' => 'bazi_year_segments_any_clash_v1',
            'month_method_approved' => $this->methodsApproved,
            'year_method_approved' => $this->methodsApproved,
            'pengzu_taboos' => $tongshu['pengzu_taboos_zh'] ?? [],
            'wealth_direction' => $tongshu['directions']['wealth'] ?? [],
            'directions' => is_array($tongshu['directions'] ?? null) ? $tongshu['directions'] : [],
            'auspicious_spirits' => array_values($tongshu['auspicious_spirits_zh'] ?? []),
            'inauspicious_spirits' => array_values($tongshu['inauspicious_spirits_zh'] ?? []),
            'clash' => is_array($tongshu['clash'] ?? null) ? $tongshu['clash'] : [],
            'sha_direction' => $tongshu['sha_direction'] ?? null,
            'fetal_spirit_position' => $tongshu['fetal_spirit_position_zh'] ?? null,
            'mansion_28' => is_array($tongshu['mansion_28'] ?? null) ? $tongshu['mansion_28'] : [],
            'xun_kong' => is_array($tongshu['xun_kong'] ?? null) ? $tongshu['xun_kong'] : [],
            'month_ganzhi_by_jie_date' => $tongshu['month_ganzhi_by_jie_date'] ?? null,
        ];
    }
}
