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
        if (!is_array($data) || !is_string($data['month'] ?? null) || !is_array($data['days'] ?? null)
            || !array_is_list($data['days']) || preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $data['month']) !== 1) {
            throw new RuntimeException("Format berkas kalender tidak sesuai schema upstream: {$filePath}");
        }

        $monthStr = $data['month'];
        $days = [];
        $expectedDate = new \DateTimeImmutable($monthStr . '-01');
        $expectedDayCount = (int)$expectedDate->format('t');
        if (count($data['days']) !== $expectedDayCount) {
            throw new RuntimeException("Jumlah tanggal kalender tidak lengkap: {$monthStr}");
        }

        foreach ($data['days'] as $rawDay) {
            if (!is_array($rawDay) || ($rawDay['date'] ?? null) !== $expectedDate->format('Y-m-d')) {
                throw new RuntimeException("Urutan atau identitas tanggal kalender tidak sah: {$monthStr}");
            }
            $days[] = $this->normalizeDay($rawDay);
            $expectedDate = $expectedDate->modify('+1 day');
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
        [$sourceMissing, $sourceInvalid] = $this->sourceQuality($rawDay);
        $date = $rawDay['date'] ?? '';
        $pillars = is_array($rawDay['pillars'] ?? null) ? $rawDay['pillars'] : [];
        $tongshu = is_array($rawDay['tongshu'] ?? null) ? $rawDay['tongshu'] : [];

        $dayPillar = $pillars['day']['ganzhi'] ?? '';
        $dayOfficer = $tongshu['day_officer']['hanzi'] ?? null;
        $dayDeity = $tongshu['day_deity'] ?? [];
        $deityName = $dayDeity['name_zh'] ?? null;
        $deityPath = $dayDeity['path'] ?? null;

        // Ekstraksi aktivitas Yi dan Ji dengan pembersihan prefix 'activity_'
        $cleanActivityIds = function (mixed $items): ?array {
            if (!is_array($items)) {
                return null;
            }
            $cleaned = [];
            foreach ($items as $item) {
                if (!is_string($item)) {
                    return null;
                }
                $idStr = $item;
                $cleaned[] = str_replace('activity_', '', $idStr);
            }
            return array_values(array_unique($cleaned));
        };

        $yiItems = $tongshu['yi']['items'] ?? null;
        $jiItems = $tongshu['ji']['items'] ?? null;
        $yiIds = $cleanActivityIds($yiItems);
        $jiIds = $cleanActivityIds($jiItems);

        $hasYiForbidFlag = isset($tongshu['yi'])
            && is_array($tongshu['yi'])
            && array_key_exists('avoid_all_major_activities', $tongshu['yi'])
            && is_bool($tongshu['yi']['avoid_all_major_activities']);
        $hasJiForbidFlag = isset($tongshu['ji'])
            && is_array($tongshu['ji'])
            && array_key_exists('avoid_all_major_activities', $tongshu['ji'])
            && is_bool($tongshu['ji']['avoid_all_major_activities']);
        $forbidAll = $hasYiForbidFlag && $hasJiForbidFlag
            ? ($tongshu['yi']['avoid_all_major_activities'] || $tongshu['ji']['avoid_all_major_activities'])
            : null;

        // Candidate month branch dari month_ganzhi_by_jie_date (karakter kedua)
        $monthGanzhi = is_string($tongshu['month_ganzhi_by_jie_date'] ?? null) ? $tongshu['month_ganzhi_by_jie_date'] : '';
        $monthBranch = mb_strlen($monthGanzhi) >= 2 ? mb_substr($monthGanzhi, 1, 1) : '';

        // Candidate year branches dari segmen tahun
        $segments = is_array($pillars['year_month_segments'] ?? null) ? $pillars['year_month_segments'] : [];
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
            '_source_missing_fields' => $sourceMissing,
            '_source_invalid_fields' => $sourceInvalid,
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
            'solar_terms' => array_key_exists('solar_terms', $rawDay) && is_array($rawDay['solar_terms'])
                ? $rawDay['solar_terms']
                : null,
            'deity_name' => $deityName,
            'path' => $deityPath,
            'deity_luck' => $dayDeity['luck'] ?? null,
            'officer_code' => $dayOfficer,
            'officer_id' => $tongshu['day_officer']['id'] ?? null,
            'officer_name_id' => $tongshu['day_officer']['name_id'] ?? null,
            'yi_ids' => $yiIds,
            'ji_ids' => $jiIds,
            'yi_raw' => isset($tongshu['yi']['raw_zh']) && is_array($tongshu['yi']['raw_zh'])
                ? array_values($tongshu['yi']['raw_zh'])
                : null,
            'ji_raw' => isset($tongshu['ji']['raw_zh']) && is_array($tongshu['ji']['raw_zh'])
                ? array_values($tongshu['ji']['raw_zh'])
                : null,
            'yi_flags' => [
                'no_entries' => isset($tongshu['yi']['no_entries']) && is_bool($tongshu['yi']['no_entries']) ? $tongshu['yi']['no_entries'] : null,
                'avoid_all_major_activities' => $hasYiForbidFlag ? $tongshu['yi']['avoid_all_major_activities'] : null,
                'avoid_other_activities' => isset($tongshu['yi']['avoid_other_activities']) && is_bool($tongshu['yi']['avoid_other_activities']) ? $tongshu['yi']['avoid_other_activities'] : null,
            ],
            'ji_flags' => [
                'no_entries' => isset($tongshu['ji']['no_entries']) && is_bool($tongshu['ji']['no_entries']) ? $tongshu['ji']['no_entries'] : null,
                'avoid_all_major_activities' => $hasJiForbidFlag ? $tongshu['ji']['avoid_all_major_activities'] : null,
                'avoid_other_activities' => isset($tongshu['ji']['avoid_other_activities']) && is_bool($tongshu['ji']['avoid_other_activities']) ? $tongshu['ji']['avoid_other_activities'] : null,
            ],
            'forbid_all' => $forbidAll,
            'month_branch' => $monthBranch,
            'year_branches' => $yearBranches,
            'month_method_id' => 'tongshu_jie_calendar_date_v1',
            'year_method_id' => 'bazi_year_segments_any_clash_v1',
            'month_method_approved' => $this->methodsApproved,
            'year_method_approved' => $this->methodsApproved,
            'pengzu_taboos' => $tongshu['pengzu_taboos_zh'] ?? null,
            'wealth_direction' => $tongshu['directions']['wealth'] ?? [],
            'directions' => is_array($tongshu['directions'] ?? null) ? $tongshu['directions'] : [],
            'auspicious_spirits' => array_key_exists('auspicious_spirits_zh', $tongshu) && is_array($tongshu['auspicious_spirits_zh'])
                ? array_values($tongshu['auspicious_spirits_zh'])
                : null,
            'inauspicious_spirits' => array_key_exists('inauspicious_spirits_zh', $tongshu) && is_array($tongshu['inauspicious_spirits_zh'])
                ? array_values($tongshu['inauspicious_spirits_zh'])
                : null,
            'clash' => is_array($tongshu['clash'] ?? null) ? $tongshu['clash'] : [],
            'sha_direction' => $tongshu['sha_direction'] ?? null,
            'fetal_spirit_position' => $tongshu['fetal_spirit_position_zh'] ?? null,
            'mansion_28' => is_array($tongshu['mansion_28'] ?? null) ? $tongshu['mansion_28'] : [],
            'xun_kong' => is_array($tongshu['xun_kong'] ?? null) ? $tongshu['xun_kong'] : [],
            'month_ganzhi_by_jie_date' => $tongshu['month_ganzhi_by_jie_date'] ?? null,
        ];
    }

    /** Preserve source errors before any adapter defaults can hide them. */
    private function sourceQuality(array $rawDay): array
    {
        $types = [
            'date' => 'string', 'pillars.day.ganzhi' => 'string',
            'pillars.day.stem.hanzi' => 'string', 'pillars.day.branch.hanzi' => 'string',
            'pillars.solar_month_at_noon.branch.hanzi' => 'string',
            'pillars.bazi_year_at_noon.branch.hanzi' => 'string',
            'tongshu.day_officer.hanzi' => 'string', 'tongshu.day_deity.name_zh' => 'string',
            'tongshu.day_deity.path' => 'string', 'tongshu.month_ganzhi_by_jie_date' => 'string',
            'tongshu.yi.items' => 'strings', 'tongshu.ji.items' => 'strings',
            'tongshu.yi.raw_zh' => 'strings', 'tongshu.ji.raw_zh' => 'strings',
            'tongshu.yi.avoid_all_major_activities' => 'bool',
            'tongshu.ji.avoid_all_major_activities' => 'bool',
            'tongshu.yi.no_entries' => 'bool', 'tongshu.ji.no_entries' => 'bool',
            'tongshu.yi.avoid_other_activities' => 'bool', 'tongshu.ji.avoid_other_activities' => 'bool',
            'tongshu.auspicious_spirits_zh' => 'strings', 'tongshu.inauspicious_spirits_zh' => 'strings',
            'tongshu.pengzu_taboos_zh' => 'strings', 'tongshu.xun_kong.empty_branches' => 'strings',
            'tongshu.mansion_28.luck_zh' => 'string', 'solar_terms' => 'list',
            'tian_yi_gui_ren.eligible_natal_day_stems' => 'strings',
        ];
        $missing = [];
        $invalid = [];
        foreach ($types as $path => $type) {
            $value = $rawDay;
            foreach (explode('.', $path) as $key) {
                if (!is_array($value) || !array_key_exists($key, $value) || $value[$key] === null) {
                    $missing[] = $path;
                    continue 2;
                }
                $value = $value[$key];
            }
            $valid = match ($type) {
                'string' => is_string($value) && trim($value) !== '',
                'bool' => is_bool($value),
                'list' => is_array($value) && array_is_list($value),
                'strings' => is_array($value) && array_is_list($value)
                    && array_filter($value, static fn($item): bool => !is_string($item) || trim($item) === '') === [],
            };
            if (!$valid) $invalid[] = $path;
        }
        foreach (['yi', 'ji'] as $kind) {
            $entry = $rawDay['tongshu'][$kind] ?? null;
            if (!is_array($entry) || !is_array($entry['items'] ?? null) || !is_array($entry['raw_zh'] ?? null)) continue;
            $activities = array_filter($entry['raw_zh'], static fn($word): bool => !in_array($word, ['无', '诸事不宜', '馀事勿取', '余事勿取'], true));
            if (count($activities) !== count($entry['items'])) $invalid[] = 'tongshu.' . $kind . '.activity_alignment';
            foreach (['诸事不宜' => 'avoid_all_major_activities', '馀事勿取' => 'avoid_other_activities', '余事勿取' => 'avoid_other_activities', '无' => 'no_entries'] as $word => $flag) {
                if (in_array($word, $entry['raw_zh'], true) && ($entry[$flag] ?? null) !== true) {
                    $invalid[] = 'tongshu.' . $kind . '.' . $flag;
                }
            }
            if (($entry['avoid_other_activities'] ?? null) === true
                && !in_array('馀事勿取', $entry['raw_zh'], true)
                && !in_array('余事勿取', $entry['raw_zh'], true)) {
                $invalid[] = 'tongshu.' . $kind . '.avoid_other_activities';
            }
        }
        return [array_values(array_unique($missing)), array_values(array_unique($invalid))];
    }
}
