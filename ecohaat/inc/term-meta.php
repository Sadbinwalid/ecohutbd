<?php
/**
 * Term meta: category tab settings + Bangla names.
 *
 * Products → Categories gains:
 *  - "Show as a tab in the hero ordering panel"
 *  - Tab icon
 *  - Bangla name (plugin-free fallback)
 * Tab order follows WooCommerce's native drag-and-drop category ordering.
 *
 * Attribute terms (e.g. Pack size → 500 g) gain a Bangla name field.
 *
 * @package EcoHaat
 */

defined( 'ABSPATH' ) || exit;

/**
 * Bangla-aware term name.
 *
 * @param WP_Term $term Term.
 */
function ecohaat_term_name( $term ) {
	return ecohaat_pick( $term->name, (string) get_term_meta( $term->term_id, 'ecohaat_name_bn', true ) );
}

/**
 * Category fields on the "add" screen.
 */
function ecohaat_cat_add_fields() {
	wp_nonce_field( 'ecohaat_term_meta', 'ecohaat_term_nonce' );
	?>
	<div class="form-field">
		<label><input type="checkbox" name="ecohaat_hero_show" value="1"> <?php esc_html_e( 'Show as a tab in the hero ordering panel', 'ecohaat' ); ?></label>
	</div>
	<div class="form-field">
		<label for="ecohaat_icon"><?php esc_html_e( 'Tab icon', 'ecohaat' ); ?></label>
		<select name="ecohaat_icon" id="ecohaat_icon">
			<?php foreach ( ecohaat_category_icon_choices() as $slug => $label ) : ?>
				<option value="<?php echo esc_attr( $slug ); ?>"><?php echo esc_html( $label ); ?></option>
			<?php endforeach; ?>
		</select>
	</div>
	<div class="form-field">
		<label for="ecohaat_name_bn"><?php esc_html_e( 'Bangla name', 'ecohaat' ); ?></label>
		<input type="text" name="ecohaat_name_bn" id="ecohaat_name_bn" lang="bn">
		<p class="description"><?php esc_html_e( 'Shown to visitors browsing in Bangla. Not needed when Polylang/WPML translates categories.', 'ecohaat' ); ?></p>
	</div>
	<?php
}
add_action( 'product_cat_add_form_fields', 'ecohaat_cat_add_fields' );

/**
 * Category fields on the "edit" screen.
 *
 * @param WP_Term $term Term.
 */
function ecohaat_cat_edit_fields( $term ) {
	$show = get_term_meta( $term->term_id, 'ecohaat_hero_show', true );
	$icon = get_term_meta( $term->term_id, 'ecohaat_icon', true );
	$bn   = get_term_meta( $term->term_id, 'ecohaat_name_bn', true );
	?>
	<tr class="form-field">
		<th scope="row"><?php esc_html_e( 'Hero ordering panel', 'ecohaat' ); ?></th>
		<td>
			<?php wp_nonce_field( 'ecohaat_term_meta', 'ecohaat_term_nonce' ); ?>
			<label><input type="checkbox" name="ecohaat_hero_show" value="1" <?php checked( '1', $show ); ?>> <?php esc_html_e( 'Show as a tab in the hero ordering panel', 'ecohaat' ); ?></label>
			<p class="description"><?php esc_html_e( 'Tabs follow the category order (drag & drop on the categories list).', 'ecohaat' ); ?></p>
		</td>
	</tr>
	<tr class="form-field">
		<th scope="row"><label for="ecohaat_icon"><?php esc_html_e( 'Tab icon', 'ecohaat' ); ?></label></th>
		<td>
			<select name="ecohaat_icon" id="ecohaat_icon">
				<?php foreach ( ecohaat_category_icon_choices() as $slug => $label ) : ?>
					<option value="<?php echo esc_attr( $slug ); ?>" <?php selected( $icon, $slug ); ?>><?php echo esc_html( $label ); ?></option>
				<?php endforeach; ?>
			</select>
		</td>
	</tr>
	<tr class="form-field">
		<th scope="row"><label for="ecohaat_name_bn"><?php esc_html_e( 'Bangla name', 'ecohaat' ); ?></label></th>
		<td><input type="text" name="ecohaat_name_bn" id="ecohaat_name_bn" lang="bn" value="<?php echo esc_attr( $bn ); ?>"></td>
	</tr>
	<?php
}
add_action( 'product_cat_edit_form_fields', 'ecohaat_cat_edit_fields' );

/**
 * Bangla-name field for attribute terms.
 *
 * @param WP_Term|string $term Term (edit) or taxonomy (add).
 */
function ecohaat_attr_term_fields( $term ) {
	$bn = is_object( $term ) ? get_term_meta( $term->term_id, 'ecohaat_name_bn', true ) : '';
	wp_nonce_field( 'ecohaat_term_meta', 'ecohaat_term_nonce' );
	if ( is_object( $term ) ) {
		echo '<tr class="form-field"><th scope="row"><label for="ecohaat_name_bn">' . esc_html__( 'Bangla name', 'ecohaat' ) . '</label></th><td>';
	} else {
		echo '<div class="form-field"><label for="ecohaat_name_bn">' . esc_html__( 'Bangla name', 'ecohaat' ) . '</label>';
	}
	echo '<input type="text" name="ecohaat_name_bn" id="ecohaat_name_bn" lang="bn" value="' . esc_attr( $bn ) . '">';
	echo is_object( $term ) ? '</td></tr>' : '</div>';
}

add_action(
	'admin_init',
	static function () {
		if ( ! function_exists( 'wc_get_attribute_taxonomy_names' ) ) {
			return;
		}
		foreach ( wc_get_attribute_taxonomy_names() as $taxonomy ) {
			add_action( $taxonomy . '_add_form_fields', 'ecohaat_attr_term_fields' );
			add_action( $taxonomy . '_edit_form_fields', 'ecohaat_attr_term_fields' );
			add_action( 'created_' . $taxonomy, 'ecohaat_save_term_meta' );
			add_action( 'edited_' . $taxonomy, 'ecohaat_save_term_meta' );
		}
	}
);

/**
 * Save term meta.
 *
 * @param int $term_id Term ID.
 */
function ecohaat_save_term_meta( $term_id ) {
	if ( ! isset( $_POST['ecohaat_term_nonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['ecohaat_term_nonce'] ) ), 'ecohaat_term_meta' ) ) {
		return;
	}
	if ( ! current_user_can( 'manage_product_terms' ) ) {
		return;
	}
	if ( isset( $_POST['ecohaat_name_bn'] ) ) {
		update_term_meta( $term_id, 'ecohaat_name_bn', sanitize_text_field( wp_unslash( $_POST['ecohaat_name_bn'] ) ) );
	}
	if ( 'product_cat' === current_filter() || 'created_product_cat' === current_filter() || 'edited_product_cat' === current_filter() ) {
		update_term_meta( $term_id, 'ecohaat_hero_show', empty( $_POST['ecohaat_hero_show'] ) ? '0' : '1' );
		$icon = isset( $_POST['ecohaat_icon'] ) ? sanitize_key( wp_unslash( $_POST['ecohaat_icon'] ) ) : 'leaf';
		update_term_meta( $term_id, 'ecohaat_icon', array_key_exists( $icon, ecohaat_category_icon_choices() ) ? $icon : 'leaf' );
	}
}
add_action( 'created_product_cat', 'ecohaat_save_term_meta' );
add_action( 'edited_product_cat', 'ecohaat_save_term_meta' );
