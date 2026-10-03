<div class="card" style="border: 2px solid var(--green); background: rgba(63, 185, 80, 0.05); margin-bottom: 24px;">
  <div style="display:flex; justify-content:space-between; align-items:flex-start; flex-wrap:wrap; gap:12px;">
    <div>
      <span class="badge badge-active" style="margin-bottom: 6px;">MODE PRATINJAU BACA-SAJA</span>
      <h2 style="margin: 4px 0; color: var(--heading);"><?= htmlspecialchars($preview['preview_banner'] ?? '') ?></h2>
      <p style="color: var(--text-muted); font-size: 0.9rem;">
        Diakses oleh Admin ID: <strong><?= htmlspecialchars($preview['previewed_by']['admin_id'] ?? '') ?></strong> (<?= htmlspecialchars(strtoupper($preview['previewed_by']['role'] ?? '')) ?>) pada <?= htmlspecialchars($preview['previewed_at'] ?? '') ?> UTC.
      </p>
    </div>
    <a href="/admin/members" class="btn">Tutup Pratinjau</a>
  </div>
</div>

<div class="two-col">
  <div class="card">
    <h3>Profil Member</h3>
    <table class="data-table">
      <tr>
        <th style="width: 140px;">Nama</th>
        <td><?= htmlspecialchars($member['identity']['name'] ?? '') ?></td>
      </tr>
      <tr>
        <th>Username</th>
        <td><code><?= htmlspecialchars($member['username_normalized'] ?? '') ?></code></td>
      </tr>
      <tr>
        <th>Email</th>
        <td><?= htmlspecialchars($member['identity']['email'] ?? '') ?></td>
      </tr>
      <tr>
        <th>Status Akun</th>
        <td>
          <span class="badge <?= !empty($member['active']) ? 'badge-active' : 'badge-inactive' ?>">
            <?= !empty($member['active']) ? 'Aktif' : 'Nonaktif' ?>
          </span>
        </td>
      </tr>
      <tr>
        <th>Versi Profil</th>
        <td>v<?= (int)($member['profile_version'] ?? 1) ?> (Auth v<?= (int)($member['auth_version'] ?? 1) ?>)</td>
      </tr>
      <tr>
        <th>Verifikasi</th>
        <td>
          <span class="badge <?= ($member['verification']['status'] ?? '') === 'verified' ? 'badge-active' : 'badge-inactive' ?>">
            <?= htmlspecialchars(ucfirst($member['verification']['status'] ?? 'unverified')) ?>
          </span>
          <?php if (!empty($member['verification']['analyzed_by'])): ?>
            <small style="display:block; color:var(--text-muted);">Oleh: <?= htmlspecialchars($member['verification']['analyzed_by']) ?></small>
          <?php endif; ?>
        </td>
      </tr>
    </table>
  </div>

  <div class="card">
    <h3>Parameter BaZi & Entitlement</h3>
    <table class="data-table">
      <tr>
        <th style="width: 160px;">Pilar Hari Natal</th>
        <td><strong style="font-size: 1.2rem;"><?= htmlspecialchars($member['natal_day_pillar'] ?? '-') ?></strong></td>
      </tr>
      <tr>
        <th>Yong Shen (Bermanfaat)</th>
        <td><span style="color:var(--green); font-weight:600;"><?= htmlspecialchars(implode(', ', $member['yong_shen'] ?? [])) ?></span></td>
      </tr>
      <tr>
        <th>Ji Shen (Pantangan)</th>
        <td><span style="color:var(--red); font-weight:600;"><?= htmlspecialchars(implode(', ', $member['ji_shen'] ?? [])) ?></span></td>
      </tr>
      <tr>
        <th>Section Aktif</th>
        <td>
          <?php if (!empty($member['sections'])): ?>
            <ul style="padding-left: 18px; margin: 0;">
              <?php foreach ($member['sections'] as $sec): ?>
                <li><?= htmlspecialchars($sec) ?></li>
              <?php endforeach; ?>
            </ul>
          <?php else: ?>
            <span style="color: var(--text-muted);">Tidak ada section aktif.</span>
          <?php endif; ?>
        </td>
      </tr>
    </table>
  </div>
</div>

<div class="card" style="text-align: center; padding: 24px;">
  <p style="color: var(--text-muted); font-size: 0.9rem; margin-bottom: 12px;">
    Seluruh aksi operasional member (pembuatan PDF, token sesi member, polling live revocation) dinonaktifkan dalam mode pratinjau ini.
  </p>
  <a href="/admin/members/<?= urlencode($member['id']) ?>/edit" class="btn btn-primary">Edit Member Ini</a>
</div>
