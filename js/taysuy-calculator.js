/**
 * taysuy-calculator.js
 * Engine Frontend Kalkulator Tay Suy 2027 & Four Pillars Chart
 * Bazi Life Path — DJ Nordhawk Advisory
 * Sesuai SRS_kalkulator_tay_suy_2027.md
 */

(function () {
  'use strict';

  // ── Database Kota & Kabupaten Indonesia ──
  const INDONESIA_CITIES = [
    // DKI Jakarta & Banten
    { group: 'DKI Jakarta & Banten', name: 'Jakarta Pusat', lat: -6.1818, lng: 106.8227, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'DKI Jakarta & Banten', name: 'Jakarta Selatan', lat: -6.2615, lng: 106.8106, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'DKI Jakarta & Banten', name: 'Jakarta Barat', lat: -6.1683, lng: 106.7588, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'DKI Jakarta & Banten', name: 'Jakarta Timur', lat: -6.2250, lng: 106.9004, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'DKI Jakarta & Banten', name: 'Jakarta Utara', lat: -6.1214, lng: 106.7741, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'DKI Jakarta & Banten', name: 'Tangerang', lat: -6.1783, lng: 106.6319, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'DKI Jakarta & Banten', name: 'Tangerang Selatan (Tangsel)', lat: -6.2888, lng: 106.7179, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'DKI Jakarta & Banten', name: 'Serang', lat: -6.1200, lng: 106.1503, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'DKI Jakarta & Banten', name: 'Cilegon', lat: -6.0022, lng: 106.0506, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'DKI Jakarta & Banten', name: 'Lebak (Rangkasbitung)', lat: -6.3619, lng: 106.2483, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'DKI Jakarta & Banten', name: 'Pandeglang', lat: -6.3083, lng: 106.1067, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },

    // Jawa Barat
    { group: 'Jawa Barat', name: 'Bandung', lat: -6.9175, lng: 107.6191, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'Jawa Barat', name: 'Cimahi', lat: -6.8722, lng: 107.5425, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'Jawa Barat', name: 'Bekasi', lat: -6.2383, lng: 106.9756, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'Jawa Barat', name: 'Bogor', lat: -6.5971, lng: 106.8060, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'Jawa Barat', name: 'Depok', lat: -6.4025, lng: 106.7942, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'Jawa Barat', name: 'Cirebon', lat: -6.7320, lng: 108.5523, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'Jawa Barat', name: 'Sukabumi', lat: -6.9277, lng: 106.9300, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'Jawa Barat', name: 'Tasikmalaya', lat: -7.3274, lng: 108.2207, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'Jawa Barat', name: 'Karawang', lat: -6.3061, lng: 107.3019, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },

    // Jawa Tengah & DI Yogyakarta
    { group: 'DI Yogyakarta', name: 'Yogyakarta', lat: -7.7956, lng: 110.3695, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'DI Yogyakarta', name: 'Sleman', lat: -7.7156, lng: 110.3556, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'DI Yogyakarta', name: 'Bantul', lat: -7.8928, lng: 110.3289, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'Jawa Tengah', name: 'Semarang', lat: -6.9667, lng: 110.4167, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'Jawa Tengah', name: 'Surakarta (Solo)', lat: -7.5755, lng: 110.8243, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'Jawa Tengah', name: 'Magelang', lat: -7.4706, lng: 110.2178, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'Jawa Tengah', name: 'Pekalongan', lat: -6.8886, lng: 109.6753, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'Jawa Tengah', name: 'Tegal', lat: -6.8694, lng: 109.1402, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'Jawa Tengah', name: 'Banyumas (Purwokerto)', lat: -7.4244, lng: 109.2303, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'Jawa Tengah', name: 'Kudus', lat: -6.8047, lng: 110.8406, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },

    // Jawa Timur
    { group: 'Jawa Timur', name: 'Surabaya', lat: -7.2575, lng: 112.7521, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'Jawa Timur', name: 'Malang', lat: -7.9797, lng: 112.6304, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'Jawa Timur', name: 'Batu', lat: -7.8708, lng: 112.5272, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'Jawa Timur', name: 'Kediri', lat: -7.8480, lng: 112.0178, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'Jawa Timur', name: 'Madiun', lat: -7.6298, lng: 111.5239, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'Jawa Timur', name: 'Banyuwangi', lat: -8.2192, lng: 114.3692, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'Jawa Timur', name: 'Jember', lat: -8.1724, lng: 113.7007, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'Jawa Timur', name: 'Sidoarjo', lat: -7.4478, lng: 112.7183, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },

    // Sumatera
    { group: 'Sumatera', name: 'Medan', lat: 3.5952, lng: 98.6722, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'Sumatera', name: 'Banda Aceh', lat: 5.5483, lng: 95.3238, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'Sumatera', name: 'Padang', lat: -0.9471, lng: 100.4172, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'Sumatera', name: 'Pekanbaru', lat: 0.5071, lng: 101.4478, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'Sumatera', name: 'Batam', lat: 1.1301, lng: 104.0529, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'Sumatera', name: 'Palembang', lat: -2.9761, lng: 104.7754, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'Sumatera', name: 'Bandar Lampung', lat: -5.4500, lng: 105.2667, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },

    // Bali & Nusa Tenggara
    { group: 'Bali & Nusa Tenggara', name: 'Denpasar', lat: -8.6705, lng: 115.2126, tz: 'Asia/Makassar', zone: 'WITA', offset: 'UTC+8' },
    { group: 'Bali & Nusa Tenggara', name: 'Badung (Kuta / Canggu)', lat: -8.5833, lng: 115.1833, tz: 'Asia/Makassar', zone: 'WITA', offset: 'UTC+8' },
    { group: 'Bali & Nusa Tenggara', name: 'Gianyar (Ubud)', lat: -8.5333, lng: 115.3167, tz: 'Asia/Makassar', zone: 'WITA', offset: 'UTC+8' },
    { group: 'Bali & Nusa Tenggara', name: 'Mataram (Lombok)', lat: -8.5833, lng: 116.1167, tz: 'Asia/Makassar', zone: 'WITA', offset: 'UTC+8' },
    { group: 'Bali & Nusa Tenggara', name: 'Kupang', lat: -10.1772, lng: 123.6070, tz: 'Asia/Makassar', zone: 'WITA', offset: 'UTC+8' },

    // Kalimantan
    { group: 'Kalimantan', name: 'Pontianak (WIB)', lat: -0.0263, lng: 109.3425, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'Kalimantan', name: 'Banjarmasin (WITA)', lat: -3.3194, lng: 114.5908, tz: 'Asia/Makassar', zone: 'WITA', offset: 'UTC+8' },
    { group: 'Kalimantan', name: 'Balikpapan (WITA)', lat: -1.2379, lng: 116.8529, tz: 'Asia/Makassar', zone: 'WITA', offset: 'UTC+8' },
    { group: 'Kalimantan', name: 'Samarinda (WITA)', lat: -0.5022, lng: 117.1536, tz: 'Asia/Makassar', zone: 'WITA', offset: 'UTC+8' },

    // Sulawesi, Maluku & Papua
    { group: 'Sulawesi & Indonesia Timur', name: 'Makassar', lat: -5.1477, lng: 119.4327, tz: 'Asia/Makassar', zone: 'WITA', offset: 'UTC+8' },
    { group: 'Sulawesi & Indonesia Timur', name: 'Manado', lat: 1.4748, lng: 124.8428, tz: 'Asia/Makassar', zone: 'WITA', offset: 'UTC+8' },
    { group: 'Sulawesi & Indonesia Timur', name: 'Ambon (WIT)', lat: -3.6547, lng: 128.1906, tz: 'Asia/Jayapura', zone: 'WIT', offset: 'UTC+9' },
    { group: 'Sulawesi & Indonesia Timur', name: 'Jayapura (WIT)', lat: -2.5337, lng: 140.7181, tz: 'Asia/Jayapura', zone: 'WIT', offset: 'UTC+9' },

    // Kustom / Luar Negeri
    { group: 'Lainnya', name: 'Lainnya / Luar Negeri (Kustom)', lat: null, lng: null, tz: 'Asia/Jakarta', zone: 'Custom', offset: 'Custom' }
  ];

  // ── Kamus Elemen & Shio ──
  const ELEMENT_MAP = {
    'Wood': { id: 'Kayu', color: '#38B282', bg: 'rgba(56, 178, 130, 0.15)', border: '#38B282', zh: '木' },
    'Fire': { id: 'Api', color: '#E05A47', bg: 'rgba(224, 90, 71, 0.15)', border: '#E05A47', zh: '火' },
    'Earth': { id: 'Tanah', color: '#C8963E', bg: 'rgba(200, 150, 62, 0.15)', border: '#C8963E', zh: '土' },
    'Metal': { id: 'Logam', color: '#D4AF37', bg: 'rgba(212, 175, 55, 0.15)', border: '#D4AF37', zh: '金' },
    'Water': { id: 'Air', color: '#4A90E2', bg: 'rgba(74, 144, 226, 0.15)', border: '#4A90E2', zh: '水' }
  };

  const ZODIAC_MAP = {
    'Rat': 'Tikus',
    'Ox': 'Kerbau',
    'Tiger': 'Harimau',
    'Rabbit': 'Kelinci',
    'Dragon': 'Naga',
    'Snake': 'Ular',
    'Horse': 'Kuda',
    'Goat': 'Kambing',
    'Monkey': 'Monyet',
    'Rooster': 'Ayam',
    'Dog': 'Anjing',
    'Pig': 'Babi'
  };

  const BRANCH_TO_ZODIAC = {
    '子': { id: 'rat', name: 'Tikus', pinyin: 'Zi' },
    '丑': { id: 'ox', name: 'Kerbau', pinyin: 'Chou' },
    '寅': { id: 'tiger', name: 'Harimau', pinyin: 'Yin' },
    '卯': { id: 'rabbit', name: 'Kelinci', pinyin: 'Mao' },
    '辰': { id: 'dragon', name: 'Naga', pinyin: 'Chen' },
    '巳': { id: 'snake', name: 'Ular', pinyin: 'Si' },
    '午': { id: 'horse', name: 'Kuda', pinyin: 'Wu' },
    '未': { id: 'goat', name: 'Kambing', pinyin: 'Wei' },
    '申': { id: 'monkey', name: 'Monyet', pinyin: 'Shen' },
    '酉': { id: 'rooster', name: 'Ayam', pinyin: 'You' },
    '戌': { id: 'dog', name: 'Anjing', pinyin: 'Xu' },
    '亥': { id: 'pig', name: 'Babi', pinyin: 'Hai' }
  };

  const TG_CODE_MAP = {
    'Friend': 'F (Bi Jian)',
    'Rob Wealth': 'RW (Jie Cai)',
    'Eating God': 'EG (Shi Shen)',
    'Hurting Officer': 'HO (Shang Guan)',
    'Direct Wealth': 'DW (Zheng Cai)',
    'Indirect Wealth': 'IW (Pian Cai)',
    '7 Killings': '7K (Qi Sha)',
    'Seven Killings': '7K (Qi Sha)',
    'Direct Officer': 'DO (Zheng Guan)',
    'Direct Resource': 'DR (Zheng Yin)',
    'Indirect Resource': 'IR (Pian Yin)',
    'Day Master': 'DM (Diri)',
    'Self': 'DM (Diri)'
  };

  // ── KONFIGURASI DAN CONTENT DICTIONARY TAY SUY 2027 (SRS BAGIAN 13 & 15) ──
  const TAI_SUI_2027_CONFIG = {
    calculatorId: 'tai_sui_2027_v1',
    targetYear: 2027,
    targetGanzhi: '丁未',
    targetBranch: '未',
    targetZodiacLabel: 'Kambing',
    relationVersion: 'earthly_branch_relations_v1',
    diagnosisContentVersion: 'tai_sui_2027_diagnosis_id_v1'
  };

  const TAI_SUI_2027_DICTIONARY = {
    'goat_zhi_2027': {
      resultKey: 'goat_zhi_2027',
      title: 'Zhi Tai Sui 2027 (Tahun Shio Sendiri)',
      badgeClass: 'badge-zhi',
      relations: [
        { type: 'zhi', label: 'Zhi (Duduk / Sama)', formula: '未 = 未', note: 'Cabang kelahiran sama dengan cabang target tahun — kesamaan cabang tidak otomatis berarti tekanan' }
      ],
      summary: 'Cabang Tahun kelahiran Anda sama dengan Cabang tahun berjalan yaitu 未 (Kambing). Dalam tradisi BaZi, kondisi ini disebut Zhi Tai Sui — periode penting ketika sorotan, identitas, dan evaluasi diri berada di titik puncak. Perlu diperjelas: kesamaan cabang ini tidak secara otomatis menghasilkan tekanan atau masalah; dampak aktual bergantung pada keseluruhan struktur natal dan Da Yun aktif.',
      diagnosis: [
        'Tahun 2027 merupakan siklus evaluasi diri: arah hidup, prioritas karir, dan keputusan penting cenderung menuntut kejelasan lebih tinggi.',
        'Pola lama atau rencana tertunda layak ditinjau kembali secara sadar agar langkah ke depan terbebas dari beban komitmen usang.',
        'Ini adalah penanda momentum penataan ulang fokus. Sama-cabang tidak berarti tekanan otomatis; kondisi aktual ditentukan oleh konteks natal keseluruhan.'
      ],
      watchlist: [
        'Jumlah komitmen baru yang Anda ambil secara bersamaan',
        'Perubahan peran atau tanggung jawab dalam karir dan keluarga',
        'Kebiasaan lama yang berulang tanpa evaluasi kritis',
        'Keseimbangan antara keinginan berubah cepat dan kesiapan sistem'
      ],
      nextSteps: [
        'Petakan komitmen utama untuk 2027 dan pangkas agenda yang tidak lagi produktif.',
        'Pilih maksimal dua sasaran strategis untuk dieksekusi secara bertahap dan terukur.',
        'Buat jadwal evaluasi berkala agar keputusan penting tidak didorong oleh reaksi impulsif.'
      ]
    },
    'ox_chong_xing_2027': {
      resultKey: 'ox_chong_xing_2027',
      title: 'Chong + Xing Tai Sui 2027 (Benturan Oposisi & Gesekan)',
      badgeClass: 'badge-chong',
      relations: [
        { type: 'chong', label: 'Chong (Berhadapan)', formula: '丑–未', note: 'Oposisi langsung 180 derajat antar cabang bumi' },
        { type: 'xing', label: 'Xing (Punishment)', formula: '未刑丑', note: 'Gesekan dinamis dalam rantai cabang tanah' }
      ],
      summary: 'Cabang Tahun Anda adalah 丑 (Kerbau), yang berada tepat 180° berhadapan (Chong) dan membentuk relasi gesekan (Xing) dengan Cabang Kambing (未) 2027. Ini adalah periode penyesuaian arah, restrukturisasi, dan uji ketahanan rencana.',
      diagnosis: [
        'Dua relasi ini menandakan potensi perubahan dinamis, pergeseran lingkungan, atau tekanan operasional yang menuntut persiapan matang.',
        'Dalam literatur BaZi klasik, benturan tanah 丑–未 merepresentasikan dinamika Gudang/Makam (库/墓): kesiapan kapasitas diri dan fungsi elemen menentukan apakah energi bergerak produktif atau memicu kebocoran sumber daya.',
        'Adanya relasi ganda tidak menandakan situasi berlipat ganda, melainkan panduan untuk memperkuat manajemen risiko dan menyiapkan alternatif langkah.',
        'Tujuan diagnosis ini adalah membangun kesiapan taktis dan ketenangan eksekusi, terpisah dari kecemasan berlebih.'
      ],
      watchlist: [
        'Perubahan mendadak pada struktur kerja, lokasi, atau lingkup tanggung jawab',
        'Klausul perjanjian kerjasama, hak kewajiban, dan tenggat pembayaran',
        'Friksi komunikasi yang rentan membesar jika direspons dengan terburu-buru',
        'Mengambil keputusan finansial bernilai besar tanpa mitigasi risiko yang memadai'
      ],
      nextSteps: [
        'Siapkan rencana cadangan (Plan B) untuk setiap agenda krusial dan keputusan finansial besar.',
        'Periksa ulang dokumen legal, kontrak kemitraan, dan tenggat kerja sebelum menyetujuinya.',
        'Ambil jeda waktu sebelum merespons dinamika yang memanas agar keputusan tetap rasional.',
        'Alokasikan dana darurat dan fleksibilitas waktu ekstra untuk mengantisipasi perubahan.'
      ]
    },
    'dog_xing_po_2027': {
      resultKey: 'dog_xing_po_2027',
      title: 'Xing + Po Tai Sui 2027 (Gesekan & Keretakan Struktur)',
      badgeClass: 'badge-xing',
      relations: [
        { type: 'xing', label: 'Xing (Punishment)', formula: '戌刑未', note: 'Relasi gesekan klasik antar pilar tanah' },
        { type: 'po', label: 'Po (Destruction / Keretakan)', formula: '未–戌', note: 'Relasi Liu Po — potensi keretakan atau pembatalan rencana' }
      ],
      summary: 'Cabang Tahun Anda adalah 戌 (Anjing), yang memiliki relasi Xing (gesekan struktural) dan Po (keretakan / kerusakan) terhadap Cabang Kambing (未) 2027. Kombinasi ini menandakan potensi friksi dan keretakan komitmen jika pondasi kesepakatan tidak dijaga kokoh.',
      diagnosis: [
        'Sebagai bagian dari pilar tanah, gesekan 戌–未 menguji ketahanan struktur aset dan komitmen kerja sama: pastikan pembagian hasil dan wewenang tercatat transparan.',
        'Analisis ini mengarahkan perhatian pada transparansi wewenang, kerapian dokumentasi, dan penyelesaian friksi sebelum merusak hubungan.',
        'Relasi Po (Keretakan / Kerusakan) mengingatkan potensi terputusnya rencana, kebocoran komitmen, atau friksi internal yang merapuhkan kerjasama.',
        'Hasil ini berfungsi sebagai instrumen audit hubungan profesional, terpisah dari vonis fatalistik keretakan kemitraan.'
      ],
      watchlist: [
        'Pembagian peran kerja atau ekspektasi yang belum ditegaskan secara gamblang',
        'Kesepakatan lisan bernilai penting yang belum diikat secara tertulis',
        'Kendala operasional minor yang diabaikan hingga menumpuk',
        'Asumsi sepihak bahwa rekan kerja atau mitra sudah memahami detail rencana Anda'
      ],
      nextSteps: [
        'Perjelas batasan tanggung jawab dan indikator keberhasilan pada setiap kolaborasi.',
        'Dokumentasikan setiap komitmen penting dan perubahan klausul secara tertulis.',
        'Selesaikan pemeliharaan teknis atau perbedaan pendapat sedini mungkin.',
        'Jadwalkan komunikasi berkala pada kerja sama strategis untuk menjaga keselarasan.'
      ]
    },
    'rat_hai_2027': {
      resultKey: 'rat_hai_2027',
      title: 'Hai Tai Sui 2027 (Friksi Komunikasi & Ekspektasi)',
      badgeClass: 'badge-hai',
      relations: [
        { type: 'hai', label: 'Hai (Harm / Friksi Tidak Langsung)', formula: '子–未', note: 'Salah satu dari Enam Pasangan Hai (Liu Hai)' }
      ],
      summary: 'Cabang Tahun Anda adalah 子 (Tikus), yang membentuk pasangan Liu Hai (relasi friksi tidak langsung) terhadap Cabang Kambing (未) 2027. Periode ini menekankan pentingnya kejelasan ekspektasi dan presisi komunikasi.',
      diagnosis: [
        'Relasi ini mencerminkan potensi mispersepsi, asumsi yang tidak teruji, atau pesan terselubung yang belum tersampaikan secara terbuka.',
        'Fokus pembacaan ini: memperkuat kejelasan dialog dan ketelitian data operasional.',
        'Kondisi ini menjadi panduan untuk menjaga transparansi kerja sama agar tidak timbul salah paham.'
      ],
      watchlist: [
        'Asumsi pribadi yang belum dicek kebenarannya terhadap fakta lapangan',
        'Instruksi kerja krusial yang hanya disampaikan secara lisan tanpa rekam jejak',
        'Perbedaan ekspektasi tersembunyi dalam hubungan bisnis maupun relasi personal',
        'Keputusan reaktif yang diambil berdasarkan rumor atau informasi yang belum terverifikasi'
      ],
      nextSteps: [
        'Konfirmasi dan sinkronkan ekspektasi bersama sebelum memulai proyek kolaboratif.',
        'Kirimkan ringkasan tertulis segera setelah pertemuan atau diskusi strategis.',
        'Verifikasi setiap data dari sumber utama sebelum menentukan langkah lanjutan.',
        'Bahas ketidaknyamanan komunikasi lebih dini dengan pendekatan terbuka dan solutif.'
      ]
    },
    'no_year_branch_match_2027': {
      resultKey: 'no_year_branch_match_2027',
      title: 'Pilar Tahun Netral (Bebas Fan Tai Sui 2027)',
      badgeClass: 'badge-nomatch',
      relations: [],
      summary: 'Shio / Cabang Tahun kelahiran Anda tidak memiliki relasi benturan langsung (Zhi, Chong, Xing, Hai, atau Po) terhadap Tahun Kambing 2027 (丁未). Posisi energi tahunan berada dalam kondisi netral bagi pilar tahun Anda.',
      diagnosis: [
        'Pilar Tahun Anda berada di luar kelompok benturan Fan Tai Sui 2027, sehingga dinamika eksternal relatif lebih tenang.',
        'Kondisi netral ini memberi keleluasaan lebih baik untuk mengeksekusi rencana tanpa friksi tahunan yang dominan.',
        'Dinamika harian dan peluang spesifik tetap dipengaruhi oleh keseluruhan Empat Pilar (Tahun, Bulan, Hari, Jam) serta siklus Da Yun Anda.'
      ],
      watchlist: [
        'Konsistensi eksekusi target, pengelolaan modal, dan prioritas tahunan Anda',
        'Akurasi jam dan tanggal lahir untuk pemetaan 4 pilar yang lebih komprehensif',
        'Menjaga disiplin tindakan tanpa bergantung pada anggapan tahun sepenuhnya tanpa kendala'
      ],
      nextSteps: [
        'Manfaatkan stabilitas energi tahun 2027 untuk memacu eksekusi proyek utama Anda.',
        'Perkuat sistem operasional dan keahlian inti guna menyongsong peluang berikutnya.',
        'Gunakan kalkulator BaZi 4 Pilar lengkap bila ingin membedah waktu (timing) karir dan keuangan secara spesifik.'
      ]
    }
  };

  // ── Helper HTML Escape ──
  function escapeHtml(str) {
    if (!str && str !== 0) return '';
    return String(str)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#039;');
  }

  // ── DOM Ready Initialization ──
  document.addEventListener('DOMContentLoaded', initTaySuiCalculator);

  function initTaySuiCalculator() {
    const form = document.getElementById('taySuiForm');
    const citySelect = document.getElementById('baziCity');
    const customCityWrap = document.getElementById('customCityWrap');
    const tzHiddenInput = document.getElementById('baziTz');
    const tzLabelText = document.getElementById('tzLabelText');
    const tzUtcBadge = document.getElementById('tzUtcBadge');
    const customTzSelect = document.getElementById('customTzSelect');
    const unknownTimeCheckbox = document.getElementById('unknownTime');
    const hourInput = document.getElementById('birthHour');
    const minuteInput = document.getElementById('birthMinute');
    const timeWarning = document.getElementById('unknownTimeWarning');
    const btnRecalc = document.getElementById('btnRecalculate');

    if (!form) return;

    // Populate City Select
    if (citySelect) {
      citySelect.innerHTML = '';
      const groups = {};
      INDONESIA_CITIES.forEach((c, idx) => {
        const grp = c.group || 'Lainnya';
        if (!groups[grp]) groups[grp] = [];
        groups[grp].push({ city: c, idx: idx });
      });

      Object.keys(groups).forEach(grpName => {
        const optgroup = document.createElement('optgroup');
        optgroup.label = grpName;
        groups[grpName].forEach(item => {
          const opt = document.createElement('option');
          opt.value = item.idx;
          opt.textContent = item.city.name + (item.city.zone !== 'Custom' ? ` (${item.city.zone})` : '');
          optgroup.appendChild(opt);
        });
        citySelect.appendChild(optgroup);
      });

      function updateTimezoneDisplay(cityObj) {
        if (!cityObj) return;
        if (cityObj.zone === 'Custom') {
          if (customCityWrap) customCityWrap.style.display = 'block';
          const selectedCustomTz = customTzSelect?.value || 'Asia/Jakarta';
          if (tzHiddenInput) tzHiddenInput.value = selectedCustomTz;
          if (tzLabelText) tzLabelText.textContent = `Kustom · ${selectedCustomTz}`;
          if (tzUtcBadge) tzUtcBadge.textContent = 'Custom';
        } else {
          if (customCityWrap) customCityWrap.style.display = 'none';
          if (tzHiddenInput) tzHiddenInput.value = cityObj.tz;
          if (tzLabelText) tzLabelText.textContent = `${cityObj.zone} · ${cityObj.tz}`;
          if (tzUtcBadge) tzUtcBadge.textContent = cityObj.offset || 'UTC+7';
        }
      }

      updateTimezoneDisplay(INDONESIA_CITIES[0]);

      citySelect.addEventListener('change', function () {
        const selected = INDONESIA_CITIES[parseInt(this.value, 10)];
        updateTimezoneDisplay(selected);
      });

      if (customTzSelect) {
        customTzSelect.addEventListener('change', function () {
          const selected = INDONESIA_CITIES[parseInt(citySelect.value, 10)];
          if (selected && selected.zone === 'Custom') {
            if (tzHiddenInput) tzHiddenInput.value = this.value;
            if (tzLabelText) tzLabelText.textContent = `Kustom · ${this.value}`;
          }
        });
      }
    }

    // Toggle unknown time
    if (unknownTimeCheckbox) {
      unknownTimeCheckbox.addEventListener('change', function () {
        if (this.checked) {
          if (hourInput) {
            hourInput.value = '12';
            hourInput.disabled = true;
          }
          if (minuteInput) {
            minuteInput.value = '00';
            minuteInput.disabled = true;
          }
          if (timeWarning) timeWarning.style.display = 'block';
        } else {
          if (hourInput) hourInput.disabled = false;
          if (minuteInput) minuteInput.disabled = false;
          if (timeWarning) timeWarning.style.display = 'none';
        }
      });
    }

    // Default Date
    const dateInput = document.getElementById('birthDate');
    if (dateInput && !dateInput.value) {
      dateInput.value = '1997-02-03';
    }

    // Recalculate Button
    if (btnRecalc) {
      btnRecalc.addEventListener('click', function () {
        const resultsBox = document.getElementById('taySuiResults');
        if (resultsBox) resultsBox.style.display = 'none';
        const formCard = document.getElementById('taySuiFormCard');
        if (formCard) formCard.scrollIntoView({ behavior: 'smooth', block: 'center' });
        if (dateInput) dateInput.focus();
      });
    }

    // Submit handler
    form.addEventListener('submit', handleTaySuiSubmit);
  }

  // ── Form Submit Handler ──
  async function handleTaySuiSubmit(e) {
    e.preventDefault();

    const submitBtn = document.getElementById('btnSubmitTaySui');
    const errorBox = document.getElementById('taySuiErrorBox');
    const resultsContainer = document.getElementById('taySuiResults');
    const loadingBox = document.getElementById('taySuiLoading');

    if (errorBox) {
      errorBox.style.display = 'none';
      errorBox.textContent = '';
    }
    if (resultsContainer) {
      resultsContainer.style.display = 'none';
    }

    const dateVal = document.getElementById('birthDate')?.value || '';
    const hourVal = parseInt(document.getElementById('birthHour')?.value ?? '12', 10);
    const minuteVal = parseInt(document.getElementById('birthMinute')?.value ?? '0', 10);
    const sexVal = document.querySelector('input[name="sex"]:checked')?.value || 'M';
    const timeStandardVal = document.getElementById('timeStandard')?.value || 'civil';
    const cityIdx = parseInt(document.getElementById('baziCity')?.value ?? '0', 10);
    const selectedCity = INDONESIA_CITIES[cityIdx] || INDONESIA_CITIES[0];

    let cityName = selectedCity.name.replace(/\s*\(.*?\)\s*/g, '').trim();
    let lat = selectedCity.lat;
    let lng = selectedCity.lng;
    let tzStr = document.getElementById('baziTz')?.value || selectedCity.tz;

    if (selectedCity.zone === 'Custom') {
      const customName = document.getElementById('customCityName')?.value.trim();
      cityName = (customName || 'Jakarta').replace(/[^a-zA-Z0-9\s]/g, '').trim();
      const customLat = parseFloat(document.getElementById('customLat')?.value);
      const customLng = parseFloat(document.getElementById('customLng')?.value);
      lat = !isNaN(customLat) ? customLat : null;
      lng = !isNaN(customLng) ? customLng : null;
      tzStr = document.getElementById('customTzSelect')?.value || tzStr;
    }

    if (!dateVal) {
      showError('Masukkan tanggal lahir Anda.');
      return;
    }

    const [yearStr, monthStr, dayStr] = dateVal.split('-');
    const year = parseInt(yearStr, 10);
    const month = parseInt(monthStr, 10);
    const day = parseInt(dayStr, 10);

    if (isNaN(year) || isNaN(month) || isNaN(day) || year < 1900 || year > 2100) {
      showError('Tanggal lahir belum didukung oleh kalkulator (Rentang: 1900–2100).');
      return;
    }

    if (isNaN(hourVal) || hourVal < 0 || hourVal > 23 || isNaN(minuteVal) || minuteVal < 0 || minuteVal > 59) {
      showError('Gunakan format jam lahir yang valid (Jam 0–23, Menit 0–59).');
      return;
    }

    const payload = {
      year: year,
      month: month,
      day: day,
      hour: hourVal,
      minute: minuteVal,
      city: cityName,
      sex: sexVal,
      time_standard: timeStandardVal,
      calendar: 'gregorian',
      tz_str: tzStr
    };

    if (lat !== null && lng !== null) {
      payload.lat = lat;
      payload.lng = lng;
    }

    setLoading(true);

    try {
      let baziData = null;
      let phpProxySuccess = false;

      // 1. Coba lewat PHP Backend Adapter khusus Tay Suy jika tersedia
      try {
        const apiPath = (window.location.pathname.indexOf('/artikel/') !== -1) ? '../../api/taysuy.php' : 'api/taysuy.php';
        const response = await fetch(apiPath, {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json'
          },
          body: JSON.stringify(payload)
        });

        const rawText = await response.text();
        if (rawText && rawText.trim()) {
          try {
            const json = JSON.parse(rawText);
            if (response.ok && json.success && json.data) {
              baziData = json.data;
              phpProxySuccess = true;
            } else if (response.status === 422 || response.status === 400) {
              showError(json.error?.message || 'Format data kelahiran tidak valid.');
              return;
            }
          } catch (_) {}
        }
      } catch (_) {}

      // 2. Direct Provider Fallback (FreeAstroAPI) untuk static hosting dengan API Key Tay Suy
      if (!phpProxySuccess || !baziData) {
        const directPayload = {
          year: year,
          month: month,
          day: day,
          hour: hourVal,
          minute: minuteVal,
          city: cityName,
          sex: sexVal,
          time_standard: timeStandardVal,
          calendar: 'gregorian',
          tz_str: tzStr,
          include_ten_gods: true,
          include_pinyin: true,
          include_stars: false,
          include_interactions: false,
          include_professional: false,
          include_debug: false
        };

        if (lat !== null && lng !== null) {
          directPayload.lat = lat;
          directPayload.lng = lng;
        }

        const directResp = await fetch('https://api.freeastroapi.com/api/v1/chinese/bazi', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            // Key Rotation — 4 keys × 6 jam/slot, berbasis jam lokal WIB (UTC+7)
            // Slot 00–06: key0 | 06–12: key1 | 12–18: key2 | 18–24: key3
            'x-api-key': (function() {
              const KEYS = [
                'a208d843c1dc4179a95681f28be03ea93a44df62bf557cddbff610384ae90618', // slot 00-06 WIB
                'e23a393d3860792123725cf9586f401fd199fa192ea4c2d135b37eb7a19ac847', // slot 06-12 WIB
                '1ef33457029f21a0291524b4029d92cb11771df3308d1f1ec50eca2897f2ea51', // slot 12-18 WIB
                '4c92fcf38bc9bd29c7f24e94a05e5af781818eda95db09c0b793d2003a234731'  // slot 18-24 WIB
              ];
              const wibHour = (new Date().getUTCHours() + 7) % 24;
              return KEYS[Math.floor(wibHour / 6)];
            })()
          },
          body: JSON.stringify(directPayload)
        });

        const directText = await directResp.text();
        if (!directResp.ok) {
          let errDetail = 'Kalkulator belum dapat memproses data Anda. Silakan coba lagi.';
          if (directResp.status === 429) {
            errDetail = 'Kapasitas server perhitungan sedang padat. Silakan tunggu 5–10 detik sebelum mencoba kembali.';
          } else {
            try {
              const errJson = JSON.parse(directText);
              if (errJson.message) errDetail = errJson.message;
            } catch (_) {}
          }
          showError(errDetail);
          return;
        }

        baziData = JSON.parse(directText);
      }

      // Render Hasil
      const missingHour = document.getElementById('unknownTime')?.checked || false;
      renderTaySuiResults(baziData, missingHour);
      if (resultsContainer) {
        resultsContainer.style.display = 'block';
        resultsContainer.scrollIntoView({ behavior: 'smooth', block: 'start' });
      }

    } catch (err) {
      showError('Gagal terhubung ke engine perhitungan. Periksa koneksi internet Anda atau coba sesaat lagi.');
      console.error('Tay Sui calculation error:', err);
    } finally {
      setLoading(false);
    }

    function setLoading(isLoading) {
      if (submitBtn) {
        submitBtn.disabled = isLoading;
        submitBtn.innerHTML = isLoading 
          ? '<span class="spinner-inline"></span> Memeriksa Tay Suy 2027...' 
          : 'Cek Tay Suy 2027 <span>→</span>';
      }
      if (loadingBox) {
        loadingBox.style.display = isLoading ? 'block' : 'none';
      }
    }

    function showError(msg) {
      if (errorBox) {
        errorBox.textContent = msg;
        errorBox.style.display = 'block';
        errorBox.scrollIntoView({ behavior: 'smooth', block: 'center' });
      } else {
        alert(msg);
      }
    }
  }

  // ── Render Results Handler ──
  function renderTaySuiResults(data, missingHour) {
    if (!data) return;

    // Normalisasi struktur pilar
    let pillars = {};
    const rawPillars = data.pillars || data.four_pillars || {};
    if (Array.isArray(rawPillars)) {
      rawPillars.forEach(p => {
        if (p.label) pillars[p.label] = p;
      });
    } else {
      pillars = rawPillars;
    }

    // 1. Render Bagan 4 Pilar
    renderFourPillarsTable(pillars);

    // 2. Ekstraksi Cabang Tahun (year_pillar.branch)
    const yearPillar = pillars.year || {};
    const yearBranchChar = yearPillar.zhi || yearPillar.branch || '';
    const yearStemChar = yearPillar.gan || yearPillar.stem || '';
    const yearGanzhi = `${yearStemChar}${yearBranchChar}`.trim() || '–';

    // 3. Klasifikasi Mesin Tay Sui 2027 (SRS Bagian 13.2)
    let resultKey = 'no_year_branch_match_2027';
    if (yearBranchChar === '未') {
      resultKey = 'goat_zhi_2027';
    } else if (yearBranchChar === '丑') {
      resultKey = 'ox_chong_xing_2027';
    } else if (yearBranchChar === '戌') {
      resultKey = 'dog_xing_po_2027';
    } else if (yearBranchChar === '子') {
      resultKey = 'rat_hai_2027';
    } else {
      resultKey = 'no_year_branch_match_2027';
    }

    const diagnosisItem = TAI_SUI_2027_DICTIONARY[resultKey];
    const zodiacInfo = BRANCH_TO_ZODIAC[yearBranchChar] || { name: 'Sesuai Pilar', pinyin: '' };

    // 4. Jalankan Resolver Pipeline (§6 → §8 → §5 → §9 → §12)
    const relEval = evaluateBranchTo2027(yearBranchChar);
    const resolverResult = resolveInteraction(relEval.type, yearBranchChar, !!missingHour);
    const vaultStatus = resolveVaultActivation(relEval.type, yearBranchChar, resolverResult);
    const verdict = computeVerdict(relEval.type, resolverResult, vaultStatus);
    const confidence = computeConfidence(resolverResult, verdict);

    // §12 Audit Trace (dev only)
    buildAuditTrace(yearBranchChar, relEval.type, resolverResult, vaultStatus, verdict, confidence);

    // 5. Render Kesimpulan Diagnostik Tay Sui 2027 (Hasil Utama Pilar Tahun)
    renderTaySuiConclusionCard(diagnosisItem, yearBranchChar, yearGanzhi, zodiacInfo, verdict, confidence);

    // 6. Render Insight Sekunder Multi-Pilar (Bulan, Hari, Jam)
    renderMultiPillarInsights(pillars, !!missingHour);
  }


  // ── 1. Render Bagan 4 Pilar (Master Chart Table) ──
  function renderFourPillarsTable(pillars) {
    const tableContainer = document.getElementById('pillarsTableBody');
    if (!tableContainer || !pillars) return;

    const order = [
      { key: 'hour', label: 'Jam (Hour)', sub: 'Pilar Jam' },
      { key: 'day', label: 'Hari (Day)', sub: 'Pilar Hari (Diri)' },
      { key: 'month', label: 'Bulan (Month)', sub: 'Pilar Bulan' },
      { key: 'year', label: 'Tahun (Year)', sub: 'Pilar Tahun' }
    ];

    const colData = order.map(col => {
      const p = pillars[col.key] || {};
      const isDay = col.key === 'day';
      const isYear = col.key === 'year';

      const stemChar = p.gan || p.stem || '–';
      const branchChar = p.zhi || p.branch || '–';
      const stemPinyin = p.gan_pinyin || p.gan_info?.pinyin || p.stem_pinyin || '';
      const branchPinyin = p.zhi_pinyin || p.zhi_info?.pinyin || p.branch_pinyin || '';

      const stemElemName = p.gan_info?.element || p.element_stem || p.stem_element || 'Metal';
      const branchElemName = p.zhi_info?.element || p.element_branch || p.branch_element || 'Metal';

      const stemElem = ELEMENT_MAP[stemElemName] || { id: stemElemName, color: 'var(--text-dk-primary)' };
      const branchElem = ELEMENT_MAP[branchElemName] || { id: branchElemName, color: 'var(--text-dk-primary)' };

      const rawTg = isDay ? 'Day Master' : (p.ten_gods?.stem || p.ten_god || p.ten_god_stem || '–');
      const tgCode = isDay ? 'Day Master (DM)' : (TG_CODE_MAP[rawTg] || rawTg);

      const rawZodiac = p.zhi_info?.zodiac || p.animal || p.zodiac || '';
      const zodiacName = ZODIAC_MAP[rawZodiac] || BRANCH_TO_ZODIAC[branchChar]?.name || rawZodiac;

      // Hidden Stems
      const rawHidden = p.ten_gods?.hidden || p.hidden_stems || [];
      const hiddenList = [];
      if (Array.isArray(rawHidden)) {
        rawHidden.forEach(hs => {
          const hsChar = hs.gan || hs.stem || '';
          const hsElemName = hs.info?.element || hs.element || '';
          const hsElem = ELEMENT_MAP[hsElemName] || { id: hsElemName, color: 'var(--taupe)' };
          const hsPinyin = hs.pinyin || hs.info?.pinyin || '';
          const hsTgRaw = hs.ten_god || hs.god || '';
          const hsTgCode = TG_CODE_MAP[hsTgRaw] || hsTgRaw;

          hiddenList.push({
            char: hsChar,
            pinyin: hsPinyin,
            elemInfo: hsElem,
            tgCode: hsTgCode
          });
        });
      }

      return {
        col: col,
        isDay: isDay,
        isYear: isYear,
        stemChar: stemChar,
        branchChar: branchChar,
        stemPinyin: stemPinyin,
        branchPinyin: branchPinyin,
        stemElem: stemElem,
        branchElem: branchElem,
        tgCode: tgCode,
        zodiacName: zodiacName,
        hiddenList: hiddenList
      };
    });

    tableContainer.innerHTML = `
      <div class="bazi-chart-wrapper">
        <table class="bazi-master-table" role="table" aria-label="Bagan Empat Pilar Kelahiran">
          <thead>
            <tr>
              ${colData.map(c => `
                <th class="${c.isDay ? 'col-day' : (c.isYear ? 'col-year-highlight' : '')}">
                  <span class="chart-th-title">${escapeHtml(c.col.label)}</span>
                  <span class="chart-th-sub">${escapeHtml(c.col.sub)}</span>
                  ${c.isYear ? '<span class="year-audit-badge">Jangkar Tay Suy</span>' : ''}
                </th>
              `).join('')}
            </tr>
          </thead>
          <tbody>
            <!-- Baris 1: Ten Gods (Batang Langit) -->
            <tr>
              ${colData.map(c => `
                <td class="${c.isDay ? 'col-day' : (c.isYear ? 'col-year-highlight' : '')}">
                  <span class="chart-tg-tag ${c.isDay ? 'is-dm' : ''}">
                    ${escapeHtml(c.tgCode)}
                  </span>
                </td>
              `).join('')}
            </tr>

            <!-- Baris 2: Batang Langit (Tian Gan) -->
            <tr>
              ${colData.map(c => `
                <td class="${c.isDay ? 'col-day' : (c.isYear ? 'col-year-highlight' : '')}">
                  <div class="chart-char-box">
                    <span class="chart-hanzi" style="color: ${c.stemElem.color}">${escapeHtml(c.stemChar)}</span>
                    <span class="chart-pinyin">${escapeHtml(c.stemPinyin)}</span>
                    <span class="chart-elem-text" style="color: ${c.stemElem.color}">${escapeHtml(c.stemElem.id)}</span>
                  </div>
                </td>
              `).join('')}
            </tr>

            <!-- Baris 3: Cabang Bumi (Di Zhi) -->
            <tr>
              ${colData.map(c => `
                <td class="${c.isDay ? 'col-day' : (c.isYear ? 'col-year-highlight' : '')}">
                  <div class="chart-char-box">
                    <span class="chart-hanzi" style="color: ${c.branchElem.color}">${escapeHtml(c.branchChar)}</span>
                    <span class="chart-pinyin">${escapeHtml(c.branchPinyin)}</span>
                    <span class="chart-zodiac">${escapeHtml(c.zodiacName)}</span>
                    <span class="chart-elem-text" style="color: ${c.branchElem.color}">${escapeHtml(c.branchElem.id)}</span>
                  </div>
                </td>
              `).join('')}
            </tr>

            <!-- Baris 4: Cang Gan (Hidden Stems) -->
            <tr>
              ${colData.map(c => `
                <td class="${c.isDay ? 'col-day' : (c.isYear ? 'col-year-highlight' : '')}">
                  <div class="chart-hidden-stems-grid">
                    ${c.hiddenList.map(hs => `
                      <div class="chart-hs-col">
                        <span class="chart-hs-char" style="color: ${hs.elemInfo.color}">${escapeHtml(hs.char)}</span>
                        <span class="chart-hs-pinyin">${escapeHtml(hs.pinyin)}</span>
                        <span class="chart-hs-tg">${escapeHtml(hs.tgCode)}</span>
                      </div>
                    `).join('')}
                  </div>
                </td>
              `).join('')}
            </tr>
          </tbody>
        </table>
      </div>
    `;
  }

  // ── 2. Render Kesimpulan Diagnostik Tay Sui 2027 ──
  function renderTaySuiConclusionCard(item, branchChar, ganzhiStr, zodiacInfo, verdict, confidence) {
    const conclusionWrap = document.getElementById('taySuiConclusionWrap');
    if (!conclusionWrap || !item) return;

    // Confidence badge config
    const confidenceCfg = {
      HIGH:      { label: 'Confidence: Tinggi',   cls: 'conf-high',      icon: '✓' },
      MODERATE:  { label: 'Confidence: Sedang',   cls: 'conf-moderate',  icon: '◑' },
      LOW:       { label: 'Confidence: Rendah',   cls: 'conf-low',       icon: '⚠' },
      WITHHELD:  { label: 'Confidence: Ditahan',  cls: 'conf-withheld',  icon: '?' }
    };
    const conf = confidenceCfg[confidence?.level] || confidenceCfg.MODERATE;

    // Verdict label config
    const verdictCfg = {
      OPPORTUNITY_LEANING: { label: 'Kecenderungan: Peluang Aktif',   cls: 'verdict-opp' },
      PRESSURE_LEANING:    { label: 'Kecenderungan: Area Perhatian',  cls: 'verdict-prs' },
      MIXED:               { label: 'Kecenderungan: Campuran',        cls: 'verdict-mix' },
      LOW_SIGNAL:          { label: 'Sinyal Rendah (Netral)',          cls: 'verdict-low' },
      INDETERMINATE:       { label: 'Tidak Dapat Ditentukan',         cls: 'verdict-ind' }
    };
    const vrd = verdictCfg[verdict] || verdictCfg.MIXED;

    // Partial mode note
    const partialNote = (confidence?.reasonCodes || []).includes('MISSING_HOUR_PILLAR')
      ? `<div class="conf-partial-box">
          <strong>⚠ Mode Parsial:</strong> Jam lahir tidak diketahui. Pilar Jam tidak dapat diverifikasi secara penuh.
          Confidence diturunkan ke <strong>LOW</strong>. Hasil tetap valid untuk Pilar Tahun.
          <span class="conf-reason-code">Reason: MISSING_HOUR_PILLAR</span>
        </div>`
      : '';

    // INDETERMINATE early return — render khusus
    if (verdict === 'INDETERMINATE') {
      conclusionWrap.innerHTML = `
        <div class="taysui-card-outer taysui-card-indeterminate">
          <div class="taysui-header-strip">
            <div class="target-year-badge">
              <span class="badge-dot"></span>
              <span>Target: <strong>2027 · 丁未 (Ding Wei) · Tahun Kambing</strong></span>
            </div>
            <div class="user-branch-pill">
              Cabang Tahun Anda: <strong>${escapeHtml(branchChar)} (${escapeHtml(zodiacInfo.name)})</strong> · Pilar ${escapeHtml(ganzhiStr)}
            </div>
          </div>
          ${partialNote}
          <div class="taysui-indeterminate-box">
            <div class="ind-icon">?</div>
            <h2 class="taysui-title">Hasil Tidak Dapat Ditentukan</h2>
            <p>Resolver interaksi memerlukan data tambahan yang tidak tersedia pada mode skrining publik ini — seperti kapasitas natal chart lengkap, Da Yun aktif, dan verifikasi root elemen. Gunakan konsultasi lengkap untuk analisis yang lebih presisi.</p>
            <div class="conf-badge conf-withheld"><span>${conf.icon}</span> ${conf.label}</div>
            <div class="conf-reason-code">Reason Codes: ${(confidence?.reasonCodes || ['STRUCTURE_NOT_RESOLVED']).join(', ')}</div>
          </div>
        </div>
      `;
      return;
    }

    conclusionWrap.innerHTML = `
      <div class="taysui-card-outer ${item.badgeClass || ''}">
        <!-- Top Target Badge Header -->
        <div class="taysui-header-strip">
          <div class="target-year-badge">
            <span class="badge-dot"></span>
            <span>Target: <strong>2027 · 丁未 (Ding Wei) · Tahun Kambing</strong></span>
          </div>
          <div class="user-branch-pill">
            Cabang Tahun Anda: <strong>${escapeHtml(branchChar)} (${escapeHtml(zodiacInfo.name)})</strong> · Pilar ${escapeHtml(ganzhiStr)}
          </div>
        </div>

        ${partialNote}

        <!-- Main Title & Relations Badges -->
        <div class="taysui-main-header">
          ${item.relations.length > 0 ? `
            <div class="taysui-primary-status badge-active-fantaisui">
              ⚡ Status: <strong>Terkena Fan Tai Sui 2027</strong>
            </div>
          ` : `
            <div class="taysui-primary-status badge-neutral-fantaisui">
              ✓ Status: <strong>Bebas Fan Tai Sui (Netral)</strong>
            </div>
          `}

          <h2 class="taysui-title">${escapeHtml(item.title)}</h2>
          <div class="taysui-relation-badges">
            ${item.relations.length > 0 ? item.relations.map(r => `
              <span class="taysui-badge-pill badge-${escapeHtml(r.type || 'zhi')}">
                <strong>${escapeHtml(r.label)}</strong> (${escapeHtml(r.formula)})
              </span>
            `).join('') : `
              <span class="taysui-badge-pill pill-neutral">
                Status: <strong>Bebas Benturan Fan Tai Sui (Netral)</strong>
              </span>
            `}
          </div>
        </div>

        <!-- Ringkasan Tradisional -->
        <div class="taysui-summary-box">
          <p class="taysui-summary-text">${escapeHtml(item.summary)}</p>
        </div>

        <!-- 3-Column Diagnostic Content Grid -->
        <div class="taysui-details-grid">
          
          <!-- Box 1: Implikasi Praktis -->
          <div class="taysui-box taysui-box-diagnosis">
            <h3 class="taysui-box-title">
              <span>✦</span> Implikasi Praktis
            </h3>
            <ul class="taysui-list">
              ${item.diagnosis.map(d => `<li>${escapeHtml(d)}</li>`).join('')}
            </ul>
          </div>

          <!-- Box 2: Red Alert 2027 (Watchlist) -->
          <div class="taysui-box taysui-box-watchlist">
            <h3 class="taysui-box-title">
              <span>⚠️</span> Red Alert 2027
            </h3>
            <ul class="taysui-list">
              ${item.watchlist.map(w => `<li>${escapeHtml(w)}</li>`).join('')}
            </ul>
          </div>

          <!-- Box 3: Rekomendasi (Actionable Next Steps) -->
          <div class="taysui-box taysui-box-steps">
            <h3 class="taysui-box-title">
              <span>📋</span> Rekomendasi
            </h3>
            <ol class="taysui-ordered-list">
              ${item.nextSteps.map(s => `<li>${escapeHtml(s)}</li>`).join('')}
            </ol>
          </div>

        </div>

        <!-- Method Note Accordion / Box -->
        <div class="taysui-method-note">
          <span class="method-tag">Catatan Metode:</span>
          Kalkulator membaca Cabang Pilar Tahun (<code>${escapeHtml(branchChar)}</code>) dari data BaZi kelahiran Anda, kemudian membandingkannya dengan Cabang <code>未</code> pada tahun <code>丁未</code> 2027. Hasil dapat berupa lebih dari satu kategori (multi-label) karena beberapa relasi struktural dapat terjadi bersamaan.
        </div>

        <!-- Disclaimer Ringkas -->
        <div class="taysui-card-disclaimer">
          <strong>Disclaimer Penggunaan:</strong> Hasil ini adalah klasifikasi tradisional Cabang Tahun untuk refleksi dan mitigasi perencanaan. Hasil tidak memastikan kepastian kejadian masa depan dan bukan pengganti nasihat medis, hukum, keuangan berizin, atau psikologis profesional.
        </div>

        <!-- Recalculate CTA -->
        <div class="taysui-recalc-wrap">
          <button type="button" id="btnRecalculateBottom" class="btn-recalc">
            ↺ Cek Data Tanggal Lahir Lain
          </button>
        </div>

      </div>
    `;

    // Bind bottom recalculate button
    const btnBottom = document.getElementById('btnRecalculateBottom');
    if (btnBottom) {
      btnBottom.addEventListener('click', function () {
        const resultsBox = document.getElementById('taySuiResults');
        if (resultsBox) resultsBox.style.display = 'none';
        const formCard = document.getElementById('taySuiFormCard');
        if (formCard) formCard.scrollIntoView({ behavior: 'smooth', block: 'center' });
        const dateInput = document.getElementById('birthDate');
        if (dateInput) dateInput.focus();
      });
    }
  }

  // ── §6 Interaction Resolver ──
  // Pipeline: DETECTED → qualifier check → EFFECTIVE / PARTIAL / INEFFECTIVE / INDETERMINATE
  function resolveInteraction(relType, branchChar, missingHour) {
    if (!relType || relType === 'neutral') {
      return { status: 'NONE', modifiers: [] };
    }

    const modifiers = [];
    let status = 'EFFECTIVE';

    // FX-07: missing hour pillar → downgrade ke PARTIAL
    if (missingHour) {
      status = 'PARTIAL';
      modifiers.push('MISSING_HOUR_PILLAR');
    }

    // Vault branches (辰戌丑未) — perlu kapasitas check tambahan
    const vaultBranches = ['辰', '戌', '丑', '未'];
    if (vaultBranches.includes(branchChar)) {
      if (relType === 'chong_xing') {
        // Chong di vault branch — tidak otomatis efektif tanpa natal check
        if (status === 'EFFECTIVE') {
          status = 'PARTIAL';
          modifiers.push('VAULT_BRANCH_CAPACITY_UNRESOLVED');
        }
      }
    }

    return { status, modifiers };
  }

  // ── §8 Vault Activation Resolver ──
  // Status: NONE | INEFFECTIVE | BENEFICIAL_ACTIVATION | PRESSURE_ACTIVATION | MIXED_ACTIVATION | INDETERMINATE
  function resolveVaultActivation(relType, branchChar, resolverResult) {
    const vaultBranches = ['辰', '戌', '丑', '未'];
    if (!vaultBranches.includes(branchChar)) return 'NONE';
    if (resolverResult.status === 'NONE' || resolverResult.status === 'INEFFECTIVE') return 'INEFFECTIVE';
    if (resolverResult.status === 'INDETERMINATE') return 'INDETERMINATE';

    // Dengan data publik terbatas: tidak bisa verifikasi Chart Capacity + Structural Function
    // → default ke INDETERMINATE untuk vault, hindari over-claim
    if (resolverResult.modifiers.includes('VAULT_BRANCH_CAPACITY_UNRESOLVED')) {
      return 'INDETERMINATE';
    }

    // Partial mode: beri MIXED_ACTIVATION sebagai pendekatan konservatif
    if (resolverResult.status === 'PARTIAL') return 'MIXED_ACTIVATION';

    return 'INDETERMINATE'; // safe default sesuai §8
  }

  // ── §5 Verdict State Machine ──
  // OPPORTUNITY_LEANING | PRESSURE_LEANING | MIXED | LOW_SIGNAL | INDETERMINATE
  function computeVerdict(relType, resolverResult, vaultStatus) {
    if (relType === 'neutral') return 'LOW_SIGNAL';
    if (resolverResult.status === 'INEFFECTIVE') return 'LOW_SIGNAL';
    if (resolverResult.status === 'INDETERMINATE') return 'INDETERMINATE';

    if (resolverResult.status === 'PARTIAL') return 'MIXED';

    // EFFECTIVE relasi
    if (relType === 'zhi') return 'MIXED'; // sama cabang — bukan tekanan otomatis, bukan peluang otomatis
    if (relType === 'chong_xing') {
      if (vaultStatus === 'INDETERMINATE' || vaultStatus === 'MIXED_ACTIVATION') return 'MIXED';
      return 'PRESSURE_LEANING';
    }
    if (relType === 'xing_po') return 'PRESSURE_LEANING';
    if (relType === 'hai') return 'PRESSURE_LEANING';

    return 'INDETERMINATE';
  }

  // ── §9 Confidence Engine ──
  // HIGH | MODERATE | LOW | WITHHELD
  function computeConfidence(resolverResult, verdict) {
    if (verdict === 'INDETERMINATE') {
      return { level: 'WITHHELD', reasonCodes: resolverResult.modifiers };
    }
    if (resolverResult.modifiers.includes('MISSING_HOUR_PILLAR')) {
      return { level: 'LOW', reasonCodes: resolverResult.modifiers };
    }
    if (resolverResult.modifiers.length > 0) {
      return { level: 'MODERATE', reasonCodes: resolverResult.modifiers };
    }
    if (resolverResult.status === 'PARTIAL') {
      return { level: 'MODERATE', reasonCodes: resolverResult.modifiers };
    }
    return { level: 'HIGH', reasonCodes: [] };
  }

  // ── §12 Audit Trace Builder ──
  // Tidak diekspos ke user — hanya dev console
  function buildAuditTrace(branchChar, relType, resolverResult, vaultStatus, verdict, confidence) {
    const trace = {
      engine_version: 'tay-sui-2027/1.1.0',
      target: '丁未 2027 / Branch 未',
      natal_year_branch: branchChar,
      detected_relation: relType,
      resolver_status: resolverResult.status,
      resolver_modifiers: resolverResult.modifiers,
      vault_activation: vaultStatus,
      verdict: verdict,
      confidence: confidence.level,
      reason_codes: confidence.reasonCodes,
      timestamp: new Date().toISOString()
    };
    console.groupCollapsed('[Tay Sui 2027 Audit Trace v1.1.0]');
    console.table(trace);
    console.groupEnd();
    return trace;
  }

  // ── Helper: Evaluasi Relasi Cabang Bumi terhadap 未 (2027) ──
  function evaluateBranchTo2027(branchChar) {
    if (branchChar === '未') {
      return {
        hasRelation: true,
        type: 'zhi',
        badge: 'Zhi (Sama)',
        badgeClass: 'badge-zhi',
        formula: '未 = 未'
      };
    } else if (branchChar === '丑') {
      return {
        hasRelation: true,
        type: 'chong_xing',
        badge: 'Chong + Xing (Oposisi & Gesekan)',
        badgeClass: 'badge-chong',
        formula: '丑–未 & 未刑丑'
      };
    } else if (branchChar === '戌') {
      return {
        hasRelation: true,
        type: 'xing_po',
        badge: 'Xing + Po (Gesekan & Keretakan)',
        badgeClass: 'badge-xing',
        formula: '戌刑未 & 未–戌'
      };
    } else if (branchChar === '子') {
      return {
        hasRelation: true,
        type: 'hai',
        badge: 'Hai (Friksi Komunikasi)',
        badgeClass: 'badge-hai',
        formula: '子–未 (Liu Hai)'
      };
    } else {
      return {
        hasRelation: false,
        type: 'neutral',
        badge: 'Netral (Bebas Benturan)',
        badgeClass: 'badge-nomatch',
        formula: '–'
      };
    }
  }


  // ── 3. Render Insight Sekunder Multi-Pilar (Bulan, Hari, Jam) ──
  function renderMultiPillarInsights(pillars) {
    const wrap = document.getElementById('multiPillarInsightsWrap');
    if (!wrap || !pillars) return;

    const secondaryConfigs = [
      {
        key: 'month',
        name: 'Pilar Bulan',
        domain: '🏢 Karir, Bisnis, & Lingkungan Kerja',
        getBranch: p => p.month?.zhi || p.month?.branch || '',
        getGanzhi: p => `${p.month?.gan || p.month?.stem || ''}${p.month?.zhi || p.month?.branch || ''}`,
        getDomainDesc: (relType) => {
          if (relType === 'zhi') return 'Evaluasi mendalam terkait peran karir, arah bisnis, dan kepemimpinan di tempat kerja.';
          if (relType === 'chong_xing') return 'Dinamika perubahan struktur kerja, pergeseran proyek, atau penyesuaian strategi bisnis. Siapkan mitigasi operasional.';
          if (relType === 'xing_po') return 'Waspadai potensi keretakan komitmen atau gesekan internal. Perjelas kesepakatan tertulis bersama rekan kerja atau atasan.';
          if (relType === 'hai') return 'Sinkronisasi instruksi dan transparansi ekspektasi dalam tim kerja guna mencegah mispersepsi.';
          return 'Sektor karir dan lingkungan profesional cenderung stabil dan kondusif untuk mengeksekusi target tahunan.';
        }
      },
      {
        key: 'day',
        name: 'Pilar Hari',
        domain: '💍 Pasangan, Rumah Tangga, & Diri',
        getBranch: p => p.day?.zhi || p.day?.branch || '',
        getGanzhi: p => `${p.day?.gan || p.day?.stem || ''}${p.day?.zhi || p.day?.branch || ''}`,
        getDomainDesc: (relType) => {
          if (relType === 'zhi') return 'Momentum evaluasi kesehatan fisik, batasan pribadi, dan pola hubungan jangka panjang.';
          if (relType === 'chong_xing') return 'Uji kesabaran dan dinamika penyesuaian dalam hubungan pasangan atau ritme vitalitas diri. Berikan jeda waktu saat berdialog.';
          if (relType === 'xing_po') return 'Penyelesaian potensi keretakan atau perbedaan mendasar dalam hubungan rumah tangga/kemitraan secara terbuka sedini mungkin.';
          if (relType === 'hai') return 'Komunikasi jujur dan saling mendengar dengan pasangan guna mencegah prasangka yang tidak teruji.';
          return 'Sektor keharmonisan personal dan hubungan rumah tangga berada dalam ritme energi yang kondusif.';
        }
      },
      {
        key: 'hour',
        name: 'Pilar Jam',
        domain: '🎯 Investasi, Proyek Masa Depan, & Tim',
        getBranch: p => p.hour?.zhi || p.hour?.branch || '',
        getGanzhi: p => `${p.hour?.gan || p.hour?.stem || ''}${p.hour?.zhi || p.hour?.branch || ''}`,
        getDomainDesc: (relType) => {
          if (relType === 'zhi') return 'Peninjauan ulang portofolio investasi dan proyek jangka panjang yang sedang dirintis.';
          if (relType === 'chong_xing') return 'Penyesuaian portofolio aset atau dinamika arahan bagi bawahan/tim. Hindari spekulasi finansial tanpa rencana cadangan.';
          if (relType === 'xing_po') return 'Pencegahan keretakan kerjasama proyek, potensi kebocoran aset, atau kendala rencana investasi akibat friksi internal.';
          if (relType === 'hai') return 'Kejelasan instruksi kerja kepada tim dan kehati-hatian dalam memvalidasi informasi finansial.';
          return 'Sektor investasi jangka panjang dan rencana masa depan bergerak dalam kondisi relatif stabil.';
        }
      }
    ];

    const cardsHtml = secondaryConfigs.map(cfg => {
      const branchChar = cfg.getBranch(pillars);
      const ganzhi = cfg.getGanzhi(pillars);
      const zodiac = BRANCH_TO_ZODIAC[branchChar] || { name: 'Sesuai Pilar', pinyin: '' };
      const rel = evaluateBranchTo2027(branchChar);
      const domainDesc = cfg.getDomainDesc(rel.type);

      return `
        <div class="multipillar-card ${rel.badgeClass}">
          <div class="multipillar-card-head">
            <h4 class="multipillar-pillar-name">${escapeHtml(cfg.name)}</h4>
            <span class="multipillar-domain-tag">${escapeHtml(cfg.domain)}</span>
            
            <div class="multipillar-branch-row">
              <span class="multipillar-branch-char">${escapeHtml(branchChar || '–')}</span>
              <span class="multipillar-branch-info">
                ${escapeHtml(zodiac.name)} ${branchChar ? `(${escapeHtml(zodiac.pinyin)})` : ''} · Pilar <strong>${escapeHtml(ganzhi || '–')}</strong>
              </span>
            </div>

            <span class="multipillar-rel-badge ${rel.badgeClass}">
              ${escapeHtml(rel.badge)}
            </span>
          </div>

          <p class="multipillar-desc">
            ${escapeHtml(domainDesc)}
          </p>
        </div>
      `;
    }).join('');

    wrap.innerHTML = `
      <p class="multipillar-intro">
        Dalam analisis Empat Pilar BaZi komprehensif, energi tahun <code>丁未</code> (2027) juga berinteraksi dengan Cabang pilar Bulan, Hari, dan Jam kelahiran Anda untuk memetakan dinamika sektor kehidupan secara spesifik:
      </p>

      <div class="multipillar-grid">
        ${cardsHtml}
      </div>
    `;
  }

})();
