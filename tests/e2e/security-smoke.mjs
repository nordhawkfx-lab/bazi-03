import assert from 'node:assert/strict';
import net from 'node:net';
import { spawn } from 'node:child_process';
import { chromium } from 'playwright';

const projectRoot = new URL('../../', import.meta.url).pathname.replace(/^\/(\w:)/, '$1');

async function availablePort() {
  return await new Promise((resolve, reject) => {
    const server = net.createServer();
    server.once('error', reject);
    server.listen(0, '127.0.0.1', () => {
      const address = server.address();
      server.close(() => resolve(address.port));
    });
  });
}

async function waitForServer(url) {
  const deadline = Date.now() + 12_000;
  while (Date.now() < deadline) {
    try {
      const response = await fetch(url, { redirect: 'manual' });
      if (response.status > 0) return;
    } catch {
      // Server masih boot.
    }
    await new Promise((resolve) => setTimeout(resolve, 100));
  }
  throw new Error('PHP test server tidak siap dalam 12 detik.');
}

const port = await availablePort();
const baseUrl = `http://127.0.0.1:${port}`;
const php = spawn(
  'php',
  ['-S', `127.0.0.1:${port}`, '-t', 'public_html', 'public_html/index.php'],
  { cwd: projectRoot, windowsHide: true, stdio: ['ignore', 'pipe', 'pipe'] }
);

let browser;
try {
  await waitForServer(`${baseUrl}/login`);
  browser = await chromium.launch({ headless: true });

  const viewports = [
    { name: 'desktop', width: 1440, height: 900 },
    { name: 'iphone-se', width: 320, height: 568 },
    { name: 'iphone', width: 390, height: 844 },
    { name: 'iphone-landscape', width: 844, height: 390 },
    { name: 'ipad-mini', width: 768, height: 1024 },
    { name: 'ipad', width: 820, height: 1180 },
    { name: 'ipad-landscape', width: 1180, height: 820 },
  ];

  for (const viewport of viewports) {
    const context = await browser.newContext({
      viewport: { width: viewport.width, height: viewport.height },
      reducedMotion: 'reduce',
    });
    const page = await context.newPage();
    const response = await page.goto(`${baseUrl}/login`, { waitUntil: 'domcontentloaded' });
    assert.equal(response?.status(), 200, `GET /login pada ${viewport.name}`);
    const headers = response?.headers() ?? {};
    assert.match(headers['content-security-policy'] ?? '', /script-src 'self'/);
    assert.doesNotMatch(headers['content-security-policy'] ?? '', /unsafe-eval/);
    assert.equal(headers['x-content-type-options'], 'nosniff');
    assert.equal(headers['x-frame-options'], 'DENY');
    assert.equal(headers['x-robots-tag'], 'noindex, nofollow, noarchive');
    assert.equal(headers['referrer-policy'], 'no-referrer');
    assert.equal(headers['x-powered-by'], undefined);
    assert.equal(await page.evaluate(() => matchMedia('(prefers-reduced-motion: reduce)').matches), true);
    assert.equal(
      await page.evaluate(() => document.documentElement.scrollWidth <= document.documentElement.clientWidth),
      true,
      `Tidak boleh overflow horizontal pada ${viewport.name}`
    );
    if (viewport.width <= 860) {
      assert.equal(
        await page.locator('input[name="username"]').evaluate((element) => parseFloat(getComputedStyle(element).fontSize) >= 16),
        true,
        `Input login tidak boleh memicu zoom otomatis iOS pada ${viewport.name}`
      );
      assert.equal(
        await page.locator('button[type="submit"]').evaluate((element) => element.getBoundingClientRect().height >= 44),
        true,
        `Tombol login minimal 44px pada ${viewport.name}`
      );
    }
    await context.close();
  }

  for (const viewport of viewports.filter(({ width }) => width <= 860)) {
    const context = await browser.newContext({ viewport: { width: viewport.width, height: viewport.height } });
    const page = await context.newPage();
    await page.goto(`${baseUrl}/login`, { waitUntil: 'domcontentloaded' });
    await page.setContent(`<!doctype html><html><head>
      <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
      <link rel="stylesheet" href="${baseUrl}/assets/member-portal.css">
      </head><body class="portal-body nav-open"><div class="portal-shell">
      <aside class="portal-sidebar" id="portal-navigation">
        <a class="portal-brand" href="#"><img class="brand-logo" src="${baseUrl}/assets/djnordhawk-logo.png" alt=""></a>
        <p class="portal-nav-label">Ruang Anda</p>
        <nav class="portal-nav">${Array.from({ length: 8 }, (_, index) => `<a class="portal-nav-link" href="#"><span>Menu ${index + 1}</span></a>`).join('')}</nav>
        <div class="portal-sidebar-footer"><a class="portal-site-link" href="#">bazilifepath.com</a><button class="portal-logout">Keluar</button></div>
      </aside><div class="portal-scrim"></div><div class="portal-main">
        <header class="portal-topbar"><button class="portal-menu-button">Menu</button><div class="portal-location"><strong>Kalender</strong></div></header>
        <main class="portal-page"><div class="calendar-layout"><section class="calendar-surface"><div class="calendar-grid">${Array.from({ length: 35 }, (_, index) => `<a class="grid-cell" href="#"><span>${index + 1}</span><span class="grid-cell-indicator normal">Biasa</span></a>`).join('')}</div></section><aside class="detail-panel">Rincian</aside></div></main>
      </div></div></body></html>`, { waitUntil: 'networkidle' });

    assert.equal(
      await page.evaluate(() => document.documentElement.scrollWidth <= document.documentElement.clientWidth),
      true,
      `Portal member tidak boleh overflow horizontal pada ${viewport.name}`
    );
    assert.equal(await page.locator('.portal-sidebar').evaluate((element) => getComputedStyle(element).overflowY), 'auto');
    assert.equal(
      await page.locator('.portal-menu-button').evaluate((element) => element.getBoundingClientRect().height >= 44),
      true,
      `Tombol menu minimal 44px pada ${viewport.name}`
    );
    await page.locator('.portal-sidebar').evaluate((element) => { element.scrollTop = element.scrollHeight; });
    assert.equal(
      await page.locator('.portal-sidebar-footer').evaluate((footer) => {
        const sidebar = footer.closest('.portal-sidebar');
        return footer.getBoundingClientRect().bottom <= sidebar.getBoundingClientRect().bottom + 1;
      }),
      true,
      `Footer navigasi harus dapat dijangkau pada ${viewport.name}`
    );
    await context.close();
  }

  for (const viewport of viewports.filter(({ width }) => width <= 820)) {
    const context = await browser.newContext({ viewport: { width: viewport.width, height: viewport.height } });
    const page = await context.newPage();
    await page.goto(`${baseUrl}/admin/login`, { waitUntil: 'domcontentloaded' });
    await page.locator('main').evaluate((main) => {
      const card = document.createElement('section');
      card.className = 'card';
      card.innerHTML = '<table class="data-table"><tbody><tr>'
        + Array.from({ length: 12 }, (_, index) => `<td>Kolom panjang ${index + 1}</td>`).join('')
        + '</tr></tbody></table>';
      main.append(card);
    });
    assert.equal(
      await page.evaluate(() => document.documentElement.scrollWidth <= document.documentElement.clientWidth),
      true,
      `Admin tidak boleh overflow horizontal pada ${viewport.name}`
    );
    assert.equal(
      await page.locator('.data-table').evaluate((table) => ['auto', 'scroll'].includes(getComputedStyle(table).overflowX)),
      true,
      `Tabel admin harus dapat digeser lokal pada ${viewport.name}`
    );
    await context.close();
  }

  const context = await browser.newContext({ viewport: { width: 1280, height: 800 } });
  const page = await context.newPage();
  const portalResponse = await page.goto(`${baseUrl}/portal`, { waitUntil: 'domcontentloaded' });
  assert.equal(portalResponse?.url(), `${baseUrl}/login`, 'GET /portal tanpa sesi harus menuju login domain utama');
  await page.goto(`${baseUrl}/admin/login`, { waitUntil: 'domcontentloaded' });
  const csrfStatus = await page.evaluate(async () => {
    const response = await fetch('/actions/admin/login', {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body: new URLSearchParams({ username: 'nobody', password: 'invalid' }),
    });
    return response.status;
  });
  assert.equal(csrfStatus, 403, 'POST admin login tanpa CSRF harus 403');

  await page.goto(`${baseUrl}/login`, { waitUntil: 'domcontentloaded' });
  await page.locator('input[name="username"]').fill('<img data-xss src=x onerror=alert(1)>');
  await page.locator('input[name="password"]').fill('invalid-password');
  const loginResponsePromise = page.waitForResponse((response) => response.url().includes('/actions/member/login'));
  await page.locator('button[type="submit"]').click();
  const loginResponse = await loginResponsePromise;
  assert.equal(loginResponse.status(), 401);
  assert.equal(await page.locator('img[data-xss]').count(), 0, 'Payload XSS tidak boleh menjadi DOM aktif');
  assert.equal(await page.locator('script:not([src])').count(), 0, 'View tidak boleh memuat inline script');
  await context.close();

  process.stdout.write('Playwright security + responsive smoke: PASS (desktop, iPhone, iPad, headers, CSRF, XSS)\n');
} finally {
  await browser?.close();
  php.kill();
}
