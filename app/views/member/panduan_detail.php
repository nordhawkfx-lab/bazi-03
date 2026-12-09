<?php
/**
 * View Detail Panduan Artikel (SCR-06)
 * Dilengkapi Sanitized HTML, Video Click-to-Load, dan Live Revocation Polling (60s + focus).
 */

$section = $contentData['section'] ?? [];
$sectionKey = $section['key'] ?? '';
$title = $contentData['title'] ?? 'Panduan';
$html = $contentData['html'] ?? '';
$isEmpty = !empty($contentData['is_empty']);
$emptyReason = $contentData['empty_reason'] ?? 'Konten sedang disiapkan.';
$groupLabel = $contentData['group_label'] ?? 'Panduan';
$routeBase = $routeBase ?? '/panduan';
$isPrintableByGroup = in_array($section['group'] ?? '', ['remedy_aromatherapy', 'remedy_sade_sathi'], true)
    || $sectionKey === 'vedic_aromaterapi';
$isPrintableInsight = $routeBase === '/insight'
    && ($isPrintableByGroup
        || in_array($sectionKey, ['fangsheng', 'ruang_ibadah', 'saat_terbaik_berdoa', 'cara_berdoa', 'vedic_vastu_wc', 'vedic_remedy_relokasi_luar_negeri', 'vedic_puasa', 'vedic_jupiter', 'vedic_mars_cincin_perak'], true));
?>

<style>
  .panduan-container {
    max-width: 760px;
    margin: 0 auto;
  }
  .breadcrumb {
    font-size: 14px;
    color: var(--muted);
    margin-bottom: 16px;
    display: flex;
    gap: 8px;
    align-items: center;
  }
  .breadcrumb a {
    color: var(--muted);
    text-decoration: none;
  }
  .breadcrumb a:hover {
    color: var(--forest);
  }
  .panduan-header {
    margin-bottom: 28px;
    border-bottom: 1px solid var(--line);
    padding-bottom: 20px;
  }
  .panduan-header-main {
    display: flex;
    align-items: flex-end;
    justify-content: space-between;
    gap: 24px;
  }
  .panduan-header-main h1 {
    margin: 0;
  }
  .panduan-print-button {
    flex: 0 0 auto;
  }
  .panduan-body {
    font-size: 16.5px;
    line-height: 1.75;
    color: var(--ink);
  }
  .panduan-body h2 {
    font-size: 26px;
    margin-top: 32px;
    margin-bottom: 12px;
    color: var(--ink);
    border-bottom: 1px solid #eef4f0;
    padding-bottom: 8px;
  }
  .panduan-body h3 {
    font-size: 20px;
    margin-top: 24px;
    margin-bottom: 8px;
  }
  .panduan-body p {
    margin-bottom: 18px;
  }
  .panduan-body .member-illustration img {
    display: block;
    width: 100%;
    height: auto;
    border-radius: 12px;
  }
  .panduan-body .altar-isometric-figure {
    margin: 24px 0 28px;
  }
  .panduan-body .altar-isometric-frame {
    position: relative;
  }
  .panduan-body .altar-isometric-frame img {
    display: block;
    width: 100%;
    height: auto;
    border-radius: 12px;
  }
  .panduan-body .altar-isometric-frame img + img {
    position: absolute;
    inset: 0;
    pointer-events: none;
  }
  .panduan-body .altar-isometric-figure .altar-isometric-caption {
    margin-top: 10px;
    color: var(--ink);
    font-size: 15px;
    line-height: 1.5;
  }
  .panduan-body ul, .panduan-body ol {
    margin: 14px 0 20px 24px;
    padding: 0;
  }
  .panduan-body li {
    margin-bottom: 8px;
  }
  .remedy-relokasi-highlight {
    margin: 0 0 32px;
    padding: 20px;
    border-left: 4px solid var(--gold-500);
    background: #fff9ed;
  }
  .panduan-body .remedy-relokasi-highlight h2 {
    margin: 0 0 14px;
    padding: 0;
    border: 0;
    font-size: 21px;
  }
  .remedy-relokasi-placement-table {
    width: 100%;
    border-collapse: collapse;
    background: #fff;
    font-size: 15.5px;
  }
  .remedy-relokasi-placement-table th,
  .remedy-relokasi-placement-table td {
    padding: 10px 14px;
    border-bottom: 1px solid var(--line);
    text-align: left;
  }
  .remedy-relokasi-placement-table thead {
    background: var(--ink-950);
    color: #fff;
  }
  .remedy-relokasi-placement-table tbody th {
    width: 52px;
  }
  .panduan-body .vastu-jual-rumah-table {
    width: 100%;
    margin: 20px 0 28px;
    border-collapse: collapse;
    font-size: 15.5px;
    line-height: 1.6;
  }
  .vastu-jual-rumah-table th,
  .vastu-jual-rumah-table td {
    padding: 15px 18px;
    border-bottom: 1px solid var(--line);
    text-align: left;
    vertical-align: top;
  }
  .vastu-jual-rumah-table thead {
    background: var(--ink-950);
    color: #fff;
  }
  .vastu-jual-rumah-table tbody tr:nth-child(odd) {
    background: #f7f9f7;
  }
  .vastu-jual-rumah-table tbody th {
    width: 52px;
  }
  .vastu-jual-rumah-table tbody td:nth-child(2) {
    width: 30%;
    font-weight: 600;
  }
  .panduan-body .remedy-relokasi-table {
    width: 100%;
    margin: 16px 0 30px;
    border-collapse: collapse;
    font-size: 15.5px;
    line-height: 1.6;
  }
  .remedy-relokasi-table th,
  .remedy-relokasi-table td {
    padding: 13px 16px;
    border-bottom: 1px solid var(--line);
    text-align: left;
    vertical-align: top;
  }
  .remedy-relokasi-table thead {
    background: var(--ink-950);
    color: #fff;
  }
  .remedy-relokasi-table tbody tr:nth-child(odd) {
    background: #f7f9f7;
  }
  .remedy-relokasi-table tbody th {
    width: 30%;
    font-weight: 600;
  }
  .remedy-relokasi-illustration {
    margin: 16px 0 24px;
    border: 1px solid var(--line);
    background: #fff;
  }
  .remedy-relokasi-illustration img {
    display: block;
    width: 100%;
    height: auto;
  }
  .panduan-body .remedy-relokasi-caption {
    margin: 0;
    padding: 12px 16px;
    border-top: 1px solid var(--line);
    color: var(--muted);
    font-size: 14px;
    line-height: 1.5;
  }

  /* Video Click-to-Load Component (CON-03) */
  .click-to-load-video {
    margin: 28px 0;
    border: 1px solid var(--line);
    border-radius: var(--radius-md);
    background: #fafcf9;
    overflow: hidden;
  }
  .video-placeholder {
    padding: 32px 20px;
    text-align: center;
  }
  .video-placeholder p {
    margin: 6px 0;
  }
  .video-placeholder .btn-load-video {
    margin-top: 14px;
  }
  .loaded-iframe {
    width: 100%;
    aspect-ratio: 16 / 9;
    border: none;
    display: block;
  }

  /* Revocation Notice */
  .revocation-alert {
    display: none;
    border-left: 4px solid var(--wine);
    background: #fdf2f2;
    padding: 20px;
    border-radius: var(--radius-sm);
    margin: 24px 0;
  }

  @media (max-width: 640px) {
    .panduan-header-main {
      align-items: stretch;
      flex-direction: column;
      gap: 18px;
    }
    .panduan-print-button {
      width: 100%;
    }
    .vastu-jual-rumah-table,
    .vastu-jual-rumah-table tbody,
    .vastu-jual-rumah-table tbody tr,
    .vastu-jual-rumah-table tbody th,
    .vastu-jual-rumah-table tbody td {
      display: block;
    }
    .vastu-jual-rumah-table thead {
      position: absolute;
      width: 1px;
      height: 1px;
      overflow: hidden;
      clip-path: inset(50%);
      white-space: nowrap;
    }
    .vastu-jual-rumah-table tbody tr {
      margin-bottom: 12px;
      border: 1px solid var(--line);
      background: #fff;
    }
    .vastu-jual-rumah-table tbody th,
    .vastu-jual-rumah-table tbody td {
      width: auto !important;
      padding: 0 16px;
      border: 0;
    }
    .vastu-jual-rumah-table tbody th {
      padding-top: 14px;
      color: var(--muted);
      font-size: 13px;
    }
    .vastu-jual-rumah-table tbody td:nth-child(2) {
      padding-top: 2px;
    }
    .vastu-jual-rumah-table tbody td:last-child {
      padding-top: 8px;
      padding-bottom: 16px;
    }
    .remedy-relokasi-table,
    .remedy-relokasi-table tbody,
    .remedy-relokasi-table tbody tr,
    .remedy-relokasi-table tbody th,
    .remedy-relokasi-table tbody td {
      display: block;
    }
    .remedy-relokasi-table thead {
      position: absolute;
      width: 1px;
      height: 1px;
      overflow: hidden;
      clip-path: inset(50%);
      white-space: nowrap;
    }
    .remedy-relokasi-table tbody tr {
      margin-bottom: 12px;
      border: 1px solid var(--line);
      background: #fff;
    }
    .remedy-relokasi-table tbody th,
    .remedy-relokasi-table tbody td {
      width: auto;
      padding: 0 16px;
      border: 0;
    }
    .remedy-relokasi-table tbody th {
      padding-top: 14px;
    }
    .remedy-relokasi-table tbody td {
      padding-top: 8px;
      padding-bottom: 16px;
    }
  }

  @media print {
    .panduan-container.printable-insight {
      max-width: none !important;
    }
    .printable-insight .panduan-header {
      margin-bottom: 6mm;
      padding-bottom: 4mm;
      border-bottom-color: #b9b4a6;
    }
    .printable-insight .panduan-header-main {
      display: block;
    }
    .printable-insight .panduan-header h1 {
      color: #13211d;
      font-size: 25pt;
      line-height: 1.08;
    }
    .printable-insight .panduan-body {
      color: #111 !important;
      font-size: 10.5pt !important;
      line-height: 1.58 !important;
    }
    .printable-insight .panduan-body > h2:first-child {
      display: none;
    }
    .printable-insight .panduan-body h2,
    .printable-insight .panduan-body h3 {
      break-after: avoid-page;
      page-break-after: avoid;
    }
    .printable-insight .panduan-body blockquote,
    .printable-insight .panduan-body li {
      break-inside: avoid;
      page-break-inside: avoid;
    }
  }
</style>

<div class="panduan-container<?= $isPrintableInsight ? ' printable-insight' : '' ?>" data-panduan-section="<?= htmlspecialchars($sectionKey) ?>">
  <div class="breadcrumb<?= $isPrintableInsight ? ' no-print' : '' ?>" aria-label="Breadcrumb">
    <a href="<?= htmlspecialchars($routeBase) ?>">&larr; Kembali ke <?= $routeBase === '/insight' ? 'Insight' : 'Panduan Saya' ?></a>
    <span>&middot;</span>
    <span><?= htmlspecialchars($groupLabel) ?></span>
  </div>

  <header class="panduan-header">
    <div class="kicker"><?= htmlspecialchars($groupLabel) ?></div>
    <div class="panduan-header-main">
      <h1><?= htmlspecialchars($title) ?></h1>
      <?php if ($isPrintableInsight && !$isEmpty): ?>
        <button class="btn primary panduan-print-button no-print" type="button" data-print-page aria-label="Cetak atau simpan artikel sebagai PDF">
          <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 9V2h12v7M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><path d="M6 14h12v8H6z"/></svg>
          <span>Cetak / Simpan PDF</span>
        </button>
      <?php endif; ?>
    </div>
  </header>

  <!-- Container yang akan otomatis di-wipe jika izin dicabut saat tab terbuka -->
  <article id="panduan-article-body">
    <?php if ($isEmpty): ?>
      <div class="info-box">
        <h4>Konten Sedang Disiapkan</h4>
        <p style="margin: 6px 0 0;">
          <?= htmlspecialchars($emptyReason) ?> Modul ini telah terhubung dengan profil Anda dan artikel lengkap akan segera terbit.
        </p>
      </div>
    <?php else: ?>
      <div class="panduan-body">
        <?= $html ?>
      </div>
    <?php endif; ?>
  </article>

  <!-- Banner darurat jika live polling mendeteksi pencabutan izin -->
  <div id="revocation-banner" class="revocation-alert" role="alert">
    <h3 style="color: var(--wine); margin-top: 0;">Materi Tidak Lagi Tersedia</h3>
    <p>
      Materi ini tidak lagi tersedia di akun Anda. Anda akan dialihkan kembali ke beranda...
    </p>
  </div>
</div>
