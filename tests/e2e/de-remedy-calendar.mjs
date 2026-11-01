import assert from 'node:assert/strict';
import { execFileSync } from 'node:child_process';
import { readFile, mkdir } from 'node:fs/promises';
import { join } from 'node:path';
import { tmpdir } from 'node:os';
import { fileURLToPath } from 'node:url';
import { chromium } from 'playwright';

const root = fileURLToPath(new URL('../../', import.meta.url));
// Exercise real controller/view output with isolated test sessions, never production credentials.
const php = `<?php
require 'vendor/autoload.php';
require 'tests/Integration/AdminControllerTest.php';
$fixture = new Tests\\Integration\\AdminControllerTest();
$fixture->setUp();
try {
    $get = static fn($name) => (new ReflectionProperty($fixture, $name))->getValue($fixture);
    $session = $get('sessionService');
    $token = $get('txManager')->transactional(fn($ctx) => $session->createAdminSession($ctx, 'admin-owner-001', 'owner', 1));
    $pages = [];
    foreach (['initial' => [], 'result' => ['branch'=>'亥','start'=>'2026-11-01'], 'partial' => ['branch'=>'亥','start'=>'2027-11-01'], 'empty' => ['branch'=>'亥','start'=>'2035-01-01'], 'invalid' => ['branch'=>'亥','start'=>'2026-02-30']] as $key => $query) {
        if ($key === 'result') $query['client_name'] = 'Budi & Sari';
        $response = $get('controller')->handle('GET', '/admin/hari-de', $query, [], [App\\Admin\\AdminController::COOKIE_SESSION_NAME => $token]);
        $pages[$key] = ['body'=>$response->getBody(), 'status'=>$response->getStatusCode(), 'headers'=>$response->getHeaders()];
    }
    echo json_encode($pages, JSON_THROW_ON_ERROR);
} finally { $fixture->tearDown(); }
`;
const fixtures = JSON.parse(execFileSync('php', [], { cwd: root, input: php, encoding: 'utf8', windowsHide: true, maxBuffer: 2 * 1024 * 1024 }));
const artifacts = process.env.DE_QA_OUTPUT || join(tmpdir(), 'bazi-de-calendar-qa');
await mkdir(artifacts, { recursive: true });
const browser = await chromium.launch();
try {
  const context = await browser.newContext();
  await context.route('http://de-calendar.test/**', async route => {
    const url = new URL(route.request().url());
    const asset = {
      '/assets/admin-portal.js': ['public_html/assets/admin-portal.js', 'text/javascript'],
      '/assets/djnordhawk-logo.png': ['public_html/assets/djnordhawk-logo.png', 'image/png'],
    }[url.pathname];
    if (asset) return route.fulfill({ body: await readFile(join(root, asset[0])), contentType: asset[1] });
    const key = !url.search ? 'initial' : ({ '2027-11-01': 'partial', '2035-01-01': 'empty', '2026-02-30': 'invalid' }[url.searchParams.get('start')] || 'result');
    const fixture = fixtures[key];
    await route.fulfill({ status: fixture.status, headers: fixture.headers, body: fixture.body });
  });
  await context.addInitScript(() => { window.printCalls = 0; window.print = () => { window.printCalls++; }; });
  const page = await context.newPage();
  const errors = [];
  page.on('pageerror', error => errors.push(error.message));
  const url = 'http://de-calendar.test/admin/hari-de';
  await page.goto(url);
  assert.equal(await page.locator('[data-print-page]').count(), 0);
  assert.equal(await page.locator('#de-branch option').count(), 13);
  await page.getByLabel('Nama klien', { exact: true }).fill('Budi & Sari');
  await page.getByLabel('Shio DE', { exact: true }).selectOption('亥');
  await page.getByLabel('Tanggal mulai', { exact: true }).fill('2026-11-01');
  await page.getByRole('button', { name: 'Cari 6 bulan' }).click();
  await page.waitForURL('**/admin/hari-de?**');
  assert.equal(new URL(page.url()).searchParams.get('branch'), '亥');
  assert.equal(new URL(page.url()).searchParams.get('client_name'), 'Budi & Sari');
  assert.equal(await page.locator('[data-de-client-print]').innerText(), 'Budi & Sari');
  await page.getByLabel('Nama klien', { exact: true }).fill('Budi Santoso');
  assert.equal(await page.locator('[data-de-client-print]').innerText(), 'Budi Santoso');
  assert.equal(await page.locator('.de-table tbody tr').count(), 15);
  assert.equal(await page.locator('.de-score-good').count(), 5);
  assert.equal(await page.locator('.de-score-bad').count(), 4);
  assert.equal(await page.locator('.de-score-normal').count(), 6);
  await page.getByRole('button', { name: 'Cetak / Simpan PDF' }).click();
  assert.equal(await page.evaluate(() => window.printCalls), 1);
  for (const [name, width, height] of [['desktop', 1440, 1000], ['mobile', 390, 844], ['small-mobile', 320, 568]]) {
    await page.setViewportSize({ width, height });
    assert.equal(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth), true, name + ': no page overflow');
    assert.equal(await page.locator('#de-branch').evaluate(el => el.getBoundingClientRect().height >= 44), true);
    await page.screenshot({ path: join(artifacts, name + '.png'), fullPage: true });
  }
  await page.setViewportSize({ width: 794, height: 1123 });
  await page.emulateMedia({ media: 'print' });
  assert.equal(await page.locator('.admin-bar').isVisible(), false);
  assert.equal(await page.locator('form[action="/admin/hari-de"]').isVisible(), false);
  assert.equal(await page.locator('[data-print-page]').isVisible(), false);
  assert.equal(await page.locator('[data-de-client-line]').isVisible(), true);
  assert.match(await page.locator('[data-de-client-line]').innerText(), /Budi Santoso/);
  assert.equal(await page.locator('.de-charity-note').isVisible(), true);
  assert.match(await page.locator('.de-charity-note').innerText(), /bederma, hanya hari baik\/buruk untuk berdoa/);
  assert.equal(await page.locator('.de-table tbody tr').count(), 15);
  assert.equal(await page.locator('.de-table').evaluate(el => el.scrollWidth <= el.clientWidth), true);
  await page.screenshot({ path: join(artifacts, 'print.png'), fullPage: true });
  await page.emulateMedia({ media: 'screen' });
  await page.goto(url + '?branch=亥&start=2027-11-01');
  assert.match(await page.locator('.de-warning').innerText(), /2027-11, 2027-12/);
  await page.emulateMedia({ media: 'print' });
  assert.equal(await page.locator('.de-warning').isVisible(), true, 'Partial-data warning must print');
  await page.emulateMedia({ media: 'screen' });
  await page.goto(url + '?branch=亥&start=2035-01-01');
  assert.equal(await page.locator('[data-print-page]').count(), 0);
  assert.match(await page.locator('.de-empty').innerText(), /Belum ada tanggal/);
  const invalid = await page.goto(url + '?branch=亥&start=2026-02-30');
  assert.equal(invalid.status(), 422);
  assert.match(await page.getByRole('alert').innerText(), /tanggal mulai yang valid/);
  assert.deepEqual(errors, []);
  console.log('PASS: search, print click, desktop/mobile, print layout, partial/empty/error states. Screenshots: ' + artifacts);
} finally {
  await browser.close();
}
