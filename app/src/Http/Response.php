<?php

declare(strict_types=1);

namespace App\Http;

final class Response
{
    private int $statusCode;
    /** @var array<string, string|array<string>> */
    private array $headers;
    private string $body;

    public function __construct(int $statusCode = 200, array $headers = [], string $body = '')
    {
        $this->statusCode = $statusCode;
        $this->headers = $headers;
        $this->body = $body;
    }

    public static function html(string $html, int $status = 200, array $headers = []): self
    {
        $headers = array_merge(self::securityHeaders(), $headers);
        $headers['Content-Type'] = 'text/html; charset=UTF-8';
        $headers['Cache-Control'] = 'private, no-cache, no-store, must-revalidate';
        return new self($status, $headers, $html);
    }

    public static function json(mixed $data, int $status = 200, array $headers = []): self
    {
        $headers = array_merge(self::securityHeaders(), $headers);
        $headers['Content-Type'] = 'application/json; charset=UTF-8';
        $headers['Cache-Control'] = 'private, no-cache, no-store, must-revalidate';
        $json = json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        return new self($status, $headers, $json !== false ? $json : '{}');
    }

    public static function redirect(string $url, int $status = 303, array $headers = []): self
    {
        $headers = array_merge(self::securityHeaders(), $headers);
        $headers['Location'] = $url;
        $headers['Cache-Control'] = 'private, no-cache, no-store, must-revalidate';
        return new self($status, $headers, '');
    }

    public function getStatusCode(): int
    {
        return $this->statusCode;
    }

    public function getHeaders(): array
    {
        return $this->headers;
    }

    public function getHeader(string $name): ?string
    {
        foreach ($this->headers as $key => $val) {
            if (strcasecmp($key, $name) === 0) {
                return is_array($val) ? implode("\n", $val) : $val;
            }
        }
        return null;
    }

    public function getHeaderArray(string $name): array
    {
        foreach ($this->headers as $key => $val) {
            if (strcasecmp($key, $name) === 0) {
                return is_array($val) ? $val : [$val];
            }
        }
        return [];
    }

    public function getCookie(string $name): ?string
    {
        $cookies = $this->getHeaderArray('Set-Cookie');
        foreach ($cookies as $cookieLine) {
            if (preg_match('/^' . preg_quote($name, '/') . '=([^;]+)/', $cookieLine, $matches)) {
                return rawurldecode($matches[1]);
            }
        }
        return null;
    }

    public function getBody(): string
    {
        return $this->body;
    }

    public function withHeader(string $name, string $value): self
    {
        $clone = clone $this;
        $clone->headers[$name] = $value;
        return $clone;
    }

    public function withCookie(
        string $name,
        string $value,
        int $expires = 0,
        string $path = '/',
        string $domain = '',
        bool $secure = true,
        bool $httpOnly = true,
        string $sameSite = 'Lax'
    ): self {
        $cookieHeader = "{$name}=" . rawurlencode($value);
        if ($expires > 0) {
            $cookieHeader .= '; Expires=' . gmdate('D, d M Y H:i:s T', $expires);
        }
        $cookieHeader .= "; Path={$path}";
        if ($domain !== '') {
            $cookieHeader .= "; Domain={$domain}";
        }
        $isHttps = (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off')
            || (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower((string)$_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https')
            || (getenv('APP_ENV') === 'production');
        if ($secure && $isHttps) {
            $cookieHeader .= '; Secure';
        }
        if ($httpOnly) {
            $cookieHeader .= '; HttpOnly';
        }
        if ($sameSite !== '') {
            $cookieHeader .= "; SameSite={$sameSite}";
        }

        $clone = clone $this;
        $clone->headers['Set-Cookie'][] = $cookieHeader;
        return $clone;
    }

    public function send(): void
    {
        if (!headers_sent()) {
            header_remove('X-Powered-By');
            if (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off') {
                $this->headers['Strict-Transport-Security'] = 'max-age=31536000; includeSubDomains';
            }
            http_response_code($this->statusCode);
            foreach ($this->headers as $name => $values) {
                if (is_array($values)) {
                    foreach ($values as $val) {
                        header("{$name}: {$val}", false);
                    }
                } else {
                    header("{$name}: {$values}", true);
                }
            }
        }
        echo $this->body;
    }

    /** @return array<string,string> */
    private static function securityHeaders(): array
    {
        return [
            'Content-Security-Policy' => "default-src 'self'; base-uri 'none'; object-src 'none'; frame-ancestors 'none'; form-action 'self'; script-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data:; font-src 'self'; connect-src 'self'; frame-src https://www.youtube-nocookie.com",
            'X-Content-Type-Options' => 'nosniff',
            'X-Frame-Options' => 'DENY',
            'X-Robots-Tag' => 'noindex, nofollow, noarchive',
            'Referrer-Policy' => 'no-referrer',
            'Permissions-Policy' => 'camera=(), microphone=(), geolocation=(), payment=(), usb=()',
            'Cross-Origin-Opener-Policy' => 'same-origin',
            'Cross-Origin-Resource-Policy' => 'same-origin',
        ];
    }
}
