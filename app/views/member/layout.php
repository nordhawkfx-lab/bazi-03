<?php
$isMemberArea = !empty($currentMember) || !empty($previewBanner);
$memberName = trim((string)($currentMember['identity']['name'] ?? 'Klien'));
$nameParts = preg_split('/\s+/', $memberName) ?: [];
$initials = '';
foreach (array_slice($nameParts, 0, 2) as $part) {
    $initials .= mb_strtoupper(mb_substr($part, 0, 1));
}
$initials = $initials !== '' ? $initials : 'LP';
$activeNav = ($activeNav ?? '') === 'panduan' ? 'insight' : ($activeNav ?? '');
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
  <meta name="theme-color" content="#071512">
  <title><?= htmlspecialchars($title ?? 'Life Path Private') ?> | Life Path Private</title>
  <link rel="stylesheet" href="/assets/member-portal.css">
  <script src="/assets/member-portal.js" defer></script>
</head>
<body class="<?= $isMemberArea ? 'portal-body' : 'public-body' ?>">
  <a class="skip-link" href="#main-content">Langsung ke konten utama</a>

  <div class="print-branding" aria-hidden="true">
    <img src="/assets/djnordhawk-logo.png" alt="">
    <span>www.bazilifepath.com</span>
  </div>
  <div class="print-site-footer" aria-hidden="true">www.bazilifepath.com</div>

  <?php if (!empty($previewBanner)): ?>
    <div class="preview-banner" role="region" aria-label="Mode pratinjau administrator">
      <strong>PRATINJAU ADMINISTRATOR</strong>
      <span><?= htmlspecialchars($previewBanner) ?></span>
      <a href="/admin/members">Tutup pratinjau</a>
    </div>
  <?php endif; ?>

  <?php if ($isMemberArea): ?>
    <div class="portal-shell">
      <aside class="portal-sidebar" id="portal-navigation" aria-label="Navigasi utama">
        <a class="portal-brand" href="/kalender" aria-label="DJNordhawk Life Path">
          <img class="brand-logo" src="/assets/djnordhawk-logo.png" alt="DJNordhawk">
        </a>

        <p class="portal-nav-label">Ruang Anda</p>
        <nav class="portal-nav">
          <a class="portal-nav-link <?= $activeNav === 'kalender' ? 'active' : '' ?>" href="/kalender" <?= $activeNav === 'kalender' ? 'aria-current="page"' : '' ?>>
            <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="1"/><path d="M16 3v4M8 3v4M3 10h18"/></svg>
            <span>Kalender Hari Baik</span>
          </a>
          <?php if (in_array('arah_personal', $currentMember['sections'] ?? [], true)): ?>
            <a class="portal-nav-link <?= $activeNav === 'arah-personal' ? 'active' : '' ?>" href="/arah-personal" <?= $activeNav === 'arah-personal' ? 'aria-current="page"' : '' ?>>
              <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="m15.5 8.5-2 5-5 2 2-5 5-2Z"/></svg>
              <span>Arah Personal</span>
            </a>
          <?php endif; ?>
          <a class="portal-nav-link <?= $activeNav === 'insight' ? 'active' : '' ?>" href="/insight" <?= $activeNav === 'insight' ? 'aria-current="page"' : '' ?>>
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2Z"/></svg>
            <span>Insight</span>
          </a>
          <a class="portal-nav-link <?= $activeNav === 'dokumen' ? 'active' : '' ?>" href="/dokumen" <?= $activeNav === 'dokumen' ? 'aria-current="page"' : '' ?>>
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8Z"/><path d="M14 2v6h6M8 13h8M8 17h6"/></svg>
            <span>Dokumen</span>
          </a>
        </nav>

        <div class="portal-sidebar-footer">
          <a class="portal-site-link" href="https://www.bazilifepath.com">www.bazilifepath.com</a>
          <nav class="portal-utility-nav" aria-label="Menu tambahan">
            <a href="/bantuan">Bantuan</a>
            <a href="/privasi">Privasi</a>
          </nav>
          <div class="portal-profile">
            <span class="portal-avatar" aria-hidden="true"><?= htmlspecialchars($initials) ?></span>
            <span><strong><?= htmlspecialchars($memberName) ?></strong><small>Akses privat</small></span>
          </div>
          <?php if (empty($previewBanner)): ?>
            <form action="/actions/logout" method="POST">
              <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken ?? '') ?>">
              <button class="portal-logout" type="submit">Keluar dari akun</button>
            </form>
          <?php endif; ?>
        </div>
      </aside>

      <div class="portal-scrim" data-nav-close aria-hidden="true"></div>
      <div class="portal-main">
        <header class="portal-topbar">
          <button class="portal-menu-button" type="button" data-nav-open aria-controls="portal-navigation" aria-expanded="false" aria-label="Buka menu">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
          </button>
          <div class="portal-location"><strong><?= htmlspecialchars($title ?? 'Ruang Klien') ?></strong><span>Private access</span></div>
          <div class="portal-top-meta">Asia/Jakarta</div>
        </header>
        <main id="main-content" class="portal-page">
          <?= $content ?? '' ?>
        </main>
      </div>
    </div>
  <?php else: ?>
    <?php if (($activeNav ?? '') !== 'login'): ?>
      <header class="public-brand-bar">
        <a href="/login" aria-label="DJNordhawk Life Path"><img class="brand-logo" src="/assets/djnordhawk-logo.png" alt="DJNordhawk"></a>
        <a href="https://www.bazilifepath.com">www.bazilifepath.com</a>
      </header>
    <?php endif; ?>
    <main id="main-content" class="public-main">
      <?= $content ?? '' ?>
    </main>
  <?php endif; ?>
</body>
</html>
