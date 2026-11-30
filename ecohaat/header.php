<?php
/**
 * Utility bar (tagline) + header: logo, location, language switch, phone, WhatsApp, primary CTA.
 *
 * @package EcoHaat
 */

defined( 'ABSPATH' ) || exit;
?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="eh-skip" href="#main"><?php esc_html_e( 'Skip to content', 'ecohaat' ); ?></a>
<?php $ecohaat_c = ecohaat_contact(); ?>
<?php if ( ecohaat_opt( 'show_utility', true ) && ecohaat_text( 'tagline' ) ) : ?>
	<div class="eh-utility">
		<ul class="eh-container eh-utility__inner">
			<li class="eh-utility__tagline"><?php ecohaat_the_icon( 'leaf' ); ?><span><?php echo esc_html( ecohaat_text( 'tagline' ) ); ?></span></li>
		</ul>
	</div>
<?php endif; ?>
<header class="eh-header">
	<div class="eh-container eh-header__inner">
		<div class="eh-brand">
			<?php ecohaat_the_logo(); ?>
			<?php if ( $ecohaat_c['location'] ) : ?>
				<span class="eh-brand__loc"><?php ecohaat_the_icon( 'pin' ); ?><span><?php echo esc_html( $ecohaat_c['location'] ); ?></span></span>
			<?php endif; ?>
		</div>
		<div class="eh-header__actions">
			<?php $ecohaat_langs = ecohaat_language_links(); ?>
			<?php if ( count( $ecohaat_langs ) > 1 ) : ?>
				<nav class="eh-lang" aria-label="<?php esc_attr_e( 'Language', 'ecohaat' ); ?>">
					<?php foreach ( $ecohaat_langs as $ecohaat_lang ) : ?>
						<a href="<?php echo esc_url( $ecohaat_lang['url'] ); ?>" hreflang="<?php echo esc_attr( $ecohaat_lang['slug'] ); ?>" lang="<?php echo esc_attr( $ecohaat_lang['slug'] ); ?>" title="<?php echo esc_attr( $ecohaat_lang['name'] ); ?>" <?php echo $ecohaat_lang['current'] ? 'aria-current="true"' : ''; ?>><?php echo esc_html( $ecohaat_lang['label'] ); ?></a>
					<?php endforeach; ?>
				</nav>
			<?php endif; ?>
			<?php if ( $ecohaat_c['phone_href'] ) : ?>
				<a class="eh-btn eh-btn--ghost eh-btn--sm eh-hbtn eh-hbtn--call" href="<?php echo esc_url( $ecohaat_c['phone_href'] ); ?>" aria-label="<?php echo esc_attr( __( 'Call', 'ecohaat' ) . ' ' . $ecohaat_c['phone'] ); ?>">
					<?php ecohaat_the_icon( 'phone' ); ?><span><?php echo esc_html( ecohaat_digits( $ecohaat_c['phone'] ) ); ?></span>
				</a>
			<?php endif; ?>
			<?php if ( $ecohaat_c['whatsapp_url'] ) : ?>
				<a class="eh-btn eh-btn--wa eh-btn--sm eh-hbtn eh-hbtn--icon" href="<?php echo esc_url( $ecohaat_c['whatsapp_url'] ); ?>" target="_blank" rel="noopener" aria-label="WhatsApp">
					<?php ecohaat_the_icon( 'whatsapp' ); ?>
				</a>
			<?php endif; ?>
			<a class="eh-btn eh-btn--primary eh-btn--sm eh-hbtn--order" href="<?php echo esc_url( is_front_page() ? '#order' : home_url( '/#order' ) ); ?>">
				<span><?php echo esc_html( ecohaat_text( 'header_cta' ) ); ?></span>
			</a>
		</div>
	</div>
</header>
<main id="main" class="eh-main">
