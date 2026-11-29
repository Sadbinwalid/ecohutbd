<?php
/**
 * WooCommerce cart / checkout / order integration.
 *
 * - Per-item add-ons adjust the cart line price.
 * - Per-order add-ons and the selected delivery zone become cart fees.
 * - Add-ons are shown in cart/checkout and saved on order line items.
 * - Details typed in the panel prefill the checkout.
 *
 * @package EcoHaat
 */

defined( 'ABSPATH' ) || exit;

/**
 * Add-on lines stored on a cart item.
 *
 * @param array $cart_item Cart item.
 */
function ecohaat_cart_item_addons( $cart_item ) {
	return isset( $cart_item['ecohaat_addons'] ) && is_array( $cart_item['ecohaat_addons'] ) ? $cart_item['ecohaat_addons'] : array();
}

/**
 * Re-resolve add-ons from the product on every calculation so prices always
 * reflect current backend settings (never values stored client-side).
 *
 * @param array $cart_item Cart item.
 */
function ecohaat_current_addons_for_item( $cart_item ) {
	$ids = wp_list_pluck( ecohaat_cart_item_addons( $cart_item ), 'id' );
	if ( ! $ids ) {
		return array();
	}
	$current = array();
	foreach ( ecohaat_get_addons( (int) $cart_item['product_id'] ) as $addon ) {
		if ( in_array( $addon['id'], $ids, true ) ) {
			$current[] = $addon;
		}
	}
	return $current;
}

add_action(
	'woocommerce_before_calculate_totals',
	static function ( $cart ) {
		if ( is_admin() && ! wp_doing_ajax() ) {
			return;
		}
		foreach ( $cart->get_cart() as $cart_item ) {
			$addons = ecohaat_current_addons_for_item( $cart_item );
			if ( ! $addons ) {
				continue;
			}
			$extra = 0.0;
			foreach ( $addons as $addon ) {
				if ( 'item' === $addon['mode'] ) {
					$extra += $addon['price'];
				}
			}
			if ( $extra > 0 ) {
				// Fresh product price so repeated calculations never stack.
				$fresh = wc_get_product( $cart_item['data']->get_id() );
				if ( $fresh ) {
					$cart_item['data']->set_price( (float) $fresh->get_price( 'edit' ) + $extra );
				}
			}
		}
	},
	20
);

add_action(
	'woocommerce_cart_calculate_fees',
	static function ( $cart ) {
		if ( $cart->is_empty() ) {
			return;
		}
		// Per-order add-ons: one fee per add-on + product, summed if the product is in several lines.
		$fees = array();
		foreach ( $cart->get_cart() as $cart_item ) {
			$parent = wc_get_product( $cart_item['product_id'] );
			foreach ( ecohaat_current_addons_for_item( $cart_item ) as $addon ) {
				if ( 'order' === $addon['mode'] && $addon['price'] > 0 && $parent ) {
					$name          = sprintf( '%1$s (%2$s)', $addon['label'], ecohaat_product_name( $parent ) );
					$fees[ $name ] = ( $fees[ $name ] ?? 0 ) + $addon['price'];
				}
			}
		}
		foreach ( $fees as $name => $amount ) {
			$cart->add_fee( $name, $amount, false );
		}

		// Quantity offer on total cart weight.
		$weight = 0.0;
		$goods  = 0.0;
		foreach ( $cart->get_cart() as $cart_item ) {
			$weight += ecohaat_weight_kg( $cart_item['data'] ) * $cart_item['quantity'];
			$goods  += (float) $cart_item['line_subtotal'];
		}
		$tier = ecohaat_tier_for_weight( $weight );
		if ( $tier && $tier['percent'] > 0 ) {
			// Discount the product value only (not per-item add-on surcharges).
			$base = 0.0;
			foreach ( $cart->get_cart() as $cart_item ) {
				$fresh = wc_get_product( $cart_item['data']->get_id() );
				$base += $fresh ? (float) wc_get_price_to_display( $fresh ) * $cart_item['quantity'] : 0;
			}
			$base = min( $base, $goods );
			/* translators: %s: discount percentage. */
			$cart->add_fee( sprintf( __( '%s%% quantity discount', 'ecohaat' ), wc_format_localized_decimal( $tier['percent'] ) ), -1 * round( $base * $tier['percent'] / 100, wc_get_price_decimals() ), false );
		}

		$zones = ecohaat_delivery_zones();
		if ( $zones && ! ( $tier && $tier['free'] ) ) {
			$zone = WC()->session ? (string) WC()->session->get( 'ecohaat_zone', '' ) : '';
			$zone = isset( $zones[ $zone ] ) ? $zone : (string) array_key_first( $zones );
			if ( $zones[ $zone ]['charge'] > 0 ) {
				$label = count( $zones ) > 1
					/* translators: %s: delivery zone name. */
					? sprintf( __( 'Delivery — %s', 'ecohaat' ), $zones[ $zone ]['label'] )
					: __( 'Delivery', 'ecohaat' );
				$cart->add_fee( $label, $zones[ $zone ]['charge'], false );
			}
		}
	}
);

add_filter(
	'woocommerce_get_item_data',
	static function ( $item_data, $cart_item ) {
		$addons = ecohaat_current_addons_for_item( $cart_item );
		if ( $addons ) {
			$item_data[] = array(
				'key'   => __( 'Add-ons', 'ecohaat' ),
				'value' => implode( ', ', wp_list_pluck( $addons, 'label' ) ),
			);
		}
		return $item_data;
	},
	10,
	2
);

add_action(
	'woocommerce_checkout_create_order_line_item',
	static function ( $item, $cart_item_key, $values ) {
		$addons = ecohaat_current_addons_for_item( $values );
		if ( $addons ) {
			$item->add_meta_data( __( 'Add-ons', 'ecohaat' ), implode( ', ', wp_list_pluck( $addons, 'label' ) ), true );
			$item->add_meta_data( '_ecohaat_addons', $addons, true );
		}
	},
	10,
	3
);

/**
 * Store panel details on the WooCommerce customer so checkout is prefilled
 * (works for both classic and block checkout).
 *
 * @param array $customer name, phone, email, details.
 */
function ecohaat_prefill_customer( $customer ) {
	if ( ! WC()->customer ) {
		return;
	}
	if ( ! empty( $customer['name'] ) ) {
		$parts = preg_split( '/\s+/u', trim( $customer['name'] ) );
		$last  = count( $parts ) > 1 ? array_pop( $parts ) : '';
		WC()->customer->set_billing_first_name( implode( ' ', $parts ) );
		WC()->customer->set_billing_last_name( $last );
		WC()->customer->set_shipping_first_name( implode( ' ', $parts ) );
		WC()->customer->set_shipping_last_name( $last );
	}
	if ( ! empty( $customer['phone'] ) ) {
		WC()->customer->set_billing_phone( $customer['phone'] );
	}
	if ( ! empty( $customer['email'] ) ) {
		WC()->customer->set_billing_email( $customer['email'] );
	}
	WC()->customer->save();
	if ( WC()->session && ! empty( $customer['details'] ) ) {
		WC()->session->set( 'ecohaat_order_notes', $customer['details'] );
	}
}

add_filter(
	'woocommerce_checkout_get_value',
	static function ( $value, $input ) {
		if ( 'order_comments' === $input && null === $value && WC()->session ) {
			$notes = WC()->session->get( 'ecohaat_order_notes', '' );
			return $notes ? $notes : $value;
		}
		return $value;
	},
	10,
	2
);

/**
 * Clear the stored delivery zone / notes once an order is placed.
 */
add_action(
	'woocommerce_thankyou',
	static function () {
		if ( WC()->session ) {
			WC()->session->set( 'ecohaat_zone', null );
			WC()->session->set( 'ecohaat_order_notes', null );
		}
	}
);
