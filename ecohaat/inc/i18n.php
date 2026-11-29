<?php
/**
 * Internationalisation: English / Bangla.
 *
 * Strategy:
 *  - All theme strings use the `ecohaat` text domain (languages/bn_BD.*).
 *  - When Polylang or WPML is active, they own the language; this module only reads it.
 *  - Without a multilingual plugin, a lightweight switcher (?lang=bn / cookie) filters
 *    the locale so the theme, WooCommerce and core strings follow the visitor's choice.
 *  - Products / terms / add-ons can carry optional Bangla fields as a plugin-free fallback.
 *
 * @package EcoHaat
 */

defined( 'ABSPATH' ) || exit;

/**
 * Supported languages.
 *
 * @return array<string,array{locale:string,label:string,name:string,html:string}>
 */
function ecohaat_languages() {
	return apply_filters(
		'ecohaat_languages',
		array(
			'en' => array(
				'locale' => 'en_US',
				'label'  => 'EN',
				'name'   => 'English',
				'html'   => 'en',
			),
			'bn' => array(
				'locale' => 'bn_BD',
				'label'  => 'বাং',
				'name'   => 'বাংলা',
				'html'   => 'bn',
			),
		)
	);
}

/**
 * Whether a dedicated multilingual plugin manages languages.
 */
function ecohaat_has_multilingual_plugin() {
	return function_exists( 'pll_current_language' ) || defined( 'ICL_SITEPRESS_VERSION' );
}

/**
 * Current language slug ("en" or "bn").
 */
function ecohaat_current_lang() {
	static $resolved = null;

	if ( function_exists( 'pll_current_language' ) ) {
		$pll = pll_current_language( 'slug' );
		if ( $pll ) {
			return 0 === strpos( $pll, 'bn' ) ? 'bn' : 'en';
		}
	}
	if ( defined( 'ICL_LANGUAGE_CODE' ) ) {
		return 0 === strpos( ICL_LANGUAGE_CODE, 'bn' ) ? 'bn' : 'en';
	}
	if ( null !== $resolved ) {
		return $resolved;
	}

	$languages = ecohaat_languages();
	// phpcs:disable WordPress.Security.NonceVerification -- read-only language preference.
	$candidates = array(
		isset( $_GET['ecohaat_lang'] ) ? sanitize_key( wp_unslash( $_GET['ecohaat_lang'] ) ) : '',
		isset( $_GET['lang'] ) ? sanitize_key( wp_unslash( $_GET['lang'] ) ) : '',
		isset( $_COOKIE['ecohaat_lang'] ) ? sanitize_key( wp_unslash( $_COOKIE['ecohaat_lang'] ) ) : '',
		(string) get_theme_mod( 'ecohaat_default_lang', 'bn' ),
	);
	// phpcs:enable

	foreach ( $candidates as $candidate ) {
		if ( $candidate && isset( $languages[ $candidate ] ) ) {
			$resolved = $candidate;
			return $resolved;
		}
	}
	$resolved = 'en';
	return $resolved;
}

/**
 * Is the visitor browsing in Bangla?
 */
function ecohaat_is_bn() {
	return 'bn' === ecohaat_current_lang();
}

/**
 * Pick the Bangla value when browsing in Bangla and it is not empty.
 *
 * @param string $en English / default value.
 * @param string $bn Bangla value.
 */
function ecohaat_pick( $en, $bn ) {
	return ( ecohaat_is_bn() && '' !== trim( (string) $bn ) ) ? $bn : $en;
}

/**
 * Convert ASCII digits to Bangla digits when browsing in Bangla.
 *
 * @param string $text Text containing digits.
 */
function ecohaat_digits( $text ) {
	if ( ! ecohaat_is_bn() ) {
		return $text;
	}
	return strtr( (string) $text, array_combine( range( 0, 9 ), array( '০', '১', '২', '৩', '৪', '৫', '৬', '৭', '৮', '৯' ) ) );
}

/**
 * Normalise Bangla digits to ASCII (for phone validation etc.).
 *
 * @param string $text Input.
 */
function ecohaat_ascii_digits( $text ) {
	return strtr( (string) $text, array_combine( array( '০', '১', '২', '৩', '৪', '৫', '৬', '৭', '৮', '৯' ), range( 0, 9 ) ) );
}

/**
 * Filter the locale for the plugin-free switcher (front end + theme AJAX only).
 */
add_filter(
	'locale',
	static function ( $locale ) {
		if ( ecohaat_has_multilingual_plugin() ) {
			return $locale;
		}
		if ( is_admin() && ! wp_doing_ajax() ) {
			return $locale;
		}
		$languages = ecohaat_languages();
		$lang      = ecohaat_current_lang();
		return isset( $languages[ $lang ] ) ? $languages[ $lang ]['locale'] : $locale;
	}
);

/**
 * Persist an explicit ?lang= choice in a cookie.
 */
add_action(
	'init',
	static function () {
		// phpcs:ignore WordPress.Security.NonceVerification
		if ( ecohaat_has_multilingual_plugin() || ! isset( $_GET['lang'] ) || wp_doing_ajax() || headers_sent() ) {
			return;
		}
		$lang = ecohaat_current_lang();
		setcookie( 'ecohaat_lang', $lang, time() + YEAR_IN_SECONDS, COOKIEPATH ? COOKIEPATH : '/', COOKIE_DOMAIN, is_ssl(), true );
	}
);

/**
 * Language switcher links.
 *
 * @return array<int,array{slug:string,label:string,name:string,url:string,current:bool}>
 */
function ecohaat_language_links() {
	$links = array();

	if ( function_exists( 'pll_the_languages' ) ) {
		$raw = pll_the_languages( array( 'raw' => 1, 'hide_if_empty' => 0 ) );
		foreach ( (array) $raw as $item ) {
			$links[] = array(
				'slug'    => $item['slug'],
				'label'   => 0 === strpos( $item['slug'], 'bn' ) ? 'বাং' : strtoupper( $item['slug'] ),
				'name'    => $item['name'],
				'url'     => $item['url'],
				'current' => ! empty( $item['current_lang'] ),
			);
		}
		return $links;
	}

	if ( defined( 'ICL_SITEPRESS_VERSION' ) ) {
		$raw = apply_filters( 'wpml_active_languages', null, array( 'skip_missing' => 0 ) );
		foreach ( (array) $raw as $item ) {
			$links[] = array(
				'slug'    => $item['code'],
				'label'   => 0 === strpos( $item['code'], 'bn' ) ? 'বাং' : strtoupper( $item['code'] ),
				'name'    => $item['native_name'],
				'url'     => $item['url'],
				'current' => ! empty( $item['active'] ),
			);
		}
		return $links;
	}

	foreach ( ecohaat_languages() as $slug => $language ) {
		$links[] = array(
			'slug'    => $slug,
			'label'   => $language['label'],
			'name'    => $language['name'],
			'url'     => add_query_arg( 'lang', $slug ),
			'current' => ecohaat_current_lang() === $slug,
		);
	}
	return $links;
}

/**
 * Load the theme text domain.
 */
add_action(
	'after_setup_theme',
	static function () {
		load_theme_textdomain( 'ecohaat', ECOHAAT_DIR . '/languages' );
	}
);
