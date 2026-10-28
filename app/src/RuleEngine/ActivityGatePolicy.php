<?php

declare(strict_types=1);

namespace App\RuleEngine;

final class ActivityGatePolicy
{
    public const RULE_ENGINE_VERSION = '2.2.1';

    private const TONGSHU_ACTIVITY_IDS = [
        'bisnis' => 'activity_042',
        'kontrak' => 'activity_079',
        'perjalanan' => 'activity_017',
        'pindah_rumah' => 'activity_077',
        'masuk_rumah' => 'activity_013',
        'renovasi_mulai' => 'activity_099',
        'renovasi_struktur' => 'activity_081',
    ];

    public static function tongshuActivityId(string $mode): ?string
    {
        return self::TONGSHU_ACTIVITY_IDS[$mode] ?? null;
    }

    /** @return array<string, array<string, mixed>> */
    public static function registry(): array
    {
        return [
            'bisnis' => ['label' => 'Buka Usaha', 'short_label' => 'Buka Usaha', 'group' => 'Bisnis', 'output' => 'binary', 'description' => 'Pembukaan kegiatan perdagangan atau usaha baru.'],
            'project_baru' => ['label' => 'Mulai Project / Campaign', 'short_label' => 'Project Baru', 'group' => 'Bisnis', 'output' => 'binary', 'description' => 'Memulai project atau campaign dalam bisnis yang berjalan.', 'note' => 'Belum ada padanan langsung untuk aktivitas ini dalam Yi (anjuran) dan Ji (larangan). Penilaian memakai Officer, spirit, dan profil Anda.'],
            'kontrak' => ['label' => 'Tanda Tangan Kontrak', 'short_label' => 'Kontrak', 'group' => 'Bisnis', 'output' => 'binary', 'description' => 'Mengikat komitmen bisnis atau hukum antara para pihak.'],
            'perjalanan' => ['label' => 'Perjalanan Bisnis', 'short_label' => 'Perjalanan', 'group' => 'Bisnis', 'output' => 'binary', 'description' => 'Mendukung keselamatan perjalanan dan tujuan pertemuan.'],
            'pindah_rumah' => ['label' => 'Pindah Rumah', 'short_label' => 'Pindah Rumah', 'group' => 'Rumah', 'output' => 'binary', 'description' => 'Proses fisik memindahkan barang dan tempat tinggal.'],
            'masuk_rumah' => ['label' => 'Masuk Rumah Baru', 'short_label' => 'Masuk Rumah', 'group' => 'Rumah', 'output' => 'binary', 'description' => 'Memasuki rumah baru secara resmi sebagai tempat tinggal.'],
            'renovasi_mulai' => ['label' => 'Renovasi — Mulai Fondasi', 'short_label' => 'Mulai Fondasi', 'group' => 'Properti', 'output' => 'binary', 'description' => 'Memulai fondasi bangunan (起基).', 'note' => 'Penilaian khusus pekerjaan fondasi. Pekerjaan bongkar dan penggalian umum memiliki tindakan Tongshu tersendiri. Arah pintu dan area pekerjaan belum termasuk tanpa data lokasi.'],
            'renovasi_struktur' => ['label' => 'Renovasi — Pasang Tiang / Kolom', 'short_label' => 'Tiang / Kolom', 'group' => 'Properti', 'output' => 'binary', 'description' => 'Mendirikan tiang atau kolom bangunan (竖柱).', 'note' => 'Penilaian khusus pemasangan tiang atau kolom; bukan penilaian seluruh pekerjaan interior.'],
            'seminar_setup' => ['label' => 'Persiapan / Setup Seminar', 'short_label' => 'Setup Seminar', 'group' => 'Event', 'output' => 'binary', 'description' => 'Persiapan logistik, registrasi, dan promosi event.', 'note' => 'Belum ada padanan langsung untuk aktivitas ini dalam Yi (anjuran) dan Ji (larangan). Penilaian memakai Officer, spirit, dan profil Anda.'],
            'seminar_event' => ['label' => 'Pelaksanaan Seminar / Event', 'short_label' => 'Hari Seminar', 'group' => 'Event', 'output' => 'binary', 'description' => 'Pelaksanaan publik dengan fokus komunikasi dan kelancaran agenda.'],
            'operasi' => ['label' => 'Operasi Kesehatan Elektif', 'short_label' => 'Operasi', 'group' => 'Kesehatan', 'output' => 'score', 'description' => 'Perbandingan simbolik untuk jadwal prosedur elektif.', 'disclaimer' => 'Skor ini adalah perbandingan simbolik menurut rule Ze Ri. Jadwal operasi tetap mengikuti urgensi medis dan arahan dokter.'],
            'diagnosa' => ['label' => 'Pemeriksaan / Diagnosa Medis', 'short_label' => 'Diagnosa', 'group' => 'Kesehatan', 'output' => 'score', 'description' => 'Perbandingan simbolik untuk kejelasan informasi dan komunikasi.', 'disclaimer' => 'Skor ini adalah perbandingan simbolik menurut rule Ze Ri. Jadwal pemeriksaan medis tetap mengikuti kebutuhan klinis dan arahan dokter. Jangan menunda pemeriksaan karena skor hari.'],
        ];
    }

    /** @return array<string, string> */
    public static function sharedPolicy(string $mode): array
    {
        // Prinsip lintas aktivitas: tanggal pilihan tidak boleh melukai profil.
        // Officer tidak termasuk hard gate; pengaruhnya hanya pada skor aktivitas.
        return ['S1' => 'HARD', 'S2' => 'HARD', 'S3' => 'HARD', 'S4' => 'WARN'];
    }
}
