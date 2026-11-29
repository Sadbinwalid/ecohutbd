import { chromium } from 'playwright-core';
const [,, url = 'http://127.0.0.1:9400/', out = 'shots', ...sizes] = process.argv;
const list = sizes.length ? sizes : ['1440x900', '1366x768', '1024x1366', '820x1180', '390x844'];
const browser = await chromium.launch({ channel: 'chrome' });
for (const s of list) {
  const [w, h] = s.split('x').map(Number);
  const page = await browser.newPage({ viewport: { width: w, height: h }, deviceScaleFactor: 1 });
  const errors = [];
  page.on('pageerror', e => errors.push(e.message));
  page.on('console', m => m.type() === 'error' && errors.push(m.text()));
  await page.goto(url, { waitUntil: 'networkidle' });
  await page.waitForTimeout(600);
  await page.screenshot({ path: `${out}-${s}.png` });
  const overflow = await page.evaluate(() => document.documentElement.scrollWidth > innerWidth);
  const full = await page.evaluate(() => document.documentElement.scrollHeight);
  console.log(s, 'docHeight', full, 'hOverflow', overflow, errors.length ? 'ERRORS: ' + errors.join(' | ') : '');
  await page.close();
}
await browser.close();
