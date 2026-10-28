<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Auth\MemberAccessPeriod;
use InvalidArgumentException;
use RuntimeException;

final class MemberAccessPeriodTest
{
    private function assertEquals(mixed $expected, mixed $actual): void
    {
        if ($expected !== $actual) {
            throw new RuntimeException('Expected ' . var_export($expected, true) . ', got ' . var_export($actual, true));
        }
    }

    public function testNormalizesAllowedRetentionAndClampsMonthEnd(): void
    {
        $period = MemberAccessPeriod::normalize([
            'starts_on' => '2026-08-31',
            'retention_months' => 6,
        ], '2026-10-24');

        $this->assertEquals('2026-08-31', $period['starts_on']);
        $this->assertEquals(6, $period['retention_months']);
        $this->assertEquals('2027-02-28', $period['expires_on']);
        $this->assertEquals('2028-02-29', MemberAccessPeriod::addMonthsClamped('2027-08-31', 6));
    }

    public function testStateUsesExclusiveExpiryBoundaryAndKeepsLegacyAccessible(): void
    {
        $member = ['access_period' => MemberAccessPeriod::normalize([
            'starts_on' => '2026-10-03',
            'retention_months' => 6,
        ], '2026-10-03')];

        $this->assertEquals('scheduled', MemberAccessPeriod::state($member, '2026-10-02'));
        $this->assertEquals('active', MemberAccessPeriod::state($member, '2026-10-03'));
        $this->assertEquals('active', MemberAccessPeriod::state($member, '2027-04-02'));
        $this->assertEquals('expired', MemberAccessPeriod::state($member, '2027-04-03'));
        $this->assertEquals(true, MemberAccessPeriod::canLogin([], '2027-04-03'));
    }

    public function testRejectsUnsupportedRetention(): void
    {
        try {
            MemberAccessPeriod::normalize(['starts_on' => '2026-10-03', 'retention_months' => 9], '2026-10-03');
        } catch (InvalidArgumentException) {
            return;
        }

        throw new RuntimeException('Retention selain 6, 12, atau 24 bulan harus ditolak.');
    }
}
