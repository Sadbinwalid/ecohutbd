<?php
/**
 * wc-ajax endpoints for the ordering panel.
 *
 *   ?wc-ajax=ecohaat_quote        Read-only price quote.
 *   ?wc-ajax=ecohaat_add_to_cart  Adds the chosen items to the WooCommerce cart.
 *   ?wc-ajax=ecohaat_book_order   Books the order (order request or checkout redirect).
 *
 * wc-ajax runs in the front-end context, so the WooCommerce cart, session and
 * the visitor's language are all available.
 *
 * @package EcoHaat
 */

defined( 'ABSPATH' ) || exit;

/**
 * Unslashed POST data.
 */
function ecohaat_post() {
	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified by callers that change state.
	return wp_unslash( $_POST );
}

/**
 * Send a JSON error from a WP_Error or message.
 *
 * @param WP_Error|string $error  Error.
 * @param int             $status HTTP status.
 * @param array           $extra  Extra payload.
 */
function ecohaat_json_error( $error, $status = 400, $extra = array() ) {
	$message = is_wp_error( $error ) ? $error->get_error_message() : (string) $error;
	wp_send_json_error( array_merge( array( 'message' => $message ), $extra ), $status );
}

/**
 * Verify the panel nonce.
 */
function ecohaat_verify_request() {
	$nonce = isset( $_POST['nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['nonce'] ) ) : '';
	if ( ! wp_verify_nonce( $nonce, 'ecohaat_order' ) ) {
		ecohaat_json_error( __( 'Your session expired. Please refresh the page and try again.', 'ecohaat' ), 403, array( 'nonce' => ecohaat_fresh_nonce() ) );
	}
}

/**
 * Create a nonce that matches the visitor's (possibly new) WooCommerce session.
 */
function ecohaat_fresh_nonce() {
	if ( WC()->session && ! WC()->session->has_session() ) {
		WC()->session->set_customer_session_cookie( true );
	}
	return wp_create_nonce( 'ecohaat_order' );
}

/**
 * Make sure the cart is loaded.
 */
function ecohaat_ensure_cart() {
	if ( null === WC()->cart && function_exists( 'wc_load_cart' ) ) {
		wc_load_cart();
	}
}

/**
 * Validate customer details.
 *
 * @param array $data Raw POST.
 * @param bool  $required Whether name/contact/details are required.
 * @return array|WP_Error
 */
function ecohaat_validate_customer( $data, $required = true ) {
	$name        = sanitize_text_field( $data['name'] ?? '' );
	$phone_raw   = sanitize_text_field( $data['phone'] ?? '' );
	$email       = sanitize_email( $data['email'] ?? '' );
	$details     = sanitize_textarea_field( $data['details'] ?? '' );
	$suggestions = sanitize_textarea_field( $data['suggestions'] ?? '' );
	$errors      = array();

	$phone = preg_replace( '/[\s\-()]/', '', ecohaat_ascii_digits( $phone_raw ) );
	if ( '' !== $phone ) {
		$pattern = apply_filters( 'ecohaat_phone_pattern', '/^(?:\+?88)?01[3-9]\d{8}$/' );
		if ( ! preg_match( $pattern, $phone ) ) {
			$errors['phone'] = __( 'Enter a valid 11-digit mobile number, e.g. 01712345678.', 'ecohaat' );
		}
	}
	if ( ! empty( $data['email'] ) && ! is_email( $email ) ) {
		$errors['email'] = __( 'Enter a valid email address.', 'ecohaat' );
	}

	if ( $required ) {
		if ( '' === $phone && ! isset( $errors['phone'] ) ) {
			$errors['phone'] = __( 'Please enter your mobile number.', 'ecohaat' );
		}
		if ( mb_strlen( trim( $details ) ) < 5 ) {
			$errors['details'] = __( 'Please add your delivery address or order details.', 'ecohaat' );
		}
	}

	if ( $errors ) {
		$error = new WP_Error( 'ecohaat_customer', __( 'Please fix the highlighted fields.', 'ecohaat' ) );
		$error->add_data( array( 'fields' => $errors ) );
		return $error;
	}
	return array(
		'name'        => $name,
		'phone'       => $phone,
		'email'       => is_email( $email ) ? $email : '',
		'details'     => $details,
		'suggestions' => $suggestions,
	);
}

/**
 * Add every quoted line to the WooCommerce cart.
 *
 * All lines are validated first, so a rejected line leaves the cart unchanged.
 *
 * @param array $quote Quote from ecohaat_build_quote().
 * @return string[]|WP_Error Cart item keys.
 */
function ecohaat_add_quote_to_cart( $quote ) {
	ecohaat_ensure_cart();
	$prepared = array();
	foreach ( $quote['lines'] as $line ) {
		$variation_attrs = array();
		if ( $line['variationId'] ) {
			$variation       = wc_get_product( $line['variationId'] );
			$variation_attrs = $variation ? $variation->get_variation_attributes() : array();
		}
		$passed = apply_filters( 'woocommerce_add_to_cart_validation', true, $line['productId'], $line['quantity'], $line['variationId'], $variation_attrs );
		if ( ! $passed ) {
			$notices = wc_get_notices( 'error' );
			wc_clear_notices();
			$message = $notices ? wp_strip_all_tags( $notices[0]['notice'] ) : __( 'This item could not be added to the cart.', 'ecohaat' );
			return new WP_Error( 'ecohaat_cart', $message );
		}
		$addon_data = array_map(
			static function ( $addon ) {
				return array( 'id' => $addon['id'] );
			},
			$line['addons']
		);
		$prepared[] = array( $line, $variation_attrs, $addon_data ? array( 'ecohaat_addons' => $addon_data ) : array() );
	}

	$keys = array();
	foreach ( $prepared as list( $line, $variation_attrs, $cart_data ) ) {
		try {
			$key = WC()->cart->add_to_cart( $line['productId'], $line['quantity'], $line['variationId'], $variation_attrs, $cart_data );
		} catch ( Exception $e ) {
			return new WP_Error( 'ecohaat_cart', $e->getMessage() );
		}
		if ( ! $key ) {
			$notices = wc_get_notices( 'error' );
			wc_clear_notices();
			return new WP_Error( 'ecohaat_cart', $notices ? wp_strip_all_tags( $notices[0]['notice'] ) : __( 'This item could not be added to the cart.', 'ecohaat' ) );
		}
		$keys[] = $key;
		do_action( 'woocommerce_ajax_added_to_cart', $line['productId'] );
	}
	if ( WC()->session && $quote['zone'] ) {
		WC()->session->set( 'ecohaat_zone', $quote['zone'] );
	}
	return $keys;
}

/**
 * Bulk guard error.
 */
function ecohaat_bulk_error() {
	/* translators: %s: bulk threshold in KG. */
	return new WP_Error( 'ecohaat_bulk', sprintf( __( 'Orders of more than %s KG are handled as bulk orders. Please contact us for a custom quotation.', 'ecohaat' ), ecohaat_digits( ecohaat_bulk_threshold() ) ) );
}

/**
 * Simple per-IP rate limit for order creation.
 */
function ecohaat_rate_limited() {
	$ip    = WC_Geolocation::get_ip_address();
	$key   = 'ecohaat_rl_' . md5( $ip );
	$count = (int) get_transient( $key );
	if ( $count >= (int) apply_filters( 'ecohaat_booking_rate_limit', 6 ) ) {
		return true;
	}
	set_transient( $key, $count + 1, 10 * MINUTE_IN_SECONDS );
	return false;
}

/**
 * Endpoint: quote.
 */
function ecohaat_ajax_quote() {
	$quote = ecohaat_build_quote( ecohaat_quote_args( ecohaat_post() ) );
	if ( is_wp_error( $quote ) ) {
		ecohaat_json_error( $quote );
	}
	wp_send_json_success( $quote );
}
add_action( 'wc_ajax_ecohaat_quote', 'ecohaat_ajax_quote' );

/**
 * Endpoint: add to cart.
 */
function ecohaat_ajax_add_to_cart() {
	ecohaat_verify_request();
	$data  = ecohaat_post();
	$quote = ecohaat_build_quote( ecohaat_quote_args( $data ) );
	if ( is_wp_error( $quote ) ) {
		ecohaat_json_error( $quote );
	}
	if ( $quote['isBulk'] ) {
		ecohaat_json_error( ecohaat_bulk_error(), 400, array( 'bulk' => true ) );
	}

	// Contact details are optional here, but if given we validate and prefill checkout.
	$customer = ecohaat_validate_customer( $data, false );
	if ( is_wp_error( $customer ) ) {
		ecohaat_json_error( $customer, 400, $customer->get_error_data() );
	}

	$key = ecohaat_add_quote_to_cart( $quote );
	if ( is_wp_error( $key ) ) {
		ecohaat_json_error( $key );
	}
	ecohaat_prefill_customer( $customer );
	WC()->cart->calculate_totals();

	wp_send_json_success(
		array(
			'cartCount' => WC()->cart->get_cart_contents_count(),
			'cartTotal' => ecohaat_format_price( (float) WC()->cart->get_total( 'edit' ) ),
			'cartUrl'   => wc_get_cart_url(),
			'nonce'     => ecohaat_fresh_nonce(),
		)
	);
}
add_action( 'wc_ajax_ecohaat_add_to_cart', 'ecohaat_ajax_add_to_cart' );

/**
 * Endpoint: book order.
 */
function ecohaat_ajax_book_order() {
	ecohaat_verify_request();
	$data = ecohaat_post();

	// Honeypot.
	if ( ! empty( $data['website'] ) ) {
		ecohaat_json_error( __( 'Something went wrong. Please try again or call us.', 'ecohaat' ) );
	}

	$customer = ecohaat_validate_customer( $data, true );
	if ( is_wp_error( $customer ) ) {
		ecohaat_json_error( $customer, 400, $customer->get_error_data() );
	}

	$quote = ecohaat_build_quote( ecohaat_quote_args( $data ) );
	if ( is_wp_error( $quote ) ) {
		ecohaat_json_error( $quote );
	}
	if ( $quote['isBulk'] ) {
		ecohaat_json_error( ecohaat_bulk_error(), 400, array( 'bulk' => true ) );
	}

	if ( 'checkout' === ecohaat_booking_mode() ) {
		$key = ecohaat_add_quote_to_cart( $quote );
		if ( is_wp_error( $key ) ) {
			ecohaat_json_error( $key );
		}
		ecohaat_prefill_customer( $customer );
		wp_send_json_success(
			array(
				'mode'     => 'checkout',
				'redirect' => wc_get_checkout_url(),
			)
		);
	}

	if ( ecohaat_rate_limited() ) {
		ecohaat_json_error( __( 'Too many orders from this connection. Please call us to complete your order.', 'ecohaat' ), 429 );
	}

	$order = ecohaat_create_order_request( $quote, $customer );
	if ( is_wp_error( $order ) ) {
		ecohaat_json_error( $order, 500 );
	}

	wp_send_json_success(
		array(
			'mode'        => 'request',
			'orderNumber' => $order->get_order_number(),
			'total'       => ecohaat_format_price( $order->get_total() ),
			'message'     => ecohaat_text( 'success_text' ),
			'nonce'       => ecohaat_fresh_nonce(),
		)
	);
}
add_action( 'wc_ajax_ecohaat_book_order', 'ecohaat_ajax_book_order' );

/**
 * Create an on-hold WooCommerce order (cash on delivery) from a quote,
 * with one line item per product.
 *
 * Uses native order items, so stock, emails, reports and the admin order
 * screen all work as normal. The team confirms by phone, then moves it to
 * Processing.
 *
 * @param array $quote    Quote.
 * @param array $customer Validated customer.
 * @return WC_Order|WP_Error
 */
function ecohaat_create_order_request( $quote, $customer ) {
	try {
		$order = wc_create_order(
			array(
				'customer_id' => get_current_user_id(),
				'created_via' => 'ecohaat_order_panel',
			)
		);
		if ( is_wp_error( $order ) ) {
			return $order;
		}

		foreach ( $quote['lines'] as $line ) {
			$item = wc_get_product( $line['variationId'] ? $line['variationId'] : $line['productId'] );
			if ( ! $item ) {
				throw new Exception( 'Missing product' );
			}

			// Product line: base price + per-item add-ons (backend prices, ex. tax).
			$base      = (float) $item->get_price( 'edit' );
			$total     = ( $base + (float) $line['perItemAddon'] ) * $line['quantity'];
			$item_id   = $order->add_product(
				$item,
				$line['quantity'],
				array(
					'subtotal' => $total,
					'total'    => $total,
				)
			);
			$line_item = $order->get_item( $item_id );
			if ( $line_item && $line['addons'] ) {
				$line_item->add_meta_data( __( 'Add-ons', 'ecohaat' ), implode( ', ', wp_list_pluck( $line['addons'], 'label' ) ), true );
				$line_item->add_meta_data( '_ecohaat_addons', $line['addons'], true );
				$line_item->save();
			}

			// Per-order add-ons as fees, named after the product they belong to.
			foreach ( $line['addons'] as $addon ) {
				if ( 'order' === $addon['mode'] && $addon['price'] > 0 ) {
					$fee = new WC_Order_Item_Fee();
					$fee->set_name( count( $quote['lines'] ) > 1 ? sprintf( '%1$s (%2$s)', $addon['label'], $line['product'] ) : $addon['label'] );
					$fee->set_amount( $addon['price'] );
					$fee->set_total( $addon['price'] );
					$fee->set_tax_status( 'none' );
					$order->add_item( $fee );
				}
			}
		}

		// Quantity offer discount.
		if ( $quote['discount'] > 0 ) {
			$fee = new WC_Order_Item_Fee();
			/* translators: %s: discount percentage. */
			$fee->set_name( sprintf( __( '%s%% quantity discount', 'ecohaat' ), wc_format_localized_decimal( $quote['discountPct'] ) ) );
			$fee->set_amount( -1 * $quote['discount'] );
			$fee->set_total( -1 * $quote['discount'] );
			$fee->set_tax_status( 'none' );
			$order->add_item( $fee );
		}

		// Delivery.
		if ( $quote['zone'] ) {
			$shipping = new WC_Order_Item_Shipping();
			$shipping->set_method_title( $quote['freeDelivery'] ? __( 'Free delivery', 'ecohaat' ) : ( $quote['zoneCount'] > 1 ? sprintf( /* translators: %s: delivery zone name. */ __( 'Delivery — %s', 'ecohaat' ), $quote['zoneLabel'] ) : __( 'Delivery', 'ecohaat' ) ) );
			$shipping->set_method_id( 'ecohaat_flat_zone' );
			$shipping->set_total( $quote['delivery'] );
			$order->add_item( $shipping );
		}

		$parts = preg_split( '/\s+/u', trim( $customer['name'] ) );
		$last  = count( $parts ) > 1 ? array_pop( $parts ) : '';
		$order->set_billing_first_name( implode( ' ', $parts ) );
		$order->set_billing_last_name( $last );
		$order->set_shipping_first_name( implode( ' ', $parts ) );
		$order->set_shipping_last_name( $last );
		$order->set_billing_phone( $customer['phone'] );
		$order->set_billing_email( $customer['email'] );
		$order->set_billing_country( 'BD' );
		$order->set_shipping_country( 'BD' );
		$order->set_shipping_address_1( $customer['details'] );

		$note = $customer['details'];
		if ( '' !== $customer['suggestions'] ) {
			$note .= "\n\n" . __( 'Special instructions:', 'ecohaat' ) . ' ' . $customer['suggestions'];
		}
		$order->set_customer_note( $note );

		$gateways = WC()->payment_gateways() ? WC()->payment_gateways()->payment_gateways() : array();
		$order->set_payment_method( isset( $gateways['cod'] ) ? $gateways['cod'] : 'cod' );
		if ( ! isset( $gateways['cod'] ) ) {
			$order->set_payment_method_title( __( 'Cash on delivery', 'ecohaat' ) );
		}
		$order->set_customer_ip_address( WC_Geolocation::get_ip_address() );
		$order->set_customer_user_agent( wc_get_user_agent() );
		$order->update_meta_data( '_ecohaat_language', ecohaat_current_lang() );
		$order->calculate_totals();

		do_action( 'ecohaat_before_order_request_saved', $order, $quote, $customer );

		$order->update_status(
			apply_filters( 'ecohaat_order_request_status', 'on-hold' ),
			__( 'Booked from the homepage ordering panel — confirm with the customer by phone.', 'ecohaat' )
		);
		do_action( 'ecohaat_order_request_created', $order, $quote, $customer );
		return $order;
	} catch ( Exception $e ) {
		return new WP_Error( 'ecohaat_order', __( 'We could not place the order. Please call us and we will take it by phone.', 'ecohaat' ) );
	}
}
