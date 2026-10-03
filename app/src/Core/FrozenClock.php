<?php

declare(strict_types=1);

namespace App\Core;

use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;

/**
 * FrozenClock - Jam statis/injeksi untuk pengetesan deterministik dan fixtures.
 */
final class FrozenClock implements ClockInterface
{
    private DateTimeImmutable $instantUtc;
    private DateTimeZone $tzLocal;
    private DateTimeZone $tzCalendar;

    public function __construct(string|DateTimeImmutable $time = '2026-10-03T00:00:00Z')
    {
        $utc = new DateTimeZone(self::TIMEZONE_UTC);
        if ($time instanceof DateTimeImmutable) {
            $this->instantUtc = $time->setTimezone($utc);
        } else {
            $parsed = DateTimeImmutable::createFromFormat(DateTimeImmutable::RFC3339, $time, $utc)
                ?: DateTimeImmutable::createFromFormat('Y-m-d\TH:i:s\Z', $time, $utc)
                ?: DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $time, $utc);

            if ($parsed === false) {
                // Fallback to general parser
                try {
                    $this->instantUtc = (new DateTimeImmutable($time, $utc))->setTimezone($utc);
                } catch (\Throwable $e) {
                    throw new InvalidArgumentException("Format waktu tidak valid untuk FrozenClock: {$time}", 0, $e);
                }
            } else {
                $this->instantUtc = $parsed->setTimezone($utc);
            }
        }

        $this->tzLocal = new DateTimeZone(self::TIMEZONE_LOCAL);
        $this->tzCalendar = new DateTimeZone(self::TIMEZONE_CALENDAR);
    }

    public function setTime(string|DateTimeImmutable $time): void
    {
        $utc = new DateTimeZone(self::TIMEZONE_UTC);
        if ($time instanceof DateTimeImmutable) {
            $this->instantUtc = $time->setTimezone($utc);
        } else {
            $this->instantUtc = (new DateTimeImmutable($time, $utc))->setTimezone($utc);
        }
    }

    public function setUtc(string|DateTimeImmutable $time): void
    {
        $this->setTime($time);
    }

    public function nowUtc(): DateTimeImmutable
    {
        return $this->instantUtc;
    }

    public function nowLocal(): DateTimeImmutable
    {
        return $this->instantUtc->setTimezone($this->tzLocal);
    }

    public function nowCalendar(): DateTimeImmutable
    {
        return $this->instantUtc->setTimezone($this->tzCalendar);
    }

    public function utcIso(): string
    {
        return $this->instantUtc->format('Y-m-d\TH:i:s\Z');
    }

    public function localDate(): string
    {
        return $this->nowLocal()->format('Y-m-d');
    }

    public function localMonth(): string
    {
        return $this->nowLocal()->format('Y-m');
    }

    public function calendarDate(): string
    {
        return $this->nowCalendar()->format('Y-m-d');
    }
}
