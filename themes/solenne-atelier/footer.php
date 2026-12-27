<?php
/**
 * Footer template.
 *
 * @package Solenne_Atelier
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
	</div><!-- #content -->

	<footer class="sa-footer" role="contentinfo">
		<div class="sa-container sa-footer-top">
			<div class="sa-footer-about">
				<div class="sa-brand">
					<p class="site-title"><a href="<?php echo esc_url( home_url( '/' ) ); ?>" rel="home"><?php bloginfo( 'name' ); ?></a></p>
				</div>
				<?php $solenne_atelier_tagline = get_bloginfo( 'description', 'display' ); ?>
				<?php if ( $solenne_atelier_tagline ) : ?>
					<p><?php echo esc_html( $solenne_atelier_tagline ); ?></p>
				<?php endif; ?>
				<?php
				if ( is_active_sidebar( 'footer-1' ) ) {
					dynamic_sidebar( 'footer-1' );
				}
				?>
			</div>

			<div class="sa-footer-col">
				<h3 class="widget-title"><?php esc_html_e( 'Explore', 'solenne-atelier' ); ?></h3>
				<?php
				if ( has_nav_menu( 'footer' ) ) {
					wp_nav_menu(
						array(
							'theme_location' => 'footer',
							'container'      => false,
							'menu_class'     => 'sa-footer-menu',
							'depth'          => 1,
						)
					);
				} elseif ( is_active_sidebar( 'footer-2' ) ) {
					dynamic_sidebar( 'footer-2' );
				}
				?>
			</div>

			<div class="sa-footer-col">
				<?php
				if ( is_active_sidebar( 'footer-2' ) && has_nav_menu( 'footer' ) ) {
					dynamic_sidebar( 'footer-2' );
				}
				?>
			</div>

			<div class="sa-footer-col">
				<?php
				if ( is_active_sidebar( 'footer-3' ) ) {
					dynamic_sidebar( 'footer-3' );
				}
				?>
			</div>
		</div>

		<div class="sa-footer-bottom sa-container">
			<span>&copy; <?php echo esc_html( date_i18n( 'Y' ) ); ?> <?php bloginfo( 'name' ); ?>. <?php esc_html_e( 'All rights reserved.', 'solenne-atelier' ); ?></span>
			<span><?php esc_html_e( 'Crafted with care.', 'solenne-atelier' ); ?></span>
		</div>
	</footer>
</div><!-- #page -->

<?php wp_footer(); ?>
</body>
</html>
