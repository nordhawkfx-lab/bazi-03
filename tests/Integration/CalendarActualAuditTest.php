<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Calendar\CalendarAdapter;
use App\RuleEngine\RuleEvaluator;
use RuntimeException;

final class CalendarActualAuditTest
{
    private function assertTrue(bool $condition, string $msg = 'Assertion failed'): void
    {
        if (!$condition) {
            throw new RuntimeException($msg);
        }
    }

    private function assertEquals(mixed $expected, mixed $actual, string $msg = ''): void
    {
        if ($expected !== $actual) {
            throw new RuntimeException(
                ($msg ? $msg . ': ' : '') . "Expected " . var_export($expected, true) . ", got " . var_export($actual, true)
            );
        }
    }

    public function testActualCalendarSourceParity(): void
    {
        $sourceDir = dirname(__DIR__, 2) . '/app/data/calendar';
        $allFiles = glob($sourceDir . '/tongshu-*.json') ?: [];
        $this->assertEquals(37, count($allFiles), 'Inventaris kalender portal harus berisi 37 bulan');

        // Enam bulan ini adalah subset audit historis untuk parity terhadap oracle independen.
        $auditMonths = ['2026-10', '2026-11', '2026-12', '2027-03', '2027-06', '2027-10'];
        $files = array_map(
            static fn(string $month): string => $sourceDir . '/tongshu-' . $month . '.json',
            $auditMonths
        );
        foreach ($files as $file) {
            $this->assertTrue(is_file($file), "Berkas audit kalender tidak ditemukan: {$file}");
        }

        $adapter = new CalendarAdapter(methodsApproved: true);
        $evaluator = new RuleEvaluator();

        $profileWater = [
            'verified' => true,
            'natal_day_pillar' => '甲子',
            'yong_element' => 'fire',
            'ji_element' => 'water',
        ];

        $profileEarth = [
            'verified' => true,
            'natal_day_pillar' => '甲子',
            'yong_element' => 'fire',
            'ji_element' => 'earth',
        ];

        $totalDays = 0;
        $stemClashes = [
            '甲' => '庚', '庚' => '甲',
            '乙' => '辛', '辛' => '乙',
            '丙' => '壬', '壬' => '丙',
            '丁' => '癸', '癸' => '丁',
        ];
        $branchClashes = RuleEvaluator::CLASH;
        $stemElements = RuleEvaluator::STEM_ELEMENTS;
        $sawStemClash = false;
        $sawBranchOnlyClash = false;

        foreach ($files as $file) {
            $monthData = $adapter->loadMonthFile($file);
            $totalDays += $monthData['total_days'];

            foreach ($monthData['days'] as $day) {
                $date = $day['calendar_date'];

                // Evaluasi untuk Profile Water
                $resWater = $evaluator->evaluate([
                    'profile' => $profileWater,
                    'day' => $day,
                ]);

                // Evaluasi untuk Profile Earth
                $resEarth = $evaluator->evaluate([
                    'profile' => $profileEarth,
                    'day' => $day,
                ]);

                $dayStem = mb_substr($day['day_pillar'], 0, 1);
                $dayBranch = mb_substr($day['day_pillar'], 1, 1);
                $personalStemClash = ($stemClashes[$dayStem] ?? null) === '甲';
                $periodOpposite = $branchClashes[$dayBranch] ?? null;
                $periodClash = $periodOpposite === $day['month_branch']
                    || in_array($periodOpposite, $day['year_branches'], true);
                $tongshuPass = in_array('042', $day['yi_ids'], true)
                    && !in_array('042', $day['ji_ids'], true)
                    && $day['path'] === 'yellow';
                $structuralPass = $day['officer_code'] !== '破' && !$periodClash;

                foreach ([
                    'water' => [$profileWater, $resWater],
                    'earth' => [$profileEarth, $resEarth],
                ] as $label => [$profile, $result]) {
                    $jiMatch = ($stemElements[$dayStem] ?? null) === $profile['ji_element'];
                    $openingConflict = $day['forbid_all'] === true && in_array('042', $day['yi_ids'], true);
                    $expectedEligibility = $openingConflict
                        ? 'UNKNOWN'
                        : ((!$personalStemClash && !$jiMatch && $tongshuPass && $structuralPass)
                            ? 'ELIGIBLE'
                            : 'INELIGIBLE');
                    $this->assertEquals(
                        $expectedEligibility,
                        $result['business_eligibility'],
                        "Eligibility {$label} {$date} harus cocok dengan oracle stem-clash v2.3.0"
                    );
                    $this->assertEquals(
                        $personalStemClash ? 'FAIL' : 'PASS',
                        $result['gate_results']['G1'],
                        "G1 {$label} {$date} harus hanya mengikuti batang"
                    );
                }

                if (in_array($date, ['2026-10-13', '2027-06-10', '2027-10-08'], true)) {
                    $this->assertEquals('庚', $dayStem, "Tanggal kontrol {$date} harus tetap berbatang 庚");
                    $this->assertEquals('FAIL', $resWater['gate_results']['G1']);
                    $sawStemClash = true;
                }

                if ($date === '2026-11-16') {
                    $this->assertEquals('甲午', $day['day_pillar'], 'Kontrol branch-only harus tetap 甲午');
                    $this->assertEquals('PASS', $resWater['gate_results']['G1']);
                    $sawBranchOnlyClash = true;
                }
            }
        }

        $this->assertEquals(184, $totalDays, 'Total tanggal dari subset 6 bulan audit harus 184 hari');
        $this->assertTrue($sawStemClash, 'Audit harus mencakup tanggal dengan stem clash 甲↔庚');
        $this->assertTrue($sawBranchOnlyClash, 'Audit harus mencakup kontrol clash cabang lama 子↔午');
    }
}
