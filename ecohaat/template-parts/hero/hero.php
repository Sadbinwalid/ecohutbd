<?php
/**
 * Hero: brand & product introduction (left) + ordering panel (right).
 *
 * @package EcoHaat
 */

defined( 'ABSPATH' ) || exit;
?>
<section class="eh-hero" aria-labelledby="eh-hero-title">
	<div class="eh-container eh-hero__grid">
		<?php get_template_part( 'template-parts/hero/intro' ); ?>
		<?php get_template_part( 'template-parts/hero/order-panel' ); ?>
	</div>
</section>
