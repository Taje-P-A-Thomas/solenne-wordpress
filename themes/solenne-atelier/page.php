<?php
/**
 * Page template.
 *
 * @package Solenne_Atelier
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();
?>
<main id="content-main" class="sa-main">
	<?php
	while ( have_posts() ) :
		the_post();
		?>
		<article <?php post_class( 'sa-page-article' ); ?>>
			<div class="entry-content">
		<?php
		the_content();
		wp_link_pages(
			array(
				'before' => '<div class="sa-container page-links">' . esc_html__( 'Pages:', 'solenne-atelier' ),
				'after'  => '</div>',
			)
		);
		?>
			</div>
		</article>
		<?php
		if ( comments_open() || get_comments_number() ) {
			echo '<div class="sa-container">';
			comments_template();
			echo '</div>';
		}
	endwhile;
	?>
</main>
<?php
get_footer();
