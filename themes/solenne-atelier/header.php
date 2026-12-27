<?php
/**
 * Header template.
 *
 * @package Solenne_Atelier
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<link rel="profile" href="https://gmpg.org/xfn/11">
	<?php wp_head(); ?>
</head>

<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip-link screen-reader-text" href="#content"><?php esc_html_e( 'Skip to content', 'solenne-atelier' ); ?></a>

<div id="page">
	<header class="sa-header" role="banner">
		<div class="sa-container sa-header-inner">
			<div class="sa-brand">
				<a class="sa-brand-link" href="<?php echo esc_url( home_url( '/' ) ); ?>" rel="home">
					<span class="sa-mark" aria-hidden="true">
						<svg width="46" height="46" viewBox="0 0 46 46" role="img" focusable="false">
							<rect width="46" height="46" rx="13" fill="var(--pw-navy, #301934)"></rect>
							<text x="23" y="33" text-anchor="middle" font-family="Fraunces, Georgia, serif" font-size="30" font-weight="600" fill="var(--pw-orange, #D4AF37)">S</text>
						</svg>
					</span>
					<span class="site-title"><?php bloginfo( 'name' ); ?></span>
				</a>
			</div>

			<button class="sa-menu-toggle" aria-controls="sa-primary-nav" aria-expanded="false">
				<span class="screen-reader-text"><?php esc_html_e( 'Menu', 'solenne-atelier' ); ?></span>
				<span aria-hidden="true"></span>
			</button>

			<nav id="sa-primary-nav" class="sa-nav" role="navigation" aria-label="<?php esc_attr_e( 'Primary', 'solenne-atelier' ); ?>">
				<?php
				wp_nav_menu(
					array(
						'theme_location' => 'primary',
						'container'      => false,
						'menu_class'     => 'sa-menu',
						'fallback_cb'    => 'solenne_atelier_primary_menu_fallback',
						'depth'          => 2,
					)
				);
				?>
			</nav>

			<?php if ( class_exists( 'WooCommerce' ) ) : ?>
				<div class="sa-header-cta">
					<a class="btn" href="<?php echo esc_url( wc_get_cart_url() ); ?>"><?php esc_html_e( 'Cart', 'solenne-atelier' ); ?></a>
				</div>
			<?php endif; ?>
		</div>
	</header>

	<div id="content">
