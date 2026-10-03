<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\RuleEngine\RuleEvaluator;
use RuntimeException;

final class RuleEvaluatorTest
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

    public function testSyntheticFixturesFullAgreement(): void
    {
        $fixturePath = dirname(__DIR__, 2) . '/docs/BaZi-Antigravity-v0_5/fixtures/synthetic-v0_5.json';
        $this->assertTrue(file_exists($fixturePath), "Fixture berkas synthetic-v0_5.json harus ada: {$fixturePath}");

        $content = file_get_contents($fixturePath);
        $pack = json_decode($content ?: '', true);
        $this->assertTrue(is_array($pack), 'Fixture JSON harus valid array');

        $evaluator = new RuleEvaluator();
        $casesEvaluated = 0;

        foreach ($pack['cases'] as $case) {
            $caseId = $case['id'];
            $input = $case['input'];
            $expected = $case['expected'];

            $result = $evaluator->evaluate($input);

            foreach ($expected as $key => $expectedValue) {
                $actualValue = $result[$key] ?? null;
                $this->assertEquals(
                    $expectedValue,
                    $actualValue,
                    "Kasus {$caseId} ketidakcocokan pada field '{$key}'"
                );
            }
            $casesEvaluated++;
        }

        // Uji time_cases untuk horizon 3 bulan Asia/Jakarta
        foreach ($pack['time_cases'] as $timeCase) {
            $caseId = $timeCase['id'];
            $instant = $timeCase['server_instant'];
            $expectedMonths = $timeCase['expected_months'];

            $actualMonths = RuleEvaluator::accessMonths($instant);
            $this->assertEquals(
                $expectedMonths,
                $actualMonths,
                "Time case {$caseId} ketidakcocokan horizon bulan"
            );
            $casesEvaluated++;
        }

        $this->assertEquals(42, $casesEvaluated, 'Tepat 42 kasus uji sintetis harus lolos');
    }
}
