<?php
$mode = $dto['mode'] ?? 'beramal';
$isBisnis = $mode === 'bisnis';
$month = $dto['month'] ?? '';
$tampilan = $tampilan ?? 'semua';
$viewMode = $viewMode ?? 'grid';
$selectedDay = $dto['selected_day'] ?? null;
$days = $dto['days'] ?? [];
$allowedMonths = $dto['allowed_months'] ?? [];
$profile = $dto['member_profile'] ?? [];
$tianYiLabels = array_map(
    static fn(array $branch): string => ($branch['hanzi'] ?? '') . ' ' . ($branch['reading'] ?? '') . ' · ' . ($branch['animal'] ?? ''),
    $profile['tian_yi'] ?? []
);

$generalCounts = ['sangat_baik' => 0, 'baik' => 0, 'normal' => 0, 'buruk' => 0, 'unknown' => 0];
foreach ($days as $day) {
    $key = strtolower((string)($day['general_status'] ?? 'unknown'));
    $key = array_key_exists($key, $generalCounts) ? $key : 'unknown';
    $generalCounts[$key]++;
}

$displayedDays = array_values(array_filter($days, static function (array $day) use ($isBisnis, $tampilan): bool {
    if ($tampilan === 'semua') {
        return true;
    }
    if ($isBisnis) {
        return ($day['business_eligibility'] ?? '') === 'ELIGIBLE';
    }
    return in_array($day['general_status'] ?? '', ['SANGAT_BAIK', 'BAIK'], true);
}));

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
?>

<header class="page-header">
  <div>
    <p class="page-kicker">Kalender personal · <?= htmlspecialchars($dto['member_profile']['name'] ?? '') ?></p>
    <h1>Kalender Hoki.<span>Lihat seluruh bulan.</span></h1>
  </div>
  <div class="page-context">
    <strong>Cara membaca</strong>
    Semua tanggal tetap terlihat. Pilih Beramal atau Buka Bisnis untuk mengubah aturan penilaian, lalu buka satu tanggal untuk membaca alasannya.
    <div class="page-actions">
      <?php if (!empty($dto['has_beramal'])): ?>
        <a class="btn compact" href="/kalender/ringkasan?mode=beramal">Ringkasan Beramal · 3 bulan</a>
      <?php endif; ?>
      <?php if (!empty($dto['has_bisnis'])): ?>
        <a class="btn compact" href="/kalender/ringkasan?mode=bisnis">Ringkasan Bekerja · 3 bulan</a>
      <?php endif; ?>
    </div>
  </div>
</header>

<section class="profile-signal" aria-labelledby="profile-signal-title">
  <div class="profile-signal-intro">
    <p class="page-kicker" id="profile-signal-title">Profil yang ditetapkan owner</p>
    <strong><?= htmlspecialchars($profile['name'] ?? '') ?></strong>
    <span>Pilar hari natal <?= htmlspecialchars($profile['natal_day_pillar'] ?? '-') ?></span>
  </div>
  <dl class="profile-signal-grid">
    <div><dt>Yong Shen</dt><dd><?= htmlspecialchars($profile['yong_shen_label'] ?? '-') ?></dd><small>Elemen yang mendukung profil</small></div>
    <div><dt>Ji Shen</dt><dd><?= htmlspecialchars($profile['ji_shen_label'] ?? '-') ?></dd><small>Elemen yang perlu dibatasi</small></div>
    <div><dt>Tian Yi</dt><dd><?= htmlspecialchars(implode(' / ', $tianYiLabels) ?: '-') ?></dd><small>Turunan dari batang hari natal</small></div>
  </dl>
</section>

<?php if (!empty($dto['has_bisnis']) && !empty($dto['has_beramal'])): ?>
  <nav class="mode-switch" aria-label="Tujuan kalender">
    <a class="mode-btn <?= $mode === 'beramal' ? 'active' : '' ?>" href="/kalender?mode=beramal&amp;bulan=<?= urlencode($month) ?>&amp;view=<?= urlencode($viewMode) ?>&amp;tampilan=<?= urlencode($tampilan) ?>" <?= $mode === 'beramal' ? 'aria-current="page"' : '' ?>>Untuk Beramal</a>
    <a class="mode-btn <?= $mode === 'bisnis' ? 'active' : '' ?>" href="/kalender?mode=bisnis&amp;bulan=<?= urlencode($month) ?>&amp;view=<?= urlencode($viewMode) ?>&amp;tampilan=<?= urlencode($tampilan) ?>" <?= $mode === 'bisnis' ? 'aria-current="page"' : '' ?>>Untuk Buka Bisnis</a>
  </nav>
<?php endif; ?>

<div class="control-cluster">
  <nav class="month-tabs" aria-label="Pilihan bulan">
    <?php foreach ($allowedMonths as $tab): ?>
      <a class="month-tab <?= $tab['is_current'] ? 'active' : '' ?>" href="/kalender?mode=<?= urlencode($mode) ?>&amp;bulan=<?= urlencode($tab['key']) ?>&amp;view=<?= urlencode($viewMode) ?>&amp;tampilan=<?= urlencode($tampilan) ?>" <?= $tab['is_current'] ? 'aria-current="page"' : '' ?>><?= htmlspecialchars($tab['label']) ?></a>
    <?php endforeach; ?>
  </nav>
  <div class="view-toggle" aria-label="Tampilan kalender">
    <a class="view-btn <?= $viewMode === 'grid' ? 'active' : '' ?>" href="/kalender?mode=<?= urlencode($mode) ?>&amp;bulan=<?= urlencode($month) ?>&amp;view=grid&amp;tampilan=<?= urlencode($tampilan) ?>">Kalender</a>
    <a class="view-btn <?= $viewMode === 'list' ? 'active' : '' ?>" href="/kalender?mode=<?= urlencode($mode) ?>&amp;bulan=<?= urlencode($month) ?>&amp;view=list&amp;tampilan=<?= urlencode($tampilan) ?>">Daftar</a>
  </div>
</div>

<section class="summary-bar" aria-label="Ringkasan bulan">
  <?php if ($isBisnis): ?>
    <div class="summary-item"><strong><?= (int)$dto['summary']['eligible'] ?></strong><span>memenuhi 4 syarat bisnis</span></div>
    <div class="summary-item"><strong><?= (int)$dto['summary']['ineligible'] ?></strong><span>tidak memenuhi</span></div>
    <div class="summary-item"><strong><?= (int)$dto['summary']['unknown'] ?></strong><span>belum dapat dinilai</span></div>
    <div class="summary-item"><strong><?= (int)$dto['summary']['total'] ?></strong><span>seluruh tanggal terlihat</span></div>
  <?php else: ?>
    <div class="summary-item"><strong><?= $generalCounts['sangat_baik'] ?></strong><span>very good</span></div>
    <div class="summary-item"><strong><?= $generalCounts['baik'] ?></strong><span>good</span></div>
    <div class="summary-item"><strong><?= $generalCounts['normal'] ?></strong><span>normal</span></div>
    <div class="summary-item"><strong><?= count($days) ?></strong><span>seluruh tanggal terlihat</span></div>
  <?php endif; ?>
</section>

<div class="calendar-layout">
  <section class="calendar-surface" aria-labelledby="calendar-title">
    <header class="calendar-surface-header">
      <div>
        <p class="page-kicker"><?= $isBisnis ? 'Kelayakan buka bisnis' : 'Kualitas hari untuk beramal' ?></p>
        <h2 id="calendar-title"><?= htmlspecialchars($dto['month_label'] ?? '') ?></h2>
      </div>
      <div class="filter-switch" aria-label="Filter tanggal">
        <a class="filter-btn <?= $tampilan === 'semua' ? 'active' : '' ?>" href="/kalender?mode=<?= urlencode($mode) ?>&amp;bulan=<?= urlencode($month) ?>&amp;view=<?= urlencode($viewMode) ?>&amp;tampilan=semua">Semua tanggal</a>
        <a class="filter-btn <?= $tampilan === 'hasil' ? 'active' : '' ?>" href="/kalender?mode=<?= urlencode($mode) ?>&amp;bulan=<?= urlencode($month) ?>&amp;view=<?= urlencode($viewMode) ?>&amp;tampilan=hasil"><?= $isBisnis ? 'Memenuhi syarat' : 'Hari baik' ?></a>
      </div>
    </header>

    <?php if (empty($displayedDays)): ?>
      <div class="empty-state"><div><span class="empty-mark">00 / NO MATCH</span><h3>Tidak ada tanggal yang cocok.</h3><p class="muted">Aturan tetap diterapkan objektif. Buka seluruh tanggal untuk melihat alasan setiap hari.</p><a class="btn" href="/kalender?mode=<?= urlencode($mode) ?>&amp;bulan=<?= urlencode($month) ?>&amp;view=<?= urlencode($viewMode) ?>&amp;tampilan=semua">Lihat seluruh tanggal</a></div></div>
    <?php elseif ($viewMode === 'list'): ?>
      <ol class="date-list">
        <?php foreach ($displayedDays as $day): ?>
          <?php $isSelected = $selectedDay && $selectedDay['calendar_date'] === $day['calendar_date']; ?>
          <li class="date-card <?= $isSelected ? 'selected' : '' ?>">
            <div class="date-badge-box"><div class="date-num"><?= htmlspecialchars($day['day_number']) ?></div><div class="date-month"><?= htmlspecialchars($day['month_short']) ?></div></div>
            <div class="date-info">
              <strong><?= htmlspecialchars($day['day_name_id']) ?> · <?= htmlspecialchars($day['day_pillar']) ?></strong>
              <div style="margin-top:7px"><span class="badge <?= $badgeClass($day) ?>"><?= htmlspecialchars($day['status_label']) ?></span><?php if (!empty($day['tier_label'])): ?><span class="badge badge-tier"><?= htmlspecialchars($day['tier_label']) ?></span><?php endif; ?></div>
              <div class="date-meta"><?= htmlspecialchars($day['wib_interval_label']) ?></div>
            </div>
            <a class="btn compact" href="/kalender?mode=<?= urlencode($mode) ?>&amp;bulan=<?= urlencode($month) ?>&amp;tanggal=<?= urlencode($day['calendar_date']) ?>&amp;view=list&amp;tampilan=<?= urlencode($tampilan) ?>#detail-date">Lihat alasan</a>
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
          <?php $isSelected = $selectedDay && $selectedDay['calendar_date'] === $day['calendar_date']; ?>
          <a class="grid-cell <?= $isSelected ? 'selected' : '' ?>" href="/kalender?mode=<?= urlencode($mode) ?>&amp;bulan=<?= urlencode($month) ?>&amp;tanggal=<?= urlencode($day['calendar_date']) ?>&amp;view=grid&amp;tampilan=<?= urlencode($tampilan) ?>#detail-date" aria-label="<?= htmlspecialchars($day['day_number'] . ' ' . $day['month_full'] . ': ' . $day['status_label']) ?>">
            <span class="grid-cell-num"><?= htmlspecialchars($day['day_number']) ?></span>
            <span class="grid-cell-pillar"><?= htmlspecialchars($day['day_pillar']) ?></span>
            <span class="grid-cell-indicator <?= $indicatorClass($day) ?>"><?= htmlspecialchars($day['status_label']) ?></span>
          </a>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </section>

  <aside class="detail-panel" id="detail-date" aria-labelledby="detail-title">
    <?php if ($selectedDay): ?>
      <p class="page-kicker">Rincian tanggal</p>
      <h3 id="detail-title"><?= htmlspecialchars($selectedDay['day_number']) ?> <?= htmlspecialchars($selectedDay['month_full']) ?> <?= htmlspecialchars($selectedDay['year']) ?></h3>
      <p class="detail-meta"><?= htmlspecialchars($selectedDay['day_name_id']) ?> · Pilar <?= htmlspecialchars($selectedDay['day_pillar']) ?><br><?= htmlspecialchars($selectedDay['wib_interval_label']) ?></p>
      <span class="badge <?= $badgeClass($selectedDay) ?>"><?= htmlspecialchars($selectedDay['status_label']) ?></span>
      <?php if (!empty($selectedDay['tier_label'])): ?><span class="badge badge-tier">Pendukung: <?= htmlspecialchars($selectedDay['tier_label']) ?></span><?php endif; ?>

      <div class="translation-stack" aria-label="Terjemahan istilah hari">
        <article><span>Nama hari BaZi</span><strong><?= htmlspecialchars($selectedDay['day_pillar_translation']['hanzi'] ?? '-') ?></strong><p><?= htmlspecialchars($selectedDay['day_pillar_translation']['reading'] ?? '-') ?> · <?= htmlspecialchars($selectedDay['day_pillar_translation']['stem_label'] ?? '-') ?> · <?= htmlspecialchars($selectedDay['day_pillar_translation']['branch_label'] ?? '-') ?></p></article>
        <article><span>12 Day Officer</span><strong><?= htmlspecialchars(($selectedDay['officer']['hanzi'] ?? '-') . ' · ' . ($selectedDay['officer']['name'] ?? '-')) ?></strong><p><?= htmlspecialchars($selectedDay['officer']['meaning'] ?? '-') ?></p></article>
        <article><span>Day Deity</span><strong><?= htmlspecialchars(($selectedDay['deity']['hanzi'] ?? '-') . ' · ' . ($selectedDay['deity']['name'] ?? '-')) ?></strong><p><?= htmlspecialchars(($selectedDay['deity']['path_label'] ?? '-') . ' · ' . ($selectedDay['deity']['luck_label'] ?? '-')) ?></p></article>
      </div>

      <?php if ($isBisnis): ?>
        <h4 style="margin:28px 0 0">Pemeriksaan 4 Syarat Buka Bisnis</h4>
        <ol class="gate-list">
          <?php foreach ($selectedDay['checklist'] as $gateNum => $gate): ?>
            <li class="gate-item">
              <div class="gate-title"><span class="gate-num"><?= (int)$gateNum ?></span><span><?= htmlspecialchars($gate['title']) ?></span></div>
              <div class="gate-status <?= $gate['pass'] ? '' : 'fail' ?>"><?= $gate['pass'] ? 'Terpenuhi' : 'Tidak terpenuhi' ?></div>
              <div class="gate-desc"><?= htmlspecialchars($gate['detail']) ?></div>
            </li>
          <?php endforeach; ?>
        </ol>
      <?php else: ?>
        <div class="info-box status-context <?= $charityContextClass ?>" style="margin-top:22px"><strong>Konteks beramal</strong><p>Status umum hari ini: <?= htmlspecialchars($selectedDay['status_label']) ?>. Gunakan sebagai konteks untuk memilih hari, bukan jaminan hasil.</p></div>
      <?php endif; ?>

      <details>
        <summary>Basis perhitungan</summary>
        <table style="width:100%;margin-top:10px"><tr><td>Pilar hari</td><td><strong><?= htmlspecialchars($selectedDay['day_pillar_translation']['label'] ?? $selectedDay['day_pillar']) ?></strong></td></tr><tr><td>Officer harian</td><td><strong><?= htmlspecialchars(($selectedDay['officer']['hanzi'] ?? '') . ' · ' . ($selectedDay['officer']['name'] ?? '')) ?></strong></td></tr><tr><td>Jalur Tongshu</td><td><strong><?= htmlspecialchars($selectedDay['deity']['path_label'] ?? '-') ?></strong></td></tr><tr><td>Day deity</td><td><strong><?= htmlspecialchars(($selectedDay['deity']['hanzi'] ?? '') . ' · ' . ($selectedDay['deity']['name'] ?? '')) ?></strong></td></tr></table>
      </details>
      <p class="detail-meta" style="margin-top:18px">Panduan ini mengikuti aturan tradisional yang dipilih untuk profil Anda. Bukan jaminan hasil bisnis maupun kehidupan.</p>
    <?php endif; ?>
  </aside>
</div>

<?php if ($selectedDay): ?>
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
        <p class="page-kicker">Spirits</p>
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

    <details class="source-disclosure">
      <summary>Sumber, engine, dan batas data</summary>
      <?php $sourceMeta = $dto['source']['metadata'] ?? []; ?>
      <dl class="fact-list"><div><dt>Engine</dt><dd><?= htmlspecialchars(($sourceMeta['engine']['name'] ?? '-') . ' ' . ($sourceMeta['engine']['version'] ?? '')) ?></dd></div><div><dt>Zona kalender</dt><dd><?= htmlspecialchars(($sourceMeta['calendar_timezone'] ?? '-') . ' ' . ($sourceMeta['utc_offset'] ?? '')) ?></dd></div><div><dt>Batas hari</dt><dd><?= htmlspecialchars($sourceMeta['day_boundary'] ?? '-') ?></dd></div><div><dt>Hash sumber</dt><dd class="hash-value"><?= htmlspecialchars($dto['source']['sha256'] ?? '-') ?></dd></div></dl>
      <?php if (!empty($sourceMeta['limitations'])): ?><ul><?php foreach ($sourceMeta['limitations'] as $limitation): ?><li><?= htmlspecialchars($limitation) ?></li><?php endforeach; ?></ul><?php endif; ?>
    </details>
  </section>
<?php endif; ?>
