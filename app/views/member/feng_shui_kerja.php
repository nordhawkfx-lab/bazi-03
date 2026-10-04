<?php
/**
 * View Feng Shui Kerja & Lingkungan Fisik
 * Rendisi komputasi Ba Zhai Ming Gua, Yong Shen, Ji Shen, dan Bintang Penolong Gui Ren.
 */

$routeBase = $routeBase ?? '/panduan';
$isInsight = $routeBase === '/insight';
$dto = $dto ?? [];
$isAvailable = !empty($dto['available']);
$mingGua = $dto['ming_gua'] ?? null;
$bazhai = $dto['bazhai'] ?? null;
$yongShen = $dto['yong_shen'] ?? null;
$jiShen = $dto['ji_shen'] ?? null;
$guiRen = $dto['gui_ren'] ?? [];
$generalPractices = $dto['general_practices'] ?? [];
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

  /* Matrix Grid */
  .fs-grid-2 {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
    gap: 14px;
  }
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
  .fs-card.fs-card-fav {
    border-left: 4px solid var(--green, #3fb950);
  }
  .fs-card.fs-card-conflict {
    border-left: 4px solid var(--gold-500, #c89b3c);
    background: rgba(183, 140, 67, 0.08);
  }
  .fs-card.fs-card-unfav {
    border-left: 4px solid var(--red, #f85149);
    opacity: 0.85;
  }
  .fs-card-head {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 10px;
  }
  .fs-card-name {
    font-size: 16px;
    font-weight: 600;
    color: var(--text, #f0f6fc);
  }
  .fs-card-dir {
    font-size: 15px;
    font-weight: 700;
    color: var(--gold-300, #d9bf86);
  }
  .fs-tag-conflict {
    display: inline-block;
    padding: 2px 7px;
    font-size: 11px;
    border-radius: 4px;
    background: rgba(200, 155, 60, 0.15);
    color: #e3b341;
    border: 1px solid rgba(200, 155, 60, 0.4);
    font-weight: 500;
  }
  .fs-card-body {
    font-size: 13.5px;
    color: var(--muted, #596762);
    line-height: 1.5;
    margin: 0;
  }
  .fs-card-note {
    font-size: 12.5px;
    color: #e3b341;
    margin-top: 4px;
    line-height: 1.4;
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
    .fs-grid-2 {
      grid-template-columns: minmax(0, 1fr);
    }
    .fs-hero-card {
      padding: 20px;
    }
    .fs-card-head {
      align-items: baseline;
    }
  }
</style>

<div class="fs-container">
  <nav class="fs-breadcrumb" aria-label="Breadcrumb">
    <a href="<?= htmlspecialchars($routeBase) ?>"><?= $isInsight ? 'Insight' : 'Panduan' ?></a>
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
      <a href="<?= htmlspecialchars($routeBase) ?>" class="btn" style="display:inline-block; padding:8px 20px; background:var(--surface, #fffefa); color:var(--text, #13211d); border:1px solid var(--line-strong, rgba(16,43,37,0.24)); border-radius:6px; text-decoration:none;">&larr; Kembali ke Daftar <?= $isInsight ? 'Insight' : 'Panduan' ?></a>
    </div>
  <?php else: ?>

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
    <section class="fs-section" aria-label="Matriks Empat Arah Ba Zhai">
      <h2 class="fs-section-title">Matriks Empat Arah Ba Zhai yang Mendukung</h2>
      <p class="fs-section-subtitle">Empat orientasi hadap yang selaras dengan Ming Gua <?= (int)($mingGua['number'] ?? 0) ?> (<?= htmlspecialchars($mingGua['trigram'] ?? '') ?>) berdasarkan ranking konteks kerja:</p>

      <div class="fs-grid-2">
        <?php foreach ($bazhai['favorable'] ?? [] as $fav): ?>
          <div class="fs-card fs-card-fav <?= !empty($fav['conflicts_with_ji']) ? 'fs-card-conflict' : '' ?>">
            <div class="fs-card-head">
              <div>
                <span class="fs-card-name"><?= htmlspecialchars($fav['star_name']) ?> (<?= htmlspecialchars($fav['star_hanzi']) ?>)</span>
                <small style="display:block; color:var(--muted); font-size:12px;"><?= htmlspecialchars($fav['purpose']) ?></small>
              </div>
              <span class="fs-card-dir"><?= htmlspecialchars($fav['direction_label']) ?></span>
            </div>
            <p class="fs-card-body"><?= htmlspecialchars($fav['description']) ?></p>
            <?php if (!empty($fav['conflicts_with_ji'])): ?>
              <div style="margin-top:4px;">
                <span class="fs-tag-conflict">Konflik dengan Ji Shen</span>
                <p class="fs-card-note"><?= htmlspecialchars($fav['conflict_note'] ?? '') ?></p>
              </div>
            <?php elseif (($fav['direction'] ?? '') === ($bazhai['primary_facing_direction'] ?? '')): ?>
              <span style="font-size:11.5px; color:var(--green, #3fb950); font-weight:600; margin-top:2px;">&bull; Rekomendasi Hadap Utama Terpilih</span>
            <?php endif; ?>
          </div>
        <?php endforeach; ?>
      </div>
    </section>

    <!-- 4. Arah Elemen Yong Shen & Bintang Penolong Gui Ren -->
    <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 20px; margin-bottom: 36px;">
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
      <div style="background:rgba(248,81,73,0.05); border:1px solid rgba(248,81,73,0.25); border-radius:8px; padding:20px 24px;">
        <h3 style="font-size:18px; margin:0 0 6px 0; color:var(--red, #f85149); display:flex; align-items:center; gap:8px;">
          Kurangi Dominasi Elemen Ji Shen: <?= htmlspecialchars($jiShen['element_label'] ?? '') ?>
        </h3>
        <p style="font-size:13.5px; color:var(--muted); margin:0 0 12px 0;">
          Arah terkait: <strong><?= htmlspecialchars($jiShen['directions_label'] ?? '') ?></strong>. Bukan larangan mutlak, melainkan anjuran penyeimbangan agar energi meja kerja tidak didominasi unsur pantangan:
        </p>
        <ul class="fs-list">
          <?php foreach ($jiShen['reduce'] ?? [] as $red): ?>
            <li><?= htmlspecialchars($red) ?></li>
          <?php endforeach; ?>
        </ul>
      </div>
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

    <!-- 7. Disclaimer Budaya & Batas Analisis -->
    <aside class="fs-disclaimer" aria-label="Batasan analisis dan disclaimer">
      <strong>Catatan Batas &amp; Filosofi:</strong>
      Penataan lingkungan fisik meja kerja adalah ikhtiar penyelarasan energi pendukung (faktor Di Li / Keberuntungan Bumi) menurut kaidah klasik Ba Zhai dan Wu Xing. Arah hadap meja berfungsi menciptakan kenyamanan psikologis, ketenangan fokus, dan keharmonisan ruang. Hasil nyata dan kesuksesan tetap bertumpu pada kompetensi profesional, integritas, dan keputusan bisnis rasional yang Anda ambil setiap hari.
    </aside>

  <?php endif; ?>
</div>
