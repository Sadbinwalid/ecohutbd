<?php
/**
 * Optional sample content (WooCommerce → "Import Eco হাট sample products").
 *
 * Creates three tab categories, a "Pack size" attribute, variable + simple
 * products with weights, sale prices, Bangla fields and add-ons. Idempotent:
 * existing products (by slug) are skipped. Replace with real catalogue data.
 *
 * @package EcoHaat
 */

defined( 'ABSPATH' ) || exit;

/**
 * Sample catalogue definition.
 */
function ecohaat_demo_catalog() {
	// Sizes: 1 / 2 / 3 kg at plain per-kg prices. The 2 kg and 3 kg offers
	// (10% off, free delivery from 3 kg) come from Customize → Ordering & delivery.
	$kg = static function ( $per_kg ) {
		return array( '1 kg' => array( $per_kg, 0, 1 ), '2 kg' => array( 2 * $per_kg, 0, 2 ), '3 kg' => array( 3 * $per_kg, 0, 3 ) );
	};

	return array(
		array(
			'slug' => 'date-jaggery', 'name' => 'Date Palm Jaggery', 'bn' => 'খেজুরের গুড়', 'icon' => 'jaggery', 'show' => true,
			'products' => array(
				array( 'details' => 'Poured into moulds and left to set, patali has a firm outside and soft, melting grains inside. Grate it into payesh, crumble it over muri, or enjoy a piece with tea. Packed in a sealed food-grade tin; keep cool and dry.', 'details_bn' => 'ছাঁচে ঢেলে জমানো পাটালি — বাইরে শক্ত, ভেতরে নরম দানা মুখে গলে যায়। পায়েসে কুচি করে দিন, মুড়ির সাথে খান বা চায়ের সাথে এক টুকরো। সিল করা ফুড-গ্রেড কৌটায় প্যাক করা; ঠান্ডা ও শুকনো জায়গায় রাখুন।', 'slug' => 'patali-jaggery', 'name' => 'Patali Jaggery', 'bn' => 'পাটালি গুড়', 'desc' => 'Firm blocks with soft grains inside.', 'desc_bn' => 'জমাট পাটালি, ভেতরে নরম দানা।', 'sizes' => $kg( 690 ), 'addons' => array() ),
				array( 'details' => 'Jhola is taken off the fire early so it stays runny and fragrant. Perfect for drizzling on pitha, chitoi and roti. Leak-proof sealed tin; refrigerate after opening for a longer life.', 'details_bn' => 'ঝোলা গুড় আগেভাগে নামানো হয় বলে তরল ও সুগন্ধি থাকে। পিঠা, চিতই আর রুটির সাথে দারুণ। লিক-প্রুফ সিল করা কৌটা; খোলার পর ফ্রিজে রাখলে বেশি দিন ভালো থাকে।', 'slug' => 'liquid-date-jaggery', 'name' => 'Liquid Jaggery (Jhola)', 'bn' => 'ঝোলা গুড়', 'desc' => 'Runny and fragrant — made for pitha.', 'desc_bn' => 'তরল ও সুগন্ধি — পিঠার জন্য সেরা।', 'sizes' => $kg( 590 ), 'addons' => array() ),
				array( 'details' => 'Boiled a little longer for a deep, dark colour and a soft, fudgy bite that tastes almost like chocolate. A favourite with children and great on its own as a winter treat.', 'details_bn' => 'একটু বেশি জ্বাল দেওয়া — রং গাঢ়, নরম ও চকলেটের মতো স্বাদ। ছোটদের প্রিয়, শীতের মিষ্টি হিসেবে আলাদা করেই খাওয়া যায়।', 'slug' => 'chocolate-jaggery', 'name' => 'Chocolate Jaggery', 'bn' => 'চকলেট গুড়', 'desc' => 'Dark, soft and fudgy — a melt-in-the-mouth treat.', 'desc_bn' => 'গাঢ়, নরম ও মুখে গলে যায় — চকলেটের মতো স্বাদ।', 'sizes' => $kg( 750 ), 'addons' => array() ),
				array( 'details' => 'Stirred while it cools so it turns thick and grainy. Spoon it into tea, mix it with muri or use it in sweets. Sealed food-grade tin.', 'details_bn' => 'ঠান্ডা হওয়ার সময় নাড়া হয় বলে ঘন ও দানাদার হয়। চায়ে, মুড়িতে বা মিষ্টি তৈরিতে ব্যবহার করুন। সিল করা ফুড-গ্রেড কৌটা।', 'slug' => 'granular-jaggery', 'name' => 'Granular Jaggery (Danadar)', 'bn' => 'দানাদার গুড়', 'desc' => 'Thick and grainy — great with tea and muri.', 'desc_bn' => 'ঘন ও দানাদার — চা-মুড়িতে দারুণ।', 'sizes' => $kg( 590 ), 'addons' => array() ),
			),
		),
		// Kept in the shop for a later launch; hidden from the hero panel.
		array(
			'slug' => 'raw-honey', 'name' => 'Raw Honey', 'bn' => 'খাঁটি মধু', 'icon' => 'honey', 'show' => false,
			'products' => array(
				array( 'slug' => 'sundarbans-honey', 'name' => 'Sundarbans Wild Honey', 'bn' => 'সুন্দরবনের মধু', 'desc' => 'Wild-harvested khalisha flower honey.', 'desc_bn' => 'সুন্দরবনের খলিশা ফুলের প্রাকৃতিক মধু।', 'sizes' => $kg( 1250 ), 'addons' => array() ),
			),
		),
		array(
			'slug' => 'pure-ghee', 'name' => 'Pure Ghee', 'bn' => 'খাঁটি ঘি', 'icon' => 'ghee', 'show' => false,
			'products' => array(
				array( 'slug' => 'cow-ghee', 'name' => 'Gawa Cow Ghee', 'bn' => 'গাওয়া ঘি', 'desc' => 'Slow-cooked from cultured cream.', 'desc_bn' => 'দুধের সর থেকে ধীর আঁচে তৈরি।', 'sizes' => $kg( 1400 ), 'addons' => array() ),
			),
		),
	);
}

/**
 * Import the sample catalogue.
 *
 * @return array{created:int,skipped:int}|WP_Error
 */
function ecohaat_import_demo() {
	if ( ! function_exists( 'wc_create_attribute' ) ) {
		return new WP_Error( 'ecohaat_no_wc', 'WooCommerce is not active.' );
	}

	// Store basics for Bangladesh (only when still on defaults).
	if ( 'USD' === get_option( 'woocommerce_currency', 'USD' ) ) {
		update_option( 'woocommerce_currency', 'BDT' );
		update_option( 'woocommerce_price_num_decimals', 0 );
		update_option( 'woocommerce_default_country', 'BD' );
		update_option( 'woocommerce_weight_unit', 'kg' );
	}
	$cod = get_option( 'woocommerce_cod_settings', array() );
	if ( empty( $cod['enabled'] ) || 'yes' !== $cod['enabled'] ) {
		$cod = wp_parse_args( array( 'enabled' => 'yes' ), (array) $cod );
		update_option( 'woocommerce_cod_settings', $cod );
	}

	// Pack size attribute.
	$taxonomy = 'pa_pack-size';
	$attr_id  = wc_attribute_taxonomy_id_by_name( 'pack-size' );
	if ( ! $attr_id ) {
		$attr_id = wc_create_attribute( array( 'name' => 'Pack size', 'slug' => 'pack-size', 'type' => 'select', 'order_by' => 'menu_order' ) );
		if ( is_wp_error( $attr_id ) ) {
			return $attr_id;
		}
	}
	if ( ! taxonomy_exists( $taxonomy ) ) {
		register_taxonomy( $taxonomy, array( 'product', 'product_variation' ), array( 'hierarchical' => false, 'show_ui' => false, 'query_var' => true, 'rewrite' => false ) );
	}
	$size_bn = array( '1 kg' => '১ কেজি', '2 kg' => '২ কেজি', '3 kg' => '৩ কেজি' );
	$size_terms = array();
	foreach ( $size_bn as $size => $bn ) {
		$term = get_term_by( 'name', $size, $taxonomy );
		if ( ! $term ) {
			$res  = wp_insert_term( $size, $taxonomy, array( 'slug' => sanitize_title( str_replace( ' ', '', $size ) ) ) );
			$term = is_wp_error( $res ) ? null : get_term( $res['term_id'], $taxonomy );
		}
		if ( $term ) {
			update_term_meta( $term->term_id, 'ecohaat_name_bn', $bn );
			$size_terms[ $size ] = $term;
		}
	}

	$created = 0;
	$skipped = 0;
	foreach ( ecohaat_demo_catalog() as $cat_order => $cat ) {
		$term = get_term_by( 'slug', $cat['slug'], 'product_cat' );
		if ( ! $term ) {
			$res  = wp_insert_term( $cat['name'], 'product_cat', array( 'slug' => $cat['slug'] ) );
			$term = is_wp_error( $res ) ? null : get_term( $res['term_id'], 'product_cat' );
		}
		if ( ! $term ) {
			continue;
		}
		update_term_meta( $term->term_id, 'ecohaat_hero_show', empty( $cat['show'] ) ? '0' : '1' );
		update_term_meta( $term->term_id, 'ecohaat_icon', $cat['icon'] );
		update_term_meta( $term->term_id, 'ecohaat_name_bn', $cat['bn'] );
		update_term_meta( $term->term_id, 'order', $cat_order );

		foreach ( $cat['products'] as $p_order => $def ) {
			if ( get_page_by_path( $def['slug'], OBJECT, 'product' ) ) {
				++$skipped;
				continue;
			}

			if ( isset( $def['simple'] ) ) {
				list( $price, $regular, $weight ) = $def['simple'];
				$product = new WC_Product_Simple();
				$product->set_regular_price( (string) ( $regular ? $regular : $price ) );
				if ( $regular ) {
					$product->set_sale_price( (string) $price );
				}
				$product->set_weight( (string) $weight );
			} else {
				$product   = new WC_Product_Variable();
				$attribute = new WC_Product_Attribute();
				$attribute->set_id( $attr_id );
				$attribute->set_name( $taxonomy );
				$attribute->set_options( array_map( static function ( $s ) use ( $size_terms ) { return $size_terms[ $s ]->term_id; }, array_keys( $def['sizes'] ) ) );
				$attribute->set_visible( true );
				$attribute->set_variation( true );
				$product->set_attributes( array( $attribute ) );
			}

			$product->set_name( $def['name'] );
			$product->set_slug( $def['slug'] );
			$product->set_status( 'publish' );
			$product->set_catalog_visibility( 'visible' );
			$product->set_short_description( $def['desc'] );
			if ( isset( $def['details'] ) ) {
				$product->set_description( $def['details'] );
				$product->update_meta_data( '_ecohaat_details_bn', $def['details_bn'] );
			}
			$product->set_category_ids( array( $term->term_id ) );
			$product->set_menu_order( $p_order );
			$product->update_meta_data( '_ecohaat_name_bn', $def['bn'] );
			$product->update_meta_data( '_ecohaat_desc_bn', $def['desc_bn'] );
			$product->update_meta_data( '_ecohaat_addons', $def['addons'] );
			if ( isset( $def['pack'] ) ) {
				$product->update_meta_data( '_ecohaat_pack', $def['pack'] );
				$product->update_meta_data( '_ecohaat_pack_bn', $def['pack_bn'] );
			}
			$product_id = $product->save();

			if ( isset( $def['sizes'] ) ) {
				foreach ( $def['sizes'] as $size => $values ) {
					list( $price, $regular, $weight ) = $values;
					$variation = new WC_Product_Variation();
					$variation->set_parent_id( $product_id );
					$variation->set_attributes( array( $taxonomy => $size_terms[ $size ]->slug ) );
					$variation->set_regular_price( (string) ( $regular ? $regular : $price ) );
					if ( $regular ) {
						$variation->set_sale_price( (string) $price );
					}
					$variation->set_weight( (string) $weight );
					$variation->set_stock_status( 'instock' );
					$variation->save();
				}
				WC_Product_Variable::sync( $product_id );
			}
			++$created;
		}
	}

	update_option( 'ecohaat_demo_imported', time() );
	return array(
		'created' => $created,
		'skipped' => $skipped,
	);
}

add_action(
	'admin_notices',
	static function () {
		if ( ! function_exists( 'WC' ) || ! current_user_can( 'manage_woocommerce' ) || get_option( 'ecohaat_demo_imported' ) ) {
			return;
		}
		$url = wp_nonce_url( admin_url( 'admin-post.php?action=ecohaat_import_demo' ), 'ecohaat_import_demo' );
		printf(
			'<div class="notice notice-info"><p>%1$s <a class="button button-primary" href="%2$s">%3$s</a></p></div>',
			esc_html__( 'Eco হাট BD: import sample categories, products and add-ons to preview the ordering panel?', 'ecohaat' ),
			esc_url( $url ),
			esc_html__( 'Import sample products', 'ecohaat' )
		);
	}
);

add_action(
	'admin_post_ecohaat_import_demo',
	static function () {
		check_admin_referer( 'ecohaat_import_demo' );
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'ecohaat' ) );
		}
		ecohaat_import_demo();
		wp_safe_redirect( admin_url( 'edit.php?post_type=product' ) );
		exit;
	}
);
