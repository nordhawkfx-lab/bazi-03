/**
 * includes.js — Static HTML include loader
 * Inlines common parts so they work on file:// protocol without CORS block.
 * Usage: <div data-include="header"></div>
 */
(function () {
  'use strict';

  var PAGE_MAP = {
    'index.html':              '.nav-logo',
    'pendekatan.html':         '.nav-link-pendekatan',
    'remedy.html':             '.nav-link-remedy',
    'yang-anda-dapatkan.html': '.nav-link-layanan',
    'artikel.html':            '.nav-link-artikel',
    'artikel-detail.html':     '.nav-link-artikel',
    'faq.html':                '.nav-link-faq',
    'about.html':              '.nav-link-about',
    'wealth-path.html':        null,
    'love-path.html':          null
  };

  var INLINE_INCLUDES = {
    header: `
<!-- Global Navigation Bar -->
<nav class="nav">
  <a href="index.html" class="nav-logo">
    Life Path
    <small>by DJ Nordhawk</small>
  </a>
  <div class="nav-links">
    <a href="pendekatan.html" class="nav-link nav-link-pendekatan">Pendekatan</a>
    <a href="remedy.html" class="nav-link nav-link-remedy">Remedy</a>
    <a href="yang-anda-dapatkan.html" class="nav-link nav-link-layanan">Layanan</a>
    <a href="artikel.html" class="nav-link nav-link-artikel">Artikel</a>
    <a href="faq.html" class="nav-link nav-link-faq">FAQ</a>
    <a href="about.html" class="nav-link nav-link-about">Tentang</a>
    <a href="https://wa.me/6282117175544?text=Halo%2C+saya+ingin+ngobrol+santai+dulu+soal+situasi+saya." class="btn-nav">
      <svg><use href="#wa"/></svg> <span class="btn-nav-text">Konsultasi</span>
    </a>
  </div>
</nav>
`,
    footer: `
<!-- Global Footer (4-Column Grid Standard) -->
<footer>
  <div class="footer-inner">
    <!-- Kolom 1: Brand & Tagline -->
    <div>
      <div class="footer-brand">
        Life Path <span class="footer-sub-brand">by DJ Nordhawk</span>
      </div>
      <p class="footer-tagline">
        Setiap forecast datang dengan window untuk bertindak — diagnosis pola dari BaZi, Vedic &amp; Javanese Esoteric, selalu disertai langkah konkret.
      </p>
      <p class="footer-tag">Guide, Not Guru.</p>
    </div>

    <!-- Kolom 2: Navigasi Halaman Utama -->
    <div>
      <p class="footer-label">Halaman</p>
      <ul class="footer-links">
        <li><a href="index.html">Home</a></li>
        <li><a href="pendekatan.html" class="footer-link-pendekatan">Pendekatan</a></li>
        <li><a href="remedy.html" class="footer-link-remedy">Remedy</a></li>
        <li><a href="yang-anda-dapatkan.html" class="footer-link-layanan">Layanan</a></li>
        <li><a href="artikel.html" class="footer-link-artikel">Artikel</a></li>
        <li><a href="faq.html" class="footer-link-faq">FAQ</a></li>
        <li><a href="about.html" class="footer-link-about">Tentang</a></li>
      </ul>
    </div>

    <!-- Kolom 3: Masuk via Door -->
    <div>
      <p class="footer-label">Masuk via</p>
      <ul class="footer-links">
        <li><a href="wealth-path.html">Wealth Path</a></li>
        <li><a href="love-path.html">Love Path</a></li>
        <li><a href="yang-anda-dapatkan.html">Apa yang Anda Dapatkan</a></li>
      </ul>
    </div>

    <!-- Kolom 4: Kontak -->
    <div>
      <p class="footer-label">Kontak</p>
      <ul class="footer-links">
        <li><a href="https://wa.me/6282117175544">Chat via WhatsApp</a></li>
        <li><a href="faq.html">FAQ</a></li>
      </ul>
    </div>
  </div>

  <!-- Footer Bottom Info -->
  <div class="footer-bottom">
    <span class="footer-copy">© 2026 Life Path by DJ Nordhawk. All Rights Reserved.</span>
    <span class="footer-guide">Guide, Not Guru.</span>
  </div>
</footer>
`,
    deliverables: `
<!-- Deliverables — 3-Card Grid -->
<section class="deliverable-section">
  <div class="container">
    <p class="section-eyebrow">Apa yang Anda Terima</p>
    <h2>Setiap sesi mencakup tiga hal ini</h2>
    <div class="deliverable-grid">

      <div class="deliverable-card premium-card anim-card" data-zh="言">
        <div class="premium-card-content">
          <div class="deliverable-icon">◎</div>
          <h3>90 Menit Google Meet — Live &amp; Interaktif</h3>
          <p class="deliverable-desc">Sesi 1-on-1 langsung, bukan rekaman yang dikirim. Anda bisa bertanya langsung saat sesi berlangsung — termasuk hal-hal yang baru muncul setelah mendengar pembacaan chart Anda.</p>
          <p class="deliverable-why">Format live mengubah sesi dari monolog menjadi dialog yang benar-benar menjawab situasi Anda.</p>
        </div>
      </div>

      <div class="deliverable-card premium-card anim-card" data-zh="書">
        <div class="premium-card-content">
          <div class="deliverable-icon">▤</div>
          <h3>PDF Analisis + Rencana Remedy</h3>
          <p class="deliverable-desc">Seluruh temuan sesi dan langkah konkret dalam format yang bisa Anda baca ulang kapan saja — terstruktur, bukan catatan mentah.</p>
          <p class="deliverable-why">Detail dalam pembacaan chart sering baru terasa penuh relevansinya beberapa hari setelah sesi. Dokumen ini memastikan Anda bisa kembali ke temuan itu kapanpun dibutuhkan.</p>
        </div>
      </div>

      <div class="deliverable-card premium-card anim-card" data-zh="音">
        <div class="premium-card-content">
          <div class="deliverable-icon">⏺</div>
          <h3>Rekaman Sesi Penuh untuk Anda Simpan</h3>
          <p class="deliverable-desc">Sesi direkam dan dikirimkan setelah selesai. Putar ulang kapanpun Anda butuhkan — tidak ada yang perlu dicatat selama sesi berlangsung.</p>
          <p class="deliverable-why">Nuansa dalam pembacaan chart sering baru terasa relevan ketika situasi Anda berubah. Rekaman memberi Anda akses kembali tanpa perlu memulai dari nol.</p>
        </div>
      </div>

    </div>
    <p class="deliverable-link-note">Detail lengkap proses dan laporan → <a href="yang-anda-dapatkan.html">Apa yang Anda Dapatkan</a></p>
  </div>
</section>
`,
    newsletter: `
<!-- Fieldnotes Newsletter Signup -->
<section class="fieldnotes-section">
  <div class="fieldnotes-inner">
    <div class="fn-icon">✉</div>
    <h2 class="fn-title">Berlangganan <em>Field Notes</em></h2>
    <p class="fn-desc">
      Sekitar 2 minggu sekali, saya membagikan catatan pendek langsung dari meja praktik saya. Tanpa *marketing fluff*. Hanya *insight* tentang BaZi, Vedic, dan operasional bisnis.
    </p>
    <form class="fn-form" action="#" method="POST" onsubmit="event.preventDefault(); alert('Terima kasih. Email Anda telah ditambahkan ke daftar Field Notes.');">
      <input type="email" class="fn-input" placeholder="Masukkan alamat email Anda" required />
      <button type="submit" class="fn-btn">Kirimkan Catatan ke Email Saya</button>
    </form>
  </div>
</section>
`
  };

  function setActiveNav() {
    var page = window.location.pathname.split('/').pop() || 'index.html';
    var selector = PAGE_MAP[page];
    if (selector) {
      var el = document.querySelector(selector);
      if (el) el.classList.add('active');
    }
  }

  function initAnimations() {
    var cards = document.querySelectorAll('.anim-card:not(.is-observed)');
    if (!cards.length) return;
    
    var observer = new IntersectionObserver(function(entries) {
      entries.forEach(function(entry, index) {
        if (entry.isIntersecting) {
          setTimeout(function() {
            entry.target.classList.add('is-visible');
          }, index * 150);
          observer.unobserve(entry.target);
        }
      });
    }, { threshold: 0.2 });

    cards.forEach(function(card) {
      card.classList.add('is-observed');
      observer.observe(card);
    });
  }

  function loadIncludes() {
    var elements = Array.prototype.slice.call(
      document.querySelectorAll('[data-include]')
    );
    if (!elements.length) {
      initAnimations();
      return;
    }

    var pending = elements.length;

    elements.forEach(function (placeholder) {
      var name = placeholder.getAttribute('data-include');
      var html = INLINE_INCLUDES[name];
      if (html) {
        var tmp = document.createElement('div');
        tmp.innerHTML = html;
        var nodes = Array.prototype.slice.call(tmp.childNodes);
        placeholder.replaceWith.apply(placeholder, nodes);
        pending--;
        if (pending === 0) { setActiveNav(); initAnimations(); }
      } else {
        // Fallback to fetch if not found in inline
        fetch('./includes/' + name + '.html')
          .then(function (r) {
            if (!r.ok) throw new Error('Include not found: ' + name);
            return r.text();
          })
          .then(function (fetchedHtml) {
            var tmp = document.createElement('div');
            tmp.innerHTML = fetchedHtml;
            var nodes = Array.prototype.slice.call(tmp.childNodes);
            placeholder.replaceWith.apply(placeholder, nodes);
            pending--;
            if (pending === 0) { setActiveNav(); initAnimations(); }
          })
          .catch(function (err) {
            console.warn('[includes.js]', err);
            pending--;
          });
      }
    });
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', loadIncludes);
  } else {
    loadIncludes();
  }
})();
