<?php

declare(strict_types=1);

namespace App\Calendar;

use RuntimeException;

final class HorizonAccessDeniedException extends RuntimeException
{
    private string $month;

    public function __construct(string $month, string $message = '', ?\Throwable $previous = null)
    {
        $this->month = $month;
        $msg = $message !== '' ? $message : "Akses ditolak: Bulan {$month} berada di luar horizon akses 3 bulan.";
        parent::__construct($msg, 403, $previous);
    }

    public function getMonth(): string
    {
        return $this->month;
    }
}
