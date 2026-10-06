<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($title ?? 'Admin Portal') ?> | Bazi Life Path</title>
  <meta name="robots" content="noindex, nofollow">
  <script src="/assets/admin-portal.js" defer></script>
  <style>
    :root {
      --bg: #0d1117;
      --card-bg: #161b22;
      --border: #30363d;
      --text: #c9d1d9;
      --text-muted: #8b949e;
      --heading: #f0f6fc;
      --gold: #d4af37;
      --gold-dark: #aa8c2c;
      --red: #f85149;
      --green: #3fb950;
      --blue: #58a6ff;
      --font-serif: "Cinzel", "Noto Serif SC", serif;
      --font-sans: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
    }
    * { box-sizing: border-box; margin: 0; padding: 0; }
    body {
      background-color: var(--bg);
      color: var(--text);
      font-family: var(--font-sans);
      line-height: 1.5;
      font-size: 15px;
    }
    a { color: var(--gold); text-decoration: none; }
    a:hover { text-decoration: underline; }
    .wrap { max-width: 1100px; margin: 0 auto; padding: 20px; }
    header.admin-bar {
      background-color: var(--card-bg);
      border-bottom: 1px solid var(--border);
      padding: 12px 20px;
      display: flex;
      justify-content: space-between;
      align-items: center;
      flex-wrap: wrap;
      gap: 12px;
    }
    .brand { font-weight: 700; color: var(--heading); font-size: 1.1rem; }
    .brand span { color: var(--gold); }
    nav.admin-nav { display: flex; gap: 16px; align-items: center; }
    nav.admin-nav a { color: var(--text-muted); font-size: 0.9rem; font-weight: 500; }
    nav.admin-nav a.active, nav.admin-nav a:hover { color: var(--heading); }
    .badge {
      display: inline-block;
      padding: 3px 8px;
      border-radius: 4px;
      font-size: 0.75rem;
      font-weight: 600;
      text-transform: uppercase;
    }
    .badge-owner { background: rgba(212, 175, 55, 0.2); color: var(--gold); border: 1px solid var(--gold); }
    .badge-assistant { background: rgba(88, 166, 255, 0.2); color: var(--blue); border: 1px solid var(--blue); }
    .badge-active { background: rgba(63, 185, 80, 0.2); color: var(--green); }
    .badge-inactive { background: rgba(248, 81, 73, 0.2); color: var(--red); }
    .card {
      background-color: var(--card-bg);
      border: 1px solid var(--border);
      border-radius: 8px;
      padding: 24px;
      margin-bottom: 24px;
    }
    h1, h2, h3 { color: var(--heading); margin-bottom: 16px; }
    .btn {
      display: inline-block;
      padding: 8px 16px;
      border-radius: 6px;
      font-weight: 600;
      font-size: 0.9rem;
      cursor: pointer;
      border: 1px solid var(--border);
      background: #21262d;
      color: var(--heading);
      text-align: center;
    }
    .btn:hover { background: #30363d; text-decoration: none; }
    .btn-primary { background: var(--gold-dark); color: #fff; border-color: var(--gold); }
    .btn-primary:hover { background: var(--gold); color: #000; }
    .btn-danger { background: rgba(248, 81, 73, 0.15); color: var(--red); border-color: var(--red); }
    .btn-danger:hover { background: var(--red); color: #fff; }
    .btn-sm { padding: 4px 10px; font-size: 0.8rem; }
    .actions { display: flex; gap: 8px; align-items: center; flex-wrap: wrap; }
    .form-action-bar {
      position: sticky;
      top: 12px;
      z-index: 20;
      display: flex;
      justify-content: space-between;
      align-items: center;
      gap: 16px;
      padding: 14px 16px;
      margin-bottom: 20px;
      background: rgba(22, 27, 34, 0.96);
      border: 1px solid var(--border);
      border-radius: 8px;
      box-shadow: 0 14px 30px rgba(1, 4, 9, 0.34);
      backdrop-filter: blur(10px);
    }
    .form-action-text {
      min-width: 0;
      color: var(--text-muted);
      font-size: 0.88rem;
    }
    .form-action-text strong {
      display: block;
      color: var(--heading);
      font-size: 0.95rem;
      margin-bottom: 2px;
    }
    .form-action-bar .actions {
      flex: 0 0 auto;
      justify-content: flex-end;
    }
    .alert {
      padding: 12px 16px;
      border-radius: 6px;
      margin-bottom: 20px;
      font-size: 0.95rem;
    }
    .alert-success { background: rgba(63, 185, 80, 0.15); border: 1px solid var(--green); color: var(--green); }
    .alert-error { background: rgba(248, 81, 73, 0.15); border: 1px solid var(--red); color: var(--red); }
    .alert-warning { background: rgba(212, 175, 55, 0.15); border: 1px solid var(--gold); color: var(--gold); }
    .field { margin-bottom: 18px; }
    .field label { display: block; font-size: 0.85rem; font-weight: 600; margin-bottom: 6px; color: var(--text-muted); }
    .field input[type="text"], .field input[type="password"], .field input[type="email"], .field select, .field textarea {
      width: 100%;
      padding: 9px 12px;
      background: #0d1117;
      border: 1px solid var(--border);
      border-radius: 6px;
      color: var(--heading);
      font-size: 0.95rem;
    }
    .field input:focus, .field select:focus { border-color: var(--gold); outline: none; }
    .two-col { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
    @media (max-width: 768px) {
      .two-col { grid-template-columns: 1fr; }
      .form-action-bar { align-items: stretch; flex-direction: column; top: 8px; }
      .form-action-bar .actions, .form-action-bar .btn { width: 100%; }
    }
    table.data-table {
      width: 100%;
      border-collapse: collapse;
      margin-top: 16px;
      font-size: 0.9rem;
    }
    table.data-table th, table.data-table td {
      padding: 12px;
      text-align: left;
      border-bottom: 1px solid var(--border);
    }
    table.data-table th { color: var(--text-muted); font-size: 0.8rem; text-transform: uppercase; }
    .preview-banner {
      background: #238636;
      color: #fff;
      padding: 10px 20px;
      display: flex;
      justify-content: space-between;
      align-items: center;
      font-weight: 600;
      font-size: 0.9rem;
    }
    .display-credential-box {
      background: #0b1d28;
      border: 2px dashed var(--gold);
      border-radius: 8px;
      padding: 16px;
      margin-bottom: 24px;
    }
    .code-display {
      font-family: monospace;
      font-size: 1.2rem;
      background: #000;
      padding: 8px 12px;
      border-radius: 4px;
      color: var(--gold);
      display: inline-block;
      user-select: all;
    }
  </style>
</head>
<body>
<?php if (!empty($previewBanner)): ?>
  <div class="preview-banner">
    <span><?= htmlspecialchars($previewBanner) ?></span>
    <a href="/admin/members" class="btn btn-sm" style="background:#fff; color:#000;">Tutup Pratinjau</a>
  </div>
<?php endif; ?>

<?php if (!empty($currentAdmin)): ?>
  <header class="admin-bar">
    <div style="display:flex; align-items:center; gap:12px;">
      <a href="/admin/members" class="brand">BaZi <span>Portal Admin</span></a>
      <span class="badge badge-<?= htmlspecialchars($currentAdmin['role']) ?>">
        <?= htmlspecialchars(strtoupper($currentAdmin['role'])) ?>
      </span>
    </div>
    <nav class="admin-nav">
      <a href="/admin/members" <?= ($activeNav ?? '') === 'members' ? 'class="active"' : '' ?>>Member</a>
      <?php if (($currentAdmin['role'] ?? '') === 'owner'): ?>
        <a href="/admin/members/deleted" <?= ($activeNav ?? '') === 'deleted' ? 'class="active"' : '' ?>>Member Terhapus</a>
        <a href="/admin/email" <?= ($activeNav ?? '') === 'email' ? 'class="active"' : '' ?>>Email</a>
      <?php endif; ?>
      <span style="color:var(--text-muted); font-size:0.85rem; margin-left:12px;">
        <?= htmlspecialchars($currentAdmin['name'] ?? $currentAdmin['username'] ?? '') ?>
      </span>
      <form action="/actions/logout" method="POST" style="display:inline;">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken ?? '') ?>">
        <button type="submit" class="btn btn-sm">Keluar</button>
      </form>
    </nav>
  </header>
<?php endif; ?>

<main class="wrap">
  <?php if (!empty($flashSuccess)): ?>
    <div class="alert alert-success"><?= htmlspecialchars($flashSuccess) ?></div>
  <?php endif; ?>
  <?php if (!empty($flashError)): ?>
    <div class="alert alert-error"><?= htmlspecialchars($flashError) ?></div>
  <?php endif; ?>
  <?php if (!empty($flashWarning)): ?>
    <div class="alert alert-warning"><?= htmlspecialchars($flashWarning) ?></div>
  <?php endif; ?>

  <?= $content ?? '' ?>
</main>
</body>
</html>
