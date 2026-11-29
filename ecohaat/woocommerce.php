<?php
/**
 * WooCommerce archive / single product wrapper.
 *
 * @package EcoHaat
 */

defined( 'ABSPATH' ) || exit;

get_header();
echo '<div class="eh-container eh-page">';
woocommerce_content();
echo '</div>';
get_footer();
