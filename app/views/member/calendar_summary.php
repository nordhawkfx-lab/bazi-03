<?php
$mode = $dto['mode'] ?? 'beramal';
$modeLabel = $mode === 'bisnis' ? 'Bekerja / Buka Bisnis' : 'Beramal';
$month = $dto['month'] ?? '';
?>

<article class="summary-report">
  <header class="summary-report-header">
    <div><p class="page-kicker">Ringkasan personal · <?= htmlspecialchars($dto['member_profile']['name'] ?? '') ?></p><h1>Hari baik.<br><?= htmlspecialchars($modeLabel) ?>.</h1></div>
    <div class="page-context"><strong>Periode 3 bulan</strong><?= htmlspecialchars($periodLabel ?? $dto['month_label'] ?? '') ?><br>Asia/Jakarta · WIB</div>
  </header>

  <div class="page-actions no-print" style="margin-bottom:32px">
    <button class="btn primary" type="button" data-print-page>Cetak / Simpan PDF</button>
    <a class="btn" href="/kalender/ringkasan?mode=<?= urlencode($mode) ?>&amp;format=json">Unduh JSON 3 bulan</a>
    <a class="btn" href="/kalender?mode=<?= urlencode($mode) ?>&amp;bulan=<?= urlencode($month) ?>">Kembali ke kalender</a>
  </div>

  <div class="info-box"><strong><?= count($recommendedDays) ?> hari direkomendasikan dalam 3 bulan</strong><p><?= $mode === 'bisnis' ? 'Tanggal di bawah telah lolos seluruh 4 syarat bekerja atau membuka bisnis untuk profil ini.' : 'Tanggal di bawah berstatus Sangat Baik atau Baik untuk konteks beramal.' ?></p></div>

  <?php if (empty($recommendedDays)): ?>
    <p class="summary-all-empty">Belum ada tanggal yang memenuhi kriteria selama periode ini. Ketiga bulan tetap ditampilkan agar hasilnya transparan.</p>
  <?php endif; ?>

  <div class="summary-months">
    <?php foreach ($recommendedByMonth as $monthGroup): ?>
      <section class="summary-month" aria-labelledby="summary-<?= htmlspecialchars($monthGroup['month']) ?>">
        <header class="summary-month-header">
          <h2 id="summary-<?= htmlspecialchars($monthGroup['month']) ?>"><?= htmlspecialchars($monthGroup['month_label']) ?></h2>
          <span><?= count($monthGroup['days']) ?> hari</span>
        </header>
        <?php if (empty($monthGroup['days'])): ?>
          <p class="summary-month-empty">Tidak ada tanggal yang memenuhi seluruh kriteria pada bulan ini.</p>
        <?php else: ?>
          <ol class="summary-days">
            <?php foreach ($monthGroup['days'] as $day): ?>
              <li class="summary-day">
                <time datetime="<?= htmlspecialchars($day['calendar_date']) ?>"><?= htmlspecialchars($day['day_number']) ?> <?= htmlspecialchars($day['month_short']) ?></time>
                <div><strong><?= htmlspecialchars($day['day_name_id']) ?> · <?= htmlspecialchars($day['status_label']) ?></strong><p>Pilar <?= htmlspecialchars($day['day_pillar']) ?> · <?= htmlspecialchars($day['wib_interval_label']) ?></p></div>
                <span class="badge"><?= htmlspecialchars($day['tier_label'] ?: $day['status_label']) ?></span>
              </li>
            <?php endforeach; ?>
          </ol>
        <?php endif; ?>
      </section>
    <?php endforeach; ?>
  </div>

  <p class="muted" style="margin-top:30px;font-size:.84rem">Ringkasan ini adalah panduan berbasis aturan tradisional berdasarkan profil Anda. Bukan jaminan hasil.</p>
</article>
