<?php

declare(strict_types=1);

namespace App\Admin;

use App\Calendar\CalendarAdapter;
use App\Calendar\TongshuTranslator;
use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;
use RuntimeException;

final class DeRemedyCalendarService
{
    public const BRANCHES = ['子', '丑', '寅', '卯', '辰', '巳', '午', '未', '申', '酉', '戌', '亥'];

    public function __construct(private string $calendarDir) {}

    public function search(string $branch, string $startDate): array
    {
        if (!in_array($branch, self::BRANCHES, true)) {
            throw new InvalidArgumentException('Pilih salah satu dari 12 shio DE.');
        }
        $start = DateTimeImmutable::createFromFormat('!Y-m-d', $startDate, new DateTimeZone('Asia/Jakarta'));
        if (!$start || $start->format('Y-m-d') !== $startDate || $start->format('Y') < '1900' || $start->format('Y') > '9998') {
            throw new InvalidArgumentException('Masukkan tanggal mulai yang valid.');
        }
        // Enam bulan kalender, dengan tanggal akhir dijepit pada akhir bulan tujuan.
        $endMonth = $start->modify('first day of this month')->modify('+6 months');
        $endExclusive = $endMonth->setDate((int)$endMonth->format('Y'), (int)$endMonth->format('m'), min((int)$start->format('d'), (int)$endMonth->format('t')));
        $end = $endExclusive->modify('-1 day');
        $adapter = new CalendarAdapter();
        $rows = [];
        $missingMonths = [];
        $counts = ['good' => 0, 'bad' => 0, 'normal' => 0, 'unknown' => 0];
        for ($month = $start->modify('first day of this month'); $month <= $end; $month = $month->modify('+1 month')) {
            $monthKey = $month->format('Y-m');
            try {
                $calendar = $adapter->loadMonthFile($this->calendarDir . '/tongshu-' . $monthKey . '.json');
                if ($calendar['month'] !== $monthKey) {
                    throw new RuntimeException('Calendar month mismatch');
                }
            } catch (RuntimeException $e) {
                $missingMonths[] = $monthKey;
                continue;
            }
            foreach ($calendar['days'] as $day) {
                $date = $day['calendar_date'];
                if ($date < $startDate || $date >= $endExclusive->format('Y-m-d')) {
                    continue;
                }
                if (mb_substr($day['day_pillar'], 1, 1) !== $branch) {
                    continue;
                }
                $rating = $this->classifyPrayer($day['yi_ids'], $day['ji_ids']);
                $counts[$rating['status']]++;
                $rows[] = [
                    'date' => $date,
                    'pillar' => TongshuTranslator::pillar($day['day_pillar_detail'])['label'],
                    'officer' => TongshuTranslator::officer((string)$day['officer_code'])['name'],
                    'officer_hanzi' => $day['officer_code'] ?? '',
                    ...$rating,
                ];
            }
        }
        return [
            'branch' => TongshuTranslator::branch($branch),
            'start' => $startDate,
            'end' => $end->format('Y-m-d'),
            'rows' => $rows,
            'counts' => $counts,
            'missing_months' => $missingMonths,
        ];
    }

    /** Nilai hanya mengikuti Yi/Ji berdoa (075 / 祈福), bukan skor officer atau profil member. */
    public function classifyPrayer(?array $yi, ?array $ji): array
    {
        if ($yi === null || $ji === null) {
            return ['status' => 'unknown', 'symbol' => '—', 'label' => 'Belum dinilai', 'reason' => 'Data Yi/Ji belum lengkap.'];
        }
        if (in_array('075', $ji, true)) {
            return ['status' => 'bad', 'symbol' => '−', 'label' => 'Jelek', 'reason' => in_array('075', $yi, true)
                ? 'Berdoa tercantum di Yi dan Ji; pantangan Ji diutamakan.'
                : 'Berdoa (祈福) tercantum di Ji / pantangan.'];
        }
        if (in_array('075', $yi, true)) {
            return ['status' => 'good', 'symbol' => '++', 'label' => 'Baik', 'reason' => 'Berdoa (祈福) tercantum di Yi / anjuran.'];
        }
        return ['status' => 'normal', 'symbol' => 'Normal', 'label' => 'Normal', 'reason' => 'Berdoa (祈福) tidak tercantum di Yi maupun Ji.'];
    }
}
