<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\FengShui\FengShuiWorkService;
use RuntimeException;

final class FengShuiWorkServiceTest
{
    private FengShuiWorkService $service;

    private function assertTrue(bool $condition, string $msg = 'Assertion failed'): void
    {
        if (!$condition) {
            throw new RuntimeException($msg);
        }
    }

    private function assertFalse(bool $condition, string $msg = 'Assertion failed'): void
    {
        if ($condition) {
            throw new RuntimeException($msg);
        }
    }

    private function assertEquals(mixed $expected, mixed $actual, string $msg = ''): void
    {
        if ($expected !== $actual) {
            throw new RuntimeException(
                ($msg ? $msg . ': ' : '') . "Expected " . var_export($expected, true) . ", got " . var_export($actual, true)
            );
        }
    }

    private function assertRulepackRejected(callable $mutator, string $msg): void
    {
        $sourcePath = dirname(__DIR__, 2) . '/app/data/fengshui/workspace-rules-v1.json';
        $rulepack = json_decode((string)file_get_contents($sourcePath), true, 512, JSON_THROW_ON_ERROR);
        $mutator($rulepack);

        $tempPath = tempnam(sys_get_temp_dir(), 'fengshui-rulepack-');
        if ($tempPath === false) {
            throw new RuntimeException('Failed to create temporary rulepack file.');
        }

        file_put_contents(
            $tempPath,
            json_encode($rulepack, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)
        );

        $rejected = false;
        try {
            new FengShuiWorkService($tempPath);
        } catch (RuntimeException) {
            $rejected = true;
        } finally {
            @unlink($tempPath);
        }

        $this->assertTrue($rejected, $msg);
    }

    public function setUp(): void
    {
        $this->service = new FengShuiWorkService();
    }

    /**
     * 1. Delapan Ming Gua menghasilkan trigram dan grup yang benar.
     */
    public function testEightMingGuaTrigramAndGroup(): void
    {
        $expected = [
            1 => ['trigram' => 'Kan', 'group' => 'east', 'group_label' => 'Grup Timur'],
            2 => ['trigram' => 'Kun', 'group' => 'west', 'group_label' => 'Grup Barat'],
            3 => ['trigram' => 'Zhen', 'group' => 'east', 'group_label' => 'Grup Timur'],
            4 => ['trigram' => 'Xun', 'group' => 'east', 'group_label' => 'Grup Timur'],
            6 => ['trigram' => 'Qian', 'group' => 'west', 'group_label' => 'Grup Barat'],
            7 => ['trigram' => 'Dui', 'group' => 'west', 'group_label' => 'Grup Barat'],
            8 => ['trigram' => 'Gen', 'group' => 'west', 'group_label' => 'Grup Barat'],
            9 => ['trigram' => 'Li', 'group' => 'east', 'group_label' => 'Grup Timur'],
        ];

        foreach ($expected as $gua => $meta) {
            $member = [
                'natal_day_pillar' => '甲子',
                'yong_shen' => ['wood'],
                'ji_shen' => ['metal'],
                'feng_shui_profile' => ['ming_gua' => $gua],
            ];
            $dto = $this->service->buildForMember($member);
            $this->assertTrue($dto['available'], "Gua {$gua} should be available");
            $this->assertEquals($meta['trigram'], $dto['ming_gua']['trigram'], "Gua {$gua} trigram");
            $this->assertEquals($meta['group'], $dto['ming_gua']['group'], "Gua {$gua} group");
            $this->assertEquals($meta['group_label'], $dto['ming_gua']['group_label'], "Gua {$gua} group label");
        }
    }

    /**
     * 2. Setiap Ming Gua memiliki delapan arah unik.
     */
    public function testEachMingGuaHasEightUniqueDirections(): void
    {
        $rulepack = $this->service->getRulepack();
        foreach (FengShuiWorkService::ALLOWED_MING_GUA as $gua) {
            $kua = $rulepack['kua_definitions'][(string)$gua];
            $dirs = $kua['directions'];
            $this->assertEquals(8, count($dirs), "Gua {$gua} must have 8 direction entries");
            $uniqueStars = array_unique(array_values($dirs));
            $this->assertEquals(8, count($uniqueStars), "Gua {$gua} must have 8 unique stars across directions");
        }
    }

    /**
     * 3. Setiap Ming Gua memiliki tepat empat arah favorable.
     */
    public function testEachMingGuaHasExactlyFourFavorableDirections(): void
    {
        foreach (FengShuiWorkService::ALLOWED_MING_GUA as $gua) {
            $member = [
                'natal_day_pillar' => '甲子',
                'yong_shen' => ['wood'],
                'ji_shen' => ['metal'],
                'feng_shui_profile' => ['ming_gua' => $gua],
            ];
            $dto = $this->service->buildForMember($member);
            $this->assertEquals(4, count($dto['bazhai']['favorable']), "Gua {$gua} must have 4 favorable directions");
            $this->assertEquals(4, count($dto['bazhai']['unfavorable']), "Gua {$gua} must have 4 unfavorable directions");
        }
    }

    /**
     * 4. Golden case Kua 1:
     *    Sheng Qi = Tenggara
     *    Tian Yi = Timur
     *    Yan Nian = Selatan
     *    Fu Wei = Utara
     */
    public function testGoldenCaseKuaOne(): void
    {
        $member = [
            'natal_day_pillar' => '甲子',
            'yong_shen' => ['wood'],
            'ji_shen' => ['metal'],
            'feng_shui_profile' => ['ming_gua' => 1],
        ];

        $dto = $this->service->buildForMember($member);
        $favMap = [];
        foreach ($dto['bazhai']['favorable'] as $item) {
            $favMap[$item['key']] = [
                'direction' => $item['direction'],
                'label' => $item['direction_label'],
            ];
        }

        $this->assertEquals('southeast', $favMap['sheng_qi']['direction']);
        $this->assertEquals('Tenggara', $favMap['sheng_qi']['label']);

        $this->assertEquals('east', $favMap['tian_yi']['direction']);
        $this->assertEquals('Timur', $favMap['tian_yi']['label']);

        $this->assertEquals('south', $favMap['yan_nian']['direction']);
        $this->assertEquals('Selatan', $favMap['yan_nian']['label']);

        $this->assertEquals('north', $favMap['fu_wei']['direction']);
        $this->assertEquals('Utara', $favMap['fu_wei']['label']);

        // Ba Zhai Tian Yi direction check
        $this->assertEquals('east', $dto['bazhai']['bazhai_tian_yi_direction']);
    }

    /**
     * 5. Yong Wood = Timur/Tenggara.
     */
    public function testYongWoodDirections(): void
    {
        $member = [
            'natal_day_pillar' => '甲子',
            'yong_shen' => ['wood'],
            'ji_shen' => ['fire'],
            'feng_shui_profile' => ['ming_gua' => 1],
        ];

        $dto = $this->service->buildForMember($member);
        $this->assertEquals(['east', 'southeast'], $dto['yong_shen']['directions']);
        $this->assertEquals('Kayu', $dto['yong_shen']['element_label']);
        $this->assertTrue(count($dto['yong_shen']['activations']) >= 2, 'Wood activations should be present');
    }

    /**
     * 6. Ji Metal = Barat/Barat Laut.
     */
    public function testJiMetalDirections(): void
    {
        $member = [
            'natal_day_pillar' => '甲子',
            'yong_shen' => ['wood'],
            'ji_shen' => ['metal'],
            'feng_shui_profile' => ['ming_gua' => 1],
        ];

        $dto = $this->service->buildForMember($member);
        $this->assertEquals(['west', 'northwest'], $dto['ji_shen']['directions']);
        $this->assertEquals('Logam', $dto['ji_shen']['element_label']);
        $this->assertTrue(count($dto['ji_shen']['reduce']) >= 2, 'Metal reduce suggestions should be present');
    }

    /**
     * 7. Batang 丙/丁 menghasilkan cabang Gui Ren 亥/酉 dan arah Barat Laut/Barat.
     */
    public function testDayStemBingDingProducesGuiRenBranchesAndDirections(): void
    {
        $member = [
            'natal_day_pillar' => '丙子',
            'yong_shen' => ['wood'],
            'ji_shen' => ['metal'],
            'feng_shui_profile' => ['ming_gua' => 1],
        ];

        $dto = $this->service->buildForMember($member);
        $branches = array_column($dto['gui_ren'], 'branch_hanzi');
        $this->assertTrue(in_array('亥', $branches, true), "Hai should be in Gui Ren for Bing");
        $this->assertTrue(in_array('酉', $branches, true), "You should be in Gui Ren for Bing");

        $dirs = $dto['bazi_gui_ren_directions'];
        $this->assertTrue(in_array('northwest', $dirs, true), "Northwest should be in Gui Ren directions for Hai");
        $this->assertTrue(in_array('west', $dirs, true), "West should be in Gui Ren directions for You");

        // Format label: "Ayam (You) — Barat; Babi (Hai) — Barat Laut"
        $labels = array_column($dto['gui_ren'], 'label');
        $labelsCombined = implode('; ', $labels);
        $this->assertTrue(str_contains($labelsCombined, 'Babi (Hai) — Barat Laut'), "Hai label formatted");
        $this->assertTrue(str_contains($labelsCombined, 'Ayam (You) — Barat'), "You label formatted");
    }

    /**
     * 8. Konflik Ji Shen menandai arah Ba Zhai dan memilih fallback berikutnya.
     */
    public function testJiShenConflictMarksBaZhaiAndSelectsFallback(): void
    {
        // Kua 6 Qian:
        // north: Liu Sha
        // northeast: Tian Yi (favorable rank 2)
        // east: Wu Gui
        // southeast: Huo Hai
        // south: Jue Ming
        // southwest: Yan Nian (favorable rank 3)
        // west: Sheng Qi (favorable rank 1)
        // northwest: Fu Wei (favorable rank 4)
        // Jika Ji Shen = metal -> arah Ji Shen: west, northwest.
        // west adalah Sheng Qi! Jadi Sheng Qi konflik dengan Ji Shen!
        // Fallback urutan Sheng Qi -> Tian Yi -> Yan Nian -> Fu Wei:
        // Tian Yi (northeast) tidak konflik, jadi primary facing direction harus northeast!

        $member = [
            'natal_day_pillar' => '甲子',
            'yong_shen' => ['wood'],
            'ji_shen' => ['metal'],
            'feng_shui_profile' => ['ming_gua' => 6],
        ];

        $dto = $this->service->buildForMember($member);
        $shengQi = null;
        $tianYi = null;
        foreach ($dto['bazhai']['favorable'] as $item) {
            if ($item['key'] === 'sheng_qi') {
                $shengQi = $item;
            }
            if ($item['key'] === 'tian_yi') {
                $tianYi = $item;
            }
        }

        $this->assertTrue($shengQi !== null);
        $this->assertTrue($shengQi['conflicts_with_ji'], 'Sheng Qi at West conflicts with Metal Ji Shen');
        $this->assertTrue(!empty($shengQi['conflict_note']), 'Conflict note should be populated');

        $this->assertFalse($tianYi['conflicts_with_ji'], 'Tian Yi at Northeast does not conflict');
        $this->assertEquals('northeast', $dto['bazhai']['primary_facing_direction']);
        $this->assertEquals('tian_yi', $dto['bazhai']['primary_star_key']);
    }

    /**
     * 9. Earth membedakan sektor Tengah dari arah hadap Timur Laut/Barat Daya.
     */
    public function testEarthDistinguishesCenterSectorFromFacingDirections(): void
    {
        $member = [
            'natal_day_pillar' => '甲子',
            'yong_shen' => ['earth'],
            'ji_shen' => ['water'],
            'feng_shui_profile' => ['ming_gua' => 1],
        ];

        $dto = $this->service->buildForMember($member);
        $this->assertEquals(['northeast', 'southwest'], $dto['yong_shen']['directions']);
        $this->assertFalse(in_array('center', $dto['yong_shen']['directions'], true), "Center must NOT be facing direction");
        $this->assertEquals('center', $dto['yong_shen']['sector_placement']);
        $this->assertTrue(!empty($dto['yong_shen']['sector_note']), "Sector note should explain Center placement");
    }

    /**
     * 10. Ming Gua kosong menghasilkan available=false dan missing_fields=['ming_gua'].
     */
    public function testEmptyMingGuaReturnsUnavailableAndMissingField(): void
    {
        $member = [
            'natal_day_pillar' => '甲子',
            'yong_shen' => ['wood'],
            'ji_shen' => ['metal'],
            'feng_shui_profile' => ['ming_gua' => null],
        ];

        $dto = $this->service->buildForMember($member);
        $this->assertFalse($dto['available']);
        $this->assertEquals(['ming_gua'], $dto['missing_fields']);
        $this->assertEquals('Ming Gua belum ditetapkan oleh admin.', $dto['empty_message']);
    }

    public function testRulepackWithoutStarMetadataIsRejected(): void
    {
        $this->assertRulepackRejected(
            static function (array &$rulepack): void {
                unset($rulepack['stars']['sheng_qi']);
            },
            'Rulepack without required star metadata must be rejected'
        );
    }

    public function testRulepackWithUnknownElementDirectionIsRejected(): void
    {
        $this->assertRulepackRejected(
            static function (array &$rulepack): void {
                $rulepack['elements']['wood']['directions'] = ['up'];
            },
            'Rulepack with unknown element direction must be rejected'
        );
    }

    public function testRulepackWithWrongEarthlyBranchKeyIsRejected(): void
    {
        $this->assertRulepackRejected(
            static function (array &$rulepack): void {
                unset($rulepack['branch_directions']['子']);
                $rulepack['branch_directions']['invalid'] = 'north';
            },
            'Rulepack with wrong Earthly Branch key must be rejected'
        );
    }
}
