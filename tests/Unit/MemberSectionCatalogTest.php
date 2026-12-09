<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Admin\MemberSectionCatalog;
use RuntimeException;

final class MemberSectionCatalogTest
{
    public function testActiveRegistrySectionsAreAvailableForAdminEntitlements(): void
    {
        $projectRoot = dirname(__DIR__, 2);
        $registryPath = $projectRoot . '/app/data/registry.json';
        $registry = json_decode((string)file_get_contents($registryPath), true, 512, JSON_THROW_ON_ERROR);
        $options = MemberSectionCatalog::options();

        foreach ($registry['sections'] as $section) {
            if (empty($section['active'])) {
                continue;
            }
            $key = $section['key'] ?? '';
            if (!is_string($key) || !array_key_exists($key, $options) || !MemberSectionCatalog::allows($key)) {
                throw new RuntimeException("Section aktif {$key} tidak tersedia untuk entitlement admin.");
            }
            if (($section['type'] ?? '') === 'content') {
                $locator = $section['file_locator'] ?? '';
                if (!is_string($locator) || $locator === '' || !is_file($projectRoot . '/app/content/' . $locator)) {
                    throw new RuntimeException("Berkas konten section aktif {$key} tidak ditemukan.");
                }
            }
        }
    }

    public function testUnregisteredLegacySectionIsNotOfferedForNewAssignments(): void
    {
        if (MemberSectionCatalog::allows('remedy_relasi')) {
            throw new RuntimeException('Section remedy_relasi belum memiliki materi registry tetapi masih ditawarkan.');
        }
    }

    public function testRemovedSectionsAreNotOfferedInCatalog(): void
    {
        $removed = [
            'wen_chang',
            'lu_shen',
            'hong_yan',
            'filosofi_5elemen',
            'jawa_weton',
        ];

        foreach ($removed as $key) {
            if (MemberSectionCatalog::allows($key)) {
                throw new RuntimeException("Section '{$key}' seharusnya sudah dihapus dari catalog.");
            }
        }
    }

    public function testOptionsAreSplitIntoSixFrontendGroupsWithoutDuplicates(): void
    {
        $groups = MemberSectionCatalog::groupedOptions();
        if (array_keys($groups) !== ['vedic', 'remedy_aromatherapy', 'remedy_sade_sathi', 'esoteric', 'bazi', 'general']) {
            throw new RuntimeException('Urutan grup entitlement harus Vedic, Remedy Aroma Therapy, Remedy Sade Sathi, Esoteric, BaZi, General.');
        }

        $expectedAromaKeys = [
            'vedic_remedy_aromaterapi_moon_ketu',
            'vedic_remedy_aromaterapi_moon_rahu',
            'vedic_remedy_aromaterapi_moon_saturn',
        ];
        $actualAromaKeys = array_keys($groups['remedy_aromatherapy']['options']);
        sort($expectedAromaKeys);
        sort($actualAromaKeys);
        if ($actualAromaKeys !== $expectedAromaKeys) {
            throw new RuntimeException('Grup Remedy Aroma Therapy harus berisi tepat materi Moon–Rahu, Moon–Ketu, dan Moon–Saturn.');
        }

        $expectedSadeSathiKeys = [
            'vedic_sade_sathi_pengenalan',
            'vedic_sade_sathi_remedy',
            'vedic_sade_sathi_vastu',
            'vedic_sade_sathi_aromaterapi',
        ];
        $actualSadeSathiKeys = array_keys($groups['remedy_sade_sathi']['options']);
        sort($expectedSadeSathiKeys);
        sort($actualSadeSathiKeys);
        if ($actualSadeSathiKeys !== $expectedSadeSathiKeys) {
            throw new RuntimeException('Grup Remedy Sade Sathi harus berisi tepat empat materi Sade Sathi.');
        }

        $registryPath = dirname(__DIR__, 2) . '/app/data/registry.json';
        $registry = json_decode((string)file_get_contents($registryPath), true, 512, JSON_THROW_ON_ERROR);
        foreach ($registry['sections'] as $section) {
            if (($section['group'] ?? '') !== 'vedic' || empty($section['active'])) {
                continue;
            }
            $key = $section['key'] ?? '';
            if (!is_string($key) || !array_key_exists($key, $groups['vedic']['options'])) {
                throw new RuntimeException("Section Vedic {$key} harus tetap berada di grup Vedic.");
            }
        }

        $expectedGroups = [
            'vedic_jupiter' => 'vedic',
            'vedic_remedy_aromaterapi_moon_rahu' => 'remedy_aromatherapy',
            'vedic_remedy_aromaterapi_moon_ketu' => 'remedy_aromatherapy',
            'vedic_remedy_aromaterapi_moon_saturn' => 'remedy_aromatherapy',
            'vedic_sade_sathi_pengenalan' => 'remedy_sade_sathi',
            'vedic_sade_sathi_remedy' => 'remedy_sade_sathi',
            'vedic_sade_sathi_vastu' => 'remedy_sade_sathi',
            'vedic_sade_sathi_aromaterapi' => 'remedy_sade_sathi',
            'puasa_apit_weton' => 'esoteric',
            'remedy_bisnis' => 'bazi',
            'hari_bisnis' => 'bazi',
            'beramal' => 'bazi',
            'arah_personal' => 'bazi',
            'cara_berdoa' => 'general',
        ];
        $seen = [];
        foreach ($groups as $groupKey => $group) {
            foreach ($group['options'] as $key => $_label) {
                if (isset($seen[$key])) {
                    throw new RuntimeException("Section {$key} muncul di lebih dari satu grup.");
                }
                $seen[$key] = $groupKey;
            }
        }

        $catalogKeys = array_keys(MemberSectionCatalog::options());
        $groupedKeys = array_keys($seen);
        sort($catalogKeys);
        sort($groupedKeys);
        if ($catalogKeys !== $groupedKeys) {
            throw new RuntimeException('Daftar section bergrup tidak sama dengan catalog entitlement.');
        }
        foreach ($expectedGroups as $key => $groupKey) {
            if (($seen[$key] ?? null) !== $groupKey) {
                throw new RuntimeException("Section {$key} seharusnya berada di grup {$groupKey}.");
            }
        }
    }

}
