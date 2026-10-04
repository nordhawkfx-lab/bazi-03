<?php $documents = is_array($documents ?? null) ? $documents : []; ?>

<header class="page-header">
  <div>
    <p class="page-kicker">Private archive</p>
    <h1>Dokumen Anda.<span>Satu sumber kebenaran.</span></h1>
  </div>
  <p class="page-context"><strong>Privasi</strong>Metadata tersimpan di area privat di luar webroot. Hanya dokumen yang terhubung ke akun aktif yang ditampilkan di sini.</p>
</header>

<section class="summary-bar" aria-label="Ringkasan dokumen">
  <div class="summary-item"><strong><?= count($documents) ?></strong><span>dokumen tersedia</span></div>
  <div class="summary-item"><strong><?= count(array_filter($documents, static fn($d) => ($d['type'] ?? '') === 'summary')) ?></strong><span>ringkasan kalender</span></div>
  <div class="summary-item"><strong>01</strong><span>pemilik akses</span></div>
  <div class="summary-item"><strong>WIB</strong><span>zona waktu laporan</span></div>
</section>

<section>
  <header class="section-heading"><div><p class="page-kicker">Arsip privat</p><h2>Semua dokumen</h2></div><span class="muted">Terbaru lebih dulu</span></header>
  <?php if (empty($documents)): ?>
    <div class="empty-state"><div><span class="empty-mark">00 / EMPTY</span><h3>Belum ada dokumen.</h3><p class="muted">Ringkasan yang diterbitkan untuk akun Anda akan muncul di sini.</p><a class="btn primary" href="/kalender">Buka Kalender Hoki</a></div></div>
  <?php else: ?>
    <div class="document-list">
      <?php foreach ($documents as $document): ?>
        <?php
        $href = (string)($document['href'] ?? '');
        $safeHref = str_starts_with($href, '/') ? $href : '';
        ?>
        <article class="document-row">
          <span class="file-mark"><?= htmlspecialchars(strtoupper((string)($document['format'] ?? 'DOC'))) ?></span>
          <div><h3><?= htmlspecialchars((string)($document['title'] ?? 'Dokumen')) ?></h3><p><?= htmlspecialchars((string)($document['description'] ?? '')) ?></p></div>
          <div class="document-meta"><?= htmlspecialchars((string)($document['updated_at_label'] ?? '')) ?><br><?= htmlspecialchars((string)($document['size_label'] ?? 'Generated')) ?></div>
          <?php if ($safeHref !== ''): ?><a class="btn compact" href="<?= htmlspecialchars($safeHref) ?>">Buka</a><?php else: ?><span class="muted">Belum tersedia</span><?php endif; ?>
        </article>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>
