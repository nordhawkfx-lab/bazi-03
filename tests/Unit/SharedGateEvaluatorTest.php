<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\RuleEngine\SharedGateEvaluator;
use RuntimeException;

final class SharedGateEvaluatorTest
{
    private function same(mixed $expected, mixed $actual, string $message): void
    {
        if ($expected !== $actual) {
            throw new RuntimeException($message . ': ' . json_encode([$expected, $actual], JSON_UNESCAPED_UNICODE));
        }
    }

    public function testPersonalClashUsesOnlyFourBidirectionalStemPairs(): void
    {
        $evaluator = new SharedGateEvaluator();
        $pairs = [
            ['甲子', '庚', '庚午', '甲'],
            ['乙丑', '辛', '辛未', '乙'],
            ['丙寅', '壬', '壬申', '丙'],
            ['丁卯', '癸', '癸酉', '丁'],
        ];

        foreach ($pairs as [$leftPillar, $rightStem, $rightPillar, $leftStem]) {
            $forward = $evaluator->evaluate(
                ['natal_day_pillar' => $leftPillar],
                ['day_stem' => $rightStem, 'day_branch' => mb_substr($rightPillar, 1, 1)]
            );
            $this->same('FAIL', $forward['S1'], "{$leftPillar} harus clash dengan {$rightStem}");

            $reverse = $evaluator->evaluate(
                ['natal_day_pillar' => $rightPillar],
                ['day_stem' => $leftStem, 'day_branch' => mb_substr($leftPillar, 1, 1)]
            );
            $this->same('FAIL', $reverse['S1'], "{$rightPillar} harus clash dengan {$leftStem}");
        }
    }

    public function testPersonalClashIgnoresEarthlyBranchAndZodiac(): void
    {
        $evaluator = new SharedGateEvaluator();

        $oldBranchClashOnly = $evaluator->evaluate(
            ['natal_day_pillar' => '甲寅'],
            ['day_stem' => '壬', 'day_branch' => '申']
        );
        $this->same('PASS', $oldBranchClashOnly['S1'], 'Cabang 寅↔申 tidak boleh memicu stem clash');

        $stemClashWithoutBranchClash = $evaluator->evaluate(
            ['natal_day_pillar' => '甲子'],
            ['day_stem' => '庚', 'day_branch' => '辰']
        );
        $this->same('FAIL', $stemClashWithoutBranchClash['S1'], 'Batang 甲↔庚 harus clash tanpa melihat cabang');
    }
}
