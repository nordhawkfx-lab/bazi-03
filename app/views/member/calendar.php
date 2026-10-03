<?php
/**
 * View Kalender Member (SCR-04 / SCR-05)
 * Mendukung mode Bisnis & Beramal, tampilan List & 7-Kolom Grid, serta Panel/Dialog Detail.
 */

$mode = $dto['mode'] ?? 'bisnis';
$isBisnis = ($mode === 'bisnis');
$month = $dto['month'] ?? '';
$tampilan = $tampilan ?? 'hasil'; // 'hasil' (hanya eligible) atau 'semua'
$viewMode = $viewMode ?? 'list';   // 'list' atau 'grid'
$selectedDay = $dto['selected_day'] ?? null;
$days = $dto['days'] ?? [];

// Hitung rentang horizon dari allowed_months
$allowedMonths = $dto['allowed_months'] ?? [];
$firstAllowed = $allowedMonths[0]['label'] ?? '';
$lastAllowed = end($allowedMonths)['label'] ?? '';
$horizonRange = ($firstAllowed && $lastAllowed && $firstAllowed !== $lastAllowed) 
    ? "{$firstAllowed} – {$lastAllowed}" 
    : $firstAllowed;

// Filter hari untuk tampilan Bisnis
$displayedDays = [];
foreach ($days as $d) {
    if ($isBisnis && $tampilan !== 'semua') {
        if ($d['business_eligibility'] === 'ELIGIBLE') {
            $displayedDays[] = $d;
        }
    } else {
        $displayedDays[] = $d;
    }
}
?>

<style>
  .calendar-page-top {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 20px;
    flex-wrap: wrap;
    margin-bottom: 24px;
  }
  .mode-switch {
    display: flex;
    gap: 8px;
    margin: 16px 0;
    flex-wrap: wrap;
  }
  .mode-btn {
    min-height: 44px;
    padding: 8px 18px;
    border-radius: var(--radius-sm);
    border: 1px solid var(--line);
    background: var(--surface);
    color: var(--ink);
    text-decoration: none;
    font-weight: 600;
    display: inline-flex;
    align-items: center;
  }
  .mode-btn.active {
    background: var(--ink);
    color: #ffffff;
    border-color: var(--ink);
  }

  /* Filter & Month Controls */
  .control-cluster {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 16px;
    margin: 20px 0;
    padding: 16px 0;
    border-top: 1px solid var(--line);
    border-bottom: 1px solid var(--line);
  }
  .month-tabs {
    display: flex;
    gap: 8px;
    flex-wrap: wrap;
  }
  .month-tab {
    min-height: 40px;
    padding: 6px 14px;
    border-radius: var(--radius-sm);
    border: 1px solid var(--line);
    background: var(--surface);
    color: var(--ink);
    text-decoration: none;
    font-size: 14px;
    font-weight: 600;
    display: inline-flex;
    align-items: center;
  }
  .month-tab.active {
    background: var(--forest);
    color: #ffffff;
    border-color: var(--forest);
  }
  .view-toggle {
    display: flex;
    gap: 6px;
    background: #eef4f0;
    padding: 4px;
    border-radius: var(--radius-sm);
  }
  .view-btn {
    min-height: 36px;
    padding: 4px 12px;
    border: none;
    background: transparent;
    color: var(--muted);
    font-size: 13px;
    font-weight: 600;
    border-radius: var(--radius-sm);
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    cursor: pointer;
  }
  .view-btn.active {
    background: var(--surface);
    color: var(--forest);
    box-shadow: 0 1px 3px rgba(0,0,0,0.08);
  }

  /* Summary Bar */
  .summary-bar {
    display: flex;
    flex-wrap: wrap;
    gap: 16px 24px;
    padding: 14px 18px;
    background: #fafcf9;
    border: 1px solid var(--line);
    border-radius: var(--radius-md);
    margin: 16px 0 24px;
  }
  .summary-item {
    display: flex;
    align-items: baseline;
    gap: 6px;
  }
  .summary-item strong {
    font-size: 22px;
    font-variant-numeric: tabular-nums;
    color: var(--ink);
  }
  .summary-item span {
    font-size: 14px;
    color: var(--muted);
  }

  /* Layout 2 Kolom (Kalender + Detail Side Panel) */
  .calendar-layout {
    display: grid;
    grid-template-columns: minmax(0, 1fr) 400px;
    gap: 28px;
    align-items: start;
  }
  @media (max-width: 1023px) {
    .calendar-layout {
      grid-template-columns: minmax(0, 1fr);
    }
  }

  /* Date List */
  .date-list {
    list-style: none;
    padding: 0;
    margin: 0;
  }
  .date-card {
    display: grid;
    grid-template-columns: 68px minmax(0, 1fr) auto;
    gap: 16px;
    align-items: center;
    padding: 18px;
    border: 1px solid var(--line);
    border-radius: var(--radius-md);
    background: var(--surface);
    margin-bottom: 12px;
    transition: border-color 0.15s, box-shadow 0.15s;
  }
  .date-card:hover {
    border-color: #a2c7b0;
    box-shadow: 0 2px 8px rgba(20, 90, 67, 0.05);
  }
  .date-card.selected {
    border: 2px solid var(--forest);
    background: #fdfefe;
  }
  .date-badge-box {
    text-align: center;
    border-right: 1px solid var(--line);
    padding-right: 14px;
  }
  .date-num {
    font-family: var(--font-serif);
    font-size: 30px;
    line-height: 1.1;
    font-weight: 600;
    color: var(--ink);
  }
  .date-month {
    font-size: 13px;
    font-weight: 600;
    color: var(--muted);
    text-transform: uppercase;
  }
  .date-info strong {
    font-size: 16px;
    color: var(--ink);
  }
  .date-meta {
    font-size: 13px;
    color: var(--muted);
    margin-top: 4px;
  }

  /* 7-Kolom Grid View */
  .grid-container {
    background: var(--surface);
    border: 1px solid var(--line);
    border-radius: var(--radius-md);
    padding: 16px;
    margin-bottom: 24px;
    overflow-x: auto;
  }
  .calendar-grid {
    display: grid;
    grid-template-columns: repeat(7, minmax(44px, 1fr));
    gap: 6px;
    min-width: 320px;
  }
  .grid-day-header {
    text-align: center;
    font-size: 12px;
    font-weight: 700;
    color: var(--muted);
    padding: 8px 0;
    text-transform: uppercase;
  }
  .grid-cell {
    aspect-ratio: 1 / 1;
    min-height: 52px;
    border: 1px solid var(--line);
    border-radius: var(--radius-sm);
    padding: 6px;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    text-decoration: none;
    color: var(--ink);
    position: relative;
    transition: background 0.15s, border-color 0.15s;
  }
  .grid-cell:hover {
    background: var(--fill);
    border-color: var(--forest);
  }
  .grid-cell.selected {
    border: 2px solid var(--forest);
    background: #edf7f2;
  }
  .grid-cell.empty {
    border: none;
    background: transparent;
    pointer-events: none;
  }
  .grid-cell-num {
    font-weight: 700;
    font-size: 14px;
  }
  .grid-cell-indicator {
    font-size: 10px;
    font-weight: 700;
    padding: 2px 4px;
    border-radius: 3px;
    text-align: center;
    line-height: 1.1;
  }
  .grid-cell-indicator.eligible { background: #eaf4ee; color: var(--forest); }
  .grid-cell-indicator.ineligible { background: #fdf0f0; color: var(--wine); }
  .grid-cell-indicator.unknown { background: #fdf5e8; color: var(--ochre); }

  /* Detail Panel (Desktop) */
  .detail-panel {
    background: #fafcf9;
    border: 1px solid var(--line);
    border-radius: var(--radius-md);
    padding: 24px;
    position: sticky;
    top: 80px;
  }
  .gate-list {
    list-style: none;
    padding: 0;
    margin: 16px 0;
  }
  .gate-item {
    padding: 12px 0;
    border-top: 1px solid var(--line);
  }
  .gate-title {
    display: flex;
    align-items: flex-start;
    gap: 8px;
    font-weight: 600;
    font-size: 14px;
  }
  .gate-num {
    width: 22px;
    height: 22px;
    flex-shrink: 0;
    border-radius: 50%;
    background: var(--fill);
    color: var(--forest);
    border: 1px solid #708f7b;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 12px;
    font-weight: 700;
  }
  .gate-status {
    font-size: 13px;
    font-weight: 700;
    margin-top: 4px;
    margin-left: 30px;
  }
  .gate-status.pass { color: var(--forest); }
  .gate-status.fail { color: var(--wine); }
  .gate-desc {
    font-size: 13px;
    color: var(--muted);
    margin: 2px 0 0 30px;
  }

  /* Details tag styling */
  details {
    border-top: 1px solid var(--line);
    padding: 10px 0;
  }
  summary {
    cursor: pointer;
    font-size: 14px;
    font-weight: 600;
    color: var(--forest);
  }
  details p, details table {
    font-size: 13px;
    margin-top: 8px;
  }

  /* Mobile dialog modal */
  .detail-dialog {
    border: 1px solid var(--line);
    border-radius: var(--radius-lg);
    padding: 24px;
    max-width: 520px;
    width: calc(100vw - 32px);
    max-height: 90vh;
    overflow-y: auto;
    color: var(--ink);
    background: var(--surface);
  }
  .detail-dialog::backdrop {
    background: rgba(21, 42, 36, 0.6);
  }
  .dialog-close-btn {
    display: block;
    margin-left: auto;
    margin-bottom: 12px;
  }
  .mobile-only { display: none; }
  @media (max-width: 767px) {
    .mobile-only { display: block; }
    .desktop-only { display: none; }
    .date-card {
      grid-template-columns: 54px minmax(0, 1fr);
      gap: 12px;
    }
    .date-card .btn {
      grid-column: 2;
      justify-self: start;
    }
  }
</style>

<div class="calendar-page-top">
  <div>
    <div class="kicker">Kalender Pribadi &middot; <?= htmlspecialchars($dto['member_profile']['name'] ?? '') ?></div>
    <h1><?= $isBisnis ? 'Buka Bisnis' : 'Beramal' ?></h1>
    <p class="muted">
      <?= htmlspecialchars($dto['month_label'] ?? '') ?> &middot; Akses bulan: <?= htmlspecialchars($horizonRange) ?>, berdasarkan WIB.
    </p>
  </div>
  <a href="/panduan-pdf?mode=<?= urlencode($mode) ?>&bulan=<?= urlencode($month) ?>" class="btn">
    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><polyline points="7 10 12 15 17 10"></polyline><line x1="12" y1="15" x2="12" y2="3"></line></svg>
    <span>Panduan PDF bulan ini</span>
  </a>
</div>

<!-- Mode Switcher -->
<?php if (!empty($dto['has_bisnis']) && !empty($dto['has_beramal'])): ?>
  <div class="mode-switch" role="tablist" aria-label="Mode Kalender">
    <a href="/kalender?mode=beramal&bulan=<?= urlencode($month) ?>" class="mode-btn <?= $mode === 'beramal' ? 'active' : '' ?>" role="tab" aria-selected="<?= $mode === 'beramal' ? 'true' : 'false' ?>">
      Beramal
    </a>
    <a href="/kalender?mode=bisnis&bulan=<?= urlencode($month) ?>" class="mode-btn <?= $mode === 'bisnis' ? 'active' : '' ?>" role="tab" aria-selected="<?= $mode === 'bisnis' ? 'true' : 'false' ?>">
      Buka Bisnis
    </a>
  </div>
<?php endif; ?>

<!-- Month Tabs & View Switcher -->
<div class="control-cluster">
  <div class="month-tabs" role="navigation" aria-label="Pilihan Bulan">
    <?php foreach ($allowedMonths as $tab): ?>
      <a href="/kalender?mode=<?= urlencode($mode) ?>&bulan=<?= urlencode($tab['key']) ?>&view=<?= urlencode($viewMode) ?>&tampilan=<?= urlencode($tampilan) ?>" class="month-tab <?= $tab['is_current'] ? 'active' : '' ?>">
        <?= htmlspecialchars($tab['label']) ?>
      </a>
    <?php endforeach; ?>
  </div>

  <div class="view-toggle" role="group" aria-label="Pilihan Tampilan">
    <a href="/kalender?mode=<?= urlencode($mode) ?>&bulan=<?= urlencode($month) ?>&view=list&tampilan=<?= urlencode($tampilan) ?>" class="view-btn <?= $viewMode === 'list' ? 'active' : '' ?>">
      Daftar
    </a>
    <a href="/kalender?mode=<?= urlencode($mode) ?>&bulan=<?= urlencode($month) ?>&view=grid&tampilan=<?= urlencode($tampilan) ?>" class="view-btn <?= $viewMode === 'grid' ? 'active' : '' ?>">
      Kalender
    </a>
  </div>
</div>

<!-- State Warning Banners -->
<?php if (!empty($dto['is_unverified'])): ?>
  <div class="notice-box" role="alert">
    <strong>Profil belum selesai diverifikasi</strong>
    <p style="margin: 4px 0 0;">
      Profil Anda belum selesai diverifikasi oleh analis. Seluruh tanggal saat ini berstatus belum dapat dinilai (UNKNOWN) dan tidak boleh diartikan sebagai tanggal baik atau gagal.
    </p>
  </div>
<?php elseif (!empty($dto['zero_eligible'])): ?>
  <div class="notice-box" role="status">
    <strong>Belum ada tanggal yang memenuhi seluruh syarat</strong>
    <p style="margin: 4px 0 8px;">
      Bulan ini tidak memiliki tanggal yang memenuhi 4 syarat buka bisnis Anda. Aturan Anda tetap diterapkan secara objektif.
    </p>
    <?php if ($tampilan !== 'semua'): ?>
      <a href="/kalender?mode=<?= urlencode($mode) ?>&bulan=<?= urlencode($month) ?>&view=<?= urlencode($viewMode) ?>&tampilan=semua" class="btn" style="min-height: 38px; font-size: 13px;">
        Lihat semua tanggal (termasuk yang tidak memenuhi)
      </a>
    <?php endif; ?>
  </div>
<?php elseif (!empty($dto['zero_plus_unknown'])): ?>
  <div class="notice-box" role="status">
    <strong>Hasil bulan ini belum lengkap</strong>
    <p style="margin: 4px 0 0;">
      Belum ditemukan tanggal yang memenuhi syarat, dan terdapat <?= (int)$dto['summary']['unknown'] ?> tanggal yang belum dapat dinilai. Jangan menyimpulkan seluruh tanggal gagal.
    </p>
  </div>
<?php endif; ?>

<!-- Summary Bar -->
<div class="summary-bar" aria-label="Ringkasan Hasil">
  <?php if ($isBisnis): ?>
    <div class="summary-item">
      <strong><?= (int)$dto['summary']['eligible'] ?></strong>
      <span>memenuhi</span>
    </div>
    <div class="summary-item">
      <strong><?= (int)$dto['summary']['ineligible'] ?></strong>
      <span>tidak memenuhi</span>
    </div>
    <div class="summary-item">
      <strong><?= (int)$dto['summary']['unknown'] ?></strong>
      <span>belum dapat dinilai</span>
    </div>
  <?php else: ?>
    <div class="summary-item">
      <strong><?= (int)$dto['summary']['total'] ?></strong>
      <span>hari dievaluasi</span>
    </div>
  <?php endif; ?>
</div>

<!-- Main Calendar Layout -->
<div class="calendar-layout">
  <div>
    <?php if ($isBisnis && empty($dto['zero_eligible'])): ?>
      <div style="display: flex; justify-content: space-between; align-items: baseline; margin-bottom: 14px;">
        <p style="margin: 0; font-weight: 600;">
          <?= $tampilan === 'semua' ? 'Menampilkan seluruh tanggal' : 'Tanggal yang memenuhi 4 syarat' ?>
        </p>
        <?php if ($tampilan === 'semua'): ?>
          <a href="/kalender?mode=<?= urlencode($mode) ?>&bulan=<?= urlencode($month) ?>&view=<?= urlencode($viewMode) ?>&tampilan=hasil" style="font-size: 13px;">
            Hanya tanggal yang memenuhi
          </a>
        <?php else: ?>
          <a href="/kalender?mode=<?= urlencode($mode) ?>&bulan=<?= urlencode($month) ?>&view=<?= urlencode($viewMode) ?>&tampilan=semua" style="font-size: 13px;">
            Lihat semua tanggal
          </a>
        <?php endif; ?>
      </div>
    <?php endif; ?>

    <!-- VIEW 1: LIST VIEW -->
    <?php if ($viewMode === 'list'): ?>
      <?php if (empty($displayedDays)): ?>
        <div class="card" style="text-align: center; padding: 36px 20px;">
          <p class="muted">Tidak ada tanggal yang cocok dengan kriteria tampilan saat ini.</p>
          <a href="/kalender?mode=<?= urlencode($mode) ?>&bulan=<?= urlencode($month) ?>&view=list&tampilan=semua" class="btn">
            Tampilkan Semua Tanggal
          </a>
        </div>
      <?php else: ?>
        <ul class="date-list">
          <?php foreach ($displayedDays as $day): ?>
            <?php 
              $isSelected = ($selectedDay && $selectedDay['calendar_date'] === $day['calendar_date']);
              $badgeClass = match ($day['status_class']) {
                  'eligible', 'sangat_baik', 'baik' => 'badge-eligible',
                  'ineligible', 'buruk' => 'badge-ineligible',
                  default => 'badge-unknown',
              };
            ?>
            <li class="date-card <?= $isSelected ? 'selected' : '' ?>">
              <div class="date-badge-box">
                <div class="date-num"><?= htmlspecialchars($day['day_number']) ?></div>
                <div class="date-month"><?= htmlspecialchars($day['month_short']) ?></div>
              </div>
              <div class="date-info">
                <strong><?= htmlspecialchars($day['day_name_id']) ?>, <?= htmlspecialchars($day['day_number']) ?> <?= htmlspecialchars($day['month_full']) ?></strong>
                <div style="margin-top: 6px;">
                  <span class="badge <?= $badgeClass ?>"><?= htmlspecialchars($day['status_label']) ?></span>
                  <?php if (!empty($day['tier_label'])): ?>
                    <span class="badge badge-tier" style="margin-left: 6px;">Tingkat pendukung: <?= htmlspecialchars($day['tier_label']) ?></span>
                  <?php endif; ?>
                </div>
                <div class="date-meta">
                  Cabang: <?= htmlspecialchars($day['day_pillar']) ?> &middot; <?= htmlspecialchars($day['wib_interval_label']) ?>
                </div>
              </div>
              <div>
                <a href="/kalender?mode=<?= urlencode($mode) ?>&bulan=<?= urlencode($month) ?>&tanggal=<?= urlencode($day['calendar_date']) ?>&view=list&tampilan=<?= urlencode($tampilan) ?>" class="btn open-detail-link" data-date="<?= htmlspecialchars($day['calendar_date']) ?>" style="min-height: 40px; font-size: 13px;">
                  Lihat alasan
                </a>
              </div>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>

    <!-- VIEW 2: 7-COLUMN GRID VIEW -->
    <?php else: ?>
      <div class="grid-container">
        <div class="calendar-grid">
          <div class="grid-day-header">Sen</div>
          <div class="grid-day-header">Sel</div>
          <div class="grid-day-header">Rab</div>
          <div class="grid-day-header">Kam</div>
          <div class="grid-day-header">Jum</div>
          <div class="grid-day-header">Sab</div>
          <div class="grid-day-header">Min</div>

          <?php
            // Hitung offset hari pertama (Senin = 1, Minggu = 7)
            $firstDateStr = $days[0]['calendar_date'] ?? "{$month}-01";
            $firstDayOfWeek = (int)(new DateTimeImmutable($firstDateStr))->format('N'); // 1 (Senin) .. 7 (Minggu)
            for ($i = 1; $i < $firstDayOfWeek; $i++) {
                echo '<div class="grid-cell empty"></div>';
            }

            foreach ($days as $day) {
                $isSelected = ($selectedDay && $selectedDay['calendar_date'] === $day['calendar_date']);
                $indClass = match ($day['status_class']) {
                    'eligible', 'sangat_baik', 'baik' => 'eligible',
                    'ineligible', 'buruk' => 'ineligible',
                    default => 'unknown',
                };
                $indText = match ($day['status_class']) {
                    'eligible' => 'Memenuhi',
                    'ineligible' => 'Tidak',
                    'sangat_baik' => 'S.Baik',
                    'baik' => 'Baik',
                    'normal' => 'Normal',
                    'buruk' => 'Buruk',
                    default => '?',
                };
                ?>
                <a href="/kalender?mode=<?= urlencode($mode) ?>&bulan=<?= urlencode($month) ?>&tanggal=<?= urlencode($day['calendar_date']) ?>&view=grid&tampilan=<?= urlencode($tampilan) ?>" class="grid-cell <?= $isSelected ? 'selected' : '' ?> open-detail-link" data-date="<?= htmlspecialchars($day['calendar_date']) ?>">
                  <span class="grid-cell-num"><?= htmlspecialchars($day['day_number']) ?></span>
                  <span class="grid-cell-indicator <?= $indClass ?>"><?= $indText ?></span>
                </a>
                <?php
            }
          ?>
        </div>
      </div>
    <?php endif; ?>
  </div>

  <!-- DETAIL PANEL (DESKTOP) -->
  <aside class="detail-panel desktop-only" id="date-detail" aria-labelledby="detail-title" tabindex="-1">
    <?php if ($selectedDay): ?>
      <?php 
        $badgeClass = match ($selectedDay['status_class']) {
            'eligible', 'sangat_baik', 'baik' => 'badge-eligible',
            'ineligible', 'buruk' => 'badge-ineligible',
            default => 'badge-unknown',
        };
      ?>
      <div class="kicker">Rincian Tanggal</div>
      <h3 id="detail-title" style="margin-bottom: 4px;">
        <?= htmlspecialchars($selectedDay['day_number']) ?> <?= htmlspecialchars($selectedDay['month_full']) ?> <?= htmlspecialchars($selectedDay['year']) ?>
      </h3>
      <p style="font-size: 13px; color: var(--muted); margin-bottom: 16px;">
        Tanggal kalender China &middot; Asia/Shanghai<br>
        <?= htmlspecialchars($selectedDay['wib_interval_label']) ?><br>
        <small>Akhir interval tidak termasuk.</small>
      </p>

      <div style="margin-bottom: 12px;">
        <span class="badge <?= $badgeClass ?>" style="font-size: 15px; padding: 6px 12px;">
          <?= htmlspecialchars($selectedDay['status_label']) ?>
        </span>
      </div>

      <?php if (!empty($selectedDay['tier_label'])): ?>
        <div style="margin-bottom: 14px;">
          <span class="badge badge-tier">
            Tingkat pendukung: <?= htmlspecialchars($selectedDay['tier_label']) ?>
          </span>
          <small style="display: block; color: var(--muted); margin-top: 4px;">
            Sinyal pendukung astrologi. Tier ini tidak menambah atau membatalkan 4 gate.
          </small>
        </div>
      <?php endif; ?>

      <!-- 4 GATES CHECKLIST -->
      <?php if ($isBisnis): ?>
        <p style="font-weight: 700; font-size: 14px; margin-top: 20px; margin-bottom: 8px;">
          Pemeriksaan 4 Syarat Buka Bisnis:
        </p>
        <ol class="gate-list">
          <?php foreach ($selectedDay['checklist'] as $gateNum => $gate): ?>
            <li class="gate-item">
              <div class="gate-title">
                <span class="gate-num"><?= $gateNum ?></span>
                <span><?= htmlspecialchars($gate['title']) ?></span>
              </div>
              <div class="gate-status <?= $gate['pass'] ? 'pass' : 'fail' ?>">
                <?= $gate['pass'] ? '✓ Terpenuhi' : '✗ Tidak Terpenuhi' ?>
              </div>
              <div class="gate-desc">
                <?= htmlspecialchars($gate['detail']) ?>
              </div>
            </li>
          <?php endforeach; ?>
        </ol>
      <?php endif; ?>

      <!-- BASIS PERHITUNGAN DISCLOSURE -->
      <details>
        <summary>Basis perhitungan</summary>
        <table style="width: 100%; border-collapse: collapse; margin-top: 8px;">
          <tr>
            <td style="color: var(--muted); padding: 4px 0;">Pilar Hari</td>
            <td><strong><?= htmlspecialchars($selectedDay['day_pillar']) ?></strong></td>
          </tr>
          <tr>
            <td style="color: var(--muted); padding: 4px 0;">Officer Harian (Jian Chu)</td>
            <td><strong><?= htmlspecialchars($selectedDay['officer_code']) ?></strong></td>
          </tr>
          <tr>
            <td style="color: var(--muted); padding: 4px 0;">Jalur Tongshu</td>
            <td><strong><?= $selectedDay['path'] === 'yellow' ? 'Jalur Kuning (Yellow Path)' : 'Jalur Hitam' ?></strong></td>
          </tr>
          <tr>
            <td style="color: var(--muted); padding: 4px 0;">Day Deity</td>
            <td><strong><?= htmlspecialchars($selectedDay['deity_name']) ?></strong></td>
          </tr>
        </table>
      </details>

      <details>
        <summary>Penilaian umum (aturan berbeda)</summary>
        <p style="margin: 8px 0;">
          Status umum hari ini: <strong><?= htmlspecialchars($selectedDay['general_status']) ?></strong>.
          <br><small class="muted">Penilaian umum dihitung mandiri dan tidak mengubah kelayakan 4 gate bisnis.</small>
        </p>
      </details>

      <p style="font-size: 12px; color: var(--muted); margin-top: 20px; border-top: 1px solid var(--line); padding-top: 12px;">
        Panduan mengikuti aturan tradisional yang dipilih untuk profil Anda. Ini bukan jaminan hasil bisnis. Penilaian tidak mencakup pemilihan jam pembukaan.
      </p>
    <?php else: ?>
      <div style="text-align: center; padding: 40px 10px; color: var(--muted);">
        <p>Pilih salah satu tanggal untuk melihat rincian 4 syarat kelayakan.</p>
      </div>
    <?php endif; ?>
  </aside>
</div>

<!-- MOBILE DETAIL DIALOG -->
<dialog class="detail-dialog" id="detail-dialog" aria-labelledby="modal-detail-title">
  <button type="button" class="btn dialog-close-btn" id="close-dialog" aria-label="Tutup rincian">Tutup &times;</button>
  <div id="dialog-content">
    <?php if ($selectedDay): ?>
      <div class="kicker">Rincian Tanggal</div>
      <h3 id="modal-detail-title" style="margin-bottom: 4px;">
        <?= htmlspecialchars($selectedDay['day_number']) ?> <?= htmlspecialchars($selectedDay['month_full']) ?> <?= htmlspecialchars($selectedDay['year']) ?>
      </h3>
      <p style="font-size: 13px; color: var(--muted); margin-bottom: 16px;">
        Tanggal kalender China &middot; Asia/Shanghai<br>
        <?= htmlspecialchars($selectedDay['wib_interval_label']) ?><br>
        <small>Akhir interval tidak termasuk.</small>
      </p>

      <div style="margin-bottom: 12px;">
        <span class="badge <?= $badgeClass ?>" style="font-size: 15px; padding: 6px 12px;">
          <?= htmlspecialchars($selectedDay['status_label']) ?>
        </span>
      </div>

      <?php if (!empty($selectedDay['tier_label'])): ?>
        <div style="margin-bottom: 14px;">
          <span class="badge badge-tier">
            Tingkat pendukung: <?= htmlspecialchars($selectedDay['tier_label']) ?>
          </span>
        </div>
      <?php endif; ?>

      <?php if ($isBisnis): ?>
        <p style="font-weight: 700; font-size: 14px; margin-top: 20px; margin-bottom: 8px;">
          Pemeriksaan 4 Syarat Buka Bisnis:
        </p>
        <ol class="gate-list">
          <?php foreach ($selectedDay['checklist'] as $gateNum => $gate): ?>
            <li class="gate-item">
              <div class="gate-title">
                <span class="gate-num"><?= $gateNum ?></span>
                <span><?= htmlspecialchars($gate['title']) ?></span>
              </div>
              <div class="gate-status <?= $gate['pass'] ? 'pass' : 'fail' ?>">
                <?= $gate['pass'] ? '✓ Terpenuhi' : '✗ Tidak Terpenuhi' ?>
              </div>
              <div class="gate-desc">
                <?= htmlspecialchars($gate['detail']) ?>
              </div>
            </li>
          <?php endforeach; ?>
        </ol>
      <?php endif; ?>

      <p style="font-size: 12px; color: var(--muted); margin-top: 20px; border-top: 1px solid var(--line); padding-top: 12px;">
        Panduan mengikuti aturan tradisional yang dipilih untuk profil Anda. Ini bukan jaminan hasil bisnis.
      </p>
    <?php endif; ?>
  </div>
</dialog>

<script>
  (function() {
    const dialog = document.getElementById('detail-dialog');
    const closeBtn = document.getElementById('close-dialog');
    if (closeBtn && dialog) {
      closeBtn.addEventListener('click', () => dialog.close());
    }

    // Auto-buka modal di mobile jika ada query tanggal
    const urlParams = new URLSearchParams(window.location.search);
    if (urlParams.has('tanggal') && window.innerWidth < 768 && dialog) {
      dialog.showModal();
    }
  })();
</script>
