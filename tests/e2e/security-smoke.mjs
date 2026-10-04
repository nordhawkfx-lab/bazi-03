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

  for (const viewport of [{ width: 1440, height: 900 }, { width: 375, height: 812 }]) {
    const context = await browser.newContext({ viewport, reducedMotion: 'reduce' });
    const page = await context.newPage();
    const response = await page.goto(`${baseUrl}/login`, { waitUntil: 'domcontentloaded' });
    assert.equal(response?.status(), 200, `GET /login pada ${viewport.width}px`);
    const headers = response?.headers() ?? {};
    assert.match(headers['content-security-policy'] ?? '', /script-src 'self'/);
    assert.doesNotMatch(headers['content-security-policy'] ?? '', /unsafe-eval/);
    assert.equal(headers['x-content-type-options'], 'nosniff');
    assert.equal(headers['x-frame-options'], 'DENY');
    assert.equal(headers['referrer-policy'], 'no-referrer');
    assert.equal(headers['x-powered-by'], undefined);
    assert.equal(await page.evaluate(() => matchMedia('(prefers-reduced-motion: reduce)').matches), true);
    assert.equal(
      await page.evaluate(() => document.documentElement.scrollWidth <= document.documentElement.clientWidth),
      true,
      `Tidak boleh overflow horizontal pada ${viewport.width}px`
    );
    await context.close();
  }

  const context = await browser.newContext({ viewport: { width: 1280, height: 800 } });
  const page = await context.newPage();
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

  process.stdout.write('Playwright security smoke: PASS (desktop, mobile, headers, CSRF, XSS)\n');
} finally {
  await browser?.close();
  php.kill();
}
