<?php
/**
 * Fallback template (cart, checkout, account and other pages).
 *
 * @package EcoHaat
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<div class="eh-container eh-page">
	<?php
	while ( have_posts() ) :
		the_post();
		?>
		<article <?php post_class( 'eh-page__article' ); ?>>
			<?php if ( ! is_front_page() ) : ?>
				<h1 class="eh-page__title"><?php the_title(); ?></h1>
			<?php endif; ?>
			<div class="eh-page__content"><?php the_content(); ?></div>
		</article>
		<?php
	endwhile;
	if ( ! have_posts() ) {
		echo '<p>' . esc_html__( 'Nothing found.', 'ecohaat' ) . '</p>';
	}
	?>
</div>
<?php
get_footer();
