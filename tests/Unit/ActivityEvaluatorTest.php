<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Calendar\CalendarAdapter;
use App\Calendar\TongshuTranslator;
use App\RuleEngine\ActivityEvaluator;
use App\RuleEngine\ActivityGatePolicy;
use App\RuleEngine\RuleEvaluator;
use RuntimeException;

final class ActivityEvaluatorTest
{
    private function same(mixed $expected, mixed $actual, string $message): void
    {
        if ($expected !== $actual) throw new RuntimeException($message . ': ' . json_encode([$expected, $actual], JSON_UNESCAPED_UNICODE));
    }

    private function profile(): array
    {
        return ['verified' => true, 'natal_day_pillar' => '辛丑', 'yong_shen' => ['water'], 'ji_shen' => ['earth']];
    }

    private function modes(): array
    {
        return ['beramal', ...array_keys(ActivityGatePolicy::registry())];
    }

    private function raw(): array
    {
        $month = json_decode((string)file_get_contents(dirname(__DIR__, 2) . '/app/data/calendar/tongshu-2026-10.json'), true);
        $raw = $month['days'][12]; // 庚申; no personal/month/year clash for baseline profile.
        foreach (['yi', 'ji'] as $kind) {
            $raw['tongshu'][$kind] = ['items' => [], 'raw_zh' => [], 'no_entries' => true, 'avoid_all_major_activities' => false, 'avoid_other_activities' => false];
        }
        return $raw;
    }

    private function run(string $mode, ?array $profile = null, ?array $raw = null): array
    {
        return (new ActivityEvaluator())->evaluate($mode, $profile ?? $this->profile(), (new CalendarAdapter())->normalizeDay($raw ?? $this->raw()), 'regression');
    }

    public function testPersonalHardGatesOverrideEveryBonusIncludingMedical(): void
    {
        foreach ($this->modes() as $mode) {
            $clash = $this->profile();
            $clash['natal_day_pillar'] = '甲寅';
            $ji = $this->profile();
            $ji['ji_shen'] = ['metal'];
            foreach (['S1' => $clash, 'S2' => $ji] as $gate => $profile) {
                $result = $this->run($mode, $profile);
                $this->same('FAIL', $result['gate_results'][$gate], $mode . ' ' . $gate);
                $this->same('INELIGIBLE', $result['eligibility'], $mode . ' hard gate');
                $this->same(null, $result['score'], $mode . ' excluded score');
                $this->same(null, $result['tier'], $mode . ' excluded tier');
            }
            foreach (['solar_month_at_noon', 'bazi_year_at_noon'] as $period) {
                $raw = $this->raw();
                $raw['pillars'][$period]['branch']['hanzi'] = '寅';
                $this->same('INELIGIBLE', $this->run($mode, null, $raw)['eligibility'], $mode . ' ' . $period);
            }
        }
    }

    public function testAllOfficersRemainScoreFactorsAndAbsentBonusesRemainNeutral(): void
    {
        foreach ($this->modes() as $mode) {
            $scores = [];
            foreach (RuleEvaluator::OFFICERS as $officer) {
                $raw = $this->raw();
                $raw['tongshu']['day_officer']['hanzi'] = $officer;
                $result = $this->run($mode, null, $raw);
                $this->same('ELIGIBLE', $result['eligibility'], $mode . ' officer ' . $officer);
                $this->same('PASS', $result['gate_results']['S3'], 'Officer must not leak into period clash');
                $scores[$officer] = $result['score'];
            }
            if ($mode !== 'beramal') {
                $this->same(true, $scores['除'] > $scores['闭'], $mode . ' officer score effect');
            }
        }
    }

    public function testMissingAndMalformedUpstreamDataNeverPassAsEmptyOrSafe(): void
    {
        $paths = [
            ['solar_terms'], ['tongshu', 'ji'], ['tongshu', 'yi'],
            ['tongshu', 'yi', 'avoid_all_major_activities'], ['tongshu', 'ji', 'avoid_all_major_activities'],
            ['tongshu', 'auspicious_spirits_zh'], ['tongshu', 'inauspicious_spirits_zh'],
            ['tongshu', 'day_officer', 'hanzi'], ['tongshu', 'day_deity', 'path'],
            ['pillars', 'day', 'ganzhi'], ['pillars', 'day', 'stem', 'hanzi'],
            ['pillars', 'solar_month_at_noon', 'branch', 'hanzi'], ['pillars', 'bazi_year_at_noon', 'branch', 'hanzi'],
            ['tian_yi_gui_ren', 'eligible_natal_day_stems'], ['tongshu', 'pengzu_taboos_zh'],
            ['tongshu', 'xun_kong', 'empty_branches'], ['tongshu', 'mansion_28', 'luck_zh'],
        ];
        foreach ($paths as $path) {
            foreach (['missing', 'malformed'] as $mutation) {
                $raw = $this->raw();
                $parent = &$raw;
                $keys = $path;
                $last = array_pop($keys);
                foreach ($keys as $key) $parent = &$parent[$key];
                if ($mutation === 'missing') unset($parent[$last]);
                else $parent[$last] = 12345;
                unset($parent);
                foreach ($this->modes() as $mode) {
                    $result = $this->run($mode, null, $raw);
                    $this->same('UNKNOWN', $result['eligibility'], $mode . ' ' . $mutation . ' ' . implode('.', $path));
                    $this->same(null, $result['score'], 'Incomplete data must not expose score');
                }
            }
        }
    }

    public function testProfileGapsAndContradictionsAreReported(): void
    {
        foreach (['natal_day_pillar', 'yong_shen', 'ji_shen'] as $field) {
            $profile = $this->profile();
            unset($profile[$field]);
            $result = $this->run('operasi', $profile);
            $this->same('UNKNOWN', $result['eligibility'], 'Missing profile ' . $field);
            $this->same(true, in_array('profile.' . $field, $result['missing_fields'], true), 'Missing field exported');
        }
        $profile = $this->profile();
        $profile['yong_shen'] = ['earth'];
        $result = $this->run('diagnosa', $profile);
        $this->same('UNKNOWN', $result['eligibility'], 'Yong equals Ji');
        $this->same('unverified', $result['profile_method'], 'Invalid profile not falsely verified');
    }

    public function testYiJiConflictAndExplicitActivityTabooCannotBeRescued(): void
    {
        foreach (['bisnis' => '042', 'pindah_rumah' => '077', 'masuk_rumah' => '013', 'perjalanan' => '017', 'kontrak' => '079', 'renovasi_mulai' => '099', 'renovasi_struktur' => '081'] as $mode => $id) {
            $day = (new CalendarAdapter())->normalizeDay($this->raw());
            $day['ji_ids'] = [$id];
            $result = (new ActivityEvaluator())->evaluate($mode, $this->profile(), $day, 'regression');
            $this->same('INELIGIBLE', $result['eligibility'], 'Explicit Ji ' . $mode);
            $day['yi_ids'] = [$id];
            $result = (new ActivityEvaluator())->evaluate($mode, $this->profile(), $day, 'regression');
            $this->same(false, $result['eligibility'] === 'ELIGIBLE', 'Conflict ' . $mode);
            $this->same(true, in_array('day.yi_ji_conflict', $result['invalid_fields'], true), 'Conflict reported');
        }
    }

    public function testForbidAllBlocksAllModesAndDoctorRequiresYellowPath(): void
    {
        foreach ($this->modes() as $mode) {
            $raw = $this->raw();
            $raw['tongshu']['ji']['avoid_all_major_activities'] = true;
            $this->same('INELIGIBLE', $this->run($mode, null, $raw)['eligibility'], 'Forbid all ' . $mode);
        }
        foreach (['operasi', 'diagnosa'] as $mode) {
            $raw = $this->raw();
            $raw['tongshu']['auspicious_spirits_zh'] = ['天医'];
            $raw['tongshu']['day_deity'] = ['path' => 'black', 'name_zh' => '玄武'];
            $this->same('NOT_APPLICABLE', $this->run($mode, null, $raw)['gate_results']['S7'], 'Doctor on black path');
            $raw['tongshu']['day_deity'] = ['path' => 'yellow', 'name_zh' => '明堂'];
            $this->same('PASS', $this->run($mode, null, $raw)['gate_results']['S7'], 'Doctor on yellow path');
        }
    }

    public function testRestrictedYiExcludesUnlistedActivitiesAndLeavesUnmappedModesUndecided(): void
    {
        $raw = $this->raw();
        $raw['tongshu']['yi']['no_entries'] = false;
        $raw['tongshu']['yi']['avoid_other_activities'] = true;
        $raw['tongshu']['yi']['raw_zh'] = ['馀事勿取'];

        foreach (['bisnis', 'kontrak', 'perjalanan', 'pindah_rumah', 'masuk_rumah', 'renovasi_mulai', 'renovasi_struktur'] as $mode) {
            $result = $this->run($mode, null, $raw);
            $this->same('INELIGIBLE', $result['eligibility'], 'Unlisted restricted Yi ' . $mode);
            $this->same('FAIL', $result['gate_results']['S8'], 'Restricted Yi gate ' . $mode);
            $this->same(null, $result['score'], 'Restricted Yi score hidden ' . $mode);
        }
        foreach (['beramal', 'project_baru', 'seminar_setup', 'seminar_event', 'operasi', 'diagnosa'] as $mode) {
            $result = $this->run($mode, null, $raw);
            $this->same('UNKNOWN', $result['eligibility'], 'Unmapped restricted Yi ' . $mode);
            $this->same('UNKNOWN', $result['gate_results']['S8'], 'Unmapped restricted Yi gate ' . $mode);
            $this->same(null, $result['score'], 'Unmapped restricted Yi score hidden ' . $mode);
        }

        $raw['tongshu']['yi']['items'] = ['activity_042'];
        $raw['tongshu']['yi']['raw_zh'] = ['开市', '馀事勿取'];
        $this->same('ELIGIBLE', $this->run('bisnis', null, $raw)['eligibility'], 'Listed Yi remains selectable');
        $this->same('INELIGIBLE', $this->run('kontrak', null, $raw)['eligibility'], 'Other mapped activity still excluded');

        $raw['tongshu']['yi']['avoid_other_activities'] = false;
        $raw['tongshu']['yi']['raw_zh'] = ['开市'];
        $this->same('ELIGIBLE', $this->run('kontrak', null, $raw)['eligibility'], 'Absent Yi is neutral without restriction');

        $raw = $this->raw();
        $raw['tongshu']['ji']['no_entries'] = false;
        $raw['tongshu']['ji']['avoid_other_activities'] = true;
        $raw['tongshu']['ji']['raw_zh'] = ['馀事勿取'];
        $this->same('INELIGIBLE', $this->run('bisnis', null, $raw)['eligibility'], 'Restriction in Ji is also honored');
        $clashingProfile = $this->profile();
        $clashingProfile['natal_day_pillar'] = '甲寅';
        $this->same('INELIGIBLE', $this->run('project_baru', $clashingProfile, $raw)['eligibility'], 'Known personal clash overrides unmapped restriction');

        $raw['tongshu']['ji']['avoid_other_activities'] = false;
        $result = $this->run('project_baru', null, $raw);
        $this->same('UNKNOWN', $result['eligibility'], 'Inconsistent restriction flag is rejected');
        $this->same(true, in_array('day.source.tongshu.ji.avoid_other_activities', $result['invalid_fields'], true), 'Source inconsistency reported');
    }

    public function testUnknownLocationDoesNotMasqueradeAsSafe(): void
    {
        $this->same('UNKNOWN', $this->run('renovasi_mulai')['gate_results']['G4F'], 'Missing area');
        $profile = $this->profile() + ['renovation_area' => 'south', 'door_direction' => 'nonsense'];
        $raw = $this->raw();
        $raw['tongshu']['fetal_spirit_position_zh'] = 'teks tidak dikenal';
        $result = $this->run('renovasi_mulai', $profile, $raw);
        $this->same('UNKNOWN', $result['gate_results']['G4F'], 'Unknown fetal phrase');
        $this->same('UNKNOWN', $result['gate_results']['G4D'], 'Invalid direction');
        $raw['tongshu']['fetal_spirit_position_zh'] = '占碓磨 外正南';
        $this->same('WARN', $this->run('renovasi_mulai', $profile, $raw)['gate_results']['G4F'], 'Matched south area');
    }

    public function testEmbeddedSourceFlagsDoNotShiftActivityTranslation(): void
    {
        foreach (['2027-04-27', '2028-04-21', '2029-04-16'] as $date) {
            $month = (new CalendarAdapter())->loadMonthFile(dirname(__DIR__, 2) . '/app/data/calendar/tongshu-' . substr($date, 0, 7) . '.json');
            $day = array_values(array_filter($month['days'], static fn($d) => $d['calendar_date'] === $date))[0];
            $translations = TongshuTranslator::activities($day['yi_ids'], $day['yi_raw']);
            $byId = [];
            foreach ($translations as $item) if ($item['id'] !== null) $byId[$item['id']] = $item['hanzi'];
            $this->same('破土', $byId['073'], 'Flag shifted burial ground work ' . $date);
            $this->same('入殓', $byId['014'], 'Flag shifted coffin ' . $date);
            $this->same('启钻', $byId['026'], 'Flag shifted grave reopening ' . $date);
            $this->same('谢土', $byId['097'], 'Flag shifted earth thanks ' . $date);
        }
    }
}
