<?php

declare(strict_types=1);

namespace App\Storage;

use InvalidArgumentException;

/**
 * Menjaga seluruh operasi storage tetap berada di PRIVATE_STORAGE_ROOT.
 */
final class SafeStoragePath
{
    public static function relative(string $path): string
    {
        if ($path === '' || str_contains($path, "\0")) {
            throw new InvalidArgumentException('Path storage tidak valid.');
        }

        $normalized = str_replace('\\', '/', $path);
        if (str_starts_with($normalized, '/') || preg_match('/^[A-Za-z]:/', $normalized) === 1) {
            throw new InvalidArgumentException('Path storage harus relatif.');
        }

        $segments = explode('/', $normalized);
        foreach ($segments as $segment) {
            if ($segment === '' || $segment === '.' || $segment === '..') {
                throw new InvalidArgumentException('Path storage mengandung segmen terlarang.');
            }
        }

        return implode('/', $segments);
    }

    public static function identifier(string $id): string
    {
        if (preg_match('/^[A-Za-z0-9_-]{1,128}$/D', $id) !== 1) {
            throw new InvalidArgumentException('Identifier storage tidak valid.');
        }

        return $id;
    }
}
