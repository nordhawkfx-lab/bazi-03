<?php
$mode = $dto['mode'] ?? 'beramal';
$isBisnis = $mode === 'bisnis';
$isActivityMode = !empty($dto['is_activity_mode']);
$modeMeta = $dto['mode_meta'] ?? [];
$activityModes = $dto['activity_modes'] ?? [];
$activityOutput = $modeMeta['output'] ?? null;
$month = $dto['month'] ?? '';
$tampilan = $tampilan ?? 'semua';
$viewMode = $viewMode ?? 'grid';
$selectedDay = $dto['selected_day'] ?? null;
$days = $dto['days'] ?? [];
$allowedMonths = $dto['allowed_months'] ?? [];
$profile = $dto['member_profile'] ?? [];
$activityContext = $dto['activity_context'] ?? [];
$contextQuery = (string)($dto['context_query'] ?? '');
if (!empty($previewBanner) && !empty($currentMember['id'])) {
    $contextQuery .= ($contextQuery !== '' ? '&' : '') . 'preview_member_id=' . rawurlencode((string)$currentMember['id']);
}
$contextSuffix = $contextQuery !== '' ? '&amp;' . htmlspecialchars($contextQuery) : '';
$tianYiLabels = array_map(
    static fn(array $branch): string => ($branch['hanzi'] ?? '') . ' (' . ($branch['reading'] ?? '') . ') · ' . ($branch['animal'] ?? ''),
    $profile['tian_yi'] ?? []
);

$generalCounts = ['sangat_baik' => 0, 'baik' => 0, 'normal' => 0, 'buruk' => 0, 'unknown' => 0];
$activityCounts = ['good' => 0, 'neutral' => 0, 'bad' => 0, 'unknown' => 0];
foreach ($days as $day) {
    $key = strtolower((string)($day['general_status'] ?? 'unknown'));
    $key = array_key_exists($key, $generalCounts) ? $key : 'unknown';
    $generalCounts[$key]++;
    $selectionKey = (string)($day['selection_status'] ?? 'unknown');
    $selectionKey = array_key_exists($selectionKey, $activityCounts) ? $selectionKey : 'unknown';
    $activityCounts[$selectionKey]++;
}

$displayedDays = array_values(array_filter($days, static function (array $day) use ($isBisnis, $isActivityMode, $activityOutput, $tampilan): bool {
    if ($tampilan === 'semua') {
        return true;
    }
    if ($isBisnis) {
        return ($day['business_eligibility'] ?? '') === 'ELIGIBLE';
    }
    if ($isActivityMode) {
        return in_array($day['selection_status'] ?? '', ['good', 'neutral'], true);
    }
    return in_array($day['selection_status'] ?? '', ['good', 'neutral'], true);
}));
$displayedDateSet = array_fill_keys(array_column($displayedDays, 'calendar_date'), true);
if ($tampilan === 'hasil' && ($selectedDay === null || !isset($displayedDateSet[$selectedDay['calendar_date']]))) {
    $selectedDay = $displayedDays[0] ?? null;
}

$badgeClass = static function (array $day): string {
    return match ($day['status_class'] ?? '') {
        'eligible', 'baik' => 'badge-good',
        'sangat_baik' => 'badge-very-good',
        'buruk' => 'badge-bad',
        'normal' => 'badge-normal',
        'ineligible' => 'badge-ineligible',
        default => 'badge-unknown',
    };
};

$indicatorClass = static function (array $day): string {
    return match ($day['status_class'] ?? '') {
        'eligible', 'baik' => 'good',
        'sangat_baik' => 'very-good',
        'buruk' => 'bad',
        'ineligible' => 'ineligible',
        'normal' => 'normal',
        default => 'unknown',
    };
};

$charityContextClass = match ($selectedDay['general_status'] ?? '') {
    'SANGAT_BAIK' => 'status-context-very-good',
    'BAIK' => 'status-context-good',
    'BURUK' => 'status-context-bad',
    default => 'status-context-normal',
};
$gateLabels = [
    'S0' => 'Tidak ada larangan aktivitas besar', 'S1' => 'Tidak clash dengan batang langit pilar hari lahir',
    'S2' => 'Elemen batang hari vs Ji Shen', 'S3' => 'Clash bulan / tahun',
    'S4' => 'Hari solar term', 'S5' => 'Dukungan Yong Shen', 'S6' => 'Tian Yi Gui Ren', 'S7' => 'Tian Yi Doctor',
    'S8' => 'Pembatasan aktivitas Yi',
    'M1' => 'Pengaruh Officer',
    'G0A' => 'Yi/Ji pembukaan usaha', 'G0B' => 'Pengaruh Officer', 'G0C' => 'Jalur hari', 'G0D' => 'Spirit pendukung',
    'G1aA' => 'Yi/Ji pindah rumah', 'G1aC' => 'Pengaruh Officer', 'G1aD' => 'Jalur hari', 'G1aE' => 'Spirit pendukung',
    'G1bA' => 'Yi/Ji masuk rumah', 'G1bC' => 'Pengaruh Officer', 'G1bD' => 'Jalur hari', 'G1bE' => 'Cabang natal tidak Xun Kong',
    'G2A' => 'Pengaruh Officer', 'G2C' => 'Jalur hari', 'G2D' => 'Spirit destruktif',
    'G3A' => 'Pengaruh Officer', 'G3B' => 'Jalur hari', 'G3C' => 'Catatan Pengzu', 'G3D' => 'Cabang natal tidak Xun Kong', 'G3E' => 'Spirit komitmen', 'G3F' => 'Yi/Ji penandatanganan kontrak',
    'G4A' => 'Yi/Ji permulaan fondasi', 'G4C' => 'Pengaruh Officer', 'G4D' => 'Arah Sha vs pintu', 'G4E' => 'Jalur hari', 'G4F' => 'Area fetal spirit',
    'G4bA' => 'Yi/Ji pemasangan tiang / kolom', 'G4bB' => 'Pengaruh Officer', 'G4bC' => 'Jalur hari',
    'G6A' => 'Yi mendukung perjalanan', 'G6B' => 'Tidak masuk Ji perjalanan', 'G6C' => 'Officer perjalanan', 'G6D' => 'Arah tujuan vs Sha', 'G6E' => 'Jalur hari', 'G6F' => 'Spirit perjalanan',
    'G7aA' => 'Officer persiapan event', 'G7aB' => 'Jalur hari', 'G7aC' => 'Spirit event',
    'G7bA' => 'Officer pelaksanaan event', 'G7bB' => 'Jalur hari', 'G7bC' => 'Mobilitas peserta', 'G7bD' => 'Spirit sosial', 'G7bE' => 'Tian Yi Gui Ren',
];
$gateStatusLabels = [
  'PASS' => 'Terpenuhi',
  'FAIL' => 'Tidak lolos',
  'WARN' => 'Perhatikan',
  'UNKNOWN' => 'Belum dinilai',
  'NOT_APPLICABLE' => 'Tidak berpengaruh',
];
$goodStar = static fn(array $day): string => ($day['selection_status'] ?? '') === 'good'
    ? '<svg class="status-star" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M12 2.5 14.94 8.45 21.5 9.4 16.75 14.03 17.87 20.56 12 17.48 6.13 20.56 7.25 14.03 2.5 9.4 9.06 8.45Z"/></svg>'
    : '';
?>

<header class="page-header">
  <div>
    <p class="page-kicker">Kalender pribadi · <?= htmlspecialchars($dto['member_profile']['name'] ?? '') ?></p>
    <h1>Kalender<span>Hari Baik.</span></h1>
  </div>
  <div class="page-context">
    <strong>Cara membaca</strong>
    Pilih tujuan, lalu pilih tanggal untuk melihat rinciannya.
    <div class="page-actions">
      <a class="btn compact" href="/kalender/ringkasan?mode=<?= urlencode($mode) ?><?= $contextSuffix ?>">Ringkasan 3 Bulan · <?= htmlspecialchars($modeMeta['short_label'] ?? 'Hari Baik') ?></a>
    </div>
  </div>
</header>

<section class="profile-signal" aria-labelledby="profile-signal-title">
  <div class="profile-signal-intro">
    <p class="page-kicker" id="profile-signal-title">Profil</p>
    <strong><?= htmlspecialchars($profile['name'] ?? '') ?></strong>
    <span>Pilar hari lahir <?= htmlspecialchars($profile['natal_day_pillar'] ?? '-') ?></span>
  </div>
  <dl class="profile-signal-grid">
    <div><dt>Yong Shen</dt><dd><?= htmlspecialchars($profile['yong_shen_label'] ?? '-') ?></dd><small>Elemen yang mendukung profil</small></div>
    <div><dt>Ji Shen</dt><dd><?= htmlspecialchars($profile['ji_shen_label'] ?? '-') ?></dd><small>Elemen yang perlu dibatasi</small></div>
    <div><dt>Tian Yi</dt><dd><?= htmlspecialchars(implode('; ', $tianYiLabels) ?: '-') ?></dd><small>Ditentukan dari batang hari lahir</small></div>
  </dl>
</section>

<section class="activity-picker" aria-labelledby="activity-picker-title">
  <div class="activity-picker-copy">
    <p class="page-kicker" id="activity-picker-title">Tujuan pemilihan hari</p>
    <strong><?= htmlspecialchars($modeMeta['label'] ?? 'Beramal') ?></strong>
    <span><?= htmlspecialchars($modeMeta['description'] ?? 'Pilih aktivitas yang ingin Anda rencanakan.') ?></span>
    <?php if ($isActivityMode): ?><small>Penilaian untuk: <?= htmlspecialchars($profile['name'] ?? '-') ?></small><?php endif; ?>
  </div>
  <form method="get" action="/kalender" class="activity-picker-form">
    <label for="calendar-mode">Aktivitas</label>
    <div class="activity-picker-control">
      <select id="calendar-mode" name="mode">
        <?php if (!empty($dto['has_beramal'])): ?><option value="beramal" <?= $mode === 'beramal' ? 'selected' : '' ?>>Personal — Beramal</option><?php endif; ?>
        <?php
        $lastGroup = null;
        foreach ($activityModes as $modeKey => $item):
          $group = $item['group'] ?? 'Lainnya';
          if ($group !== $lastGroup):
            if ($lastGroup !== null): ?></optgroup><?php endif; ?>
            <optgroup label="<?= htmlspecialchars($group) ?>">
          <?php $lastGroup = $group; endif; ?>
          <option value="<?= htmlspecialchars($modeKey) ?>" <?= $mode === $modeKey ? 'selected' : '' ?>><?= htmlspecialchars($item['label'] ?? $modeKey) ?></option>
        <?php endforeach; if ($lastGroup !== null): ?></optgroup><?php endif; ?>
      </select>
      <input type="hidden" name="bulan" value="<?= htmlspecialchars($month) ?>">
      <input type="hidden" name="view" value="<?= htmlspecialchars($viewMode) ?>">
      <input type="hidden" name="tampilan" value="<?= htmlspecialchars($tampilan) ?>">
      <?php foreach ($activityContext as $contextKey => $contextValue): ?><input type="hidden" name="<?= htmlspecialchars($contextKey) ?>" value="<?= htmlspecialchars($contextValue) ?>"><?php endforeach; ?>
      <?php if (!empty($previewBanner) && !empty($currentMember['id'])): ?><input type="hidden" name="preview_member_id" value="<?= htmlspecialchars($currentMember['id']) ?>"><?php endif; ?>
      <button class="btn compact" type="submit">Terapkan</button>
    </div>
  </form>
</section>

<?php if (in_array($mode, ['renovasi_mulai', 'perjalanan'], true)): ?>
  <details class="activity-context" <?= $activityContext !== [] ? 'open' : '' ?>>
    <summary>Sesuaikan lokasi aktivitas <span>(opsional)</span></summary>
    <p class="muted">Isi arah agar pemeriksaan lokasi dapat dilakukan. Kolom yang belum diisi tetap berstatus Belum dinilai.</p>
    <form method="get" action="/kalender">
      <input type="hidden" name="mode" value="<?= htmlspecialchars($mode) ?>">
      <input type="hidden" name="bulan" value="<?= htmlspecialchars($month) ?>">
      <input type="hidden" name="view" value="<?= htmlspecialchars($viewMode) ?>">
      <input type="hidden" name="tampilan" value="<?= htmlspecialchars($tampilan) ?>">
      <?php if (!empty($previewBanner) && !empty($currentMember['id'])): ?><input type="hidden" name="preview_member_id" value="<?= htmlspecialchars($currentMember['id']) ?>"><?php endif; ?>
      <div class="activity-context-fields">
        <?php foreach (($mode === 'renovasi_mulai' ? ['door_direction', 'renovation_area'] : ['travel_direction']) as $contextKey): ?>
          <label for="context-<?= htmlspecialchars($contextKey) ?>"><?= htmlspecialchars(\App\Calendar\ActivityContext::FIELDS[$contextKey]) ?>
            <select id="context-<?= htmlspecialchars($contextKey) ?>" name="<?= htmlspecialchars($contextKey) ?>">
              <option value="">Belum ditentukan</option>
              <?php foreach ((\App\Calendar\ActivityContext::DIRECTIONS + ($contextKey === 'renovation_area' ? ['center' => 'Tengah'] : [])) as $directionKey => $directionName): ?>
                <option value="<?= htmlspecialchars($directionKey) ?>" <?= ($activityContext[$contextKey] ?? '') === $directionKey ? 'selected' : '' ?>><?= htmlspecialchars($directionName) ?></option>
              <?php endforeach; ?>
            </select>
          </label>
        <?php endforeach; ?>
        <button class="btn compact" type="submit">Terapkan lokasi</button>
      </div>
    </form>
  </details>
<?php endif; ?>

<?php if (!empty($modeMeta['note'])): ?><p class="mode-note"><?= htmlspecialchars($modeMeta['note']) ?></p><?php endif; ?>
<?php if (!empty($modeMeta['disclaimer'])): ?><div class="medical-note" role="note"><strong>Catatan penting</strong><span><?= htmlspecialchars($modeMeta['disclaimer']) ?></span></div><?php endif; ?>

<div class="control-cluster">
  <nav class="month-tabs" aria-label="Pilihan bulan">
    <?php foreach ($allowedMonths as $tab): ?>
      <a class="month-tab <?= $tab['is_current'] ? 'active' : '' ?>" href="/kalender?mode=<?= urlencode($mode) ?>&amp;bulan=<?= urlencode($tab['key']) ?>&amp;view=<?= urlencode($viewMode) ?>&amp;tampilan=<?= urlencode($tampilan) ?><?= $contextSuffix ?>" <?= $tab['is_current'] ? 'aria-current="page"' : '' ?>><?= htmlspecialchars($tab['label']) ?></a>
    <?php endforeach; ?>
  </nav>
  <div class="view-toggle" aria-label="Tampilan kalender">
    <a class="view-btn <?= $viewMode === 'grid' ? 'active' : '' ?>" href="/kalender?mode=<?= urlencode($mode) ?>&amp;bulan=<?= urlencode($month) ?>&amp;view=grid&amp;tampilan=<?= urlencode($tampilan) ?><?= $contextSuffix ?>">Kalender</a>
    <a class="view-btn <?= $viewMode === 'list' ? 'active' : '' ?>" href="/kalender?mode=<?= urlencode($mode) ?>&amp;bulan=<?= urlencode($month) ?>&amp;view=list&amp;tampilan=<?= urlencode($tampilan) ?><?= $contextSuffix ?>">Daftar</a>
  </div>
</div>

<section class="summary-bar" aria-label="Ringkasan bulan">
  <?php if ($isActivityMode): ?>
    <div class="summary-item"><strong><?= $activityCounts['good'] ?></strong><span>Bagus</span></div>
    <div class="summary-item"><strong><?= $activityCounts['neutral'] ?></strong><span>Biasa</span></div>
    <div class="summary-item"><strong><?= $activityCounts['bad'] ?></strong><span>Jelek</span></div>
    <div class="summary-item"><strong><?= (int)$dto['summary']['total'] ?></strong><span>Jumlah tanggal</span></div>
  <?php else: ?>
    <div class="summary-item"><strong><?= $activityCounts['good'] ?></strong><span>Bagus</span></div>
    <div class="summary-item"><strong><?= $activityCounts['neutral'] ?></strong><span>Biasa</span></div>
    <div class="summary-item"><strong><?= $activityCounts['bad'] ?></strong><span>Jelek</span></div>
    <div class="summary-item"><strong><?= count($days) ?></strong><span>Jumlah tanggal</span></div>
  <?php endif; ?>
</section>
<?php if ($activityCounts['unknown'] > 0): ?><p class="filter-note" role="status"><?= (int)$activityCounts['unknown'] ?> tanggal belum dapat dinilai dan tidak dimasukkan ke Hari pilihan.</p><?php endif; ?>

<?php if ($isActivityMode): ?>
  <p class="quality-guide"><strong>Arti label:</strong> Bagus = seluruh syarat utama lolos dan skor dukungan minimal 60 · Biasa = seluruh syarat utama lolos dengan skor dukungan di bawah 60 · Jelek = ada syarat utama yang gagal. Clash dan Ji Shen selalu menggugurkan. Officer memengaruhi skor dukungan.</p>
<?php endif; ?>

<div class="calendar-layout">
  <section class="calendar-surface" aria-labelledby="calendar-title">
    <header class="calendar-surface-header">
      <div>
        <p class="page-kicker">Hari baik · <?= htmlspecialchars($modeMeta['short_label'] ?? ($isBisnis ? 'Buka Usaha' : 'Beramal')) ?></p>
        <h2 id="calendar-title"><?= htmlspecialchars($dto['month_label'] ?? '') ?></h2>
      </div>
      <div class="filter-switch" aria-label="Filter tanggal">
        <a class="filter-btn <?= $tampilan === 'semua' ? 'active' : '' ?>" href="/kalender?mode=<?= urlencode($mode) ?>&amp;bulan=<?= urlencode($month) ?>&amp;view=<?= urlencode($viewMode) ?>&amp;tampilan=semua<?= $contextSuffix ?>">Semua tanggal</a>
        <a class="filter-btn <?= $tampilan === 'hasil' ? 'active' : '' ?>" href="/kalender?mode=<?= urlencode($mode) ?>&amp;bulan=<?= urlencode($month) ?>&amp;view=<?= urlencode($viewMode) ?>&amp;tampilan=hasil<?= $contextSuffix ?>">Hari pilihan</a>
      </div>
    </header>
    <?php if ($tampilan === 'hasil'): ?><p class="filter-note">Menampilkan tanggal Biasa dan Bagus. Tanggal Jelek dan yang belum dapat dinilai disembunyikan.</p><?php endif; ?>

    <?php if (empty($displayedDays)): ?>
      <div class="empty-state"><div><span class="empty-mark">00 / TANPA HASIL</span><h3>Belum ada tanggal yang sesuai.</h3><p class="muted">Lihat semua tanggal untuk memeriksa rinciannya.</p><a class="btn" href="/kalender?mode=<?= urlencode($mode) ?>&amp;bulan=<?= urlencode($month) ?>&amp;view=<?= urlencode($viewMode) ?>&amp;tampilan=semua<?= $contextSuffix ?>">Lihat semua tanggal</a></div></div>
    <?php elseif ($viewMode === 'list'): ?>
      <ol class="date-list">
        <?php foreach ($displayedDays as $day): ?>
          <?php $isSelected = $selectedDay && $selectedDay['calendar_date'] === $day['calendar_date']; ?>
          <li class="date-card <?= $isSelected ? 'selected' : '' ?>">
            <div class="date-badge-box"><div class="date-num"><?= htmlspecialchars($day['day_number']) ?></div><div class="date-month"><?= htmlspecialchars($day['month_short']) ?></div></div>
            <div class="date-info">
              <strong><?= htmlspecialchars($day['day_name_id']) ?> · <?= htmlspecialchars($day['day_pillar']) ?></strong>
              <div style="margin-top:7px"><span class="badge <?= $badgeClass($day) ?>"><?= $goodStar($day) ?><?= htmlspecialchars($day['status_label']) ?></span></div>
              <?php if ($isActivityMode && !empty($day['activity_result']['score_applicable'])): ?><div class="date-score">Skor dukungan <?= (int)($day['activity_score'] ?? 0) ?><span aria-hidden="true">/100</span></div><?php endif; ?>
              <div class="date-meta"><?= htmlspecialchars($day['wib_interval_label']) ?></div>
            </div>
            <a class="btn compact" href="/kalender?mode=<?= urlencode($mode) ?>&amp;bulan=<?= urlencode($month) ?>&amp;tanggal=<?= urlencode($day['calendar_date']) ?>&amp;view=list&amp;tampilan=<?= urlencode($tampilan) ?><?= $contextSuffix ?>#detail-date">Lihat rincian</a>
          </li>
        <?php endforeach; ?>
      </ol>
    <?php else: ?>
      <div class="calendar-grid">
        <?php foreach (['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'] as $weekday): ?><div class="grid-day-header"><?= $weekday ?></div><?php endforeach; ?>
        <?php
        $firstDate = $days[0]['calendar_date'] ?? "{$month}-01";
        $offset = (int)(new DateTimeImmutable($firstDate))->format('N');
        for ($i = 1; $i < $offset; $i++): ?><div class="grid-cell empty" aria-hidden="true"></div><?php endfor; ?>
        <?php foreach ($days as $day): ?>
          <?php if ($tampilan === 'hasil' && !isset($displayedDateSet[$day['calendar_date']])): ?><div class="grid-cell filtered-out" aria-hidden="true"></div><?php continue; endif; ?>
          <?php $isSelected = $selectedDay && $selectedDay['calendar_date'] === $day['calendar_date']; ?>
          <a class="grid-cell <?= $isSelected ? 'selected' : '' ?>" href="/kalender?mode=<?= urlencode($mode) ?>&amp;bulan=<?= urlencode($month) ?>&amp;tanggal=<?= urlencode($day['calendar_date']) ?>&amp;view=grid&amp;tampilan=<?= urlencode($tampilan) ?><?= $contextSuffix ?>#detail-date" aria-label="<?= htmlspecialchars($day['day_number'] . ' ' . $day['month_full'] . ': ' . $day['status_label']) ?>">
            <span class="grid-cell-num"><?= htmlspecialchars($day['day_number']) ?></span>
            <span class="grid-cell-pillar"><?= htmlspecialchars($day['day_pillar']) ?></span>
            <span class="grid-cell-indicator <?= $indicatorClass($day) ?>"><?= $goodStar($day) ?><?php if ($isActivityMode && !empty($day['activity_result']['score_applicable'])): ?><span class="grid-cell-score" title="Skor dukungan <?= (int)($day['activity_score'] ?? 0) ?> dari 100"><?= (int)($day['activity_score'] ?? 0) ?> · </span><?php endif; ?><span><?= htmlspecialchars($day['status_label']) ?></span></span>
          </a>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </section>

  <aside class="detail-panel" id="detail-date" aria-labelledby="detail-title">
    <?php if ($selectedDay): ?>
      <p class="page-kicker">Rincian tanggal</p>
      <h3 id="detail-title"><?= htmlspecialchars($selectedDay['day_number']) ?> <?= htmlspecialchars($selectedDay['month_full']) ?> <?= htmlspecialchars($selectedDay['year']) ?></h3>
      <p class="detail-meta"><?= htmlspecialchars($selectedDay['day_name_id']) ?> · Pilar hari <?= htmlspecialchars($selectedDay['day_pillar']) ?><br><?= htmlspecialchars($selectedDay['wib_interval_label']) ?></p>
      <span class="badge <?= $badgeClass($selectedDay) ?>"><?= $goodStar($selectedDay) ?><?= htmlspecialchars($selectedDay['status_label']) ?></span>

      <?php if (!empty($selectedDay['activity_result'])): ?>
        <?php $activityResult = $selectedDay['activity_result']; ?>
        <?php if (!empty($activityResult['score_applicable']) && $isActivityMode): ?>
          <div class="score-card" aria-label="Skor dukungan <?= (int)$activityResult['score'] ?> dari 100">
            <div class="score-card-value"><strong><?= (int)$activityResult['score'] ?></strong><span>/ 100</span></div>
            <div class="score-card-copy"><span>Skor dukungan</span><strong><?= $goodStar($selectedDay) ?><?= htmlspecialchars($selectedDay['status_label']) ?></strong></div>
            <div class="score-meter" aria-hidden="true"><span style="width:<?= (int)$activityResult['score'] ?>%"></span></div>
          </div>
        <?php elseif (($activityResult['eligibility'] ?? '') === 'INELIGIBLE'): ?>
          <div class="hard-gate-notice"><strong>Tanggal dikeluarkan</strong><span>Ada syarat utama yang tidak lolos, sehingga skor pendukung tidak digunakan.</span></div>
        <?php elseif (($activityResult['eligibility'] ?? '') === 'UNKNOWN'): ?>
          <div class="hard-gate-notice neutral"><strong>Belum dapat dinilai</strong><span>Tanggal ini tidak dimasukkan ke Hari pilihan.</span></div>
        <?php endif; ?>
        <?php if (!empty($activityResult['highlights']) && ($selectedDay['data_available'] ?? true)): ?>
          <ul class="factor-list" aria-label="Faktor utama">
            <?php foreach ($activityResult['highlights'] as $factor): ?>
              <?php if (empty($activityResult['score_applicable']) && ($factor['type'] ?? '') !== 'warning') continue; ?>
              <li class="<?= ($factor['type'] ?? '') === 'warning' ? 'warning' : (($factor['type'] ?? '') === 'positive' ? 'positive' : '') ?>">
                <span aria-hidden="true"><?= ($factor['type'] ?? '') === 'warning' ? '!' : (($factor['type'] ?? '') === 'positive' ? '✓' : '•') ?></span>
                <?= htmlspecialchars($factor['text'] ?? '') ?>
              </li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>
        <details class="rule-detail">
          <summary>Lihat hasil seluruh kriteria</summary>
          <dl class="rule-grid">
            <?php foreach ($activityResult['gate_results'] as $gateCode => $gateStatus): ?>
              <div><dt><?= htmlspecialchars($gateLabels[$gateCode] ?? $gateCode) ?></dt><?php if ($gateCode !== 'S0' || $gateStatus !== 'PASS'): ?><dd class="gate-pill status-<?= strtolower((string)$gateStatus) ?>"><?= htmlspecialchars($gateStatusLabels[(string)$gateStatus] ?? 'Belum dinilai') ?></dd><?php endif; ?></div>
            <?php endforeach; ?>
          </dl>
        </details>
        <?php if (!empty($modeMeta['disclaimer'])): ?><p class="detail-disclaimer"><?= htmlspecialchars($modeMeta['disclaimer']) ?></p><?php endif; ?>
      <?php endif; ?>

      <?php if ($selectedDay['data_available'] ?? true): ?>
      <div class="translation-stack" aria-label="Terjemahan istilah hari">
        <article><span>Nama hari BaZi</span><strong><?= htmlspecialchars($selectedDay['day_pillar_translation']['hanzi'] ?? '-') ?></strong><p><?= htmlspecialchars($selectedDay['day_pillar_translation']['reading'] ?? '-') ?> · <?= htmlspecialchars($selectedDay['day_pillar_translation']['stem_label'] ?? '-') ?> · <?= htmlspecialchars($selectedDay['day_pillar_translation']['branch_label'] ?? '-') ?></p></article>
        <article><span>12 Day Officer · sifat hari</span><strong><?= htmlspecialchars(($selectedDay['officer']['hanzi'] ?? '-') . ' · ' . ($selectedDay['officer']['name'] ?? '-')) ?></strong><p><?= htmlspecialchars($selectedDay['officer']['meaning'] ?? '-') ?></p></article>
        <article><span>Day Deity · penanda hari</span><strong><?= htmlspecialchars(($selectedDay['deity']['hanzi'] ?? '-') . ' · ' . ($selectedDay['deity']['name'] ?? '-')) ?></strong><p><?= htmlspecialchars(($selectedDay['deity']['path_label'] ?? '-') . ' · ' . ($selectedDay['deity']['luck_label'] ?? '-')) ?></p></article>
      </div>
      <?php endif; ?>

      <?php if ($selectedDay['data_available'] ?? true): ?><details>
        <summary>Basis perhitungan</summary>
        <table style="width:100%;margin-top:10px"><tr><td>Pilar hari</td><td><strong><?= htmlspecialchars($selectedDay['day_pillar_translation']['label'] ?? $selectedDay['day_pillar']) ?></strong></td></tr><tr><td>Officer harian</td><td><strong><?= htmlspecialchars(($selectedDay['officer']['hanzi'] ?? '') . ' · ' . ($selectedDay['officer']['name'] ?? '')) ?></strong></td></tr><tr><td>Jalur Tongshu</td><td><strong><?= htmlspecialchars($selectedDay['deity']['path_label'] ?? '-') ?></strong></td></tr><tr><td>Day deity</td><td><strong><?= htmlspecialchars(($selectedDay['deity']['hanzi'] ?? '') . ' · ' . ($selectedDay['deity']['name'] ?? '')) ?></strong></td></tr></table>
      </details>
      <?php endif; ?>
      <p class="detail-meta" style="margin-top:18px">Perhitungan mengikuti aturan tradisional yang dipilih untuk profil Anda.</p>
    <?php else: ?>
      <h3 id="detail-title">Belum ada hari pilihan</h3>
      <p class="muted">Tidak ada tanggal yang lolos untuk aktivitas dan profil ini pada bulan terpilih.</p>
    <?php endif; ?>
  </aside>
</div>

<?php if ($selectedDay && ($selectedDay['data_available'] ?? true)): ?>
  <section class="tongshu-dossier" aria-labelledby="tongshu-dossier-title">
    <header class="section-heading">
      <div><p class="page-kicker">Data Tongshu tanggal terpilih</p><h2 id="tongshu-dossier-title"><?= htmlspecialchars($selectedDay['day_number']) ?> <?= htmlspecialchars($selectedDay['month_full']) ?> · Terjemahan lengkap</h2></div>
      <span class="muted">Hanzi sumber tetap ditampilkan</span>
    </header>

    <div class="activity-columns">
      <article class="activity-panel positive">
        <header><span class="activity-mark">宜</span><div><p class="page-kicker">Yi · Dianjurkan</p><h3>Baik untuk apa?</h3></div></header>
        <?php if (empty($selectedDay['yi_activities'])): ?>
          <p class="muted">Tidak ada aktivitas khusus yang dianjurkan pada sumber.</p>
        <?php else: ?>
          <ul class="activity-list">
            <?php foreach ($selectedDay['yi_activities'] as $activity): ?>
              <li><span class="hanzi-term"><?= htmlspecialchars($activity['hanzi'] ?: '—') ?></span><span><strong><?= htmlspecialchars($activity['label']) ?></strong><?php if (!empty($activity['id'])): ?><small>Activity <?= htmlspecialchars($activity['id']) ?></small><?php endif; ?></span></li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>
      </article>

      <article class="activity-panel negative">
        <header><span class="activity-mark">忌</span><div><p class="page-kicker">Ji · Dihindari</p><h3>Jelek untuk apa?</h3></div></header>
        <?php if (empty($selectedDay['ji_activities'])): ?>
          <p class="muted">Tidak ada aktivitas khusus yang dilarang pada sumber.</p>
        <?php else: ?>
          <ul class="activity-list">
            <?php foreach ($selectedDay['ji_activities'] as $activity): ?>
              <li><span class="hanzi-term"><?= htmlspecialchars($activity['hanzi'] ?: '—') ?></span><span><strong><?= htmlspecialchars($activity['label']) ?></strong><?php if (!empty($activity['id'])): ?><small>Activity <?= htmlspecialchars($activity['id']) ?></small><?php endif; ?></span></li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>
      </article>
    </div>

    <div class="data-facts">
      <article><span>Tanggal lunar</span><strong><?= htmlspecialchars($selectedDay['lunar']['label_zh'] ?? '-') ?></strong><p>Bulan <?= (int)($selectedDay['lunar']['month'] ?? 0) ?> · Hari <?= (int)($selectedDay['lunar']['day'] ?? 0) ?><?= !empty($selectedDay['lunar']['is_leap_month']) ? ' · Bulan kabisat' : '' ?></p></article>
      <article><span>Zodiak hari</span><strong><?= htmlspecialchars(($selectedDay['zodiac']['day']['name_zh'] ?? '') . ' · ' . ($selectedDay['zodiac']['day']['name_id'] ?? '-')) ?></strong><p>Cabang <?= htmlspecialchars($selectedDay['zodiac']['day']['branch'] ?? '-') ?></p></article>
      <article><span>Clash</span><strong><?= htmlspecialchars(($selectedDay['clash']['ganzhi'] ?? '-') . ' · ' . ($selectedDay['clash']['zodiac_name'] ?? '-')) ?></strong><p>Cabang yang berseberangan pada hari ini</p></article>
      <article><span>Sha</span><strong><?= htmlspecialchars($selectedDay['sha_direction_label'] ?? '-') ?></strong><p>Arah yang perlu diwaspadai</p></article>
      <article><span>28 Mansion</span><strong><?= htmlspecialchars(($selectedDay['mansion_28']['name_zh'] ?? '-') . ' · ' . (($selectedDay['mansion_28']['luck_zh'] ?? '') === '吉' ? 'Mendukung' : (($selectedDay['mansion_28']['luck_zh'] ?? '') === '凶' ? 'Waspada' : ($selectedDay['mansion_28']['luck_zh'] ?? '-')))) ?></strong><p>Sistem 28 rumah bulan</p></article>
      <article><span>Xun Kong</span><strong><?= htmlspecialchars($selectedDay['xun_kong']['xun'] ?? '-') ?></strong><p>Cabang kosong: <?= htmlspecialchars(implode(' / ', array_map(static fn(array $b): string => ($b['hanzi'] ?? '') . ' ' . ($b['reading'] ?? ''), $selectedDay['xun_kong']['empty_branches'] ?? [])) ?: '-') ?></p></article>
    </div>

    <div class="dossier-grid">
      <article class="dossier-block">
        <p class="page-kicker">Arah harian</p>
        <h3>Posisi energi</h3>
        <dl class="fact-list">
          <?php foreach (['joy' => 'Kegembiraan', 'wealth' => 'Kekayaan', 'yang_noble' => 'Bangsawan Yang', 'yin_noble' => 'Bangsawan Yin'] as $key => $label): ?>
            <?php if (!empty($selectedDay['directions'][$key])): ?><div><dt><?= $label ?></dt><dd><?= htmlspecialchars(($selectedDay['directions'][$key]['hanzi'] ?? '') . ' · ' . ($selectedDay['directions'][$key]['direction_label'] ?? '-')) ?></dd></div><?php endif; ?>
          <?php endforeach; ?>
        </dl>
      </article>

      <article class="dossier-block">
        <p class="page-kicker">Spirits · tanda tradisional</p>
        <h3>Pendukung dan pengganggu</h3>
        <div class="spirit-group"><strong>Pendukung</strong><p><?= htmlspecialchars(implode(' · ', $selectedDay['auspicious_spirits']) ?: 'Tidak ada entri') ?></p></div>
        <div class="spirit-group"><strong>Perlu diwaspadai</strong><p><?= htmlspecialchars(implode(' · ', $selectedDay['inauspicious_spirits']) ?: 'Tidak ada entri') ?></p></div>
        <small class="muted">Nama spirit dipertahankan sebagai istilah klasik sumber.</small>
      </article>

      <article class="dossier-block">
        <p class="page-kicker">Pilar konteks</p>
        <h3>Tahun dan bulan</h3>
        <dl class="fact-list"><div><dt>Tahun lunar</dt><dd><?= htmlspecialchars($selectedDay['lunar_year_pillar_translation']['label'] ?? '-') ?></dd></div><div><dt>Tahun BaZi</dt><dd><?= htmlspecialchars($selectedDay['bazi_year_pillar_translation']['label'] ?? '-') ?></dd></div><div><dt>Bulan solar</dt><dd><?= htmlspecialchars($selectedDay['solar_month_pillar_translation']['label'] ?? '-') ?></dd></div></dl>
      </article>

      <article class="dossier-block">
        <p class="page-kicker">Catatan tradisional</p>
        <h3>Pengzu dan fetal spirit</h3>
        <div class="spirit-group"><strong>Pengzu Baiji · teks sumber</strong><p><?= htmlspecialchars(implode(' · ', $selectedDay['pengzu_taboos']) ?: 'Tidak ada entri') ?></p></div>
        <div class="spirit-group"><strong>Posisi fetal spirit · teks sumber</strong><p><?= htmlspecialchars($selectedDay['fetal_spirit_position'] ?? 'Tidak ada entri') ?></p></div>
      </article>
    </div>

  </section>
<?php endif; ?>
