<?php
/**
 * Inline SVG icons (stroke based, 24×24, inherit currentColor).
 *
 * Category icons are selectable per product category in the admin, so new
 * categories can pick an icon without frontend code changes. Extend with the
 * `ecohaat_icons` filter.
 *
 * @package EcoHaat
 */

defined( 'ABSPATH' ) || exit;

/**
 * Icon path library.
 *
 * @return array<string,array{label:string,paths:string,category:bool}>
 */
function ecohaat_icon_library() {
	static $icons = null;
	if ( null !== $icons ) {
		return $icons;
	}
	$icons = apply_filters(
		'ecohaat_icons',
		array(
			// Category icons.
			'jaggery' => array(
				'label'    => __( 'Jaggery block', 'ecohaat' ),
				'category' => true,
				'paths'    => '<path d="M4 10.5 12 6l8 4.5v6.5L12 21.5 4 17z"/><path d="M4 10.5 12 15l8-4.5M12 15v6.5"/><path d="M9.5 3.5c.6.7.6 1.4 0 2M12.5 2.5c.6.7.6 1.4 0 2"/>',
			),
			'honey'   => array(
				'label'    => __( 'Honey jar', 'ecohaat' ),
				'category' => true,
				'paths'    => '<path d="M8 4h8M9 4v2.5C6.5 7.5 5 9.6 5 12.5V18a3 3 0 0 0 3 3h8a3 3 0 0 0 3-3v-5.5c0-2.9-1.5-5-4-6V4"/><path d="M5.2 13h13.6"/><path d="M12 13v3.2a1.3 1.3 0 0 1-2.6 0"/>',
			),
			'ghee'    => array(
				'label'    => __( 'Ghee pot', 'ecohaat' ),
				'category' => true,
				'paths'    => '<path d="M6 7h12M7 7c-1.8 1.3-3 3.4-3 5.8C4 17.3 7.6 21 12 21s8-3.7 8-8.2c0-2.4-1.2-4.5-3-5.8"/><path d="M8 4h8l-1 3H9z"/><path d="M7.5 13.5c1.4 1 3 1.5 4.5 1.5s3.1-.5 4.5-1.5"/>',
			),
			'oil'     => array(
				'label'    => __( 'Oil bottle', 'ecohaat' ),
				'category' => true,
				'paths'    => '<path d="M10 2.5h4M10.5 2.5V6L8 9v10.5A2 2 0 0 0 10 21.5h4a2 2 0 0 0 2-2V9l-2.5-3V2.5"/><path d="M12 12.5c1.2 1.4 1.8 2.4 1.8 3.2a1.8 1.8 0 1 1-3.6 0c0-.8.6-1.8 1.8-3.2z"/>',
			),
			'rice'    => array(
				'label'    => __( 'Rice & grains', 'ecohaat' ),
				'category' => true,
				'paths'    => '<path d="M12 21V8"/><path d="M12 8c0-2.5 1.5-4.5 3.5-5-.2 2.6-1.5 4.5-3.5 5zM12 8c0-2.5-1.5-4.5-3.5-5 .2 2.6 1.5 4.5 3.5 5z"/><path d="M12 13c1.5-2.4 3.6-3.4 6-3.2-.9 2.4-3.2 3.6-6 3.2zM12 13c-1.5-2.4-3.6-3.4-6-3.2.9 2.4 3.2 3.6 6 3.2zM12 18c1.5-2.4 3.6-3.4 6-3.2-.9 2.4-3.2 3.6-6 3.2zM12 18c-1.5-2.4-3.6-3.4-6-3.2.9 2.4 3.2 3.6 6 3.2z"/>',
			),
			'spice'   => array(
				'label'    => __( 'Spices', 'ecohaat' ),
				'category' => true,
				'paths'    => '<path d="M3 13h18a9 9 0 0 1-18 0z"/><path d="M8 9.5c.8-1.8 2.3-3 4-3s3.2 1.2 4 3"/><path d="M15 4.5 19 2"/>',
			),
			'leaf'    => array(
				'label'    => __( 'Leaf', 'ecohaat' ),
				'category' => true,
				'paths'    => '<path d="M5 19c-.5-7.5 4-13.5 15-15-.5 10.5-6.5 15.5-14 15z"/><path d="M5 19c3-4 6-6.5 10-9"/>',
			),
			'bag'     => array(
				'label'    => __( 'Shopping bag', 'ecohaat' ),
				'category' => true,
				'paths'    => '<path d="M5 8h14l-1.2 12.1a1 1 0 0 1-1 .9H7.2a1 1 0 0 1-1-.9z"/><path d="M9 10V6.5a3 3 0 0 1 6 0V10"/>',
			),
			// UI icons.
			'check'    => array( 'label' => '', 'category' => false, 'paths' => '<path d="m5 12.5 4.5 4.5L19 7.5"/>' ),
			'shield'   => array( 'label' => '', 'category' => false, 'paths' => '<path d="M12 3 4.5 6v5.5c0 4.6 3.2 8.4 7.5 9.5 4.3-1.1 7.5-4.9 7.5-9.5V6z"/><path d="m8.8 12 2.2 2.2 4.3-4.4"/>' ),
			'tag'      => array( 'label' => '', 'category' => false, 'paths' => '<path d="M3.5 12.6V4.5a1 1 0 0 1 1-1h8.1l8 8a1.4 1.4 0 0 1 0 2l-6.1 6.1a1.4 1.4 0 0 1-2 0z"/><circle cx="8.2" cy="8.2" r="1.4"/>' ),
			'truck'    => array( 'label' => '', 'category' => false, 'paths' => '<path d="M2.5 6.5h11v9.5h-11zM13.5 10h4l3 3.2V16h-7"/><circle cx="6.5" cy="17.5" r="1.8"/><circle cx="17" cy="17.5" r="1.8"/>' ),
			'boxes'    => array( 'label' => '', 'category' => false, 'paths' => '<path d="M3 13h8v8H3zM13 13h8v8h-8zM8 3h8v8H8z"/>' ),
			'phone'    => array( 'label' => '', 'category' => false, 'paths' => '<path d="M5 3.5h3.5l1.8 4.5-2.3 1.4a11 11 0 0 0 5.1 5.1l1.4-2.3 4.5 1.8V18a2 2 0 0 1-2 2A15.5 15.5 0 0 1 3 5.5a2 2 0 0 1 2-2z"/>' ),
			'mail'     => array( 'label' => '', 'category' => false, 'paths' => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3.5 6.5 8.5 6.5 8.5-6.5"/>' ),
			'whatsapp' => array( 'label' => '', 'category' => false, 'paths' => '<path d="M4 20l1.3-4.2A8.5 8.5 0 1 1 8.4 19z"/><path d="M9 8.5c0 3.5 3 6.5 6.5 6.5l1-1.8-2-1-1 .9a4.6 4.6 0 0 1-2.6-2.6l.9-1-1-2z"/>' ),
			'pin'      => array( 'label' => '', 'category' => false, 'paths' => '<path d="M12 21s-7-5.6-7-11.5a7 7 0 0 1 14 0C19 15.4 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/>' ),
			'minus'    => array( 'label' => '', 'category' => false, 'paths' => '<path d="M6 12h12"/>' ),
			'plus'     => array( 'label' => '', 'category' => false, 'paths' => '<path d="M12 6v12M6 12h12"/>' ),
			'cart'     => array( 'label' => '', 'category' => false, 'paths' => '<path d="M3 4h2.5l2.2 11h10.6L20.5 7.5H6.4"/><circle cx="9" cy="19" r="1.4"/><circle cx="17" cy="19" r="1.4"/>' ),
			'arrow'    => array( 'label' => '', 'category' => false, 'paths' => '<path d="M5 12h14M13 6l6 6-6 6"/>' ),
			'info'     => array( 'label' => '', 'category' => false, 'paths' => '<circle cx="12" cy="12" r="9"/><path d="M12 11v5.5M12 7.6v.2"/>' ),
			'facebook' => array( 'label' => '', 'category' => false, 'paths' => '<path d="M14 21v-7.5h2.6l.4-3H14V8.6c0-.9.3-1.5 1.5-1.5H17V4.4c-.3 0-1.2-.1-2.2-.1-2.2 0-3.8 1.4-3.8 3.9v2.3H8.5v3H11V21"/>' ),
			'youtube'   => array( 'label' => '', 'category' => false, 'paths' => '<rect x="2.5" y="5.5" width="19" height="13" rx="4"/><path d="m10 9.2 5 2.8-5 2.8z" fill="currentColor"/>' ),
			'instagram' => array( 'label' => '', 'category' => false, 'paths' => '<rect x="3.5" y="3.5" width="17" height="17" rx="5"/><circle cx="12" cy="12" r="3.8"/><circle cx="17.2" cy="6.8" r=".6" fill="currentColor"/>' ),
			'x'         => array( 'label' => '', 'category' => false, 'paths' => '<path d="M4 4l16 16M20 4 4 20"/>' ),
			'star'      => array( 'label' => '', 'category' => false, 'paths' => '<path d="m12 3.5 2.6 5.3 5.9.9-4.2 4.1 1 5.8-5.3-2.8-5.3 2.8 1-5.8-4.2-4.1 5.9-.9z" fill="currentColor"/>' ),
			'close'     => array( 'label' => '', 'category' => false, 'paths' => '<path d="M6 6l12 12M18 6 6 18"/>' ),
			'copy'     => array( 'label' => '', 'category' => false, 'paths' => '<rect x="8" y="8" width="12" height="12" rx="2"/><path d="M16 8V6a2 2 0 0 0-2-2H6a2 2 0 0 0-2 2v8a2 2 0 0 0 2 2h2"/>' ),
			'sparkle'  => array( 'label' => '', 'category' => false, 'paths' => '<path d="M12 3v4M12 17v4M3 12h4M17 12h4M6 6l2.5 2.5M15.5 15.5 18 18M18 6l-2.5 2.5M8.5 15.5 6 18"/>' ),
		)
	);
	return $icons;
}

/**
 * Icons that can be assigned to product categories.
 *
 * @return array<string,string> slug => label
 */
function ecohaat_category_icon_choices() {
	$choices = array();
	foreach ( ecohaat_icon_library() as $slug => $icon ) {
		if ( ! empty( $icon['category'] ) ) {
			$choices[ $slug ] = $icon['label'];
		}
	}
	return $choices;
}

/**
 * Return an inline SVG string.
 *
 * @param string $name  Icon slug.
 * @param string $class Extra class.
 */
function ecohaat_icon( $name, $class = '' ) {
	$icons = ecohaat_icon_library();
	if ( ! isset( $icons[ $name ] ) ) {
		$name = 'leaf';
	}
	return sprintf(
		'<svg class="eh-icon %1$s" viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">%2$s</svg>',
		esc_attr( $class ),
		$icons[ $name ]['paths'] // Static, theme-defined SVG markup.
	);
}

/**
 * Allowed tags for echoing icons through wp_kses.
 *
 * @return array
 */
function ecohaat_svg_kses() {
	$shape = array(
		'd'            => true,
		'cx'           => true,
		'cy'           => true,
		'r'            => true,
		'x'            => true,
		'y'            => true,
		'width'        => true,
		'height'       => true,
		'rx'           => true,
		'fill'         => true,
	);
	return array(
		'svg'    => array(
			'class'           => true,
			'viewbox'         => true,
			'width'           => true,
			'height'          => true,
			'fill'            => true,
			'stroke'          => true,
			'stroke-width'    => true,
			'stroke-linecap'  => true,
			'stroke-linejoin' => true,
			'aria-hidden'     => true,
			'focusable'       => true,
		),
		'path'   => $shape,
		'circle' => $shape,
		'rect'   => $shape,
	);
}

/**
 * Echo an icon safely.
 *
 * @param string $name  Icon slug.
 * @param string $class Extra class.
 */
function ecohaat_the_icon( $name, $class = '' ) {
	echo wp_kses( ecohaat_icon( $name, $class ), ecohaat_svg_kses() );
}
