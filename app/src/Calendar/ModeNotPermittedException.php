<?php

declare(strict_types=1);

namespace App\Calendar;

use RuntimeException;

final class ModeNotPermittedException extends RuntimeException
{
    public function __construct(string $mode, string $message = '', ?\Throwable $previous = null)
    {
        $msg = $message !== '' ? $message : "Mode '{$mode}' tidak diizinkan atau akun Anda tidak memiliki hak section terkait.";
        parent::__construct($msg, 404, $previous);
    }
}
