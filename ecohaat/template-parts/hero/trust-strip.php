<?php
/**
 * Trust / USP strip beneath the hero.
 *
 * @package EcoHaat
 */

defined( 'ABSPATH' ) || exit;

$ecohaat_trust_icons = apply_filters( 'ecohaat_trust_icons', array( 1 => 'shield', 2 => 'tag', 3 => 'truck', 4 => 'boxes' ) );
?>
<section class="eh-trust" aria-label="<?php esc_attr_e( 'Why shop with us', 'ecohaat' ); ?>">
	<ul class="eh-container eh-trust__list">
		<?php
		foreach ( $ecohaat_trust_icons as $ecohaat_i => $ecohaat_icon ) :
			$ecohaat_title = ecohaat_text( 'trust_' . $ecohaat_i . '_title' );
			if ( '' === $ecohaat_title ) {
				continue;
			}
			?>
			<li class="eh-trust__item">
				<span class="eh-trust__icon"><?php ecohaat_the_icon( $ecohaat_icon ); ?></span>
				<span class="eh-trust__text">
					<strong><?php echo esc_html( $ecohaat_title ); ?></strong>
					<span><?php echo esc_html( ecohaat_text( 'trust_' . $ecohaat_i . '_text' ) ); ?></span>
				</span>
			</li>
		<?php endforeach; ?>
	</ul>
</section>
