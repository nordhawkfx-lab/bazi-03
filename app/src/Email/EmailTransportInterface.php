<?php

declare(strict_types=1);

namespace App\Email;

interface EmailTransportInterface
{
    /**
     * @param array<string, string> $tags
     * @return string ID email dari provider.
     */
    public function send(
        string $to,
        string $subject,
        string $html,
        string $text,
        array $tags,
        string $idempotencyKey
    ): string;
}
