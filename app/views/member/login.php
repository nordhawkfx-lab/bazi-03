<?php
/**
 * View Login Member (SCR-01)
 */
?>
<div style="max-width: 440px; margin: 40px auto;">
  <div class="card">
    <div class="kicker">Portal Member</div>
    <h2 style="margin-bottom: 8px;">Masuk ke Portal</h2>
    <p class="muted" style="margin-bottom: 24px;">
      Gunakan username dan password yang diberikan oleh DJ Nordhawk Advisory.
    </p>

    <?php if (!empty($flashError)): ?>
      <div class="error-box" role="alert">
        <strong>Gagal Masuk:</strong> <?= htmlspecialchars($flashError) ?>
      </div>
    <?php endif; ?>

    <form action="/actions/member/login" method="POST">
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken ?? '') ?>">

      <div style="margin-bottom: 18px;">
        <label for="username" style="display: block; font-weight: 600; margin-bottom: 6px; font-size: 14px;">Username</label>
        <input 
          type="text" 
          id="username" 
          name="username" 
          value="<?= htmlspecialchars($username ?? '') ?>" 
          required 
          autocomplete="username"
          style="width: 100%; min-height: 44px; padding: 10px 14px; border: 1px solid var(--line); border-radius: var(--radius-sm); font: inherit;"
        >
      </div>

      <div style="margin-bottom: 24px;">
        <label for="password" style="display: block; font-weight: 600; margin-bottom: 6px; font-size: 14px;">Password</label>
        <input 
          type="password" 
          id="password" 
          name="password" 
          required 
          autocomplete="current-password"
          style="width: 100%; min-height: 44px; padding: 10px 14px; border: 1px solid var(--line); border-radius: var(--radius-sm); font: inherit;"
        >
      </div>

      <button type="submit" class="btn primary" style="width: 100%;">Masuk ke Portal</button>
    </form>

    <div style="margin-top: 24px; padding-top: 16px; border-top: 1px solid var(--line); font-size: 14px;">
      <p style="margin: 0;">
        <a href="/bantuan">Butuh bantuan atau lupa akses?</a>
      </p>
      <p style="margin: 6px 0 0; color: var(--muted); font-size: 13px;">
        Admin pengelola? <a href="/admin/login">Masuk ke Portal Admin</a>
      </p>
    </div>
  </div>
</div>
