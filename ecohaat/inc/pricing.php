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
 * Accepts several lines as items[n][product_id|variation_id|quantity|addons][].
 * The older single-item fields (product_id, variation_id, quantity, addons[])
 * are still read when no items are sent. Lines for the same product + size are
 * merged and lines with a zero quantity are dropped.
 *
 * @param array $source Usually $_POST (unslashed).
 * @return array{items:array<int,array{product_id:int,variation_id:int,quantity:int,addons:string[]}>,zone:string}
 */
function ecohaat_quote_args( $source ) {
	$raw = isset( $source['items'] ) && is_array( $source['items'] ) ? $source['items'] : array();
	if ( ! $raw && isset( $source['product_id'] ) ) {
		$raw = array( $source );
	}

	$items = array();
	foreach ( array_slice( array_values( $raw ), 0, (int) apply_filters( 'ecohaat_max_order_lines', 30 ) ) as $line ) {
		if ( ! is_array( $line ) ) {
			continue;
		}
		$product_id   = isset( $line['product_id'] ) ? absint( $line['product_id'] ) : 0;
		$variation_id = isset( $line['variation_id'] ) ? absint( $line['variation_id'] ) : 0;
		$quantity     = isset( $line['quantity'] ) ? absint( ecohaat_ascii_digits( $line['quantity'] ) ) : 1;
		$addons       = isset( $line['addons'] ) ? (array) $line['addons'] : array();
		$addons       = array_values( array_unique( array_filter( array_map( 'sanitize_key', $addons ) ) ) );
		if ( ! $product_id || $quantity < 1 ) {
			continue;
		}
		$key = $product_id . ':' . $variation_id;
		if ( isset( $items[ $key ] ) ) {
			$items[ $key ]['quantity'] += $quantity;
			$items[ $key ]['addons']    = array_values( array_unique( array_merge( $items[ $key ]['addons'], $addons ) ) );
		} else {
			$items[ $key ] = array(
				'product_id'   => $product_id,
				'variation_id' => $variation_id,
				'quantity'     => $quantity,
				'addons'       => $addons,
			);
		}
	}

	return array(
		'items' => array_values( $items ),
		'zone'  => isset( $source['zone'] ) ? sanitize_title( $source['zone'] ) : '',
	);
}

/**
 * Price one order line (product + size + quantity + add-ons).
 *
 * @param array $line One entry of ecohaat_quote_args()['items'].
 * @return array|WP_Error Line data, with the WC_Product under '_item'.
 */
function ecohaat_quote_line( $line ) {
	$resolved = ecohaat_resolve_item( (int) $line['product_id'], (int) $line['variation_id'] );
	if ( is_wp_error( $resolved ) ) {
		return $resolved;
	}
	$parent = $resolved['parent'];
	$item   = $resolved['item'];
	$name   = ecohaat_product_name( $parent );

	$qty = max( 1, (int) $line['quantity'] );
	$max = $item->get_max_purchase_quantity();
	if ( $max > 0 && $qty > $max ) {
		/* translators: 1: product name, 2: maximum quantity. */
		return new WP_Error( 'ecohaat_qty', sprintf( __( '%1$s: only %2$s available in stock.', 'ecohaat' ), $name, ecohaat_digits( $max ) ) );
	}

	$decimals = wc_get_price_decimals();
	$unit     = (float) wc_get_price_to_display( $item );
	$regular  = '' !== $item->get_regular_price() ? (float) wc_get_price_to_display( $item, array( 'price' => $item->get_regular_price() ) ) : $unit;

	$available = array();
	foreach ( ecohaat_get_addons( $parent ) as $addon ) {
		$available[ $addon['id'] ] = $addon;
	}
	$addon_lines  = array();
	$per_item_sum = 0.0;
	$per_order    = 0.0;
	foreach ( $line['addons'] as $addon_id ) {
		if ( ! isset( $available[ $addon_id ] ) ) {
			continue;
		}
		$addon = $available[ $addon_id ];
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
			'amount' => 'item' === $addon['mode'] ? $addon['price'] * $qty : $addon['price'],
		);
	}

	return array(
		'productId'     => $parent->get_id(),
		'variationId'   => $item->is_type( 'variation' ) ? $item->get_id() : 0,
		'product'       => $name,
		'option'        => ecohaat_option_label( $item ),
		'quantity'      => $qty,
		'unitPrice'     => $unit,
		'regularPrice'  => max( $unit, $regular ),
		'subtotal'      => round( $unit * $qty, $decimals ),
		'addons'        => $addon_lines,
		'addonsTotal'   => round( $per_item_sum * $qty + $per_order, $decimals ),
		'perItemAddon'  => $per_item_sum,
		'perOrderAddon' => $per_order,
		'weightKg'      => round( ecohaat_weight_kg( $item ) * $qty, 3 ),
		'_item'         => $item,
	);
}

/**
 * Build a quote for one or more order lines.
 *
 * Quantity offers, free delivery and the bulk limit all use the total weight
 * of every line together; the discount applies to the whole goods subtotal and
 * delivery is charged once per order.
 *
 * @param array $args From ecohaat_quote_args(): items[], zone.
 * @return array|WP_Error
 */
function ecohaat_build_quote( $args ) {
	if ( empty( $args['items'] ) ) {
		return new WP_Error( 'ecohaat_empty', __( 'Please add at least one product.', 'ecohaat' ) );
	}

	$decimals     = wc_get_price_decimals();
	$lines        = array();
	$products     = array();
	$subtotal     = 0.0;
	$addons_total = 0.0;
	$weight       = 0.0;
	$units        = 0;
	$regular_gap  = 0.0;
	foreach ( $args['items'] as $raw ) {
		$line = ecohaat_quote_line( $raw );
		if ( is_wp_error( $line ) ) {
			return $line;
		}
		$products[]    = $line['_item'];
		unset( $line['_item'] );
		$lines[]       = $line;
		$subtotal     += $line['subtotal'];
		$addons_total += $line['addonsTotal'];
		$weight       += $line['weightKg'];
		$units        += $line['quantity'];
		$regular_gap  += max( 0, ( $line['regularPrice'] - $line['unitPrice'] ) * $line['quantity'] );
	}
	$subtotal     = round( $subtotal, $decimals );
	$addons_total = round( $addons_total, $decimals );

	$zones    = ecohaat_delivery_zones();
	$zone_key = $args['zone'];
	if ( $zones && ! isset( $zones[ $zone_key ] ) ) {
		$zone_key = (string) array_key_first( $zones );
	}
	$threshold = ecohaat_bulk_threshold();

	// Quantity offer by total weight: % off the goods subtotal and/or free delivery.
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
		'lines'           => $lines,
		'quantity'        => $units,
		'subtotal'        => $subtotal,
		'addonsTotal'     => $addons_total,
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
		'savings'         => round( $regular_gap, $decimals ) + $discount + ( $free ? $delivery_regular : 0 ),
		'weightKg'        => round( $weight, 3 ),
		'isBulk'          => $threshold > 0 && $weight > $threshold + 1e-9,
		'total'           => round( $subtotal + $addons_total - $discount + $delivery, $decimals ),
	);
	return apply_filters( 'ecohaat_quote', $quote, $args, $products );
}
