<?php
$statusLabels = [
    'sending' => 'Diproses',
    'accepted' => 'Diterima Resend',
    'sent' => 'Dikirim',
    'delivered' => 'Sampai',
    'delayed' => 'Tertunda',
    'bounced' => 'Memantul',
    'complained' => 'Ditandai spam',
    'suppressed' => 'Diblokir',
    'failed' => 'Gagal',
];
$formatWib = static function (?string $iso): string {
    if (!$iso) {
        return '—';
    }
    try {
        return (new DateTimeImmutable($iso))->setTimezone(new DateTimeZone('Asia/Jakarta'))->format('d M Y, H:i') . ' WIB';
    } catch (Throwable) {
        return $iso;
    }
};
?>
<div style="display:flex;justify-content:space-between;align-items:end;gap:20px;margin-bottom:24px">
  <div>
    <p style="margin:0 0 6px;color:var(--text-muted);font-size:.85rem;letter-spacing:.08em;text-transform:uppercase">Operasional</p>
    <h1 style="margin:0">Riwayat Email</h1>
    <p style="margin:8px 0 0;color:var(--text-muted)">Maksimal 100 pengiriman terbaru. Kode OTP dan password tidak disimpan.</p>
  </div>
</div>

<?php if (empty($emailLogs)): ?>
  <div class="card"><p>Belum ada email yang dikirim.</p></div>
<?php else: ?>
  <div style="display:grid;gap:12px">
    <?php foreach ($emailLogs as $email): ?>
      <?php $status = (string)($email['status'] ?? 'sending'); ?>
      <article class="card" style="padding:20px">
        <div style="display:flex;justify-content:space-between;gap:18px;align-items:start;flex-wrap:wrap">
          <div style="min-width:260px;flex:1">
            <div style="font-size:.78rem;color:var(--text-muted);text-transform:uppercase;letter-spacing:.08em;margin-bottom:7px">
              <?= htmlspecialchars($formatWib($email['requested_at'] ?? null)) ?>
            </div>
            <h2 style="font-size:1.05rem;margin:0 0 8px"><?= htmlspecialchars($email['subject'] ?? '') ?></h2>
            <div><strong>Ke:</strong> <?= htmlspecialchars($email['recipient'] ?? '') ?></div>
            <p style="margin:10px 0 0;color:var(--text-muted);line-height:1.55"><?= htmlspecialchars($email['content_summary'] ?? '') ?></p>
          </div>
          <div style="min-width:190px">
            <span class="badge" style="margin-bottom:8px"><?= htmlspecialchars($statusLabels[$status] ?? ucfirst($status)) ?></span>
            <div style="font-size:.82rem;color:var(--text-muted);line-height:1.6">
              Update: <?= htmlspecialchars($formatWib($email['last_event_at'] ?? null)) ?><br>
              ID Resend: <?= htmlspecialchars($email['provider_id'] ?? '—') ?>
            </div>
          </div>
        </div>
        <?php if (!empty($email['error'])): ?>
          <div class="alert alert-error" style="margin:14px 0 0"><?= htmlspecialchars($email['error']) ?></div>
        <?php endif; ?>
      </article>
    <?php endforeach; ?>
  </div>
<?php endif; ?>
