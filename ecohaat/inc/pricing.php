<?php
/**
 * Authoritative server-side quote.
 *
 * The browser only renders what this returns; every price comes from
 * WooCommerce product/variation data, product add-on meta and delivery settings.
 *
 * @package EcoHaat
 */

defined( 'ABSPATH' ) || exit;

/**
 * Resolve the purchasable product from a request.
 *
 * @param int $product_id   Parent / simple product ID.
 * @param int $variation_id Variation ID (0 for simple).
 * @return array{parent:WC_Product,item:WC_Product}|WP_Error
 */
function ecohaat_resolve_item( $product_id, $variation_id ) {
	$parent = wc_get_product( $product_id );
	if ( ! $parent || 'publish' !== $parent->get_status() || ! $parent->is_visible() ) {
		return new WP_Error( 'ecohaat_product', __( 'This product is no longer available.', 'ecohaat' ) );
	}

	if ( $parent->is_type( 'variable' ) ) {
		$item = $variation_id ? wc_get_product( $variation_id ) : null;
		if ( ! $item || ! $item->is_type( 'variation' ) || $item->get_parent_id() !== $parent->get_id() || ! $item->variation_is_visible() ) {
			return new WP_Error( 'ecohaat_variation', __( 'Please choose a size.', 'ecohaat' ) );
		}
	} elseif ( $parent->is_type( 'simple' ) ) {
		$item = $parent;
	} else {
		return new WP_Error( 'ecohaat_type', __( 'This product cannot be ordered here.', 'ecohaat' ) );
	}

	if ( ! $item->is_purchasable() ) {
		return new WP_Error( 'ecohaat_purchasable', __( 'This product cannot be purchased right now.', 'ecohaat' ) );
	}
	if ( ! $item->is_in_stock() ) {
		return new WP_Error( 'ecohaat_stock', __( 'Sorry, this size is out of stock.', 'ecohaat' ) );
	}
	return array(
		'parent' => $parent,
		'item'   => $item,
	);
}

/**
 * Read and normalise quote arguments from a request array.
 *
 * @param array $source Usually $_POST (unslashed).
 */
function ecohaat_quote_args( $source ) {
	$addons = isset( $source['addons'] ) ? (array) $source['addons'] : array();
	return array(
		'product_id'   => isset( $source['product_id'] ) ? absint( $source['product_id'] ) : 0,
		'variation_id' => isset( $source['variation_id'] ) ? absint( $source['variation_id'] ) : 0,
		'quantity'     => isset( $source['quantity'] ) ? absint( ecohaat_ascii_digits( $source['quantity'] ) ) : 1,
		'addons'       => array_values( array_unique( array_filter( array_map( 'sanitize_key', $addons ) ) ) ),
		'zone'         => isset( $source['zone'] ) ? sanitize_title( $source['zone'] ) : '',
	);
}

/**
 * Build a quote.
 *
 * @param array $args product_id, variation_id, quantity, addons[], zone.
 * @return array|WP_Error
 */
function ecohaat_build_quote( $args ) {
	$resolved = ecohaat_resolve_item( (int) $args['product_id'], (int) $args['variation_id'] );
	if ( is_wp_error( $resolved ) ) {
		return $resolved;
	}
	$parent = $resolved['parent'];
	$item   = $resolved['item'];

	$qty = max( 1, (int) $args['quantity'] );
	$max = $item->get_max_purchase_quantity();
	if ( $max > 0 && $qty > $max ) {
		/* translators: %s: maximum quantity. */
		return new WP_Error( 'ecohaat_qty', sprintf( __( 'Only %s available in stock.', 'ecohaat' ), ecohaat_digits( $max ) ) );
	}

	$unit    = (float) wc_get_price_to_display( $item );
	$regular = '' !== $item->get_regular_price() ? (float) wc_get_price_to_display( $item, array( 'price' => $item->get_regular_price() ) ) : $unit;

	$available    = array();
	foreach ( ecohaat_get_addons( $parent ) as $addon ) {
		$available[ $addon['id'] ] = $addon;
	}
	$addon_lines  = array();
	$per_item_sum = 0.0;
	$per_order    = 0.0;
	foreach ( $args['addons'] as $addon_id ) {
		if ( ! isset( $available[ $addon_id ] ) ) {
			continue;
		}
		$addon  = $available[ $addon_id ];
		$amount = 'item' === $addon['mode'] ? $addon['price'] * $qty : $addon['price'];
		if ( 'item' === $addon['mode'] ) {
			$per_item_sum += $addon['price'];
		} else {
			$per_order += $addon['price'];
		}
		$addon_lines[] = array(
			'id'     => $addon['id'],
			'label'  => $addon['label'],
			'price'  => $addon['price'],
			'mode'   => $addon['mode'],
			'amount' => $amount,
		);
	}

	$zones    = ecohaat_delivery_zones();
	$zone_key = $args['zone'];
	if ( $zones && ! isset( $zones[ $zone_key ] ) ) {
		$zone_key = (string) array_key_first( $zones );
	}

	$decimals     = wc_get_price_decimals();
	$subtotal     = round( $unit * $qty, $decimals );
	$addons_total = round( $per_item_sum * $qty + $per_order, $decimals );
	$weight       = ecohaat_weight_kg( $item ) * $qty;
	$threshold    = ecohaat_bulk_threshold();

	// Quantity offer by total weight: % off the product subtotal and/or free delivery.
	$tier     = ecohaat_tier_for_weight( $weight );
	$discount = $tier ? round( $subtotal * $tier['percent'] / 100, $decimals ) : 0.0;
	$free     = $tier && $tier['free'];

	$delivery_regular = $zones ? (float) $zones[ $zone_key ]['charge'] : 0.0;
	$delivery         = $free ? 0.0 : $delivery_regular;

	// Nudge towards the next offer ("add 1 kg more for 10% off").
	$next = null;
	foreach ( ecohaat_price_tiers() as $candidate ) {
		if ( $candidate['min'] > $weight + 1e-9 && ( ! $tier || $candidate['percent'] > $tier['percent'] || ( $candidate['free'] && ! $free ) ) ) {
			$next = array(
				'needKg'  => round( $candidate['min'] - $weight, 3 ),
				'percent' => ( ! $tier || $candidate['percent'] > $tier['percent'] ) ? $candidate['percent'] : 0,
				'free'    => $candidate['free'] && ! $free,
			);
			break;
		}
	}

	$quote = array(
		'productId'       => $parent->get_id(),
		'variationId'     => $item->is_type( 'variation' ) ? $item->get_id() : 0,
		'product'         => ecohaat_product_name( $parent ),
		'option'          => ecohaat_option_label( $item ),
		'quantity'        => $qty,
		'unitPrice'       => $unit,
		'regularPrice'    => max( $unit, $regular ),
		'subtotal'        => $subtotal,
		'addons'          => $addon_lines,
		'addonsTotal'     => $addons_total,
		'perItemAddon'    => $per_item_sum,
		'perOrderAddon'   => $per_order,
		'discount'        => $discount,
		'discountPct'     => $tier ? $tier['percent'] : 0,
		'freeDelivery'    => $free,
		'nextOffer'       => $next,
		'zone'            => $zones ? $zone_key : '',
		'zoneLabel'       => $zones ? $zones[ $zone_key ]['label'] : '',
		'zoneCount'       => count( $zones ),
		'delivery'        => $delivery,
		'deliveryRegular' => $delivery_regular,
		'deliveryNote'    => $zones ? '' : __( 'Calculated at checkout', 'ecohaat' ),
		'savings'         => max( 0, round( ( $regular - $unit ) * $qty, $decimals ) ) + $discount + ( $free ? $delivery_regular : 0 ),
		'weightKg'        => round( $weight, 3 ),
		'isBulk'          => $threshold > 0 && $weight > $threshold + 1e-9,
		'total'           => round( $subtotal + $addons_total - $discount + $delivery, $decimals ),
	);
	return apply_filters( 'ecohaat_quote', $quote, $args, $item );
}
