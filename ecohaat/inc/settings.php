<?php
/**
 * Theme settings (Appearance → Customize → Eco হাট BD).
 *
 * Every piece of hero copy has an English and a Bangla field. Leaving a field
 * blank falls back to the translated default, so the site is always fully
 * bilingual out of the box.
 *
 * @package EcoHaat
 */

defined( 'ABSPATH' ) || exit;

const ECOHAAT_FACEBOOK_URL = 'https://www.facebook.com/ecohaatbd51';

/**
 * Default (translatable) copy. Keys map to theme mods `ecohaat_{key}` and `ecohaat_{key}_bn`.
 *
 * @return array<string,array{label:string,default:string,section:string,multiline?:bool}>
 */
function ecohaat_text_fields() {
	return apply_filters(
		'ecohaat_text_fields',
		array(
			'tagline'        => array( 'section' => 'utility', 'label' => __( 'Tagline', 'ecohaat' ), 'default' => __( 'Freshness you can trust, Quality you\'ll love.', 'ecohaat' ) ),
			'header_cta'     => array( 'section' => 'hero', 'label' => __( 'Header button label', 'ecohaat' ), 'default' => __( 'Order now', 'ecohaat' ) ),
			'eyebrow'        => array( 'section' => 'hero', 'label' => __( 'Eyebrow', 'ecohaat' ), 'default' => __( 'New season · Limited stock', 'ecohaat' ) ),
			'headline'       => array( 'section' => 'hero', 'label' => __( 'Headline (3–4 words)', 'ecohaat' ), 'default' => __( 'Pure Date Palm Jaggery', 'ecohaat' ) ),
			'description'    => array( 'section' => 'hero', 'label' => __( 'Supporting description', 'ecohaat' ), 'multiline' => true, 'default' => __( 'Made from fresh morning sap, slow-boiled the traditional way. No sugar, no colour, no chemicals — just the real winter taste for your pitha and payesh.', 'ecohaat' ) ),
			'price_label'    => array( 'section' => 'hero', 'label' => __( 'Price label', 'ecohaat' ), 'default' => __( 'Starts at', 'ecohaat' ) ),
			'usp_1'          => array( 'section' => 'hero', 'label' => __( 'Key point 1', 'ecohaat' ), 'default' => __( 'No added sugar', 'ecohaat' ) ),
			'usp_2'          => array( 'section' => 'hero', 'label' => __( 'Key point 2', 'ecohaat' ), 'default' => __( 'Chemical-free', 'ecohaat' ) ),
			'usp_3'          => array( 'section' => 'hero', 'label' => __( 'Key point 3', 'ecohaat' ), 'default' => __( 'Leak-proof pack', 'ecohaat' ) ),
			'price_tag'      => array( 'section' => 'hero', 'label' => __( 'Tag next to the price', 'ecohaat' ), 'default' => __( 'Cash on delivery', 'ecohaat' ) ),
			'bulk_title'     => array( 'section' => 'hero', 'label' => __( 'Bulk order title', 'ecohaat' ), 'default' => '' ),
			'bulk_text'      => array( 'section' => 'hero', 'label' => __( 'Bulk order text', 'ecohaat' ), 'default' => __( 'Contact us for a custom quotation.', 'ecohaat' ) ),
			'panel_title'    => array( 'section' => 'hero', 'label' => __( 'Order panel title', 'ecohaat' ), 'default' => __( 'Order your jaggery', 'ecohaat' ) ),
			'panel_note'     => array( 'section' => 'hero', 'label' => __( 'Order panel note', 'ecohaat' ), 'default' => __( 'Pay only when your order is delivered', 'ecohaat' ) ),
			'trust_1_title'  => array( 'section' => 'trust', 'label' => __( 'Point 1 title', 'ecohaat' ), 'default' => __( 'Quality Assured', 'ecohaat' ) ),
			'trust_1_text'   => array( 'section' => 'trust', 'label' => __( 'Point 1 text', 'ecohaat' ), 'default' => __( 'Small batches, checked before packing', 'ecohaat' ) ),
			'trust_2_title'  => array( 'section' => 'trust', 'label' => __( 'Point 2 title', 'ecohaat' ), 'default' => __( 'Competitive Pricing', 'ecohaat' ) ),
			'trust_2_text'   => array( 'section' => 'trust', 'label' => __( 'Point 2 text', 'ecohaat' ), 'default' => __( 'Direct-from-producer rates', 'ecohaat' ) ),
			'trust_3_title'  => array( 'section' => 'trust', 'label' => __( 'Point 3 title', 'ecohaat' ), 'default' => __( 'Reliable Delivery', 'ecohaat' ) ),
			'trust_3_text'   => array( 'section' => 'trust', 'label' => __( 'Point 3 text', 'ecohaat' ), 'default' => __( 'Nationwide, cash on delivery', 'ecohaat' ) ),
			'trust_4_title'  => array( 'section' => 'trust', 'label' => __( 'Point 4 title', 'ecohaat' ), 'default' => __( 'Custom Bulk Orders', 'ecohaat' ) ),
			'trust_4_text'   => array( 'section' => 'trust', 'label' => __( 'Point 4 text', 'ecohaat' ), 'default' => __( 'Tailored quotes for shops & offices', 'ecohaat' ) ),
			'location'       => array( 'section' => 'contact', 'label' => __( 'Business location', 'ecohaat' ), 'default' => __( 'Jhenaidah, Bangladesh', 'ecohaat' ) ),
			'story_caption'  => array( 'section' => 'hero', 'label' => __( 'Image card caption', 'ecohaat' ), 'default' => __( 'Made fresh every morning in Jhenaidah', 'ecohaat' ) ),
			'rating_label'   => array( 'section' => 'reviews', 'label' => __( 'Rating label', 'ecohaat' ), 'default' => __( 'customer rating', 'ecohaat' ) ),
			'success_text'   => array( 'section' => 'ordering', 'label' => __( 'Booking success message', 'ecohaat' ), 'multiline' => true, 'default' => __( 'Our team will call you within 24 hours to confirm the order and delivery time.', 'ecohaat' ) ),
		)
	);
}

/**
 * Get a bilingual text setting.
 *
 * @param string $key Field key.
 */
function ecohaat_text( $key ) {
	$fields = ecohaat_text_fields();
	$en     = trim( (string) get_theme_mod( 'ecohaat_' . $key, '' ) );
	$bn     = trim( (string) get_theme_mod( 'ecohaat_' . $key . '_bn', '' ) );

	if ( '' !== $en && function_exists( 'pll__' ) && '' === $bn ) {
		return pll__( $en ); // Translated through Polylang string translations.
	}
	if ( ecohaat_is_bn() && '' !== $bn ) {
		return $bn;
	}
	if ( ! ecohaat_is_bn() && '' !== $en ) {
		return $en;
	}
	if ( 'bulk_title' === $key ) {
		/* translators: %s: bulk-order threshold in kilograms, e.g. 10. */
		return sprintf( __( 'Ordering more than %s KG?', 'ecohaat' ), ecohaat_digits( ecohaat_bulk_threshold() ) );
	}
	return isset( $fields[ $key ] ) ? $fields[ $key ]['default'] : '';
}

/**
 * Plain (non-translated) option with default.
 *
 * @param string $key     Option key without prefix.
 * @param mixed  $default Default.
 */
function ecohaat_opt( $key, $default = '' ) {
	return get_theme_mod( 'ecohaat_' . $key, $default );
}

/**
 * Bulk-order threshold in KG (0 disables the guard).
 */
function ecohaat_bulk_threshold() {
	return (float) apply_filters( 'ecohaat_bulk_threshold', (float) ecohaat_opt( 'bulk_threshold', 5 ) );
}

/**
 * Quantity offers (by total order weight), sorted by minimum KG.
 *
 * @return array<int,array{min:float,percent:float,free:bool}>
 */
function ecohaat_price_tiers() {
	$raw   = (string) ecohaat_opt( 'price_tiers', "2 | 10 | no\n3 | 10 | yes" );
	$tiers = array();
	foreach ( preg_split( '/\r\n|\r|\n/', $raw ) as $line ) {
		$parts = array_map( 'trim', explode( '|', ecohaat_ascii_digits( $line ) ) );
		if ( count( $parts ) < 2 || ! is_numeric( $parts[0] ) ) {
			continue;
		}
		$tiers[] = array(
			'min'     => (float) $parts[0],
			'percent' => min( 100, max( 0, (float) $parts[1] ) ),
			'free'    => isset( $parts[2] ) && in_array( strtolower( $parts[2] ), array( 'yes', 'y', '1', 'true', 'free' ), true ),
		);
	}
	usort( $tiers, static function ( $a, $b ) { return $a['min'] <=> $b['min']; } );
	return apply_filters( 'ecohaat_price_tiers', $tiers );
}

/**
 * Best offer for a total weight (null when none applies).
 *
 * @param float $kg Total weight.
 */
function ecohaat_tier_for_weight( $kg ) {
	$match = null;
	foreach ( ecohaat_price_tiers() as $tier ) {
		if ( $kg + 1e-9 >= $tier['min'] ) {
			$match = $tier;
		}
	}
	return $match;
}

/**
 * Whether the optional Add to cart button is shown.
 */
function ecohaat_show_add_to_cart() {
	return (bool) ecohaat_opt( 'show_add_to_cart', false );
}

/**
 * Booking workflow: "request" creates an on-hold WooCommerce order directly,
 * "checkout" adds the configured item to the cart and redirects to checkout.
 */
function ecohaat_booking_mode() {
	$mode = (string) ecohaat_opt( 'booking_mode', 'request' );
	return in_array( $mode, array( 'request', 'checkout' ), true ) ? $mode : 'request';
}

/**
 * Business contact details.
 *
 * @return array{phone:string,phone_href:string,whatsapp:string,whatsapp_url:string,email:string,location:string}
 */
function ecohaat_contact() {
	$phone    = trim( (string) ecohaat_opt( 'phone', '+880 1700-000000' ) );
	$whatsapp = preg_replace( '/\D+/', '', (string) ecohaat_opt( 'whatsapp', '8801700000000' ) );
	return array(
		'phone'        => $phone,
		'phone_href'   => $phone ? 'tel:' . preg_replace( '/[^\d+]/', '', $phone ) : '',
		'whatsapp'     => $whatsapp,
		'whatsapp_url' => $whatsapp ? 'https://wa.me/' . $whatsapp : '',
		'email'        => sanitize_email( (string) ecohaat_opt( 'email', 'hello@ecohaatbd.com' ) ),
		'location'     => ecohaat_text( 'location' ),
		'facebook'     => esc_url_raw( (string) ecohaat_opt( 'facebook_url', ECOHAAT_FACEBOOK_URL ) ),
	);
}

/**
 * Social profile links that have a URL set.
 *
 * @return array<string,array{url:string,label:string}> icon slug => link
 */
function ecohaat_social_links() {
	$links = array(
		'facebook'  => array( 'url' => (string) ecohaat_opt( 'facebook_url', ECOHAAT_FACEBOOK_URL ), 'label' => 'Facebook' ),
		'youtube'   => array( 'url' => (string) ecohaat_opt( 'youtube_url', 'https://www.youtube.com/' ), 'label' => 'YouTube' ),
		'instagram' => array( 'url' => (string) ecohaat_opt( 'instagram_url', 'https://www.instagram.com/' ), 'label' => 'Instagram' ),
		'x'         => array( 'url' => (string) ecohaat_opt( 'x_url', '' ), 'label' => 'X' ),
	);
	return apply_filters( 'ecohaat_social_links', array_filter( $links, static function ( $link ) { return '' !== $link['url']; } ) );
}

/**
 * WhatsApp link with a prefilled message.
 *
 * @param string $message Message text.
 */
function ecohaat_whatsapp_link( $message = '' ) {
	$contact = ecohaat_contact();
	if ( ! $contact['whatsapp_url'] ) {
		return '';
	}
	return $message ? add_query_arg( 'text', rawurlencode( $message ), $contact['whatsapp_url'] ) : $contact['whatsapp_url'];
}

/**
 * Delivery zones parsed from the "Label EN | Label BN | Charge" textarea.
 *
 * @return array<string,array{label:string,charge:float}>
 */
function ecohaat_delivery_zones() {
	if ( 'theme' !== ecohaat_opt( 'delivery_source', 'theme' ) ) {
		return array();
	}
	$raw   = (string) ecohaat_opt( 'delivery_zones', "Nationwide | সারা দেশে | 120" );
	$zones = array();
	foreach ( preg_split( '/\r\n|\r|\n/', $raw ) as $line ) {
		$parts = array_map( 'trim', explode( '|', $line ) );
		if ( count( $parts ) < 2 || '' === $parts[0] ) {
			continue;
		}
		$charge = (float) ecohaat_ascii_digits( end( $parts ) );
		$bn     = count( $parts ) >= 3 ? $parts[1] : '';
		$key    = sanitize_title( $parts[0] );
		$zones[ $key ] = array(
			'label'  => ecohaat_pick( $parts[0], $bn ),
			'charge' => max( 0, $charge ),
		);
	}
	return apply_filters( 'ecohaat_delivery_zones', $zones );
}

/**
 * Customizer registration.
 *
 * @param WP_Customize_Manager $wp_customize Manager.
 */
function ecohaat_customize_register( $wp_customize ) {
	$wp_customize->add_panel(
		'ecohaat',
		array(
			'title'    => __( 'Eco হাট BD', 'ecohaat' ),
			'priority' => 30,
		)
	);

	$sections = array(
		'utility'  => __( 'Utility bar', 'ecohaat' ),
		'hero'     => __( 'Hero content', 'ecohaat' ),
		'trust'    => __( 'Trust strip', 'ecohaat' ),
		'contact'  => __( 'Business contact', 'ecohaat' ),
		'ordering' => __( 'Ordering & delivery', 'ecohaat' ),
	);
	foreach ( $sections as $id => $title ) {
		$wp_customize->add_section(
			'ecohaat_' . $id,
			array(
				'title'       => $title,
				'panel'       => 'ecohaat',
				'description' => 'contact' === $id || 'ordering' === $id ? '' : __( 'Leave a field blank to use the built-in translated text. Bangla fields are shown to visitors browsing in Bangla.', 'ecohaat' ),
			)
		);
	}

	foreach ( ecohaat_text_fields() as $key => $field ) {
		foreach ( array( '' => 'English', '_bn' => 'বাংলা' ) as $suffix => $lang_label ) {
			$setting = 'ecohaat_' . $key . $suffix;
			$wp_customize->add_setting(
				$setting,
				array(
					'default'           => '',
					'sanitize_callback' => ! empty( $field['multiline'] ) ? 'sanitize_textarea_field' : 'sanitize_text_field',
					'transport'         => 'refresh',
				)
			);
			$wp_customize->add_control(
				$setting,
				array(
					'label'       => $field['label'] . ' — ' . $lang_label,
					'section'     => 'ecohaat_' . $field['section'],
					'type'        => ! empty( $field['multiline'] ) ? 'textarea' : 'text',
					'input_attrs' => array( 'placeholder' => '' === $suffix ? $field['default'] : '' ),
				)
			);
		}
	}

	$plain = array(
		'show_utility'    => array( 'utility', __( 'Show the utility bar above the header', 'ecohaat' ), 'checkbox', true, 'ecohaat_sanitize_bool' ),
		'facebook_url'    => array( 'contact', __( 'Facebook page URL', 'ecohaat' ), 'url', ECOHAAT_FACEBOOK_URL, 'esc_url_raw' ),
		'youtube_url'     => array( 'contact', __( 'YouTube channel URL', 'ecohaat' ), 'url', 'https://www.youtube.com/', 'esc_url_raw' ),
		'instagram_url'   => array( 'contact', __( 'Instagram profile URL', 'ecohaat' ), 'url', 'https://www.instagram.com/', 'esc_url_raw' ),
		'x_url'           => array( 'contact', __( 'X (Twitter) profile URL (optional)', 'ecohaat' ), 'url', '', 'esc_url_raw' ),
		'rating'          => array( 'reviews', __( 'Rating shown when Facebook is not connected (e.g. 4.9, blank hides it)', 'ecohaat' ), 'text', '4.9', 'sanitize_text_field' ),
		'phone'           => array( 'contact', __( 'Phone number', 'ecohaat' ), 'text', '+880 1700-000000', 'sanitize_text_field' ),
		'whatsapp'        => array( 'contact', __( 'WhatsApp number (international format, digits only)', 'ecohaat' ), 'text', '8801700000000', 'ecohaat_sanitize_digits' ),
		'email'           => array( 'contact', __( 'Email address', 'ecohaat' ), 'email', 'hello@ecohaatbd.com', 'sanitize_email' ),
		'booking_mode'    => array( 'ordering', __( 'Book Order workflow', 'ecohaat' ), 'select', 'request', 'ecohaat_sanitize_booking_mode' ),
		'bulk_threshold'  => array( 'ordering', __( 'Bulk-order threshold (KG). Orders heavier than this are routed to a quotation. 0 disables.', 'ecohaat' ), 'number', 5, 'ecohaat_sanitize_float' ),
		'price_tiers'     => array( 'ordering', __( 'Quantity offers — one per line: minimum KG | discount % | free delivery (yes/no)', 'ecohaat' ), 'textarea', "2 | 10 | no\n3 | 10 | yes", 'sanitize_textarea_field' ),
		'show_add_to_cart' => array( 'ordering', __( 'Show the “Add to cart” button in the order panel', 'ecohaat' ), 'checkbox', false, 'ecohaat_sanitize_bool' ),
		'delivery_source' => array( 'ordering', __( 'Delivery charges', 'ecohaat' ), 'select', 'theme', 'ecohaat_sanitize_delivery_source' ),
		'delivery_zones'  => array( 'ordering', __( 'Delivery charge — one line per zone: Label EN | Label BN | Charge. With a single line no area picker is shown.', 'ecohaat' ), 'textarea', "Nationwide | সারা দেশে | 120", 'sanitize_textarea_field' ),
		'default_lang'    => array( 'ordering', __( 'Default language (when no multilingual plugin is active)', 'ecohaat' ), 'select', 'bn', 'ecohaat_sanitize_lang' ),
	);
	$choices = array(
		'booking_mode'    => array(
			'request'  => __( 'Order request — create an on-hold order, team confirms by phone (recommended)', 'ecohaat' ),
			'checkout' => __( 'WooCommerce checkout — add to cart and go to checkout', 'ecohaat' ),
		),
		'delivery_source' => array(
			'theme'       => __( 'Flat zones defined below', 'ecohaat' ),
			'woocommerce' => __( 'WooCommerce shipping zones (calculated at checkout)', 'ecohaat' ),
		),
		'default_lang'    => array(
			'en' => 'English',
			'bn' => 'বাংলা',
		),
	);
	foreach ( $plain as $key => $def ) {
		list( $section, $label, $type, $default, $sanitize ) = $def;
		$wp_customize->add_setting(
			'ecohaat_' . $key,
			array(
				'default'           => $default,
				'sanitize_callback' => $sanitize,
			)
		);
		$args = array(
			'label'   => $label,
			'section' => 'ecohaat_' . $section,
			'type'    => $type,
		);
		if ( isset( $choices[ $key ] ) ) {
			$args['choices'] = $choices[ $key ];
		}
		if ( 'number' === $type ) {
			$args['input_attrs'] = array( 'min' => 0, 'step' => 0.5 );
		}
		$wp_customize->add_control( 'ecohaat_' . $key, $args );
	}

	// Hero image card (a video can replace it in a later release).
	$wp_customize->add_setting( 'ecohaat_story_image', array( 'default' => 0, 'sanitize_callback' => 'absint' ) );
	$wp_customize->add_control(
		new WP_Customize_Media_Control(
			$wp_customize,
			'ecohaat_story_image',
			array(
				'label'       => __( 'Hero image (making process, natural light works best)', 'ecohaat' ),
				'section'     => 'ecohaat_hero',
				'mime_type'   => 'image',
				'description' => __( 'Shown as a card in the left column, with the caption, rating, reviews and social links on top of it.', 'ecohaat' ),
			)
		)
	);
}
add_action( 'customize_register', 'ecohaat_customize_register' );

/**
 * Sanitizers.
 *
 * @param mixed $value Value.
 */
function ecohaat_sanitize_digits( $value ) {
	return preg_replace( '/\D+/', '', (string) $value );
}

/**
 * Boolean sanitizer.
 *
 * @param mixed $value Value.
 */
function ecohaat_sanitize_bool( $value ) {
	return (bool) $value;
}

/**
 * Float sanitizer.
 *
 * @param mixed $value Value.
 */
function ecohaat_sanitize_float( $value ) {
	return max( 0, (float) $value );
}

/**
 * Booking mode sanitizer.
 *
 * @param mixed $value Value.
 */
function ecohaat_sanitize_booking_mode( $value ) {
	return in_array( $value, array( 'request', 'checkout' ), true ) ? $value : 'request';
}

/**
 * Delivery source sanitizer.
 *
 * @param mixed $value Value.
 */
function ecohaat_sanitize_delivery_source( $value ) {
	return in_array( $value, array( 'theme', 'woocommerce' ), true ) ? $value : 'theme';
}

/**
 * Language sanitizer.
 *
 * @param mixed $value Value.
 */
function ecohaat_sanitize_lang( $value ) {
	return array_key_exists( $value, ecohaat_languages() ) ? $value : 'en';
}

/**
 * Register Customizer strings with Polylang so they appear under Languages → Translations.
 */
add_action(
	'init',
	static function () {
		if ( ! function_exists( 'pll_register_string' ) ) {
			return;
		}
		foreach ( array_keys( ecohaat_text_fields() ) as $key ) {
			$value = (string) get_theme_mod( 'ecohaat_' . $key, '' );
			if ( '' !== $value ) {
				pll_register_string( 'ecohaat_' . $key, $value, 'Eco হাট BD', false !== strpos( $value, "\n" ) );
			}
		}
	}
);
