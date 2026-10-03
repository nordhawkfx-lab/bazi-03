<div style="max-width: 420px; margin: 40px auto;">
  <div class="card">
    <div style="text-align: center; margin-bottom: 24px;">
      <h2 style="margin-bottom: 4px;">Login Admin</h2>
      <p style="color: var(--text-muted); font-size: 0.9rem;">Portal Manajemen BaZi Life Path</p>
    </div>

    <form action="/actions/admin/login" method="POST">
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken ?? '') ?>">

      <div class="field">
        <label for="username">Username Admin</label>
        <input type="text" id="username" name="username" required autofocus autocomplete="username" placeholder="Masukkan username...">
      </div>

      <div class="field">
        <label for="password">Password</label>
        <input type="password" id="password" name="password" required autocomplete="current-password" placeholder="Masukkan password...">
      </div>

      <button type="submit" class="btn btn-primary" style="width: 100%; margin-top: 8px;">Lanjutkan ke Verifikasi</button>
    </form>
  </div>
</div>
