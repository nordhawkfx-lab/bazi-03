<?php

declare(strict_types=1);

namespace App\Admin;

use RuntimeException;

/** Shared source of member entitlement options for admin UI and validation. */
final class MemberSectionCatalog
{
    /** Sections provided by dedicated calendar or star modules rather than content files. */
    private const BUILT_IN_OPTIONS = [
        'hari_bisnis' => 'Kalender Buka Usaha',
        'beramal' => 'Kalender Beramal',
        'tai_ji' => 'Bintang Tai Ji',
        'yang_ren' => 'Bintang Yang Ren',
    ];

    private static ?array $options = null;

    /** @return array<string,string> Section key mapped to its admin label. */
    public static function options(): array
    {
        if (self::$options !== null) {
            return self::$options;
        }

        $registryPath = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'data' . DIRECTORY_SEPARATOR . 'registry.json';
        $registryContents = @file_get_contents($registryPath);
        $registry = is_string($registryContents) ? json_decode($registryContents, true) : null;
        if (!is_array($registry) || !isset($registry['sections']) || !is_array($registry['sections'])) {
            throw new RuntimeException('Registry section member tidak dapat dibaca.');
        }

        $options = self::BUILT_IN_OPTIONS;
        foreach ($registry['sections'] as $section) {
            if (!is_array($section) || empty($section['active'])) {
                continue;
            }
            $key = $section['key'] ?? null;
            $title = $section['title'] ?? null;
            if (is_string($key) && $key !== '' && is_string($title) && $title !== '' && !isset($options[$key])) {
                $options[$key] = $title;
            }
        }

        self::$options = $options;
        return self::$options;
    }

    public static function allows(string $sectionKey): bool
    {
        return array_key_exists($sectionKey, self::options());
    }
}
