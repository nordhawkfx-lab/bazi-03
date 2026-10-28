<?php

declare(strict_types=1);

namespace App\Auth;

use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;

/** Aturan masa akses member berbasis tanggal lokal Asia/Jakarta. */
final class MemberAccessPeriod
{
    public const RETENTION_OPTIONS = [6, 12, 24];

    /** @return array{starts_on:string,retention_months:int,expires_on:string} */
    public static function normalize(mixed $value, string $defaultStartDate): array
    {
        if (!is_array($value) || array_is_list($value)) {
            throw new InvalidArgumentException('Periode akses member wajib berupa object.', 400);
        }

        $startsOn = trim((string)($value['starts_on'] ?? $defaultStartDate));
        if (!self::isValidDate($startsOn)) {
            throw new InvalidArgumentException('Start date akses wajib berformat YYYY-MM-DD dan berupa tanggal yang valid.', 400);
        }

        $retention = filter_var($value['retention_months'] ?? 12, FILTER_VALIDATE_INT);
        if ($retention === false || !in_array($retention, self::RETENTION_OPTIONS, true)) {
            throw new InvalidArgumentException('Retention akses harus 6, 12, atau 24 bulan.', 400);
        }

        return [
            'starts_on' => $startsOn,
            'retention_months' => $retention,
            'expires_on' => self::addMonthsClamped($startsOn, $retention),
        ];
    }

    /** legacy berarti record lama belum memiliki batas waktu dan tetap diizinkan. */
    public static function state(array $member, string $localDate): string
    {
        if (!array_key_exists('access_period', $member) || $member['access_period'] === null) {
            return 'legacy';
        }

        $period = $member['access_period'];
        if (!is_array($period)
            || !self::isValidDate((string)($period['starts_on'] ?? ''))
            || !self::isValidDate((string)($period['expires_on'] ?? ''))
            || !in_array((int)($period['retention_months'] ?? 0), self::RETENTION_OPTIONS, true)
            || !self::isValidDate($localDate)
        ) {
            return 'invalid';
        }

        if ($localDate < $period['starts_on']) {
            return 'scheduled';
        }
        if ($localDate >= $period['expires_on']) {
            return 'expired';
        }
        return 'active';
    }

    public static function canLogin(array $member, string $localDate): bool
    {
        return in_array(self::state($member, $localDate), ['legacy', 'active'], true);
    }

    public static function addMonthsClamped(string $startDate, int $months): string
    {
        if (!self::isValidDate($startDate) || !in_array($months, self::RETENTION_OPTIONS, true)) {
            throw new InvalidArgumentException('Periode akses tidak valid.', 400);
        }

        [$year, $month, $day] = array_map('intval', explode('-', $startDate));
        $monthIndex = ($year * 12) + ($month - 1) + $months;
        $targetYear = intdiv($monthIndex, 12);
        $targetMonth = ($monthIndex % 12) + 1;
        $targetMonthStart = new DateTimeImmutable(
            sprintf('%04d-%02d-01', $targetYear, $targetMonth),
            new DateTimeZone('Asia/Jakarta')
        );
        $lastDay = (int)$targetMonthStart->modify('last day of this month')->format('j');
        $targetDay = min($day, $lastDay);

        return sprintf('%04d-%02d-%02d', $targetYear, $targetMonth, $targetDay);
    }

    private static function isValidDate(string $date): bool
    {
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) !== 1) {
            return false;
        }
        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date, new DateTimeZone('Asia/Jakarta'));
        return $parsed !== false && $parsed->format('Y-m-d') === $date;
    }
}
