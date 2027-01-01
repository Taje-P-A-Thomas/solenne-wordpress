<?php
/**
 * Plugin Name: Solenne Ardeva enhancements
 * Description: Concept products for the shop, a lighter page load, a search description and a concept-site label. Upcoming events, J$ prices without cents and a "Built by" credit. Built by Taje Thomas.
 * Version: 2.0.0
 * Author: Taje Thomas
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
defined( 'TAJE_SITE_DESC' ) || define( 'TAJE_SITE_DESC', 'Solenne Ardeva: home-style Jamaican plates to order, cooking classes, beauty and modelling bookings, and the Big Hearts Youth charity. A concept site. Designed and Developed by Tajé Pierre André Thomas.' );
defined( 'TAJE_SITE_IMG' ) || define( 'TAJE_SITE_IMG', '/wp-content/uploads/sa-photos/kitchen-hero.jpg' );

/* ---- One-time shop clean-up: swap the placeholder product for real concept products ---- */
add_action(
	'init',
	function () {
		if ( get_option( 'taje_sa_shop_v1' ) || ! class_exists( 'WC_Product_Simple' ) ) {
			return;
		}
		if ( ! add_option( 'taje_sa_shop_v1', 'running', '', 'no' ) ) {
			return;
		}
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';
		$dir   = __DIR__ . '/solenne-assets/';
		$img   = function ( $file, $title ) use ( $dir ) {
			if ( ! file_exists( $dir . $file ) ) {
				return 0;
			}
			$tmp = wp_tempnam( $file );
			copy( $dir . $file, $tmp );
			$id = media_handle_sideload(
				array(
					'name'     => $file,
					'tmp_name' => $tmp,
				),
				0,
				$title
			);
			return is_wp_error( $id ) ? 0 : (int) $id;
		};
		$items = array(
			array(
				197,
				'Big Hearts Youth Wristband',
				'big-hearts-youth-wristband',
				1500,
				'sa-wristband.jpg',
				'SA-BH-01',
				'A soft silicone wristband in Solenne purple and gold. Every band sold goes to Big Hearts Youth, the after-school programme Solenne supports.',
				'<p>Wear it to class, to the kitchen or out with friends. The band is one size, stretches to fit most wrists and is printed with the Big Hearts Youth name and heart.</p><ul><li>Soft, stretchy silicone</li><li>One size fits most adults and teens</li><li>All proceeds go to Big Hearts Youth</li></ul>',
			),
			array(
				0,
				"Solenne's Kitchen Apron",
				'solennes-kitchen-apron',
				4500,
				'sa-apron.jpg',
				'SA-AP-01',
				'The same deep-purple apron Solenne wears in her cooking classes, with the gold S monogram and a front pocket.',
				'<p>Heavy cotton with adjustable gold straps, so it fits whether you are stirring a pot of curry goat or icing a cake.</p><ul><li>Heavy cotton twill</li><li>Adjustable neck strap and long waist ties</li><li>Front pocket for a phone or recipe card</li></ul>',
			),
			array(
				0,
				'Island Spice Rub Trio',
				'island-spice-rub-trio',
				3200,
				'sa-spice-trio.jpg',
				'SA-SP-03',
				'Three of the dry rubs from Solenne\'s Kitchen: jerk, curry and pimento, each in a 90 g shaker jar.',
				'<p>Rub them on chicken, fish or roasted vegetables. Each jar has the blend Solenne uses for the plates on her menu.</p><ul><li>Jerk: scotch bonnet, pimento and thyme</li><li>Curry: island curry blend with turmeric</li><li>Pimento: allspice, black pepper and garlic</li></ul>',
			),
		);
		$log   = array();
		foreach ( $items as $it ) {
			list($id, $name, $slug, $price, $file, $sku, $short, $desc) = $it;
			$p = ( $id && get_post_type( $id ) === 'product' ) ? wc_get_product( $id ) : new WC_Product_Simple();
			if ( ! $p ) {
				$p = new WC_Product_Simple();
			}
			$p->set_name( $name );
			$p->set_slug( $slug );
			$p->set_status( 'publish' );
			$p->set_regular_price( (string) $price );
			$p->set_sale_price( '' );
			$p->set_short_description( $short );
			$p->set_description( $desc );
			$p->set_stock_status( 'instock' );
			$p->set_catalog_visibility( 'visible' );
			if ( ! wc_get_product_id_by_sku( $sku ) || wc_get_product_id_by_sku( $sku ) === $p->get_id() ) {
				$p->set_sku( $sku );
			}
			$att = $img( $file, $name );
			if ( $att ) {
				$p->set_image_id( $att );
			}
			$log[] = $name . ':' . $p->save() . ( $att ? '+img' : '' );
		}
		// The shop page title was a leftover ("ShopBand$").
		$shop = (int) get_option( 'woocommerce_shop_page_id' );
		if ( $shop && get_the_title( $shop ) !== 'Shop' ) {
			wp_update_post(
				array(
					'ID'         => $shop,
					'post_title' => 'Shop',
				)
			);
		}
		update_option( 'taje_sa_shop_v1', implode( ' | ', $log ), false );
	},
	30
);

/* ---- Lighter page load: only load shop, donation and events code where it is used ---- */
add_action(
	'wp_enqueue_scripts',
	function () {
		if ( is_admin() ) {
			return;
		}
		$is_shop   = function_exists( 'is_woocommerce' ) && ( is_woocommerce() || is_cart() || is_checkout() || is_account_page() );
		$content   = is_singular() ? (string) get_post_field( 'post_content', get_queried_object_id() ) : '';
		$is_give   = is_singular( 'give_forms' ) || stripos( $content, 'give' ) !== false;
		$is_events = ( function_exists( 'tribe_is_event_query' ) && tribe_is_event_query() ) || stripos( $content, 'tribe' ) !== false || stripos( $content, 'event' ) !== false;
		$is_slider = stripos( $content, 'smartslider' ) !== false || stripos( $content, 'smart-slider' ) !== false;
		$rules     = array();
		if ( ! $is_shop ) {
			$rules[] = '/plugins/woocommerce/';
			$rules[] = '/plugins/woocommerce-currency-switcher/';
			$rules[] = '/plugins/woocommerce-products-filter/';
		}
		if ( ! $is_give ) {
			$rules[] = '/plugins/give/';
		}
		if ( ! $is_events ) {
			$rules[] = '/plugins/the-events-calendar/';
			$rules[] = '/plugins/event-tickets/';
		}
		if ( ! $is_slider ) {
			$rules[] = '/plugins/smart-slider-3/';
		}
		if ( ! $rules ) {
			return;
		}
		foreach ( array( wp_scripts(), wp_styles() ) as $reg ) {
			foreach ( (array) $reg->queue as $h ) {
				$src = isset( $reg->registered[ $h ] ) ? (string) $reg->registered[ $h ]->src : '';
				foreach ( $rules as $r ) {
					if ( $src && strpos( $src, $r ) !== false ) {
						$reg instanceof WP_Scripts ? wp_dequeue_script( $h ) : wp_dequeue_style( $h );
						break;
					}
				}
			}
		}
		if ( ! $is_shop ) {
			wp_dequeue_script( 'wc-cart-fragments' );
			wp_dequeue_style( 'wc-blocks-style' );
		}
	},
	9999
);

// Load the first big image straight away and connect to the font host early.
add_action(
	'wp_head',
	function () {
		echo '<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>' . "\n";
		$fc = (string) get_post_field( 'post_content', (int) get_option( 'page_on_front' ) );
		if ( is_front_page() && strpos( $fc, 'kitchen-hero' ) !== false ) {
			echo '<link rel="preload" as="image" href="' . esc_url( home_url( TAJE_SITE_IMG ) ) . '" fetchpriority="high">' . "\n";
		}
	},
	2
);
add_filter(
	'wp_get_attachment_image_attributes',
	function ( $a ) {
		static $n = 0;
		if ( is_admin() ) {
			return $a;
		}
		if ( $n++ === 0 ) {
			$a['fetchpriority'] = 'high';
			unset( $a['loading'] );
		} elseif ( empty( $a['loading'] ) ) {
			$a['loading'] = 'lazy';
		}
		return $a;
	}
);
add_filter( 'wp_lazy_loading_enabled', '__return_true' );

/* ---- Shared portfolio extras: search description + concept label ---- */
if ( ! function_exists( 'taje_polish_meta' ) ) {
	function taje_polish_desc() {
		$d = TAJE_SITE_DESC;
		if ( is_singular() && ! is_front_page() ) {
			$p = get_queried_object();
			$t = '';
			if ( $p && ! empty( $p->post_excerpt ) ) {
				$t = $p->post_excerpt;
			} elseif ( $p && ! empty( $p->post_content ) ) {
				$t = $p->post_content;
			}
			$t = trim( preg_replace( '/\s+/', ' ', wp_strip_all_tags( strip_shortcodes( $t ) ) ) );
			if ( strlen( $t ) > 60 ) {
				$d = wp_html_excerpt( $t, 155, '…' );
			}
		}
		return $d;
	}
	function taje_polish_meta() {
		if ( is_admin() ) {
			return;
		}
		$d     = esc_attr( taje_polish_desc() );
		$title = esc_attr( wp_get_document_title() );
		echo "\n" . '<meta name="description" content="' . esc_attr( $d ) . '">' . "\n";
		echo '<meta property="og:title" content="' . esc_attr( $title ) . '">' . "\n" . '<meta property="og:description" content="' . esc_attr( $d ) . '">' . "\n";
		echo '<meta property="og:type" content="website">' . "\n" . '<meta property="og:site_name" content="' . esc_attr( get_bloginfo( 'name' ) ) . "\">\n";
		if ( TAJE_SITE_IMG ) {
			echo '<meta property="og:image" content="' . esc_url( home_url( TAJE_SITE_IMG ) ) . "\">\n<meta name=\"twitter:card\" content=\"summary_large_image\">\n";
		}
	}
	add_action( 'wp_head', 'taje_polish_meta', 1 );

	function taje_polish_label() {
		if ( is_admin() ) {
			return;
		}
		echo '<div class="taje-concept-note" role="note"><span>Concept site</span> Designed and Developed by Tajé Pierre André Thomas as a portfolio piece. Names, prices and orders are samples; nothing here is a real business or takes real payments.</div>';
		echo '<style>.taje-concept-note{background:#14141a;color:#ececf1;font:500 13px/1.5 system-ui,-apple-system,"Segoe UI",sans-serif;text-align:center;padding:12px 16px;margin:0}.taje-concept-note span{display:inline-block;background:#ececf1;color:#14141a;font-weight:700;letter-spacing:.04em;text-transform:uppercase;font-size:11px;padding:2px 8px;border-radius:999px;margin-right:6px}</style>';
		// Dropdown parents that link to "#": point them at their first sub-page so tapping them goes somewhere.
		echo '<script>document.querySelectorAll(\'li.menu-item-has-children > a[href="#"]\').forEach(function(a){var s=a.parentNode.querySelector(".sub-menu a[href]:not([href=\\"#\\"])");if(s){a.setAttribute("href",s.getAttribute("href"));}});</script>';
	}
	add_action( 'wp_footer', 'taje_polish_label', 99 );

	// Status of the one-time clean-ups (counts only), for checking the changes went through.
	add_action(
		'template_redirect',
		function () {
			if ( ! isset( $_GET['taje_polish_report'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only query value used for display; nothing is saved.
				return;
			}
			global $wpdb;
			$rows = $wpdb->get_results( "SELECT option_name, option_value FROM {$wpdb->options} WHERE option_name LIKE 'taje\\_%\\_v1'", ARRAY_A );
			wp_send_json(
				array(
					'site'   => get_bloginfo( 'name' ),
					'polish' => '1.0.0',
					'runs'   => $rows,
				)
			);
		}
	);
}

/* ---- Shared site helpers (Taje Thomas portfolio) ---- */
if ( ! function_exists( 'taje_site_buffer' ) ) {
	// Page-level text fixes run on the finished HTML, so they reach content, menus and template parts alike.
	function taje_site_buffer( $html ) {
		if ( stripos( $html, '<html' ) === false ) {
			return $html;
		}
		// Footer social links that point at nothing (bare instagram.com, tiktok.com home): drop the list item.
		$html = preg_replace( '#<li\b[^>]*>\s*<a\b[^>]*href="https?://(?:www\.)?(?:instagram\.com/+|tiktok\.com/\?lang=en|facebook\.com/?)"[^>]*>.*?</a>\s*</li>#is', '', $html );
		$map  = apply_filters( 'taje_site_strtr', array() );
		if ( $map ) {
			$html = strtr( $html, $map );
		}
		foreach ( (array) apply_filters( 'taje_site_regex', array() ) as $re => $rep ) {
			$html = preg_replace( $re, $rep, $html );
		}
		return $html;
	}
	add_action(
		'template_redirect',
		function () {
			if ( is_admin() || wp_doing_ajax() || is_feed() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || isset( $_GET['taje_polish_report'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only query value used for display; nothing is saved.
				return;
			}
			ob_start( 'taje_site_buffer' );
		},
		1
	);
	// Jamaican dollars read as J$ with no cents, the way local shops price.
	function taje_site_jmd() {
		add_filter(
			'woocommerce_currency_symbol',
			function ( $s, $c ) {
				return $c === 'JMD' ? 'J$' : $s;
			},
			20,
			2
		);
		add_filter(
			'wc_get_price_decimals',
			function ( $d ) {
				return function_exists( 'get_woocommerce_currency' ) && get_woocommerce_currency() === 'JMD' ? 0 : $d;
			},
			20
		);
		add_filter(
			'woocommerce_price_format',
			function ( $f ) {
				return function_exists( 'get_woocommerce_currency' ) && get_woocommerce_currency() === 'JMD' ? '%1$s%2$s' : $f;
			},
			20
		);
	}
	// One-time jobs, logged in an option so ?taje_polish_report=1 shows they ran.
	function taje_site_once( $key, $callback ) {
		add_action(
			'init',
			function () use ( $key, $callback ) {
				if ( get_option( $key ) ) {
					return;
				}
				if ( ! add_option( $key, 'running', '', 'no' ) ) {
					return;
				}
				$log = call_user_func( $callback );
				update_option( $key, is_string( $log ) ? $log : wp_json_encode( $log ), false );
			},
			40
		);
	}
}

taje_site_jmd();
add_filter(
	'taje_site_strtr',
	function ( $m ) {
		$m['Crafted with care.'] = 'Designed and Developed by Tajé Pierre André Thomas';
		return $m;
	}
);

/* ---- Events: the calendar only had a 2022 cookout. Add the coming season's events. ---- */
taje_site_once(
	'taje_sa_events_v1',
	function () {
		$events = array(
			array(
				'Jerk & Sides Cooking Class',
				'2027-01-16 10:00:00',
				'2027-01-16 13:00:00',
				'<p>Learn Solenne\'s jerk marinade from scratch, then make festival and a fresh slaw to go with it. Small group, all ingredients included, and you take your plate home.</p><p><strong>Where:</strong> Solenne\'s Kitchen, Kingston (sample address)<br><strong>Price:</strong> J$6,500 per person</p>',
			),
			array(
				'Valentine\'s Date-Night Cooking Class',
				'2027-02-13 18:00:00',
				'2027-02-13 21:00:00',
				'<p>Cook a three-course dinner together: pepper shrimp, oxtail with butter beans and a rum cake to finish. Couples cook side by side and eat at a candlelit table.</p><p><strong>Where:</strong> Solenne\'s Kitchen, Kingston (sample address)<br><strong>Price:</strong> J$14,000 per couple</p>',
			),
			array(
				'Big Hearts Youth Family Fun Day',
				'2027-03-06 11:00:00',
				'2027-03-06 16:00:00',
				'<p>Games, face painting, a cook-out and a school-supply drive for children in need. Bring the family and a pack of exercise books if you can.</p><p><strong>Where:</strong> Emancipation Park, Kingston (sample)<br><strong>Price:</strong> Free, donations welcome</p>',
			),
			array(
				'Small Business Brunch & Consultations',
				'2027-04-10 09:30:00',
				'2027-04-10 12:30:00',
				'<p>Brunch with other new entrepreneurs, a short talk on pricing and branding, then 15-minute one-to-one sessions with Solenne.</p><p><strong>Where:</strong> New Kingston (sample venue)<br><strong>Price:</strong> J$4,500, brunch included</p>',
			),
		);
		$log    = array();
		foreach ( $events as $e ) {
			list($title, $start, $end, $content) = $e;
			$existing                            = get_posts(
				array(
					'post_type'   => 'tribe_events',
					'title'       => $title,
					'post_status' => get_post_stati(),
					'numberposts' => 1,
					'fields'      => 'ids',
				)
			);
			if ( $existing ) {
				$log[] = $title . ':exists';
				continue;
			}
			$id = 0;
			if ( function_exists( 'tribe_events' ) ) {
				$post = tribe_events()->set_args(
					array(
						'title'      => $title,
						'content'    => $content,
						'status'     => 'publish',
						'start_date' => $start,
						'end_date'   => $end,
						'timezone'   => 'America/Jamaica',
					)
				)->create();
				$id   = $post instanceof WP_Post ? $post->ID : 0;
			} elseif ( function_exists( 'tribe_create_event' ) ) {
				$id = (int) tribe_create_event(
					array(
						'post_title'       => $title,
						'post_content'     => $content,
						'post_status'      => 'publish',
						'EventStartDate'   => substr( $start, 0, 10 ),
						'EventEndDate'     => substr( $end, 0, 10 ),
						'EventStartHour'   => substr( $start, 11, 2 ),
						'EventStartMinute' => substr( $start, 14, 2 ),
						'EventEndHour'     => substr( $end, 11, 2 ),
						'EventEndMinute'   => substr( $end, 14, 2 ),
						'EventTimezone'    => 'America/Jamaica',
					)
				);
			}
			$log[] = $title . ':' . $id;
		}
		return implode( ' | ', $log );
	}
);
