<?php

declare(strict_types=1);

namespace App\Calendar;

use RuntimeException;

final class CalendarUnavailableException extends RuntimeException
{
    private string $month;

    public function __construct(string $month, string $message = '', ?\Throwable $previous = null)
    {
        $this->month = $month;
        $msg = $message !== '' ? $message : "Data kalender untuk bulan {$month} belum tersedia di sistem.";
        parent::__construct($msg, 503, $previous);
    }

    public function getMonth(): string
    {
        return $this->month;
    }
}
