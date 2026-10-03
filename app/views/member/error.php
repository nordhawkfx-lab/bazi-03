<?php
/**
 * View Error Member
 */
?>
<div style="max-width: 600px; margin: 40px auto; text-align: center;">
  <div class="card" style="padding: 36px 24px;">
    <h2 style="color: var(--wine);"><?= htmlspecialchars($heading ?? 'Kesalahan') ?></h2>
    <p style="margin: 16px 0 24px; color: var(--muted); font-size: 16px;">
      <?= htmlspecialchars($message ?? 'Terjadi kesalahan saat memproses permintaan Anda.') ?>
    </p>
    <div>
      <a href="/kalender" class="btn primary">Kembali ke Kalender</a>
      <a href="/bantuan" class="btn" style="margin-left: 8px;">Pusat Bantuan</a>
    </div>
  </div>
</div>
