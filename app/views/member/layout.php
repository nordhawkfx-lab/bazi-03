<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($title ?? 'BaZi Life Path') ?> | Portal Member</title>
  <style>
    :root {
      --paper: #f7f4ec;
      --surface: #ffffff;
      --ink: #152a24;
      --muted: #52625a;
      --forest: #145a43;
      --forest-hover: #0e4332;
      --ochre: #8a5a16;
      --wine: #8f3040;
      --line: #ccd5cf;
      --fill: #eef4f0;
      --focus: #8a5a16;
      --radius-sm: 6px;
      --radius-md: 10px;
      --radius-lg: 16px;
      --font-serif: Georgia, 'Times New Roman', serif;
      --font-sans: system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif;
    }
    *, *::before, *::after { box-sizing: border-box; }
    body {
      margin: 0;
      color: var(--ink);
      background: var(--paper);
      font-family: var(--font-sans);
      font-size: 16px;
      line-height: 1.6;
    }
    h1, h2, h3, h4 {
      font-family: var(--font-serif);
      line-height: 1.25;
      font-weight: 500;
      color: var(--ink);
      margin-top: 0;
    }
    h1 { font-size: clamp(28px, 4vw, 40px); margin-bottom: 12px; }
    h2 { font-size: clamp(22px, 3vw, 30px); margin-bottom: 12px; }
    h3 { font-size: clamp(18px, 2.5vw, 24px); margin-bottom: 8px; }
    h4 { font-size: 17px; margin-bottom: 6px; }
    p { margin: 8px 0 16px; }
    a { color: var(--forest); text-underline-offset: 3px; }
    a:hover { color: var(--forest-hover); }
    a:focus-visible, button:focus-visible, input:focus-visible, select:focus-visible, summary:focus-visible {
      outline: 3px solid var(--focus);
      outline-offset: 2px;
    }
    .skip-link {
      position: absolute;
      top: -100px;
      left: 16px;
      background: var(--surface);
      color: var(--forest);
      padding: 10px 16px;
      border: 2px solid var(--forest);
      border-radius: var(--radius-sm);
      z-index: 1000;
      font-weight: 600;
    }
    .skip-link:focus { top: 16px; }
    .kicker {
      font-size: 12px;
      letter-spacing: 0.12em;
      text-transform: uppercase;
      font-weight: 700;
      color: var(--ochre);
      margin-bottom: 6px;
    }
    .muted { color: var(--muted); }
    small { font-size: 14px; }
    
    .container {
      max-width: 1280px;
      margin: 0 auto;
      padding: 0 24px;
    }
    @media (max-width: 767px) {
      .container { padding: 0 16px; }
    }
    
    /* Header & Nav */
    .site-header {
      background: #fafcf9;
      border-bottom: 1px solid var(--line);
      position: sticky;
      top: 0;
      z-index: 100;
    }
    .nav-bar {
      display: flex;
      justify-content: space-between;
      align-items: center;
      gap: 16px;
      padding: 14px 0;
      flex-wrap: wrap;
    }
    .brand {
      font-family: var(--font-serif);
      font-size: 20px;
      font-weight: 600;
      color: var(--ink);
      text-decoration: none;
      display: flex;
      align-items: center;
      gap: 8px;
    }
    .nav-links {
      display: flex;
      align-items: center;
      gap: 12px;
      flex-wrap: wrap;
    }
    .nav-link {
      min-height: 44px;
      padding: 8px 14px;
      display: inline-flex;
      align-items: center;
      text-decoration: none;
      color: var(--muted);
      font-weight: 600;
      border-radius: var(--radius-sm);
      transition: color 0.15s, background 0.15s;
    }
    .nav-link:hover {
      color: var(--ink);
      background: rgba(20, 90, 67, 0.06);
    }
    .nav-link.active {
      color: var(--forest);
      background: var(--fill);
    }
    .logout-btn {
      min-height: 44px;
      padding: 8px 14px;
      background: transparent;
      border: 1px solid var(--line);
      color: var(--muted);
      border-radius: var(--radius-sm);
      cursor: pointer;
      font: inherit;
      font-weight: 600;
      display: inline-flex;
      align-items: center;
    }
    .logout-btn:hover {
      border-color: var(--wine);
      color: var(--wine);
    }

    /* Preview Banner */
    .preview-banner {
      background: #193c30;
      color: #ffffff;
      padding: 12px 24px;
      display: flex;
      justify-content: space-between;
      align-items: center;
      gap: 16px;
      flex-wrap: wrap;
    }
    .preview-banner strong { font-size: 15px; }
    .preview-banner a {
      color: #ffffff;
      border: 1px solid #98b4a7;
      padding: 6px 12px;
      border-radius: var(--radius-sm);
      text-decoration: none;
      min-height: 44px;
      display: inline-flex;
      align-items: center;
    }
    .preview-banner a:hover { background: rgba(255, 255, 255, 0.1); }

    /* Button styles */
    button, .btn {
      font: inherit;
      min-height: 44px;
      padding: 9px 16px;
      border-radius: var(--radius-sm);
      border: 1px solid #708f7b;
      background: var(--surface);
      color: var(--ink);
      cursor: pointer;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 8px;
      text-decoration: none;
      line-height: 1.35;
      font-weight: 600;
      transition: background 0.15s, border-color 0.15s;
    }
    button:hover, .btn:hover {
      border-color: var(--forest);
    }
    button.primary, .btn.primary {
      background: var(--forest);
      color: #ffffff;
      border-color: var(--forest);
    }
    button.primary:hover, .btn.primary:hover {
      background: var(--forest-hover);
      border-color: var(--forest-hover);
    }
    button:disabled, .btn:disabled {
      background: #e9edea;
      color: var(--muted);
      border-color: var(--line);
      cursor: not-allowed;
    }

    /* Badges */
    .badge {
      display: inline-flex;
      align-items: center;
      padding: 4px 10px;
      border-radius: var(--radius-sm);
      font-size: 14px;
      font-weight: 600;
      line-height: 1.3;
    }
    .badge-eligible { background: #eaf4ee; color: var(--forest); border: 1px solid #a8d5b8; }
    .badge-ineligible { background: #fdf0f0; color: var(--wine); border: 1px solid #f1b8b8; }
    .badge-unknown { background: #fdf5e8; color: var(--ochre); border: 1px solid #e7caa1; }
    .badge-tier { background: var(--fill); color: var(--forest); border: 1px solid #a2c7b0; font-size: 13px; }

    /* Cards & Frames */
    .card {
      background: var(--surface);
      border: 1px solid var(--line);
      border-radius: var(--radius-md);
      padding: 24px;
      margin-bottom: 24px;
    }
    .notice-box {
      border-left: 4px solid var(--ochre);
      background: #fdf8ef;
      padding: 16px 20px;
      border-radius: var(--radius-sm);
      margin: 16px 0;
    }
    .error-box {
      border-left: 4px solid var(--wine);
      background: #fdf2f2;
      padding: 16px 20px;
      border-radius: var(--radius-sm);
      margin: 16px 0;
    }
    .info-box {
      border-left: 4px solid var(--forest);
      background: #f2f7f4;
      padding: 16px 20px;
      border-radius: var(--radius-sm);
      margin: 16px 0;
    }

    /* Footer */
    .site-footer {
      border-top: 1px solid var(--line);
      padding: 32px 0 48px;
      font-size: 14px;
      color: var(--muted);
      margin-top: 48px;
    }
    .site-footer-inner {
      display: flex;
      justify-content: space-between;
      align-items: center;
      flex-wrap: wrap;
      gap: 16px;
    }
    .footer-links {
      display: flex;
      gap: 16px;
    }
    .footer-links a { color: var(--muted); text-decoration: none; }
    .footer-links a:hover { color: var(--ink); }
  </style>
</head>
<body>
  <a class="skip-link" href="#main-content">Langsung ke konten utama</a>

  <?php if (!empty($previewBanner)): ?>
    <div class="preview-banner" role="region" aria-label="Mode Pratinjau Administrator">
      <div>
        <strong>PRATINJAU ADMINISTRATOR</strong> &middot; <?= htmlspecialchars($previewBanner) ?>
      </div>
      <a href="/admin/members">Tutup Pratinjau</a>
    </div>
  <?php endif; ?>

  <header class="site-header">
    <div class="container nav-bar">
      <a href="/kalender" class="brand">
        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="color:var(--forest)"><circle cx="12" cy="12" r="10"></circle><path d="M12 2a14.5 14.5 0 0 0 0 20 14.5 14.5 0 0 0 0-20"></path><path d="M2 12h20"></path></svg>
        <span>BaZi Life Path</span>
      </a>

      <?php if (!empty($currentMember) || !empty($previewBanner)): ?>
        <nav class="nav-links" aria-label="Menu Anggota">
          <a href="/kalender" class="nav-link <?= ($activeNav ?? '') === 'kalender' ? 'active' : '' ?>">Kalender Saya</a>
          <a href="/panduan" class="nav-link <?= ($activeNav ?? '') === 'panduan' ? 'active' : '' ?>">Panduan Saya</a>
          <a href="/bantuan" class="nav-link <?= ($activeNav ?? '') === 'bantuan' ? 'active' : '' ?>">Bantuan</a>
          
          <?php if (empty($previewBanner)): ?>
            <form action="/actions/logout" method="POST" style="margin: 0; display: inline;">
              <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken ?? '') ?>">
              <button type="submit" class="logout-btn" aria-label="Keluar dari akun">Keluar</button>
            </form>
          <?php endif; ?>
        </nav>
      <?php else: ?>
        <nav class="nav-links" aria-label="Menu Publik">
          <a href="/login" class="nav-link <?= ($activeNav ?? '') === 'login' ? 'active' : '' ?>">Masuk</a>
          <a href="/bantuan" class="nav-link <?= ($activeNav ?? '') === 'bantuan' ? 'active' : '' ?>">Bantuan</a>
        </nav>
      <?php endif; ?>
    </div>
  </header>

  <main id="main-content" class="container" style="padding-top: 32px; padding-bottom: 32px;">
    <?= $content ?? '' ?>
  </main>

  <footer class="site-footer">
    <div class="container site-footer-inner">
      <div>
        &copy; <?= date('Y') ?> BaZi Life Path &middot; DJ Nordhawk Advisory. Seluruh hak cipta dilindungi.
      </div>
      <div class="footer-links">
        <a href="/bantuan">Bantuan</a>
        <a href="/privasi">Privasi</a>
      </div>
    </div>
  </footer>
</body>
</html>
