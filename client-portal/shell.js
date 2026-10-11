const shellIcons = {
  grid: '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/></svg>',
  calendar: '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"><rect x="3" y="5" width="18" height="16" rx="1"/><path d="M16 3v4M8 3v4M3 10h18"/></svg>',
  insight: '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2Z"/></svg>',
  file: '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8Z"/><path d="M14 2v6h6M8 13h8M8 17h6"/></svg>',
  chat: '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M21 15a4 4 0 0 1-4 4H8l-5 3V7a4 4 0 0 1 4-4h10a4 4 0 0 1 4 4Z"/></svg>',
  help: '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"><circle cx="12" cy="12" r="9"/><path d="M9.1 9a3 3 0 1 1 5.4 1.8c-.9.9-2.5 1.3-2.5 3.2M12 18h.01"/></svg>',
  menu: '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M4 7h16M4 12h16M4 17h16"/></svg>',
  search: '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"><circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/></svg>',
  bell: '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4"/></svg>',
  moon: '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79Z"/></svg>',
  more: '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"><circle cx="5" cy="12" r="1"/><circle cx="12" cy="12" r="1"/><circle cx="19" cy="12" r="1"/></svg>'
};

class PortalSidebar extends HTMLElement {
  connectedCallback() {
    const current = document.body.dataset.page || 'overview';
    const item = (id, href, icon, label, badge = '') => `<a class="app-nav-link${current === id ? ' active' : ''}" href="${href}"${current === id ? ' aria-current="page"' : ''}>${shellIcons[icon]}<span>${label}</span>${badge ? `<em>${badge}</em>` : ''}</a>`;
    this.innerHTML = `<aside class="app-sidebar" aria-label="Navigasi utama">
      <a class="app-brand" href="index.html"><span class="app-brand-mark">LP</span><span><strong>Life Path</strong><small>Private Office</small></span></a>
      <p class="app-nav-label">Ruang Anda</p>
      <nav class="app-nav">
        ${item('overview', 'index.html', 'grid', 'Ikhtisar')}
        ${item('calendar', 'calendar.html', 'calendar', 'Kalender Hari Baik')}
        ${item('insights', 'insights.html', 'insight', 'Catatan Saya', '3')}
        ${item('documents', 'documents.html', 'file', 'Dokumen')}
      </nav>
      <p class="app-nav-label">Pendampingan</p>
      <nav class="app-nav">
        ${item('sessions', 'sessions.html', 'chat', 'Sesi Konsultasi')}
        ${item('support', 'support.html', 'help', 'Bantuan Privat')}
      </nav>
      <div class="app-sidebar-meta"><span>VERSI</span><strong>2026.10</strong><small>Data prototipe</small></div>
      <div class="app-profile"><span class="app-avatar">AR</span><span><strong>Adrian Rahardja</strong><small>Essential Member</small></span><button type="button" aria-label="Buka menu profil">${shellIcons.more}</button></div>
    </aside>`;
  }
}

class PortalTopbar extends HTMLElement {
  connectedCallback() {
    const title = this.getAttribute('title') || 'Ruang Klien';
    const meta = this.getAttribute('meta') || '2026';
    this.innerHTML = `<header class="app-topbar">
      <button class="app-icon-button app-mobile-menu" type="button" data-menu-toggle aria-label="Buka navigasi">${shellIcons.menu}</button>
      <div class="app-location"><strong>${title}</strong><span>${meta}</span></div>
      <div class="app-top-actions">
        <button class="app-search-trigger" type="button" data-search-open>${shellIcons.search}<span>Cari tanggal atau dokumen</span><kbd>Ctrl K</kbd></button>
        <button class="app-icon-button" type="button" data-theme-toggle aria-label="Ubah tema">${shellIcons.moon}</button>
        <button class="app-icon-button app-notification" type="button" aria-label="Notifikasi">${shellIcons.bell}<i></i></button>
      </div>
    </header>`;
  }
}

class PortalSearch extends HTMLElement {
  connectedCallback() {
    this.innerHTML = `<div class="modal app-search-modal" data-search-modal aria-hidden="true" role="dialog" aria-modal="true" aria-label="Pencarian cepat"><div class="search-dialog"><div class="search-input">${shellIcons.search}<input type="search" placeholder="Cari tanggal, catatan, atau dokumen…" aria-label="Kata pencarian"></div><div class="search-results"><a class="result" href="calendar.html"><span class="app-result-code">15</span><span><strong>Tanggal baik untuk negosiasi</strong><small>Kalender Hari Baik · Oktober 2026</small></span></a><a class="result" href="documents.html"><span class="app-result-code">PDF</span><span><strong>Ringkasan sesi September</strong><small>Dokumen · 2,4 MB</small></span></a><a class="result" href="insights.html"><span class="app-result-code">CT</span><span><strong>Pola keputusan kuartal terakhir</strong><small>Catatan pribadi · 8 menit</small></span></a></div></div></div>`;
  }
}

customElements.define('portal-sidebar', PortalSidebar);
customElements.define('portal-topbar', PortalTopbar);
customElements.define('portal-search', PortalSearch);
