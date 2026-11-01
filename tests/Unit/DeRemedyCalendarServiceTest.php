<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Admin\DeRemedyCalendarService;
use InvalidArgumentException;
use RuntimeException;

final class DeRemedyCalendarServiceTest
{
    private function same(mixed $expected, mixed $actual): void
    {
        if ($expected !== $actual) {
            throw new RuntimeException('Expected ' . var_export($expected, true) . ', got ' . var_export($actual, true));
        }
    }

    public function testPrayerRulesAndMissingData(): void
    {
        $service = new DeRemedyCalendarService('');
        foreach ([
            [['075'], [], 'good', '++'],
            [[], ['075'], 'bad', '−'],
            [['075'], ['075'], 'bad', '−'],
            [['076'], ['042'], 'normal', 'Normal'],
            [[], [], 'normal', 'Normal'],
            [null, [], 'unknown', '—'],
            [['075'], null, 'unknown', '—'],
        ] as [$yi, $ji, $status, $symbol]) {
            $result = $service->classifyPrayer($yi, $ji);
            $this->same($status, $result['status']);
            $this->same($symbol, $result['symbol']);
        }
    }

    public function testAllTwelveBranchesAgainstRawCalendar(): void
    {
        $dir = dirname(__DIR__, 2) . '/app/data/calendar';
        $rawDays = [];
        foreach (['2026-11', '2026-12', '2027-01', '2027-02', '2027-03', '2027-04'] as $month) {
            $rawDays = array_merge($rawDays, json_decode(file_get_contents($dir . '/tongshu-' . $month . '.json'), true)['days']);
        }
        $service = new DeRemedyCalendarService($dir);
        $total = 0;
        foreach (DeRemedyCalendarService::BRANCHES as $branch) {
            $result = $service->search($branch, '2026-11-01');
            $expected = array_values(array_filter($rawDays, static fn(array $day): bool => $day['pillars']['day']['branch']['hanzi'] === $branch));
            $this->same(array_column($expected, 'date'), array_column($result['rows'], 'date'));
            $this->same('2027-04-30', $result['end']);
            $this->same([], $result['missing_months']);
            foreach ($expected as $index => $raw) {
                $status = in_array('activity_075', $raw['tongshu']['ji']['items'], true) ? 'bad'
                    : (in_array('activity_075', $raw['tongshu']['yi']['items'], true) ? 'good' : 'normal');
                $this->same($status, $result['rows'][$index]['status']);
                $this->same($raw['tongshu']['day_officer']['hanzi'], $result['rows'][$index]['officer_hanzi']);
            }
            $this->same(count($expected), array_sum($result['counts']));
            $total += count($expected);
        }
        $this->same(count($rawDays), $total);
    }

    public function testRangeClampsMonthEndAndExcludesOutsideDates(): void
    {
        $service = new DeRemedyCalendarService(dirname(__DIR__, 2) . '/app/data/calendar');
        $report = $service->search('亥', '2026-12-31');
        $this->same('2027-06-29', $report['end']);
        foreach ($report['rows'] as $row) {
            $this->same(true, $row['date'] >= '2026-12-31' && $row['date'] <= '2027-06-29');
        }
        $this->same('2028-02-28', $service->search('亥', '2027-08-31')['end']);
    }

    public function testMissingMonthsAreReportedNotRatedNormal(): void
    {
        $service = new DeRemedyCalendarService(dirname(__DIR__, 2) . '/app/data/calendar');
        $report = $service->search('亥', '2027-11-01');
        $this->same(['2027-11', '2027-12'], $report['missing_months']);
        $this->same(true, count($report['rows']) > 0);
        $report = $service->search('亥', '2035-01-01');
        $this->same(6, count($report['missing_months']));
        $this->same([], $report['rows']);
        $this->same(0, array_sum($report['counts']));
    }

    public function testInvalidInputsRejected(): void
    {
        $service = new DeRemedyCalendarService('');
        foreach ([['pig', '2026-11-01'], ['亥', '2026-02-30'], ['亥', '../../test'], ['亥', '2026-1-01'], ['亥', '9999-12-31']] as [$branch, $date]) {
            try {
                $service->search($branch, $date);
            } catch (InvalidArgumentException) {
                continue;
            }
            throw new RuntimeException('Invalid input accepted');
        }
    }
}
