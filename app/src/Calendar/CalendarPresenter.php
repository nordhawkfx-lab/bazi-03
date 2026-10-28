<?php

declare(strict_types=1);

namespace App\Calendar;

use App\Core\ClockInterface;
use App\RuleEngine\ActivityEvaluator;
use App\RuleEngine\ActivityGatePolicy;
use App\RuleEngine\RuleEvaluator;
use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;

final class CalendarPresenter
{
    private CalendarAdapter $adapter;
    private RuleEvaluator $evaluator;
    private ActivityEvaluator $activityEvaluator;
    private ClockInterface $clock;
    private string $calendarSourceDir;

    public const MONTH_NAMES_ID = [
        '01' => 'Januari', '02' => 'Februari', '03' => 'Maret', '04' => 'April',
        '05' => 'Mei', '06' => 'Juni', '07' => 'Juli', '08' => 'Agustus',
        '09' => 'September', '10' => 'Oktober', '11' => 'November', '12' => 'Desember'
    ];

    public const MONTH_SHORT_ID = [
        '01' => 'Jan', '02' => 'Feb', '03' => 'Mar', '04' => 'Apr',
        '05' => 'Mei', '06' => 'Jun', '07' => 'Jul', '08' => 'Agt',
        '09' => 'Sep', '10' => 'Okt', '11' => 'Nov', '12' => 'Des'
    ];

    public const DAY_NAMES_ID = [
        'Sunday' => 'Minggu', 'Monday' => 'Senin', 'Tuesday' => 'Selasa',
        'Wednesday' => 'Rabu', 'Thursday' => 'Kamis', 'Friday' => 'Jumat', 'Saturday' => 'Sabtu'
    ];

    public const ELEMENT_NAMES_ID = [
        'wood' => 'Kayu',
        'fire' => 'Api',
        'earth' => 'Tanah',
        'metal' => 'Logam',
        'water' => 'Air',
    ];

    public function __construct(
        CalendarAdapter $adapter,
        RuleEvaluator $evaluator,
        ClockInterface $clock,
        string $calendarSourceDir
    ) {
        $this->adapter = $adapter;
        $this->evaluator = $evaluator;
        $this->activityEvaluator = new ActivityEvaluator();
        $this->clock = $clock;
        $this->calendarSourceDir = rtrim($calendarSourceDir, '/\\');
    }

    /**
     * Membangun DTO Kalender lengkap yang siap disajikan ke tampilan HTML atau API.
     *
     * @param array $member Data member dari MemberRepository
     * @param string|null $requestedMode 'bisnis' atau 'beramal' (opsional)
     * @param string|null $requestedMonth 'YYYY-MM' (opsional)
     * @param string|null $requestedDate 'YYYY-MM-DD' (opsional)
     * @return array DTO Kalender
     */
    public function buildCalendarDto(
        array $member,
        ?string $requestedMode = null,
        ?string $requestedMonth = null,
        ?string $requestedDate = null,
        string $selectionFilter = 'semua',
        array $activityContext = []
    ): array {
        $activityContext = ActivityContext::fromQuery($activityContext);
        // 1. Guard Mode Entitlement
        $sections = $member['sections'] ?? [];
        $hasBisnis = in_array('hari_bisnis', $sections, true);
        $hasBeramal = in_array('beramal', $sections, true);
        $activityRegistry = ActivityGatePolicy::registry();
        $activityModes = array_keys($activityRegistry);

        if ($requestedMode !== null && $requestedMode !== '') {
            $mode = strtolower(trim($requestedMode));
            if (!in_array($mode, array_merge(['beramal'], $activityModes), true)) {
                throw new InvalidArgumentException("Mode '{$requestedMode}' tidak dikenal.", 400);
            }
            if ($mode !== 'beramal' && !$hasBisnis) {
                throw new ModeNotPermittedException($mode, "Fitur pemilihan hari belum aktif untuk akun Anda.");
            }
            if ($mode === 'beramal' && !$hasBeramal) {
                throw new ModeNotPermittedException('beramal', "Mode 'beramal' tidak aktif untuk akun Anda.");
            }
        } else {
            // Default mode landing: Beramal -> Bisnis
            if ($hasBeramal) {
                $mode = 'beramal';
            } elseif ($hasBisnis) {
                $mode = 'bisnis';
            } else {
                throw new ModeNotPermittedException('none', "Akun Anda belum memiliki akses ke section kalender.");
            }
        }

        $contextFields = match ($mode) {
            'renovasi_mulai' => ['door_direction', 'renovation_area'],
            'perjalanan' => ['travel_direction'],
            default => [],
        };
        $activityContext = array_intersect_key($activityContext, array_flip($contextFields));

        // 2. Guard Horizon 3 Bulan (Asia/Jakarta)
        $nowUtcIso = $this->clock->utcIso();
        $allowedMonths = RuleEvaluator::accessMonths($nowUtcIso);

        if ($requestedMonth !== null && $requestedMonth !== '') {
            $month = trim($requestedMonth);
            if (!preg_match('/^\d{4}-\d{2}$/', $month)) {
                throw new InvalidArgumentException("Format parameter bulan tidak sah (harus YYYY-MM): {$requestedMonth}", 400);
            }
            if (!in_array($month, $allowedMonths, true)) {
                throw new HorizonAccessDeniedException($month);
            }
        } else {
            $month = $allowedMonths[0]; // Bulan pertama di horizon
        }

        // 3. Validasi Tanggal Terpilih (jika ada)
        if ($requestedDate !== null && $requestedDate !== '') {
            $date = trim($requestedDate);
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
                throw new InvalidArgumentException("Format parameter tanggal tidak sah: {$requestedDate}", 400);
            }
            if (!str_starts_with($date, $month . '-')) {
                throw new InvalidArgumentException("Tanggal {$date} tidak sesuai dengan bulan {$month}", 400);
            }
            [$dateYear, $dateMonth, $dateDay] = array_map('intval', explode('-', $date));
            if (!checkdate($dateMonth, $dateDay, $dateYear)) {
                throw new InvalidArgumentException('Tanggal yang dipilih tidak ada dalam kalender.', 400);
            }
        } else {
            $date = null;
        }

        // 4. Muat Berkas Kalender Sumber
        $filePath = $this->calendarSourceDir . DIRECTORY_SEPARATOR . "tongshu-{$month}.json";
        if (!file_exists($filePath)) {
            throw new CalendarUnavailableException($month);
        }

        try {
            $monthData = $this->adapter->loadMonthFile($filePath);
        } catch (\RuntimeException $error) {
            error_log('Calendar source rejected for ' . $month . ': ' . $error->getMessage());
            throw new CalendarUnavailableException($month);
        }
        if (($monthData['month'] ?? null) !== $month) {
            throw new CalendarUnavailableException($month);
        }

        // 5. Bangun Vektor Profil Member
        $verification = is_array($member['verification'] ?? null) ? $member['verification'] : [];
        $natalDayPillar = $member['natal_day_pillar'] ?? null;
        $yongElement = is_array($member['yong_shen'] ?? null) ? ($member['yong_shen'][0] ?? null) : ($member['yong_element'] ?? null);
        $jiElement = is_array($member['ji_shen'] ?? null) ? ($member['ji_shen'][0] ?? null) : ($member['ji_element'] ?? null);
        // Profil yang disimpan admin aktif otomatis; flag verifikasi lama bukan pengunci.
        $isVerified = is_string($natalDayPillar) && isset(RuleEvaluator::getPillars()[$natalDayPillar])
            && in_array($yongElement, RuleEvaluator::ELEMENTS, true)
            && in_array($jiElement, RuleEvaluator::ELEMENTS, true) && $yongElement !== $jiElement;

        $profileVector = [
            'verified' => $isVerified,
            'profile_method' => ($verification['status'] ?? '') === 'verified' ? 'admin_verified' : 'admin_manual',
            'natal_day_pillar' => $natalDayPillar,
            'yong_element' => $yongElement,
            'ji_element' => $jiElement,
            'yong_shen' => $member['yong_shen'] ?? null,
            'ji_shen' => $member['ji_shen'] ?? null,
            'door_direction' => $activityContext['door_direction'] ?? null,
            'renovation_area' => $activityContext['renovation_area'] ?? null,
            'travel_direction' => $activityContext['travel_direction'] ?? null,
        ];

        // 6. Evaluasi Setiap Tanggal
        $daysList = [];
        $eligibleCount = 0;
        $ineligibleCount = 0;
        $unknownCount = 0;
        $totalCount = 0;

        foreach ($monthData['days'] as $rawDay) {
            $totalCount++;
            $calendarVersion = 'tongshu-' . $month . '-v' . (string)($monthData['metadata']['schema_version'] ?? '1.0');
            $activityResult = $this->activityEvaluator->evaluate($mode, $profileVector, $rawDay, $calendarVersion);
            $evalResult = ['general_status' => 'UNKNOWN'];
            if ($mode === 'beramal') {
                if ($activityResult['eligibility'] === 'ELIGIBLE') {
                    $evalResult = $this->evaluator->evaluate(['profile' => $profileVector, 'day' => $rawDay]);
                }
                $evalResult['general_status'] = match ($activityResult['eligibility']) {
                    'INELIGIBLE' => 'BURUK',
                    'UNKNOWN' => 'UNKNOWN',
                    default => $evalResult['general_status'],
                };
            }

            $bizElig = $activityResult['eligibility'];
            if ($bizElig === 'ELIGIBLE') {
                $eligibleCount++;
            } elseif ($bizElig === 'INELIGIBLE') {
                $ineligibleCount++;
            } else {
                $unknownCount++;
            }

            $calDate = $rawDay['calendar_date'];
            $dt = new DateTimeImmutable($calDate);
            $dayOfWeek = $dt->format('l');
            $dayNameId = self::DAY_NAMES_ID[$dayOfWeek] ?? $dayOfWeek;
            $monthNum = $dt->format('m');
            $dayNum = $dt->format('j');
            $monthShort = self::MONTH_SHORT_ID[$monthNum] ?? $monthNum;
            $monthFull = self::MONTH_NAMES_ID[$monthNum] ?? $monthNum;

            // Hitung interval WIB: Berlaku D-1 23:00 s/d D 23:00 WIB
            $prevDayDt = $dt->modify('-1 day');
            $prevDayNum = $prevDayDt->format('j');
            $prevMonthShort = self::MONTH_SHORT_ID[$prevDayDt->format('m')] ?? $prevDayDt->format('m');
            $wibInterval = "Berlaku {$prevDayNum} {$prevMonthShort} 23:00 – {$dt->format('j')} {$monthShort} 23:00 WIB";

            // Status label & badge
            if ($mode !== 'beramal') {
                if ($bizElig === 'ELIGIBLE') {
                    if ((int)($activityResult['score'] ?? 0) >= 60) {
                        $statusLabel = 'Bagus';
                        $statusClass = 'eligible';
                        $selectionStatus = 'good';
                    } else {
                        $statusLabel = 'Biasa';
                        $statusClass = 'normal';
                        $selectionStatus = 'neutral';
                    }
                } elseif ($bizElig === 'INELIGIBLE') {
                    $statusLabel = 'Jelek';
                    $statusClass = 'ineligible';
                    $selectionStatus = 'bad';
                } else {
                    $statusLabel = ($activityResult['gate_results']['S8'] ?? null) === 'UNKNOWN'
                        && $activityResult['missing_fields'] === [] && $activityResult['invalid_fields'] === []
                        ? 'Belum dinilai' : 'Belum tersedia';
                    $statusClass = 'unknown';
                    $selectionStatus = 'unknown';
                }
            } else {
                // Mode Beramal
                $genStatus = $evalResult['general_status'];
                $statusLabel = match ($genStatus) {
                    'SANGAT_BAIK', 'BAIK' => 'Bagus',
                    'NORMAL' => 'Biasa',
                    'BURUK' => 'Jelek',
                    default => ($activityResult['gate_results']['S8'] ?? null) === 'UNKNOWN'
                        && $activityResult['missing_fields'] === [] && $activityResult['invalid_fields'] === []
                        ? 'Belum dinilai' : 'Belum tersedia',
                };
                $selectionStatus = match ($genStatus) {
                    'SANGAT_BAIK', 'BAIK' => 'good',
                    'NORMAL' => 'neutral',
                    'BURUK' => 'bad',
                    default => 'unknown',
                };
                $statusClass = match ($selectionStatus) {
                    'good' => 'eligible',
                    'neutral' => 'normal',
                    'bad' => 'ineligible',
                    default => 'unknown',
                };
            }

            $validDayData = $activityResult['missing_fields'] === [] && $activityResult['invalid_fields'] === [];
            // Rekaman rusak tidak diteruskan ke formatter atau dossier pelanggan.
            if (!$validDayData) {
                $rawDay = ['calendar_date' => $calDate, 'day_pillar' => '—', 'officer_code' => '', 'path' => null, 'deity_name' => null];
            }

            $directions = [];
            foreach (($rawDay['directions'] ?? []) as $directionKey => $directionData) {
                if (!is_array($directionData)) {
                    continue;
                }
                $directions[$directionKey] = [
                    'trigram' => $directionData['trigram'] ?? null,
                    'hanzi' => $directionData['raw_zh'] ?? null,
                    'direction' => $directionData['direction'] ?? null,
                    'direction_label' => TongshuTranslator::direction($directionData['direction'] ?? null),
                ];
            }

            $clashBranch = (string)($rawDay['clash']['branch'] ?? '');
            $emptyBranches = array_map(
                static fn(string $branch): array => TongshuTranslator::branch($branch),
                array_values($rawDay['xun_kong']['empty_branches'] ?? [])
            );

            $dayDto = [
                'calendar_date' => $calDate,
                'day_number' => $dayNum,
                'day_name_id' => $dayNameId,
                'month_short' => $monthShort,
                'month_full' => $monthFull,
                'year' => $dt->format('Y'),
                'day_pillar' => $rawDay['day_pillar'],
                'day_pillar_translation' => TongshuTranslator::pillar($rawDay['day_pillar_detail'] ?? []),
                'lunar_year_pillar_translation' => TongshuTranslator::pillar($rawDay['lunar_year_pillar'] ?? []),
                'bazi_year_pillar_translation' => TongshuTranslator::pillar($rawDay['bazi_year_pillar'] ?? []),
                'solar_month_pillar_translation' => TongshuTranslator::pillar($rawDay['solar_month_pillar'] ?? []),
                'officer_code' => $rawDay['officer_code'],
                'officer' => TongshuTranslator::officer(
                    (string)$rawDay['officer_code'],
                    isset($rawDay['officer_name_id']) ? (string)$rawDay['officer_name_id'] : null
                ),
                'path' => $rawDay['path'],
                'deity_name' => $rawDay['deity_name'],
                'deity' => TongshuTranslator::deity(
                    $rawDay['deity_name'] ?? null,
                    $rawDay['path'] ?? null,
                    $rawDay['deity_luck'] ?? null
                ),
                'lunar' => $rawDay['lunar'] ?? [],
                'zodiac' => $rawDay['zodiac'] ?? [],
                'elements' => $rawDay['elements'] ?? [],
                'tian_yi_gui_ren' => $rawDay['tian_yi_gui_ren'] ?? [],
                'solar_terms' => $rawDay['solar_terms'] ?? [],
                'yi_activities' => TongshuTranslator::activities($rawDay['yi_ids'] ?? [], $rawDay['yi_raw'] ?? []),
                'ji_activities' => TongshuTranslator::activities($rawDay['ji_ids'] ?? [], $rawDay['ji_raw'] ?? []),
                'yi_flags' => $rawDay['yi_flags'] ?? [],
                'ji_flags' => $rawDay['ji_flags'] ?? [],
                'auspicious_spirits' => $rawDay['auspicious_spirits'] ?? [],
                'inauspicious_spirits' => $rawDay['inauspicious_spirits'] ?? [],
                'clash' => [
                    'ganzhi' => $rawDay['clash']['ganzhi'] ?? null,
                    'branch' => $clashBranch,
                    'branch_translation' => $clashBranch !== '' ? TongshuTranslator::branch($clashBranch) : [],
                    'zodiac_name' => $rawDay['clash']['zodiac']['name_id'] ?? null,
                ],
                'sha_direction' => $rawDay['sha_direction'] ?? null,
                'sha_direction_label' => TongshuTranslator::direction($rawDay['sha_direction'] ?? null),
                'pengzu_taboos' => $rawDay['pengzu_taboos'] ?? [],
                'fetal_spirit_position' => $rawDay['fetal_spirit_position'] ?? null,
                'directions' => $directions,
                'mansion_28' => $rawDay['mansion_28'] ?? [],
                'xun_kong' => [
                    'xun' => $rawDay['xun_kong']['xun'] ?? null,
                    'empty_branches' => $emptyBranches,
                ],
                'month_ganzhi_by_jie_date' => $rawDay['month_ganzhi_by_jie_date'] ?? null,
                'late_zi_alternative' => $rawDay['late_zi_alternative'] ?? [],
                'wib_interval_label' => $wibInterval,
                'business_eligibility' => $bizElig,
                'activity_result' => $activityResult,
                'activity_score' => $mode === 'beramal' ? null : $activityResult['score'],
                'data_available' => $validDayData,
                'general_status' => $evalResult['general_status'],
                'business_quality_tier' => $activityResult['tier'],
                'tier_label' => $activityResult['tier_label'],
                'status_label' => $statusLabel,
                'status_class' => $statusClass,
                'selection_status' => $selectionStatus,
                'gate_results' => $activityResult['gate_results'] ?? $evalResult['gate_results'],
                'reason_codes' => array_merge($activityResult['fail_reasons'], $activityResult['warn_reasons']),
                'checklist' => [],
                'validation_errors' => ['missing' => $activityResult['missing_fields'], 'invalid' => $activityResult['invalid_fields']],
            ];

            $daysList[] = $dayDto;
        }

        // Tentukan selected_day
        $selectedDay = null;
        if ($date !== null) {
            foreach ($daysList as $d) {
                $allowedByFilter = $selectionFilter !== 'hasil'
                    || in_array($d['selection_status'] ?? '', ['good', 'neutral'], true);
                if ($d['calendar_date'] === $date && $allowedByFilter) {
                    $selectedDay = $d;
                    break;
                }
            }
        }
        if ($selectedDay === null && !empty($daysList)) {
            // Pilih rekomendasi pertama sesuai mode, atau tanggal pertama bila tidak ada.
            foreach ($daysList as $d) {
                $isRecommended = in_array($d['selection_status'] ?? '', ['good', 'neutral'], true);
                if ($isRecommended) {
                    $selectedDay = $d;
                    break;
                }
            }
            if ($selectedDay === null && $selectionFilter !== 'hasil' && $mode !== 'beramal' && $mode !== 'bisnis') {
                foreach ($daysList as $candidate) {
                    if ($selectedDay === null || (int)($candidate['activity_score'] ?? 0) > (int)($selectedDay['activity_score'] ?? 0)) {
                        $selectedDay = $candidate;
                    }
                }
            }
            if ($selectedDay === null && $selectionFilter !== 'hasil') {
                $selectedDay = $daysList[0];
            }
        }

        // Susun pilihan bulan yang diizinkan untuk navigasi
        $allowedMonthTabs = [];
        foreach ($allowedMonths as $mStr) {
            [$y, $m] = explode('-', $mStr);
            $lbl = (self::MONTH_NAMES_ID[$m] ?? $m) . " {$y}";
            $allowedMonthTabs[] = [
                'key' => $mStr,
                'label' => $lbl,
                'is_current' => $mStr === $month,
            ];
        }

        [$curY, $curM] = explode('-', $month);
        $monthLabel = (self::MONTH_NAMES_ID[$curM] ?? $curM) . " {$curY}";

        $zeroEligible = ($eligibleCount === 0 && $unknownCount === 0);
        $zeroPlusUnknown = ($eligibleCount === 0 && $unknownCount > 0);

        return [
            'mode' => $mode,
            'activity_context' => $activityContext,
            'context_query' => http_build_query($activityContext),
            'mode_meta' => $mode === 'beramal'
                ? ['label' => 'Beramal', 'short_label' => 'Beramal', 'group' => 'Personal', 'output' => 'general', 'description' => 'Hari dengan kualitas umum yang mendukung kegiatan amal.']
                : ($activityRegistry[$mode] ?? []),
            'activity_modes' => $hasBisnis ? $activityRegistry : [],
            'is_activity_mode' => $mode !== 'beramal',
            'has_bisnis' => $hasBisnis,
            'has_beramal' => $hasBeramal,
            'month' => $month,
            'month_label' => $monthLabel,
            'allowed_months' => $allowedMonthTabs,
            'summary' => [
                'eligible' => $eligibleCount,
                'ineligible' => $ineligibleCount,
                'unknown' => $unknownCount,
                'total' => $totalCount,
            ],
            'zero_eligible' => $zeroEligible,
            'zero_plus_unknown' => $zeroPlusUnknown,
            'is_unverified' => !$isVerified,
            'days' => $daysList,
            'selected_day' => $selectedDay,
            'member_profile' => [
                'name' => $member['identity']['name'] ?? '',
                'natal_day_pillar' => is_string($natalDayPillar) ? $natalDayPillar : null,
                'yong_shen' => is_string($yongElement) ? $yongElement : null,
                'yong_shen_label' => is_string($yongElement) ? TongshuTranslator::element($yongElement) : '—',
                'ji_shen' => is_string($jiElement) ? $jiElement : null,
                'ji_shen_label' => is_string($jiElement) ? TongshuTranslator::element($jiElement) : '—',
                'tian_yi' => TongshuTranslator::tianYiForNatalPillar(is_string($natalDayPillar) ? $natalDayPillar : null),
                'is_verified' => $isVerified,
                'verification' => $member['verification'] ?? [],
            ],
            'source' => [
                'sha256' => $monthData['source_sha256'] ?? null,
                'metadata' => $monthData['metadata'] ?? [],
            ],
        ];
    }

    private function buildGatesChecklist(array $member, array $rawDay, array $evalResult): array
    {
        $gates = $evalResult['gate_results'] ?? [];
        $dayPillar = $rawDay['day_pillar'] ?? '';
        $natalPillar = $member['natal_day_pillar'] ?? '';

        $dayBranch = mb_strlen($dayPillar) >= 2 ? mb_substr($dayPillar, 1, 1) : '';
        $dayStem = mb_strlen($dayPillar) >= 1 ? mb_substr($dayPillar, 0, 1) : '';
        $natalBranch = mb_strlen($natalPillar) >= 2 ? mb_substr($natalPillar, 1, 1) : '';

        $stemElement = RuleEvaluator::STEM_ELEMENTS[$dayStem] ?? 'unknown';
        $stemElementId = self::ELEMENT_NAMES_ID[$stemElement] ?? $stemElement;

        $jiElement = is_array($member['ji_shen'] ?? null) ? ($member['ji_shen'][0] ?? '') : '';
        $jiElementId = self::ELEMENT_NAMES_ID[$jiElement] ?? $jiElement;

        $g1Pass = ($gates['G1'] ?? $gates['GATE_1_NATAL_CLASH'] ?? '') === 'PASS';
        $g2Pass = ($gates['G2'] ?? $gates['GATE_2_JI_STEM'] ?? '') === 'PASS';
        $g3Pass = ($gates['G3'] ?? $gates['GATE_3_YI_042_YELLOW'] ?? '') === 'PASS';
        $g4Pass = ($gates['G4'] ?? $gates['GATE_4_PO_MONTH_YEAR_CLASH'] ?? '') === 'PASS';

        return [
            1 => [
                'gate' => 1,
                'title' => 'Tidak clash dengan cabang hari lahir',
                'pass' => $g1Pass,
                'detail' => $g1Pass
                    ? "Natal {$natalBranch}; tanggal {$dayBranch} aman dari pasangan clash."
                    : "Cabang hari tanggal ({$dayBranch}) clash dengan cabang hari lahir ({$natalBranch}).",
            ],
            2 => [
                'gate' => 2,
                'title' => 'Batang hari aman dari Ji Shen',
                'pass' => $g2Pass,
                'detail' => $g2Pass
                    ? "Batang {$dayStem} ({$stemElementId}); Ji Shen: {$jiElementId}."
                    : "Batang hari tanggal ({$dayStem} - {$stemElementId}) adalah elemen pantangan (Ji Shen: {$jiElementId}).",
            ],
            3 => [
                'gate' => 3,
                'title' => 'Tongshu mendukung buka usaha',
                'pass' => $g3Pass,
                'detail' => $g3Pass
                    ? "开市 (Buka Usaha) dianjurkan dan jalur kuning (Yellow Path)."
                    : "Tongshu tidak menandai tanggal ini sebagai pendukung buka usaha, atau tanggal berada di jalur hitam.",
            ],
            4 => [
                'gate' => 4,
                'title' => 'Aman dari Po, Yue Po, atau Sui Po',
                'pass' => $g4Pass,
                'detail' => $g4Pass
                    ? "Aman dari hari Po, Yue Po (clash bulan), atau Sui Po (clash tahun)."
                    : "Hari terkena pantangan Po, Yue Po, atau Sui Po.",
            ],
        ];
    }
}
