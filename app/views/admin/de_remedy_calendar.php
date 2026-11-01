<?php
$escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
$formatDate = static function (string $value): string {
    $months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    $date = new DateTimeImmutable($value);
    return $date->format('j') . ' ' . $months[(int)$date->format('n') - 1] . ' ' . $date->format('Y');
};
$weekdays = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
?>
<style>
  .de-heading { display:flex; justify-content:space-between; align-items:center; gap:20px; margin-bottom:24px; }
  .de-heading h1 { margin-bottom:6px; font-size:1.7rem; }
  .de-muted { color:var(--text-muted); }
  .de-search { display:grid; grid-template-columns:1fr 1fr auto; gap:20px; align-items:end; }
  .de-search .field { margin:0; }
  .de-search .de-client-field { grid-column:1 / -1; }
  .de-client-name { margin-bottom:8px; font-weight:600; }
  .de-results-head > div { min-width:0; flex:1; }
  .de-results-head .btn { flex-shrink:0; }
  .de-charity-note { margin-bottom:16px; padding:12px 0; border-bottom:1px solid var(--border); }
  .de-search select, .de-search input { min-height:44px; font-size:16px; }
  .de-search-note { margin-top:12px; font-size:.88rem; }
  .de-results-head { display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:16px; margin-bottom:12px; }
  .de-results-head h2 { margin:0 0 4px; font-size:1.25rem; }
  .de-counts { display:flex; flex-wrap:wrap; gap:8px 20px; padding:14px 0; border-top:1px solid var(--border); border-bottom:1px solid var(--border); }
  .de-table-scroll { overflow-x:auto; }
  .de-table { width:100%; border-collapse:collapse; font-size:.9rem; }
  .de-table th, .de-table td { padding:14px 12px; text-align:left; border-bottom:1px solid var(--border); vertical-align:top; }
  .de-table th { color:var(--text-muted); font-weight:600; }
  .de-table td:first-child { min-width:118px; }
  .de-table td:nth-child(3) { max-width:230px; }
  .de-table small { display:block; margin-top:4px; color:var(--text-muted); }
  .de-score { display:inline-block; font-weight:700; white-space:nowrap; }
  .de-score-good { color:var(--green); }
  .de-score-bad { color:var(--red); }
  .de-score-unknown { color:var(--gold); }
  .de-legend { margin-top:16px; font-size:.85rem; }
  .de-empty { padding:28px 0; }
  @media (max-width:640px) {
    .de-heading { align-items:flex-start; }
    .de-search { grid-template-columns:1fr; gap:16px; }
    .de-results-head .btn { width:100%; }
    .de-table { min-width:650px; }
    .de-results.card { padding:16px; }
  }
  @media print {
    @page { size:A4 portrait; margin:14mm 12mm 18mm; }
    .print-site-footer { bottom:-10mm; }
    .de-no-print { display:none !important; }
    .de-heading { margin-bottom:5mm; }
    .de-heading h1 { font-size:19pt; }
    .de-results.card { padding:0; border:0; margin:0; }
    .de-table-scroll { overflow:visible; }
    .de-table { min-width:0; width:100%; font-size:9pt; }
    .de-table thead { display:table-header-group; }
    .de-table tr { break-inside:avoid; }
    .de-table th, .de-table td { padding:3mm 2mm; border-color:#bbb; }
    .de-table td:first-child { min-width:0; width:24mm; }
    .de-muted, .de-table th, .de-table small, .de-score { color:#222 !important; }
    .de-counts { border-color:#bbb; font-size:10pt; padding:3mm 0; }
    .de-results-head { break-after:avoid; }
    .de-results-head h2 { font-size:13pt; }
    .de-warning { color:#111; border:1px solid #777; background:white; }
  }
</style>

<div class="de-heading">
  <div>
    <h1>Hari DE untuk Amal &amp; Doa</h1>
    <p class="de-muted">Tanggal dengan shio yang sama dengan DE, dicocokkan dengan Tongshu berdoa.</p>
  </div>
</div>

<section class="card de-no-print" aria-label="Pencarian hari DE">
  <?php if ($error !== null): ?><div class="alert alert-error" role="alert"><?= $escape($error) ?></div><?php endif; ?>
  <form method="GET" action="/admin/hari-de">
    <div class="de-search">
      <div class="field de-client-field">
        <label for="de-client-name">Nama klien</label>
        <input id="de-client-name" name="client_name" type="text" maxlength="120" value="<?= $escape($clientName) ?>" placeholder="Nama yang akan tercetak" data-de-client-name>
      </div>
      <div class="field">
        <label for="de-branch">Shio DE</label>
        <select name="branch" id="de-branch" required>
          <option value="">Pilih shio DE</option>
          <?php foreach ($branches as $branch): ?>
            <option value="<?= $escape($branch['hanzi']) ?>" <?= $selectedBranch === $branch['hanzi'] ? 'selected' : '' ?>><?= $escape($branch['animal'] . ' · ' . $branch['reading'] . ' ' . $branch['hanzi']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="field">
        <label for="de-start">Tanggal mulai</label>
        <input id="de-start" name="start" type="date" min="1900-01-01" max="9998-12-31" value="<?= $escape($startDate) ?>" required>
      </div>
      <button type="submit" class="btn btn-primary">Cari 6 bulan</button>
    </div>
    <p class="de-muted de-search-note">Contoh: DE Babi mencari semua hari Babi dalam 6 bulan sejak tanggal mulai.</p>
  </form>
</section>

<?php if ($report !== null): ?>
  <section class="card de-results" aria-labelledby="de-results-title">
    <div class="de-results-head">
      <div>
        <p class="de-client-name" data-de-client-line <?= $clientName === '' ? 'hidden' : '' ?>>Nama klien: <span data-de-client-print><?= $escape($clientName) ?></span></p>
        <h2 id="de-results-title">DE <?= $escape($report['branch']['animal'] . ' · ' . $report['branch']['hanzi']) ?></h2>
        <p class="de-muted"><?= $escape($formatDate($report['start']) . ' – ' . $formatDate($report['end'])) ?></p>
      </div>
      <?php if ($report['rows'] !== []): ?>
        <button class="btn de-no-print" type="button" data-print-page>Cetak / Simpan PDF</button>
      <?php endif; ?>
    </div>
    <p class="de-charity-note">Tongshu tidak mengatur hari baik/buruk untuk bederma, hanya hari baik/buruk untuk berdoa.</p>
    <?php if ($report['missing_months'] !== []): ?>
      <div class="alert alert-warning de-warning" role="status">
        <strong>Hasil belum lengkap.</strong> Data Tongshu belum tersedia atau tidak dapat dibaca untuk bulan <?= $escape(implode(', ', $report['missing_months'])) ?>. Lengkapi data kalender atau pilih tanggal mulai lain.
      </div>
    <?php endif; ?>
    <div class="de-counts" aria-label="Ringkasan hasil">
      <span><strong><?= count($report['rows']) ?></strong> tanggal cocok</span>
      <span><strong><?= $report['counts']['good'] ?></strong> baik (++)</span>
      <span><strong><?= $report['counts']['bad'] ?></strong> jelek (−)</span>
      <span><strong><?= $report['counts']['normal'] ?></strong> normal</span>
      <?php if ($report['counts']['unknown'] > 0): ?><span><strong><?= $report['counts']['unknown'] ?></strong> belum dinilai</span><?php endif; ?>
    </div>
    <?php if ($report['rows'] === []): ?>
      <p class="de-empty">Belum ada tanggal yang dapat ditampilkan. Periksa ketersediaan data atau ubah tanggal mulai.</p>
    <?php else: ?>
      <div class="de-table-scroll" role="region" aria-label="Tanggal hari DE" tabindex="0">
        <table class="de-table">
          <thead><tr><th scope="col">Tanggal</th><th scope="col">Hasil</th><th scope="col">Pilar hari / shio</th><th scope="col">Day Officer</th><th scope="col">Tongshu berdoa</th></tr></thead>
          <tbody>
            <?php foreach ($report['rows'] as $row): ?>
              <tr>
                <td><strong><?= $escape($formatDate($row['date'])) ?></strong><small><?= $weekdays[(int)(new DateTimeImmutable($row['date']))->format('w')] ?></small></td>
                <td><span class="de-score de-score-<?= $escape($row['status']) ?>"><?= $escape($row['symbol']) ?></span></td>
                <td><?= $escape($row['pillar']) ?></td>
                <td><?= $escape($row['officer']) ?><small><?= $escape($row['officer_hanzi']) ?></small></td>
                <td><strong><?= $escape($row['label']) ?></strong><small><?= $escape($row['reason']) ?></small></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
    <p class="de-muted de-legend">++ = berdoa dianjurkan · − = berdoa dilarang · Normal = berdoa tidak tercantum di Yi/Ji. Day Officer ditampilkan sebagai informasi; nilai mengikuti Yi/Ji berdoa.</p>
  </section>
<?php elseif ($error === null): ?>
  <p class="de-muted de-no-print">Pilih shio DE untuk melihat tanggal amal dan doa selama 6 bulan.</p>
<?php endif; ?>
