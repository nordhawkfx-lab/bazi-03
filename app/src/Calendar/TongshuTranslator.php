<?php

declare(strict_types=1);

namespace App\Calendar;

/**
 * Glosarium presentasi untuk istilah Tongshu yang muncul di portal member.
 * Hanzi sumber selalu dipertahankan; label pembaca ditambahkan tanpa mengganti data.
 */
final class TongshuTranslator
{
    private const ELEMENTS = [
        'wood' => 'Kayu', 'fire' => 'Api', 'earth' => 'Tanah',
        'metal' => 'Logam', 'water' => 'Air',
    ];

    private const STEMS = [
        '甲' => ['reading' => 'Jia', 'element' => 'Kayu', 'polarity' => 'Yang'],
        '乙' => ['reading' => 'Yi', 'element' => 'Kayu', 'polarity' => 'Yin'],
        '丙' => ['reading' => 'Bing', 'element' => 'Api', 'polarity' => 'Yang'],
        '丁' => ['reading' => 'Ding', 'element' => 'Api', 'polarity' => 'Yin'],
        '戊' => ['reading' => 'Wu', 'element' => 'Tanah', 'polarity' => 'Yang'],
        '己' => ['reading' => 'Ji', 'element' => 'Tanah', 'polarity' => 'Yin'],
        '庚' => ['reading' => 'Geng', 'element' => 'Logam', 'polarity' => 'Yang'],
        '辛' => ['reading' => 'Xin', 'element' => 'Logam', 'polarity' => 'Yin'],
        '壬' => ['reading' => 'Ren', 'element' => 'Air', 'polarity' => 'Yang'],
        '癸' => ['reading' => 'Gui', 'element' => 'Air', 'polarity' => 'Yin'],
    ];

    private const BRANCHES = [
        '子' => ['reading' => 'Zi', 'animal' => 'Tikus'],
        '丑' => ['reading' => 'Chou', 'animal' => 'Kerbau'],
        '寅' => ['reading' => 'Yin', 'animal' => 'Macan'],
        '卯' => ['reading' => 'Mao', 'animal' => 'Kelinci'],
        '辰' => ['reading' => 'Chen', 'animal' => 'Naga'],
        '巳' => ['reading' => 'Si', 'animal' => 'Ular'],
        '午' => ['reading' => 'Wu', 'animal' => 'Kuda'],
        '未' => ['reading' => 'Wei', 'animal' => 'Kambing'],
        '申' => ['reading' => 'Shen', 'animal' => 'Monyet'],
        '酉' => ['reading' => 'You', 'animal' => 'Ayam'],
        '戌' => ['reading' => 'Xu', 'animal' => 'Anjing'],
        '亥' => ['reading' => 'Hai', 'animal' => 'Babi'],
    ];

    private const OFFICERS = [
        '建' => ['name' => 'Establish', 'meaning' => 'Opening energy for new beginnings and laying foundations.'],
        '除' => ['name' => 'Remove', 'meaning' => 'Good for cleansing, treatment, and letting go of the old.'],
        '满' => ['name' => 'Full', 'meaning' => 'Supports abundance, fulfillment, and growing results.'],
        '平' => ['name' => 'Balance', 'meaning' => 'Suited to stabilization, equality, and routine matters.'],
        '定' => ['name' => 'Set', 'meaning' => 'Supports commitments, agreements, and decisions meant to last.'],
        '执' => ['name' => 'Hold', 'meaning' => 'Emphasizes persistence, execution, and staying the course.'],
        '破' => ['name' => 'Break', 'meaning' => 'Supports dismantling; use caution with new commitments.'],
        '危' => ['name' => 'Danger', 'meaning' => 'Calls for caution, risk checks, and clear boundaries.'],
        '成' => ['name' => 'Success', 'meaning' => 'Supports completion, achievement, and formalizing results.'],
        '收' => ['name' => 'Receive', 'meaning' => 'Good for collecting, receiving payment, saving, and securing results.'],
        '开' => ['name' => 'Open', 'meaning' => 'Supports openings, launches, and new access.'],
        '闭' => ['name' => 'Close', 'meaning' => 'Suited to closure, storage, and limiting activity.'],
    ];

    private const DEITIES = [
        '青龙' => 'Naga Hijau', '明堂' => 'Aula Terang', '金匮' => 'Peti Emas',
        '天德' => 'Kebajikan Langit', '玉堂' => 'Aula Giok', '司命' => 'Penguasa Takdir',
        '天刑' => 'Hukuman Langit', '朱雀' => 'Burung Merah', '白虎' => 'Harimau Putih',
        '天牢' => 'Penjara Langit', '玄武' => 'Kura-kura Hitam', '勾陈' => 'Gou Chen',
    ];

    private const DIRECTIONS = [
        'north' => 'Utara', 'northeast' => 'Timur Laut', 'east' => 'Timur',
        'southeast' => 'Tenggara', 'south' => 'Selatan', 'southwest' => 'Barat Daya',
        'west' => 'Barat', 'northwest' => 'Barat Laut', 'center' => 'Tengah',
    ];

    /** @var array<string,string> */
    private const ACTIVITIES = [
        '001' => 'Memasang balok atap', '002' => 'Belajar keterampilan', '003' => 'Perdagangan atau transaksi',
        '004' => 'Menebang kayu', '005' => 'Bertemu kerabat dan teman', '006' => 'Membuat balok bangunan',
        '007' => 'Membuat atau menata dapur', '008' => 'Memperbaiki makam', '009' => 'Renovasi atau konstruksi',
        '010' => 'Memperbaiki pintu',
        '011' => 'Memperbaiki dinding', '012' => 'Memulai sekolah atau studi', '013' => 'Pindah atau masuk rumah',
        '014' => 'Memasukkan jenazah ke peti', '015' => 'Upacara kedewasaan', '016' => 'Memindahkan api atau perapian',
        '017' => 'Bepergian', '018' => 'Mengirim barang atau kekayaan', '019' => 'Berpisah tempat tinggal',
        '020' => 'Memanen madu', '021' => 'Mengolah atau membuka tanah', '022' => 'Menangkap ikan',
        '023' => 'Membuat peti mati', '024' => 'Memasang tirai atau kelambu', '025' => 'Menyambung bubungan',
        '026' => 'Membuka kembali makam', '027' => 'Membongkar dinding', '028' => 'Membuat patung atau lukisan ritual',
        '029' => 'Menutup lubang', '030' => 'Menikah', '031' => 'Memasang tempat tidur',
        '032' => 'Memasang mesin', '033' => 'Memasang alat penggilingan', '034' => 'Pemakaman',
        '035' => 'Memasang pintu', '036' => 'Memasang altar atau dupa', '037' => 'Memasang batu pondasi',
        '038' => 'Memperbaiki jalan', '039' => 'Membuka gudang', '040' => 'Pemberkatan atau pembukaan spiritual',
        '041' => 'Membangun toilet', '042' => 'Membuka usaha atau pasar', '043' => 'Membuat lubang tiang',
        '044' => 'Menggali kolam', '045' => 'Menggali kanal', '046' => 'Menyiapkan makam',
        '047' => 'Pulang ke keluarga asal', '048' => 'Memindahkan ke tempat peristirahatan', '049' => 'Mengenakan pakaian berkabung',
        '050' => 'Membersihkan rumah', '051' => 'Membongkar bangunan', '052' => 'Memasang papan nama',
        '053' => 'Menangkap hama atau hewan', '054' => 'Menggali sumur', '055' => 'Menjenguk orang sakit',
        '056' => 'Mengalirkan air', '057' => 'Melatih ternak', '058' => 'Merapikan kuku tangan dan kaki',
        '059' => 'Ritual penyucian dan puasa', '060' => 'Membasmi semut', '062' => 'Ritual doa bagi arwah',
        '063' => 'Mendirikan kuda-kuda bangunan', '064' => 'Menanam', '065' => 'Mencari pengobatan',
        '066' => 'Memohon keturunan', '067' => 'Mandi', '068' => 'Mengobati penyakit',
        '069' => 'Beternak', '070' => 'Memotong rambut', '071' => 'Berburu',
        '072' => 'Membangun atap atau rumah', '073' => 'Membuka tanah makam', '074' => 'Merobohkan rumah',
        '075' => 'Berdoa memohon berkah', '076' => 'Ritual sembahyang atau persembahan', '077' => 'Pindah tempat tinggal',
        '078' => 'Memindahkan peti jenazah', '079' => 'Menandatangani kontrak', '080' => 'Mendirikan nisan',
        '081' => 'Mendirikan pilar', '082' => 'Membangun tanggul', '083' => 'Menerima menantu laki-laki',
        '084' => 'Memasukkan ternak', '085' => 'Menerima uang atau kekayaan', '086' => 'Lamaran atau pertunangan',
        '087' => 'Mengatur jaringan atau tenun', '088' => 'Memasang jaring', '089' => 'Membeli atau menetapkan properti',
        '090' => 'Prosesi berkabung', '091' => 'Menambal dinding', '092' => 'Menjahit pakaian',
        '093' => 'Melepas pantangan atau gangguan', '094' => 'Meresmikan pertunangan', '095' => 'Gugatan hukum',
        '097' => 'Syukuran kepada dewa tanah', '098' => 'Mulai menjabat', '099' => 'Memulai pondasi',
        '100' => 'Menerima anggota keluarga atau pekerja', '101' => 'Membangun gudang', '102' => 'Membangun kuil',
        '103' => 'Membangun jembatan', '104' => 'Membangun kandang ternak', '105' => 'Membuat kapal',
        '106' => 'Membuat kendaraan', '107' => 'Akupunktur', '108' => 'Menanyakan nama calon pasangan',
        '109' => 'Selesai masa berkabung', '110' => 'Mengukir', '112' => 'Ritual syukur kepada dewa',
    ];

    public static function element(string $element): string
    {
        return self::ELEMENTS[$element] ?? ucfirst($element);
    }

    public static function pillar(array $pillar): array
    {
        $hanzi = (string)($pillar['ganzhi'] ?? '');
        $stemHanzi = (string)($pillar['stem']['hanzi'] ?? mb_substr($hanzi, 0, 1));
        $branchHanzi = (string)($pillar['branch']['hanzi'] ?? mb_substr($hanzi, 1, 1));
        $stem = self::STEMS[$stemHanzi] ?? ['reading' => $stemHanzi, 'element' => '-', 'polarity' => '-'];
        $branch = self::BRANCHES[$branchHanzi] ?? ['reading' => $branchHanzi, 'animal' => '-'];

        return [
            'hanzi' => $hanzi,
            'reading' => trim($stem['reading'] . ' ' . $branch['reading']),
            'stem_label' => trim($stem['element'] . ' ' . $stem['polarity']),
            'branch_label' => $branch['animal'],
            'label' => trim($hanzi . ' · ' . $stem['reading'] . ' ' . $branch['reading'] . ' · ' . $stem['element'] . ' ' . $stem['polarity'] . ' / ' . $branch['animal']),
        ];
    }

    public static function officer(string $hanzi, ?string $fallback = null): array
    {
        $data = self::OFFICERS[$hanzi] ?? ['name' => ($fallback ?: 'Not translated'), 'meaning' => 'Officer meaning is not available.'];
        return ['hanzi' => $hanzi, 'name' => $data['name'], 'meaning' => $data['meaning']];
    }

    public static function deity(?string $hanzi, ?string $path, ?string $luck): array
    {
        $hanzi = (string)$hanzi;
        return [
            'hanzi' => $hanzi,
            'name' => self::DEITIES[$hanzi] ?? ($hanzi !== '' ? 'Nama klasik Tongshu' : '-'),
            'path_label' => $path === 'yellow' ? 'Jalur Kuning' : ($path === 'black' ? 'Jalur Hitam' : '-'),
            'luck_label' => $luck === 'auspicious' ? 'Mendukung' : ($luck === 'inauspicious' ? 'Perlu waspada' : '-'),
        ];
    }

    public static function activities(array $ids, array $raw): array
    {
        $activityRaw = [];
        $notes = [];
        foreach ($raw as $hanzi) {
            $hanzi = (string)$hanzi;
            if (in_array($hanzi, ['馀事勿取', '余事勿取', '诸事不宜', '无'], true)) {
                $notes[] = $hanzi;
                continue;
            }
            $activityRaw[] = $hanzi;
        }

        $result = [];
        foreach ($ids as $index => $id) {
            $cleanId = str_replace('activity_', '', (string)$id);
            $hanzi = (string)($activityRaw[$index] ?? '');
            $result[] = [
                'id' => $cleanId,
                'hanzi' => $hanzi,
                'label' => self::ACTIVITIES[$cleanId] ?? 'Aktivitas tradisional',
            ];
        }

        foreach (array_merge(array_slice($activityRaw, count($ids)), $notes) as $hanzi) {
            $label = match ((string)$hanzi) {
                '馀事勿取', '余事勿取' => 'Jangan mengambil aktivitas lain di luar daftar',
                '诸事不宜' => 'Tidak dianjurkan untuk aktivitas penting',
                '无' => 'Tidak ada aktivitas khusus pada sumber',
                default => 'Catatan tambahan Tongshu',
            };
            $result[] = ['id' => null, 'hanzi' => (string)$hanzi, 'label' => $label];
        }
        return $result;
    }

    public static function direction(?string $direction): string
    {
        return self::DIRECTIONS[(string)$direction] ?? ((string)$direction ?: '-');
    }

    public static function branch(string $hanzi): array
    {
        $data = self::BRANCHES[$hanzi] ?? ['reading' => $hanzi, 'animal' => '-'];
        return ['hanzi' => $hanzi, 'reading' => $data['reading'], 'animal' => $data['animal']];
    }

    public static function tianYiForNatalPillar(?string $pillar): array
    {
        $stem = $pillar ? mb_substr($pillar, 0, 1) : '';
        $branches = match ($stem) {
            '甲', '戊', '庚' => ['丑', '未'],
            '乙', '己' => ['子', '申'],
            '丙', '丁' => ['亥', '酉'],
            '壬', '癸' => ['卯', '巳'],
            '辛' => ['寅', '午'],
            default => [],
        };
        return array_map([self::class, 'branch'], $branches);
    }
}
