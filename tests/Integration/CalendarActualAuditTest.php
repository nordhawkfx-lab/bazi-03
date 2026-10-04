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

        // Enam bulan ini adalah subset audit historis dengan expected result yang sudah dikunci.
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
        $waterEligibleDates = [];
        $earthEligibleDates = [];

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
                if ($resWater['business_eligibility'] === 'ELIGIBLE') {
                    $waterEligibleDates[] = $date;
                }

                // Evaluasi untuk Profile Earth
                $resEarth = $evaluator->evaluate([
                    'profile' => $profileEarth,
                    'day' => $day,
                ]);
                if ($resEarth['business_eligibility'] === 'ELIGIBLE') {
                    $earthEligibleDates[] = $date;
                }
            }
        }

        $this->assertEquals(184, $totalDays, 'Total tanggal dari subset 6 bulan audit harus 184 hari');

        // Hasil audit aktual terbukti:
        $expectedWater = [
            '2026-10-13',
            '2026-12-29',
            '2027-03-13',
            '2027-03-29',
            '2027-06-10',
            '2027-10-08',
        ];
        $expectedEarth = [
            '2026-10-13',
            '2026-12-29',
            '2027-03-13',
            '2027-03-29',
            '2027-06-10',
            '2027-06-22',
            '2027-10-08',
        ];

        $this->assertEquals($expectedWater, $waterEligibleDates, 'Tanggal eligible profil water harus 100% cocok dengan audit');
        $this->assertEquals($expectedEarth, $earthEligibleDates, 'Tanggal eligible profil earth harus 100% cocok dengan audit');
    }
}
