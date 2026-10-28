<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Calendar\CalendarAdapter;
use App\Calendar\CalendarPresenter;
use App\Core\FrozenClock;
use App\RuleEngine\ActivityGatePolicy;
use App\RuleEngine\RuleEvaluator;
use RuntimeException;

final class CalendarSelectionTest
{
    private function same(mixed $expected, mixed $actual, string $label): void
    {
        if ($expected !== $actual) throw new RuntimeException($label . ': ' . json_encode([$expected, $actual], JSON_UNESCAPED_UNICODE));
    }

    private function presenter(): CalendarPresenter
    {
        return new CalendarPresenter(new CalendarAdapter(), new RuleEvaluator(), new FrozenClock('2026-10-22T00:00:00Z'), dirname(__DIR__, 2) . '/app/data/calendar');
    }

    private function member(): array
    {
        return ['identity' => ['name' => 'Regression'], 'natal_day_pillar' => '辛丑', 'yong_shen' => ['water'], 'ji_shen' => ['earth'], 'sections' => ['beramal', 'hari_bisnis']];
    }

    private function render(array $dto, string $viewMode, string $tampilan = 'hasil'): string
    {
        ob_start();
        include dirname(__DIR__, 2) . '/app/views/member/calendar.php';
        return (string)ob_get_clean();
    }

    public function testGridAndListSelectExactlyTheSameSafeAndNeutralDatesAcrossAllModes(): void
    {
        foreach (['beramal', ...array_keys(ActivityGatePolicy::registry())] as $mode) {
            foreach (['2026-10', '2026-11', '2026-12'] as $month) {
                $dto = $this->presenter()->buildCalendarDto($this->member(), $mode, $month, $month . '-01', 'hasil');
                $expected = [];
                foreach ($dto['days'] as $day) {
                    if (!in_array($day['selection_status'], ['good', 'neutral'], true)) continue;
                    foreach (['S0', 'S1', 'S2', 'S3'] as $gate) $this->same('PASS', $day['gate_results'][$gate], $mode . ' ' . $gate);
                    $expected[] = $day['calendar_date'];
                }
                sort($expected);
                foreach (['grid', 'list'] as $view) {
                    $html = $this->render($dto, $view);
                    preg_match_all('/tanggal=(\d{4}-\d{2}-\d{2})/', $html, $matches);
                    $actual = array_values(array_unique($matches[1]));
                    sort($actual);
                    $this->same($expected, $actual, $mode . ' ' . $month . ' ' . $view);
                    $this->same(false, str_contains($html, '>UNKNOWN<'), 'Internal gate status must be translated');
                }
                if ($dto['selected_day'] !== null) {
                    $this->same(true, in_array($dto['selected_day']['calendar_date'], $expected, true), 'Selected detail must belong to filtered set');
                }
            }
        }
    }

    public function testEmptyFilteredMonthCannotFallBackToExcludedDate(): void
    {
        $member = $this->member();
        $member['natal_day_pillar'] = null;
        $member['yong_shen'] = [];
        $member['ji_shen'] = [];
        foreach (['beramal', 'bisnis', 'renovasi_mulai', 'operasi', 'diagnosa'] as $mode) {
            $dto = $this->presenter()->buildCalendarDto($member, $mode, '2026-10', '2026-10-01', 'hasil');
            $this->same(null, $dto['selected_day'], 'Empty filtered selection ' . $mode);
            foreach (['grid', 'list'] as $view) {
                $html = $this->render($dto, $view);
                $this->same(true, str_contains($html, 'Belum ada hari pilihan'), 'Empty detail ' . $mode);
                $this->same(false, str_contains($html, 'class="score-card"'), 'No excluded score');
                $this->same(false, str_contains($html, 'class="tongshu-dossier"'), 'No excluded dossier');
            }
        }
    }

    public function testRestrictedYiDateIsNotShownAsProjectChoice(): void
    {
        $presenter = $this->presenter();
        $dto = $presenter->buildCalendarDto($this->member(), 'project_baru', '2026-10', '2026-10-30', 'hasil');
        $day = array_values(array_filter($dto['days'], static fn(array $entry): bool => $entry['calendar_date'] === '2026-10-30'))[0];
        $this->same('UNKNOWN', $day['activity_result']['eligibility'], 'Project without Tongshu match is undecided');
        $this->same('Belum dinilai', $day['status_label'], 'Customer label distinguishes method gap');
        $this->same(null, $day['activity_score'], 'No customer score for restricted day');
        $this->same(false, ($dto['selected_day']['calendar_date'] ?? null) === '2026-10-30', 'Restricted day is not selected');
        foreach (['grid', 'list'] as $view) {
            $html = $this->render($dto, $view);
            $this->same(false, str_contains($html, 'tanggal=2026-10-30'), 'Restricted date hidden from ' . $view);
        }
        $all = $presenter->buildCalendarDto($this->member(), 'project_baru', '2026-10', '2026-10-30', 'semua');
        $html = $this->render($all, 'list', 'semua');
        $this->same(true, str_contains($html, 'Tongshu membatasi pilihan pada daftar Yi (anjuran)'), 'Restriction explained in detail');
        $this->same(false, str_contains($html, 'class="score-card"'), 'No score card for restricted day');
    }

    public function testInvalidProfileNeverRendersDiagnosticsOrPositiveDossier(): void
    {
        $member = $this->member();
        $member['natal_day_pillar'] = ['invalid'];
        $member['yong_shen'] = [['invalid']];
        $member['ji_shen'] = [];
        $dto = $this->presenter()->buildCalendarDto($member, 'diagnosa', '2026-10', '2026-10-03');
        $html = $this->render($dto, 'list', 'semua');
        $this->same(false, str_contains($html, 'class="tongshu-dossier"'), 'Invalid profile dossier hidden');
        $this->same(false, str_contains($html, 'class="score-card"'), 'Invalid profile score hidden');
        $this->same(false, str_contains($html, 'profile.natal_day_pillar'), 'Internal diagnostic field hidden');
    }

    public function testOptionalLocationIsEvaluatedAndPreservedAcrossNavigation(): void
    {
        $context = ['door_direction' => 'north', 'renovation_area' => 'northeast'];
        $dto = $this->presenter()->buildCalendarDto($this->member(), 'renovasi_mulai', '2026-10', '2026-10-03', 'hasil', $context);
        $this->same('WARN', $dto['selected_day']['gate_results']['G4D'], 'Door aligned with Sha');
        $this->same('WARN', $dto['selected_day']['gate_results']['G4F'], 'Renovation aligned with fetal sector');
        $this->same($context, $dto['activity_context'], 'Context retained');
        $html = $this->render($dto, 'grid');
        preg_match_all('/href="([^"#]+)"/', $html, $matches);
        foreach ($matches[1] as $href) {
            if (!str_starts_with($href, '/kalender')) continue;
            $this->same(true, str_contains($href, 'door_direction=north'), 'Door retained in ' . $href);
            $this->same(true, str_contains($href, 'renovation_area=northeast'), 'Area retained in ' . $href);
        }
        $cleared = $this->presenter()->buildCalendarDto($this->member(), 'renovasi_mulai', '2026-10', '2026-10-03');
        $this->same('UNKNOWN', $cleared['selected_day']['gate_results']['G4F'], 'Context not persisted into member');
    }
}
