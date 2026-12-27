<?php
/**
 * Single post template.
 *
 * @package Solenne_Atelier
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();
?>
<main id="content-main" class="sa-main">
	<div class="sa-container">
		<?php
		while ( have_posts() ) :
			the_post();
			?>
			<article <?php post_class( 'sa-single-article' ); ?>>
				<header class="entry-header">
			<?php the_title( '<h1 class="entry-title">', '</h1>' ); ?>
					<div class="entry-meta">
			<?php echo esc_html( get_the_date() ); ?>
			<?php
			if ( has_category() ) {
				echo ' &middot; ';
				the_category( ', ' );
			}
			?>
					</div>
				</header>

			<?php if ( has_post_thumbnail() ) : ?>
					<figure class="sa-single-thumb alignwide"><?php the_post_thumbnail( 'large' ); ?></figure>
			<?php endif; ?>

				<div class="entry-content">
			<?php
			the_content();
			wp_link_pages(
				array(
					'before' => '<div class="page-links">' . esc_html__( 'Pages:', 'solenne-atelier' ),
					'after'  => '</div>',
				)
			);
			?>
				</div>

				<footer class="entry-footer">
			<?php the_tags( '<span class="sa-tags">', ', ', '</span>' ); ?>
				</footer>
			</article>

			<?php
			if ( comments_open() || get_comments_number() ) {
				comments_template();
			}
		endwhile;
		?>
	</div>
</main>
<?php
get_footer();
