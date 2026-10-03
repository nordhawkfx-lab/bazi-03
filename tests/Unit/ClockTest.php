<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Core\FrozenClock;
use App\Core\SystemClock;
use RuntimeException;

final class ClockTest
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

    public function testFrozenClockFixedTimestamp(): void
    {
        $clock = new FrozenClock('2026-10-03T10:30:00Z');

        $this->assertEquals('2026-10-03T10:30:00Z', $clock->utcIso());
        $this->assertEquals('2026-10-03', $clock->localDate());
        $this->assertEquals('2026-10', $clock->localMonth());
    }

    public function testTimezoneDifferencesNearMidnight(): void
    {
        // Pukul 23:30 WIB (UTC 16:30) pada 31 Oktober 2026
        // Di Shanghai (UTC+8), jam sudah 00:30 pada 1 November 2026!
        $clock = new FrozenClock('2026-10-31T16:30:00Z');

        $this->assertEquals('2026-10-31', $clock->localDate(), 'Tanggal lokal WIB harus 31 Oktober');
        $this->assertEquals('2026-11-01', $clock->calendarDate(), 'Tanggal kalender Shanghai harus 1 November');
    }

    public function testSystemClockReturnsValidDates(): void
    {
        $clock = new SystemClock();

        $this->assertTrue(strlen($clock->utcIso()) > 10);
        $this->assertTrue((bool)preg_match('/^\d{4}-\d{2}-\d{2}$/', $clock->localDate()));
        $this->assertTrue((bool)preg_match('/^\d{4}-\d{2}-\d{2}$/', $clock->calendarDate()));
    }
}
