// Back-end paths: Add to cart (with quantity offers) and the "WooCommerce checkout" booking mode.
// Run against a fresh local server: node e2e-backend.mjs
import { chromium } from 'playwright-core';

const BASE = 'http://127.0.0.1:9400';
const browser = await chromium.launch({ channel: 'chrome' });
const ctx = await browser.newContext({ viewport: { width: 1440, height: 900 } });
const page = await ctx.newPage();
let pass = 0;
let fail = 0;
const ok = (cond, msg, extra = '') => {
	cond ? pass++ : fail++;
	console.log((cond ? 'PASS ' : 'FAIL ') + msg + (extra !== '' ? '  → ' + extra : ''));
};

// Change theme settings through the Customizer JS API (as an admin would).
async function setMods(mods) {
	await page.goto(BASE + '/wp-admin/customize.php', { waitUntil: 'domcontentloaded' });
	await page.waitForFunction(() => window.wp && wp.customize && wp.customize('ecohaat_booking_mode'), null, { timeout: 60000 });
	await page.evaluate(async (m) => {
		Object.entries(m).forEach(([k, v]) => wp.customize(k).set(v));
		await new Promise((resolve) => { wp.customize.previewer.save().always(resolve); });
	}, mods);
}

// Playground logs the browser in as admin on the first front-end visit.
await page.goto(BASE + '/', { waitUntil: 'networkidle' });

// 1. Add to cart: Patali 2 kg + Jhola 1 kg → two cart lines, 10% discount fee, no delivery fee.
await setMods({ ecohaat_show_add_to_cart: true });
await page.goto(BASE + '/?lang=en', { waitUntil: 'networkidle' });
ok(await page.isVisible('[data-eh="add-to-cart"]'), 'Add to cart button appears when enabled');
for (const n of [1, 1, 2]) {
	const quote = page.waitForResponse((r) => r.url().includes('ecohaat_quote'));
	await page.click(`.eh-pitem:nth-child(${n}) [data-step="1"]`);
	await quote;
}
const added = page.waitForResponse((r) => r.url().includes('ecohaat_add_to_cart'));
await page.click('[data-eh="add-to-cart"]');
const addRes = await (await added).json();
ok(addRes.success, 'added to cart', JSON.stringify(addRes.data));

await page.goto(BASE + '/cart/', { waitUntil: 'networkidle' });
await page.waitForTimeout(1500);
const cart = (await page.textContent('body')).replace(/\s+/g, ' ');
ok(/10% quantity discount/.test(cart), 'cart shows 10% quantity discount');
ok(!/Delivery ৳ ?120/.test(cart), 'no ৳120 delivery fee at 3 kg');
ok(/Patali Jaggery/.test(cart) && /Liquid Jaggery/.test(cart), 'cart has both products');
ok(cart.includes('1,773'), 'cart total 1,970 − 197 = 1,773');
await page.screenshot({ path: 'shots/cart.png', fullPage: true });

// 2. "WooCommerce checkout" booking mode → redirect to checkout with the phone prefilled.
await setMods({ ecohaat_booking_mode: 'checkout', ecohaat_show_add_to_cart: false });
await page.goto(BASE + '/?lang=en', { waitUntil: 'networkidle' });
ok((await page.textContent('[data-eh="book"]')).includes('checkout'), 'button reads Book & checkout');
await page.click('.eh-pitem:nth-child(3) [data-step="1"]');
await page.waitForTimeout(400);
await page.fill('#eh-name', 'Test Buyer');
await page.fill('#eh-phone', '01712345678');
await page.fill('#eh-details', 'House 1, Road 1, Jhenaidah');
await Promise.all([page.waitForURL(/checkout/, { timeout: 30000 }), page.click('[data-eh="book"]')]);
ok(/checkout/.test(page.url()), 'redirected to WooCommerce checkout', page.url());
await page.waitForTimeout(2500);
ok((await page.content()).includes('01712345678'), 'checkout prefilled with phone');

// Restore defaults.
await setMods({ ecohaat_booking_mode: 'request', ecohaat_show_add_to_cart: false });
console.log(`\n${pass} passed, ${fail} failed`);
await browser.close();
process.exit(fail ? 1 : 0);
