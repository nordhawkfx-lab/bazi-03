<?php

declare(strict_types=1);

namespace App\RuleEngine;

use InvalidArgumentException;

/** Evaluator aktivitas dengan hard gate personal yang konsisten lintas mode. */
final class ActivityEvaluator
{
    public function __construct(
        private readonly DayNormalizer $normalizer = new DayNormalizer(),
        private readonly SharedGateEvaluator $sharedEvaluator = new SharedGateEvaluator(),
    ) {
    }

    /** @return array<string, mixed> */
    public function evaluate(string $mode, array $profile, array $legacyDay, string $calendarVersion): array
    {
        $registry = ActivityGatePolicy::registry();
        if ($mode !== 'beramal' && !isset($registry[$mode])) {
            throw new InvalidArgumentException("Mode aktivitas '{$mode}' tidak dikenal.");
        }

        $day = $this->normalizer->normalize($legacyDay);
        $shared = $this->sharedEvaluator->evaluate($profile, $day);
        $profileQuality = $this->profileQuality($profile);
        $missingFields = array_merge(
            array_map(static fn(string $field): string => 'day.' . $field, $day['_missing_fields']),
            $profileQuality['missing']
        );
        $invalidFields = array_merge(
            array_map(static fn(string $field): string => 'day.' . $field, $day['_invalid_fields']),
            $profileQuality['invalid']
        );

        $gates = [];
        $failReasons = [];
        $warnReasons = [];
        $highlights = [];
        $unknownHard = $missingFields !== [] || $invalidFields !== [];

        foreach (ActivityGatePolicy::sharedPolicy($mode) as $gate => $policy) {
            $raw = (string)($shared[$gate] ?? 'UNKNOWN');
            $display = $raw;
            if ($raw === 'FAIL' && in_array($policy, ['SOFT', 'WARN'], true)) {
                $display = 'WARN';
            }
            $gates[$gate] = $display;
            if ($raw === 'FAIL' && $policy === 'HARD') {
                $failReasons[] = $gate . '_' . $this->sharedReason($gate);
                $highlights[] = ['type' => 'warning', 'text' => $this->sharedFailureText($gate)];
            } elseif ($display === 'WARN') {
                $warnReasons[] = $gate . '_' . $this->sharedReason($gate);
            }
            if ($raw === 'UNKNOWN' && $policy === 'HARD') {
                $unknownHard = true;
            }
        }

        // Yong Shen dan Tian Yi membantu skor, tetapi ketiadaannya tidak melukai hari.
        $gates['S5'] = match ($shared['S5'] ?? 'UNKNOWN') {
            'PASS' => 'PASS',
            'UNKNOWN' => 'UNKNOWN',
            default => 'NOT_APPLICABLE',
        };
        $gates['S6'] = match ($shared['S6'] ?? 'UNKNOWN') {
            'PASS' => 'PASS',
            'UNKNOWN' => 'UNKNOWN',
            default => 'NOT_APPLICABLE',
        };

        $isMedical = in_array($mode, ['operasi', 'diagnosa'], true);
        $score = $isMedical
            ? $this->medicalScore($mode, $day, $shared, $gates, $warnReasons, $highlights)
            : $this->activityScore($mode, $profile, $day, $shared, $gates, $failReasons, $warnReasons, $highlights, $unknownHard);

        $restrictToYi = $day['restrict_to_yi'] ?? null;
        if ($restrictToYi === true) {
            $activityId = ActivityGatePolicy::tongshuActivityId($mode);
            if ($activityId === null || !is_array($day['yi_ids'] ?? null)) {
                $gates['S8'] = 'UNKNOWN';
                $unknownHard = true;
                $highlights[] = ['type' => 'warning', 'text' => 'Tongshu membatasi pilihan pada daftar Yi (anjuran). Padanan aktivitas ini belum dapat dipastikan.'];
            } elseif (in_array($activityId, $day['yi_ids'], true)) {
                $gates['S8'] = 'PASS';
            } else {
                $gates['S8'] = 'FAIL';
                $failReasons[] = 'S8_ACTIVITY_OUTSIDE_RESTRICTED_YI';
                $highlights[] = ['type' => 'warning', 'text' => 'Tongshu hanya membolehkan aktivitas pada daftar Yi (anjuran); aktivitas ini tidak tercantum.'];
            }
        } elseif ($restrictToYi === false) {
            $gates['S8'] = 'NOT_APPLICABLE';
        } else {
            $gates['S8'] = 'UNKNOWN';
            $unknownHard = true;
        }

        if (($day['forbid_all'] ?? null) === true) {
            $gates = ['S0' => 'FAIL'] + $gates;
            $failReasons[] = 'S0_FORBID_ALL_MAJOR_ACTIVITIES';
            array_unshift($highlights, ['type' => 'warning', 'text' => 'Sumber Tongshu menutup aktivitas penting pada tanggal ini.']);
        } elseif (($day['forbid_all'] ?? null) === false) {
            $gates = ['S0' => 'PASS'] + $gates;
        } else {
            $gates = ['S0' => 'UNKNOWN'] + $gates;
            $unknownHard = true;
        }

        // Data kontradiktif/tidak lengkap tidak boleh berubah menjadi rekomendasi.
        $hasIntegrityIssue = $missingFields !== [] || $invalidFields !== [];
        $eligibility = $failReasons !== [] ? 'INELIGIBLE'
            : (($hasIntegrityIssue || $unknownHard) ? 'UNKNOWN' : 'ELIGIBLE');
        $boundedScore = max(0, min(100, $score));
        $tier = $this->tier($boundedScore, $isMedical);
        $priority = ['warning' => 0, 'positive' => 1, 'neutral' => 2];
        usort($highlights, static fn(array $a, array $b): int => ($priority[$a['type']] ?? 2) <=> ($priority[$b['type']] ?? 2));

        return [
            'activity_id' => $mode,
            'date' => $day['date'],
            'eligibility' => $eligibility,
            'score' => $eligibility === 'ELIGIBLE' ? $boundedScore : null,
            'score_applicable' => $eligibility === 'ELIGIBLE',
            'score_scale' => '0-100',
            'tier' => $eligibility === 'ELIGIBLE' ? $tier['id'] : null,
            'tier_label' => $eligibility === 'ELIGIBLE' ? $tier['label'] : null,
            'gate_results' => $gates,
            'fail_reasons' => array_values(array_unique($failReasons)),
            'warn_reasons' => array_values(array_unique($warnReasons)),
            'highlights' => array_slice($highlights, 0, 5),
            'rule_engine_version' => ActivityGatePolicy::RULE_ENGINE_VERSION,
            'calendar_data_version' => $calendarVersion,
            'profile_method' => $profileQuality['verified'] ? ($profile['profile_method'] ?? 'admin_verified') : 'unverified',
            'missing_fields' => array_values(array_unique($missingFields)),
            'invalid_fields' => array_values(array_unique($invalidFields)),
        ];
    }

    private function activityScore(string $mode, array $profile, array $d, array $s, array &$g, array &$fails, array &$warns, array &$highlights, bool &$unknownHard): int
    {
        $activityId = ActivityGatePolicy::tongshuActivityId($mode);
        $officer = $d['day_officer'] ?? null;
        $yi = $d['yi_ids'] ?? null;
        $ji = $d['ji_ids'] ?? null;
        $aus = is_array($d['auspicious_spirits'] ?? null) ? $d['auspicious_spirits'] : [];
        $inaus = is_array($d['inauspicious_spirits'] ?? null) ? $d['inauspicious_spirits'] : [];
        $natalBranch = $s['_natal_branch'] ?? null;
        $empty = $d['xun_kong_empty'] ?? null;
        $score = 30;

        $specific = static function (string $code, ?bool $condition, string $policy, string $reason) use (&$g, &$fails, &$warns, &$unknownHard): void {
            if ($condition === null) {
                $g[$code] = 'UNKNOWN';
                if ($policy === 'HARD') {
                    $unknownHard = true;
                }
                return;
            }
            if ($condition) {
                $g[$code] = 'PASS';
                return;
            }
            if ($policy === 'HARD') {
                $g[$code] = 'FAIL';
                $fails[] = $reason;
            } elseif ($policy === 'BONUS') {
                $g[$code] = 'NOT_APPLICABLE';
            } else {
                $g[$code] = 'WARN';
                $warns[] = $reason;
            }
        };
        $hasAny = static fn(array $haystack, array $needles): bool => array_intersect($needles, $haystack) !== [];

        if (($s['S5.stem_match'] ?? false) === true) {
            $score += 15;
            $highlights[] = ['type' => 'positive', 'text' => 'Batang hari membawa elemen Yong Shen personal.'];
        }
        if (($s['S5.branch_match'] ?? false) === true) {
            $score += 10;
            $highlights[] = ['type' => 'positive', 'text' => 'Cabang hari selaras dengan Yong Shen personal.'];
        }
        if (($s['S6'] ?? '') === 'PASS') {
            $score += 8;
            $highlights[] = ['type' => 'positive', 'text' => 'Tian Yi Gui Ren aktif untuk profil Anda.'];
        }

        $activityFactor = function (string $code, array $activityIds, int $bonus, string $failReason, string $positiveText) use (&$score, &$g, &$fails, &$unknownHard, &$highlights, $yi, $ji): void {
            if (!is_array($yi) || !is_array($ji)) {
                $g[$code] = 'UNKNOWN';
                $unknownHard = true;
                return;
            }
            if (array_intersect($activityIds, $ji) !== []) {
                $g[$code] = 'FAIL';
                $fails[] = $failReason;
                $highlights[] = ['type' => 'warning', 'text' => 'Aktivitas ini tercantum pada daftar Ji (dihindari) tanggal tersebut.'];
                return;
            }
            if (array_intersect($activityIds, $yi) !== []) {
                $g[$code] = 'PASS';
                $score += $bonus;
                $highlights[] = ['type' => 'positive', 'text' => $positiveText];
                return;
            }
            $g[$code] = 'NOT_APPLICABLE';
        };

        $officerFactor = function (string $code) use (&$score, &$g, &$warns, &$highlights, $mode, $officer): void {
            if (!is_string($officer) || $officer === '') {
                $g[$code] = 'UNKNOWN';
                return;
            }
            $points = $this->officerPoints($mode, $officer);
            $score += $points;
            if ($points > 0) {
                $g[$code] = 'PASS';
                $highlights[] = ['type' => 'positive', 'text' => "Officer {$officer} menambah dukungan untuk aktivitas ini."];
            } elseif ($points < 0) {
                $g[$code] = 'WARN';
                $warns[] = $code . '_OFFICER_REDUCES_SCORE';
                $highlights[] = ['type' => 'warning', 'text' => "Officer {$officer} mengurangi skor dukungan."];
            } else {
                $g[$code] = 'NOT_APPLICABLE';
            }
        };

        $pathFactor = function (string $code, int $positive = 8, int $negative = -5) use (&$score, &$g, &$warns, $d): void {
            $path = $d['day_path'] ?? null;
            if ($path === null) {
                $g[$code] = 'UNKNOWN';
            } elseif ($path === 'yellow') {
                $g[$code] = 'PASS';
                $score += $positive;
            } else {
                $g[$code] = 'WARN';
                $warns[] = $code . '_BLACK_PATH';
                $score += $negative;
            }
        };

        $mansionScore = static function (mixed $luck): int {
            return $luck === '吉' ? 5 : ($luck === '凶' ? -5 : 0);
        };

        switch ($mode) {
            case 'beramal':
                // Pertahankan kualitas amal existing; hard gate bersama tetap berlaku.
                $score = ($d['day_path'] ?? null) === 'yellow' && (($s['S5'] ?? '') === 'PASS' || ($s['S6'] ?? '') === 'PASS') ? 60 : 30;
                break;
            case 'bisnis':
                $activityFactor('G0A', [$activityId], 12, 'G0A_OPENING_IN_JI', 'Tongshu secara khusus mendukung pembukaan usaha.');
                $officerFactor('G0B');
                $pathFactor('G0C');
                $spirit = $hasAny($aus, ['天德', '月德', '六合']);
                $g['G0D'] = $spirit ? 'PASS' : 'NOT_APPLICABLE';
                $score += $spirit ? 6 : 0;
                break;

            case 'pindah_rumah':
                $activityFactor('G1aA', [$activityId], 12, 'G1aA_PINDAH_IN_JI', 'Tongshu secara khusus mendukung pindah rumah.');
                $officerFactor('G1aC');
                $pathFactor('G1aD');
                $spirit = $hasAny($aus, ['天德', '月德', '六合', '天喜']);
                $g['G1aE'] = $spirit ? 'PASS' : 'NOT_APPLICABLE';
                $score += $spirit ? 8 : 0;
                $score += $mansionScore($d['mansion_luck'] ?? null);
                break;

            case 'masuk_rumah':
                $activityFactor('G1bA', [$activityId], 12, 'G1bA_MASUK_RUMAH_IN_JI', 'Tongshu secara khusus mendukung masuk rumah.');
                $officerFactor('G1bC');
                $pathFactor('G1bD');
                $voidSafe = is_array($empty) && $natalBranch ? !in_array($natalBranch, $empty, true) : null;
                $specific('G1bE', $voidSafe, 'WARN', 'G1bE_NATAL_BRANCH_XUN_KONG');
                $score += $voidSafe === false ? -5 : 0;
                $score += $mansionScore($d['mansion_luck'] ?? null);
                break;

            case 'project_baru':
                $officerFactor('G2A');
                $pathFactor('G2C');
                $clean = is_array($d['inauspicious_spirits'] ?? null) ? !$hasAny($inaus, ['天狗', '大耗', '月破']) : null;
                $specific('G2D', $clean, 'WARN', 'G2D_SPIRIT_DESTRUKTIF');
                $score += $clean === false ? -8 : 0;
                $score += $hasAny($aus, ['天喜', '六合']) ? 4 : 0;
                break;

            case 'kontrak':
                $activityFactor('G3F', [$activityId], 10, 'G3F_CONTRACT_IN_JI', 'Tongshu secara khusus mendukung penandatanganan kontrak.');
                $officerFactor('G3A');
                $pathFactor('G3B');
                $tabooSafe = is_array($d['pengzu_taboos'] ?? null) ? !$this->containsText($d['pengzu_taboos'], '己不破券') : null;
                $specific('G3C', $tabooSafe, 'WARN', 'G3C_PENGZU_DOCUMENT_WARNING');
                $voidSafe = is_array($empty) && $natalBranch ? !in_array($natalBranch, $empty, true) : null;
                $specific('G3D', $voidSafe, 'WARN', 'G3D_NATAL_BRANCH_XUN_KONG');
                $spirit = $hasAny($aus, ['天德', '月德', '六合']);
                $g['G3E'] = $spirit ? 'PASS' : 'NOT_APPLICABLE';
                $score += $tabooSafe === false ? -5 : 0;
                $score += $voidSafe === false ? -5 : 0;
                $score += $spirit ? 8 : 0;
                if (is_array($yi) && in_array('activity_094', $yi, true)) { $score += 3; }
                break;

            case 'renovasi_mulai':
                $activityFactor('G4A', [$activityId], 12, 'G4A_FOUNDATION_IN_JI', 'Tongshu mendukung permulaan fondasi bangunan.');
                $officerFactor('G4C');
                $g['G4D'] = $this->directionGate($profile['door_direction'] ?? null, $d['sha_direction'] ?? null);
                $pathFactor('G4E');
                $g['G4F'] = $this->fetalAreaGate($profile['renovation_area'] ?? null, $d['fetal_spirit'] ?? null);
                foreach (['G4D', 'G4F'] as $contextGate) {
                    if ($g[$contextGate] === 'WARN') {
                        $warns[] = $contextGate . '_LOCATION_CAUTION';
                        $highlights[] = ['type' => 'warning', 'text' => $contextGate === 'G4D' ? 'Arah pintu searah Sha harian; perhatikan lokasi pekerjaan.' : 'Sektor pekerjaan berimpit dengan lokasi fetal spirit harian.'];
                    }
                }
                $score += $mansionScore($d['mansion_luck'] ?? null);
                break;

            case 'renovasi_struktur':
                $activityFactor('G4bA', [$activityId], 12, 'G4bA_COLUMNS_IN_JI', 'Tongshu mendukung pemasangan tiang atau kolom bangunan.');
                $officerFactor('G4bB');
                $pathFactor('G4bC');
                $score += $mansionScore($d['mansion_luck'] ?? null);
                break;

            case 'perjalanan':
                $activityFactor('G6A', [$activityId], 12, 'G6A_TRAVEL_IN_JI', 'Tongshu secara khusus mendukung perjalanan.');
                $officerFactor('G6C');
                $g['G6D'] = $this->directionGate($profile['travel_direction'] ?? null, $d['sha_direction'] ?? null);
                if ($g['G6D'] === 'WARN') {
                    $warns[] = 'G6D_DIRECTION_CAUTION';
                    $highlights[] = ['type' => 'warning', 'text' => 'Arah tujuan searah Sha harian.'];
                }
                $pathFactor('G6E');
                $spirit = $hasAny($aus, ['天德', '月德', '岁德合', '天喜']);
                $g['G6F'] = $spirit ? 'PASS' : 'NOT_APPLICABLE';
                $score += $spirit ? 8 : 0;
                break;

            case 'seminar_setup':
                $officerFactor('G7aA');
                $pathFactor('G7aB');
                $spirit = $hasAny($aus, ['天喜', '六合', '天德']);
                $g['G7aC'] = $spirit ? 'PASS' : 'NOT_APPLICABLE';
                $score += $spirit ? 10 : 0;
                $score += $mansionScore($d['mansion_luck'] ?? null);
                break;

            case 'seminar_event':
                $officerFactor('G7bA');
                $pathFactor('G7bB');
                $travelInJi = is_array($ji) ? in_array('activity_017', $ji, true) : null;
                $specific('G7bC', $travelInJi === null ? null : !$travelInJi, 'WARN', 'G7bC_TRAVEL_IN_JI');
                $score += $travelInJi === true ? -6 : 0;
                $spirit = $hasAny($aus, ['天喜', '六合', '天德', '月德']);
                $g['G7bD'] = $spirit ? 'PASS' : 'NOT_APPLICABLE';
                $g['G7bE'] = ($s['S6'] ?? 'UNKNOWN') === 'PASS' ? 'PASS' : (($s['S6'] ?? 'UNKNOWN') === 'UNKNOWN' ? 'UNKNOWN' : 'NOT_APPLICABLE');
                $score += $spirit ? 12 : 0;
                $score += $mansionScore($d['mansion_luck'] ?? null);
                break;
        }

        return $score;
    }

    private function medicalScore(string $mode, array $d, array $s, array &$g, array &$warns, array &$highlights): int
    {
        $officer = $d['day_officer'] ?? null;
        $aus = is_array($d['auspicious_spirits'] ?? null) ? $d['auspicious_spirits'] : [];
        $inaus = is_array($d['inauspicious_spirits'] ?? null) ? $d['inauspicious_spirits'] : [];
        $score = 30;
        $officerPoints = is_string($officer) ? $this->officerPoints($mode, $officer) : 0;
        $score += $officerPoints;
        $g['M1'] = !is_string($officer) || $officer === '' ? 'UNKNOWN' : ($officerPoints > 0 ? 'PASS' : ($officerPoints < 0 ? 'WARN' : 'NOT_APPLICABLE'));
        if ($officerPoints > 0) {
            $highlights[] = ['type' => 'positive', 'text' => "Officer {$officer} menambah dukungan untuk aktivitas medis ini."];
        } elseif ($officerPoints < 0) {
            $warns[] = 'M1_OFFICER_REDUCES_SCORE';
            $highlights[] = ['type' => 'warning', 'text' => "Officer {$officer} mengurangi skor dukungan."];
        }

        $doctorActive = is_array($d['auspicious_spirits'] ?? null) && isset($d['day_path']) && in_array('天医', $aus, true) && $d['day_path'] === 'yellow';
        $g['S7'] = !is_array($d['auspicious_spirits'] ?? null) || !isset($d['day_path']) ? 'UNKNOWN' : ($doctorActive ? 'PASS' : 'NOT_APPLICABLE');
        if ($doctorActive) {
            $score += 20;
            $highlights[] = ['type' => 'positive', 'text' => '天医 hadir pada jalur kuning — spirit penyembuhan aktif.'];
        }
        if (array_intersect(['月德', '天德'], $aus) !== []) {
            $score += 6;
            $highlights[] = ['type' => 'positive', 'text' => 'Spirit kebajikan harian hadir.'];
        }

        if ($mode === 'operasi') {
            foreach (['病符' => -12, '死符' => -12, '天狗' => -6] as $spirit => $points) {
                if (in_array($spirit, $inaus, true)) {
                    $score += $points;
                    $warns[] = 'MEDICAL_SPIRIT_' . $spirit;
                    $highlights[] = ['type' => 'warning', 'text' => "{$spirit} hadir dan mengurangi skor."];
                }
            }
            if (($s['S5.stem_match'] ?? false) === true) { $score += 8; }
            if (($s['S5.branch_match'] ?? false) === true) { $score += 5; }
        } else {
            if (($d['day_deity'] ?? null) === '明堂') {
                $score += 12;
                $highlights[] = ['type' => 'positive', 'text' => '明堂 hadir — mendukung kejernihan informasi.'];
            }
            foreach (['勾陈' => -12, '病符' => -6, '天狗' => -4] as $spirit => $points) {
                if (in_array($spirit, $inaus, true)) {
                    $score += $points;
                    $warns[] = 'DIAGNOSIS_SPIRIT_' . $spirit;
                    $highlights[] = ['type' => 'warning', 'text' => "{$spirit} hadir dan mengurangi skor."];
                }
            }
            if (($s['S5.stem_match'] ?? false) === true) { $score += 8; }
            if (($s['S5.branch_match'] ?? false) === true) { $score += 4; }
        }

        if (($d['day_path'] ?? null) === 'yellow') { $score += $mode === 'operasi' ? 5 : 8; }
        elseif (($d['day_path'] ?? null) === 'black') { $score -= 6; }
        if (($s['S6'] ?? '') === 'PASS') { $score += 5; }
        if (($d['mansion_luck'] ?? null) === '吉') { $score += 4; }
        elseif (($d['mansion_luck'] ?? null) === '凶') { $score -= 4; }
        if (is_array($d['solar_terms'] ?? null) && $d['solar_terms'] === []) { $score += 3; }
        return $score;
    }

    private function officerPoints(string $mode, string $officer): int
    {
        $maps = [
            'bisnis' => ['开' => 12, '成' => 10, '定' => 6, '除' => 4, '收' => 4, '破' => -12, '闭' => -8, '建' => -4],
            'project_baru' => ['成' => 10, '开' => 10, '除' => 5, '定' => 5, '破' => -10, '闭' => -8, '建' => -5],
            'kontrak' => ['定' => 12, '成' => 12, '开' => 8, '收' => 8, '破' => -10, '闭' => -8],
            'perjalanan' => ['成' => 10, '开' => 10, '除' => 6, '危' => 6, '定' => 6, '破' => -10, '闭' => -8],
            'pindah_rumah' => ['除' => 8, '成' => 8, '开' => 4, '平' => 4, '定' => 4, '破' => -10, '闭' => -8],
            'masuk_rumah' => ['除' => 8, '成' => 8, '开' => 4, '平' => 4, '定' => 4, '收' => 4, '破' => -10, '闭' => -8],
            'renovasi_mulai' => ['除' => 10, '成' => 10, '平' => 6, '定' => 6, '开' => 6, '破' => -10, '闭' => -8],
            'renovasi_struktur' => ['除' => 10, '成' => 10, '平' => 6, '定' => 6, '开' => 6, '破' => -10, '闭' => -8],
            'seminar_setup' => ['成' => 10, '开' => 10, '定' => 6, '除' => 6, '破' => -8, '闭' => -8],
            'seminar_event' => ['成' => 10, '开' => 10, '除' => 6, '定' => 6, '破' => -8, '闭' => -8],
            'operasi' => ['除' => 20, '成' => 14, '开' => 14, '定' => 8, '破' => -12, '闭' => -8],
            'diagnosa' => ['除' => 18, '开' => 18, '定' => 10, '成' => 8, '闭' => -12, '破' => -8],
        ];
        return $maps[$mode][$officer] ?? 0;
    }

    /** @return array{verified:bool,missing:string[],invalid:string[]} */
    private function profileQuality(array $profile): array
    {
        $missing = [];
        $invalid = [];
        if (!array_key_exists('verified', $profile)) { $missing[] = 'profile.verification'; }
        elseif ($profile['verified'] !== true) { $invalid[] = 'profile.verification'; }

        $pillar = $profile['natal_day_pillar'] ?? null;
        if ($pillar === null || $pillar === '') { $missing[] = 'profile.natal_day_pillar'; }
        elseif (!is_string($pillar) || !isset(RuleEvaluator::getPillars()[$pillar])) { $invalid[] = 'profile.natal_day_pillar'; }

        $yong = $this->firstElement($profile['yong_shen'] ?? $profile['yong_element'] ?? null);
        $ji = $this->firstElement($profile['ji_shen'] ?? $profile['ji_element'] ?? null);
        if (!array_key_exists('yong_shen', $profile) && !array_key_exists('yong_element', $profile)) { $missing[] = 'profile.yong_shen'; }
        elseif ($yong === null) { $invalid[] = 'profile.yong_shen'; }
        if (!array_key_exists('ji_shen', $profile) && !array_key_exists('ji_element', $profile)) { $missing[] = 'profile.ji_shen'; }
        elseif ($ji === null) { $invalid[] = 'profile.ji_shen'; }
        if ($yong !== null && $ji !== null && $yong === $ji) { $invalid[] = 'profile.yong_equals_ji'; }

        return ['verified' => ($profile['verified'] ?? false) === true && $missing === [] && $invalid === [], 'missing' => $missing, 'invalid' => $invalid];
    }

    private function firstElement(mixed $value): ?string
    {
        if (is_array($value)) { $value = $value[0] ?? null; }
        return is_string($value) && in_array($value, RuleEvaluator::ELEMENTS, true) ? $value : null;
    }

    private function directionGate(mixed $profileDirection, mixed $shaDirection): string
    {
        if (!is_string($profileDirection) || !in_array($profileDirection, ['north', 'northeast', 'east', 'southeast', 'south', 'southwest', 'west', 'northwest'], true)
            || !in_array($shaDirection, ['north', 'south', 'east', 'west'], true)) return 'UNKNOWN';
        return $profileDirection === $shaDirection ? 'WARN' : 'PASS';
    }

    private function fetalAreaGate(mixed $renovationArea, mixed $fetalSpirit): string
    {
        if (!is_string($renovationArea) || !is_string($fetalSpirit)) return 'UNKNOWN';
        // Parse hanya lokasi yang eksplisit dikenali; teks bebas tidak berarti aman.
        $directions = ['正北' => 'north', '正南' => 'south', '正东' => 'east', '正西' => 'west', '东北' => 'northeast', '东南' => 'southeast', '西北' => 'northwest', '西南' => 'southwest', '北' => 'north', '南' => 'south', '东' => 'east', '西' => 'west', '中' => 'center'];
        if (preg_match('/^(?:房床炉|占大门|碓磨栖|厨灶床|仓库碓|房床厕|占门炉|碓磨门|厨灶栖|仓库床|房床碓|占门厕|碓磨炉|厨灶门|仓库栖|占房床|占门碓|碓磨厕|厨灶炉|仓库门|房床栖|占门床|占碓磨|厨灶厕|仓库炉|房床门|占门栖|碓磨床|厨灶碓|仓库厕)\s+(?:房内|外)(正北|正南|正东|正西|东北|东南|西北|西南|北|南|东|西|中)$/u', trim($fetalSpirit), $matches) !== 1) return 'UNKNOWN';
        $knownAreas = ['north', 'south', 'east', 'west', 'northeast', 'southeast', 'northwest', 'southwest', 'center'];
        if (!in_array($renovationArea, $knownAreas, true)) return 'UNKNOWN';
        return $directions[$matches[1]] === $renovationArea ? 'WARN' : 'PASS';
    }

    /** @return array{id:string,label:string} */
    private function tier(int $score, bool $medical): array
    {
        if ($medical) {
            if ($score >= 80) return ['id' => 'SANGAT_MENDUKUNG', 'label' => 'Sangat mendukung'];
            if ($score >= 60) return ['id' => 'CUKUP_MENDUKUNG', 'label' => 'Cukup mendukung'];
            return ['id' => 'NETRAL', 'label' => 'Dukungan rendah'];
        }
        if ($score >= 80) return ['id' => 'SANGAT_BAGUS', 'label' => 'Sangat bagus'];
        if ($score >= 60) return ['id' => 'BAGUS', 'label' => 'Bagus'];
        return ['id' => 'BIASA', 'label' => 'Biasa'];
    }

    private function sharedReason(string $gate): string
    {
        return match ($gate) {
            'S1' => 'DAY_BRANCH_CLASH_WITH_OWNER_NATAL_DAY_BRANCH',
            'S2' => 'DAY_STEM_MATCHES_JI_SHEN',
            'S3' => 'MONTH_OR_YEAR_CLASH',
            'S4' => 'SOLAR_TERM_DAY',
            default => 'RULE_WARNING',
        };
    }

    private function sharedFailureText(string $gate): string
    {
        return match ($gate) {
            'S1' => 'Clash antara cabang bumi hari ini dan cabang bumi pilar hari lahir Anda. Tanggal ini dikeluarkan.',
            'S2' => 'Batang hari membawa elemen Ji Shen. Tanggal ini dikeluarkan.',
            'S3' => 'Tanggal clash dengan cabang bulan atau tahun. Tanggal ini dikeluarkan.',
            default => 'Syarat utama tanggal ini tidak terpenuhi.',
        };
    }

    private function containsText(array $values, string $needle): bool
    {
        foreach ($values as $value) {
            if (is_string($value) && str_contains($value, $needle)) return true;
        }
        return false;
    }
}
