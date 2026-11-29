<?php
/**
 * Product meta box: add-ons + Bangla fields.
 *
 * Add-ons are stored per product in `_ecohaat_addons` as:
 *   [ id, label, label_bn, price, mode ('item' = per unit | 'order' = once per order) ]
 *
 * @package EcoHaat
 */

defined( 'ABSPATH' ) || exit;

/**
 * Sanitised add-ons for a product (variations inherit from their parent).
 *
 * @param WC_Product|int $product Product or ID.
 * @return array<int,array{id:string,label:string,label_bn:string,price:float,mode:string}>
 */
function ecohaat_get_raw_addons( $product ) {
	$product = is_numeric( $product ) ? wc_get_product( $product ) : $product;
	if ( ! $product ) {
		return array();
	}
	if ( $product->is_type( 'variation' ) ) {
		$product = wc_get_product( $product->get_parent_id() );
	}
	$raw    = $product ? $product->get_meta( '_ecohaat_addons', true ) : array();
	$addons = array();
	foreach ( (array) $raw as $row ) {
		if ( empty( $row['id'] ) || empty( $row['label'] ) ) {
			continue;
		}
		$addons[] = array(
			'id'       => sanitize_key( $row['id'] ),
			'label'    => (string) $row['label'],
			'label_bn' => isset( $row['label_bn'] ) ? (string) $row['label_bn'] : '',
			'price'    => max( 0, (float) ( $row['price'] ?? 0 ) ),
			'mode'     => ( isset( $row['mode'] ) && 'order' === $row['mode'] ) ? 'order' : 'item',
		);
	}
	return apply_filters( 'ecohaat_product_addons', $addons, $product );
}

/**
 * Add-ons localised for display.
 *
 * @param WC_Product|int $product Product.
 * @return array<int,array{id:string,label:string,price:float,mode:string}>
 */
function ecohaat_get_addons( $product ) {
	return array_map(
		static function ( $addon ) {
			return array(
				'id'    => $addon['id'],
				'label' => ecohaat_pick( $addon['label'], $addon['label_bn'] ),
				'price' => $addon['price'],
				'mode'  => $addon['mode'],
			);
		},
		ecohaat_get_raw_addons( $product )
	);
}

add_action(
	'add_meta_boxes_product',
	static function () {
		add_meta_box( 'ecohaat-product', __( 'Hero ordering panel', 'ecohaat' ), 'ecohaat_product_metabox', 'product', 'normal', 'default' );
	}
);

/**
 * Meta box markup.
 *
 * @param WP_Post $post Post.
 */
function ecohaat_product_metabox( $post ) {
	$product = wc_get_product( $post->ID );
	$addons  = $product ? ecohaat_get_raw_addons( $product ) : array();
	$meta    = static function ( $key ) use ( $post ) {
		return (string) get_post_meta( $post->ID, $key, true );
	};
	wp_nonce_field( 'ecohaat_product_meta', 'ecohaat_product_nonce' );
	?>
	<style>
		.eh-meta-grid{display:grid;grid-template-columns:1fr 1fr;gap:12px 16px;margin-bottom:16px}
		.eh-meta-grid label{display:block;font-weight:600;margin-bottom:4px}
		.eh-meta-grid input,.eh-meta-grid textarea{width:100%}
		.eh-addons td,.eh-addons th{padding:6px 8px}
		.eh-addons input[type=text]{width:100%}
	</style>
	<div class="eh-meta-grid">
		<p><label for="ecohaat_name_bn"><?php esc_html_e( 'Product name (Bangla)', 'ecohaat' ); ?></label>
			<input type="text" id="ecohaat_name_bn" name="ecohaat_name_bn" lang="bn" value="<?php echo esc_attr( $meta( '_ecohaat_name_bn' ) ); ?>"></p>
		<p><label for="ecohaat_desc_bn"><?php esc_html_e( 'Short description (Bangla)', 'ecohaat' ); ?></label>
			<input type="text" id="ecohaat_desc_bn" name="ecohaat_desc_bn" lang="bn" value="<?php echo esc_attr( $meta( '_ecohaat_desc_bn' ) ); ?>"></p>
		<p><label for="ecohaat_pack"><?php esc_html_e( 'Pack label for simple products (e.g. 1 kg tin)', 'ecohaat' ); ?></label>
			<input type="text" id="ecohaat_pack" name="ecohaat_pack" value="<?php echo esc_attr( $meta( '_ecohaat_pack' ) ); ?>"></p>
		<p><label for="ecohaat_pack_bn"><?php esc_html_e( 'Pack label (Bangla)', 'ecohaat' ); ?></label>
			<input type="text" id="ecohaat_pack_bn" name="ecohaat_pack_bn" lang="bn" value="<?php echo esc_attr( $meta( '_ecohaat_pack_bn' ) ); ?>"></p>
		<p style="grid-column:1/-1"><label for="ecohaat_details_bn"><?php esc_html_e( 'Info pop-up details (Bangla) — English uses the main product description', 'ecohaat' ); ?></label>
			<textarea id="ecohaat_details_bn" name="ecohaat_details_bn" lang="bn" rows="3"><?php echo esc_textarea( $meta( '_ecohaat_details_bn' ) ); ?></textarea></p>
	</div>
	<p class="description"><?php esc_html_e( 'The panel uses the product short description, WooCommerce prices, variations and weights (for the bulk-order threshold). Bangla fields are optional when Polylang/WPML translates products.', 'ecohaat' ); ?></p>

	<h4><?php esc_html_e( 'Optional add-ons', 'ecohaat' ); ?></h4>
	<table class="widefat eh-addons">
		<thead><tr>
			<th><?php esc_html_e( 'Label', 'ecohaat' ); ?></th>
			<th><?php esc_html_e( 'Label (Bangla)', 'ecohaat' ); ?></th>
			<th style="width:110px"><?php esc_html_e( 'Price (0 = free)', 'ecohaat' ); ?></th>
			<th style="width:150px"><?php esc_html_e( 'Charged', 'ecohaat' ); ?></th>
			<th style="width:40px"></th>
		</tr></thead>
		<tbody id="eh-addon-rows">
			<?php
			$rows = $addons ? $addons : array();
			foreach ( $rows as $i => $addon ) {
				ecohaat_addon_row( $i, $addon );
			}
			?>
		</tbody>
	</table>
	<p><button type="button" class="button" id="eh-add-addon"><?php esc_html_e( 'Add add-on', 'ecohaat' ); ?></button></p>
	<script type="text/html" id="tmpl-eh-addon-row"><?php ecohaat_addon_row( '__i__', array() ); ?></script>
	<script>
	( function () {
		var body = document.getElementById( 'eh-addon-rows' );
		var tpl = document.getElementById( 'tmpl-eh-addon-row' ).innerHTML;
		document.getElementById( 'eh-add-addon' ).addEventListener( 'click', function () {
			body.insertAdjacentHTML( 'beforeend', tpl.replace( /__i__/g, 'n' + Date.now() ) );
		} );
		body.addEventListener( 'click', function ( e ) {
			if ( e.target.classList.contains( 'eh-remove-addon' ) ) { e.target.closest( 'tr' ).remove(); }
		} );
	} )();
	</script>
	<?php
}

/**
 * One add-on row.
 *
 * @param int|string $i     Index.
 * @param array      $addon Add-on.
 */
function ecohaat_addon_row( $i, $addon ) {
	$addon = wp_parse_args( $addon, array( 'id' => '', 'label' => '', 'label_bn' => '', 'price' => '', 'mode' => 'item' ) );
	$name  = 'ecohaat_addons[' . $i . ']';
	?>
	<tr>
		<td><input type="hidden" name="<?php echo esc_attr( $name ); ?>[id]" value="<?php echo esc_attr( $addon['id'] ); ?>">
			<input type="text" name="<?php echo esc_attr( $name ); ?>[label]" value="<?php echo esc_attr( $addon['label'] ); ?>"></td>
		<td><input type="text" lang="bn" name="<?php echo esc_attr( $name ); ?>[label_bn]" value="<?php echo esc_attr( $addon['label_bn'] ); ?>"></td>
		<td><input type="number" min="0" step="any" name="<?php echo esc_attr( $name ); ?>[price]" value="<?php echo esc_attr( $addon['price'] ); ?>"></td>
		<td><select name="<?php echo esc_attr( $name ); ?>[mode]">
			<option value="item" <?php selected( $addon['mode'], 'item' ); ?>><?php esc_html_e( 'Per item', 'ecohaat' ); ?></option>
			<option value="order" <?php selected( $addon['mode'], 'order' ); ?>><?php esc_html_e( 'Once per order', 'ecohaat' ); ?></option>
		</select></td>
		<td><button type="button" class="button-link eh-remove-addon" aria-label="<?php esc_attr_e( 'Remove', 'ecohaat' ); ?>">✕</button></td>
	</tr>
	<?php
}

/**
 * Save product meta.
 *
 * @param int $post_id Product ID.
 */
function ecohaat_save_product_meta( $post_id ) {
	if ( ! isset( $_POST['ecohaat_product_nonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['ecohaat_product_nonce'] ) ), 'ecohaat_product_meta' ) ) {
		return;
	}
	if ( ! current_user_can( 'edit_product', $post_id ) ) {
		return;
	}
	foreach ( array( 'name_bn', 'desc_bn', 'pack', 'pack_bn' ) as $key ) {
		$value = isset( $_POST[ 'ecohaat_' . $key ] ) ? sanitize_text_field( wp_unslash( $_POST[ 'ecohaat_' . $key ] ) ) : '';
		update_post_meta( $post_id, '_ecohaat_' . $key, $value );
	}
	$details = isset( $_POST['ecohaat_details_bn'] ) ? sanitize_textarea_field( wp_unslash( $_POST['ecohaat_details_bn'] ) ) : '';
	update_post_meta( $post_id, '_ecohaat_details_bn', $details );

	$addons = array();
	$used   = array();
	// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitised per field below.
	$rows = isset( $_POST['ecohaat_addons'] ) && is_array( $_POST['ecohaat_addons'] ) ? wp_unslash( $_POST['ecohaat_addons'] ) : array();
	foreach ( $rows as $row ) {
		$label = sanitize_text_field( $row['label'] ?? '' );
		if ( '' === $label ) {
			continue;
		}
		$id = sanitize_key( $row['id'] ?? '' );
		if ( '' === $id ) {
			$id = sanitize_key( sanitize_title( $label ) );
			$id = $id ? $id : 'addon';
		}
		$base = $id;
		$n    = 2;
		while ( isset( $used[ $id ] ) ) {
			$id = $base . '-' . $n++;
		}
		$used[ $id ] = true;
		$addons[]    = array(
			'id'       => $id,
			'label'    => $label,
			'label_bn' => sanitize_text_field( $row['label_bn'] ?? '' ),
			'price'    => max( 0, (float) wc_format_decimal( $row['price'] ?? 0 ) ),
			'mode'     => ( isset( $row['mode'] ) && 'order' === $row['mode'] ) ? 'order' : 'item',
		);
	}
	update_post_meta( $post_id, '_ecohaat_addons', $addons );
}
add_action( 'woocommerce_process_product_meta', 'ecohaat_save_product_meta', 20 );
