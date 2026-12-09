<?php

declare(strict_types=1);

namespace App\Content;

use InvalidArgumentException;
use RuntimeException;

final class ContentService
{
    private string $registryPath;
    private string $contentRootDir;
    private HtmlSanitizer $sanitizer;
    private ?array $cachedRegistry = null;

    public const GROUP_LABELS = [
        'calendar' => 'Kalender',
        'cina' => 'Tradisi Cina & BaZi',
        'vedic' => 'Astrologi Weda (Jyotish)',
        'remedy_aromatherapy' => 'Remedy Aroma Therapy',
        'remedy_sade_sathi' => 'Remedy Sade Sathi',
        'jawa' => 'Kearifan Esoteris Jawa',
        'filosofi' => 'Filosofi & Konsep Dasar',
    ];

    public function __construct(
        string $registryPath,
        string $contentRootDir,
        ?HtmlSanitizer $sanitizer = null
    ) {
        $this->registryPath = $registryPath;
        $this->contentRootDir = rtrim($contentRootDir, '/\\');
        $this->sanitizer = $sanitizer ?? new HtmlSanitizer();
    }

    /**
     * Memuat registry panduan secara utuh.
     */
    public function getRegistry(): array
    {
        if ($this->cachedRegistry !== null) {
            return $this->cachedRegistry;
        }

        if (!file_exists($this->registryPath)) {
            throw new RuntimeException("Berkas registry panduan tidak ditemukan: {$this->registryPath}");
        }

        $content = file_get_contents($this->registryPath);
        $data = json_decode($content ?: '', true);

        if (!is_array($data) || !isset($data['sections']) || !is_array($data['sections'])) {
            throw new RuntimeException("Struktur berkas registry tidak sah (wajib memiliki array 'sections').");
        }

        $this->cachedRegistry = $data;
        return $this->cachedRegistry;
    }

    /**
     * Mencari definisi section berdasarkan section_key dari registry.
     */
    public function findSection(string $sectionKey): ?array
    {
        $registry = $this->getRegistry();
        foreach ($registry['sections'] as $sec) {
            if (($sec['key'] ?? '') === $sectionKey) {
                return $sec;
            }
        }
        return null;
    }

    /**
     * Mengambil daftar section yang diizinkan untuk member (tipe 'content' dan 'calendar').
     */
    public function getAllowedSections(array $member): array
    {
        $memberSections = $member['sections'] ?? [];
        $registry = $this->getRegistry();

        $allowed = [];
        foreach ($registry['sections'] as $sec) {
            if (empty($sec['active'])) {
                continue;
            }
            if (in_array($sec['key'], $memberSections, true)) {
                $allowed[] = $sec;
            }
        }

        // Urutkan menurut 'order' ASC, lalu 'key' ASC sebagai tie-break stabil
        usort($allowed, function (array $a, array $b): int {
            $orderDiff = ($a['order'] ?? 0) <=> ($b['order'] ?? 0);
            if ($orderDiff !== 0) {
                return $orderDiff;
            }
            return strcmp($a['key'] ?? '', $b['key'] ?? '');
        });

        return $allowed;
    }

    /**
     * Mengambil daftar section konten artikel yang diizinkan untuk member (hanya tipe 'content').
     */
    public function getContentSections(array $member): array
    {
        $allowed = $this->getAllowedSections($member);
        return array_values(array_filter($allowed, fn(array $s): bool => in_array($s['type'] ?? '', ['content', 'computed'], true)));
    }

    /**
     * Mengelompokkan daftar section konten berdasarkan grup/kategori.
     */
    public function getGroupedContentSections(array $member): array
    {
        $sections = $this->getContentSections($member);
        $grouped = [];

        foreach ($sections as $sec) {
            $group = $sec['group'] ?? 'lainnya';
            $groupLabel = self::GROUP_LABELS[$group] ?? ucfirst($group);

            if (!isset($grouped[$group])) {
                $grouped[$group] = [
                    'group_key' => $group,
                    'group_label' => $groupLabel,
                    'sections' => [],
                ];
            }
            $grouped[$group]['sections'][] = $sec;
        }

        return array_values($grouped);
    }

    /**
     * Memuat dan mensanitasi isi konten artikel untuk member.
     * Mengembalikan null jika section tidak ada di registry atau tidak diizinkan untuk akun member.
     */
    public function loadSectionContent(array $member, string $sectionKey): ?array
    {
        $sec = $this->findSection($sectionKey);
        if (!$sec || empty($sec['active'])) {
            return null;
        }

        // 1. Guard Entitlement: Member wajib memiliki section_key di member.sections
        $memberSections = $member['sections'] ?? [];
        if (!in_array($sectionKey, $memberSections, true)) {
            return null; // Menghasilkan HTTP 404 generik
        }

        if (($sec['type'] ?? '') !== 'content') {
            return null;
        }

        // 2. Traversal guard pada file locator
        $fileLocator = $sec['file_locator'] ?? null;
        if (!$fileLocator || !is_string($fileLocator)) {
            return [
                'section' => $sec,
                'title' => $sec['title'],
                'html' => '',
                'is_empty' => true,
                'empty_reason' => 'Konten sedang disiapkan.',
                'content_version' => $sec['content_version'] ?? '1.0.0',
                'group' => $sec['group'] ?? '',
                'group_label' => self::GROUP_LABELS[$sec['group'] ?? ''] ?? ucfirst($sec['group'] ?? ''),
            ];
        }

        // Verifikasi pattern string locator (tidak boleh memuat '..')
        if (str_contains($fileLocator, '..') || !preg_match('/^[a-zA-Z0-9_.\/-]+$/', $fileLocator)) {
            throw new InvalidArgumentException("File locator mencurigakan atau mengandung path traversal: {$fileLocator}");
        }

        $fullPath = $this->contentRootDir . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $fileLocator);

        if (!file_exists($fullPath) || filesize($fullPath) === 0) {
            return [
                'section' => $sec,
                'title' => $sec['title'],
                'html' => '',
                'is_empty' => true,
                'empty_reason' => 'Konten sedang disiapkan oleh DJ Nordhawk Advisory.',
                'content_version' => $sec['content_version'] ?? '1.0.0',
                'group' => $sec['group'] ?? '',
                'group_label' => self::GROUP_LABELS[$sec['group'] ?? ''] ?? ucfirst($sec['group'] ?? ''),
            ];
        }

        $rawHtml = file_get_contents($fullPath) ?: '';
        $cleanHtml = $this->sanitizer->sanitize($rawHtml);

        return [
            'section' => $sec,
            'title' => $sec['title'],
            'html' => $cleanHtml,
            'is_empty' => false,
            'empty_reason' => null,
            'content_version' => $sec['content_version'] ?? '1.0.0',
            'group' => $sec['group'] ?? '',
            'group_label' => self::GROUP_LABELS[$sec['group'] ?? ''] ?? ucfirst($sec['group'] ?? ''),
        ];
    }
}
