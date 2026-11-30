<?php
/**
 * Theme setup and assets.
 *
 * @package EcoHaat
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'after_setup_theme',
	static function () {
		add_theme_support( 'title-tag' );
		add_theme_support( 'post-thumbnails' );
		add_theme_support( 'html5', array( 'search-form', 'gallery', 'caption', 'style', 'script' ) );
		add_theme_support(
			'custom-logo',
			array(
				'height'      => 160,
				'width'       => 160,
				'flex-width'  => true,
				'flex-height' => true,
			)
		);
		add_theme_support( 'woocommerce' );
		add_theme_support( 'wc-product-gallery-zoom' );
		add_theme_support( 'wc-product-gallery-lightbox' );
		add_theme_support( 'wc-product-gallery-slider' );
	}
);

/**
 * Google Fonts URL: Plus Jakarta Sans (Latin) + Hind Siliguri (Bangla).
 * Filter to '' to self-host or disable.
 */
function ecohaat_fonts_url() {
	return apply_filters(
		'ecohaat_fonts_url',
		'https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap'
	);
}

add_action(
	'wp_enqueue_scripts',
	static function () {
		$fonts = ecohaat_fonts_url();
		if ( $fonts ) {
			wp_enqueue_style( 'ecohaat-fonts', $fonts, array(), null ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion
		}
		wp_enqueue_style( 'ecohaat-main', ECOHAAT_URI . '/assets/css/main.css', array(), ECOHAAT_VERSION );

		if ( ! is_front_page() || ! function_exists( 'WC' ) ) {
			return;
		}

		wp_enqueue_script( 'ecohaat-order-panel', ECOHAAT_URI . '/assets/js/order-panel.js', array(), ECOHAAT_VERSION, array( 'strategy' => 'defer', 'in_footer' => true ) );
		wp_localize_script( 'ecohaat-order-panel', 'ecohaatOrder', ecohaat_order_panel_config() );
	}
);

add_action(
	'wp_head',
	static function () {
		if ( ecohaat_fonts_url() ) {
			echo '<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>' . "\n";
		}
	},
	1
);

/**
 * Configuration handed to the ordering panel script.
 */
function ecohaat_order_panel_config() {
	$threshold = ecohaat_bulk_threshold();
	$contact   = ecohaat_contact();

	return array(
		'endpoint'     => WC_AJAX::get_endpoint( '%%endpoint%%' ),
		'nonce'        => wp_create_nonce( 'ecohaat_order' ),
		'lang'         => ecohaat_current_lang(),
		'catalog'      => ecohaat_get_panel_catalog(),
		'zones'        => ecohaat_delivery_zones(),
		'bookingMode'  => ecohaat_booking_mode(),
		'bulkKg'       => $threshold,
		'cartUrl'      => wc_get_cart_url(),
		'checkoutUrl'  => wc_get_checkout_url(),
		'whatsapp'     => $contact['whatsapp_url'],
		'placeholder'  => ECOHAAT_URI . '/assets/img/story-placeholder.svg',
		'infoIcon'     => ecohaat_icon( 'info' ),
		'minusIcon'    => ecohaat_icon( 'minus' ),
		'plusIcon'     => ecohaat_icon( 'plus' ),
		'phoneHref'    => $contact['phone_href'],
		'currency'     => array(
			'symbol'   => html_entity_decode( get_woocommerce_currency_symbol(), ENT_QUOTES, 'UTF-8' ),
			'position' => get_option( 'woocommerce_currency_pos', 'left' ),
			'decimals' => wc_get_price_decimals(),
			'thousand' => wc_get_price_thousand_separator(),
			'decimal'  => wc_get_price_decimal_separator(),
		),
		'tiers'        => array_map(
			static function ( $tier ) {
				return array(
					'min'     => $tier['min'],
					'percent' => $tier['percent'],
					'free'    => $tier['free'],
				);
			},
			ecohaat_price_tiers()
		),
		'i18n'         => array(
			'outOfStock'      => __( 'Out of stock', 'ecohaat' ),
			'free'            => __( 'Free', 'ecohaat' ),
			'perItem'         => __( 'per item', 'ecohaat' ),
			'perOrder'        => __( 'per order', 'ecohaat' ),
			'delivery'        => __( 'Delivery charge', 'ecohaat' ),
			'atCheckout'      => __( 'Calculated at checkout', 'ecohaat' ),
			'regularPrice'    => __( 'Regular price', 'ecohaat' ),
			'freeDelivery'    => __( 'Free delivery', 'ecohaat' ),
			/* translators: %s: product name. */
			'aboutProduct'     => __( 'About %s', 'ecohaat' ),
			/* translators: %s: delivery charge. */
			'deliveryLine'     => __( 'Delivery charge %s', 'ecohaat' ),
			'deliveryFreeLine' => __( 'Delivery charge: free', 'ecohaat' ),
			/* translators: %s: discount percentage. */
			'offerPct'        => __( '%s% off', 'ecohaat' ),
			/* translators: %s: discount percentage. */
			'offerBoth'       => __( '%s% off + free delivery', 'ecohaat' ),
			/* translators: %s: discount percentage. */
			'discountLine'    => __( '%s% discount', 'ecohaat' ),
			/* translators: 1: discount percentage, 2: amount saved. */
			/* translators: 1: extra weight, 2: discount percentage. */
			'nudgePct'        => __( 'Add %1$s more and get %2$s% off', 'ecohaat' ),
			/* translators: 1: extra weight. */
			'nudgeFree'       => __( 'Add %1$s more and get free delivery', 'ecohaat' ),
			/* translators: 1: extra weight, 2: discount percentage. */
			'nudgeBoth'       => __( 'Add %1$s more: %2$s% off + free delivery', 'ecohaat' ),
			/* translators: %s: total weight. */
			'totalWeight'     => __( 'Total %s', 'ecohaat' ),
			/* translators: %s: amount saved. */
			'savings'         => __( 'You save %s on this order', 'ecohaat' ),
			/* translators: 1: order number, 2: order total. */
			'orderMeta'       => __( 'Order #%1$s · Total %2$s', 'ecohaat' ),
			'adding'          => __( 'Adding…', 'ecohaat' ),
			'booking'         => __( 'Booking…', 'ecohaat' ),
			'added'           => __( 'Added to your cart.', 'ecohaat' ),
			'viewCart'        => __( 'View cart', 'ecohaat' ),
			'checkout'        => __( 'Checkout', 'ecohaat' ),
			'genericError'    => __( 'Something went wrong. Please try again or call us.', 'ecohaat' ),
			'nameRequired'    => __( 'Please enter your full name.', 'ecohaat' ),
			'phoneRequired'   => __( 'Please enter your mobile number.', 'ecohaat' ),
			'phoneInvalid'    => __( 'Enter a valid 11-digit mobile number, e.g. 01712345678.', 'ecohaat' ),
			'detailsRequired' => __( 'Please add your delivery address or order details.', 'ecohaat' ),
			'fixErrors'       => __( 'Please fix the highlighted fields.', 'ecohaat' ),
			'requestQuote'    => __( 'Request a quotation', 'ecohaat' ),
			/* translators: %s: list of products and weights. */
			'quoteMessage'    => __( 'Hi! I would like a bulk quotation for: %s', 'ecohaat' ),
			/* translators: %s: product name. */
			'decrease'        => __( 'Remove 1 from %s', 'ecohaat' ),
			/* translators: %s: product name. */
			'increase'        => __( 'Add 1 more %s', 'ecohaat' ),
			/* translators: %s: product name. */
			'quantityOf'      => __( 'Quantity of %s', 'ecohaat' ),
			'chooseFirst'     => __( 'Add at least one product to continue', 'ecohaat' ),
			/* translators: %s: order number. */
			'orderMessage'    => __( 'Hi! I just booked order #%s on your website. Please confirm.', 'ecohaat' ),
			'kg'              => __( 'kg', 'ecohaat' ),
			'units'           => __( 'pcs', 'ecohaat' ),
			'thresholdKg'     => ecohaat_digits( $threshold ),
		),
	);
}

add_filter(
	'body_class',
	static function ( $classes ) {
		$classes[] = 'lang-' . ecohaat_current_lang();
		return $classes;
	}
);

/**
 * Render the brand logo (Customizer logo if set, bundled asset otherwise).
 */
function ecohaat_the_logo() {
	$name = get_bloginfo( 'name' );
	if ( has_custom_logo() ) {
		$logo_id = get_theme_mod( 'custom_logo' );
		$img     = wp_get_attachment_image( $logo_id, 'medium', false, array( 'class' => 'eh-logo__img', 'alt' => $name ) );
	} else {
		$img = sprintf(
			'<img class="eh-logo__img" src="%1$s" width="160" height="160" alt="%2$s">',
			esc_url( ECOHAAT_URI . '/assets/img/logo.png' ),
			esc_attr( $name ? $name : 'Eco হাট BD' )
		);
	}
	printf(
		'<a class="eh-logo" href="%1$s" rel="home">%2$s</a>',
		esc_url( home_url( '/' ) ),
		$img // phpcs:ignore WordPress.Security.EscapeOutput -- built from escaped parts above.
	);
}

/**
 * Format a price for server-rendered output, with Bangla digits in Bangla.
 *
 * @param float $amount Amount.
 */
function ecohaat_format_price( $amount ) {
	return ecohaat_digits( html_entity_decode( wp_strip_all_tags( wc_price( $amount ) ), ENT_QUOTES, 'UTF-8' ) );
}

/**
 * Admin notice when WooCommerce is missing.
 */
add_action(
	'admin_notices',
	static function () {
		if ( function_exists( 'WC' ) || ! current_user_can( 'install_plugins' ) ) {
			return;
		}
		echo '<div class="notice notice-warning"><p>' . esc_html__( 'Eco হাট BD needs WooCommerce for the ordering panel. Please install and activate WooCommerce.', 'ecohaat' ) . '</p></div>';
	}
);
