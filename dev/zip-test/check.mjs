// Checks a WordPress that installed dist/ecohaat.zip (see zip-test/blueprint.json), on port 9401.
import { chromium } from 'playwright-core';

const browser = await chromium.launch( { channel: 'chrome' } );
const page = await browser.newPage();
await page.goto( 'http://127.0.0.1:9401/', { waitUntil: 'networkidle' } ); // auto-login
await page.goto( 'http://127.0.0.1:9401/', { waitUntil: 'networkidle' } );
const html = await page.content();
console.log( 'order panel visible:', await page.isVisible( '#order' ) );
console.log( 'products listed:', ( await page.$$( '.eh-pitem' ) ).length );
console.log( 'PHP errors on page:', /Fatal error|Warning:|Notice:/.test( html ) );
await page.goto( 'http://127.0.0.1:9401/wp-admin/themes.php', { waitUntil: 'domcontentloaded' } );
console.log( 'active theme:', ( await page.textContent( '.theme.active .theme-name' ) ).replace( /\s+/g, ' ' ).trim() );
await browser.close();
