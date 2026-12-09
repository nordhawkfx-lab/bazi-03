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
        'arah_personal' => 'Arah Personal',
    ];

    private const GROUPS = [
        'vedic' => [
            'label' => 'Vedic',
            'description' => 'Jyotish, Vastu, dan remedy planet.',
        ],
        'remedy_aromatherapy' => [
            'label' => 'Remedy Aroma Therapy',
            'description' => 'Panduan remedy berbasis aroma.',
        ],
        'remedy_sade_sathi' => [
            'label' => 'Remedy Sade Sathi',
            'description' => 'Pemahaman dan praktik remedy selama periode Sade Sathi.',
        ],
        'esoteric' => [
            'label' => 'Esoteric',
            'description' => 'Praktik esoteris dan tradisi lokal.',
        ],
        'bazi' => [
            'label' => 'BaZi',
            'description' => 'BaZi, bintang, dan tradisi metafisika Cina.',
        ],
        'general' => [
            'label' => 'General',
            'description' => 'Kalender dan panduan umum.',
        ],
    ];

    private const BUILT_IN_GROUPS = [
        'hari_bisnis' => 'bazi',
        'beramal' => 'bazi',
        'arah_personal' => 'bazi',
    ];

    private const REGISTRY_GROUP_MAP = [
        'vedic' => 'vedic',
        'remedy_aromatherapy' => 'remedy_aromatherapy',
        'remedy_sade_sathi' => 'remedy_sade_sathi',
        'jawa' => 'esoteric',
        'cina' => 'bazi',
        'calendar' => 'general',
        'filosofi' => 'general',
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

    /** @return array<string,array{label:string,description:string,options:array<string,string>}> */
    public static function groupedOptions(): array
    {
        $groups = [];
        foreach (self::GROUPS as $groupKey => $meta) {
            $groups[$groupKey] = $meta + ['options' => []];
        }

        foreach (self::BUILT_IN_OPTIONS as $key => $title) {
            $groups[self::BUILT_IN_GROUPS[$key]]['options'][$key] = $title;
        }

        $registryPath = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'data' . DIRECTORY_SEPARATOR . 'registry.json';
        $registryContents = @file_get_contents($registryPath);
        $registry = is_string($registryContents) ? json_decode($registryContents, true) : null;
        if (!is_array($registry) || !isset($registry['sections']) || !is_array($registry['sections'])) {
            throw new RuntimeException('Registry section member tidak dapat dibaca.');
        }

        foreach ($registry['sections'] as $section) {
            if (!is_array($section) || empty($section['active'])) {
                continue;
            }
            $key = $section['key'] ?? null;
            $title = $section['title'] ?? null;
            $groupKey = self::REGISTRY_GROUP_MAP[(string)($section['group'] ?? '')] ?? 'general';
            if (is_string($key) && $key !== '' && is_string($title) && $title !== ''
                && !isset(self::BUILT_IN_OPTIONS[$key])
                && !isset($groups[$groupKey]['options'][$key])) {
                $groups[$groupKey]['options'][$key] = $title;
            }
        }

        return $groups;
    }

    public static function allows(string $sectionKey): bool
    {
        return array_key_exists($sectionKey, self::options());
    }
}
