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
}
