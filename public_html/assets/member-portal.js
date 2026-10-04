document.addEventListener('DOMContentLoaded', () => {
  const openButton = document.querySelector('[data-nav-open]');
  const closeTarget = document.querySelector('[data-nav-close]');

  const setOpen = (open) => {
    document.body.classList.toggle('nav-open', open);
    openButton?.setAttribute('aria-expanded', open ? 'true' : 'false');
  };

  openButton?.addEventListener('click', () => setOpen(!document.body.classList.contains('nav-open')));
  closeTarget?.addEventListener('click', () => setOpen(false));
  document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') setOpen(false);
  });

  document.querySelector('[data-print-page]')?.addEventListener('click', () => window.print());

  const isAllowedVideoUrl = (rawUrl) => {
    try {
      const url = new URL(rawUrl, window.location.origin);
      return url.protocol === 'https:'
        && url.hostname === 'www.youtube-nocookie.com'
        && /^\/embed\/[A-Za-z0-9_-]{6,20}$/.test(url.pathname);
    } catch {
      return false;
    }
  };

  document.querySelectorAll('.click-to-load-video').forEach((container) => {
    const button = container.querySelector('.btn-load-video');
    button?.addEventListener('click', () => {
      const videoSrc = container.getAttribute('data-video-src') || '';
      if (!isAllowedVideoUrl(videoSrc)) return;

      const iframe = document.createElement('iframe');
      iframe.src = videoSrc;
      iframe.className = 'loaded-iframe';
      iframe.title = 'Video Panduan';
      iframe.allow = 'accelerometer; autoplay; encrypted-media; gyroscope; picture-in-picture';
      iframe.allowFullscreen = true;
      iframe.referrerPolicy = 'no-referrer';
      container.replaceChildren(iframe);
    });
  });

  const guide = document.querySelector('[data-panduan-section]');
  if (guide) {
    const sectionKey = guide.getAttribute('data-panduan-section') || '';
    let intervalId = null;
    let activeRequest = null;
    let revoked = false;

    const triggerRevocation = () => {
      if (revoked) return;
      revoked = true;
      document.getElementById('panduan-article-body')?.replaceChildren();
      const banner = document.getElementById('revocation-banner');
      if (banner) banner.style.display = 'block';
      window.setTimeout(() => { window.location.assign('/'); }, 2000);
    };

    const verifyEntitlement = async () => {
      if (document.visibilityState !== 'visible' || activeRequest || revoked) return;
      activeRequest = new AbortController();
      const timeoutId = window.setTimeout(() => activeRequest?.abort(), 8000);
      try {
        const response = await fetch('/api/me/entitlements', {
          headers: { Accept: 'application/json' },
          cache: 'no-store',
          credentials: 'same-origin',
          signal: activeRequest.signal,
        });
        if (response.status === 401 || response.status === 403) {
          triggerRevocation();
        } else if (response.ok) {
          const data = await response.json();
          const sections = Array.isArray(data.sections) ? data.sections : [];
          if (data.active !== true || !sections.includes(sectionKey)) triggerRevocation();
        }
      } catch (error) {
        if (error?.name !== 'AbortError') {
          // Kesalahan jaringan bersifat sementara; tidak mencatat PII atau payload.
        }
      } finally {
        window.clearTimeout(timeoutId);
        activeRequest = null;
      }
    };

    const syncPolling = () => {
      if (intervalId) window.clearInterval(intervalId);
      intervalId = null;
      if (document.visibilityState === 'visible' && !revoked) {
        verifyEntitlement();
        intervalId = window.setInterval(verifyEntitlement, 60000);
      } else {
        activeRequest?.abort();
      }
    };

    document.addEventListener('visibilitychange', syncPolling);
    window.addEventListener('pagehide', () => {
      if (intervalId) window.clearInterval(intervalId);
      activeRequest?.abort();
    }, { once: true });
    syncPolling();
  }
});
