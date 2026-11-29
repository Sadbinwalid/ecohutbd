<?php
/**
 * Front page: hero ordering experience + trust strip.
 *
 * @package EcoHaat
 */

defined( 'ABSPATH' ) || exit;

get_header();
get_template_part( 'template-parts/hero/hero' );
get_template_part( 'template-parts/hero/trust-strip' );
get_footer();
