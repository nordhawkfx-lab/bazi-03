<?php
$routeBase = $routeBase ?? '/panduan';
$isInsight = $routeBase === '/insight';
$totalSections = 0;
foreach ($groupedSections ?? [] as $group) {
    $totalSections += count($group['sections'] ?? []);
}
?>

<header class="page-header">
  <div>
    <p class="page-kicker"><?= $isInsight ? 'Personal knowledge' : 'Panduan eksklusif' ?></p>
    <h1><?= $isInsight ? 'Insight pribadi.' : 'Panduan Anda.' ?><span>Konteks sebelum tindakan.</span></h1>
  </div>
  <p class="page-context"><strong>Prinsip editorial</strong>Setiap insight menjelaskan sumber, konteks, dan batasnya. Baca sebagai bahan pertimbangan—bukan kepastian atau janji hasil.</p>
</header>

<?php if (empty($groupedSections)): ?>
  <div class="empty-state">
    <div><span class="empty-mark">00 / EMPTY</span><h3><?= $isInsight ? 'Insight belum tersedia.' : 'Panduan untuk Akun Anda Belum Diaktifkan' ?></h3><p class="muted">Konten personal akan muncul setelah analis mengaktifkannya untuk profil Anda.</p><a class="btn primary" href="/kalender">Buka Kalender Hoki</a></div>
  </div>
<?php else: ?>
  <div class="summary-bar" aria-label="Ringkasan insight">
    <div class="summary-item"><strong><?= $totalSections ?></strong><span>insight tersedia</span></div>
    <div class="summary-item"><strong><?= count($groupedSections) ?></strong><span>kelompok pengetahuan</span></div>
    <div class="summary-item"><strong>01</strong><span>sumber kebenaran</span></div>
    <div class="summary-item"><strong>100%</strong><span>khusus akun Anda</span></div>
  </div>

  <?php foreach ($groupedSections as $group): ?>
    <section>
      <header class="section-heading"><div><p class="page-kicker">Koleksi</p><h2><?= htmlspecialchars($group['group_label']) ?></h2></div><span class="muted"><?= count($group['sections']) ?> insight</span></header>
      <div class="content-grid">
        <?php foreach ($group['sections'] as $section): ?>
          <a class="content-card" href="<?= htmlspecialchars($routeBase) ?>/<?= urlencode($section['key']) ?>">
            <span class="badge"><?= htmlspecialchars($group['group_label']) ?></span>
            <h3><?= htmlspecialchars($section['title']) ?></h3>
            <p>Analisis dan panduan terkurasi yang aktif untuk profil Anda.</p>
            <span class="card-action">Baca insight →</span>
          </a>
        <?php endforeach; ?>
      </div>
    </section>
  <?php endforeach; ?>
<?php endif; ?>
