<?php
$fengShui = $fengShui ?? ['available' => false];
$mingGua = $fengShui['ming_gua'] ?? [];
$bazhai = $fengShui['bazhai'] ?? [];
$yongShen = $fengShui['yong_shen'] ?? [];
$jiShen = $fengShui['ji_shen'] ?? [];
$guiRen = $fengShui['gui_ren'] ?? [];
?>

<header class="page-header personal-directions-page-header">
  <div>
    <p class="page-kicker">Kompas personal</p>
    <h1>Arah Personal.<span>Hadap dengan sadar.</span></h1>
  </div>
  <p class="page-context"><strong>Cara menggunakan</strong>Utamakan arah hadap Ba Zhai yang tidak beririsan dengan Ji Shen. Yong Shen dan Gui Ren digunakan sebagai arah pendukung untuk energi positif, mentor, dan bantuan.</p>
</header>

<?php if (!empty($fengShui['available'])): ?>
  <section class="personal-directions" aria-labelledby="personal-directions-title">
    <div class="personal-directions-heading">
      <div>
        <p class="page-kicker">Matriks arah optimal</p>
        <h2 id="personal-directions-title">Arah personal Anda</h2>
        <span>Grup Ba Zhai: <strong><?= htmlspecialchars($mingGua['group_label'] ?? '-') ?></strong> · Kua <?= (int)($mingGua['number'] ?? 0) ?> <?= htmlspecialchars($mingGua['trigram'] ?? '') ?> (<?= htmlspecialchars($mingGua['hanzi'] ?? '') ?>)</span>
      </div>
      <?php if (!empty($bazhai['primary_facing_direction_label'])): ?>
        <div class="primary-direction"><small>Hadap utama</small><strong><?= htmlspecialchars($bazhai['primary_facing_direction_label']) ?></strong></div>
      <?php endif; ?>
    </div>

    <div class="personal-directions-body">
      <section class="bazhai-directions" aria-label="Empat arah Ba Zhai yang mendukung">
        <h3>A. Arah Ba Zhai · Sistem Kompas</h3>
        <dl>
          <?php foreach ($bazhai['favorable'] ?? [] as $direction): ?>
            <div class="<?= !empty($direction['conflicts_with_ji']) ? 'direction-conflict' : '' ?>">
              <dt><?= htmlspecialchars($direction['star_name'] ?? '') ?> <small><?= htmlspecialchars($direction['purpose'] ?? '') ?></small></dt>
              <dd><?= htmlspecialchars($direction['direction_label'] ?? '-') ?><?php if (($direction['direction'] ?? '') === ($bazhai['primary_facing_direction'] ?? '')): ?><span>★ Hadap ini</span><?php elseif (!empty($direction['conflicts_with_ji'])): ?><span class="warning">Konflik Ji Shen</span><?php endif; ?></dd>
            </div>
          <?php endforeach; ?>
        </dl>
      </section>

      <section class="bazi-directions" aria-label="Arah BaZi dan pantangan">
        <h3>B. Arah BaZi · Elemen &amp; Penolong</h3>
        <dl>
          <div><dt>Yong Shen <small>Tarik energi positif</small></dt><dd><?= htmlspecialchars($yongShen['directions_label'] ?? '-') ?></dd></div>
          <div><dt>Gui Ren <small>Tarik mentor / bantuan</small></dt><dd><?= htmlspecialchars(implode(' · ', array_map(static fn(array $item): string => ($item['animal'] ?? '') . ' (' . ($item['direction_label'] ?? '-') . ')', $guiRen)) ?: '-') ?></dd></div>
          <div class="ji-shen-direction"><dt>Ji Shen <small>Hindari hadap langsung</small></dt><dd><?= htmlspecialchars($jiShen['directions_label'] ?? '-') ?><span>⚠ Pantangan</span></dd></div>
        </dl>
      </section>
    </div>

    <p class="personal-directions-note">Jika arah Ba Zhai beririsan dengan Ji Shen, coret arah tersebut dan gunakan arah Ba Zhai lain yang tidak bertanda konflik.<?php if (in_array('feng_shui_kerja', $currentMember['sections'] ?? [], true)): ?> <a href="/insight/feng_shui_kerja">Buka analisis Feng Shui lengkap →</a><?php endif; ?></p>
  </section>
<?php else: ?>
  <div class="empty-state">
    <div><span class="empty-mark">00 / PROFILE</span><h3>Arah personal belum tersedia.</h3><p class="muted">Ming Gua perlu ditetapkan pada profil member agar matriks arah Ba Zhai dapat dihitung.</p><a class="btn" href="/kalender">Kembali ke Kalender Hoki</a></div>
  </div>
<?php endif; ?>
