<?php

declare(strict_types=1);

namespace App\Security;

final class CsrfService
{
    public function __construct(private readonly string $secret)
    {
    }

    public function newToken(): string
    {
        return bin2hex(random_bytes(32));
    }

    public function isWellFormed(string $token): bool
    {
        return preg_match('/^[a-f0-9]{64}$/', $token) === 1;
    }

    public function forSession(string $rawSessionToken, string $scope): string
    {
        return hash_hmac('sha256', "csrf\0{$scope}\0{$rawSessionToken}", $this->secret);
    }

    public function verifySession(string $submitted, string $rawSessionToken, string $scope): bool
    {
        if (!$this->isWellFormed($submitted) || $rawSessionToken === '') {
            return false;
        }
        return hash_equals($this->forSession($rawSessionToken, $scope), $submitted);
    }

    public function verifyDoubleSubmit(string $submitted, string $cookieToken): bool
    {
        return $this->isWellFormed($submitted)
            && $this->isWellFormed($cookieToken)
            && hash_equals($cookieToken, $submitted);
    }
}
