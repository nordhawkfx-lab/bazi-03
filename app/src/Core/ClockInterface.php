<?php

declare(strict_types=1);

namespace App\Core;

use DateTimeImmutable;
use DateTimeZone;

/**
 * ClockInterface - Pengelola waktu terinjeksi multi-zona sesuai kontrak SRS v0.5:
 * - Waktu operasional/audit: UTC RFC 3339 (Z).
 * - Waktu horizon & akses lokal pengguna: Asia/Jakarta (WIB).
 * - Batas hari kalender BaZi/Tongshu: Asia/Shanghai (00:00 cutoff).
 */
interface ClockInterface
{
    public const TIMEZONE_UTC = 'UTC';
    public const TIMEZONE_LOCAL = 'Asia/Jakarta';
    public const TIMEZONE_CALENDAR = 'Asia/Shanghai';

    /**
     * Mengembalikan waktu sekarang dalam UTC.
     */
    public function nowUtc(): DateTimeImmutable;

    /**
     * Mengembalikan waktu sekarang dalam zona operasional lokal (Asia/Jakarta).
     */
    public function nowLocal(): DateTimeImmutable;

    /**
     * Mengembalikan waktu sekarang dalam zona kalender BaZi (Asia/Shanghai).
     */
    public function nowCalendar(): DateTimeImmutable;

    /**
     * Format timestamp standar UTC RFC 3339 (e.g. 2026-10-03T04:00:00Z).
     */
    public function utcIso(): string;

    /**
     * Tanggal kalender lokal Asia/Jakarta (YYYY-MM-DD).
     */
    public function localDate(): string;

    /**
     * Bulan lokal Asia/Jakarta (YYYY-MM).
     */
    public function localMonth(): string;

    /**
     * Tanggal kalender Asia/Shanghai (YYYY-MM-DD).
     */
    public function calendarDate(): string;
}
