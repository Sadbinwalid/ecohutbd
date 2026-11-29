<?php
/**
 * Ordering-panel catalog, built from live WooCommerce data.
 *
 * Categories → products → purchasable options (variations or the simple product)
 * → add-ons. Nothing here is hardcoded: tabs, products, prices, sizes and add-ons
 * all come from the WordPress backend.
 *
 * @package EcoHaat
 */

defined( 'ABSPATH' ) || exit;

/**
 * Weight of a product in KG (0 when unknown).
 *
 * @param WC_Product $product Product or variation.
 */
function ecohaat_weight_kg( $product ) {
	$weight = (float) $product->get_weight();
	return $weight > 0 ? (float) wc_get_weight( $weight, 'kg' ) : 0.0;
}

/**
 * Human weight label ("500 g", "1 kg") localised.
 *
 * @param float $kg Weight in KG.
 */
function ecohaat_weight_label( $kg ) {
	if ( $kg <= 0 ) {
		return '';
	}
	if ( $kg < 1 ) {
		/* translators: %s: weight in grams. */
		return ecohaat_digits( sprintf( __( '%s g', 'ecohaat' ), wc_format_localized_decimal( round( $kg * 1000 ) ) ) );
	}
	/* translators: %s: weight in kilograms. */
	return ecohaat_digits( sprintf( __( '%s kg', 'ecohaat' ), wc_format_localized_decimal( round( $kg, 2 ) ) ) );
}

/**
 * Localised product name.
 *
 * @param WC_Product $product Product.
 */
function ecohaat_product_name( $product ) {
	return ecohaat_pick( $product->get_name(), (string) $product->get_meta( '_ecohaat_name_bn', true ) );
}

/**
 * Localised one-line product description.
 *
 * @param WC_Product $product Product.
 */
function ecohaat_product_desc( $product ) {
	$en = wp_strip_all_tags( $product->get_short_description() );
	return trim( ecohaat_pick( $en, (string) $product->get_meta( '_ecohaat_desc_bn', true ) ) );
}

/**
 * Localised product details for the info pop-up (product description, plain text).
 *
 * @param WC_Product $product Product.
 */
function ecohaat_product_details( $product ) {
	$en = trim( wp_strip_all_tags( strip_shortcodes( $product->get_description() ) ) );
	$bn = trim( (string) $product->get_meta( '_ecohaat_details_bn', true ) );
	$text = ecohaat_pick( $en, $bn );
	return wp_trim_words( $text, (int) apply_filters( 'ecohaat_details_words', 60 ), '…' );
}

/**
 * Label for a purchasable option.
 *
 * @param WC_Product $option Variation or simple product.
 */
function ecohaat_option_label( $option ) {
	if ( $option->is_type( 'variation' ) ) {
		$parts = array();
		foreach ( $option->get_variation_attributes( false ) as $taxonomy => $value ) {
			if ( '' === $value ) {
				continue;
			}
			if ( taxonomy_exists( $taxonomy ) ) {
				$term    = get_term_by( 'slug', $value, $taxonomy );
				$parts[] = $term ? ecohaat_term_name( $term ) : $value;
			} else {
				$parts[] = $value;
			}
		}
		if ( $parts ) {
			return implode( ' · ', $parts );
		}
	} else {
		$pack = ecohaat_pick( (string) $option->get_meta( '_ecohaat_pack', true ), (string) $option->get_meta( '_ecohaat_pack_bn', true ) );
		if ( '' !== $pack ) {
			return $pack;
		}
	}
	$weight = ecohaat_weight_label( ecohaat_weight_kg( $option ) );
	return $weight ? $weight : __( 'Standard', 'ecohaat' );
}

/**
 * Serialise one purchasable option.
 *
 * @param WC_Product $option Variation or simple product.
 */
function ecohaat_option_payload( $option ) {
	$price   = (float) wc_get_price_to_display( $option );
	$regular = '' !== $option->get_regular_price() ? (float) wc_get_price_to_display( $option, array( 'price' => $option->get_regular_price() ) ) : $price;
	$max     = $option->get_max_purchase_quantity();
	return array(
		'id'      => $option->get_id(),
		'label'   => ecohaat_option_label( $option ),
		'price'   => $price,
		'regular' => max( $price, $regular ),
		'inStock' => $option->is_in_stock(),
		'weight'  => ecohaat_weight_kg( $option ),
		'max'     => $max > 0 ? (int) $max : 999,
	);
}

/**
 * Serialise a product for the panel. Returns null when it cannot be ordered here.
 *
 * @param WC_Product $product Product.
 * @param string     $icon    Fallback category icon.
 */
function ecohaat_product_payload( $product, $icon ) {
	if ( ! $product || 'publish' !== $product->get_status() || ! $product->is_visible() ) {
		return null;
	}

	$options = array();
	if ( $product->is_type( 'variable' ) ) {
		foreach ( $product->get_children() as $child_id ) {
			$variation = wc_get_product( $child_id );
			if ( ! $variation || ! $variation->variation_is_visible() || ! $variation->is_purchasable() ) {
				continue;
			}
			$options[] = ecohaat_option_payload( $variation );
		}
		usort(
			$options,
			static function ( $a, $b ) {
				return $a['price'] <=> $b['price'];
			}
		);
	} elseif ( $product->is_type( 'simple' ) && $product->is_purchasable() ) {
		$options[] = ecohaat_option_payload( $product );
	}

	if ( ! $options ) {
		return null;
	}

	$in_stock = array_values( array_filter( $options, static function ( $o ) { return $o['inStock']; } ) );
	$from     = $in_stock ? $in_stock[0] : $options[0];
	$image_id = $product->get_image_id();

	return array(
		'id'      => $product->get_id(),
		'type'    => $product->get_type(),
		'name'    => ecohaat_product_name( $product ),
		'desc'    => ecohaat_product_desc( $product ),
		'image'   => $image_id ? wp_get_attachment_image_url( $image_id, 'woocommerce_gallery_thumbnail' ) : '',
		'photo'   => $image_id ? wp_get_attachment_image_url( $image_id, 'woocommerce_single' ) : '',
		'details' => ecohaat_product_details( $product ),
		'icon'    => $icon,
		'options' => $options,
		'addons'  => ecohaat_get_addons( $product ),
		'from'    => array(
			'price' => $from['price'],
			'label' => $from['label'],
		),
	);
}

/**
 * Product categories shown as tabs.
 *
 * Categories flagged "Show as a tab" (in category order). If none are flagged,
 * top-level categories with products are used so a fresh store still works.
 *
 * @return WP_Term[]
 */
function ecohaat_get_panel_categories() {
	$base = array(
		'taxonomy'   => 'product_cat',
		'hide_empty' => true,
		'menu_order' => 'ASC',
	);
	$terms = get_terms(
		apply_filters(
			'ecohaat_panel_category_args',
			$base + array(
				'meta_query' => array( // phpcs:ignore WordPress.DB.SlowDBQuery
					array(
						'key'   => 'ecohaat_hero_show',
						'value' => '1',
					),
				),
			)
		)
	);
	if ( is_wp_error( $terms ) || ! $terms ) {
		$terms = get_terms(
			$base + array(
				'parent'  => 0,
				'exclude' => array( (int) get_option( 'default_product_cat' ) ),
				'number'  => 4,
			)
		);
	}
	return is_wp_error( $terms ) ? array() : $terms;
}

/**
 * Full catalog for the ordering panel.
 *
 * @return array<int,array{id:int,slug:string,name:string,icon:string,iconSvg:string,products:array}>
 */
function ecohaat_get_panel_catalog() {
	static $catalog = null;
	if ( null !== $catalog ) {
		return $catalog;
	}
	$catalog = array();
	if ( ! function_exists( 'wc_get_products' ) ) {
		return $catalog;
	}

	foreach ( ecohaat_get_panel_categories() as $term ) {
		$icon = (string) get_term_meta( $term->term_id, 'ecohaat_icon', true );
		$icon = $icon ? $icon : 'leaf';

		$products = wc_get_products(
			apply_filters(
				'ecohaat_panel_product_args',
				array(
					'status'   => 'publish',
					'limit'    => 12,
					'category' => array( $term->slug ),
					'orderby'  => array(
						'menu_order' => 'ASC',
						'title'      => 'ASC',
					),
					'type'     => array( 'simple', 'variable' ),
				),
				$term
			)
		);

		$items = array();
		foreach ( $products as $product ) {
			$payload = ecohaat_product_payload( $product, $icon );
			if ( $payload ) {
				$items[] = $payload;
			}
		}
		if ( ! $items ) {
			continue;
		}

		$catalog[] = array(
			'id'       => $term->term_id,
			'slug'     => $term->slug,
			'name'     => ecohaat_term_name( $term ),
			'icon'     => $icon,
			'iconSvg'  => ecohaat_icon( $icon ),
			'products' => $items,
		);
	}

	$catalog = apply_filters( 'ecohaat_panel_catalog', $catalog );
	return $catalog;
}

/**
 * Lowest in-stock starting price across the catalog.
 *
 * @return array{price:float,label:string}|null
 */
function ecohaat_catalog_from_price() {
	$best = null;
	foreach ( ecohaat_get_panel_catalog() as $category ) {
		foreach ( $category['products'] as $product ) {
			if ( null === $best || $product['from']['price'] < $best['price'] ) {
				$best = $product['from'];
			}
		}
	}
	return $best;
}
