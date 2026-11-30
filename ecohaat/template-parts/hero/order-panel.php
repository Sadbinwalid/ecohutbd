<?php
/**
 * Ordering panel.
 *
 *   Category tabs  →  1. Choose products (a kg stepper on every product, any mix)
 *                  →  2. Your details (collapsible)  →  Summary  →  Book order
 *
 * Static structure is rendered here; product rows and the summary are rendered
 * by assets/js/order-panel.js from the catalog built in inc/catalog.php.
 *
 * @package EcoHaat
 */

defined( 'ABSPATH' ) || exit;

$ecohaat_catalog = function_exists( 'WC' ) ? ecohaat_get_panel_catalog() : array();
$ecohaat_zones   = ecohaat_delivery_zones();
$ecohaat_mode    = ecohaat_booking_mode();

// Delivery note: "Delivery charge ৳120 · Free from 3 kg".
$ecohaat_free_from = null;
foreach ( ecohaat_price_tiers() as $ecohaat_tier ) {
	if ( $ecohaat_tier['free'] ) {
		$ecohaat_free_from = $ecohaat_tier['min'];
		break;
	}
}
$ecohaat_first_zone = $ecohaat_zones ? reset( $ecohaat_zones ) : null;
?>
<section id="order" class="eh-panel" aria-labelledby="eh-panel-title">
	<header class="eh-panel__head">
		<div class="eh-panel__heading">
			<h2 id="eh-panel-title" class="eh-panel__title"><?php echo esc_html( ecohaat_text( 'panel_title' ) ); ?></h2>
			<p class="eh-panel__note"><?php ecohaat_the_icon( 'shield' ); ?><?php echo esc_html( ecohaat_text( 'panel_note' ) ); ?></p>
		</div>
		<div class="eh-panel__offers">
			<?php if ( $ecohaat_free_from ) : ?>
				<span class="eh-panel__offer"><?php ecohaat_the_icon( 'truck' ); ?><?php echo esc_html( sprintf( /* translators: %s: weight. */ __( 'Free delivery from %s', 'ecohaat' ), ecohaat_weight_label( $ecohaat_free_from ) ) ); ?></span>
			<?php endif; ?>
		</div>
	</header>

	<?php if ( ! $ecohaat_catalog ) : ?>
		<div class="eh-panel__empty">
			<p><?php esc_html_e( 'Products will appear here soon. Meanwhile, call or WhatsApp us to order.', 'ecohaat' ); ?></p>
			<?php if ( current_user_can( 'manage_woocommerce' ) ) : ?>
				<p class="eh-admin-hint"><?php esc_html_e( 'Admin: activate WooCommerce, then tick “Show as a tab in the hero ordering panel” on product categories (or import the sample products).', 'ecohaat' ); ?></p>
			<?php endif; ?>
		</div>
	<?php else : ?>

		<?php if ( count( $ecohaat_catalog ) > 1 ) : ?>
			<div class="eh-tabs" role="tablist" aria-label="<?php esc_attr_e( 'Product categories', 'ecohaat' ); ?>">
				<?php foreach ( $ecohaat_catalog as $ecohaat_i => $ecohaat_cat ) : ?>
					<button type="button" role="tab" class="eh-tab" id="eh-tab-<?php echo esc_attr( $ecohaat_cat['id'] ); ?>"
						aria-controls="eh-step-product" aria-selected="<?php echo 0 === $ecohaat_i ? 'true' : 'false'; ?>"
						tabindex="<?php echo 0 === $ecohaat_i ? '0' : '-1'; ?>" data-index="<?php echo esc_attr( $ecohaat_i ); ?>">
						<span class="eh-tab__icon"><?php ecohaat_the_icon( $ecohaat_cat['icon'] ); ?></span>
						<span class="eh-tab__name"><?php echo esc_html( $ecohaat_cat['name'] ); ?></span>
					</button>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>

		<form class="eh-panel__body" data-eh="form" novalidate>

			<section class="eh-block" aria-labelledby="eh-products-title">
				<p class="eh-block__head" id="eh-products-title">
					<span class="eh-label__num">1</span>
					<span class="eh-block__title"><?php esc_html_e( 'Choose products', 'ecohaat' ); ?></span>
				</p>
				<div class="eh-products" data-eh="products" role="list" aria-labelledby="eh-products-title"></div>

				<div class="eh-qtyrow">
					<span class="eh-picked" data-eh="weight" aria-live="polite" hidden></span>
					<?php if ( 1 === count( $ecohaat_zones ) ) : ?>
						<span class="eh-delivery" data-eh="delivery">
							<?php ecohaat_the_icon( 'truck' ); ?>
							<?php
							/* translators: %s: delivery charge. */
							echo '<span data-eh="delivery-text">' . esc_html( sprintf( __( 'Delivery charge %s', 'ecohaat' ), ecohaat_format_price( $ecohaat_first_zone['charge'] ) ) ) . '</span>';
							?>
						</span>
					<?php endif; ?>
				</div>

				<?php if ( count( $ecohaat_zones ) > 1 ) : ?>
					<div class="eh-seg" role="radiogroup" aria-label="<?php esc_attr_e( 'Delivery area', 'ecohaat' ); ?>">
						<?php
						$ecohaat_first = true;
						foreach ( $ecohaat_zones as $ecohaat_key => $ecohaat_zone ) :
							?>
							<label class="eh-seg__opt">
								<input type="radio" name="zone" value="<?php echo esc_attr( $ecohaat_key ); ?>" <?php checked( $ecohaat_first ); ?>>
								<span><?php echo esc_html( $ecohaat_zone['label'] ); ?> <b><?php echo esc_html( ecohaat_format_price( $ecohaat_zone['charge'] ) ); ?></b></span>
							</label>
							<?php
							$ecohaat_first = false;
						endforeach;
						?>
					</div>
				<?php elseif ( $ecohaat_first_zone ) : ?>
					<input type="hidden" name="zone" value="<?php echo esc_attr( (string) array_key_first( $ecohaat_zones ) ); ?>">
				<?php endif; ?>

				<?php
				$ecohaat_bulk_kg = ecohaat_bulk_threshold();
				if ( $ecohaat_bulk_kg > 0 ) :
					$ecohaat_bulk_num  = ecohaat_digits( $ecohaat_bulk_kg );
					/* translators: %s: bulk threshold in kg. */
					$ecohaat_bulk_near = sprintf( __( 'Ordering more than %s kg? Get a quotation.', 'ecohaat' ), $ecohaat_bulk_num );
					/* translators: %s: bulk threshold in kg. */
					$ecohaat_bulk_over = sprintf( __( 'Nothing is wrong — orders over %s kg are confirmed by phone. Call us for a quotation.', 'ecohaat' ), $ecohaat_bulk_num );
					$ecohaat_bulk_tel  = ecohaat_contact()['phone_href'];
					$ecohaat_bulk_url  = $ecohaat_bulk_tel ? $ecohaat_bulk_tel : ecohaat_whatsapp_link( $ecohaat_bulk_near );
					?>
					<p class="eh-bulk-note" data-eh="bulk-note" data-near="<?php echo esc_attr( $ecohaat_bulk_near ); ?>" data-over="<?php echo esc_attr( $ecohaat_bulk_over ); ?>" role="status" hidden>
						<?php ecohaat_the_icon( 'boxes' ); ?>
						<span data-eh="bulk-text"><?php echo esc_html( $ecohaat_bulk_near ); ?></span>
						<?php if ( $ecohaat_bulk_url ) : ?>
							<a data-eh="bulk-link" href="<?php echo esc_url( $ecohaat_bulk_url ); ?>"<?php echo $ecohaat_bulk_tel ? '' : ' target="_blank" rel="noopener"'; ?>><?php ecohaat_the_icon( $ecohaat_bulk_tel ? 'phone' : 'whatsapp' ); ?><?php esc_html_e( 'Call us', 'ecohaat' ); ?></a>
						<?php endif; ?>
					</p>
				<?php endif; ?>
			</section>

			<section class="eh-acc" data-eh="acc-details">
				<button type="button" class="eh-acc__head" aria-expanded="false" aria-controls="eh-acc-details-body">
					<span class="eh-label__num">2</span>
					<span class="eh-acc__title"><?php esc_html_e( 'Your details', 'ecohaat' ); ?></span>
					<span class="eh-acc__value" data-eh="details-value"></span>
					<span class="eh-acc__chev" aria-hidden="true"></span>
				</button>
				<div class="eh-acc__body" id="eh-acc-details-body" hidden>
					<div class="eh-row eh-row--contact">
						<div class="eh-field">
							<label for="eh-name"><?php esc_html_e( 'Your name', 'ecohaat' ); ?> <span class="eh-optional"><?php esc_html_e( '(optional)', 'ecohaat' ); ?></span></label>
							<input id="eh-name" name="name" type="text" autocomplete="name" maxlength="80" placeholder="<?php esc_attr_e( 'e.g. Rahim Uddin', 'ecohaat' ); ?>" aria-describedby="eh-name-err">
							<span class="eh-error" id="eh-name-err" data-error="name"></span>
						</div>
						<div class="eh-field">
							<label for="eh-phone"><?php esc_html_e( 'Mobile number', 'ecohaat' ); ?> <span class="eh-req" aria-hidden="true">*</span></label>
							<input id="eh-phone" name="phone" type="tel" inputmode="tel" autocomplete="tel" required maxlength="20" placeholder="01XXXXXXXXX" aria-describedby="eh-phone-err">
							<span class="eh-error" id="eh-phone-err" data-error="phone"></span>
						</div>
					</div>
					<div class="eh-field">
						<label for="eh-details"><?php esc_html_e( 'Full delivery address', 'ecohaat' ); ?> <span class="eh-req" aria-hidden="true">*</span></label>
						<textarea id="eh-details" name="details" rows="2" required maxlength="600" placeholder="<?php esc_attr_e( 'House, road, area, thana, district', 'ecohaat' ); ?>" aria-describedby="eh-details-err"></textarea>
						<span class="eh-error" id="eh-details-err" data-error="details"></span>
					</div>
					<details class="eh-more">
						<summary><?php ecohaat_the_icon( 'plus' ); ?><?php esc_html_e( 'Add suggestions or special instructions', 'ecohaat' ); ?></summary>
						<div class="eh-field">
							<label class="screen-reader-text" for="eh-suggestions"><?php esc_html_e( 'Suggestions or special instructions (optional)', 'ecohaat' ); ?></label>
							<textarea id="eh-suggestions" name="suggestions" rows="2" maxlength="600" placeholder="<?php esc_attr_e( 'Optional — e.g. call before delivery', 'ecohaat' ); ?>"></textarea>
						</div>
					</details>
					<div class="eh-hp" aria-hidden="true"><label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
				</div>
			</section>

			<div class="eh-summary" data-eh="summary" aria-live="polite">
				<dl class="eh-summary__list" data-eh="summary-list"></dl>
			</div>
			<p class="eh-nudge" data-eh="nudge" hidden></p>

			<div class="eh-cta">
				<div class="eh-cta__total">
					<span><?php esc_html_e( 'Total', 'ecohaat' ); ?></span>
					<strong data-eh="total">—</strong>
					<small><?php ecohaat_the_icon( 'check' ); ?><?php esc_html_e( 'No advance payment', 'ecohaat' ); ?></small>
				</div>
				<div class="eh-actions<?php echo ecohaat_show_add_to_cart() ? '' : ' is-single'; ?>">
					<?php if ( ecohaat_show_add_to_cart() ) : ?>
						<button type="button" class="eh-btn eh-btn--ghost" data-eh="add-to-cart">
							<?php ecohaat_the_icon( 'cart' ); ?><span><?php esc_html_e( 'Add to cart', 'ecohaat' ); ?></span>
						</button>
					<?php endif; ?>
					<button type="submit" class="eh-btn eh-btn--primary" data-eh="book">
						<span><?php echo 'checkout' === $ecohaat_mode ? esc_html__( 'Book & checkout', 'ecohaat' ) : esc_html__( 'Confirm order', 'ecohaat' ); ?></span><?php ecohaat_the_icon( 'arrow' ); ?>
					</button>
				</div>
			</div>
			<button type="button" class="eh-fillhint" id="eh-fill-hint" data-eh="fill-hint"><?php ecohaat_the_icon( 'info' ); ?><span data-eh="fill-hint-text"><?php esc_html_e( 'Add your mobile number and address to confirm the order', 'ecohaat' ); ?></span></button>
			<p class="eh-feedback" data-eh="feedback" role="status" aria-live="polite"></p>
		</form>

		<div class="eh-success" data-eh="success" hidden tabindex="-1">
			<span class="eh-success__icon"><?php ecohaat_the_icon( 'check' ); ?></span>
			<h3><?php esc_html_e( 'Order booked!', 'ecohaat' ); ?></h3>
			<p class="eh-success__meta" data-eh="success-meta"></p>
			<p data-eh="success-text"></p>
			<div class="eh-actions">
				<a class="eh-btn eh-btn--dark" data-eh="success-wa" href="#" target="_blank" rel="noopener"><?php ecohaat_the_icon( 'whatsapp' ); ?><span><?php esc_html_e( 'Confirm on WhatsApp', 'ecohaat' ); ?></span></a>
				<button type="button" class="eh-btn eh-btn--ghost" data-eh="again"><?php esc_html_e( 'Place another order', 'ecohaat' ); ?></button>
			</div>
		</div>

		<dialog class="eh-modal" data-eh="info" aria-labelledby="eh-info-title">
			<div class="eh-modal__card">
				<button type="button" class="eh-modal__close" data-eh="info-close" aria-label="<?php esc_attr_e( 'Close', 'ecohaat' ); ?>"><?php ecohaat_the_icon( 'close' ); ?></button>
				<figure class="eh-modal__media" data-eh="info-media"></figure>
				<div class="eh-modal__body">
					<p class="eh-modal__cat"><?php echo esc_html( $ecohaat_catalog[0]['name'] ); ?></p>
					<h3 class="eh-modal__title" id="eh-info-title" data-eh="info-title"></h3>
					<p class="eh-modal__price" data-eh="info-price"></p>
					<p class="eh-modal__desc" data-eh="info-desc"></p>
					<p class="eh-modal__details" data-eh="info-details"></p>
					<ul class="eh-modal__facts">
						<li><?php ecohaat_the_icon( 'check' ); ?><?php echo esc_html( ecohaat_text( 'usp_1' ) ); ?></li>
						<li><?php ecohaat_the_icon( 'check' ); ?><?php echo esc_html( ecohaat_text( 'usp_2' ) ); ?></li>
						<li><?php ecohaat_the_icon( 'check' ); ?><?php echo esc_html( ecohaat_text( 'usp_3' ) ); ?></li>
					</ul>
				</div>
			</div>
		</dialog>

		<noscript><p class="eh-panel__empty"><?php esc_html_e( 'Please enable JavaScript to order online, or call us to order by phone.', 'ecohaat' ); ?></p></noscript>
	<?php endif; ?>
</section>

<?php if ( $ecohaat_catalog ) : ?>
<div class="eh-mbar" data-eh="mbar" aria-hidden="true">
	<span class="eh-mbar__total"><small><?php esc_html_e( 'Total', 'ecohaat' ); ?></small><strong data-eh="mbar-total">—</strong></span>
	<a class="eh-btn eh-btn--primary eh-btn--sm" href="#order" tabindex="-1"><?php esc_html_e( 'Confirm order', 'ecohaat' ); ?></a>
</div>
<?php endif; ?>
