<?php

declare(strict_types=1);

namespace App\RuleEngine;

final class SharedGateEvaluator
{
    /** @return array<string, mixed> */
    public function evaluate(array $profile, array $day): array
    {
        $natalPillar = is_string($profile['natal_day_pillar'] ?? null) ? $profile['natal_day_pillar'] : '';
        $validNatalPillar = isset(RuleEvaluator::getPillars()[$natalPillar]);
        $natalStem = $validNatalPillar ? mb_substr($natalPillar, 0, 1) : null;
        $natalBranch = $validNatalPillar ? mb_substr($natalPillar, 1, 1) : null;
        $dayStem = $day['day_stem'] ?? null;
        $dayBranch = $day['day_branch'] ?? null;
        $this->logExtraElements('ji_shen', $profile['ji_shen'] ?? null);
        $this->logExtraElements('yong_shen', $profile['yong_shen'] ?? null);
        $ji = $this->firstElement($profile['ji_shen'] ?? $profile['ji_element'] ?? null);
        $yong = $this->firstElement($profile['yong_shen'] ?? $profile['yong_element'] ?? null);

        $s1 = (!$dayStem || !$natalStem || !in_array($dayStem, RuleEvaluator::STEMS, true))
            ? 'UNKNOWN'
            : ((RuleEvaluator::STEM_CLASH[$dayStem] ?? null) === $natalStem ? 'FAIL' : 'PASS');

        $dayStemElement = $dayStem ? (RuleEvaluator::STEM_ELEMENTS[$dayStem] ?? null) : null;
        $dayBranchElement = $dayBranch ? (RuleEvaluator::BRANCH_ELEMENTS[$dayBranch] ?? null) : null;
        $s2 = (!$dayStemElement || !$ji) ? 'UNKNOWN' : ($dayStemElement === $ji ? 'FAIL' : 'PASS');

        $monthBranch = $day['solar_month_branch'] ?? null;
        $yearBranch = $day['bazi_year_branch'] ?? null;
        if (!$dayBranch || !$monthBranch || !$yearBranch || !isset(RuleEvaluator::CLASH[$dayBranch])) {
            $s3 = 'UNKNOWN';
        } else {
            $opposite = RuleEvaluator::CLASH[$dayBranch];
            $s3 = ($opposite === $monthBranch || $opposite === $yearBranch) ? 'FAIL' : 'PASS';
        }

        $s4 = !is_array($day['solar_terms'] ?? null) ? 'UNKNOWN' : (($day['solar_terms'] ?? []) === [] ? 'PASS' : 'WARN');
        $stemMatch = $dayStemElement !== null && $yong !== null ? $dayStemElement === $yong : null;
        $branchMatch = $dayBranchElement !== null && $yong !== null ? $dayBranchElement === $yong : null;
        $tianYiStems = $day['tian_yi_stems'] ?? null;
        $s6 = !is_array($tianYiStems) || !$natalStem ? 'UNKNOWN' : (in_array($natalStem, $tianYiStems, true) ? 'PASS' : 'FAIL');
        $spirits = $day['auspicious_spirits'] ?? null;
        $s7 = !is_array($spirits) || !isset($day['day_path'])
            ? 'UNKNOWN'
            : (in_array('天医', $spirits, true) && $day['day_path'] === 'yellow' ? 'PASS' : 'FAIL');

        return [
            'S1' => $s1,
            'S2' => $s2,
            'S3' => $s3,
            'S4' => $s4,
            'S5' => ($stemMatch === null || $branchMatch === null) ? 'UNKNOWN' : (($stemMatch || $branchMatch) ? 'PASS' : 'FAIL'),
            'S5.stem_match' => $stemMatch,
            'S5.branch_match' => $branchMatch,
            'S6' => $s6,
            'S7' => $s7,
            '_natal_stem' => $natalStem,
            '_natal_branch' => $natalBranch,
            '_yong_element' => $yong,
            '_ji_element' => $ji,
        ];
    }

    private function firstElement(mixed $value): ?string
    {
        if (is_array($value)) {
            $value = $value[0] ?? null;
        }
        return is_string($value) && in_array($value, RuleEvaluator::ELEMENTS, true) ? $value : null;
    }

    private function logExtraElements(string $field, mixed $value): void
    {
        if (is_array($value) && count($value) > 1) {
            error_log("SharedGateEvaluator {$field} contains multiple elements; only the first is used.");
        }
    }
}
