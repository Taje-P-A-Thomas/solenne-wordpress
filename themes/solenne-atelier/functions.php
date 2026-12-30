<?php
/**
 * Solenne Atelier functions and definitions.
 *
 * A bespoke theme base for Solenne Ardeva. Standards-compliant so every
 * plugin (WooCommerce, The Events Calendar, GiveWP, GenerateBlocks, etc.)
 * keeps working: it fires wp_head()/wp_footer(), renders the_content(),
 * registers menus and widget areas, and adds full WooCommerce support.
 *
 * @package Solenne_Atelier
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'SOLENNE_ATELIER_VERSION', '1.0.3' );

if ( ! function_exists( 'solenne_atelier_setup' ) ) :
	function solenne_atelier_setup() {
		load_theme_textdomain( 'solenne-atelier', get_template_directory() . '/languages' );

		add_theme_support( 'automatic-feed-links' );
		add_theme_support( 'title-tag' );
		add_theme_support( 'post-thumbnails' );
		add_theme_support(
			'custom-logo',
			array(
				'height'      => 120,
				'width'       => 360,
				'flex-height' => true,
				'flex-width'  => true,
			)
		);
		add_theme_support(
			'html5',
			array(
				'search-form',
				'comment-form',
				'comment-list',
				'gallery',
				'caption',
				'style',
				'script',
				'navigation-widgets',
			)
		);
		add_theme_support( 'customize-selective-refresh-widgets' );

		// Block editor niceties.
		add_theme_support( 'align-wide' );
		add_theme_support( 'responsive-embeds' );
		add_theme_support( 'wp-block-styles' );

		// WooCommerce.
		add_theme_support( 'woocommerce' );
		add_theme_support( 'wc-product-gallery-zoom' );
		add_theme_support( 'wc-product-gallery-lightbox' );
		add_theme_support( 'wc-product-gallery-slider' );

		register_nav_menus(
			array(
				'primary' => __( 'Primary Menu', 'solenne-atelier' ),
				'footer'  => __( 'Footer Menu', 'solenne-atelier' ),
			)
		);

		add_editor_style( 'style.css' );
	}
endif;
add_action( 'after_setup_theme', 'solenne_atelier_setup' );

function solenne_atelier_content_width() {
	$GLOBALS['content_width'] = apply_filters( 'solenne_atelier_content_width', 1180 );
}
add_action( 'after_setup_theme', 'solenne_atelier_content_width', 0 );

/**
 * Widget areas.
 */
function solenne_atelier_widgets_init() {
	register_sidebar(
		array(
			'name'          => __( 'Sidebar', 'solenne-atelier' ),
			'id'            => 'sidebar-1',
			'description'   => __( 'Blog sidebar.', 'solenne-atelier' ),
			'before_widget' => '<section id="%1$s" class="widget %2$s">',
			'after_widget'  => '</section>',
			'before_title'  => '<h3 class="widget-title">',
			'after_title'   => '</h3>',
		)
	);
	for ( $i = 1; $i <= 3; $i++ ) {
		register_sidebar(
			array(
				/* translators: %d: footer column number. */
				'name'          => sprintf( __( 'Footer %d', 'solenne-atelier' ), $i ),
				'id'            => 'footer-' . $i,
				'description'   => __( 'Footer widget column.', 'solenne-atelier' ),
				'before_widget' => '<section id="%1$s" class="widget %2$s">',
				'after_widget'  => '</section>',
				'before_title'  => '<h3 class="widget-title">',
				'after_title'   => '</h3>',
			)
		);
	}
}
add_action( 'widgets_init', 'solenne_atelier_widgets_init' );

/**
 * Enqueue styles and scripts.
 */
function solenne_atelier_assets() {
	// Google Fonts: Fraunces (display) + Jost (body).
	// phpcs:disable WordPress.WP.EnqueuedResourceParameters.MissingVersion -- Google Fonts URLs carry no version; adding ?ver would only defeat caching.
	wp_enqueue_style(
		'solenne-atelier-fonts',
		'https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,400;9..144,500;9..144,600;9..144,700&family=Jost:wght@400;500;600;700&display=swap',
		array(),
		null
	);
	// phpcs:enable WordPress.WP.EnqueuedResourceParameters.MissingVersion
	wp_enqueue_style( 'solenne-atelier-style', get_stylesheet_uri(), array(), SOLENNE_ATELIER_VERSION );

	wp_enqueue_script(
		'solenne-atelier-nav',
		get_template_directory_uri() . '/assets/navigation.js',
		array(),
		SOLENNE_ATELIER_VERSION,
		true
	);

	if ( is_singular() && comments_open() && get_option( 'thread_comments' ) ) {
		wp_enqueue_script( 'comment-reply' );
	}
}
add_action( 'wp_enqueue_scripts', 'solenne_atelier_assets' );

/**
 * WooCommerce: swap the default content wrappers for the theme's container
 * so shop/cart/checkout sit inside the site layout.
 */
remove_action( 'woocommerce_before_main_content', 'woocommerce_output_content_wrapper', 10 );
remove_action( 'woocommerce_after_main_content', 'woocommerce_output_content_wrapper_end', 10 );

function solenne_atelier_wc_wrapper_start() {
	echo '<div class="sa-main"><div class="sa-container"><main id="main" class="site-main sa-woocommerce">';
}
add_action( 'woocommerce_before_main_content', 'solenne_atelier_wc_wrapper_start', 10 );

function solenne_atelier_wc_wrapper_end() {
	echo '</main></div></div>';
}
add_action( 'woocommerce_after_main_content', 'solenne_atelier_wc_wrapper_end', 10 );

/**
 * Fallback menu when no primary menu is assigned.
 */
function solenne_atelier_primary_menu_fallback() {
	echo '<ul><li><a href="' . esc_url( home_url( '/' ) ) . '">' . esc_html__( 'Home', 'solenne-atelier' ) . '</a></li></ul>';
}

/**
 * Body classes keyed to template so CSS can target pages vs posts.
 */
function solenne_atelier_body_classes( $classes ) {
	if ( is_front_page() ) {
		$classes[] = 'sa-front';
	}
	if ( is_page() ) {
		$classes[] = 'sa-page';
	}
	if ( is_singular( 'post' ) ) {
		$classes[] = 'sa-single';
	}
	if ( is_archive() || is_home() || is_search() ) {
		$classes[] = 'sa-archive';
	}
	return $classes;
}
add_filter( 'body_class', 'solenne_atelier_body_classes' );
