// Records the ordering flow and writes animated GIFs + the theme screenshot.
//   node walkthrough.mjs            (needs the local server on :9400)
// Output: ../docs/walkthrough-desktop.gif, ../docs/walkthrough-mobile.gif, ../ecohaat/screenshot.png
import { chromium } from 'playwright-core';
import gifenc from 'gifenc';
const { GIFEncoder, quantize, applyPalette } = gifenc;
import { PNG } from 'pngjs';
import { writeFileSync, mkdirSync } from 'node:fs';

const BASE = 'http://127.0.0.1:9400';
mkdirSync('../docs', { recursive: true });

// Hide the WordPress admin bar (the local site is logged in as admin).
const CLEAN = '#wpadminbar{display:none!important} html{margin-top:0!important} .admin-bar .eh-header{top:0!important}';

async function record( { width, height, file, mobile } ) {
	const browser = await chromium.launch( { channel: 'chrome' } );
	const ctx = await browser.newContext( { viewport: { width, height }, deviceScaleFactor: 1, isMobile: !! mobile, hasTouch: !! mobile } );
	const page = await ctx.newPage();
	await page.goto( BASE + '/', { waitUntil: 'networkidle' } ); // auto-login
	await page.goto( BASE + '/?lang=bn', { waitUntil: 'networkidle' } );
	await page.addStyleTag( { content: CLEAN } );
	await page.waitForTimeout( 400 );

	const gif = GIFEncoder();
	let n = 0;
	const frame = async ( delay ) => {
		const buf = await page.screenshot( { type: 'png' } );
		if ( process.env.FRAMES_DIR ) { writeFileSync( `${ process.env.FRAMES_DIR }/${ file.split( '/' ).pop() }-${ String( n++ ).padStart( 2, '0' ) }.png`, buf ); }
		const png = PNG.sync.read( buf );
		const palette = quantize( png.data, 256 );
		gif.writeFrame( applyPalette( png.data, palette ), png.width, png.height, { palette, delay } );
	};
	const quote = () => page.waitForResponse( ( r ) => r.url().includes( 'ecohaat_quote' ) ).catch( () => {} );
	const scrollTo = async ( sel, offset ) => {
		await page.evaluate( ( [ s, o ] ) => window.scrollTo( { top: document.querySelector( s ).getBoundingClientRect().top + scrollY - o } ), [ sel, offset ] );
		await page.waitForTimeout( 250 );
	};

	await frame( 2200 );
	if ( mobile ) { await scrollTo( '#order', 70 ); await frame( 1200 ); }

	// Product info pop-up.
	await page.click( '.eh-pitem:nth-child(3) .eh-pinfo' );
	await page.waitForTimeout( 350 );
	await frame( 2600 );
	await page.click( '[data-eh="info-close"]' );
	await page.waitForTimeout( 200 );
	await frame( 600 );

	// Choose a product → step folds.
	let q = quote();
	await page.click( '.eh-pitem:nth-child(2) .eh-product' );
	await q; await page.waitForTimeout( 350 );
	if ( mobile ) { await scrollTo( '.eh-block', 70 ); }
	await frame( 1400 );

	// 2 kg → 10% off; 3 kg → free delivery.
	q = quote(); await page.click( '.eh-chip:nth-child(2)' ); await q; await page.waitForTimeout( 250 );
	await frame( 1800 );
	q = quote(); await page.click( '.eh-chip:nth-child(3)' ); await q; await page.waitForTimeout( 250 );
	await frame( 2000 );

	// Details: confirm stays inactive until mobile + address are valid.
	await scrollTo( '[data-eh="acc-details"]', mobile ? 70 : 120 );
	await frame( 1200 );
	await page.type( '#eh-phone', '01712345678', { delay: 0 } );
	await frame( 700 );
	const address = 'বাসা ১২, রোড ৩, ঝিনাইদহ সদর';
	await page.fill( '#eh-details', address );
	await page.waitForTimeout( 150 );
	await scrollTo( '.eh-cta', mobile ? height - 160 : height - 220 );
	await frame( 1800 );

	// Confirm → success.
	const booked = page.waitForResponse( ( r ) => r.url().includes( 'ecohaat_book_order' ) );
	await page.click( '[data-eh="book"]' );
	await booked; await page.waitForTimeout( 400 );
	await scrollTo( '#order', 70 );
	await frame( 3500 );

	gif.finish();
	writeFileSync( file, gif.bytes() );
	console.log( 'wrote', file, ( gif.bytes().length / 1024 / 1024 ).toFixed( 2 ) + ' MB' );
	await browser.close();
}

async function themeScreenshot() {
	const browser = await chromium.launch( { channel: 'chrome' } );
	const page = await browser.newPage( { viewport: { width: 1200, height: 900 } } );
	await page.goto( BASE + '/', { waitUntil: 'networkidle' } );
	await page.goto( BASE + '/?lang=bn', { waitUntil: 'networkidle' } );
	await page.addStyleTag( { content: CLEAN } );
	await page.waitForTimeout( 400 );
	await page.screenshot( { path: '../ecohaat/screenshot.png' } );
	console.log( 'wrote ../ecohaat/screenshot.png' );
	await browser.close();
}

await themeScreenshot();
await record( { width: 1280, height: 800, file: '../docs/walkthrough-desktop.gif' } );
await record( { width: 390, height: 844, file: '../docs/walkthrough-mobile.gif', mobile: true } );
