<?php

declare(strict_types=1);

namespace App\Security;

use Throwable;

final class ErrorReporter
{
    public static function report(Throwable $error, string $context): string
    {
        $reference = strtoupper(bin2hex(random_bytes(6)));
        $payload = [
            'event' => 'application_error',
            'reference' => $reference,
            'context' => preg_replace('/[^a-z0-9._-]/i', '_', $context) ?: 'unknown',
            'exception' => $error::class,
            'code' => is_int($error->getCode()) ? $error->getCode() : 0,
            'source' => basename($error->getFile()) . ':' . $error->getLine(),
            'occurred_at_utc' => gmdate('Y-m-d\TH:i:s\Z'),
        ];
        error_log('[blp-error] ' . json_encode($payload, JSON_UNESCAPED_SLASHES));
        return $reference;
    }
}
