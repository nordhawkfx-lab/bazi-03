<?php

declare(strict_types=1);

namespace App\Admin;

use RuntimeException;

class AccessDeniedException extends RuntimeException
{
    public function __construct(string $message = "Akses ditolak.", int $code = 403, ?\Throwable $previous = null)
    {
        parent::__construct($message, $code, $previous);
    }
}
