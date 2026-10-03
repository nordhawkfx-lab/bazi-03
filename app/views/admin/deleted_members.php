<div style="margin-bottom: 20px;">
  <a href="/admin/members">&larr; Kembali ke Daftar Member</a>
  <h1 style="margin-top: 8px;">Member Terhapus (Soft-Delete)</h1>
  <p style="color: var(--text-muted); font-size: 0.9rem;">
    Akun di bawah ini berstatus soft-delete dan memiliki masa pemulihan 30 hari sebelum dipurge permanen dari sistem.
  </p>
</div>

<?php if (empty($deletedMembers)): ?>
  <div class="card" style="text-align: center; padding: 40px 20px;">
    <h3 style="color: var(--text-muted); margin-bottom: 8px;">Tidak ada akun yang di-soft-delete</h3>
    <p style="color: var(--text-muted); font-size: 0.9rem;">
      Seluruh member dalam keadaan normal atau telah selesai dipurge.
    </p>
  </div>
<?php else: ?>
  <div class="card" style="padding: 0; overflow-x: auto;">
    <table class="data-table">
      <thead>
        <tr>
          <th>Member</th>
          <th>Tanggal Dihapus (UTC)</th>
          <th>Batas Pemulihan</th>
          <th>Sisa Hari</th>
          <th style="text-align: right;">Aksi Pemulihan</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($deletedMembers as $m): ?>
          <tr>
            <td>
              <div style="font-weight: 600; color: var(--heading);"><?= htmlspecialchars($m['identity']['name'] ?? '') ?></div>
              <small style="color: var(--text-muted);"><?= htmlspecialchars($m['username_normalized'] ?? '') ?></small>
            </td>
            <td><?= htmlspecialchars($m['deleted_at'] ?? '-') ?></td>
            <td><?= htmlspecialchars($m['purge_after'] ?? '-') ?></td>
            <td>
              <span class="badge <?= ($m['days_left_until_purge'] ?? 0) <= 5 ? 'badge-inactive' : 'badge-owner' ?>">
                <?= (int)($m['days_left_until_purge'] ?? 0) ?> hari lagi
              </span>
            </td>
            <td style="text-align: right;">
              <form action="/actions/admin/members/<?= urlencode($m['id']) ?>/restore" method="POST" style="display:inline;" onsubmit="return confirm('Pulihkan akun member ini sekarang?');">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken ?? '') ?>">
                <input type="hidden" name="expected_profile_version" value="<?= (int)($m['profile_version'] ?? 1) ?>">
                <button type="submit" class="btn btn-sm btn-primary">Pulihkan Akun</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
<?php endif; ?>
