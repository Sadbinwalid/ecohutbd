<?php
/**
 * Eco হাট BD theme bootstrap.
 *
 * Each concern lives in its own module under /inc so future developers can
 * extend the ordering experience without touching unrelated code.
 *
 * @package EcoHaat
 */

defined( 'ABSPATH' ) || exit;

define( 'ECOHAAT_VERSION', '1.3.0' );
define( 'ECOHAAT_DIR', get_template_directory() );
define( 'ECOHAAT_URI', get_template_directory_uri() );

$ecohaat_modules = array(
	'i18n',          // Language detection, EN/BN switching, digit + string helpers.
	'icons',         // Inline SVG icon set.
	'settings',      // Customizer: hero copy, trust strip, contact, ordering rules.
	'facebook',      // Facebook Page rating + reviews (Graph API, cached) with manual fallback.
	'setup',         // Theme supports, assets, body classes.
	'term-meta',     // Category tab settings + Bangla names for terms.
	'product-meta',  // Add-ons repeater + Bangla product fields.
	'catalog',       // Builds the ordering-panel catalog from WooCommerce data.
	'pricing',       // Authoritative server-side quote calculation.
	'cart',          // Cart / checkout / order integration of add-ons + delivery.
	'ajax',          // wc-ajax endpoints: quote, add to cart, book order.
	'demo',          // Optional sample-content importer.
);

foreach ( $ecohaat_modules as $ecohaat_module ) {
	require_once ECOHAAT_DIR . '/inc/' . $ecohaat_module . '.php';
}
unset( $ecohaat_modules, $ecohaat_module );
