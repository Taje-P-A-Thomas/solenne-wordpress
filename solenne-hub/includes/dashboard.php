<?php
/**
 * Solenne Hub: the dashboard screens for orders and bookings (details, status box and list columns).
 * Used by the Solenne_Hub class in solenne-hub.php.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

trait Solenne_Hub_Dashboard {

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
}
