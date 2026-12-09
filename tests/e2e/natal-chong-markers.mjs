import assert from 'node:assert/strict';
import net from 'node:net';
import path from 'node:path';
import { spawn } from 'node:child_process';
import { chromium } from 'playwright';

const workspace = path.resolve(import.meta.dirname, '../..');

function pillar(gan, zhi, ganPinyin, zhiPinyin, stemElement, branchElement, zodiac) {
  return {
    gan,
    zhi,
    gan_pinyin: ganPinyin,
    zhi_pinyin: zhiPinyin,
    gan_info: { element: stemElement, polarity: 'Yang' },
    zhi_info: { element: branchElement, polarity: 'Yang', zodiac },
    ten_gods: { stem: 'Friend', hidden: [] },
    life_stage: '长生',
    nayin: '',
  };
}

const mockResponse = {
  success: true,
  data: {
    day_master: {
      stem: '甲',
      pinyin: 'Jia',
      info: { element: 'Wood', polarity: 'Yang' },
    },
    pillars: {
      year: pillar('壬', '子', 'Ren', 'Zi', 'Water', 'Water', 'Rat'),
      month: pillar('丙', '午', 'Bing', 'Wu', 'Fire', 'Fire', 'Horse'),
      day: pillar('甲', '寅', 'Jia', 'Yin', 'Wood', 'Wood', 'Tiger'),
      hour: pillar('庚', '午', 'Geng', 'Wu', 'Metal', 'Fire', 'Horse'),
    },
    xun_kong: null,
    stars: [],
    interactions: [],
    elements: null,
    professional: null,
    luck_cycle: null,
  },
  meta: {
    time_standard: 'civil',
    timezone: 'Asia/Jakarta',
    city: 'Jakarta Pusat',
    calculated_at: '2026-11-15T00:00:00+07:00',
  },
};

async function freePort() {
  return await new Promise((resolve, reject) => {
    const server = net.createServer();
    server.on('error', reject);
    server.listen(0, '127.0.0.1', () => {
      const address = server.address();
      server.close(() => resolve(address.port));
    });
  });
}

async function waitForServer(url) {
  let lastError;
  for (let attempt = 0; attempt < 40; attempt += 1) {
    try {
      const response = await fetch(url);
      if (response.ok) return;
    } catch (error) {
      lastError = error;
    }
    await new Promise(resolve => setTimeout(resolve, 100));
  }
  throw lastError || new Error(`Server lokal tidak siap: ${url}`);
}

async function verifyViewport(browser, baseUrl, viewport, screenshotName) {
  const page = await browser.newPage({ viewport });
  const consoleProblems = [];
  const pageErrors = [];
  let externalApiCalls = 0;

  page.on('console', message => {
    if (message.type() === 'error' || message.type() === 'warning') {
      consoleProblems.push(`${message.type()}: ${message.text()}`);
    }
  });
  page.on('pageerror', error => pageErrors.push(error.message));

  await page.route('**/api/bazi.php', route => route.fulfill({
    status: 200,
    contentType: 'application/json',
    body: JSON.stringify(mockResponse),
  }));
  await page.route('https://api.freeastroapi.com/**', route => {
    externalApiCalls += 1;
    return route.abort();
  });
  await page.route('https://fonts.googleapis.com/**', route => route.fulfill({
    status: 200,
    contentType: 'text/css',
    body: '',
  }));

  await page.goto(`${baseUrl}/kalkulator-bazi.html`, { waitUntil: 'domcontentloaded' });
  await page.locator('#btnSubmitBazi').click();
  await page.locator('#baziResults').waitFor({ state: 'visible' });
  await page.locator('.chart-chong-badge').first().waitFor({ state: 'visible' });

  assert.equal(await page.locator('.chart-chong-badge').count(), 4, 'empat badge harus tampil untuk dua relasi Chong');
  assert.equal(await page.locator('td.col-chong-branch').count(), 3, 'Year, Month, dan Hour harus ditandai');
  assert.equal(externalApiCalls, 0, 'browser tidak boleh memanggil FreeAstroAPI');

  const chartTexts = await page.locator('td.col-chong-branch').allTextContents();
  assert.ok(chartTexts.some(text => text.includes('Chong · Bulan 午') && text.includes('Chong · Jam 午')),
    'Pilar Tahun harus menunjukkan dua partner Chong');
  assert.ok(chartTexts.some(text => text.includes('Chong · Tahun 子')),
    'Pilar Bulan/Jam harus menunjuk kembali ke Pilar Tahun');

  const layout = await page.locator('.bazi-chart-wrapper').evaluate(element => ({
    clientWidth: element.clientWidth,
    scrollWidth: element.scrollWidth,
    bodyOverflow: document.documentElement.scrollWidth - window.innerWidth,
  }));
  assert.ok(layout.scrollWidth >= layout.clientWidth, 'wrapper chart harus menampung tabel');
  assert.ok(layout.bodyOverflow <= 1, `halaman tidak boleh overflow horizontal (${layout.bodyOverflow}px)`);

  const chartCard = page.locator('.result-card').filter({ has: page.locator('#pillarsTableBody') });
  await chartCard.screenshot({ path: path.join(workspace, 'tmp', screenshotName) });

  assert.deepEqual(pageErrors, [], `page errors: ${pageErrors.join('; ')}`);
  assert.deepEqual(consoleProblems, [], `console problems: ${consoleProblems.join('; ')}`);

  await page.close();
  return layout;
}

const port = await freePort();
const baseUrl = `http://127.0.0.1:${port}`;
const phpServer = spawn('php', ['-S', `127.0.0.1:${port}`, '-t', workspace], {
  cwd: workspace,
  stdio: 'ignore',
  windowsHide: true,
});

let browser;
try {
  await waitForServer(`${baseUrl}/kalkulator-bazi.html`);
  browser = await chromium.launch({ headless: true });

  const desktop = await verifyViewport(browser, baseUrl, { width: 1440, height: 1000 }, 'natal-chong-desktop.png');
  const mobile = await verifyViewport(browser, baseUrl, { width: 390, height: 844 }, 'natal-chong-mobile.png');

  console.log(JSON.stringify({ desktop, mobile }, null, 2));
} finally {
  if (browser) await browser.close();
  phpServer.kill();
}
