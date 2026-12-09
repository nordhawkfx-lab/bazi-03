<?php

declare(strict_types=1);

require dirname(__DIR__, 2) . '/vendor/autoload.php';

use App\Calendar\CalendarAdapter;
use App\RuleEngine\ActivityEvaluator;
use App\RuleEngine\ActivityGatePolicy;
use App\RuleEngine\RuleEvaluator;

// Read-only: exercise actual upstream -> adapter -> evaluator against an independent oracle.
set_error_handler(static function (int $severity, string $message, string $file, int $line): never {
    throw new ErrorException($message, 0, $severity, $file, $line);
});
$started = microtime(true);
$opposites = ['子' => '午', '丑' => '未', '寅' => '申', '卯' => '酉', '辰' => '戌', '巳' => '亥', '午' => '子', '未' => '丑', '申' => '寅', '酉' => '卯', '戌' => '辰', '亥' => '巳'];
$stemClashes = ['甲' => '庚', '庚' => '甲', '乙' => '辛', '辛' => '乙', '丙' => '壬', '壬' => '丙', '丁' => '癸', '癸' => '丁'];
$stemElements = ['甲' => 'wood', '乙' => 'wood', '丙' => 'fire', '丁' => 'fire', '戊' => 'earth', '己' => 'earth', '庚' => 'metal', '辛' => 'metal', '壬' => 'water', '癸' => 'water'];
$activities = ['bisnis' => 'activity_042', 'pindah_rumah' => 'activity_077', 'masuk_rumah' => 'activity_013', 'kontrak' => 'activity_079', 'perjalanan' => 'activity_017', 'renovasi_mulai' => 'activity_099', 'renovasi_struktur' => 'activity_081'];
$modes = ['beramal', ...array_keys(ActivityGatePolicy::registry())];
$elements = ['wood', 'fire', 'earth', 'metal', 'water'];
$adapter = new CalendarAdapter();
$engine = new ActivityEvaluator();
$evaluations = 0;
$dates = 0;
$counts = array_fill_keys($modes, ['ELIGIBLE' => 0, 'INELIGIBLE' => 0, 'UNKNOWN' => 0]);
foreach (glob(dirname(__DIR__) . '/data/calendar/tongshu-*.json') as $file) {
    $rawMonth = json_decode((string)file_get_contents($file), true, flags: JSON_THROW_ON_ERROR);
    foreach ($rawMonth['days'] as $rawDay) {
        $dates++;
        $day = $adapter->normalizeDay($rawDay);
        $dayStem = mb_substr($rawDay['pillars']['day']['ganzhi'], 0, 1);
        $dayBranch = mb_substr($rawDay['pillars']['day']['ganzhi'], 1, 1);
        foreach (array_keys(RuleEvaluator::getPillars()) as $index => $pillar) {
            $profile = ['verified' => true, 'natal_day_pillar' => $pillar, 'yong_shen' => [$elements[$index % 5]], 'ji_shen' => [$elements[($index + 2) % 5]]];
            $natalClash = ($stemClashes[$dayStem] ?? null) === mb_substr($pillar, 0, 1);
            $jiMatch = $stemElements[$dayStem] === $profile['ji_shen'][0];
            $periodClash = $opposites[$dayBranch] === $rawDay['pillars']['solar_month_at_noon']['branch']['hanzi']
                || $opposites[$dayBranch] === $rawDay['pillars']['bazi_year_at_noon']['branch']['hanzi'];
            $forbid = $rawDay['tongshu']['yi']['avoid_all_major_activities'] || $rawDay['tongshu']['ji']['avoid_all_major_activities'];
            foreach ($modes as $mode) {
                $result = $engine->evaluate($mode, $profile, $day, 'stress-actual');
                $evaluations++;
                $activityForbidden = isset($activities[$mode]) && in_array($activities[$mode], $rawDay['tongshu']['ji']['items'], true);
                $restrictToYi = $rawDay['tongshu']['yi']['avoid_other_activities'] || $rawDay['tongshu']['ji']['avoid_other_activities'];
                $outsideRestrictedYi = $restrictToYi && isset($activities[$mode])
                    && !in_array($activities[$mode], $rawDay['tongshu']['yi']['items'], true);
                $unmappedRestriction = $restrictToYi && !isset($activities[$mode]);
                $expected = $natalClash || $jiMatch || $periodClash || $forbid || $activityForbidden || $outsideRestrictedYi
                    ? 'INELIGIBLE' : ($unmappedRestriction ? 'UNKNOWN' : 'ELIGIBLE');
                if ($result['eligibility'] !== $expected
                    || $result['gate_results']['S1'] !== ($natalClash ? 'FAIL' : 'PASS')
                    || $result['gate_results']['S2'] !== ($jiMatch ? 'FAIL' : 'PASS')
                    || $result['gate_results']['S3'] !== ($periodClash ? 'FAIL' : 'PASS')
                    || $result['missing_fields'] !== [] || $result['invalid_fields'] !== []
                    || ($expected === 'ELIGIBLE' && (!is_int($result['score']) || $result['score'] < 0 || $result['score'] > 100 || !$result['score_applicable']))
                    || ($expected !== 'ELIGIBLE' && ($result['score'] !== null || $result['tier'] !== null || $result['score_applicable']))
                ) {
                    throw new RuntimeException('Oracle mismatch: ' . json_encode([$rawDay['date'], $pillar, $mode, $expected, $result], JSON_UNESCAPED_UNICODE));
                }
                $counts[$mode][$result['eligibility']]++;
            }
        }
    }
}
echo json_encode([
    'dates' => $dates, 'natal_pillars' => 60, 'modes' => count($modes), 'evaluations' => $evaluations,
    'oracle_mismatches' => 0, 'seconds' => round(microtime(true) - $started, 2),
    'peak_memory_mb' => round(memory_get_peak_usage(true) / 1048576, 2), 'results' => $counts,
], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . PHP_EOL;
