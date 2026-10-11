const icons = {
  sun: '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.93 4.93l1.42 1.42M17.66 17.66l1.41 1.41M2 12h2M20 12h2M4.93 19.07l1.42-1.42M17.66 6.34l1.41-1.41"/></svg>',
  moon: '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79Z"/></svg>'
};

const luckyDays = {
  1: ['good', 84, 'Cocok untuk mulai dari agenda kecil yang sudah siap.'],
  2: ['neutral', 63, 'Pakai ritme yang stabil. Hindari keputusan mendadak.'],
  3: ['avoid', 41, 'Lebih cocok untuk mengamati dulu.'],
  4: ['neutral', 68, 'Hari stabil untuk merapikan detail.'],
  5: ['good', 89, 'Momentum baik untuk percakapan penting.'],
  6: ['good', 82, 'Kolaborasi dan negosiasi lebih terbuka.'],
  7: ['neutral', 61, 'Gunakan energi untuk pekerjaan rutin.'],
  8: ['avoid', 44, 'Tunda komitmen finansial besar.'],
  9: ['good', 91, 'Baik untuk presentasi atau percakapan yang sudah disiapkan.'],
  10: ['neutral', 66, 'Fokus pada konsistensi dan ritme.'],
  11: ['good', 86, 'Relasi lama bisa membuka peluang baru.'],
  12: ['avoid', 38, 'Ruang tenang lebih bernilai dari reaksi cepat.'],
  13: ['neutral', 72, 'Baik untuk riset dan perencanaan.'],
  14: ['good', 88, 'Waktu tepat untuk menyampaikan arah.'],
  15: ['good', 93, 'Interaksi sosial sedang lebih terbuka.'],
  16: ['neutral', 64, 'Selesaikan yang tertunda sebelum membuka babak baru.'],
  17: ['avoid', 43, 'Kurangi ekspektasi dan jaga batas.'],
  18: ['good', 85, 'Keputusan praktis terasa lebih jernih.'],
  19: ['neutral', 69, 'Baik untuk evaluasi dan percakapan internal.'],
  20: ['good', 90, 'Cocok untuk menjalankan rencana yang sudah jelas.'],
  21: ['neutral', 65, 'Pertahankan tempo yang sudah berjalan.'],
  22: ['avoid', 40, 'Jangan memaksakan jawaban hari ini.'],
  23: ['good', 87, 'Pertemuan dan presentasi mendapat dukungan.'],
  24: ['neutral', 71, 'Bergerak perlahan memberi hasil lebih rapi.'],
  25: ['good', 83, 'Peluang kecil layak ditindaklanjuti.'],
  26: ['avoid', 46, 'Hindari friksi yang sebenarnya tidak perlu.'],
  27: ['neutral', 67, 'Hari baik untuk administrasi dan pengarsipan.'],
  28: ['good', 92, 'Cocok untuk merapikan urutan prioritas.'],
  29: ['good', 81, 'Energi sosial hangat dan responsif.'],
  30: ['neutral', 62, 'Tutup bulan dengan refleksi yang jujur.'],
  31: ['avoid', 45, 'Kurangi agenda dan pulihkan energi.']
};

const stems = ['甲辰', '乙巳', '丙午', '丁未', '戊申', '己酉', '庚戌', '辛亥', '壬子', '癸丑'];
const monthNames = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
let viewDate = new Date(2026, 9, 1);
let selectedDay = 15;
let activeFilter = 'all';

function renderCalendar() {
  const calendar = document.querySelector('[data-calendar]');
  if (!calendar) return;

  const year = viewDate.getFullYear();
  const month = viewDate.getMonth();
  const firstDay = new Date(year, month, 1).getDay();
  const daysInMonth = new Date(year, month + 1, 0).getDate();
  const weekdays = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
  let html = weekdays.map(day => `<div class="weekday">${day}</div>`).join('');

  for (let i = 0; i < firstDay; i += 1) html += '<div class="day empty" aria-hidden="true"></div>';

  for (let day = 1; day <= daysInMonth; day += 1) {
    const fallback = day % 4 === 0 ? 'good' : day % 3 === 0 ? 'avoid' : 'neutral';
    const data = month === 9 && year === 2026 ? luckyDays[day] : [fallback, 58 + ((day * 7) % 35), 'Gunakan hari ini secara sadar dan terukur.'];
    const quality = data[0];
    const filtered = activeFilter !== 'all' && activeFilter !== quality;
    html += `<button class="day ${quality}${day === selectedDay ? ' selected' : ''}${day === 1 && month === 9 && year === 2026 ? ' today' : ''}${filtered ? ' filtered' : ''}" data-day="${day}" data-quality="${quality}" aria-label="${day} ${monthNames[month]}: skor ${data[1]}">
      <span class="num">${String(day).padStart(2, '0')}</span>
      <span class="stem">${stems[(day - 1) % stems.length]}</span>
      <i class="dot"></i>
    </button>`;
  }

  calendar.innerHTML = html;
  document.querySelector('[data-month-label]').textContent = `${monthNames[month]} ${year}`;
  calendar.querySelectorAll('[data-day]').forEach(button => {
    button.addEventListener('click', () => {
      selectedDay = Number(button.dataset.day);
      renderCalendar();
      updateDetail(selectedDay);
    });
  });
}

function updateDetail(day) {
  const month = viewDate.getMonth();
  const year = viewDate.getFullYear();
  const fallback = day % 4 === 0 ? 'good' : day % 3 === 0 ? 'avoid' : 'neutral';
  const data = month === 9 && year === 2026 ? luckyDays[day] : [fallback, 58 + ((day * 7) % 35), 'Gunakan hari ini secara sadar dan terukur.'];
  const label = { good: 'Mendukung', neutral: 'Netral', avoid: 'Waspada' }[data[0]];
  const detail = document.querySelector('[data-day-detail]');
  if (!detail) return;
  detail.querySelector('[data-detail-date]').textContent = `${day} ${monthNames[month]}`;
  detail.querySelector('[data-detail-stem]').textContent = stems[(day - 1) % stems.length];
  detail.querySelector('[data-detail-copy]').textContent = data[2];
  detail.querySelector('[data-detail-quality]').textContent = `${label} · ${data[1]}`;
  detail.querySelector('[data-detail-quality]').style.background = data[0] === 'avoid' ? 'rgba(158,72,57,.1)' : data[0] === 'neutral' ? 'rgba(183,140,67,.1)' : 'rgba(47,118,100,.1)';
  detail.querySelector('[data-detail-quality]').style.color = data[0] === 'avoid' ? 'var(--negative)' : data[0] === 'neutral' ? 'var(--gold-600)' : 'var(--positive)';
}

function initCalendarControls() {
  document.querySelectorAll('[data-month]').forEach(button => {
    button.addEventListener('click', () => {
      viewDate = new Date(viewDate.getFullYear(), viewDate.getMonth() + Number(button.dataset.month), 1);
      selectedDay = 1;
      renderCalendar();
      updateDetail(selectedDay);
    });
  });
  document.querySelectorAll('[data-filter]').forEach(button => {
    button.addEventListener('click', () => {
      activeFilter = button.dataset.filter;
      document.querySelectorAll('[data-filter]').forEach(item => item.classList.toggle('active', item === button));
      renderCalendar();
    });
  });
}

function initTheme() {
  const saved = localStorage.getItem('lp-theme');
  if (saved) document.documentElement.dataset.theme = saved;
  const button = document.querySelector('[data-theme-toggle]');
  if (!button) return;
  const sync = () => { button.innerHTML = document.documentElement.dataset.theme === 'dark' ? icons.sun : icons.moon; };
  sync();
  button.addEventListener('click', () => {
    const next = document.documentElement.dataset.theme === 'dark' ? 'light' : 'dark';
    document.documentElement.dataset.theme = next;
    localStorage.setItem('lp-theme', next);
    sync();
  });
}

function initNavigation() {
  document.querySelector('[data-menu-toggle]')?.addEventListener('click', () => document.body.classList.add('nav-open'));
  document.querySelector('[data-scrim]')?.addEventListener('click', () => document.body.classList.remove('nav-open'));
}

function initSearch() {
  const modal = document.querySelector('[data-search-modal]');
  if (!modal) return;
  const open = () => {
    modal.classList.add('open');
    modal.setAttribute('aria-hidden', 'false');
    setTimeout(() => modal.querySelector('input')?.focus(), 30);
  };
  const close = () => {
    modal.classList.remove('open');
    modal.setAttribute('aria-hidden', 'true');
  };
  document.querySelector('[data-search-open]')?.addEventListener('click', open);
  modal.addEventListener('click', event => { if (event.target === modal) close(); });
  document.addEventListener('keydown', event => {
    if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'k') { event.preventDefault(); open(); }
    if (event.key === 'Escape') close();
  });
}

function initLogin() {
  const form = document.querySelector('[data-login-form]');
  document.querySelector('[data-password-toggle]')?.addEventListener('click', event => {
    const input = document.querySelector('#password');
    const visible = input.type === 'text';
    input.type = visible ? 'password' : 'text';
    event.currentTarget.setAttribute('aria-label', visible ? 'Tampilkan kata sandi' : 'Sembunyikan kata sandi');
  });
  form?.addEventListener('submit', event => {
    event.preventDefault();
    window.location.href = 'index.html';
  });
}

function initPrototypeForms() {
  document.querySelector('[data-support-form]')?.addEventListener('submit', event => {
    event.preventDefault();
    const button = event.currentTarget.querySelector('button[type="submit"]');
    if (!button) return;
    const original = button.textContent;
    button.textContent = 'Pesan dicatat';
    button.disabled = true;
    setTimeout(() => {
      button.textContent = original;
      button.disabled = false;
    }, 2200);
  });
}

document.addEventListener('DOMContentLoaded', () => {
  initTheme();
  initNavigation();
  initSearch();
  initCalendarControls();
  initLogin();
  initPrototypeForms();
  renderCalendar();
  updateDetail(selectedDay);
});
