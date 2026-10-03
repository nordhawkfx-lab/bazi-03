<?php
$isEdit = !empty($member['id']);
$formAction = $isEdit ? "/actions/admin/members/" . urlencode($member['id']) . "/save" : "/actions/admin/members/create";
?>

<div style="margin-bottom: 20px;">
  <a href="/admin/members">&larr; Kembali ke Daftar Member</a>
  <h1 style="margin-top: 8px;"><?= $isEdit ? 'Edit Profil Member' : 'Tambah Member Baru' ?></h1>
  <p style="color: var(--text-muted); font-size: 0.9rem;">
    <?= $isEdit ? 'Perbarui data identitas, pilar natal, atau hak section member.' : 'Buat akun member baru. Kredensial awal akan dibuat otomatis dan ditampilkan sekali.' ?>
  </p>
</div>

<?php if (!empty($conflict)): ?>
  <div class="card" style="border: 2px solid var(--red); background: rgba(248, 81, 73, 0.05); margin-bottom: 24px;">
    <div style="display:flex; align-items:center; gap:8px; color:var(--red); font-weight:bold; margin-bottom:8px;">
      <span style="font-size:1.2rem;">&#9888;</span> KONFLIK VERSI (HTTP 409)
    </div>
    <p style="color: var(--text); font-size: 0.95rem; margin-bottom: 12px;">
      Data member ini telah diperbarui oleh admin lain sejak formulir Anda dibuka. Nilai input Anda tetap dipertahankan pada formulir di bawah ini. Harap periksa perbedaan dengan data saat ini di server lalu kirim ulang dengan versi terbaru.
    </p>
    <div style="background:#0d1117; padding:12px; border-radius:6px; font-size:0.85rem; border:1px solid var(--border);">
      <div>Versi yang Anda kirim: <strong>v<?= (int)($conflict['expected_version'] ?? 0) ?></strong></div>
      <div>Versi saat ini di server: <strong>v<?= (int)($conflict['current_version'] ?? 0) ?></strong></div>
    </div>
  </div>
<?php endif; ?>

<form action="<?= $formAction ?>" method="POST">
  <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken ?? '') ?>">
  <?php if ($isEdit): ?>
    <input type="hidden" name="expected_profile_version" value="<?= (int)($member['profile_version'] ?? 1) ?>">
  <?php endif; ?>

  <div class="two-col">
    <div class="card">
      <h3>1. Identitas Akun</h3>

      <div class="field">
        <label for="name">Nama Lengkap Member *</label>
        <input type="text" id="name" name="name" required value="<?= htmlspecialchars($member['identity']['name'] ?? $member['name'] ?? '') ?>" placeholder="Nama lengkap...">
      </div>

      <div class="field">
        <label for="username">Username *</label>
        <input type="text" id="username" name="username" required <?= $isEdit ? 'readonly style="opacity:0.7;"' : '' ?> value="<?= htmlspecialchars($member['username_normalized'] ?? $member['username'] ?? '') ?>" placeholder="username.member">
        <small style="color: var(--text-muted); display: block; margin-top: 4px;">Huruf kecil, angka, titik atau strip. <?= $isEdit ? '(Username tidak dapat diubah)' : '' ?></small>
      </div>

      <div class="field">
        <label for="email">Alamat Email *</label>
        <input type="email" id="email" name="email" required value="<?= htmlspecialchars($member['identity']['email'] ?? $member['email'] ?? '') ?>" placeholder="email@domain.com">
      </div>

      <div class="field">
        <label style="display:flex; align-items:center; gap:8px; cursor:pointer;">
          <input type="checkbox" name="active" value="1" <?= (!isset($member['active']) || !empty($member['active'])) ? 'checked' : '' ?>>
          <span>Status Akun Aktif</span>
        </label>
      </div>
    </div>

    <div class="card">
      <h3>2. Konfigurasi BaZi</h3>

      <div class="field">
        <label for="natal_day_pillar">Pilar Hari Natal (Natal Day Pillar) *</label>
        <input type="text" id="natal_day_pillar" name="natal_day_pillar" required value="<?= htmlspecialchars($member['natal_day_pillar'] ?? '') ?>" placeholder="Contoh: 甲子">
        <small style="color: var(--text-muted); display: block; margin-top: 4px;">Dua karakter GanZhi (Batang + Cabang hari lahir).</small>
      </div>

      <div class="two-col" style="gap: 12px;">
        <div class="field">
          <label for="yong_shen">Yong Shen (Elemen Bermanfaat) *</label>
          <select id="yong_shen" name="yong_shen[]" required>
            <?php
            $currentYong = is_array($member['yong_shen'] ?? null) ? ($member['yong_shen'][0] ?? '') : '';
            $elements = ['wood' => 'Kayu (Wood)', 'fire' => 'Api (Fire)', 'earth' => 'Tanah (Earth)', 'metal' => 'Logam (Metal)', 'water' => 'Air (Water)'];
            foreach ($elements as $key => $lbl): ?>
              <option value="<?= $key ?>" <?= $currentYong === $key ? 'selected' : '' ?>><?= $lbl ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="field">
          <label for="ji_shen">Ji Shen (Elemen Pantangan) *</label>
          <select id="ji_shen" name="ji_shen[]" required>
            <?php
            $currentJi = is_array($member['ji_shen'] ?? null) ? ($member['ji_shen'][0] ?? '') : '';
            foreach ($elements as $key => $lbl): ?>
              <option value="<?= $key ?>" <?= $currentJi === $key ? 'selected' : '' ?>><?= $lbl ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <div class="alert alert-warning" style="margin-top: 12px; font-size: 0.85rem;">
        <strong>Perhatian:</strong> Perubahan pilar natal atau Yong/Ji akan secara otomatis mereset status verifikasi menjadi <em>unverified</em>.
      </div>
    </div>
  </div>

  <div class="card">
    <h3>3. Hak Akses Section & Konten Panduan</h3>
    <p style="color: var(--text-muted); font-size: 0.9rem; margin-bottom: 16px;">
      Pilih modul yang dapat diakses oleh member ini pada portal:
    </p>

    <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: 12px;">
      <?php
      $memberSections = $member['sections'] ?? [];
      $availableSections = [
        'hari_bisnis' => 'Kalender Hari Bisnis',
        'beramal' => 'Kalender Beramal',
        'tian_yi' => 'Bintang Tian Yi',
        'tai_ji' => 'Bintang Tai Ji',
        'wen_chang' => 'Bintang Wen Chang',
        'lu_shen' => 'Bintang Lu Shen',
        'yang_ren' => 'Bintang Yang Ren',
        'hong_yan' => 'Bintang Hong Yan',
        'remedy_bisnis' => 'Panduan Remedy Bisnis',
        'remedy_relasi' => 'Panduan Remedy Relasi',
      ];
      foreach ($availableSections as $secKey => $secTitle): ?>
        <label style="display:flex; align-items:center; gap:8px; cursor:pointer; background:#0d1117; padding:8px 12px; border-radius:6px; border:1px solid var(--border);">
          <input type="checkbox" name="sections[]" value="<?= $secKey ?>" <?= in_array($secKey, $memberSections, true) ? 'checked' : '' ?>>
          <span style="font-size:0.9rem;"><?= htmlspecialchars($secTitle) ?></span>
        </label>
      <?php endforeach; ?>
    </div>
  </div>

  <div style="display: flex; gap: 12px; align-items: center;">
    <button type="submit" class="btn btn-primary"><?= $isEdit ? 'Simpan Perubahan' : 'Buat Member Sekarang' ?></button>
    <a href="/admin/members" class="btn">Batal</a>
  </div>
</form>
