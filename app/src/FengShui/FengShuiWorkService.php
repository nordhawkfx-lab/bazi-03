<?php

declare(strict_types=1);

namespace App\FengShui;

use App\Calendar\TongshuTranslator;
use InvalidArgumentException;
use RuntimeException;

/**
 * Rule Engine Deterministik untuk Feng Shui Meja Kerja & Lingkungan Fisik.
 * Menghitung Ba Zhai Ming Gua, arah Yong Shen/Ji Shen, dan Bintang Penolong Gui Ren
 * secara murni tanpa LLM atau API eksternal.
 */
final class FengShuiWorkService
{
    private array $rulepack;
    private string $rulepackPath;

    public const ALLOWED_MING_GUA = [1, 2, 3, 4, 6, 7, 8, 9];
    public const FAVORABLE_STARS = ['sheng_qi', 'tian_yi', 'yan_nian', 'fu_wei'];
    public const UNFAVORABLE_STARS = ['huo_hai', 'wu_gui', 'liu_sha', 'jue_ming'];
    public const ALL_DIRECTIONS = [
        'north', 'northeast', 'east', 'southeast',
        'south', 'southwest', 'west', 'northwest'
    ];
    private const EARTHLY_BRANCHES = [
        '子', '丑', '寅', '卯', '辰', '巳',
        '午', '未', '申', '酉', '戌', '亥',
    ];

    public function __construct(?string $rulepackPath = null)
    {
        $this->rulepackPath = $rulepackPath ?? (dirname(__DIR__, 2) . '/data/fengshui/workspace-rules-v1.json');
        $this->rulepack = $this->loadAndValidateRulepack($this->rulepackPath);
    }

    /**
     * Memuat dan memvalidasi struktur rulepack secara ketat.
     * Gagal closed (RuntimeException) bila format data tidak lengkap atau korup.
     */
    private function loadAndValidateRulepack(string $path): array
    {
        if (!file_exists($path)) {
            throw new RuntimeException("Berkas rulepack Feng Shui tidak ditemukan: {$path}");
        }

        $raw = file_get_contents($path);
        $data = json_decode($raw ?: '', true);

        if (!is_array($data)) {
            throw new RuntimeException("Berkas rulepack Feng Shui korup atau bukan JSON yang valid.");
        }

        $kuas = $data['kua_definitions'] ?? null;
        if (!is_array($kuas)) {
            throw new RuntimeException("Rulepack wajib memiliki objek 'kua_definitions'.");
        }

        foreach (self::ALLOWED_MING_GUA as $kuaNum) {
            $key = (string)$kuaNum;
            if (!isset($kuas[$key]) || !is_array($kuas[$key])) {
                throw new RuntimeException("Rulepack kehilangan definisi Ming Gua {$kuaNum}.");
            }

            $kua = $kuas[$key];
            if (($kua['number'] ?? null) !== $kuaNum) {
                throw new RuntimeException("Field 'number' Ming Gua {$kuaNum} tidak valid.");
            }

            if (empty($kua['trigram']) || empty($kua['group']) || empty($kua['palace_direction'])) {
                throw new RuntimeException("Metadata Ming Gua {$kuaNum} tidak lengkap.");
            }
            if (!in_array($kua['palace_direction'], self::ALL_DIRECTIONS, true)) {
                throw new RuntimeException("Arah istana Ming Gua {$kuaNum} tidak valid.");
            }

            $dirs = $kua['directions'] ?? null;
            if (!is_array($dirs) || count($dirs) !== 8) {
                throw new RuntimeException("Ming Gua {$kuaNum} wajib memiliki tepat 8 arah.");
            }

            foreach (self::ALL_DIRECTIONS as $dirKey) {
                if (!isset($dirs[$dirKey])) {
                    throw new RuntimeException("Arah '{$dirKey}' hilang pada Ming Gua {$kuaNum}.");
                }
            }

            // Validasi 4 favorable & 4 unfavorable unik
            $stars = array_values($dirs);
            $favCount = count(array_intersect($stars, self::FAVORABLE_STARS));
            $unfavCount = count(array_intersect($stars, self::UNFAVORABLE_STARS));

            if ($favCount !== 4 || $unfavCount !== 4) {
                throw new RuntimeException("Ming Gua {$kuaNum} wajib memiliki tepat 4 arah positif dan 4 arah negatif.");
            }

            if (count(array_unique($stars)) !== 8) {
                throw new RuntimeException("Ming Gua {$kuaNum} memiliki bintang duplikat dalam 8 arah.");
            }
        }

        // Validasi metadata delapan bintang yang dirujuk oleh setiap Ming Gua.
        $starDefinitions = $data['stars'] ?? null;
        if (!is_array($starDefinitions)) {
            throw new RuntimeException("Rulepack wajib memiliki objek 'stars'.");
        }

        $expectedStars = array_merge(self::FAVORABLE_STARS, self::UNFAVORABLE_STARS);
        foreach ($expectedStars as $starKey) {
            $star = $starDefinitions[$starKey] ?? null;
            if (!is_array($star)) {
                throw new RuntimeException("Definisi bintang '{$starKey}' hilang dalam rulepack.");
            }

            foreach (['name', 'hanzi', 'meaning', 'description', 'quality'] as $field) {
                if (!is_string($star[$field] ?? null) || trim($star[$field]) === '') {
                    throw new RuntimeException("Field '{$field}' bintang '{$starKey}' tidak valid.");
                }
            }

            $expectedQuality = in_array($starKey, self::FAVORABLE_STARS, true)
                ? 'favorable'
                : 'unfavorable';
            if ($star['quality'] !== $expectedQuality) {
                throw new RuntimeException("Quality bintang '{$starKey}' tidak sesuai.");
            }

            if ($expectedQuality === 'favorable') {
                $expectedRank = array_search($starKey, self::FAVORABLE_STARS, true) + 1;
                if (($star['rank'] ?? null) !== $expectedRank) {
                    throw new RuntimeException("Rank bintang '{$starKey}' tidak valid.");
                }
            }
        }

        // Validasi elemen
        $elements = $data['elements'] ?? null;
        if (!is_array($elements)) {
            throw new RuntimeException("Rulepack wajib memiliki mapping 'elements'.");
        }

        $requiredElements = ['wood', 'fire', 'earth', 'metal', 'water'];
        foreach ($requiredElements as $elem) {
            if (!isset($elements[$elem]) || !is_array($elements[$elem])) {
                throw new RuntimeException("Definisi elemen '{$elem}' hilang dalam rulepack.");
            }
            if (empty($elements[$elem]['directions']) || !is_array($elements[$elem]['directions'])) {
                throw new RuntimeException("Arah elemen '{$elem}' tidak boleh kosong.");
            }

            if (!is_string($elements[$elem]['label'] ?? null) || trim($elements[$elem]['label']) === '') {
                throw new RuntimeException("Label elemen '{$elem}' tidak valid.");
            }

            $elementDirections = $elements[$elem]['directions'];
            foreach ($elementDirections as $direction) {
                if (!is_string($direction) || !in_array($direction, self::ALL_DIRECTIONS, true)) {
                    throw new RuntimeException("Arah elemen '{$elem}' tidak dikenal.");
                }
            }
            if (count(array_unique($elementDirections)) !== count($elementDirections)) {
                throw new RuntimeException("Arah elemen '{$elem}' tidak boleh duplikat.");
            }

            foreach (['activations', 'reduce'] as $listKey) {
                if (!$this->isNonEmptyStringList($elements[$elem][$listKey] ?? null)) {
                    throw new RuntimeException("Daftar '{$listKey}' elemen '{$elem}' tidak valid.");
                }
            }
        }

        // Validasi branch directions
        $branches = $data['branch_directions'] ?? null;
        if (!is_array($branches) || count($branches) !== 12) {
            throw new RuntimeException("Rulepack wajib memiliki mapping tepat 12 Cabang Bumi ke arah mata angin.");
        }
        foreach (self::EARTHLY_BRANCHES as $branch) {
            $direction = $branches[$branch] ?? null;
            if (!is_string($direction) || !in_array($direction, self::ALL_DIRECTIONS, true)) {
                throw new RuntimeException("Mapping arah Cabang Bumi '{$branch}' tidak valid.");
            }
        }

        if (!$this->isNonEmptyStringList($data['general_practices'] ?? null)) {
            throw new RuntimeException("Rulepack wajib memiliki daftar 'general_practices' yang valid.");
        }

        return $data;
    }

    private function isNonEmptyStringList(mixed $value): bool
    {
        if (!is_array($value) || $value === []) {
            return false;
        }

        foreach ($value as $item) {
            if (!is_string($item) || trim($item) === '') {
                return false;
            }
        }

        return array_is_list($value);
    }

    /**
     * Membangun DTO analisis Feng Shui Kerja lengkap untuk seorang member.
     */
    public function buildForMember(array $member): array
    {
        $missingFields = [];

        // 1. Validasi keberadaan Ming Gua
        $mingGuaRaw = $member['feng_shui_profile']['ming_gua'] ?? ($member['ming_gua'] ?? null);
        $mingGua = null;

        if ($mingGuaRaw === null || $mingGuaRaw === '') {
            $missingFields[] = 'ming_gua';
        } else {
            $parsed = filter_var($mingGuaRaw, FILTER_VALIDATE_INT);
            if ($parsed === false || !in_array($parsed, self::ALLOWED_MING_GUA, true)) {
                $missingFields[] = 'ming_gua';
            } else {
                $mingGua = $parsed;
            }
        }

        // 2. Validasi pilar hari natal
        $natalDayPillar = trim((string)($member['natal_day_pillar'] ?? ''));
        if ($natalDayPillar === '') {
            $missingFields[] = 'natal_day_pillar';
        }

        // 3. Validasi Yong Shen & Ji Shen
        $yongShenArray = (array)($member['yong_shen'] ?? []);
        $yongElement = !empty($yongShenArray) ? (string)$yongShenArray[0] : '';
        if ($yongElement === '' || !isset($this->rulepack['elements'][$yongElement])) {
            $missingFields[] = 'yong_shen';
        }

        $jiShenArray = (array)($member['ji_shen'] ?? []);
        $jiElement = !empty($jiShenArray) ? (string)$jiShenArray[0] : '';
        if ($jiElement === '' || !isset($this->rulepack['elements'][$jiElement])) {
            $missingFields[] = 'ji_shen';
        }

        // Jika ada field esensial yang belum lengkap, kembalikan empty state
        if (!empty($missingFields)) {
            return [
                'available' => false,
                'missing_fields' => $missingFields,
                'empty_message' => in_array('ming_gua', $missingFields, true)
                    ? 'Ming Gua belum ditetapkan oleh admin.'
                    : 'Data profil BaZi belum lengkap.',
                'ming_gua' => null,
                'bazhai' => null,
                'yong_shen' => null,
                'ji_shen' => null,
                'gui_ren' => [],
                'bazi_gui_ren_directions' => [],
                'general_practices' => $this->rulepack['general_practices'] ?? [],
            ];
        }

        // 4. Data Ba Zhai Ming Gua
        $kuaData = $this->rulepack['kua_definitions'][(string)$mingGua];
        $kuaDirs = $kuaData['directions'];

        // 5. Data Elemen Ji Shen & arahnya (untuk evaluasi konflik)
        $jiData = $this->rulepack['elements'][$jiElement];
        $jiDirections = (array)$jiData['directions'];

        // 6. Evaluasi 4 Arah Favorable Ba Zhai sesuai ranking
        $favorable = [];
        $bazhaiTianYiDirection = null;
        $bazhaiTianYiDirectionLabel = null;

        foreach (self::FAVORABLE_STARS as $starKey) {
            $starMeta = $this->rulepack['stars'][$starKey];
            // Cari arah yang memiliki bintang ini
            $matchedDir = null;
            foreach ($kuaDirs as $dirName => $assignedStar) {
                if ($assignedStar === $starKey) {
                    $matchedDir = $dirName;
                    break;
                }
            }

            if ($matchedDir === null) {
                continue;
            }

            $conflicts = in_array($matchedDir, $jiDirections, true);
            $dirLabel = TongshuTranslator::direction($matchedDir);

            if ($starKey === 'tian_yi') {
                $bazhaiTianYiDirection = $matchedDir;
                $bazhaiTianYiDirectionLabel = $dirLabel;
            }

            $favorable[] = [
                'key' => $starKey,
                'star_name' => $starMeta['name'],
                'star_hanzi' => $starMeta['hanzi'],
                'purpose' => $starMeta['meaning'],
                'description' => $starMeta['description'],
                'rank' => $starMeta['rank'],
                'direction' => $matchedDir,
                'direction_label' => $dirLabel,
                'conflicts_with_ji' => $conflicts,
                'conflict_note' => $conflicts
                    ? "Arah ini beririsan dengan arah elemen Ji Shen (" . TongshuTranslator::element($jiElement) . ")."
                    : null,
            ];
        }

        // 7. Tentukan Rekomendasi Arah Hadap Utama (Sheng Qi -> Tian Yi -> Yan Nian -> Fu Wei yang tidak konflik)
        $primaryDirection = null;
        $primaryDirectionLabel = null;
        $primaryStarKey = null;
        $primaryStarName = null;

        foreach ($favorable as $item) {
            if (!$item['conflicts_with_ji']) {
                $primaryDirection = $item['direction'];
                $primaryDirectionLabel = $item['direction_label'];
                $primaryStarKey = $item['key'];
                $primaryStarName = $item['star_name'];
                break;
            }
        }

        // 8. Evaluasi 4 Arah Unfavorable Ba Zhai
        $unfavorable = [];
        foreach (self::UNFAVORABLE_STARS as $starKey) {
            $starMeta = $this->rulepack['stars'][$starKey];
            $matchedDir = null;
            foreach ($kuaDirs as $dirName => $assignedStar) {
                if ($assignedStar === $starKey) {
                    $matchedDir = $dirName;
                    break;
                }
            }

            if ($matchedDir !== null) {
                $unfavorable[] = [
                    'key' => $starKey,
                    'star_name' => $starMeta['name'],
                    'star_hanzi' => $starMeta['hanzi'],
                    'meaning' => $starMeta['meaning'],
                    'description' => $starMeta['description'],
                    'direction' => $matchedDir,
                    'direction_label' => TongshuTranslator::direction($matchedDir),
                ];
            }
        }

        // 9. Data Yong Shen
        $yongData = $this->rulepack['elements'][$yongElement];
        $yongDirections = (array)$yongData['directions'];

        // 10. Data Gui Ren berdasarkan batang hari natal
        $guiRenBranches = TongshuTranslator::tianYiForNatalPillar($natalDayPillar);
        $guiRenList = [];
        $baziGuiRenDirections = [];

        foreach ($guiRenBranches as $br) {
            $hanzi = $br['hanzi'] ?? '';
            $dirKey = $this->rulepack['branch_directions'][$hanzi] ?? null;
            $dirLabel = TongshuTranslator::direction($dirKey);

            if ($dirKey !== null) {
                $baziGuiRenDirections[] = $dirKey;
            }

            $guiRenList[] = [
                'branch_hanzi' => $hanzi,
                'branch_reading' => $br['reading'] ?? '',
                'animal' => $br['animal'] ?? '',
                'direction' => $dirKey,
                'direction_label' => $dirLabel,
                'label' => sprintf('%s (%s) — %s', $br['animal'] ?? '', $br['reading'] ?? '', $dirLabel),
            ];
        }

        $baziGuiRenDirections = array_values(array_unique($baziGuiRenDirections));

        return [
            'available' => true,
            'missing_fields' => [],
            'ming_gua' => [
                'number' => $mingGua,
                'trigram' => $kuaData['trigram'],
                'hanzi' => $kuaData['hanzi'],
                'group' => $kuaData['group'],
                'group_label' => $kuaData['group_label'],
                'palace_direction' => $kuaData['palace_direction'],
                'palace_direction_label' => TongshuTranslator::direction($kuaData['palace_direction']),
            ],
            'bazhai' => [
                'favorable' => $favorable,
                'unfavorable' => $unfavorable,
                'primary_facing_direction' => $primaryDirection,
                'primary_facing_direction_label' => $primaryDirectionLabel,
                'primary_star_key' => $primaryStarKey,
                'primary_star_name' => $primaryStarName,
                'bazhai_tian_yi_direction' => $bazhaiTianYiDirection,
                'bazhai_tian_yi_direction_label' => $bazhaiTianYiDirectionLabel,
                'all_directions' => $kuaDirs,
            ],
            'yong_shen' => [
                'element' => $yongElement,
                'element_label' => TongshuTranslator::element($yongElement),
                'directions' => $yongDirections,
                'directions_label' => implode(', ', array_map([TongshuTranslator::class, 'direction'], $yongDirections)),
                'sector_placement' => $yongData['sector_placement'] ?? null,
                'sector_note' => $yongData['sector_note'] ?? null,
                'activations' => $yongData['activations'] ?? [],
            ],
            'ji_shen' => [
                'element' => $jiElement,
                'element_label' => TongshuTranslator::element($jiElement),
                'directions' => $jiDirections,
                'directions_label' => implode(', ', array_map([TongshuTranslator::class, 'direction'], $jiDirections)),
                'sector_placement' => $jiData['sector_placement'] ?? null,
                'sector_note' => $jiData['sector_note'] ?? null,
                'reduce' => $jiData['reduce'] ?? [],
            ],
            'gui_ren' => $guiRenList,
            'bazi_gui_ren_directions' => $baziGuiRenDirections,
            'general_practices' => $this->rulepack['general_practices'] ?? [],
        ];
    }

    public function getRulepack(): array
    {
        return $this->rulepack;
    }
}
