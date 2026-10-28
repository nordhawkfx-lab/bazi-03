<?php

declare(strict_types=1);

namespace App\RuleEngine;

/**
 * Membentuk kontrak data hari kanonis untuk seluruh rule aktivitas.
 * Adapter kalender lama tetap didukung agar migrasi tidak memutus mode existing.
 */
final class DayNormalizer
{
    /** @return array<string, mixed> */
    public function normalize(array $day): array
    {
        $pillar = is_string($day['day_pillar'] ?? null) ? $day['day_pillar'] : '';
        $dayDetail = is_array($day['day_pillar_detail'] ?? null) ? $day['day_pillar_detail'] : [];
        $solarMonth = is_array($day['solar_month_pillar'] ?? null) ? $day['solar_month_pillar'] : [];
        $baziYear = is_array($day['bazi_year_pillar'] ?? null) ? $day['bazi_year_pillar'] : [];
        $tianYi = is_array($day['tian_yi_gui_ren'] ?? null) ? $day['tian_yi_gui_ren'] : [];
        $yiFlags = is_array($day['yi_flags'] ?? null) ? $day['yi_flags'] : [];
        $jiFlags = is_array($day['ji_flags'] ?? null) ? $day['ji_flags'] : [];
        $yiAvoidOther = $yiFlags['avoid_other_activities'] ?? null;
        $jiAvoidOther = $jiFlags['avoid_other_activities'] ?? null;

        $normalized = [
            'date' => $day['calendar_date'] ?? null,
            'day_stem' => $dayDetail['stem']['hanzi'] ?? (mb_strlen($pillar) >= 1 ? mb_substr($pillar, 0, 1) : null),
            'day_branch' => $dayDetail['branch']['hanzi'] ?? (mb_strlen($pillar) >= 2 ? mb_substr($pillar, 1, 1) : null),
            'day_pillar' => $pillar !== '' ? $pillar : null,
            'day_officer' => $day['officer_code'] ?? null,
            'day_path' => $day['path'] ?? null,
            'day_deity' => $day['deity_name'] ?? null,
            'yi_ids' => $this->activityIds($day['yi_ids'] ?? null),
            'ji_ids' => $this->activityIds($day['ji_ids'] ?? null),
            'auspicious_spirits' => $this->stringList($day['auspicious_spirits'] ?? null),
            'inauspicious_spirits' => $this->stringList($day['inauspicious_spirits'] ?? null),
            'clash_branch' => $day['clash']['branch'] ?? null,
            'sha_direction' => $day['sha_direction'] ?? null,
            'pengzu_taboos' => $this->stringList($day['pengzu_taboos'] ?? null),
            'fetal_spirit' => $day['fetal_spirit_position'] ?? null,
            'xun_kong_empty' => $this->stringList($day['xun_kong']['empty_branches'] ?? null),
            'mansion_luck' => $day['mansion_28']['luck_zh'] ?? null,
            'solar_terms' => is_array($day['solar_terms'] ?? null) ? $day['solar_terms'] : null,
            'solar_month_branch' => $solarMonth['branch']['hanzi'] ?? $day['month_branch'] ?? null,
            'bazi_year_branch' => $baziYear['branch']['hanzi'] ?? ($day['year_branches'][0] ?? null),
            'tian_yi_stems' => $this->stringList($tianYi['eligible_natal_day_stems'] ?? null),
            'forbid_all' => array_key_exists('forbid_all', $day) ? $day['forbid_all'] : null,
            'restrict_to_yi' => is_bool($yiAvoidOther) && is_bool($jiAvoidOther)
                ? ($yiAvoidOther || $jiAvoidOther)
                : null,
        ];

        $invalid = array_map(static fn(string $field): string => 'source.' . $field, $day['_source_invalid_fields'] ?? []);
        if (isset($day['day_pillar']) && !is_string($day['day_pillar'])) $invalid[] = 'day_pillar';
        foreach (['yi_ids', 'ji_ids', 'auspicious_spirits', 'inauspicious_spirits', 'pengzu_taboos'] as $listField) {
            if (array_key_exists($listField, $day) && $day[$listField] !== null && $normalized[$listField] === null) {
                $invalid[] = $listField;
            }
        }
        if (isset($day['xun_kong']) && is_array($day['xun_kong'])
            && array_key_exists('empty_branches', $day['xun_kong'])
            && $day['xun_kong']['empty_branches'] !== null
            && $normalized['xun_kong_empty'] === null
        ) {
            $invalid[] = 'xun_kong_empty';
        }
        $validateEnum = static function (string $field, array $allowed) use (&$normalized, &$invalid): void {
            if ($normalized[$field] !== null && !in_array($normalized[$field], $allowed, true)) {
                $invalid[] = $field;
                $normalized[$field] = null;
            }
        };
        $validateList = static function (string $field, array $allowed) use (&$normalized, &$invalid): void {
            if ($normalized[$field] !== null && array_diff($normalized[$field], $allowed) !== []) {
                $invalid[] = $field;
                $normalized[$field] = null;
            }
        };

        $validateEnum('day_stem', RuleEvaluator::STEMS);
        $validateEnum('day_branch', RuleEvaluator::BRANCHES);
        $validateEnum('day_officer', RuleEvaluator::OFFICERS);
        $validateEnum('day_path', ['yellow', 'black']);
        $validateEnum('day_deity', array_keys(RuleEvaluator::DEITIES));
        $validateEnum('solar_month_branch', RuleEvaluator::BRANCHES);
        $validateEnum('bazi_year_branch', RuleEvaluator::BRANCHES);
        $validateList('tian_yi_stems', RuleEvaluator::STEMS);
        if ($normalized['day_pillar'] !== null && !isset(RuleEvaluator::getPillars()[$normalized['day_pillar']])) {
            $invalid[] = 'day_pillar';
            $normalized['day_pillar'] = null;
        }
        if ($normalized['day_pillar'] !== null
            && $normalized['day_stem'] !== null
            && $normalized['day_branch'] !== null
            && $normalized['day_pillar'] !== $normalized['day_stem'] . $normalized['day_branch']
        ) {
            $invalid[] = 'day_pillar_detail';
            $normalized['day_stem'] = null;
            $normalized['day_branch'] = null;
        }
        if ($normalized['date'] !== null && (!is_string($normalized['date'])
            || preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $normalized['date'], $dateParts) !== 1
            || !checkdate((int)$dateParts[2], (int)$dateParts[3], (int)$dateParts[1]))) {
            $invalid[] = 'date';
            $normalized['date'] = null;
        }
        foreach (['yi_ids', 'ji_ids'] as $activityField) {
            if ($normalized[$activityField] !== null && array_filter(
                $normalized[$activityField],
                fn(string $id): bool => !$this->isKnownActivityId($id)
            ) !== []) {
                $invalid[] = $activityField;
                $normalized[$activityField] = null;
            }
        }
        if ($normalized['forbid_all'] !== null && !is_bool($normalized['forbid_all'])) {
            $invalid[] = 'forbid_all';
            $normalized['forbid_all'] = null;
        }
        foreach (['yi' => $yiAvoidOther, 'ji' => $jiAvoidOther] as $kind => $flag) {
            if ($flag !== null && !is_bool($flag)) $invalid[] = $kind . '_avoid_other_activities';
        }
        if ($normalized['sha_direction'] !== null && !in_array($normalized['sha_direction'], ['north', 'south', 'east', 'west'], true)) {
            $invalid[] = 'sha_direction';
            $normalized['sha_direction'] = null;
        }
        if ($normalized['mansion_luck'] !== null && !in_array($normalized['mansion_luck'], ['吉', '凶'], true)) {
            $invalid[] = 'mansion_luck';
            $normalized['mansion_luck'] = null;
        }
        if ($normalized['clash_branch'] !== null && !in_array($normalized['clash_branch'], RuleEvaluator::BRANCHES, true)) {
            $invalid[] = 'clash_branch';
            $normalized['clash_branch'] = null;
        }
        if ($normalized['xun_kong_empty'] !== null && array_diff($normalized['xun_kong_empty'], RuleEvaluator::BRANCHES) !== []) {
            $invalid[] = 'xun_kong_empty';
            $normalized['xun_kong_empty'] = null;
        }
        if (is_array($normalized['yi_ids']) && is_array($normalized['ji_ids'])
            && array_intersect($normalized['yi_ids'], $normalized['ji_ids']) !== []
        ) {
            $invalid[] = 'yi_ji_conflict';
        }
        if ($normalized['day_deity'] !== null && $normalized['day_path'] !== null
            && (RuleEvaluator::DEITIES[$normalized['day_deity']] ?? null) !== $normalized['day_path']
        ) {
            $invalid[] = 'day_deity_path_conflict';
        }
        if ($normalized['solar_terms'] !== null && (!array_is_list($normalized['solar_terms'])
            || array_filter($normalized['solar_terms'], static fn($term): bool => !is_array($term)) !== [])) {
            $invalid[] = 'solar_terms';
            $normalized['solar_terms'] = null;
        }

        $required = [
            'date', 'day_stem', 'day_branch', 'day_pillar', 'day_officer', 'day_path',
            'day_deity', 'yi_ids', 'ji_ids', 'auspicious_spirits', 'inauspicious_spirits',
            'solar_terms', 'solar_month_branch', 'bazi_year_branch', 'tian_yi_stems', 'forbid_all',
            'restrict_to_yi',
            'pengzu_taboos', 'xun_kong_empty', 'mansion_luck',
        ];
        $missing = array_map(static fn(string $field): string => 'source.' . $field, $day['_source_missing_fields'] ?? []);
        foreach ($required as $field) {
            if ($normalized[$field] === null || $normalized[$field] === '') {
                $missing[] = $field;
            }
        }
        $normalized['_missing_fields'] = $missing;
        $normalized['_invalid_fields'] = array_values(array_unique($invalid));
        if ($missing !== []) {
            error_log('DayNormalizer missing required fields for ' . ($normalized['date'] ?? 'unknown-date') . ': ' . implode(', ', $missing));
        }
        if ($invalid !== []) {
            error_log('DayNormalizer invalid fields for ' . ($normalized['date'] ?? 'unknown-date') . ': ' . implode(', ', array_unique($invalid)));
        }

        return $normalized;
    }

    /** @return string[]|null */
    private function activityIds(mixed $value): ?array
    {
        if (!is_array($value) || !array_is_list($value)) {
            return null;
        }
        if (array_filter($value, static fn(mixed $id): bool => !is_string($id)) !== []) {
            return null;
        }
        return array_values(array_unique(array_map(
            static fn(mixed $id): string => str_starts_with((string)$id, 'activity_') ? (string)$id : 'activity_' . (string)$id,
            $value
        )));
    }

    /** @return string[]|null */
    private function stringList(mixed $value): ?array
    {
        if (!is_array($value) || !array_is_list($value)) {
            return null;
        }
        if (array_filter($value, static fn(mixed $item): bool => !is_string($item) || trim($item) === '') !== []) {
            return null;
        }
        return array_values($value);
    }

    private function isKnownActivityId(string $id): bool
    {
        if (preg_match('/^activity_(\d{3})$/', $id, $matches) !== 1) {
            return false;
        }
        $number = (int)$matches[1];
        return $number >= 1 && $number <= 112 && !in_array($number, [61, 96, 111], true);
    }
}
