<?php
/**
 * Hero intro column: headline, description, starting price, key points,
 * image card (linked to Facebook) and the bulk-order call box.
 *
 * @package EcoHaat
 */

defined( 'ABSPATH' ) || exit;

$ecohaat_from    = function_exists( 'WC' ) ? ecohaat_catalog_from_price() : null;
$ecohaat_contact = ecohaat_contact();
$ecohaat_usps    = array_filter( array( ecohaat_text( 'usp_1' ), ecohaat_text( 'usp_2' ), ecohaat_text( 'usp_3' ) ) );
$ecohaat_rating  = trim( (string) ecohaat_opt( 'rating', '4.9' ) );
$ecohaat_socials = ecohaat_social_links();
$ecohaat_img_id  = absint( ecohaat_opt( 'story_image', 0 ) );
?>
<div class="eh-intro">
	<div class="eh-intro__main">
		<p class="eh-eyebrow"><span class="eh-eyebrow__dot" aria-hidden="true"></span><?php echo esc_html( ecohaat_text( 'eyebrow' ) ); ?></p>
		<h1 id="eh-hero-title" class="eh-title"><?php echo esc_html( ecohaat_text( 'headline' ) ); ?></h1>
		<p class="eh-lead"><?php echo esc_html( ecohaat_text( 'description' ) ); ?></p>

		<?php if ( $ecohaat_from ) : ?>
			<p class="eh-from">
				<?php ecohaat_the_icon( 'tag' ); ?>
				<span><?php echo esc_html( ecohaat_text( 'price_label' ) ); ?></span>
				<strong><?php echo esc_html( ecohaat_format_price( $ecohaat_from['price'] ) ); ?></strong>
				<span>/ <?php echo esc_html( $ecohaat_from['label'] ); ?></span>
				<?php if ( ecohaat_text( 'price_tag' ) ) : ?>
					<span class="eh-from__tag"><?php ecohaat_the_icon( 'shield' ); ?><?php echo esc_html( ecohaat_text( 'price_tag' ) ); ?></span>
				<?php endif; ?>
			</p>
		<?php endif; ?>

		<?php if ( $ecohaat_usps ) : ?>
			<ul class="eh-usps">
				<?php foreach ( $ecohaat_usps as $ecohaat_usp ) : ?>
					<li><?php ecohaat_the_icon( 'check' ); ?><?php echo esc_html( $ecohaat_usp ); ?></li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>
	</div>

	<div class="eh-intro__aside">
		<figure class="eh-story">
			<?php
			if ( $ecohaat_img_id ) {
				echo wp_get_attachment_image( $ecohaat_img_id, 'medium_large', false, array( 'class' => 'eh-story__img', 'loading' => 'lazy', 'sizes' => '(max-width: 640px) 100vw, 480px' ) );
			} else {
				printf( '<img class="eh-story__img" src="%s" width="640" height="400" alt="" loading="lazy">', esc_url( ECOHAAT_URI . '/assets/img/story-placeholder.svg' ) );
			}
			?>
			<figcaption class="eh-story__cap">
				<span><?php echo esc_html( ecohaat_text( 'story_caption' ) ); ?></span>
				<?php if ( $ecohaat_contact['facebook'] ) : ?>
					<a class="eh-story__link" href="<?php echo esc_url( $ecohaat_contact['facebook'] ); ?>" target="_blank" rel="noopener">
						<?php ecohaat_the_icon( 'facebook' ); ?><?php echo esc_html( ecohaat_text( 'story_link' ) ); ?> <span aria-hidden="true">→</span>
					</a>
				<?php endif; ?>
			</figcaption>
		</figure>

		<?php if ( $ecohaat_socials || $ecohaat_rating ) : ?>
			<div class="eh-social">
				<?php if ( $ecohaat_rating ) : ?>
					<p class="eh-rating">
						<span class="eh-rating__stars" aria-hidden="true"><?php for ( $ecohaat_s = 0; $ecohaat_s < 5; $ecohaat_s++ ) { ecohaat_the_icon( 'star' ); } ?></span>
						<strong><?php echo esc_html( ecohaat_digits( $ecohaat_rating ) ); ?></strong>
						<span><?php echo esc_html( ecohaat_text( 'rating_label' ) ); ?></span>
					</p>
				<?php endif; ?>
				<?php if ( $ecohaat_socials ) : ?>
					<ul class="eh-social__list" aria-label="<?php esc_attr_e( 'Follow us', 'ecohaat' ); ?>">
						<?php foreach ( $ecohaat_socials as $ecohaat_icon => $ecohaat_link ) : ?>
							<li><a class="eh-social__link eh-social__link--<?php echo esc_attr( $ecohaat_icon ); ?>" href="<?php echo esc_url( $ecohaat_link['url'] ); ?>" target="_blank" rel="noopener" aria-label="<?php echo esc_attr( $ecohaat_link['label'] ); ?>"><?php ecohaat_the_icon( $ecohaat_icon ); ?></a></li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>
			</div>
		<?php endif; ?>

		<aside class="eh-bulk" aria-label="<?php esc_attr_e( 'Bulk orders', 'ecohaat' ); ?>">
			<span class="eh-bulk__icon"><?php ecohaat_the_icon( 'boxes' ); ?></span>
			<div class="eh-bulk__text">
				<strong><?php echo esc_html( ecohaat_text( 'bulk_title' ) ); ?></strong>
				<?php if ( $ecohaat_contact['phone'] ) : ?>
					<span class="eh-bulk__phone">
						<span><?php echo esc_html( ecohaat_digits( $ecohaat_contact['phone'] ) ); ?></span>
						<button type="button" class="eh-copy" data-eh="copy" data-copy="<?php echo esc_attr( $ecohaat_contact['phone'] ); ?>" data-done="<?php esc_attr_e( 'Copied', 'ecohaat' ); ?>" aria-label="<?php esc_attr_e( 'Copy number', 'ecohaat' ); ?>">
							<?php ecohaat_the_icon( 'copy' ); ?><span><?php esc_html_e( 'Copy', 'ecohaat' ); ?></span>
						</button>
					</span>
				<?php else : ?>
					<span><?php echo esc_html( ecohaat_text( 'bulk_text' ) ); ?></span>
				<?php endif; ?>
			</div>
			<?php if ( $ecohaat_contact['phone_href'] ) : ?>
				<a class="eh-btn eh-btn--dark eh-btn--sm" href="<?php echo esc_url( $ecohaat_contact['phone_href'] ); ?>">
					<?php ecohaat_the_icon( 'phone' ); ?><span><?php esc_html_e( 'Call us', 'ecohaat' ); ?></span>
				</a>
			<?php endif; ?>
		</aside>
	</div>
</div>
