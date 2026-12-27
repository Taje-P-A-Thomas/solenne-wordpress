<?php
/**
 * 404 template.
 *
 * @package Solenne_Atelier
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();
?>
<main id="content-main" class="sa-main">
	<div class="sa-container sa-read" style="text-align:center;padding-block:40px;">
		<span class="sa-eyebrow"><?php esc_html_e( 'Error 404', 'solenne-atelier' ); ?></span>
		<h1><?php esc_html_e( 'This page has wandered off.', 'solenne-atelier' ); ?></h1>
		<p><?php esc_html_e( 'The page you were looking for is not here. Try a search or head back home.', 'solenne-atelier' ); ?></p>
		<?php get_search_form(); ?>
		<p style="margin-top:1.4em;"><a class="btn" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Back to home', 'solenne-atelier' ); ?></a></p>
	</div>
</main>
<?php
get_footer();
