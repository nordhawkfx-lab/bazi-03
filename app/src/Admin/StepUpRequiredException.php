<?php

declare(strict_types=1);

namespace App\Admin;

final class StepUpRequiredException extends AccessDeniedException
{
    public function __construct(
        string $message = "Tindakan sensitif memerlukan otentikasi ulang (step-up) fresh ≤ 5 menit.",
        int $code = 403,
        ?\Throwable $previous = null
    ) {
        parent::__construct($message, $code, $previous);
    }
}
