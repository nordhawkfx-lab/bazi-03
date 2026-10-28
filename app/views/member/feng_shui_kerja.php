<?php
/**
 * View Feng Shui Kerja & Lingkungan Fisik
 * Rendisi komputasi Ba Zhai Ming Gua, Yong Shen, Ji Shen, dan Bintang Penolong Gui Ren.
 */

$routeBase = $routeBase ?? '/panduan';
$isInsight = $routeBase === '/insight';
$routeLabel = $routeBase === '/dokumen'
    ? 'Dokumen'
    : ($isInsight ? 'Insight' : 'Panduan');
$dto = $dto ?? [];
$isAvailable = !empty($dto['available']);
$mingGua = $dto['ming_gua'] ?? null;
$bazhai = $dto['bazhai'] ?? null;
$yongShen = $dto['yong_shen'] ?? null;
$jiShen = $dto['ji_shen'] ?? null;
$guiRen = $dto['gui_ren'] ?? [];
$generalPractices = $dto['general_practices'] ?? [];
$profileName = trim((string)($currentMember['identity']['name'] ?? '')) ?: 'Klien';
$birthDateRaw = $currentMember['birth_profile']['date'] ?? null;
$birthDateLabel = 'Belum tercatat';
if (is_string($birthDateRaw) && preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $birthDateRaw, $birthParts)
    && checkdate((int)$birthParts[2], (int)$birthParts[3], (int)$birthParts[1])) {
    $monthNames = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    $birthDateLabel = (int)$birthParts[3] . ' ' . $monthNames[(int)$birthParts[2]] . ' ' . $birthParts[1];
}
?>

<style>
  .fs-container {
    max-width: 920px;
    margin: 0 auto;
    padding-bottom: 60px;
  }
  .fs-breadcrumb {
    font-size: 13px;
    color: var(--muted, #8b949e);
    margin-bottom: 16px;
    display: flex;
    gap: 8px;
    align-items: center;
  }
  .fs-breadcrumb a {
    color: var(--muted, #8b949e);
    text-decoration: none;
    transition: color 150ms ease;
  }
  .fs-breadcrumb a:hover {
    color: var(--gold-300, #d9bf86);
  }
  .fs-header {
    margin-bottom: 32px;
    border-bottom: 1px solid var(--line-strong, rgba(255, 255, 255, 0.12));
    padding-bottom: 24px;
  }
  .fs-kicker {
    margin: 0 0 6px 0;
    color: var(--gold-500, #c89b3c);
    font-family: var(--font-data, monospace);
    font-size: 11px;
    letter-spacing: 0.12em;
    text-transform: uppercase;
  }
  .fs-header h1 {
    font-size: clamp(28px, 4vw, 40px);
    font-weight: 600;
    line-height: 1.15;
    margin: 0 0 10px 0;
    color: var(--text, #f0f6fc);
  }
  .fs-header p {
    color: var(--muted, #8b949e);
    font-size: 15px;
    margin: 0;
    line-height: 1.5;
  }
  .fs-page-actions {
    margin: -12px 0 28px 0;
  }
  .fs-print-page-heading,
  .fs-print-guide-summary {
    display: none;
  }

  /* Identity Bar */
  .fs-identity-bar {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
    gap: 12px;
    margin-bottom: 24px;
  }
  .fs-identity-item {
    background: var(--surface, #fffefa);
    border: 1px solid var(--line-strong, rgba(255, 255, 255, 0.1));
    border-radius: 8px;
    padding: 14px 18px;
  }
  .fs-identity-item span {
    display: block;
    color: var(--muted, #8b949e);
    font-size: 11px;
    text-transform: uppercase;
    letter-spacing: 0.08em;
    margin-bottom: 4px;
  }
  .fs-identity-item strong {
    font-size: 18px;
    color: var(--text, #f0f6fc);
  }

  /* Primary Facing Card */
  .fs-hero-card {
    background: linear-gradient(135deg, #f4ead4 0%, var(--surface, #fffefa) 100%);
    border: 1px solid var(--gold-500, #c89b3c);
    border-radius: 10px;
    padding: 24px 28px;
    margin-bottom: 32px;
    display: flex;
    flex-direction: column;
    gap: 12px;
  }
  .fs-hero-badge {
    align-self: flex-start;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 4px 10px;
    background: rgba(200, 155, 60, 0.2);
    color: var(--gold-600, #9b7131);
    border: 1px solid var(--gold-500, #c89b3c);
    border-radius: 4px;
    font-size: 11px;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.08em;
  }
  .fs-hero-title {
    font-size: 26px;
    font-weight: 700;
    color: var(--text, #f0f6fc);
    margin: 0;
  }
  .fs-hero-desc {
    color: var(--muted, #596762);
    font-size: 14.5px;
    line-height: 1.6;
    margin: 0;
  }

  /* Section Styling */
  .fs-section {
    margin-bottom: 36px;
  }
  .fs-section-title {
    font-size: 20px;
    font-weight: 600;
    color: var(--text, #f0f6fc);
    margin: 0 0 6px 0;
    display: flex;
    align-items: center;
    gap: 10px;
  }
  .fs-section-subtitle {
    font-size: 13.5px;
    color: var(--muted, #8b949e);
    margin: 0 0 16px 0;
  }

  /* Arah Ba Zhai disajikan sebagai daftar terstruktur, bukan kartu berulang. */
  .fs-direction-list {
    margin: 0;
    padding: 0;
    list-style: none;
    border-top: 1px solid var(--line-strong, #c6cbc5);
  }
  .fs-direction-row {
    display: grid;
    grid-template-columns: 30px minmax(0, 1fr) minmax(104px, 145px);
    column-gap: 16px;
    align-items: start;
    padding: 18px 0;
    border-bottom: 1px solid var(--line-strong, #c6cbc5);
  }
  .fs-direction-rank {
    color: var(--muted, #596762);
    font-family: var(--font-data, monospace);
    font-size: 12px;
    line-height: 1.5;
  }
  .fs-direction-name {
    margin: 0;
    color: var(--text, #13211d);
    font-size: 16px;
    font-weight: 650;
    line-height: 1.3;
  }
  .fs-direction-purpose {
    margin: 3px 0 7px;
    color: var(--muted, #596762);
    font-size: 12px;
  }
  .fs-direction-description {
    margin: 0;
    color: var(--text, #13211d);
    font-size: 13.5px;
    line-height: 1.5;
  }
  .fs-direction-bearing {
    color: #265d50;
    font-size: 15px;
    font-weight: 650;
    line-height: 1.3;
    text-align: right;
  }
  .fs-direction-note {
    grid-column: 2 / -1;
    margin: 12px 0 0;
    padding-top: 10px;
    border-top: 1px solid var(--line-strong, #c6cbc5);
    color: #805315;
    font-size: 12.5px;
    line-height: 1.45;
  }
  .fs-direction-note strong {
    display: block;
    margin-bottom: 2px;
    font-weight: 700;
  }
  .fs-direction-note.is-primary { color: #265d50; }
  .fs-card {
    background: var(--surface, #fffefa);
    border: 1px solid var(--line-strong, rgba(255, 255, 255, 0.1));
    border-radius: 8px;
    padding: 18px 20px;
    display: flex;
    flex-direction: column;
    gap: 8px;
    position: relative;
  }
  .fs-card.fs-card-unfav {
    border-left: 4px solid var(--red, #f85149);
    opacity: 0.85;
  }

  /* List group */
  .fs-list {
    margin: 0;
    padding-left: 20px;
    color: var(--muted, #596762);
    font-size: 14px;
    line-height: 1.6;
  }
  .fs-list li {
    margin-bottom: 6px;
  }

  /* Disclaimer Box */
  .fs-disclaimer {
    background: rgba(13, 17, 23, 0.7);
    border: 1px solid var(--line-strong, rgba(255, 255, 255, 0.1));
    border-radius: 8px;
    padding: 16px 20px;
    color: var(--muted, #8b949e);
    font-size: 12.5px;
    line-height: 1.6;
    margin-top: 40px;
  }

  /* Empty State */
  .fs-empty-card {
    background: var(--surface, #fffefa);
    border: 1px dashed var(--line-strong, rgba(255, 255, 255, 0.2));
    border-radius: 12px;
    padding: 48px 24px;
    text-align: center;
    max-width: 620px;
    margin: 40px auto;
  }
  .fs-empty-badge {
    display: inline-block;
    padding: 4px 12px;
    border-radius: 20px;
    background: rgba(248, 81, 73, 0.12);
    color: #ff7b72;
    border: 1px solid rgba(248, 81, 73, 0.3);
    font-size: 12px;
    font-weight: 600;
    margin-bottom: 16px;
    text-transform: uppercase;
    letter-spacing: 0.08em;
  }
  .fs-empty-title {
    font-size: 22px;
    font-weight: 600;
    color: var(--text, #f0f6fc);
    margin: 0 0 10px 0;
  }
  .fs-empty-desc {
    color: var(--muted, #596762);
    font-size: 14.5px;
    line-height: 1.6;
    margin: 0 0 24px 0;
  }

  @media (max-width: 480px) {
    .fs-direction-row { grid-template-columns: 26px minmax(0, 1fr); column-gap: 10px; }
    .fs-direction-bearing { grid-column: 2; margin-top: 8px; text-align: left; }
    .fs-direction-note { grid-column: 2; }
    .fs-hero-card {
      padding: 20px;
    }
  }

  @media print {
    @page {
      size: A4;
      margin: 10mm;
    }
    .fs-container {
      max-width: none;
      margin: 0;
      padding: 0;
      color: #13211d;
    }
    .fs-breadcrumb,
    .fs-header,
    .fs-page-actions {
      display: none !important;
    }
    .fs-print-page {
      break-after: page;
      page-break-after: always;
    }
    .fs-print-page:last-of-type {
      break-after: auto;
      page-break-after: auto;
    }
    .fs-print-page-heading {
      display: flex;
      align-items: flex-end;
      justify-content: space-between;
      gap: 12mm;
      margin: 0 0 6mm 0;
      padding: 0 0 3mm 0;
      border-bottom: 2px solid #13211d;
    }
    .fs-print-page-heading p {
      margin: 0;
      color: #596762;
      font-size: 8pt;
      line-height: 1.35;
    }
    .fs-print-kicker {
      margin: 0 0 2mm 0 !important;
      color: #9b7131 !important;
      font-family: var(--font-data, monospace);
      font-size: 7pt !important;
      letter-spacing: .1em;
      text-transform: uppercase;
    }
    .fs-print-page-heading h2 {
      margin: 0;
      color: #13211d;
      font-size: 16pt;
      line-height: 1.08;
      letter-spacing: 0;
    }
    .fs-identity-bar {
      grid-template-columns: repeat(4, minmax(0, 1fr));
      gap: 3mm;
      margin-bottom: 5mm;
    }
    .fs-identity-item,
    .fs-card,
    .fs-hero-card,
    .fs-disclaimer {
      break-inside: avoid;
      page-break-inside: avoid;
      background: #fff !important;
      border-color: #b9b4a6 !important;
      border-radius: 0 !important;
      box-shadow: none !important;
    }
    .fs-identity-item {
      padding: 6px 7px;
    }
    .fs-identity-item span {
      font-size: 6.7pt;
      margin-bottom: 1mm;
    }
    .fs-identity-item strong {
      color: #13211d;
      font-size: 9.2pt;
      line-height: 1.2;
    }
    .fs-hero-card {
      gap: 2mm;
      margin-bottom: 5mm;
      padding: 8px 10px;
    }
    .fs-hero-badge {
      border-radius: 0;
      padding: 2px 6px;
      font-size: 6.8pt;
    }
    .fs-hero-title {
      color: #13211d;
      font-size: 14pt;
      line-height: 1.1;
    }
    .fs-hero-desc,
    .fs-direction-description,
    .fs-direction-note,
    .fs-section-subtitle,
    .fs-disclaimer {
      color: #35413d !important;
      font-size: 8pt !important;
      line-height: 1.35 !important;
    }
    .fs-section {
      margin-bottom: 5mm;
    }
    .fs-section-title {
      color: #13211d;
      font-size: 11.5pt;
      margin-bottom: 1mm;
    }
    .fs-section-subtitle {
      margin-bottom: 3mm;
    }
    .fs-workspace-grid {
      grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
      gap: 3mm !important;
      margin-bottom: 5mm !important;
    }
    .fs-direction-list { margin-bottom: 5mm; border-top-color: #b9b4a6; }
    .fs-direction-row {
      grid-template-columns: 7mm minmax(0, 1fr) 26mm;
      column-gap: 2mm;
      padding: 2.5mm 0;
      border-bottom-color: #b9b4a6;
      break-inside: avoid;
      page-break-inside: avoid;
    }
    .fs-direction-rank,
    .fs-direction-purpose { color: #35413d !important; font-size: 7pt !important; }
    .fs-direction-name,
    .fs-direction-bearing { color: #13211d !important; font-size: 9pt !important; }
    .fs-direction-bearing { grid-column: auto; text-align: right; }
    .fs-direction-note { margin-top: 1.5mm; padding-top: 1.5mm; color: #5b3c11 !important; }
    .fs-direction-note.is-primary { color: #265d50 !important; }
    .fs-card {
      gap: 1.5mm;
      padding: 7px 8px;
    }
    .fs-card.fs-card-unfav {
      border-left-width: 3px;
    }
    .fs-card p,
    .fs-card div,
    .fs-ji-panel p {
      font-size: 8pt !important;
      line-height: 1.35 !important;
    }
    .fs-list {
      margin: 0;
      padding-left: 14px;
      color: #35413d;
      font-size: 8pt;
      line-height: 1.35;
    }
    .fs-list li {
      margin-bottom: 2mm;
    }
    .fs-ji-panel {
      padding: 8px 10px !important;
      background: #fff !important;
      border-color: #b9b4a6 !important;
      border-radius: 0 !important;
    }
    .fs-ji-panel h3,
    .fs-workspace-grid h3 {
      color: #13211d !important;
      font-size: 10pt !important;
      line-height: 1.15;
    }
    .fs-print-guide-summary {
      display: block;
      margin: 0 0 5mm 0;
      padding: 8px 10px;
      border: 1px solid #b9b4a6;
      background: #fff;
    }
    .fs-print-guide-summary h3 {
      margin: 0 0 3mm 0;
      color: #13211d;
      font-size: 11pt;
      line-height: 1.15;
    }
    .fs-print-guide-summary ol {
      display: grid;
      grid-template-columns: repeat(2, minmax(0, 1fr));
      gap: 2mm 8mm;
      margin: 0;
      padding-left: 16px;
      color: #35413d;
      font-size: 8.4pt;
      line-height: 1.35;
    }
    .fs-disclaimer {
      margin-top: 5mm;
      padding: 8px 10px;
    }
  }
</style>

<div class="fs-container">
  <nav class="fs-breadcrumb" aria-label="Breadcrumb">
    <a href="<?= htmlspecialchars($routeBase) ?>"><?= htmlspecialchars($routeLabel) ?></a>
    <span>&rsaquo;</span>
    <span aria-current="page" style="color: var(--text);"><?= htmlspecialchars($section['title'] ?? 'Feng Shui Kerja & Lingkungan Fisik') ?></span>
  </nav>

  <header class="fs-header">
    <p class="fs-kicker">Tata Ruang &amp; Metafisika Fisik</p>
    <h1><?= htmlspecialchars($section['title'] ?? 'Feng Shui Kerja & Lingkungan Fisik') ?></h1>
    <p>Penyelarasan arah hadap meja kerja berdasarkan Ba Zhai Ming Gua, Yong Shen, dan Bintang Penolong Gui Ren.</p>
  </header>

  <?php if (!$isAvailable): ?>
    <!-- Empty State: Ming Gua Belum Ditetapkan -->
    <div class="fs-empty-card" role="region" aria-label="Status profil belum lengkap">
      <span class="fs-empty-badge">Konfigurasi Belum Lengkap</span>
      <h2 class="fs-empty-title"><?= htmlspecialchars($dto['empty_message'] ?? 'Ming Gua belum ditetapkan oleh admin.') ?></h2>
      <p class="fs-empty-desc">
        Profil Ming Gua (Kua) Anda belum ditentukan dalam sistem. Penentuan Ming Gua memerlukan kalibrasi manual dari analis untuk menjaga ketepatan formula tradisional Ba Zhai. Silakan hubungi admin atau konsultan DJ Nordhawk Advisory untuk melengkapi profil Anda.
      </p>
      <a href="<?= htmlspecialchars($routeBase) ?>" class="btn" style="display:inline-block; padding:8px 20px; background:var(--surface, #fffefa); color:var(--text, #13211d); border:1px solid var(--line-strong, rgba(16,43,37,0.24)); border-radius:6px; text-decoration:none;">&larr; Kembali ke <?= htmlspecialchars($routeLabel) ?></a>
    </div>
  <?php else: ?>

    <div class="page-actions no-print fs-page-actions">
      <button class="btn primary" type="button" data-print-page>Cetak / Simpan PDF</button>
    </div>

    <section class="fs-print-page fs-print-personalization" aria-label="Analisis Feng Shui Kerja">
      <header class="fs-print-page-heading">
        <div>
          <p class="fs-print-kicker">Halaman 1</p>
          <h2><?= htmlspecialchars($section['title'] ?? 'Feng Shui Kerja & Lingkungan Fisik') ?></h2>
        </div>
        <p>Nama profil: <?= htmlspecialchars($profileName) ?><br>Tanggal lahir: <?= htmlspecialchars($birthDateLabel) ?></p>
      </header>

    <!-- 1. Identitas Singkat Ming Gua -->
    <section class="fs-identity-bar" aria-label="Identitas Ming Gua">
      <div class="fs-identity-item">
        <span>Ming Gua / Kua</span>
        <strong>Kua <?= (int)($mingGua['number'] ?? 0) ?> · <?= htmlspecialchars($mingGua['trigram'] ?? '') ?> (<?= htmlspecialchars($mingGua['hanzi'] ?? '') ?>)</strong>
      </div>
      <div class="fs-identity-item">
        <span>Grup Ba Zhai</span>
        <strong><?= htmlspecialchars($mingGua['group_label'] ?? '') ?></strong>
      </div>
      <div class="fs-identity-item">
        <span>Istana Sektor Asal</span>
        <strong><?= htmlspecialchars($mingGua['palace_direction_label'] ?? '') ?></strong>
      </div>
      <div class="fs-identity-item">
        <span>Pilar Hari Natal</span>
        <strong><?= htmlspecialchars($currentMember['natal_day_pillar'] ?? '-') ?></strong>
      </div>
    </section>

    <!-- 2. Kartu Rekomendasi Arah Hadap Utama -->
    <section class="fs-hero-card" role="region" aria-label="Rekomendasi Arah Hadap Utama">
      <div class="fs-hero-badge">Rekomendasi Hadap Meja Utama</div>
      <?php if (!empty($bazhai['primary_facing_direction'])): ?>
        <h2 class="fs-hero-title">
          Menghadap <?= htmlspecialchars($bazhai['primary_facing_direction_label'] ?? '') ?>
        </h2>
        <p class="fs-hero-desc">
          Arah ini menghadirkan energi <strong>Bintang <?= htmlspecialchars($bazhai['primary_star_name'] ?? '') ?></strong>. Dipilih sebagai prioritas hadap tertinggi yang bebas dari irisan elemen pantangan Ji Shen (<?= htmlspecialchars($jiShen['element_label'] ?? '') ?>), guna mendukung kemajuan usaha dan fokus kerja harian Anda.
        </p>
      <?php else: ?>
        <h2 class="fs-hero-title" style="color: #e3b341;">
          Perhatian: Seluruh Arah Utama Beririsan dengan Ji Shen
        </h2>
        <p class="fs-hero-desc">
          Empat arah positif Ba Zhai beririsan dengan arah elemen Ji Shen (<?= htmlspecialchars($jiShen['element_label'] ?? '') ?>). Disarankan untuk memilih arah hadap sekunder yang paling minim kontak dan memaksimalkan elemen Yong Shen di meja kerja.
        </p>
      <?php endif; ?>
    </section>

    <!-- 3. Matriks Empat Arah Ba Zhai yang Mendukung -->
    <section class="fs-section" aria-labelledby="fs-favorable-title">
      <h2 class="fs-section-title" id="fs-favorable-title">Empat Arah Ba Zhai yang Mendukung</h2>
      <p class="fs-section-subtitle">Arah yang selaras dengan Ming Gua <?= (int)($mingGua['number'] ?? 0) ?> (<?= htmlspecialchars($mingGua['trigram'] ?? '') ?>), diurutkan untuk konteks kerja:</p>

      <ol class="fs-direction-list" role="list">
        <?php foreach ($bazhai['favorable'] ?? [] as $index => $fav): ?>
          <li class="fs-direction-row" role="listitem">
            <span class="fs-direction-rank" aria-hidden="true"><?= sprintf('%02d', $index + 1) ?></span>
            <div>
              <h3 class="fs-direction-name"><?= htmlspecialchars($fav['star_name']) ?> (<?= htmlspecialchars($fav['star_hanzi']) ?>)</h3>
              <p class="fs-direction-purpose"><?= htmlspecialchars($fav['purpose']) ?></p>
              <p class="fs-direction-description"><?= htmlspecialchars($fav['description']) ?></p>
            </div>
            <strong class="fs-direction-bearing"><?= htmlspecialchars($fav['direction_label']) ?></strong>
            <?php if (!empty($fav['conflicts_with_ji'])): ?>
              <p class="fs-direction-note"><strong>Konflik dengan Ji Shen</strong><?= htmlspecialchars($fav['conflict_note'] ?? '') ?></p>
            <?php elseif (($fav['direction'] ?? '') === ($bazhai['primary_facing_direction'] ?? '')): ?>
              <p class="fs-direction-note is-primary"><strong>Rekomendasi hadap utama</strong></p>
            <?php endif; ?>
          </li>
        <?php endforeach; ?>
      </ol>
    </section>

    <!-- 4. Arah Elemen Yong Shen & Bintang Penolong Gui Ren -->
    <div class="fs-workspace-grid" style="display:grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 20px; margin-bottom: 36px;">
      <!-- Yong Shen -->
      <section class="fs-card" aria-label="Arah dan Aktivasi Yong Shen">
        <h3 style="font-size:18px; margin:0 0 4px 0; color:var(--text);">Arah &amp; Aktivasi Yong Shen</h3>
        <p style="font-size:13px; color:var(--muted); margin:0 0 12px 0;">
          Elemen Penolong: <strong style="color:var(--green);"><?= htmlspecialchars($yongShen['element_label'] ?? '') ?></strong> &bull; Arah: <strong><?= htmlspecialchars($yongShen['directions_label'] ?? '') ?></strong>
        </p>
        <?php if (!empty($yongShen['sector_note'])): ?>
          <div style="font-size:12px; color:var(--muted); background:rgba(255,255,255,0.03); padding:8px 10px; border-radius:4px; margin-bottom:12px;">
            <?= htmlspecialchars($yongShen['sector_note']) ?>
          </div>
        <?php endif; ?>
        <p style="font-size:13px; font-weight:600; color:var(--text); margin:0 0 6px 0;">Saran aktivasi fisik di meja kerja:</p>
        <ul class="fs-list">
          <?php foreach ($yongShen['activations'] ?? [] as $act): ?>
            <li><?= htmlspecialchars($act) ?></li>
          <?php endforeach; ?>
        </ul>
      </section>

      <!-- Gui Ren (Bintang Penolong Batang Hari) -->
      <section class="fs-card" aria-label="Bintang Penolong Gui Ren">
        <h3 style="font-size:18px; margin:0 0 4px 0; color:var(--text);">Bintang Penolong Tian Yi Gui Ren</h3>
        <p style="font-size:13px; color:var(--muted); margin:0 0 12px 0;">
          Diturunkan dari Batang Hari Natal <strong><?= htmlspecialchars(mb_substr($currentMember['natal_day_pillar'] ?? '', 0, 1)) ?></strong>. Arah untuk relasi kerja dan bantuan penting:
        </p>
        <div style="display:flex; flex-direction:column; gap:8px; margin-bottom:12px;">
          <?php foreach ($guiRen as $gr): ?>
            <div style="padding:10px 14px; background:rgba(217,191,134,0.08); border:1px solid rgba(217,191,134,0.25); border-radius:6px; font-size:14px;">
              <strong><?= htmlspecialchars($gr['animal']) ?> (<?= htmlspecialchars($gr['branch_reading']) ?>)</strong> &mdash; Arah <span style="color:var(--gold-300); font-weight:600;"><?= htmlspecialchars($gr['direction_label']) ?></span>
            </div>
          <?php endforeach; ?>
        </div>
        <p style="font-size:12.5px; color:var(--muted); line-height:1.5; margin:0;">
          Sektor ini ideal untuk menempatkan sarana komunikasi, kartu nama klien potensial, atau berkas kerja sama tim.
        </p>
      </section>
    </div>

    <!-- 5. Panel Kurangi Dominasi Ji Shen -->
    <section class="fs-section" aria-label="Penanganan Elemen Ji Shen">
      <div class="fs-ji-panel" style="background:rgba(248,81,73,0.05); border:1px solid rgba(248,81,73,0.25); border-radius:8px; padding:20px 24px;">
        <h3 style="font-size:18px; margin:0 0 6px 0; color:var(--red, #f85149); display:flex; align-items:center; gap:8px;">
          Kurangi Dominasi Elemen Ji Shen: <?= htmlspecialchars($jiShen['element_label'] ?? '') ?>
        </h3>
        <p style="font-size:13.5px; color:var(--muted); margin:0 0 12px 0;">
          Arah terkait: <strong><?= htmlspecialchars($jiShen['directions_label'] ?? '') ?></strong>. Ini anjuran penyeimbangan agar energi meja kerja tidak didominasi unsur pantangan:
        </p>
        <ul class="fs-list">
          <?php foreach ($jiShen['reduce'] ?? [] as $red): ?>
            <li><?= htmlspecialchars($red) ?></li>
          <?php endforeach; ?>
        </ul>
      </div>
    </section>
    </section>

    <section class="fs-print-page fs-print-guide" aria-label="Guide Penataan Ruang Kerja">
      <header class="fs-print-page-heading">
        <div>
          <p class="fs-print-kicker">Halaman 2 / Guide</p>
          <h2>Guide Penataan Meja Kerja</h2>
        </div>
        <p>Gunakan halaman ini sebagai checklist saat mengatur ulang ruang kerja.</p>
      </header>

      <section class="fs-print-guide-summary" aria-label="Cara membaca hasil cetak">
        <h3>Cara Pakai Hasil Ini</h3>
        <ol>
          <li>Utamakan arah hadap meja dari halaman personalisasi. Jika tidak memungkinkan, pilih arah Ba Zhai lain yang tidak bertanda konflik.</li>
          <li>Aktifkan elemen Yong Shen lewat warna, material, objek kerja, atau sektor fisik yang paling mudah diterapkan.</li>
          <li>Gunakan arah Gui Ren untuk area komunikasi, kontak penting, proposal, atau berkas kerja sama.</li>
          <li>Kurangi dominasi Ji Shen secara praktis. Fokus pada keseimbangan ruang.</li>
        </ol>
      </section>

    <!-- 6. Checklist Praktis Meja Kerja -->
    <section class="fs-section" aria-label="Checklist Praktis Meja Kerja">
      <h2 class="fs-section-title">Checklist Praktis Penataan Ruang</h2>
      <p class="fs-section-subtitle">Prinsip universal ergonomi dan kenyamanan visual di lingkungan fisik kerja:</p>
      <div class="fs-card" style="border-left:4px solid var(--gold-300, #d9bf86);">
        <ul class="fs-list">
          <?php foreach ($generalPractices as $gp): ?>
            <li><?= htmlspecialchars($gp) ?></li>
          <?php endforeach; ?>
        </ul>
      </div>
    </section>

    </section>

  <?php endif; ?>
</div>
