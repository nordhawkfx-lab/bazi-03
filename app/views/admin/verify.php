<div style="max-width: 420px; margin: 40px auto;">
  <div class="card">
    <div style="text-align: center; margin-bottom: 24px;">
      <h2 style="margin-bottom: 4px;">Verifikasi Dua Tahap</h2>
      <p style="color: var(--text-muted); font-size: 0.9rem;">Masukkan kode OTP 6-digit untuk menyelesaikan otentikasi admin.</p>
    </div>

    <?php if (!empty($devOtp)): ?>
      <div style="background: rgba(59, 130, 246, 0.1); border: 1px solid rgba(59, 130, 246, 0.3); border-radius: 8px; padding: 12px; margin-bottom: 20px; font-size: 0.9rem; color: #60a5fa; text-align: center;">
        <span style="display: block; margin-bottom: 6px;">Kode OTP (Mode Pengembangan):</span>
        <code id="devOtpCode" style="font-size: 1.4rem; font-weight: bold; color: #fff; background: rgba(0,0,0,0.4); padding: 4px 12px; border-radius: 6px; letter-spacing: 3px; cursor: pointer; display: inline-block;" title="Klik untuk isi otomatis" onclick="document.getElementById('code').value='<?= htmlspecialchars($devOtp, ENT_QUOTES) ?>'"><?= htmlspecialchars($devOtp) ?></code>
        <div style="margin-top: 6px; font-size: 0.78rem; color: var(--text-muted); cursor: pointer;" onclick="document.getElementById('code').value='<?= htmlspecialchars($devOtp, ENT_QUOTES) ?>'">(Klik kode untuk isi otomatis)</div>
      </div>
    <?php endif; ?>

    <form action="/actions/admin/otp/verify" method="POST">
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken ?? '') ?>">
      <input type="hidden" name="challenge_id" value="<?= htmlspecialchars($challengeId ?? '') ?>">

      <div class="field">
        <label for="code">Kode OTP (6 Digit)</label>
        <input type="text" id="code" name="code" required autofocus pattern="[0-9]{6}" inputmode="numeric" autocomplete="one-time-code" placeholder="000000" style="text-align: center; font-size: 1.4rem; letter-spacing: 4px; font-family: monospace;">
        <small style="color: var(--text-muted); display: block; margin-top: 6px;">Kode berlaku 10 menit. Maksimal 5 percobaan.</small>
      </div>

      <button type="submit" class="btn btn-primary" style="width: 100%; margin-top: 8px;">Masuk ke Panel Admin</button>
    </form>
  </div>
</div>
