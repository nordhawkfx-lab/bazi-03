<?php if (!empty($displayPassword)): ?>
  <div class="display-credential-box">
    <div style="font-weight: bold; color: var(--gold); margin-bottom: 6px;">
      KREDENSIAL ANGGOTA BARU / RESET (SEKALI TAMPIL):
    </div>
    <p style="font-size: 0.9rem; margin-bottom: 12px; color: var(--text);">
      Harap salin kata sandi ini sekarang. Sistem <strong>tidak pernah menyimpan kata sandi ini dalam plaintext</strong> dan tidak akan menampilkannya lagi pada halaman atau log berikutnya.
    </p>
    <div style="display:flex; align-items:center; gap:12px;">
      <span class="code-display"><?= htmlspecialchars($displayPassword) ?></span>
    </div>
  </div>
<?php endif; ?>

<?php if (!empty($bulkImportResult['credentials']) && is_array($bulkImportResult['credentials'])): ?>
  <section class="display-credential-box" aria-labelledby="bulk-result-title">
    <div class="bulk-result-head">
      <div>
        <h2 id="bulk-result-title" style="margin-bottom:4px;">Impor selesai: <?= count($bulkImportResult['credentials']) ?> member dibuat</h2>
        <p style="font-size:.88rem;">Simpan kredensial sekarang. Daftar ini hanya tampil sekali.</p>
      </div>
      <button type="button" class="btn btn-primary" data-download-import-credentials>Unduh Kredensial JSON</button>
    </div>
    <div style="overflow-x:auto;">
      <table class="data-table bulk-credential-table">
        <thead><tr><th>Member</th><th>Username</th><th>Password awal</th><th>Email undangan</th></tr></thead>
        <tbody>
          <?php foreach ($bulkImportResult['credentials'] as $credential): ?>
            <?php
              $invite = (string)($credential['invitation_status'] ?? 'disabled');
              $inviteLabel = $invite === 'sent' ? 'Terkirim' : ($invite === 'failed' ? 'Gagal' : 'Nonaktif');
            ?>
            <tr data-import-credential
                data-name="<?= htmlspecialchars((string)($credential['name'] ?? ''), ENT_QUOTES) ?>"
                data-username="<?= htmlspecialchars((string)($credential['username'] ?? ''), ENT_QUOTES) ?>"
                data-email="<?= htmlspecialchars((string)($credential['email'] ?? ''), ENT_QUOTES) ?>"
                data-password="<?= htmlspecialchars((string)($credential['password'] ?? ''), ENT_QUOTES) ?>"
                data-invitation-status="<?= htmlspecialchars($invite, ENT_QUOTES) ?>">
              <td><?= htmlspecialchars((string)($credential['name'] ?? '')) ?><br><small style="color:var(--text-muted);"><?= htmlspecialchars((string)($credential['email'] ?? '')) ?></small></td>
              <td><?= htmlspecialchars((string)($credential['username'] ?? '')) ?></td>
              <td><span class="code-display"><?= htmlspecialchars((string)($credential['password'] ?? '')) ?></span></td>
              <td><span class="badge <?= $invite === 'sent' ? 'badge-active' : ($invite === 'failed' ? 'badge-inactive' : '') ?>"><?= htmlspecialchars($inviteLabel) ?></span></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </section>
<?php elseif (($importStatus ?? null) === 'credential_error'): ?>
  <div class="alert alert-error">Akun dari file berhasil dibuat, tetapi daftar password awal tidak dapat ditampilkan. Jangan impor ulang file; gunakan Reset Password pada akun terkait.</div>
<?php endif; ?>

<?php if (($invitationStatus ?? null) === 'sent'): ?>
  <div class="alert alert-success">Akun berhasil dibuat. Email undangan sudah diterima oleh layanan pengiriman.</div>
<?php elseif (($invitationStatus ?? null) === 'failed'): ?>
  <div class="alert alert-error">Akun berhasil dibuat, tetapi email undangan gagal dikirim. Salin kredensial sekali-tampil di atas dan kirim melalui kanal privat.</div>
<?php elseif (($invitationStatus ?? null) === 'disabled'): ?>
  <div class="alert">Akun berhasil dibuat. Pengiriman email sedang nonaktif; kirim kredensial melalui kanal privat.</div>
<?php elseif (($invitationStatus ?? null) === 'credential_error'): ?>
  <div class="alert alert-error">Akun berhasil dibuat, tetapi password awal tidak dapat ditampilkan. Jangan membuat akun ulang; gunakan aksi Reset Password.</div>
<?php endif; ?>

<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; flex-wrap: wrap; gap: 12px;">
  <div>
    <h1 style="margin: 0;">Manajemen Member</h1>
    <p style="color: var(--text-muted); font-size: 0.9rem;">Daftar seluruh member aktif dan nonaktif.</p>
  </div>
  <div class="actions">
    <a href="/admin/members/import" class="btn">Impor JSON</a>
    <a href="/admin/members/new" class="btn btn-primary">+ Buat Member Baru</a>
  </div>
</div>

<div class="card" style="padding: 16px 20px; margin-bottom: 20px;">
  <form action="/admin/members" method="GET" style="display: flex; gap: 12px; flex-wrap: wrap; align-items: flex-end;">
    <div style="flex: 2; min-width: 200px;">
      <label style="font-size: 0.8rem; font-weight: 600; color: var(--text-muted);">Cari Nama / Username</label>
      <input type="text" name="q" value="<?= htmlspecialchars($filters['q'] ?? '') ?>" placeholder="Cari nama atau username..." style="width:100%; padding:8px 12px; background:#0d1117; border:1px solid var(--border); border-radius:6px; color:var(--heading);">
    </div>

    <div style="flex: 1; min-width: 130px;">
      <label style="font-size: 0.8rem; font-weight: 600; color: var(--text-muted);">Status</label>
      <select name="status" style="width:100%; padding:8px 12px; background:#0d1117; border:1px solid var(--border); border-radius:6px; color:var(--heading);">
        <option value="all" <?= ($filters['status'] ?? '') === 'all' ? 'selected' : '' ?>>Semua Status</option>
        <option value="active" <?= ($filters['status'] ?? '') === 'active' ? 'selected' : '' ?>>Aktif</option>
        <option value="inactive" <?= ($filters['status'] ?? '') === 'inactive' ? 'selected' : '' ?>>Nonaktif</option>
      </select>
    </div>

    <div style="flex: 1; min-width: 140px;">
      <label style="font-size: 0.8rem; font-weight: 600; color: var(--text-muted);">Urutan</label>
      <select name="sort" style="width:100%; padding:8px 12px; background:#0d1117; border:1px solid var(--border); border-radius:6px; color:var(--heading);">
        <option value="updated" <?= ($filters['sort'] ?? '') === 'updated' ? 'selected' : '' ?>>Terakhir Diperbarui</option>
        <option value="name" <?= ($filters['sort'] ?? '') === 'name' ? 'selected' : '' ?>>Nama</option>
        <option value="username" <?= ($filters['sort'] ?? '') === 'username' ? 'selected' : '' ?>>Username</option>
      </select>
    </div>

    <div style="display:flex; gap:8px;">
      <button type="submit" class="btn">Filter</button>
      <?php if (!empty($filters['q']) || ($filters['status'] ?? 'all') !== 'all' || ($filters['sort'] ?? 'updated') !== 'updated'): ?>
        <a href="/admin/members" class="btn" style="color:var(--text-muted);">Reset</a>
      <?php endif; ?>
    </div>
  </form>
</div>

<?php if (empty($members['items'])): ?>
  <div class="card" style="text-align: center; padding: 40px 20px;">
    <h3 style="color: var(--text-muted); margin-bottom: 8px;">Tidak ada member yang cocok</h3>
    <p style="color: var(--text-muted); font-size: 0.9rem; margin-bottom: 16px;">
      Tidak ditemukan data member sesuai kriteria filter yang Anda tentukan.
    </p>
    <a href="/admin/members" class="btn">Hapus Filter</a>
  </div>
<?php else: ?>
  <div class="card" style="padding: 0; overflow-x: auto;">
    <table class="data-table">
      <thead>
        <tr>
          <th>Member</th>
          <th>Pilar Natal</th>
          <th>Yong / Ji</th>
          <th>Status</th>
          <th>Versi</th>
          <th style="text-align: right;">Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($members['items'] as $m): ?>
          <tr>
            <td>
              <div style="font-weight: 600; color: var(--heading);"><?= htmlspecialchars($m['identity']['name'] ?? '') ?></div>
              <small style="color: var(--text-muted);"><?= htmlspecialchars($m['username_normalized'] ?? '') ?> &bull; <?= htmlspecialchars($m['identity']['email'] ?? '') ?></small>
            </td>
            <td>
              <span style="font-size: 1.1rem; font-weight: bold;"><?= htmlspecialchars($m['natal_day_pillar'] ?? '-') ?></span>
            </td>
            <td>
              <small>Yong: <strong><?= htmlspecialchars(implode(', ', $m['yong_shen'] ?? [])) ?></strong></small><br>
              <small>Ji: <strong><?= htmlspecialchars(implode(', ', $m['ji_shen'] ?? [])) ?></strong></small>
            </td>
            <td>
              <?php if (!empty($m['active'])): ?>
                <span class="badge badge-active">Aktif</span>
              <?php else: ?>
                <span class="badge badge-inactive">Nonaktif</span>
              <?php endif; ?>
            </td>
            <td>
              <small style="color:var(--text-muted);">v<?= (int)($m['profile_version'] ?? 1) ?></small>
            </td>
            <td style="text-align: right;">
              <div class="actions" style="justify-content: flex-end;">
                <a href="/admin/members/<?= urlencode($m['id']) ?>/preview" class="btn btn-sm">Pratinjau</a>
                <a href="/admin/members/<?= urlencode($m['id']) ?>/edit" class="btn btn-sm">Edit</a>

                <!-- Toggle aktivasi (Owner & Asisten) -->
                <form action="/actions/admin/members/<?= urlencode($m['id']) ?>/activation" method="POST" style="display:inline;" data-confirm="Ubah status aktivasi akun ini?">
                  <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken ?? '') ?>">
                  <input type="hidden" name="expected_profile_version" value="<?= (int)($m['profile_version'] ?? 1) ?>">
                  <input type="hidden" name="active" value="<?= !empty($m['active']) ? '0' : '1' ?>">
                  <button type="submit" class="btn btn-sm">
                    <?= !empty($m['active']) ? 'Nonaktifkan' : 'Aktifkan' ?>
                  </button>
                </form>

                <?php if (($currentAdmin['role'] ?? '') === 'owner'): ?>
                  <!-- Reset password (Owner only) -->
                  <form action="/actions/admin/members/<?= urlencode($m['id']) ?>/reset-password" method="POST" style="display:inline;" data-confirm="PERINGATAN: Reset password akan mencabut seluruh sesi login member ini dan menghasilkan password baru. Lanjutkan?">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken ?? '') ?>">
                    <input type="hidden" name="expected_profile_version" value="<?= (int)($m['profile_version'] ?? 1) ?>">
                    <button type="submit" class="btn btn-sm" style="color:var(--gold);">Reset Password</button>
                  </form>

                  <!-- Soft delete (Owner only) -->
                  <form action="/actions/admin/members/<?= urlencode($m['id']) ?>/delete" method="POST" style="display:inline;" data-confirm="PERINGATAN: Akun ini akan di-soft-delete selama 30 hari sebelum dipurge permanen. Lanjutkan?">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken ?? '') ?>">
                    <input type="hidden" name="expected_profile_version" value="<?= (int)($m['profile_version'] ?? 1) ?>">
                    <button type="submit" class="btn btn-sm btn-danger">Hapus</button>
                  </form>
                <?php endif; ?>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <?php if (($members['total_pages'] ?? 1) > 1): ?>
    <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 16px;">
      <span style="font-size: 0.85rem; color: var(--text-muted);">
        Halaman <?= (int)$members['page'] ?> dari <?= (int)$members['total_pages'] ?> (Total <?= (int)$members['total'] ?> member)
      </span>
      <div class="actions">
        <?php if ($members['page'] > 1): ?>
          <a href="/admin/members?page=<?= $members['page'] - 1 ?>&q=<?= urlencode($filters['q'] ?? '') ?>&status=<?= urlencode($filters['status'] ?? '') ?>" class="btn btn-sm">&laquo; Sebelumnya</a>
        <?php endif; ?>
        <?php if ($members['page'] < $members['total_pages']): ?>
          <a href="/admin/members?page=<?= $members['page'] + 1 ?>&q=<?= urlencode($filters['q'] ?? '') ?>&status=<?= urlencode($filters['status'] ?? '') ?>" class="btn btn-sm">Berikutnya &raquo;</a>
        <?php endif; ?>
      </div>
    </div>
  <?php endif; ?>
<?php endif; ?>
