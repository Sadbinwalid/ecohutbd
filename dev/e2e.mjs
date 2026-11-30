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
const inc = n => page.click(`.eh-pitem:nth-child(${n}) [data-step="1"]`);
const dec = n => page.click(`.eh-pitem:nth-child(${n}) [data-step="-1"]`);
const qtyVal = async n => num(await page.inputValue(`.eh-pitem:nth-child(${n}) .eh-stepper__input`));

await page.goto(BASE + '/?lang=en', { waitUntil: 'networkidle' });
await page.waitForTimeout(400);

// Layout / scope
ok(!(await page.$('.eh-panel__cat')) && !(await page.$('.eh-tabs')), 'no category label above the panel title, no tabs');
ok((await page.textContent('.eh-panel__title')).includes('Order your jaggery') && await page.isVisible('.eh-panel__offer'), 'panel title + free-delivery pill kept');
ok((await page.textContent('.eh-utility__tagline')).includes("Freshness you can trust, Quality you'll love."), 'utility bar shows the tagline');
ok(!(await page.$('.eh-utility a')), 'utility bar: tagline only (no hotline, WhatsApp or email)');
ok(await page.isVisible('.eh-header a[href^="tel:"]') && await page.isVisible('.eh-header a[href*="wa.me"]'), 'header has phone number + WhatsApp');
ok((await page.textContent('.eh-header .eh-hbtn--call')).includes('1700'), 'header shows the phone number');
ok(await page.evaluate(() => { const u = document.querySelector('.eh-utility__inner').getBoundingClientRect(); const a = document.querySelector('.eh-utility__inner > li:first-child').getBoundingClientRect(); const z = document.querySelector('.eh-utility__inner > li:last-child').getBoundingClientRect(); return Math.abs((a.left - u.left) - (u.right - z.right)) < 30; }), 'utility bar items centred');
ok(!(await page.$('.eh-panel__offer--bulk')) && await page.isHidden('[data-eh="bulk-note"]'), 'no bulk pill in header; bulk notice hidden at start');
ok(Number((await page.$eval('.eh-product__name', e => getComputedStyle(e).fontSize)).replace('px', '')) >= 16 && Number((await page.$eval('.eh-product__price small', e => getComputedStyle(e).fontSize)).replace('px', '')) >= 16, 'larger product name and price text');
ok(Number((await page.$eval('.eh-from strong', e => getComputedStyle(e).fontSize)).replace('px', '')) >= 22, 'bigger starting price on the left');
ok(await page.$eval('[data-eh="acc-details"] .eh-acc__title', e => getComputedStyle(e).fontSize) === await page.$eval('.eh-block__title', e => getComputedStyle(e).fontSize), 'Your details title matches Choose products');
ok(Number((await page.$eval('.eh-block__head', e => getComputedStyle(e).fontSize)).replace('px', '')) >= 17, 'Choose products title is bigger');
ok(!(await page.textContent('.eh-products')).match(/Honey|Ghee/), 'honey & ghee hidden');
ok((await page.textContent('.eh-products')).includes('Chocolate Jaggery'), 'chocolate jaggery listed');
ok((await page.$$('.eh-pitem .eh-stepper')).length === 4, 'every product has its own quantity stepper');
ok(!(await page.$('.eh-chips')) && !(await page.$('[data-eh="acc-product"]')) && !(await page.$('input[name="product"]')), 'no separate product choice or size step');
ok((await page.textContent('.eh-pitem:nth-child(1) .eh-product__price')).includes('/ 1 kg'), 'price shown per 1 kg');
ok(await page.isDisabled('[data-eh="book"]') && await page.isVisible('[data-eh="fill-hint"]'), 'confirm inactive at start');
ok((await page.textContent('[data-eh="fill-hint"]')).includes('at least one product'), 'hint asks for a product first', (await page.textContent('[data-eh="fill-hint"]')).trim());
ok((await page.textContent('[data-eh="total"]')).trim() === '—', 'no total before anything is added');
ok(await page.isDisabled('.eh-pitem:nth-child(1) [data-step="-1"]'), 'minus disabled at 0');
ok(!(await page.$('[data-eh="add-to-cart"]')), 'Add to cart hidden for launch');
ok(!(await page.$('#eh-email')), 'no email field');
ok(!(await page.$('.eh-pitem .eh-addons')), 'no add-ons shown');
ok(!(await page.$('.eh-seg')), 'no delivery-area picker');
ok((await page.textContent('.eh-delivery')).includes('120'), 'delivery charge note shows ৳120', (await page.textContent('.eh-delivery')).trim().replace(/\s+/g, ' '));
ok(await page.getAttribute('[data-eh="acc-details"] .eh-acc__head', 'aria-expanded') === 'false', 'details step collapsed by default');

// Left column: 3 key points, COD tag, socials, rating.
ok((await page.$$('.eh-usps li')).length === 3, 'three key points');
ok(await page.isVisible('.eh-from__tag'), 'cash-on-delivery tag next to price');
ok((await page.$$('.eh-story .eh-social__link')).length >= 3 && await page.isVisible('.eh-story .eh-rating'), 'rating + social icons sit on the image');
ok((await page.getAttribute('.eh-story .eh-social__link--facebook', 'href')).includes('facebook.com/ecohaatbd51'), 'Facebook icon links to ecohaatbd51');
ok((await page.getAttribute('.eh-story .eh-rating', 'href')).includes('ecohaatbd51/reviews'), 'rating links to the Facebook reviews');
ok(!(await page.$('.eh-story__link')) && !(await page.$('.eh-social')), 'old image button and rating row removed');
ok((await page.textContent('.eh-story__title')).includes('Made fresh every morning'), 'image title shown on the image');
ok((await page.textContent('.eh-story .eh-rating')).includes('4.9') && !(await page.$('.eh-review')), 'Facebook not connected: manual 4.9 rating, no invented reviews');
ok(!(await page.$('.eh-product__desc')), 'product rows without subtext');

// Info pop-up: opens with details, does not change quantities, closes.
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
ok(await qtyVal(1) === 0 && await qtyVal(3) === 0, 'info click does not add the product');

// Jhola 1 kg → 590 + 120; details opens
let d = await lastQuote(() => inc(2));
await page.waitForTimeout(150);
ok(d.total === 590 + 120 && d.discount === 0, '1 kg Jhola: no discount, ৳120 delivery', d.total);
ok(await page.getAttribute('[data-eh="acc-details"] .eh-acc__head', 'aria-expanded') === 'true', 'details opens after first quantity change');
ok(await page.isVisible('.eh-pitem:nth-child(2).is-active') && !(await page.$('.eh-pitem__line')), 'row highlighted, no price line under it');
ok(/Total 1 kg · ৳ ?590/.test(await page.textContent('[data-eh="weight"]')) && await page.isVisible('.eh-qtyrow [data-eh="weight"] ~ .eh-delivery'), 'total kg + amount beside the delivery pill', await page.textContent('[data-eh="weight"]'));

// + 1 kg Patali → 2 kg in total across two products: 10% off, delivery stays
d = await lastQuote(() => inc(1));
await page.waitForTimeout(100);
await page.waitForTimeout(50);
ok(d.lines.length === 2 && d.discount === 128 && d.delivery === 120 && d.total === 1280 - 128 + 120, 'Jhola 1 + Patali 1 = 2 kg: 10% off whole order + ৳120 = 1272', JSON.stringify({ t: d.total, disc: d.discount, del: d.delivery }));
ok((await page.textContent('[data-eh="nudge"]')).match(/^Add 1 kg more and get free delivery$/), 'nudge: 1 kg more for free delivery', await page.textContent('[data-eh="nudge"]'));
ok((await page.textContent('[data-eh="summary-list"]')).match(/Patali Jaggery[\s\S]*Liquid Jaggery/), 'summary lists both products');
ok(!(await page.$('[data-eh="discount-tag"]')) && await page.isHidden('[data-eh="bulk-note"]'), 'no discount tag; no bulk notice at 2 kg');

// + 1 kg Chocolate → 3 kg: 10% off + free delivery
d = await lastQuote(() => inc(3));
ok(d.lines.length === 3 && d.discount === 203 && d.delivery === 0 && d.freeDelivery && d.total === 2030 - 203, '3 products, 3 kg: 10% off + free delivery = 1827', d.total);
await page.waitForTimeout(100);
ok(/free/i.test(await page.textContent('[data-eh="delivery"]')), 'delivery pill says free at 3 kg', (await page.textContent('[data-eh="delivery"]')).trim());
ok(/Total 3 kg · ৳ ?1,827/.test(await page.textContent('[data-eh="weight"]')), 'total chip: 3 kg · products after discount', await page.textContent('[data-eh="weight"]'));
ok((await page.textContent('[data-eh="summary-list"]')).match(/10% discount[\s\S]*Free/), 'summary shows discount + free delivery');

// Typing a quantity
const typed = quote();
await page.fill('.eh-pitem:nth-child(3) .eh-stepper__input', '2');
d = (await (await typed).json()).data;
ok(d.weightKg === 4 && d.total === Math.round((690 + 590 + 1500) * 0.9), 'typed quantity 2 for Chocolate → 4 kg', d.total);

// Bulk notice at 5 kg, bulk alert above 5 kg.
d = await lastQuote(() => inc(4));
await page.waitForTimeout(100);
ok(d.weightKg === 5 && !d.isBulk && await page.isVisible('[data-eh="bulk-note"]') && (await page.textContent('[data-eh="bulk-note"]')).includes('Get a quotation') && /^tel:/.test(await page.getAttribute('[data-eh="bulk-note"] a', 'href')), 'at 5 kg: quotation notice with Call us (tel:) button', d.weightKg);
d = await lastQuote(() => inc(4));
ok(d.isBulk && d.weightKg === 6, '6 kg mixed → bulk', d.weightKg);
await page.waitForTimeout(100);
ok(await page.isVisible('[data-eh="bulk-note"]') && /Nothing is wrong/.test(await page.textContent('[data-eh="bulk-note"]')) && !(await page.$('.eh-bulk-alert')), 'above 5 kg: same yellow banner explains phone confirmation (no second banner)', await page.textContent('[data-eh="bulk-note"]'));
await page.waitForTimeout(100);
ok(await page.isDisabled('[data-eh="book"]'), 'booking paused above 5 kg');
ok(/^tel:/.test(await page.getAttribute('[data-eh="bulk-link"]', 'href')), 'Call us dials the phone');

// Back to Jhola 2 kg only: remove others.
for (let i = 0; i < 2; i++) await lastQuote(() => dec(4));
await lastQuote(() => dec(3));
await lastQuote(() => dec(3));
await lastQuote(() => dec(1));
d = await lastQuote(() => inc(2));
ok(d.lines.length === 1 && d.total === 1182, 'Jhola 2 kg only = 1180 − 118 + 120 = 1182', d.total);
ok(await qtyVal(1) === 0 && !(await page.$('.eh-pitem:nth-child(1).is-active')), 'removed product back to 0, not highlighted');
d = await lastQuote(() => inc(1));
ok(d.lines.length === 2 && d.total === 1870 - 187, 'Patali 1 kg + Jhola 2 kg = 3 kg: 1870 − 187, free delivery = 1683', d.total);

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
ok(book.success && num(book.data.total) === 1683, 'two-product order booked, total 1683', JSON.stringify(book.data));
await page.waitForTimeout(200);
ok((await page.textContent('[data-eh="success-text"]')).includes('24 hours'), 'confirmation mentions 24-hour call');

if (book.success) {
  const adm = await ctx.newPage();
  await adm.goto(BASE + '/wp-admin/admin.php?page=wc-orders&action=edit&id=' + book.data.orderNumber, { waitUntil: 'domcontentloaded' });
  let t = await adm.textContent('body');
  if (!/Jhola/.test(t)) { await adm.goto(BASE + '/wp-admin/post.php?action=edit&post=' + book.data.orderNumber); t = await adm.textContent('body'); }
  ok(/Liquid Jaggery/.test(t) && /Patali Jaggery/.test(t), 'order has a line for each product (Patali + Jhola)');
  ok(/Free delivery/.test(t), 'order shipping line: free delivery');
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
ok((await bn.textContent('.eh-block__head')).includes('পণ্য ও পরিমাণ'), 'Bangla step title');
ok((await bn.textContent('.eh-utility__tagline')).includes('ভরসার সতেজতা'), 'Bangla tagline');
for (let i = 0; i < 2; i++) { const bq = bn.waitForResponse(r => r.url().includes('ecohaat_quote')); await bn.click('.eh-pitem:nth-child(1) [data-step="1"]'); await bq; }
await bn.waitForTimeout(300);
ok((await bn.textContent('[data-eh="total"]')).match(/[০-৯]/), 'Bangla digits in total', await bn.textContent('[data-eh="total"]'));
ok((await bn.textContent('[data-eh="nudge"]')).includes('ফ্রি ডেলিভারি'), 'Bangla nudge', await bn.textContent('[data-eh="nudge"]'));
ok(num(await bn.inputValue('.eh-pitem:nth-child(1) .eh-stepper__input')) === 2 && (await bn.inputValue('.eh-pitem:nth-child(1) .eh-stepper__input')).includes('২'), 'Bangla digits in stepper');

ok(errors.length === 0, 'no JS errors', errors.join(' | '));
console.log(`\n${pass} passed, ${fail} failed`);
await b.close();
process.exit(fail ? 1 : 0);
