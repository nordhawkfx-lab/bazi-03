<?php
/**
 * View Detail Panduan Artikel (SCR-06)
 * Dilengkapi Sanitized HTML, Video Click-to-Load, dan Live Revocation Polling (60s + focus).
 */

$section = $contentData['section'] ?? [];
$sectionKey = $section['key'] ?? '';
$title = $contentData['title'] ?? 'Panduan';
$html = $contentData['html'] ?? '';
$isEmpty = !empty($contentData['is_empty']);
$emptyReason = $contentData['empty_reason'] ?? 'Konten sedang disiapkan.';
$groupLabel = $contentData['group_label'] ?? 'Panduan';
$version = $contentData['content_version'] ?? '1.0.0';
?>

<style>
  .panduan-container {
    max-width: 760px;
    margin: 0 auto;
  }
  .breadcrumb {
    font-size: 14px;
    color: var(--muted);
    margin-bottom: 16px;
    display: flex;
    gap: 8px;
    align-items: center;
  }
  .breadcrumb a {
    color: var(--muted);
    text-decoration: none;
  }
  .breadcrumb a:hover {
    color: var(--forest);
  }
  .panduan-header {
    margin-bottom: 28px;
    border-bottom: 1px solid var(--line);
    padding-bottom: 20px;
  }
  .panduan-body {
    font-size: 16.5px;
    line-height: 1.75;
    color: var(--ink);
  }
  .panduan-body h2 {
    font-size: 26px;
    margin-top: 32px;
    margin-bottom: 12px;
    color: var(--ink);
    border-bottom: 1px solid #eef4f0;
    padding-bottom: 8px;
  }
  .panduan-body h3 {
    font-size: 20px;
    margin-top: 24px;
    margin-bottom: 8px;
  }
  .panduan-body p {
    margin-bottom: 18px;
  }
  .panduan-body ul, .panduan-body ol {
    margin: 14px 0 20px 24px;
    padding: 0;
  }
  .panduan-body li {
    margin-bottom: 8px;
  }

  /* Video Click-to-Load Component (CON-03) */
  .click-to-load-video {
    margin: 28px 0;
    border: 1px solid var(--line);
    border-radius: var(--radius-md);
    background: #fafcf9;
    overflow: hidden;
  }
  .video-placeholder {
    padding: 32px 20px;
    text-align: center;
  }
  .video-placeholder p {
    margin: 6px 0;
  }
  .video-placeholder .btn-load-video {
    margin-top: 14px;
  }
  .loaded-iframe {
    width: 100%;
    aspect-ratio: 16 / 9;
    border: none;
    display: block;
  }

  /* Revocation Notice */
  .revocation-alert {
    display: none;
    border-left: 4px solid var(--wine);
    background: #fdf2f2;
    padding: 20px;
    border-radius: var(--radius-sm);
    margin: 24px 0;
  }
</style>

<div class="panduan-container">
  <div class="breadcrumb" aria-label="Breadcrumb">
    <a href="/panduan">&larr; Kembali ke Panduan Saya</a>
    <span>&middot;</span>
    <span><?= htmlspecialchars($groupLabel) ?></span>
  </div>

  <header class="panduan-header">
    <div class="kicker"><?= htmlspecialchars($groupLabel) ?></div>
    <h1 style="margin-bottom: 8px;"><?= htmlspecialchars($title) ?></h1>
    <div style="font-size: 13px; color: var(--muted);">
      Versi Konten: v<?= htmlspecialchars($version) ?> &middot; Hak Akses: <code><?= htmlspecialchars($sectionKey) ?></code>
    </div>
  </header>

  <!-- Container yang akan otomatis di-wipe jika izin dicabut saat tab terbuka -->
  <article id="panduan-article-body">
    <?php if ($isEmpty): ?>
      <div class="info-box">
        <h4>Konten Sedang Disiapkan</h4>
        <p style="margin: 6px 0 0;">
          <?= htmlspecialchars($emptyReason) ?> Modul ini telah terhubung dengan profil Anda dan artikel lengkap akan segera terbit.
        </p>
      </div>
    <?php else: ?>
      <div class="panduan-body">
        <?= $html ?>
      </div>
    <?php endif; ?>
  </article>

  <!-- Banner darurat jika live polling mendeteksi pencabutan izin -->
  <div id="revocation-banner" class="revocation-alert" role="alert">
    <h3 style="color: var(--wine); margin-top: 0;">Akses Panduan Tidak Lagi Tersedia</h3>
    <p>
      Hak akses untuk section ini telah diperbarui atau dicabut. Anda akan dialihkan kembali ke beranda...
    </p>
  </div>
</div>

<script>
  (function() {
    const currentSectionKey = <?= json_encode($sectionKey) ?>;

    // 1. Handle Click-to-Load Video (CON-03)
    document.querySelectorAll('.click-to-load-video').forEach(container => {
      const btn = container.querySelector('.btn-load-video');
      if (!btn) return;

      btn.addEventListener('click', () => {
        const videoSrc = container.getAttribute('data-video-src');
        if (!videoSrc) return;

        const iframe = document.createElement('iframe');
        iframe.setAttribute('src', videoSrc);
        iframe.setAttribute('class', 'loaded-iframe');
        iframe.setAttribute('title', 'Video Panduan');
        iframe.setAttribute('allow', 'accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture');
        iframe.setAttribute('allowfullscreen', 'true');

        // Ganti placeholder dengan iframe
        container.innerHTML = '';
        container.appendChild(iframe);
      });
    });

    // 2. Live Revocation Polling (Setiap 60s & saat visibilitychange / focus)
    async function verifyEntitlement() {
      try {
        const res = await fetch('/api/me/entitlements', {
          headers: { 'Accept': 'application/json' },
          cache: 'no-store'
        });

        if (res.status === 401 || res.status === 403) {
          triggerRevocation();
          return;
        }

        if (res.ok) {
          const data = await res.json();
          const allowedSections = Array.isArray(data.sections) ? data.sections : [];

          // Jika sectionKey ini tidak lagi ada di daftar izin aktif, hapus dari DOM
          if (!allowedSections.includes(currentSectionKey) || data.active !== true) {
            triggerRevocation();
          }
        }
      } catch (err) {
        // Abaikan error jaringan sementara agar tidak mengganggu pembacaan
      }
    }

    function triggerRevocation() {
      const article = document.getElementById('panduan-article-body');
      const banner = document.getElementById('revocation-banner');

      // Segera bersihkan isi personal dari DOM untuk keamanan
      if (article) {
        article.innerHTML = '';
      }
      if (banner) {
        banner.style.display = 'block';
      }

      // Alihkan setelah 2 detik
      setTimeout(() => {
        window.location.href = '/';
      }, 2000);
    }

    // Jalankan interval polling setiap 60 detik
    setInterval(verifyEntitlement, 60000);

    // Jalankan juga saat tab kembali aktif/fokus
    document.addEventListener('visibilitychange', () => {
      if (document.visibilityState === 'visible') {
        verifyEntitlement();
      }
    });
  })();
</script>
