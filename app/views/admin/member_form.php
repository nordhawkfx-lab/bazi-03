<?php
$isEdit = !empty($member['id']);
$formAction = $isEdit ? "/actions/admin/members/" . urlencode($member['id']) . "/save" : "/actions/admin/members/create";

$heavenlyStems = [
  ['hanzi' => '甲', 'pinyin' => 'Jia', 'indonesian' => 'Kayu Yang'],
  ['hanzi' => '乙', 'pinyin' => 'Yi', 'indonesian' => 'Kayu Yin'],
  ['hanzi' => '丙', 'pinyin' => 'Bing', 'indonesian' => 'Api Yang'],
  ['hanzi' => '丁', 'pinyin' => 'Ding', 'indonesian' => 'Api Yin'],
  ['hanzi' => '戊', 'pinyin' => 'Wu', 'indonesian' => 'Tanah Yang'],
  ['hanzi' => '己', 'pinyin' => 'Ji', 'indonesian' => 'Tanah Yin'],
  ['hanzi' => '庚', 'pinyin' => 'Geng', 'indonesian' => 'Logam Yang'],
  ['hanzi' => '辛', 'pinyin' => 'Xin', 'indonesian' => 'Logam Yin'],
  ['hanzi' => '壬', 'pinyin' => 'Ren', 'indonesian' => 'Air Yang'],
  ['hanzi' => '癸', 'pinyin' => 'Gui', 'indonesian' => 'Air Yin'],
];
$earthlyBranches = [
  ['hanzi' => '子', 'pinyin' => 'Zi', 'indonesian' => 'Tikus'],
  ['hanzi' => '丑', 'pinyin' => 'Chou', 'indonesian' => 'Kerbau'],
  ['hanzi' => '寅', 'pinyin' => 'Yin', 'indonesian' => 'Macan'],
  ['hanzi' => '卯', 'pinyin' => 'Mao', 'indonesian' => 'Kelinci'],
  ['hanzi' => '辰', 'pinyin' => 'Chen', 'indonesian' => 'Naga'],
  ['hanzi' => '巳', 'pinyin' => 'Si', 'indonesian' => 'Ular'],
  ['hanzi' => '午', 'pinyin' => 'Wu', 'indonesian' => 'Kuda'],
  ['hanzi' => '未', 'pinyin' => 'Wei', 'indonesian' => 'Kambing'],
  ['hanzi' => '申', 'pinyin' => 'Shen', 'indonesian' => 'Monyet'],
  ['hanzi' => '酉', 'pinyin' => 'You', 'indonesian' => 'Ayam'],
  ['hanzi' => '戌', 'pinyin' => 'Xu', 'indonesian' => 'Anjing'],
  ['hanzi' => '亥', 'pinyin' => 'Hai', 'indonesian' => 'Babi'],
];
$currentNatalDayPillar = $member['natal_day_pillar'] ?? '';
$currentNatalStem = mb_substr($currentNatalDayPillar, 0, 1);
$currentNatalBranch = mb_substr($currentNatalDayPillar, 1, 1);
$accessPeriod = is_array($member['access_period'] ?? null) ? $member['access_period'] : [];
$currentAccessStart = (string)($accessPeriod['starts_on'] ?? ($member['access_start_date'] ?? ($defaultAccessStart ?? '')));
$currentRetention = (int)($accessPeriod['retention_months'] ?? ($member['retention_months'] ?? 12));
$currentAccessExpiry = (string)($accessPeriod['expires_on'] ?? '');
$isLegacyAccess = $isEdit && !isset($member['access_period']);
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

  <div class="form-action-bar" role="region" aria-label="Aksi simpan profil member">
    <div class="form-action-text">
      <strong><?= $isEdit ? 'Simpan perubahan profil' : 'Buat member baru' ?></strong>
      <span><?= $isEdit ? 'Identitas, BaZi, dan hak akses tersimpan bersama.' : 'Kredensial awal dibuat setelah akun tersimpan.' ?></span>
    </div>
    <div class="actions">
      <a href="/admin/members" class="btn">Batal</a>
      <button type="submit" class="btn btn-primary"><?= $isEdit ? 'Simpan Perubahan' : 'Buat Member Sekarang' ?></button>
    </div>
  </div>

  <div class="two-col">
    <div class="card">
      <h3>1. Identitas Akun</h3>

      <div class="field">
        <label for="name">Nama Lengkap Member *</label>
        <input type="text" id="name" name="name" required value="<?= htmlspecialchars($member['identity']['name'] ?? $member['name'] ?? '') ?>" placeholder="Nama lengkap...">
      </div>

      <div class="field">
        <label for="username">Username *</label>
        <input type="text" id="username" name="username" required minlength="4" maxlength="30" pattern="[A-Za-z0-9._-]{4,30}" autocomplete="username" value="<?= htmlspecialchars($member['username_normalized'] ?? $member['username'] ?? '') ?>" placeholder="username.member">
        <small style="color: var(--text-muted); display: block; margin-top: 4px;">4–30 karakter: huruf, angka, titik, underscore, atau strip. Huruf besar otomatis menjadi kecil.</small>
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
        <label>Pilar Hari Natal *</label>
        <input type="hidden" id="natal_day_pillar" name="natal_day_pillar" value="<?= htmlspecialchars($currentNatalDayPillar) ?>">
        <div class="two-col" style="gap: 12px;">
          <div>
            <label for="natal_heavenly_stem" style="color: var(--text);">Batang Langit</label>
            <select id="natal_heavenly_stem" required>
              <option value="" disabled <?= $currentNatalStem === '' ? 'selected' : '' ?>>Pilih batang...</option>
              <?php foreach ($heavenlyStems as $index => $stem): ?>
                <option
                  value="<?= htmlspecialchars($stem['hanzi']) ?>"
                  data-polarity="<?= $index % 2 === 0 ? 'yang' : 'yin' ?>"
                  <?= $currentNatalStem === $stem['hanzi'] ? 'selected' : '' ?>
                ><?= htmlspecialchars(sprintf('%s (%s) — %s', $stem['hanzi'], $stem['pinyin'], $stem['indonesian'])) ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div>
            <label for="natal_earthly_branch" style="color: var(--text);">Cabang Bumi</label>
            <select id="natal_earthly_branch" required <?= $currentNatalStem === '' ? 'disabled' : '' ?>>
              <option value="" disabled <?= $currentNatalBranch === '' ? 'selected' : '' ?>>Pilih cabang...</option>
              <?php foreach ($earthlyBranches as $index => $branch): ?>
                <option
                  value="<?= htmlspecialchars($branch['hanzi']) ?>"
                  data-polarity="<?= $index % 2 === 0 ? 'yang' : 'yin' ?>"
                  <?= $currentNatalBranch === $branch['hanzi'] ? 'selected' : '' ?>
                ><?= htmlspecialchars(sprintf('%s (%s) — %s', $branch['hanzi'], $branch['pinyin'], $branch['indonesian'])) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>
        <small style="color: var(--text-muted); display: block; margin-top: 6px;">Cabang Bumi otomatis disaring sesuai polaritas Yin/Yang Batang Langit, sehingga hanya 60 pasangan GanZhi yang valid.</small>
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

      <div class="field" style="margin-top: 12px;">
        <label for="ming_gua">Ming Gua / Kua (Ba Zhai Meja Kerja)</label>
        <?php
        $currentMingGua = $member['feng_shui_profile']['ming_gua'] ?? ($member['ming_gua'] ?? null);
        $birthProfile = is_array($member['birth_profile'] ?? null) ? $member['birth_profile'] : [];
        $currentBirthDate = $birthProfile['date'] ?? ($member['birth_date'] ?? '');
        $currentBirthTime = $birthProfile['time'] ?? ($member['birth_time'] ?? '');
        $currentBirthTimezone = $birthProfile['timezone'] ?? ($member['birth_timezone'] ?? '+07:00');
        $currentBirthPlace = $birthProfile['place'] ?? ($member['birth_place'] ?? '');
        ?>
        <div style="background:#0d1117; border:1px solid var(--border); border-radius:6px; padding:12px; margin-bottom:10px;">
          <div class="two-col" style="gap: 12px;">
            <div>
              <label for="kua_birth_date" style="color: var(--text);">Tanggal Lahir Masehi</label>
              <input type="date" id="kua_birth_date" name="birth_date" min="1900-01-01" max="2100-12-31" value="<?= htmlspecialchars((string)$currentBirthDate) ?>" style="width:100%; padding:9px 12px; background:#010409; border:1px solid var(--border); border-radius:6px; color:var(--heading);">
            </div>
            <div>
              <label for="kua_sex" style="color: var(--text);">Gender untuk Rumus Kua</label>
              <select id="kua_sex" style="width:100%; padding:9px 12px; background:#010409; border:1px solid var(--border); border-radius:6px; color:var(--heading);">
                <option value="M">Laki-laki</option>
                <option value="F">Perempuan</option>
              </select>
            </div>
          </div>
          <div class="two-col" style="gap: 12px; margin-top:10px;">
            <div>
              <label for="kua_birth_time" style="color: var(--text);">Jam Lahir</label>
              <input type="time" id="kua_birth_time" name="birth_time" value="<?= htmlspecialchars((string)$currentBirthTime) ?>" style="width:100%; padding:9px 12px; background:#010409; border:1px solid var(--border); border-radius:6px; color:var(--heading);">
              <small style="color: var(--text-muted); display:block; margin-top:4px;">Wajib untuk tanggal 3-5 Februari.</small>
            </div>
            <div>
              <label for="kua_utc_offset" style="color: var(--text);">Zona Waktu Lahir</label>
              <select id="kua_utc_offset" name="birth_timezone" style="width:100%; padding:9px 12px; background:#010409; border:1px solid var(--border); border-radius:6px; color:var(--heading);">
                <option value="+07:00" <?= $currentBirthTimezone === '+07:00' ? 'selected' : '' ?>>WIB / Bangkok / Jakarta (UTC+7)</option>
                <option value="+08:00" <?= $currentBirthTimezone === '+08:00' ? 'selected' : '' ?>>WITA / China / Singapore (UTC+8)</option>
                <option value="+09:00" <?= $currentBirthTimezone === '+09:00' ? 'selected' : '' ?>>WIT / Jepang / Korea (UTC+9)</option>
              </select>
            </div>
          </div>
          <div style="margin-top:10px;">
            <label for="birth_place" style="color: var(--text);">Lokasi Lahir</label>
            <input type="text" id="birth_place" name="birth_place" maxlength="120" value="<?= htmlspecialchars((string)$currentBirthPlace) ?>" placeholder="Contoh: Jakarta, Indonesia" style="width:100%; padding:9px 12px; background:#010409; border:1px solid var(--border); border-radius:6px; color:var(--heading);">
          </div>
          <div style="display:flex; align-items:center; gap:10px; flex-wrap:wrap; margin-top:10px;">
            <button type="button" id="calculate_ming_gua" class="btn btn-sm">Hitung & Simpan Kua</button>
            <span id="ming_gua_calc_status" style="color: var(--text-muted); font-size:0.82rem;">Basis tahun ikut Li Chun. Contoh: Januari 2014 dihitung sebagai tahun solar 2013.</span>
          </div>
        </div>
        <select id="ming_gua" name="ming_gua">
          <option value="" <?= ($currentMingGua === null || $currentMingGua === '') ? 'selected' : '' ?>>-- Belum Ditetapkan (Manual Admin) --</option>
          <option value="1" <?= (string)$currentMingGua === '1' ? 'selected' : '' ?>>1 — Kan — Grup Timur</option>
          <option value="2" <?= (string)$currentMingGua === '2' ? 'selected' : '' ?>>2 — Kun — Grup Barat</option>
          <option value="3" <?= (string)$currentMingGua === '3' ? 'selected' : '' ?>>3 — Zhen — Grup Timur</option>
          <option value="4" <?= (string)$currentMingGua === '4' ? 'selected' : '' ?>>4 — Xun — Grup Timur</option>
          <option value="6" <?= (string)$currentMingGua === '6' ? 'selected' : '' ?>>6 — Qian — Grup Barat</option>
          <option value="7" <?= (string)$currentMingGua === '7' ? 'selected' : '' ?>>7 — Dui — Grup Barat</option>
          <option value="8" <?= (string)$currentMingGua === '8' ? 'selected' : '' ?>>8 — Gen — Grup Barat</option>
          <option value="9" <?= (string)$currentMingGua === '9' ? 'selected' : '' ?>>9 — Li — Grup Timur</option>
        </select>
        <small style="color: var(--text-muted); display: block; margin-top: 4px;">Admin bisa hitung otomatis di atas atau pilih manual. Yang disimpan hanya angka Ming Gua/Kua.</small>
      </div>

    </div>
  </div>

  <section class="card" aria-labelledby="access-period-title">
    <h3 id="access-period-title">3. Masa Akses Akun</h3>
    <p class="section-intro">Tentukan kapan akun mulai aktif dan berapa lama member dapat login.</p>

    <?php if ($isLegacyAccess): ?>
      <div class="alert alert-warning">Akun lama ini belum memiliki batas waktu. Menyimpan formulir akan menerapkan periode yang dipilih di bawah.</div>
    <?php endif; ?>

    <div class="access-period-grid">
      <div class="field">
        <label for="access_start_date">Start date *</label>
        <input type="date" id="access_start_date" name="access_start_date" required value="<?= htmlspecialchars($currentAccessStart) ?>" data-access-start>
        <small>Tanggal pertama akun boleh digunakan.</small>
      </div>

      <fieldset class="retention-fieldset">
        <legend>Retention *</legend>
        <div class="retention-options">
          <?php foreach ([6, 12, 24] as $months): ?>
            <label class="retention-option">
              <input type="radio" name="retention_months" value="<?= $months ?>" <?= $currentRetention === $months ? 'checked' : '' ?> required data-access-retention>
              <span><strong><?= $months ?> bulan</strong><small><?= $months === 12 ? 'Standar' : ($months === 24 ? 'Jangka panjang' : 'Jangka pendek') ?></small></span>
            </label>
          <?php endforeach; ?>
        </div>
      </fieldset>
    </div>

    <p class="access-expiry-preview" data-access-expiry data-initial-expiry="<?= htmlspecialchars($currentAccessExpiry) ?>" aria-live="polite"></p>
  </section>

  <section class="card" aria-labelledby="entitlements-title">
    <h3 id="entitlements-title">4. Hak Akses Section &amp; Konten Panduan</h3>
    <p class="section-intro">Pilih modul yang dapat diakses oleh member ini pada portal.</p>

    <div class="entitlement-groups">
      <?php
      $memberSections = is_array($member['sections'] ?? null) ? $member['sections'] : [];
      foreach (\App\Admin\MemberSectionCatalog::groupedOptions() as $groupKey => $group): ?>
        <fieldset class="entitlement-group entitlement-group-<?= htmlspecialchars($groupKey) ?>">
          <legend><?= htmlspecialchars($group['label']) ?></legend>
          <p><?= htmlspecialchars($group['description']) ?></p>
          <div class="entitlement-options">
            <?php foreach ($group['options'] as $secKey => $secTitle): ?>
              <label class="entitlement-option">
                <input type="checkbox" name="sections[]" value="<?= htmlspecialchars($secKey) ?>" <?= in_array($secKey, $memberSections, true) ? 'checked' : '' ?>>
                <span><?= htmlspecialchars($secTitle) ?></span>
              </label>
            <?php endforeach; ?>
          </div>
        </fieldset>
      <?php endforeach; ?>
    </div>
  </section>

  <div style="display: flex; gap: 12px; align-items: center;">
    <button type="submit" class="btn btn-primary"><?= $isEdit ? 'Simpan Perubahan' : 'Buat Member Sekarang' ?></button>
    <a href="/admin/members" class="btn">Batal</a>
  </div>
</form>
