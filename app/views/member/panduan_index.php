<?php
/**
 * View Panduan Saya - Daftar Section yang Diizinkan (SCR-06)
 */
?>

<div style="max-width: 900px; margin: 0 auto;">
  <div class="kicker">Panduan Eksklusif</div>
  <h1>Panduan Saya</h1>
  <p class="muted">
    Kumpulan panduan remedy, aktivasi bintang penolong, dan kearifan astrologi terkurasi untuk profil Anda.
  </p>

  <?php if (empty($groupedSections)): ?>
    <!-- STATE SCR-08: Tanpa Section Panduan -->
    <div class="card" style="text-align: center; padding: 48px 24px; margin-top: 32px;">
      <h3 style="color: var(--ink);">Panduan untuk Akun Anda Belum Diaktifkan</h3>
      <p class="muted" style="max-width: 520px; margin: 12px auto 24px;">
        Akun Anda belum memiliki akses ke modul artikel panduan atau remedy. Silakan hubungi admin melalui saluran resmi untuk pemeriksaan hak akses profil Anda.
      </p>
      <div>
        <a href="/kalender" class="btn primary">Buka Kalender Saya</a>
        <a href="/bantuan" class="btn" style="margin-left: 8px;">Pusat Bantuan</a>
      </div>
    </div>
  <?php else: ?>
    <?php foreach ($groupedSections as $group): ?>
      <div style="margin-top: 36px;">
        <h3 style="border-bottom: 2px solid var(--fill); padding-bottom: 8px; margin-bottom: 16px;">
          <?= htmlspecialchars($group['group_label']) ?>
        </h3>

        <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 16px;">
          <?php foreach ($group['sections'] as $sec): ?>
            <a href="/panduan/<?= urlencode($sec['key']) ?>" class="card" style="text-decoration: none; color: inherit; display: block; margin-bottom: 0; transition: border-color 0.15s, box-shadow 0.15s;">
              <span class="badge badge-tier" style="margin-bottom: 10px;">
                <?= htmlspecialchars($group['group_label']) ?>
              </span>
              <h4 style="margin: 4px 0 8px; color: var(--forest); font-family: var(--font-serif); font-size: 19px;">
                <?= htmlspecialchars($sec['title']) ?>
              </h4>
              <p style="font-size: 14px; color: var(--muted); margin: 0;">
                Klik untuk membaca panduan lengkap &rarr;
              </p>
            </a>
          <?php endforeach; ?>
        </div>
      </div>
    <?php endforeach; ?>
  <?php endif; ?>
</div>
