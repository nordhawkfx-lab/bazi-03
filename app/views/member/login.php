<div class="auth-shell">
  <section class="auth-form">
    <a class="auth-brand" href="/login">
      <span class="portal-brand-mark" aria-hidden="true">LP</span>
      <span><strong>Life Path</strong><small>Private Office</small></span>
    </a>

    <div class="auth-box">
      <p class="page-kicker">Khusus klien</p>
      <h1>Masuk ke<br>ruang Anda.</h1>
      <p>Kalender hoki personal, insight, dan dokumen konsultasi dalam satu ruang privat.</p>

      <?php if (!empty($flashError)): ?>
        <div class="error-box" role="alert">
          <strong>Belum berhasil masuk</strong>
          <p><?= htmlspecialchars($flashError) ?></p>
        </div>
      <?php endif; ?>

      <form action="/actions/member/login" method="POST">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken ?? '') ?>">
        <div class="auth-field">
          <label for="username">Username</label>
          <input class="auth-input" id="username" name="username" type="text" value="<?= htmlspecialchars($username ?? '') ?>" autocomplete="username" required autofocus>
        </div>
        <div class="auth-field">
          <label for="password">Kata sandi</label>
          <input class="auth-input" id="password" name="password" type="password" autocomplete="current-password" required>
        </div>
        <button class="btn primary" type="submit" style="width:100%;margin-top:24px">Masuk ke ruang klien</button>
      </form>

      <p style="margin-top:20px;font-size:.9rem"><a href="/bantuan">Butuh bantuan untuk akses?</a></p>
    </div>

    <footer class="muted" style="font-family:var(--font-data);font-size:.72rem">© <?= date('Y') ?> Life Path Private Office</footer>
  </section>

  <aside class="auth-visual">
    <p class="page-kicker" style="color:var(--gold-300)">Private client experience · Jakarta</p>
    <h2>Quiet signal.<span>Clear action.</span></h2>
    <div class="auth-evidence">
      <div><span>CALENDAR</span><strong>Personal</strong></div>
      <div><span>ACCESS</span><strong>Private</strong></div>
      <div><span>TIMEZONE</span><strong>WIB</strong></div>
    </div>
  </aside>
</div>
