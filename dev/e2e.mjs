import { chromium } from 'playwright-core';
const BASE = 'http://127.0.0.1:9400';
const b = await chromium.launch({ channel: 'chrome' });
const ctx = await b.newContext({ viewport: { width: 1440, height: 900 } });
const page = await ctx.newPage();
const errors = [];
page.on('pageerror', e => errors.push(e.message));
let pass = 0, fail = 0;
const ok = (cond, msg, extra = '') => { cond ? pass++ : fail++; console.log((cond ? 'PASS ' : 'FAIL ') + msg + (extra !== '' ? '  → ' + extra : '')); };
const num = s => Number(String(s).replace(/[০-৯]/g, c => '০১২৩৪৫৬৭৮৯'.indexOf(c)).replace(/[^\d.]/g, ''));
const quote = () => page.waitForResponse(r => r.url().includes('ecohaat_quote'));
const total = async () => num(await page.textContent('[data-eh="total"]'));
const lastQuote = async (action) => { const q = quote(); await action(); return (await (await q).json()).data; };
const chip = n => page.click(`.eh-chip:nth-child(${n})`);

await page.goto(BASE + '/?lang=en', { waitUntil: 'networkidle' });
await page.waitForTimeout(400);

// Layout / scope
ok(await page.isVisible('.eh-panel__cat') && !(await page.$('.eh-tabs')), 'single category in panel header, no tabs');
ok((await page.textContent('.eh-panel__cat')).includes('Date Palm Jaggery'), 'category is Date Palm Jaggery');
ok(!(await page.textContent('.eh-products')).match(/Honey|Ghee/), 'honey & ghee hidden');
ok((await page.textContent('.eh-products')).includes('Chocolate Jaggery'), 'chocolate jaggery listed');
ok(await page.isDisabled('[data-eh="book"]') && await page.isVisible('[data-eh="fill-hint"]'), 'confirm inactive until details filled');
ok(!(await page.$('[data-eh="add-to-cart"]')), 'Add to cart hidden for launch');
ok(!(await page.$('#eh-email')), 'no email field');
ok(await page.isHidden('[data-eh="addons-group"]'), 'no add-ons shown');
ok(!(await page.$('.eh-seg')), 'no delivery-area picker');
ok((await page.textContent('.eh-delivery')).includes('120'), 'delivery charge note shows ৳120', (await page.textContent('.eh-delivery')).trim().replace(/\s+/g, ' '));
ok((await page.textContent('.eh-chips')).match(/1 kg[\s\S]*2 kg[\s\S]*3 kg/), 'sizes 1/2/3 kg');
ok(await page.getAttribute('[data-eh="acc-product"] .eh-acc__head', 'aria-expanded') === 'true', 'product step open by default');
ok(await page.getAttribute('[data-eh="acc-details"] .eh-acc__head', 'aria-expanded') === 'false', 'details step collapsed by default');

// Left column: 3 key points, COD tag, socials, rating.
ok((await page.$$('.eh-usps li')).length === 3, 'three key points');
ok(await page.isVisible('.eh-from__tag'), 'cash-on-delivery tag next to price');
ok((await page.$$('.eh-social__link')).length >= 3 && await page.isVisible('.eh-rating'), 'social icons + rating');
ok(!(await page.$('.eh-product__desc')), 'product rows without subtext');

// Info pop-up: opens with details, does not change selection, closes.
await page.click('.eh-pitem:nth-child(3) .eh-pinfo');
await page.waitForTimeout(250);
ok(await page.isVisible('[data-eh="info"]') && (await page.textContent('[data-eh="info-title"]')).includes('Chocolate'), 'info pop-up shows product');
ok((await page.textContent('[data-eh="info-details"]')).length > 40 && await page.isVisible('[data-eh="info-media"] img'), 'pop-up has image + details');
ok(!(await page.$('[data-eh="info"] button[type="submit"]')), 'pop-up is info-only (no select button)');
await page.click('[data-eh="info-close"]');
await page.waitForTimeout(150);
ok(await page.isHidden('[data-eh="info"]'), 'close button closes pop-up');
await page.click('.eh-pitem:nth-child(1) .eh-pinfo'); await page.waitForTimeout(200);
await page.keyboard.press('Escape'); await page.waitForTimeout(150);
ok(await page.isHidden('[data-eh="info"]'), 'Escape closes pop-up');
ok(await page.getAttribute('[data-eh="acc-product"] .eh-acc__head', 'aria-expanded') === 'true', 'info click does not select/fold');

// Default: Patali 1 kg × 1 = 690 + 120
ok(await total() === 810, 'default 1 kg = 690 + 120 delivery', await total());

// Choose Jhola → product step folds
let d = await lastQuote(() => page.click('.eh-pitem:nth-child(2) .eh-product'));
await page.waitForTimeout(300);
ok(await page.getAttribute('[data-eh="acc-product"] .eh-acc__head', 'aria-expanded') === 'false', 'product step folds after choice');
ok((await page.textContent('[data-eh="product-value"]')).includes('Jhola'), 'folded header shows chosen product');
ok(d.total === 590 + 120 && d.discount === 0, '1 kg: no discount, ৳120 delivery', d.total);
ok((await page.textContent('[data-eh="delivery"]')).includes('120'), 'delivery pill shows ৳120 under 3 kg');
ok(await page.isVisible('.eh-chips'), 'size & quantity always visible');

// 2 kg → 10% off, delivery stays; details opens
d = await lastQuote(() => chip(2));
await page.waitForTimeout(100);
ok(d.discount === 118 && d.delivery === 120 && d.total === 1180 - 118 + 120, '2 kg: 10% off + ৳120 delivery = 1182', JSON.stringify({ t: d.total, disc: d.discount, del: d.delivery }));
ok(await page.getAttribute('[data-eh="acc-details"] .eh-acc__head', 'aria-expanded') === 'true', 'details opens after size choice');
ok((await page.textContent('[data-eh="nudge"]')).match(/^Add 1 kg more and get free delivery$/), 'nudge: 1 kg more for free delivery (no repeated %)', await page.textContent('[data-eh="nudge"]'));

// 3 kg → 10% off + free delivery
d = await lastQuote(() => chip(3));
ok(d.discount === 177 && d.delivery === 0 && d.freeDelivery && d.total === 1770 - 177, '3 kg: 10% off + free delivery = 1593', d.total);
await page.waitForTimeout(100);
ok(/free/i.test(await page.textContent('[data-eh="delivery"]')), 'delivery pill says free at 3 kg', (await page.textContent('[data-eh="delivery"]')).trim());
await page.waitForTimeout(100);
ok((await page.textContent('[data-eh="summary-list"]')).match(/10% discount[\s\S]*Free/), 'summary shows discount + free delivery');

// 1 kg × 3 = 3 kg → same offer (by weight)
await lastQuote(() => chip(1));
await lastQuote(() => page.click('[data-eh="qty-inc"]'));
d = await lastQuote(() => page.click('[data-eh="qty-inc"]'));
ok(d.total === 1593 && d.freeDelivery, '1 kg × 3 gets the 3 kg offer', d.total);

// Bulk: > 5 kg. 1 kg × 5 OK; × 6 bulk.
await lastQuote(() => page.click('[data-eh="qty-inc"]'));
d = await lastQuote(() => page.click('[data-eh="qty-inc"]'));
ok(!d.isBulk && d.total === 2950 - 295, '5 kg allowed (2655)', d.total);
d = await lastQuote(() => page.click('[data-eh="qty-inc"]'));
await page.waitForTimeout(100);
ok(d.isBulk && await page.isVisible('[data-eh="bulk-alert"]') && await page.isDisabled('[data-eh="book"]'), '6 kg → bulk quotation, button disabled');
for (let i = 0; i < 4; i++) await lastQuote(() => page.click('[data-eh="qty-dec"]'));
await lastQuote(() => chip(2)); // 2 kg × 2 = 4 kg
d = await lastQuote(() => page.click('[data-eh="qty-dec"]')); // 2 kg × 1
ok(d.total === 1182, 'back to 2 kg × 1 = 1182', d.total);

// Button activation: phone + address required, name optional.
await page.fill('#eh-phone', '12345');
await page.fill('#eh-details', 'House 7, Road 3, Mirpur, Dhaka');
ok(await page.isDisabled('[data-eh="book"]'), 'invalid phone keeps confirm inactive');
await page.fill('#eh-phone', '০১৮১২৩৪৫৬৭৮');
ok(await page.isEnabled('[data-eh="book"]') && await page.isHidden('[data-eh="fill-hint"]'), 'valid phone + address (no name) activates confirm');
await page.fill('#eh-details', '');
ok(await page.isDisabled('[data-eh="book"]'), 'clearing address deactivates confirm');
await page.fill('#eh-details', 'House 7, Road 3, Mirpur, Dhaka');
await page.fill('#eh-name', 'Karim Ahmed');
// Collapse/expand details keeps values and shows summary in header
await page.click('[data-eh="acc-details"] .eh-acc__head');
ok((await page.textContent('[data-eh="details-value"]')).includes('Karim Ahmed'), 'collapsed details header shows name · phone');
await page.click('[data-eh="acc-details"] .eh-acc__head');

const bookP = page.waitForResponse(r => r.url().includes('ecohaat_book_order'));
await page.click('[data-eh="book"]');
const book = await (await bookP).json();
ok(book.success && num(book.data.total) === 1182, 'order booked, total 1182', JSON.stringify(book.data));
await page.waitForTimeout(200);
ok((await page.textContent('[data-eh="success-text"]')).includes('24 hours'), 'confirmation mentions 24-hour call');

if (book.success) {
  const adm = await ctx.newPage();
  await adm.goto(BASE + '/wp-admin/admin.php?page=wc-orders&action=edit&id=' + book.data.orderNumber, { waitUntil: 'domcontentloaded' });
  let t = await adm.textContent('body');
  if (!/Jhola/.test(t)) { await adm.goto(BASE + '/wp-admin/post.php?action=edit&post=' + book.data.orderNumber); t = await adm.textContent('body'); }
  ok(/Liquid Jaggery/.test(t) && /2 kg/.test(t), 'order line: Liquid Jaggery 2 kg');
  ok(/10% quantity discount/.test(t), 'order has 10% discount line');
  ok(/On hold/i.test(t) && /01812345678/.test(t), 'on-hold, phone normalised');
  await adm.screenshot({ path: 'shots/order-admin.png', fullPage: true });
}

// Bangla (default language)
const bn = await (await b.newContext({ viewport: { width: 1440, height: 900 } })).newPage();
await bn.goto(BASE + '/', { waitUntil: 'networkidle' });
await bn.waitForTimeout(400);
ok((await bn.getAttribute('html', 'lang')).startsWith('bn'), 'Bangla is the default language');
ok((await bn.textContent('h1')).includes('খেজুরের গুড়'), 'Bangla headline', await bn.textContent('h1'));
ok((await bn.textContent('[data-eh="total"]')).match(/[০-৯]/), 'Bangla digits', await bn.textContent('[data-eh="total"]'));
const bq = bn.waitForResponse(r => r.url().includes('ecohaat_quote') && r.request().postData().includes('variation_id')); await bn.click('.eh-chip:nth-child(2)'); console.log('bn quote', JSON.stringify((await (await bq).json()).data.nextOffer)); await bn.waitForTimeout(300);
ok((await bn.textContent('[data-eh="nudge"]')).includes('ফ্রি ডেলিভারি'), 'Bangla nudge', await bn.textContent('[data-eh="nudge"]'));
ok((await bn.textContent('.eh-chips')).includes('১০% ছাড়'), 'Bangla offer badges');

ok(errors.length === 0, 'no JS errors', errors.join(' | '));
console.log(`\n${pass} passed, ${fail} failed`);
await b.close();
process.exit(fail ? 1 : 0);
