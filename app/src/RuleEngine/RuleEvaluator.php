<?php

declare(strict_types=1);

namespace App\RuleEngine;

use DateTimeImmutable;
use DateTimeZone;

/**
 * RuleEvaluator - evaluator legacy deterministik dengan kontrak fixture v0.6.
 * Mengimplementasikan 4 Gate Bisnis, General Status (Beramal), Tier Sekunder (Nullable),
 * dan horizon akses 3 bulan. Evaluator aktivitas aktif memakai rule engine v2.3.0.
 */
final class RuleEvaluator
{
    public const STEMS = ['甲', '乙', '丙', '丁', '戊', '己', '庚', '辛', '壬', '癸'];
    public const BRANCHES = ['子', '丑', '寅', '卯', '辰', '巳', '午', '未', '申', '酉', '戌', '亥'];

    public const STEM_ELEMENTS = [
        '甲' => 'wood', '乙' => 'wood',
        '丙' => 'fire', '丁' => 'fire',
        '戊' => 'earth', '己' => 'earth',
        '庚' => 'metal', '辛' => 'metal',
        '壬' => 'water', '癸' => 'water',
    ];

    public const BRANCH_ELEMENTS = [
        '子' => 'water', '丑' => 'earth', '寅' => 'wood', '卯' => 'wood',
        '辰' => 'earth', '巳' => 'fire', '午' => 'fire', '未' => 'earth',
        '申' => 'metal', '酉' => 'metal', '戌' => 'earth', '亥' => 'water',
    ];

    public const CLASH = [
        '子' => '午', '丑' => '未', '寅' => '申', '卯' => '酉', '辰' => '戌', '巳' => '亥',
        '午' => '子', '未' => '丑', '申' => '寅', '酉' => '卯', '戌' => '辰', '亥' => '巳',
    ];

    public const STEM_CLASH = [
        '甲' => '庚', '庚' => '甲',
        '乙' => '辛', '辛' => '乙',
        '丙' => '壬', '壬' => '丙',
        '丁' => '癸', '癸' => '丁',
    ];

    public const NOBLES = [
        '甲' => ['丑', '未'], '戊' => ['丑', '未'], '庚' => ['丑', '未'],
        '乙' => ['子', '申'], '己' => ['子', '申'],
        '丙' => ['亥', '酉'], '丁' => ['亥', '酉'],
        '辛' => ['寅', '午'],
        '壬' => ['卯', '巳'], '癸' => ['卯', '巳'],
    ];

    public const YUEDE = [
        '寅' => '丙', '午' => '丙', '戌' => '丙',
        '申' => '壬', '子' => '壬', '辰' => '壬',
        '亥' => '甲', '卯' => '甲', '未' => '甲',
        '巳' => '庚', '酉' => '庚', '丑' => '庚',
    ];

    public const DEITIES = [
        '青龙' => 'yellow', '明堂' => 'yellow', '金匮' => 'yellow',
        '天德' => 'yellow', '玉堂' => 'yellow', '司命' => 'yellow',
        '天刑' => 'black', '朱雀' => 'black', '白虎' => 'black',
        '天牢' => 'black', '玄武' => 'black', '勾陈' => 'black',
    ];

    public const OFFICERS = ['建', '除', '满', '平', '定', '执', '破', '危', '成', '收', '开', '闭'];
    public const ELEMENTS = ['wood', 'fire', 'earth', 'metal', 'water'];

    /** @var array<string, bool> */
    private static array $pillars = [];

    public static function getPillars(): array
    {
        if (empty(self::$pillars)) {
            for ($i = 0; $i < 60; $i++) {
                $p = self::STEMS[$i % 10] . self::BRANCHES[$i % 12];
                self::$pillars[$p] = true;
            }
        }
        return self::$pillars;
    }

    /**
     * Evaluasi deterministik murni terhadap proyeksi vektor profil dan hari.
     *
     * @param array $input Berisi 'profile' dan 'day'
     * @return array Hasil evaluasi lengkap (general_status, business_eligibility, business_quality_tier, gate_results, reason_codes, validation_errors)
     */
    public function evaluate(array $input): array
    {
        $pillars = self::getPillars();
        $p = $input['profile'] ?? [];
        $d = $input['day'] ?? [];

        $shared = [];

        if (($p['verified'] ?? null) !== true) {
            $shared[] = 'PROFILE_INVALID';
        }

        $natalDayPillar = $p['natal_day_pillar'] ?? null;
        if ($natalDayPillar === null) {
            $shared[] = 'DATA_MISSING:natal_day_pillar';
        } elseif (!isset($pillars[$natalDayPillar])) {
            $shared[] = 'DATA_INVALID:natal_day_pillar';
        }

        foreach (['ji_element', 'yong_element'] as $k) {
            if (!isset($p[$k]) || $p[$k] === null) {
                $shared[] = 'DATA_MISSING:' . $k;
            } elseif (!in_array($p[$k], self::ELEMENTS, true)) {
                $shared[] = 'DATA_INVALID:' . $k;
            }
        }

        if (
            isset($p['ji_element'], $p['yong_element'])
            && $p['ji_element'] === $p['yong_element']
            && in_array($p['ji_element'], self::ELEMENTS, true)
        ) {
            $shared[] = 'PROFILE_INVALID:YONG_EQUALS_JI';
        }

        $dayPillar = $d['day_pillar'] ?? null;
        if ($dayPillar === null) {
            $shared[] = 'DATA_MISSING:day_pillar';
        } elseif (!isset($pillars[$dayPillar])) {
            $shared[] = 'DATA_INVALID:day_pillar';
        }

        $generalErrors = $shared;
        $businessErrors = $shared;

        $checkPathAndDeity = function (array &$errs) use ($d) {
            $path = $d['path'] ?? null;
            if ($path === null) {
                $errs[] = 'DATA_MISSING:path';
            } elseif (!in_array($path, ['yellow', 'black'], true)) {
                $errs[] = 'DATA_INVALID:path';
            }

            $deityName = $d['deity_name'] ?? null;
            if ($deityName !== null) {
                if (!isset(self::DEITIES[$deityName])) {
                    $errs[] = 'DATA_INVALID:deity_name';
                }
            }

            if (
                is_string($deityName)
                && isset(self::DEITIES[$deityName])
                && in_array($path, ['yellow', 'black'], true)
                && self::DEITIES[$deityName] !== $path
            ) {
                $errs[] = 'DATA_INVALID:DEITY_PATH';
            }
        };

        $checkPathAndDeity($generalErrors);
        $checkPathAndDeity($businessErrors);

        if (($d['deity_name'] ?? null) === null) {
            $businessErrors[] = 'DATA_MISSING:deity_name';
        }

        foreach (['yi_ids', 'ji_ids'] as $k) {
            if (!isset($d[$k]) || $d[$k] === null) {
                $businessErrors[] = 'DATA_MISSING:' . $k;
            } else {
                $val = $d[$k];
                if (
                    !is_array($val)
                    || count($val) !== count(array_unique($val))
                    || array_filter($val, fn($x) => !is_string($x)) !== []
                ) {
                    $businessErrors[] = 'DATA_INVALID:' . $k;
                }
            }
        }

        if (!array_key_exists('forbid_all', $d) || $d['forbid_all'] === null) {
            $businessErrors[] = 'DATA_MISSING:forbid_all';
        } elseif (!is_bool($d['forbid_all'])) {
            $businessErrors[] = 'DATA_INVALID:forbid_all';
        }

        $officerCode = $d['officer_code'] ?? null;
        if ($officerCode === null) {
            $businessErrors[] = 'DATA_MISSING:officer_code';
        } elseif (!in_array($officerCode, self::OFFICERS, true)) {
            $businessErrors[] = 'DATA_INVALID:officer_code';
        }

        $monthBranch = $d['month_branch'] ?? null;
        if ($monthBranch === null) {
            $businessErrors[] = 'DATA_MISSING:month_branch';
        } elseif (!in_array($monthBranch, self::BRANCHES, true)) {
            $businessErrors[] = 'DATA_INVALID:month_branch';
        }

        $yearBranches = $d['year_branches'] ?? null;
        if ($yearBranches === null) {
            $businessErrors[] = 'DATA_MISSING:year_branches';
        } else {
            if (
                !is_array($yearBranches)
                || count($yearBranches) < 1
                || count($yearBranches) > 2
                || count($yearBranches) !== count(array_unique($yearBranches))
                || array_filter($yearBranches, fn($b) => !in_array($b, self::BRANCHES, true)) !== []
            ) {
                $businessErrors[] = 'DATA_INVALID:year_branches';
            }
        }

        foreach (['month_method_approved', 'year_method_approved'] as $k) {
            if (!isset($d[$k]) || $d[$k] !== true) {
                $businessErrors[] = 'DATA_INVALID:' . $k;
            }
        }

        if (($d['month_method_id'] ?? null) !== 'tongshu_jie_calendar_date_v1') {
            $businessErrors[] = 'DATA_INVALID:month_method_id';
        }
        if (($d['year_method_id'] ?? null) !== 'bazi_year_segments_any_clash_v1') {
            $businessErrors[] = 'DATA_INVALID:year_method_id';
        }

        $yi = $d['yi_ids'] ?? [];
        $ji = $d['ji_ids'] ?? [];
        if (
            is_array($yi) && is_array($ji)
            && array_filter(array_merge($yi, $ji), fn($x) => !is_string($x)) === []
        ) {
            if (array_intersect($yi, $ji) !== []) {
                $businessErrors[] = 'DATA_CONFLICT:YI_JI';
            }
        }

        if (is_array($yi) && in_array('042', $yi, true) && ($d['forbid_all'] ?? false) === true) {
            $businessErrors[] = 'DATA_CONFLICT:OPENING_PROHIBITED';
        }

        $gates = ['G1' => 'UNKNOWN', 'G2' => 'UNKNOWN', 'G3' => 'UNKNOWN', 'G4' => 'UNKNOWN'];
        $reasons = [];
        $sharedValid = empty($shared);

        $clash = false;
        $isJi = false;
        $yong = false;
        $noble = false;
        $stem = '';
        $branch = '';

        if ($sharedValid) {
            $stem = mb_substr($dayPillar, 0, 1);
            $branch = mb_substr($dayPillar, 1, 1);
            $ns = mb_substr($natalDayPillar, 0, 1);

            $clash = (self::STEM_CLASH[$stem] ?? null) === $ns;
            $isJi = (self::STEM_ELEMENTS[$stem] ?? null) === $p['ji_element'];
            $yong = in_array($p['yong_element'], [self::STEM_ELEMENTS[$stem] ?? '', self::BRANCH_ELEMENTS[$branch] ?? ''], true);
            $noble = in_array($branch, self::NOBLES[$ns] ?? [], true);

            $gates['G1'] = $clash ? 'FAIL' : 'PASS';
            $gates['G2'] = $isJi ? 'FAIL' : 'PASS';

            if ($clash) {
                $reasons[] = 'CLASH_NATAL_DAY_STEM';
            }
            if ($isJi) {
                $reasons[] = 'JI_DAY_STEM';
            }
        }

        if (empty($businessErrors)) {
            $g3 = [];
            if (!in_array('042', $yi, true)) {
                $g3[] = 'OPENING_NOT_IN_YI';
            }
            if (in_array('042', $ji, true)) {
                $g3[] = 'OPENING_IN_JI';
            }
            if ($d['path'] !== 'yellow') {
                $g3[] = 'NOT_YELLOW';
            }
            $gates['G3'] = empty($g3) ? 'PASS' : 'FAIL';
            $reasons = array_merge($reasons, $g3);

            $g4 = [];
            if ($d['officer_code'] === '破') {
                $g4[] = 'PO_DAY';
            }
            if ((self::CLASH[$branch] ?? null) === $d['month_branch']) {
                $g4[] = 'MONTH_BREAK';
            }
            if (in_array(self::CLASH[$branch] ?? null, $d['year_branches'], true)) {
                $g4[] = 'YEAR_BREAK';
            }
            $gates['G4'] = empty($g4) ? 'PASS' : 'FAIL';
            $reasons = array_merge($reasons, $g4);
        }

        $businessEligibility = 'UNKNOWN';
        if (empty($businessErrors)) {
            $businessEligibility = in_array('FAIL', array_values($gates), true) ? 'INELIGIBLE' : 'ELIGIBLE';
        }

        $generalStatus = 'UNKNOWN';
        if (empty($generalErrors)) {
            if ($clash || $isJi) {
                $generalStatus = 'BURUK';
            } elseif ($d['path'] === 'black') {
                $generalStatus = 'NORMAL';
            } elseif ($yong && $noble) {
                $generalStatus = 'SANGAT_BAIK';
            } elseif ($yong || $noble) {
                $generalStatus = 'BAIK';
            } else {
                $generalStatus = 'NORMAL';
            }
        }

        $tier = null;
        if ($businessEligibility === 'ELIGIBLE') {
            if ($yong || $noble) {
                $tier = 'BAGUS_BANGET';
            } elseif ((self::YUEDE[$d['month_branch']] ?? null) === $stem) {
                $tier = 'BAGUS';
            } else {
                $tier = 'BIASA';
            }
        }

        $uniqueReasons = array_values(array_unique($reasons));
        sort($uniqueReasons);

        $uniqueGenErrors = array_values(array_unique($generalErrors));
        sort($uniqueGenErrors);

        $uniqueBizErrors = array_values(array_unique($businessErrors));
        sort($uniqueBizErrors);

        return [
            'general_status' => $generalStatus,
            'business_eligibility' => $businessEligibility,
            'business_quality_tier' => $tier,
            'gate_results' => $gates,
            'reason_codes' => $uniqueReasons,
            'validation_errors' => [
                'general' => $uniqueGenErrors,
                'business' => $uniqueBizErrors,
            ],
        ];
    }

    /**
     * Menghitung jendela horizon akses 3 bulan (Asia/Jakarta).
     *
     * @param string $serverInstant UTC ISO string (e.g. 2026-10-03T10:00:00Z)
     * @return string[] Daftar bulan YYYY-MM
     */
    public static function accessMonths(string $serverInstant): array
    {
        $dt = DateTimeImmutable::createFromFormat(DateTimeImmutable::RFC3339, $serverInstant)
            ?: new DateTimeImmutable($serverInstant);

        $local = $dt->setTimezone(new DateTimeZone('Asia/Jakarta'));
        $year = (int)$local->format('Y');
        $month = (int)$local->format('m');
        $base = $year * 12 + $month - 1;

        $months = [];
        for ($n = $base; $n < $base + 3; $n++) {
            $y = intdiv($n, 12);
            $m = ($n % 12) + 1;
            $months[] = sprintf('%04d-%02d', $y, $m);
        }
        return $months;
    }
}
