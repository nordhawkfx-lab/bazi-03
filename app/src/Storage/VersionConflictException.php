<?php

declare(strict_types=1);

namespace App\Storage;

use RuntimeException;

final class VersionConflictException extends RuntimeException
{
    private int $expectedVersion;
    private int $currentVersion;

    public function __construct(int $expectedVersion, int $currentVersion, string $message = '')
    {
        $msg = $message ?: "Konflik versi: versi yang diharapkan {$expectedVersion}, tetapi versi tersimpan di server adalah {$currentVersion}.";
        parent::__construct($msg, 409);
        $this->expectedVersion = $expectedVersion;
        $this->currentVersion = $currentVersion;
    }

    public function getExpectedVersion(): int
    {
        return $this->expectedVersion;
    }

    public function getCurrentVersion(): int
    {
        return $this->currentVersion;
    }
}
