<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Calendar\CalendarAdapter;
use App\Calendar\CalendarPresenter;
use App\Calendar\HorizonAccessDeniedException;
use App\Calendar\ModeNotPermittedException;
use App\Calendar\TongshuTranslator;
use App\Core\FrozenClock;
use App\RuleEngine\RuleEvaluator;
use RuntimeException;

final class CalendarPresenterTest
{
    private FrozenClock $clock;
    private CalendarAdapter $adapter;
    private RuleEvaluator $evaluator;
    private CalendarPresenter $presenter;
    private string $sourceDir;

    private function assertTrue(bool $condition, string $msg = 'Assertion failed'): void
    {
        if (!$condition) {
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

    public function setUp(): void
    {
        $this->clock = new FrozenClock('2026-10-03T10:00:00Z');
        $this->adapter = new CalendarAdapter(methodsApproved: true);
        $this->evaluator = new RuleEvaluator();
        $this->sourceDir = dirname(__DIR__, 2) . '/app/data/calendar';

        $this->presenter = new CalendarPresenter(
            $this->adapter,
            $this->evaluator,
            $this->clock,
            $this->sourceDir
        );
    }

    public function testAllTwelveDayOfficersUseEnglishCopy(): void
    {
        $expectedNames = [
            '建' => 'Establish', '除' => 'Remove', '满' => 'Full', '平' => 'Balance',
            '定' => 'Set', '执' => 'Hold', '破' => 'Break', '危' => 'Danger',
            '成' => 'Success', '收' => 'Receive', '开' => 'Open', '闭' => 'Close',
        ];

        foreach ($expectedNames as $hanzi => $name) {
            $officer = TongshuTranslator::officer($hanzi);
            $this->assertEquals($name, $officer['name']);
            $this->assertTrue((bool)preg_match('/^[\x20-\x7E]+$/', $officer['meaning']));
        }
    }

    /**
     * 1. Render DTO kalender menyertakan 4 gate results dan alasan penolakan lengkap.
     */
    public function testCalendarDtoIncludesSharedSafetyGatesAndRejectionReasons(): void
    {
        $member = [
            'identity' => ['name' => 'Budi Santoso'],
            'natal_day_pillar' => '丙寅',
            'yong_shen' => ['fire'],
            'ji_shen' => ['water'],
            'sections' => ['hari_bisnis', 'beramal'],
            'verification' => ['status' => 'verified'],
        ];

        $dto = $this->presenter->buildCalendarDto($member, 'bisnis', '2026-10');

        $this->assertEquals('bisnis', $dto['mode']);
        $this->assertEquals('2026-10', $dto['month']);
        $this->assertEquals(31, count($dto['days']));
        $this->assertTrue($dto['summary']['eligible'] > 0, 'Tanggal netral yang aman harus tersedia');
        $this->assertEquals(31, $dto['summary']['eligible'] + $dto['summary']['ineligible']);
        $this->assertEquals(0, $dto['summary']['unknown']);

        // 2026-10-13 adalah 庚申. Natal 丙寅 membuktikan clash cabang lama 寅↔申 tidak memicu S1.
        $eligibleDay = null;
        $ineligibleDay = null;
        foreach ($dto['days'] as $day) {
            if ($day['calendar_date'] === '2026-10-13') {
                $eligibleDay = $day;
            }
            if ($ineligibleDay === null && $day['business_eligibility'] === 'INELIGIBLE') {
                $ineligibleDay = $day;
            }
        }

        $this->assertTrue($eligibleDay !== null, 'Tanggal 2026-10-13 harus ada');
        $this->assertEquals('ELIGIBLE', $eligibleDay['business_eligibility']);
        $this->assertTrue(is_int($eligibleDay['activity_score']), 'Tanggal eligible harus memiliki skor');
        $this->assertTrue($eligibleDay['business_quality_tier'] !== null, 'Tanggal eligible harus memiliki tier');

        // Yong Shen membantu skor setelah seluruh hard gate lolos.
        $memberMetal = array_merge($member, ['yong_shen' => ['metal'], 'ji_shen' => ['earth']]);
        $dtoMetal = $this->presenter->buildCalendarDto($memberMetal, 'bisnis', '2026-10');
        $dayMetal = null;
        foreach ($dtoMetal['days'] as $d) {
            if ($d['calendar_date'] === '2026-10-13') {
                $dayMetal = $d;
                break;
            }
        }
        $this->assertTrue($dayMetal !== null);
        $this->assertEquals('ELIGIBLE', $dayMetal['business_eligibility']);
        $this->assertTrue($dayMetal['activity_score'] > $eligibleDay['activity_score']);

        foreach (['S0', 'S1', 'S2', 'S3'] as $gate) {
            $this->assertEquals('PASS', $eligibleDay['gate_results'][$gate]);
        }

        // Verifikasi tanggal ineligible membawa gate FAIL dan checklist penjelasan
        $this->assertTrue($ineligibleDay !== null, 'Harus ada tanggal ineligible untuk memeriksa alasan penolakan');
        $this->assertEquals('Jelek', $ineligibleDay['status_label']);
        $this->assertEquals(null, $ineligibleDay['business_quality_tier'], 'Tier wajib null jika ineligible');
        $this->assertEquals(null, $ineligibleDay['activity_score']);
        $this->assertTrue(!empty($ineligibleDay['activity_result']['fail_reasons']));
        $this->assertTrue(!empty($ineligibleDay['wib_interval_label']));
    }

    /**
     * 2. Tanggal di luar horizon 3 bulan diblokir (403 ACCESS_DENIED).
     */
    public function testMonthOutsideThreeMonthHorizonIsBlocked(): void
    {
        $member = [
            'natal_day_pillar' => '甲子',
            'yong_shen' => ['fire'],
            'ji_shen' => ['water'],
            'sections' => ['hari_bisnis'],
            'verification' => ['status' => 'verified'],
        ];

        // Pada 2026-10 (WIB), jendela izin adalah 2026-10, 2026-11, 2026-12.
        // Bulan 2027-01 dan 2027-03 wajib diblokir!
        $blocked2027 = false;
        try {
            $this->presenter->buildCalendarDto($member, 'bisnis', '2027-03');
        } catch (HorizonAccessDeniedException $e) {
            $blocked2027 = true;
            $this->assertEquals(403, $e->getCode());
        }
        $this->assertTrue($blocked2027, 'Bulan di luar horizon 3 bulan wajib melempar HorizonAccessDeniedException (403)');

        // Bulan masa lalu (2026-09) juga wajib diblokir
        $blockedPast = false;
        try {
            $this->presenter->buildCalendarDto($member, 'bisnis', '2026-09');
        } catch (HorizonAccessDeniedException $e) {
            $blockedPast = true;
            $this->assertEquals(403, $e->getCode());
        }
        $this->assertTrue($blockedPast, 'Bulan masa lalu wajib diblokir (403)');
    }

    /**
     * 3. Bulan tanpa eligible date menghasilkan DTO nol eligible yang benar.
     */
    public function testMonthWithoutEligibleDateProducesZeroEligibleDto(): void
    {
        // Identitas profil sama sekali belum tersedia: jangan mengarang hari aman.
        $member = [
            'natal_day_pillar' => null,
            'yong_shen' => [],
            'ji_shen' => [],
            'sections' => ['hari_bisnis'],
            'verification' => ['status' => 'verified'],
        ];

        $dto = $this->presenter->buildCalendarDto($member, 'bisnis', '2026-11');

        $this->assertEquals(0, $dto['summary']['eligible'], 'Profil tidak lengkap tidak punya hari pilihan');
        $this->assertEquals(30, $dto['summary']['unknown'] + $dto['summary']['ineligible']);
        $this->assertTrue($dto['zero_plus_unknown'], 'Kekosongan karena data belum lengkap harus dapat dibedakan');
        $filtered = $this->presenter->buildCalendarDto($member, 'bisnis', '2026-11', null, 'hasil');
        $this->assertEquals(null, $filtered['selected_day'], 'Filter kosong tidak boleh memilih hari yang gugur');
    }

    /**
     * 4. Status verifikasi lama tidak lagi menghambat perhitungan kalender.
     */
    public function testLegacyUnverifiedStatusDoesNotBlockCalendar(): void
    {
        $member = [
            'natal_day_pillar' => '甲子',
            'yong_shen' => ['fire'],
            'ji_shen' => ['water'],
            'sections' => ['hari_bisnis'],
            'verification' => ['status' => 'unverified'],
        ];

        $dto = $this->presenter->buildCalendarDto($member, 'bisnis', '2026-10');

        $this->assertTrue(!$dto['is_unverified'], 'Status verifikasi lama tidak boleh menghambat profil');
        $this->assertEquals(0, $dto['summary']['unknown'], 'Semua tanggal harus langsung dinilai');
        $this->assertEquals(31, $dto['summary']['eligible'] + $dto['summary']['ineligible']);
    }

    /**
     * 5. Mode Beramal menyajikan status umum independen.
     */
    public function testBeramalModeProducesGeneralStatus(): void
    {
        $member = [
            'natal_day_pillar' => '甲子',
            'yong_shen' => ['fire'],
            'ji_shen' => ['water'],
            'sections' => ['beramal'],
            'verification' => ['status' => 'verified'],
        ];

        $dto = $this->presenter->buildCalendarDto($member, 'beramal', '2026-10');

        $this->assertEquals('beramal', $dto['mode']);
        $this->assertTrue(!empty($dto['days'][0]['general_status']));
        $expectedLabels = [
            'SANGAT_BAIK' => 'Bagus',
            'BAIK' => 'Bagus',
            'NORMAL' => 'Biasa',
            'BURUK' => 'Jelek',
            'UNKNOWN' => 'Belum dinilai',
        ];
        foreach ($dto['days'] as $day) {
            $this->assertEquals($expectedLabels[$day['general_status']], $day['status_label']);
        }
    }

    /**
     * 6. Mode yang tidak diizinkan di member.sections menghasilkan ModeNotPermittedException (404).
     */
    public function testForbiddenModeThrowsException(): void
    {
        $member = [
            'natal_day_pillar' => '甲子',
            'yong_shen' => ['fire'],
            'ji_shen' => ['water'],
            'sections' => ['beramal'], // HANYA beramal, TIDAK memiliki hari_bisnis
            'verification' => ['status' => 'verified'],
        ];

        $blocked = false;
        try {
            $this->presenter->buildCalendarDto($member, 'bisnis', '2026-10');
        } catch (ModeNotPermittedException $e) {
            $blocked = true;
            $this->assertEquals(404, $e->getCode());
        }
        $this->assertTrue($blocked, 'Membuka mode bisnis tanpa hak section wajib melempar ModeNotPermittedException (404)');
    }
}
