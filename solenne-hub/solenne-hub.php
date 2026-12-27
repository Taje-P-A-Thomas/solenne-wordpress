<?php
/**
 * Plugin Name: Solenne Hub
 * Description: Solenne's Kitchen online ordering (menu, live total, order tracking) and booking requests, with dashboard management.
 * Version: 1.0.0
 * Author: Taje Thomas
 * Text Domain: solenne-hub
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Solenne_Hub {
	const ORDER = 'sa_order';
	const BOOK  = 'sa_booking';

	// Prices in Jamaican dollars.
	const MENU           = array(
		'jerk'     => array( 'Jerk Chicken Plate', 'Smoky pimento-wood jerk chicken with rice and peas and slaw.', 1600, 'Plates' ),
		'curry'    => array( 'Curry Goat', 'Tender goat in island curry with white rice and fried plantain.', 2000, 'Plates' ),
		'oxtail'   => array( 'Oxtail & Butter Beans', 'Slow-braised oxtail in rich gravy with rice and peas.', 2500, 'Plates' ),
		'fish'     => array( 'Brown Stew Fish', 'Snapper in brown-stew sauce with festival and steamed veg.', 2200, 'Plates' ),
		'ackee'    => array( 'Ackee & Saltfish', 'The national dish with fried dumplings and boiled banana.', 1800, 'Plates' ),
		'rasta'    => array( 'Rasta Pasta', 'Penne in creamy jerk-pepper sauce with sweet peppers.', 1500, 'Plates' ),
		'ital'     => array( 'Ital Veggie Stew', 'Callaloo, pumpkin and chickpeas in coconut, with rice.', 1300, 'Plates' ),
		'festival' => array( 'Festival (3)', 'Sweet fried cornmeal dumplings.', 300, 'Sides & drinks' ),
		'plantain' => array( 'Fried Plantain', 'Ripe plantain, caramelised.', 300, 'Sides & drinks' ),
		'juice'    => array( 'Fresh Juice', 'Sorrel, June plum or carrot, 16 oz.', 350, 'Sides & drinks' ),
	);
	const ZONES          = array(
		'pickup' => array( 'Collect from kitchen', 0 ),
		'near'   => array( 'Delivery: Kingston & St Andrew', 400 ),
		'far'    => array( 'Delivery: Portmore & Spanish Town', 800 ),
	);
	const ORDER_STATUSES = array(
		'received'  => 'Order received',
		'cooking'   => 'In the kitchen',
		'ready'     => 'Ready / out for delivery',
		'delivered' => 'Delivered',
		'cancelled' => 'Cancelled',
	);
	const SERVICES       = array(
		'makeup'    => 'Makeup: soft glam or full glam',
		'lashes'    => 'Lashes & brows',
		'shoot'     => 'Modeling / brand photoshoot',
		'consult'   => 'Business & brand consultation (1 hour)',
		'catering'  => 'Event catering enquiry',
		'cookclass' => 'Cook with Solenne: private class',
		'speaking'  => 'Speaking or youth event appearance',
	);
	const BOOK_STATUSES  = array(
		'new'       => 'New request',
		'confirmed' => 'Confirmed',
		'done'      => 'Completed',
		'declined'  => 'Declined',
	);

	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ) );
		add_shortcode( 'sa_menu_order', array( __CLASS__, 'order_form' ) );
		add_shortcode( 'sa_order_status', array( __CLASS__, 'status_form' ) );
		add_shortcode( 'sa_booking', array( __CLASS__, 'booking_form' ) );
		add_shortcode( 'sa_intro_video', array( __CLASS__, 'intro_video' ) );
		foreach ( array( 'sa_order', 'sa_book' ) as $a ) {
			add_action( 'admin_post_nopriv_' . $a, array( __CLASS__, 'handle_' . $a ) );
			add_action( 'admin_post_' . $a, array( __CLASS__, 'handle_' . $a ) );
		}
		add_action( 'wp_ajax_nopriv_sa_status', array( __CLASS__, 'ajax_status' ) );
		add_action( 'wp_ajax_sa_status', array( __CLASS__, 'ajax_status' ) );
		add_action( 'add_meta_boxes', array( __CLASS__, 'meta_boxes' ) );
		add_action( 'save_post_' . self::ORDER, array( __CLASS__, 'save_status' ), 10, 2 );
		add_action( 'save_post_' . self::BOOK, array( __CLASS__, 'save_status' ), 10, 2 );
		add_filter( 'manage_' . self::ORDER . '_posts_columns', array( __CLASS__, 'order_cols' ) );
		add_action( 'manage_' . self::ORDER . '_posts_custom_column', array( __CLASS__, 'order_col' ), 10, 2 );
		add_filter( 'manage_' . self::BOOK . '_posts_columns', array( __CLASS__, 'book_cols' ) );
		add_action( 'manage_' . self::BOOK . '_posts_custom_column', array( __CLASS__, 'book_col' ), 10, 2 );
		add_action(
			'wp_enqueue_scripts',
			function () {
				wp_register_style( 'sa-hub', false, array(), '1.0' );
				wp_register_script( 'sa-hub', false, array(), '1.0', true );
			}
		);
	}

	public static function register() {
		$common = array(
			'public'       => false,
			'show_ui'      => true,
			'supports'     => array( 'title' ),
			'map_meta_cap' => true,
			'capabilities' => array( 'create_posts' => 'do_not_allow' ),
		);
		register_post_type(
			self::ORDER,
			$common + array(
				'labels'        => array(
					'name'          => 'Kitchen orders',
					'singular_name' => 'Kitchen order',
					'edit_item'     => 'Order details',
					'not_found'     => 'No orders yet',
				),
				'menu_icon'     => 'dashicons-food',
				'menu_position' => 25,
			)
		);
		register_post_type(
			self::BOOK,
			$common + array(
				'labels'        => array(
					'name'          => 'Booking requests',
					'singular_name' => 'Booking request',
					'edit_item'     => 'Booking details',
					'not_found'     => 'No booking requests yet',
				),
				'menu_icon'     => 'dashicons-calendar-alt',
				'menu_position' => 26,
			)
		);
	}

	private static function assets( $js = '' ) {
		wp_enqueue_style( 'sa-hub' );
		wp_add_inline_style( 'sa-hub', self::css() );
		if ( $js ) {
			wp_enqueue_script( 'sa-hub' );
			wp_add_inline_script( 'sa-hub', $js );
		}
	}

	private static function page_url( $slug ) {
		$p = get_page_by_path( $slug );
		return $p ? get_permalink( $p ) : home_url( '/' );
	}

	/* ---------- Solenne's Kitchen ordering ---------- */

	public static function order_form() {
		if ( isset( $_GET['sa_ref'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only query value used for display; nothing is saved.
			$ref = strtoupper( sanitize_text_field( wp_unslash( $_GET['sa_ref'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only query value used for display; nothing is saved.
			$o   = self::find( self::ORDER, $ref );
			if ( $o ) {
				self::assets();
				$track = add_query_arg( 'ref', rawurlencode( $ref ), self::page_url( 'order-status' ) );
				return '<div class="sa-card sa-confirm"><div class="sa-tick">&#10003;</div><h2>Order placed!</h2><p>Your order number is <strong class="sa-ref">' . esc_html( $ref ) . '</strong>.</p>'
				. '<p>Total: <strong>J$' . number_format( (int) get_post_meta( $o->ID, 'total', true ) ) . '</strong>, paid on delivery or collection.</p>'
				. '<p><a class="wp-block-button__link" href="' . esc_url( $track ) . '">Follow your order</a></p></div>';
			}
		}
		$menu = wp_json_encode(
			array(
				'menu'  => self::MENU,
				'zones' => self::ZONES,
			)
		);
		self::assets( 'window.SA_MENU=' . $menu . ';' . self::order_js() );
		$err    = isset( $_GET['sa_err'] ) ? '<p class="sa-error">Please add at least one item and fill in your details.</p>' : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only query value used for display; nothing is saved.
		$groups = array();
		foreach ( self::MENU as $k => $m ) {
			$groups[ $m[3] ][ $k ] = $m;
		}
		ob_start(); ?>
	<form class="sa-order" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" novalidate>
		<?php echo wp_kses_post( $err ); ?>
		<input type="hidden" name="action" value="sa_order"><?php wp_nonce_field( 'sa_order', 'sa_nonce' ); ?>
		<p class="sa-hp" aria-hidden="true"><label>Leave empty<input type="text" name="sa_web" tabindex="-1" autocomplete="off"></label></p>
		<div class="sa-layout">
		<div class="sa-menu">
		<?php foreach ( $groups as $g => $items ) : ?>
			<h3 class="sa-group"><?php echo esc_html( $g ); ?></h3>
			<?php foreach ( $items as $k => $m ) : ?>
				<div class="sa-item" data-k="<?php echo esc_attr( $k ); ?>">
				<div class="sa-item-text"><strong><?php echo esc_html( $m[0] ); ?></strong><span><?php echo esc_html( $m[1] ); ?></span><em>J$<?php echo esc_html( number_format( $m[2] ) ); ?></em></div>
				<div class="sa-qty" role="group" aria-label="<?php echo esc_attr( 'Quantity of ' . $m[0] ); ?>">
					<button type="button" class="sa-minus" aria-label="Remove one">&minus;</button>
					<input type="number" name="qty[<?php echo esc_attr( $k ); ?>]" value="0" min="0" max="20" inputmode="numeric" aria-label="<?php echo esc_attr( $m[0] . ' quantity' ); ?>">
					<button type="button" class="sa-plus" aria-label="Add one">+</button>
				</div>
				</div>
			<?php endforeach; ?>
		<?php endforeach; ?>
		</div>
		<aside class="sa-basket">
			<h3>Your order</h3>
			<ul id="sa_lines"><li class="sa-empty">Tap + to add a dish.</li></ul>
			<label>Delivery<select name="zone" id="sa_zone">
		<?php
		foreach ( self::ZONES as $k => $z ) {
			echo '<option value="' . esc_attr( $k ) . '"' . selected( $k, 'near', false ) . '>' . esc_html( $z[0] ) . ( $z[1] ? ' (+J$' . number_format( $z[1] ) . ')' : '' ) . '</option>';
		}
		?>
			</select></label>
			<label>Name<input type="text" name="name" required autocomplete="name"></label>
			<label>Phone / WhatsApp<input type="tel" name="phone" required autocomplete="tel" placeholder="(876) 555-0100"></label>
			<label id="sa_addr_wrap">Delivery address<textarea name="address" rows="2" placeholder="Street, community, landmark"></textarea></label>
			<label>Notes (optional)<input type="text" name="notes" placeholder="Allergies, extra spicy, no pork…"></label>
			<div class="sa-total"><span>Total</span><strong id="sa_total">J$0</strong></div>
			<button type="submit" id="sa_submit" disabled>Place order</button>
			<small>Open Monday to Saturday, 10 am to 5 pm. Pay on delivery or collection.</small>
		</aside>
		</div>
	</form>
		<?php
		return ob_get_clean();
	}

	public static function handle_sa_order() {
		$back = remove_query_arg( array( 'sa_err', 'sa_ref' ), ( wp_get_referer() ? wp_get_referer() : home_url( '/' ) ) );
		if ( ! isset( $_POST['sa_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['sa_nonce'] ) ), 'sa_order' ) || ! empty( $_POST['sa_web'] ) ) {
			wp_safe_redirect( $back );
			exit;
		}
		$lines = array();
		$sub   = 0;
		foreach ( (array) ( $_POST['qty'] ?? array() ) as $k => $q ) {
			$k = sanitize_key( $k );
			$q = max( 0, min( 20, (int) $q ) );
			if ( $q && isset( self::MENU[ $k ] ) ) {
				$lines[ $k ] = $q;
				$sub        += $q * self::MENU[ $k ][2];
			}
		}
		$zone  = sanitize_key( wp_unslash( $_POST['zone'] ?? '' ) );
		$name  = sanitize_text_field( wp_unslash( $_POST['name'] ?? '' ) );
		$phone = sanitize_text_field( wp_unslash( $_POST['phone'] ?? '' ) );
		$addr  = sanitize_textarea_field( wp_unslash( $_POST['address'] ?? '' ) );
		$notes = sanitize_text_field( wp_unslash( $_POST['notes'] ?? '' ) );
		if ( ! $lines || ! isset( self::ZONES[ $zone ] ) || ! $name || ! $phone || ( $zone !== 'pickup' && ! $addr ) ) {
			wp_safe_redirect( add_query_arg( 'sa_err', 1, $back ) );
			exit;
		}
		$total = $sub + self::ZONES[ $zone ][1];
		$id    = wp_insert_post(
			array(
				'post_type'   => self::ORDER,
				'post_status' => 'publish',
				'post_title'  => $name,
			),
			true
		);
		if ( is_wp_error( $id ) ) {
			wp_safe_redirect( add_query_arg( 'sa_err', 1, $back ) );
			exit;
		}
		$ref = 'SA-' . ( 3000 + (int) $id );
		wp_update_post(
			array(
				'ID'         => $id,
				'post_title' => $ref . ' · ' . $name,
			)
		);
		foreach ( compact( 'lines', 'zone', 'name', 'phone', 'notes', 'total', 'ref' ) + array( 'address' => $addr ) as $k => $v ) {
			update_post_meta( $id, $k, $v );
		}
		update_post_meta( $id, 'status', 'received' );
		update_post_meta( $id, 'history', array( array( 'received', current_time( 'mysql' ) ) ) );
		wp_safe_redirect( add_query_arg( 'sa_ref', rawurlencode( $ref ), $back ) . '#content' );
		exit;
	}

	public static function status_form() {
		self::assets( 'window.SA_AJAX=' . wp_json_encode( admin_url( 'admin-ajax.php' ) ) . ';' . self::status_js() );
		return '<form class="pw-track pw-track-light" id="saStatusForm"><input id="saRef" type="text" placeholder="Your order number, e.g. SA-3124" aria-label="Order number" required><button type="submit">Check</button></form><div id="saStatusOut" aria-live="polite" style="margin-top:28px"></div>';
	}

	public static function ajax_status() {
		$ref = strtoupper( sanitize_text_field( wp_unslash( $_GET['ref'] ?? '' ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only query value used for display; nothing is saved.
		$o   = self::find( self::ORDER, $ref );
		if ( ! $o ) {
			wp_send_json_error( array( 'message' => 'We couldn’t find that order number. Please check it and try again.' ) );
		}
		$hist = array();
		foreach ( (array) get_post_meta( $o->ID, 'history', true ) as $h ) {
			if ( isset( self::ORDER_STATUSES[ $h[0] ] ) ) {
				$hist[ self::ORDER_STATUSES[ $h[0] ] ] = date_i18n( 'j M, g:i a', strtotime( $h[1] ) );
			}
		}
		$items = array();
		foreach ( (array) get_post_meta( $o->ID, 'lines', true ) as $k => $q ) {
			if ( isset( self::MENU[ $k ] ) ) {
				$items[] = $q . ' × ' . self::MENU[ $k ][0];
			}
		}
		$st = get_post_meta( $o->ID, 'status', true );
		wp_send_json_success(
			array(
				'ref'    => $ref,
				'status' => $st,
				'label'  => self::ORDER_STATUSES[ $st ] ?? '',
				'steps'  => array_values( array_diff_key( self::ORDER_STATUSES, array( 'cancelled' => 1 ) ) ),
				'times'  => $hist,
				'items'  => $items,
				'total'  => 'J$' . number_format( (int) get_post_meta( $o->ID, 'total', true ) ),
			)
		);
	}

	/* ---------- Booking requests ---------- */

	public static function booking_form() {
		self::assets( self::booking_js() );
		if ( isset( $_GET['sa_booked'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only query value used for display; nothing is saved.
			$ref = strtoupper( sanitize_text_field( wp_unslash( $_GET['sa_booked'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only query value used for display; nothing is saved.
			if ( self::find( self::BOOK, $ref ) ) {
				return '<div class="sa-card sa-confirm"><div class="sa-tick">&#10003;</div><h2>Request sent</h2><p>Thank you! Your request number is <strong class="sa-ref">' . esc_html( $ref ) . '</strong>. Solenne will confirm your booking by phone or WhatsApp within one working day.</p></div>';
			}
		}
		$err  = isset( $_GET['sa_err'] ) ? '<p class="sa-error">Please choose a service, a date and your contact details.</p>' : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only query value used for display; nothing is saved.
		$min  = gmdate( 'Y-m-d', current_time( 'timestamp' ) + DAY_IN_SECONDS ); // phpcs:ignore WordPress.DateTime.CurrentTimeTimestamp.Requested -- the site works in local (Jamaica) time on purpose.
		$opts = '';
		$pre  = isset( $_GET['service'] ) ? sanitize_key( wp_unslash( $_GET['service'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only query value used for display; nothing is saved.
		foreach ( self::SERVICES as $k => $s ) {
			$opts .= '<label class="sa-choice"><input type="radio" name="service" value="' . esc_attr( $k ) . '"' . checked( $pre, $k, false ) . ' required><span>' . esc_html( $s ) . '</span></label>';
		}
		$times = '';
		foreach ( array( '10:00 am', '11:30 am', '1:00 pm', '2:30 pm', '4:00 pm' ) as $t ) {
			$times .= '<label class="sa-slot"><input type="radio" name="slot" value="' . esc_attr( $t ) . '" required><span>' . esc_html( $t ) . '</span></label>';
		}
		return '<form class="sa-card sa-book" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" novalidate>' . $err
		. '<input type="hidden" name="action" value="sa_book">' . wp_nonce_field( 'sa_book', 'sa_nonce', true, false )
		. '<p class="sa-hp" aria-hidden="true"><label>Leave empty<input type="text" name="sa_web" tabindex="-1" autocomplete="off"></label></p>'
		. '<fieldset><legend>1. What would you like to book?</legend><div class="sa-choices">' . $opts . '</div></fieldset>'
		. '<fieldset><legend>2. Pick a day and time</legend><label class="sa-field">Date<input type="date" name="date" min="' . esc_attr( $min ) . '" required></label><div class="sa-slots">' . $times . '</div><small>Monday to Saturday. Sunday dates are not available.</small></fieldset>'
		. '<fieldset><legend>3. Your details</legend><div class="sa-grid"><label class="sa-field">Name<input type="text" name="name" required autocomplete="name"></label><label class="sa-field">Phone / WhatsApp<input type="tel" name="phone" required autocomplete="tel"></label><label class="sa-field sa-span">Email<input type="email" name="email" required autocomplete="email"></label><label class="sa-field sa-span">Anything I should know? (optional)<textarea name="notes" rows="3"></textarea></label></div></fieldset>'
		. '<button type="submit">Request booking</button></form>';
	}

	public static function handle_sa_book() {
		$back = remove_query_arg( array( 'sa_err', 'sa_booked' ), ( wp_get_referer() ? wp_get_referer() : home_url( '/' ) ) );
		if ( ! isset( $_POST['sa_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['sa_nonce'] ) ), 'sa_book' ) || ! empty( $_POST['sa_web'] ) ) {
			wp_safe_redirect( $back );
			exit;
		}
		$f = array();
		foreach ( array( 'service', 'slot', 'date', 'name', 'phone' ) as $k ) {
			$f[ $k ] = sanitize_text_field( wp_unslash( $_POST[ $k ] ?? '' ) );
		}
		$f['email'] = sanitize_email( wp_unslash( $_POST['email'] ?? '' ) );
		$f['notes'] = sanitize_textarea_field( wp_unslash( $_POST['notes'] ?? '' ) );
		$ts         = strtotime( $f['date'] );
		$ok         = isset( self::SERVICES[ $f['service'] ] ) && $f['slot'] && $ts && $ts > current_time( 'timestamp' ) && gmdate( 'w', $ts ) !== '0' && $f['name'] && $f['phone'] && is_email( $f['email'] ); // phpcs:ignore WordPress.DateTime.CurrentTimeTimestamp.Requested -- the site works in local (Jamaica) time on purpose.
		if ( ! $ok ) {
			wp_safe_redirect( add_query_arg( 'sa_err', 1, $back ) );
			exit;
		}
		$id = wp_insert_post(
			array(
				'post_type'   => self::BOOK,
				'post_status' => 'publish',
				'post_title'  => $f['name'],
			),
			true
		);
		if ( is_wp_error( $id ) ) {
			wp_safe_redirect( add_query_arg( 'sa_err', 1, $back ) );
			exit;
		}
		$ref = 'SB-' . ( 5000 + (int) $id );
		wp_update_post(
			array(
				'ID'         => $id,
				'post_title' => $ref . ' · ' . $f['name'],
			)
		);
		foreach ( $f as $k => $v ) {
			update_post_meta( $id, $k, $v );
		}
		update_post_meta( $id, 'ref', $ref );
		update_post_meta( $id, 'status', 'new' );
		update_post_meta( $id, 'history', array( array( 'new', current_time( 'mysql' ) ) ) );
		wp_safe_redirect( add_query_arg( 'sa_booked', rawurlencode( $ref ), $back ) . '#content' );
		exit;
	}

	/* ---------- "Meet Solenne" intro: AI voice + animated photo scenes + timed captions ---------- */

	public static function intro_video() {
		$base   = content_url( 'uploads/sa-photos/' );
		$scenes = array(
			array( 0, 'solenne-portrait.jpg', 'Hi, I’m Solenne! Welcome to my little bit of everything.' ),
			array( 4.6, 'solenne-portrait.jpg', 'I’m a mom, a nurse, and a proud Kingston entrepreneur.' ),
			array( 8.45, 'kitchen-spread.jpg', 'You can order a hot plate from Solenne’s Kitchen,' ),
			array( 11.0, 'solenne-portrait.jpg', 'book me for glam or a brand shoot,' ),
			array( 13.3, 'cooking-class.jpg', 'or join a cooking class.' ),
			array( 14.8, 'solenne-portrait.jpg', 'And through Big Hearts Youth, we give back to the children who deserve to smile.' ),
			array( 19.4, 'solenne-portrait.jpg', 'With God, all things are possible. Come on in!' ),
		);
		$data   = array();
		foreach ( $scenes as $s ) {
			$data[] = array(
				't'   => $s[0],
				'img' => $base . $s[1],
				'cap' => $s[2],
			);
		}
		wp_enqueue_style( 'sa-hub' );
		wp_add_inline_style(
			'sa-hub',
			'.sa-vid{position:relative;aspect-ratio:16/10;border-radius:24px;overflow:hidden;background:#301934;box-shadow:0 24px 50px rgba(48,25,52,.3);color:#fff;isolation:isolate}
.sa-vid-scene{position:absolute;inset:0;background-size:cover;background-position:center 25%;opacity:0;transition:opacity .9s ease;transform:scale(1.02)}
.sa-vid-scene.on{opacity:1;animation:saKen 7s ease-out forwards}@keyframes saKen{to{transform:scale(1.12) translateY(-1.5%)}}
.sa-vid:after{content:"";position:absolute;inset:0;background:linear-gradient(180deg,rgba(48,25,52,0) 45%,rgba(48,25,52,.85));z-index:1;pointer-events:none}
.sa-vid-cap{position:absolute;left:6%;right:6%;bottom:56px;z-index:2;font-family:"Playfair Display",serif;font-size:clamp(1rem,2.4vw,1.5rem);line-height:1.35;text-align:center;text-shadow:0 2px 12px rgba(0,0,0,.5);min-height:2.7em}
.sa-vid-bar{position:absolute;left:0;right:0;bottom:0;z-index:3;display:flex;align-items:center;gap:12px;padding:12px 16px}
.sa-vid-bar button{width:40px!important;height:40px!important;padding:0!important;border-radius:50%!important;flex:none;background:#D4AF37!important;color:#301934!important;font-size:15px!important;box-shadow:none!important}
.sa-vid-track{flex:1;height:4px;background:rgba(255,255,255,.25);border-radius:4px;overflow:hidden;cursor:pointer}.sa-vid-track i{display:block;height:100%;width:0;background:#D4AF37}
.sa-vid-time{font-size:.8rem;opacity:.85;font-variant-numeric:tabular-nums}
.sa-vid-play{position:absolute;inset:0;margin:auto;z-index:4;width:84px!important;height:84px!important;border-radius:50%!important;padding:0!important;background:#D4AF37!important;color:#301934!important;font-size:28px!important;box-shadow:0 0 0 10px rgba(212,175,55,.25)!important}
.sa-vid.playing .sa-vid-play{display:none}.sa-vid-badge{position:absolute;top:14px;left:14px;z-index:3;background:rgba(48,25,52,.7);border:1px solid rgba(212,175,55,.5);border-radius:999px;padding:4px 12px;font-size:.75rem;letter-spacing:.04em}'
		);
		wp_enqueue_script( 'sa-hub' );
		wp_add_inline_script(
			'sa-hub',
			'window.SA_INTRO=' . wp_json_encode( $data ) . ';' . <<<'JS'
(function(){var v=document.querySelector('.sa-vid');if(!v)return;var S=window.SA_INTRO,a=v.querySelector('audio'),sc=v.querySelectorAll('.sa-vid-scene'),cap=v.querySelector('.sa-vid-cap'),bar=v.querySelector('.sa-vid-track i'),tm=v.querySelector('.sa-vid-time'),pb=v.querySelector('.sa-vid-toggle'),cur=-1;
function idx(t){var k=0;for(var i=0;i<S.length;i++){if(t>=S[i].t)k=i}return k}
function show(k){if(k===cur)return;cur=k;[].forEach.call(sc,function(e,i){e.classList.toggle('on',i===k)});cap.textContent=S[k].cap}
function fmt(s){s=Math.max(0,Math.floor(s));return Math.floor(s/60)+':'+('0'+s%60).slice(-2)}
a.addEventListener('timeupdate',function(){show(idx(a.currentTime));bar.style.width=(a.currentTime/(a.duration||22.8)*100)+'%';tm.textContent=fmt(a.currentTime)+' / '+fmt(a.duration||22.8)});
a.addEventListener('play',function(){v.classList.add('playing');pb.innerHTML='&#10074;&#10074;';pb.setAttribute('aria-label','Pause')});
a.addEventListener('pause',function(){pb.innerHTML='&#9654;';pb.setAttribute('aria-label','Play')});
a.addEventListener('ended',function(){v.classList.remove('playing');show(S.length-1)});
v.querySelector('.sa-vid-play').addEventListener('click',function(){a.currentTime=0;a.play()});
pb.addEventListener('click',function(){a.paused?a.play():a.pause()});
v.querySelector('.sa-vid-track').addEventListener('click',function(e){var r=this.getBoundingClientRect();a.currentTime=(e.clientX-r.left)/r.width*(a.duration||22.8);if(a.paused)a.play()});
show(0)})();
JS
		);
		$out = '<div class="sa-vid" role="region" aria-label="Meet Solenne video">';
		foreach ( $data as $i => $d ) {
			$out .= '<div class="sa-vid-scene" style="background-image:url(' . esc_url( $d['img'] ) . ')"></div>';
		}
		$out .= '<span class="sa-vid-badge">Meet Solenne</span><p class="sa-vid-cap" aria-live="polite"></p>'
		. '<button type="button" class="sa-vid-play" aria-label="Play intro">&#9654;</button>'
		. '<div class="sa-vid-bar"><button type="button" class="sa-vid-toggle" aria-label="Play">&#9654;</button><div class="sa-vid-track"><i></i></div><span class="sa-vid-time">0:00 / 0:23</span></div>'
		. '<audio preload="metadata" src="' . esc_url( $base . 'solenne-intro.mp3' ) . '"></audio></div>';
		return $out;
	}

	/* ---------- Shared ---------- */

	private static function find( $type, $ref ) {
		if ( ! preg_match( '/^S[AB]-\d{4,}$/', $ref ) ) {
			return null;
		}
		$q = get_posts(
			array(
				'post_type'   => $type,
				'post_status' => 'publish',
				'numberposts' => 1,
				'meta_key'    => 'ref',
				'meta_value'  => $ref,
			)
		);
		return $q ? $q[0] : null;
	}

	private static function statuses( $type ) {
		return $type === self::ORDER ? self::ORDER_STATUSES : self::BOOK_STATUSES;
	}

	public static function meta_boxes() {
		foreach ( array( self::ORDER, self::BOOK ) as $t ) {
			add_meta_box( 'sa_details', 'Details', array( __CLASS__, 'details_box' ), $t, 'normal', 'high' );
			add_meta_box( 'sa_status', 'Status', array( __CLASS__, 'status_box' ), $t, 'side', 'high' );
		}
	}

	public static function details_box( $post ) {
		$m = function ( $k ) use ( $post ) {
			return get_post_meta( $post->ID, $k, true );
		};
		if ( $post->post_type === self::ORDER ) {
			$items = array();
			foreach ( (array) $m( 'lines' ) as $k => $q ) {
				if ( isset( self::MENU[ $k ] ) ) {
					$items[] = $q . ' × ' . self::MENU[ $k ][0] . ' (J$' . number_format( $q * self::MENU[ $k ][2] ) . ')';
				}
			}
			$rows = array(
				'Order'    => $m( 'ref' ),
				'Customer' => $m( 'name' ),
				'Phone'    => $m( 'phone' ),
				'Items'    => implode( "\n", $items ),
				'Delivery' => self::ZONES[ $m( 'zone' ) ][0] ?? '',
				'Address'  => $m( 'address' ),
				'Notes'    => $m( 'notes' ),
				'Total'    => 'J$' . number_format( (int) $m( 'total' ) ) . ' (pay on delivery)',
			);
		} else {
			$rows = array(
				'Request' => $m( 'ref' ),
				'Service' => self::SERVICES[ $m( 'service' ) ] ?? '',
				'Date'    => $m( 'date' ) ? date_i18n( 'l j F Y', strtotime( $m( 'date' ) ) ) : '',
				'Time'    => $m( 'slot' ),
				'Name'    => $m( 'name' ),
				'Phone'   => $m( 'phone' ),
				'Email'   => $m( 'email' ),
				'Notes'   => $m( 'notes' ),
			);
		}
		echo '<table class="widefat striped"><tbody>';
		foreach ( $rows as $k => $v ) {
			echo '<tr><th style="width:140px">' . esc_html( $k ) . '</th><td>' . nl2br( esc_html( $v ) ) . '</td></tr>';
		}
		echo '</tbody></table>';
	}

	public static function status_box( $post ) {
		wp_nonce_field( 'sa_status', 'sa_status_nonce' );
		$cur = get_post_meta( $post->ID, 'status', true );
		echo '<select name="sa_status" style="width:100%">';
		foreach ( self::statuses( $post->post_type ) as $k => $v ) {
			echo '<option value="' . esc_attr( $k ) . '"' . selected( $cur, $k, false ) . '>' . esc_html( $v ) . '</option>';
		}
		echo '</select>';
		if ( $post->post_type === self::ORDER ) {
			echo '<p class="description">Customers see this on the Order status page.</p>';
		}
	}

	public static function save_status( $id, $post ) {
		if ( ! isset( $_POST['sa_status_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['sa_status_nonce'] ) ), 'sa_status' ) ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $id ) || ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) ) {
			return;
		}
		$new = sanitize_key( wp_unslash( $_POST['sa_status'] ?? '' ) );
		if ( ! isset( self::statuses( $post->post_type )[ $new ] ) || $new === get_post_meta( $id, 'status', true ) ) {
			return;
		}
		update_post_meta( $id, 'status', $new );
		$h   = (array) get_post_meta( $id, 'history', true );
		$h[] = array( $new, current_time( 'mysql' ) );
		update_post_meta( $id, 'history', $h );
	}

	public static function order_cols( $c ) {
		return array(
			'cb'        => $c['cb'],
			'title'     => 'Order',
			'sa_items'  => 'Items',
			'sa_total'  => 'Total',
			'sa_status' => 'Status',
			'date'      => 'Placed',
		);
	}
	public static function order_col( $col, $id ) {
		if ( $col === 'sa_items' ) {
			echo esc_html( array_sum( (array) get_post_meta( $id, 'lines', true ) ) . ' items · ' . ( self::ZONES[ get_post_meta( $id, 'zone', true ) ][0] ?? '' ) );
		}
		if ( $col === 'sa_total' ) {
			echo 'J$' . esc_html( number_format( (int) get_post_meta( $id, 'total', true ) ) );
		}
		if ( $col === 'sa_status' ) {
			echo '<strong>' . esc_html( self::ORDER_STATUSES[ get_post_meta( $id, 'status', true ) ] ?? '' ) . '</strong>';
		}
	}
	public static function book_cols( $c ) {
		return array(
			'cb'         => $c['cb'],
			'title'      => 'Request',
			'sa_service' => 'Service',
			'sa_when'    => 'When',
			'sa_status'  => 'Status',
			'date'       => 'Received',
		);
	}
	public static function book_col( $col, $id ) {
		if ( $col === 'sa_service' ) {
			echo esc_html( self::SERVICES[ get_post_meta( $id, 'service', true ) ] ?? '' );
		}
		if ( $col === 'sa_when' ) {
			echo esc_html( get_post_meta( $id, 'date', true ) . ' · ' . get_post_meta( $id, 'slot', true ) );
		}
		if ( $col === 'sa_status' ) {
			echo '<strong>' . esc_html( self::BOOK_STATUSES[ get_post_meta( $id, 'status', true ) ] ?? '' ) . '</strong>';
		}
	}

	private static function order_js() {
		return <<<'JS'
(function(){var f=document.querySelector('.sa-order');if(!f)return;var M=window.SA_MENU,lines=document.getElementById('sa_lines'),tot=document.getElementById('sa_total'),zone=document.getElementById('sa_zone'),addr=document.getElementById('sa_addr_wrap'),btn=document.getElementById('sa_submit');
function fmt(n){return 'J$'+n.toLocaleString('en-JM')}
function calc(){var sub=0,h='';[].forEach.call(f.querySelectorAll('.sa-item'),function(it){var k=it.getAttribute('data-k'),i=it.querySelector('input'),q=Math.max(0,Math.min(20,parseInt(i.value,10)||0));i.value=q;it.classList.toggle('is-on',q>0);if(q){var p=q*M.menu[k][2];sub+=p;h+='<li><span>'+q+' × '+M.menu[k][0]+'</span><b>'+fmt(p)+'</b></li>'}});
var fee=M.zones[zone.value][1];if(sub&&fee)h+='<li class="sa-fee"><span>Delivery</span><b>'+fmt(fee)+'</b></li>';lines.innerHTML=h||'<li class="sa-empty">Tap + to add a dish.</li>';tot.textContent=fmt(sub?sub+fee:0);btn.disabled=!sub;
var pick=zone.value==='pickup';addr.style.display=pick?'none':'';addr.querySelector('textarea').required=!pick;tot.classList.remove('sa-pop');void tot.offsetWidth;tot.classList.add('sa-pop')}
f.addEventListener('click',function(e){var b=e.target.closest('.sa-plus,.sa-minus');if(!b)return;var i=b.parentNode.querySelector('input');i.value=(parseInt(i.value,10)||0)+(b.classList.contains('sa-plus')?1:-1);calc()});
f.addEventListener('input',calc);zone.addEventListener('change',calc);calc();
f.addEventListener('submit',function(e){var ok=true;[].forEach.call(f.querySelectorAll('[required]'),function(el){var bad=!el.value.trim();el.classList.toggle('sa-invalid',bad);if(bad)ok=false});if(!ok){e.preventDefault();var x=f.querySelector('.sa-invalid');if(x)x.focus()}else{btn.textContent='Placing order…'}})})();
JS;
	}

	private static function status_js() {
		return <<<'JS'
(function(){var f=document.getElementById('saStatusForm'),i=document.getElementById('saRef'),o=document.getElementById('saStatusOut');if(!f)return;
function esc(s){return String(s).replace(/[&<>"']/g,function(c){return{'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]})}
function show(r){o.innerHTML='<p>Checking '+esc(r)+'…</p>';fetch(window.SA_AJAX+'?action=sa_status&ref='+encodeURIComponent(r)).then(function(x){return x.json()}).then(function(x){if(!x.success){o.innerHTML='<div class="sa-card"><p>'+esc(x.data.message)+'</p></div>';return}var d=x.data;
if(d.status==='cancelled'){o.innerHTML='<div class="sa-card"><h3>'+esc(d.ref)+'</h3><p>This order was cancelled.</p></div>';return}
var cur=d.steps.indexOf(d.label),h='<div class="sa-card sa-timeline"><h3>'+esc(d.ref)+' <small>'+esc(d.total)+'</small></h3><p class="sa-items">'+d.items.map(esc).join(' · ')+'</p><ol>';
d.steps.forEach(function(s,k){h+='<li class="'+(k<cur?'done':k===cur?'current':'')+'"><span>'+esc(s)+'</span>'+(d.times[s]?'<time>'+esc(d.times[s])+'</time>':'')+'</li>'});o.innerHTML=h+'</ol></div>'}).catch(function(){o.innerHTML='<div class="sa-card"><p>Order status is unavailable right now. Please try again.</p></div>'})}
f.addEventListener('submit',function(e){e.preventDefault();show(i.value.trim().toUpperCase())});var q=new URLSearchParams(location.search).get('ref');if(q){i.value=q;show(q.toUpperCase())}})();
JS;
	}

	private static function booking_js() {
		return <<<'JS'
(function(){var f=document.querySelector('.sa-book');if(!f)return;var d=f.querySelector('[name=date]');
d.addEventListener('change',function(){var t=new Date(d.value+'T12:00:00');var bad=d.value&&t.getDay()===0;d.setCustomValidity(bad?'We are closed on Sundays. Please pick Monday to Saturday.':'');d.classList.toggle('sa-invalid',bad);if(bad)d.reportValidity()});
f.addEventListener('submit',function(e){var ok=true;['service','slot'].forEach(function(n){var g=f.querySelector('[name='+n+']:checked');var box=f.querySelector('[name='+n+']').closest('fieldset');box.classList.toggle('sa-missing',!g);if(!g)ok=false});
[].forEach.call(f.querySelectorAll('input[required]:not([type=radio]),textarea[required]'),function(el){var bad=!el.value.trim()||!el.checkValidity();el.classList.toggle('sa-invalid',bad);if(bad)ok=false});if(!ok){e.preventDefault();var x=f.querySelector('.sa-missing,.sa-invalid');if(x)x.scrollIntoView({behavior:'smooth',block:'center'})}})})();
JS;
	}

	private static function css() {
		return <<<'CSS'
.sa-hp{position:absolute;left:-9999px}.sa-error{background:#FDECEA;color:#B3261E;border-radius:12px;padding:12px 16px}
.sa-card{background:#fff;border-radius:20px;padding:28px;box-shadow:0 14px 40px rgba(48,25,52,.10);border:1px solid rgba(48,25,52,.06)}
.sa-confirm{text-align:center}.sa-tick{width:64px;height:64px;border-radius:50%;background:#F6EFE0;color:#A8862A;font-size:34px;line-height:64px;margin:0 auto 12px}.sa-ref{color:#A8862A;font-size:1.2rem}
.sa-layout{display:grid;grid-template-columns:minmax(0,1.6fr) minmax(0,1fr);gap:28px;align-items:start}
.sa-group{font-size:1.4rem;margin:8px 0 12px;color:#301934}
.sa-item{display:flex;align-items:center;justify-content:space-between;gap:16px;background:#fff;border-radius:18px;padding:16px 18px;margin-bottom:12px;border:1px solid rgba(48,25,52,.08);box-shadow:0 6px 18px rgba(48,25,52,.05);transition:border-color .2s,box-shadow .2s}
.sa-item.is-on{border-color:#D4AF37;box-shadow:0 10px 26px rgba(212,175,55,.22)}
.sa-item-text strong{display:block;font-family:"Playfair Display",serif;font-size:1.1rem;color:#301934}.sa-item-text span{display:block;color:#6B5E6E;font-size:.9rem;margin:2px 0 4px}.sa-item-text em{font-style:normal;font-weight:600;color:#A8862A}
.sa-qty{display:flex;align-items:center;gap:6px;flex:none}
.sa-qty button{width:38px!important;height:38px!important;padding:0!important;border-radius:50%!important;font-size:1.2rem!important;line-height:1!important;box-shadow:none!important;background:#F6EFE0!important;color:#301934!important}
.sa-qty button.sa-plus{background:#D4AF37!important}
.sa-qty input{width:46px!important;text-align:center;padding:.45em .2em!important;-moz-appearance:textfield}.sa-qty input::-webkit-inner-spin-button{-webkit-appearance:none}
.sa-basket{position:sticky;top:96px;background:#301934;color:#fff;border-radius:22px;padding:24px;box-shadow:0 24px 50px rgba(48,25,52,.3)}
.sa-basket h3{color:#D4AF37;margin:0 0 12px}
.sa-basket ul{list-style:none;margin:0 0 16px;padding:0;border-bottom:1px dashed rgba(255,255,255,.2)}
.sa-basket li{display:flex;justify-content:space-between;gap:10px;padding:6px 0 10px;font-size:.95rem}.sa-basket li.sa-empty{opacity:.7}.sa-basket li.sa-fee{opacity:.8}
.sa-basket label{display:flex;flex-direction:column;gap:5px;font-size:.85rem;font-weight:600;margin-bottom:12px;color:rgba(255,255,255,.85)}
.sa-basket input,.sa-basket select,.sa-basket textarea{background:#fff!important;color:#2A1F2D!important}
.sa-total{display:flex;justify-content:space-between;align-items:baseline;margin:8px 0 14px}.sa-total strong{font-family:"Playfair Display",serif;font-size:2rem;color:#D4AF37}
.sa-basket button[type=submit]{width:100%}.sa-basket button[disabled]{opacity:.5;cursor:not-allowed;transform:none!important}
.sa-basket small{display:block;margin-top:10px;opacity:.7}
.sa-pop{animation:sapop .35s ease}@keyframes sapop{40%{transform:scale(1.08)}}
.sa-invalid{border-color:#D93025!important;box-shadow:0 0 0 3px rgba(217,48,37,.15)!important}
.sa-book fieldset{border:0;padding:0;margin:0 0 24px}.sa-book legend{font-family:"Playfair Display",serif;font-size:1.2rem;font-weight:700;color:#301934;margin-bottom:12px}
.sa-book fieldset.sa-missing legend{color:#B3261E}
.sa-choices{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}.sa-price-list{list-style:none;margin:0;padding:0}.sa-price-list li{display:flex;justify-content:space-between;gap:12px;padding:10px 0;border-bottom:1px dashed rgba(48,25,52,.15)}.sa-price-list b{color:#A8862A;white-space:nowrap}
.sa-choice,.sa-slot{position:relative;cursor:pointer}.sa-choice input,.sa-slot input{position:absolute;opacity:0}
.sa-choice span{display:block;border:1px solid rgba(48,25,52,.15);border-radius:14px;padding:14px 16px;font-weight:500;transition:all .15s}
.sa-choice input:checked+span,.sa-slot input:checked+span{background:#301934;color:#fff;border-color:#301934}
.sa-choice input:focus-visible+span,.sa-slot input:focus-visible+span{outline:3px solid #D4AF37;outline-offset:2px}
.sa-slots{display:flex;flex-wrap:wrap;gap:8px;margin:12px 0 6px}.sa-slot span{display:inline-block;border:1px solid rgba(48,25,52,.15);border-radius:999px;padding:.5em 1.1em;font-weight:500}
.sa-field{display:flex;flex-direction:column;gap:6px;font-weight:600;font-size:.9rem}.sa-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px}.sa-span{grid-column:1/-1}
.sa-timeline ol{list-style:none;margin:16px 0 0;padding:0}.sa-timeline li{position:relative;padding:0 0 18px 34px;color:#A89BAA}
.sa-timeline li:before{content:"";position:absolute;left:6px;top:4px;width:14px;height:14px;border-radius:50%;background:#E5DCE6}
.sa-timeline li:after{content:"";position:absolute;left:12px;top:20px;width:2px;height:calc(100% - 18px);background:#E5DCE6}.sa-timeline li:last-child:after{display:none}
.sa-timeline li.done,.sa-timeline li.current{color:#301934;font-weight:600}.sa-timeline li.done:before{background:#301934}.sa-timeline li.current:before{background:#D4AF37;box-shadow:0 0 0 5px rgba(212,175,55,.25)}
.sa-timeline time{display:block;font-weight:400;font-size:.85rem;color:#6B5E6E}.sa-timeline small{font-weight:500;color:#A8862A;margin-left:8px}.sa-items{color:#6B5E6E;margin:4px 0 0}
@media(max-width:860px){.sa-layout{grid-template-columns:1fr}.sa-basket{position:static}.sa-choices,.sa-grid{grid-template-columns:1fr}}
CSS;
	}
}
Solenne_Hub::init();
