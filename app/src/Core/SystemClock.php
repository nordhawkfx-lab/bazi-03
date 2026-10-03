<?php

declare(strict_types=1);

namespace App\Core;

use DateTimeImmutable;
use DateTimeZone;

final class SystemClock implements ClockInterface
{
    private DateTimeZone $tzUtc;
    private DateTimeZone $tzLocal;
    private DateTimeZone $tzCalendar;

    public function __construct()
    {
        $this->tzUtc = new DateTimeZone(self::TIMEZONE_UTC);
        $this->tzLocal = new DateTimeZone(self::TIMEZONE_LOCAL);
        $this->tzCalendar = new DateTimeZone(self::TIMEZONE_CALENDAR);
    }

    public function nowUtc(): DateTimeImmutable
    {
        return new DateTimeImmutable('now', $this->tzUtc);
    }

    public function nowLocal(): DateTimeImmutable
    {
        return (new DateTimeImmutable('now', $this->tzUtc))->setTimezone($this->tzLocal);
    }

    public function nowCalendar(): DateTimeImmutable
    {
        return (new DateTimeImmutable('now', $this->tzUtc))->setTimezone($this->tzCalendar);
    }

    public function utcIso(): string
    {
        return $this->nowUtc()->format('Y-m-d\TH:i:s\Z');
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
