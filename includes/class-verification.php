<?php
/**
 * Reservation email verification.
 *
 * @package Reservation
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Handles pending reservations, verification tokens, and emails.
 */
class RVN_Verification {

	const META_TOKEN   = 'rvn_verification_token';
	const META_EXPIRES = 'rvn_verification_expires';

	/**
	 * Initialize verification hooks.
	 */
	public static function init() {
		add_action( 'template_redirect', array( __CLASS__, 'handle_verify_request' ) );
		add_action( 'rvn_expire_pending_reservations', array( __CLASS__, 'expire_stale_pending' ) );

		if ( ! wp_next_scheduled( 'rvn_expire_pending_reservations' ) ) {
			wp_schedule_event( time(), 'quarterhour', 'rvn_expire_pending_reservations' );
		}

		add_filter( 'cron_schedules', array( __CLASS__, 'add_cron_schedules' ) );
	}

	/**
	 * Register custom cron interval.
	 *
	 * @param array $schedules Cron schedules.
	 * @return array
	 */
	public static function add_cron_schedules( $schedules ) {
		$schedules['quarterhour'] = array(
			'interval' => 15 * MINUTE_IN_SECONDS,
			'display'  => __( 'Every 15 minutes', 'reservation' ),
		);
		return $schedules;
	}

	/**
	 * Clear scheduled cron (on deactivation).
	 */
	public static function clear_scheduled_events() {
		$timestamp = wp_next_scheduled( 'rvn_expire_pending_reservations' );
		if ( $timestamp ) {
			wp_unschedule_event( $timestamp, 'rvn_expire_pending_reservations' );
		}
	}

	/**
	 * Assign verification token to a pending reservation.
	 *
	 * @param int $post_id Reservation post ID.
	 */
	public static function assign_token( $post_id ) {
		$timeout = self::get_timeout_seconds();
		$token   = wp_generate_password( 32, false, false );

		update_post_meta( $post_id, self::META_TOKEN, $token );
		update_post_meta( $post_id, self::META_EXPIRES, time() + $timeout );
	}

	/**
	 * Verification timeout in seconds from settings.
	 *
	 * @return int
	 */
	public static function get_timeout_seconds() {
		$settings = RVN_Settings::get();
		$minutes  = max( 5, min( 1440, (int) $settings['verification_timeout_minutes'] ) );
		return $minutes * MINUTE_IN_SECONDS;
	}

	/**
	 * Build verification URL for email.
	 *
	 * @param string $token Verification token.
	 * @return string
	 */
	public static function get_verification_url( $token ) {
		return add_query_arg( 'rvn_verify', rawurlencode( $token ), home_url( '/' ) );
	}

	/**
	 * Send verification email for a reservation.
	 *
	 * @param int $post_id Reservation post ID.
	 * @return bool
	 */
	public static function send_verification_email( $post_id ) {
		$token = get_post_meta( $post_id, self::META_TOKEN, true );
		if ( ! $token ) {
			return false;
		}

		$email = get_post_meta( $post_id, 'rvn_customer_email', true );
		if ( ! is_email( $email ) ) {
			return false;
		}

		$name      = get_post_meta( $post_id, 'rvn_customer_name', true );
		$date      = get_post_meta( $post_id, 'rvn_date', true );
		$start     = get_post_meta( $post_id, 'rvn_start_time', true );
		$end       = get_post_meta( $post_id, 'rvn_end_time', true );
		$item_id   = (int) get_post_meta( $post_id, 'rvn_item_id', true );
		$item      = $item_id ? get_the_title( $item_id ) : '';
		$verify_url = self::get_verification_url( $token );
		$minutes   = (int) RVN_Settings::get()['verification_timeout_minutes'];

		$subject = sprintf(
			/* translators: %s: site name */
			__( 'Verify your reservation at %s', 'reservation' ),
			get_bloginfo( 'name' )
		);

		$message = sprintf(
			/* translators: 1: guest name, 2: item title, 3: date, 4: start time, 5: end time, 6: minutes, 7: verification URL */
			__(
				"Hello %1\$s,\n\nPlease verify your reservation for %2\$s on %3\$s from %4\$s to %5\$s.\n\nVerify within %6\$d minutes or the slot will be released:\n%7\$s\n\nIf you did not request this, you can ignore this email.",
				'reservation'
			),
			$name,
			$item,
			$date,
			$start,
			$end,
			$minutes,
			$verify_url
		);

		$headers = array( 'Content-Type: text/plain; charset=UTF-8' );

		return (bool) wp_mail( $email, $subject, $message, $headers );
	}

	/**
	 * Whether a reservation currently blocks its time slot.
	 *
	 * @param int $post_id Reservation post ID.
	 * @return bool
	 */
	public static function blocks_slot( $post_id ) {
		$status = get_post_meta( $post_id, 'rvn_status', true ) ?: 'pending';

		if ( 'cancelled' === $status ) {
			return false;
		}

		if ( 'confirmed' === $status ) {
			return true;
		}

		if ( 'pending' === $status ) {
			return ! self::is_expired( $post_id );
		}

		return false;
	}

	/**
	 * Check if pending verification has expired.
	 *
	 * @param int $post_id Reservation post ID.
	 * @return bool
	 */
	public static function is_expired( $post_id ) {
		$expires = (int) get_post_meta( $post_id, self::META_EXPIRES, true );
		if ( ! $expires ) {
			return true;
		}
		return time() >= $expires;
	}

	/**
	 * Verify a reservation by token.
	 *
	 * @param string $token Verification token.
	 * @return array{success:bool,message:string,code?:string}
	 */
	public static function verify_token( $token ) {
		$token = sanitize_text_field( $token );
		if ( ! $token ) {
			return array(
				'success' => false,
				'message' => __( 'Invalid verification link.', 'reservation' ),
				'code'    => 'invalid_token',
			);
		}

		$query = new WP_Query(
			array(
				'post_type'      => RVN_Post_Type::POST_TYPE,
				'post_status'    => 'publish',
				'posts_per_page' => 1,
				'meta_query'     => array(
					array(
						'key'   => self::META_TOKEN,
						'value' => $token,
					),
				),
				'fields'         => 'ids',
			)
		);

		if ( empty( $query->posts ) ) {
			return array(
				'success' => false,
				'message' => __( 'This verification link is invalid or has already been used.', 'reservation' ),
				'code'    => 'not_found',
			);
		}

		$post_id = (int) $query->posts[0];
		$status  = get_post_meta( $post_id, 'rvn_status', true );

		if ( 'confirmed' === $status ) {
			return array(
				'success' => true,
				'message' => __( 'Your reservation is already confirmed.', 'reservation' ),
				'code'    => 'already_confirmed',
			);
		}

		if ( 'cancelled' === $status || self::is_expired( $post_id ) ) {
			self::cancel_reservation( $post_id );
			return array(
				'success' => false,
				'message' => __( 'This verification link has expired and the slot has been released.', 'reservation' ),
				'code'    => 'expired',
			);
		}

		update_post_meta( $post_id, 'rvn_status', 'confirmed' );
		delete_post_meta( $post_id, self::META_TOKEN );
		delete_post_meta( $post_id, self::META_EXPIRES );

		return array(
			'success' => true,
			'message' => __( 'Your reservation has been confirmed. Thank you!', 'reservation' ),
			'code'    => 'confirmed',
		);
	}

	/**
	 * Cancel a reservation and release its slot.
	 *
	 * @param int $post_id Reservation post ID.
	 */
	public static function cancel_reservation( $post_id ) {
		update_post_meta( $post_id, 'rvn_status', 'cancelled' );
		delete_post_meta( $post_id, self::META_TOKEN );
		delete_post_meta( $post_id, self::META_EXPIRES );
	}

	/**
	 * Expire all stale pending reservations.
	 *
	 * @return int Number of reservations expired.
	 */
	public static function expire_stale_pending() {
		$query = new WP_Query(
			array(
				'post_type'      => RVN_Post_Type::POST_TYPE,
				'post_status'    => 'publish',
				'posts_per_page' => -1,
				'meta_query'     => array(
					array(
						'key'   => 'rvn_status',
						'value' => 'pending',
					),
				),
				'fields'         => 'ids',
			)
		);

		$expired = 0;

		foreach ( $query->posts as $post_id ) {
			if ( self::is_expired( $post_id ) ) {
				self::cancel_reservation( $post_id );
				$expired++;
			}
		}

		return $expired;
	}

	/**
	 * Handle front-end verification link.
	 */
	public static function handle_verify_request() {
		if ( empty( $_GET['rvn_verify'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return;
		}

		$token  = sanitize_text_field( wp_unslash( $_GET['rvn_verify'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$result = self::verify_token( $token );

		status_header( $result['success'] ? 200 : 400 );
		nocache_headers();

		$title = $result['success']
			? __( 'Reservation confirmed', 'reservation' )
			: __( 'Verification failed', 'reservation' );

		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo '<!DOCTYPE html><html><head><meta charset="utf-8"><title>' . esc_html( $title ) . '</title></head><body style="font-family:sans-serif;max-width:36em;margin:3rem auto;padding:0 1rem;"><h1>' . esc_html( $title ) . '</h1><p>' . esc_html( $result['message'] ) . '</p><p><a href="' . esc_url( home_url( '/' ) ) . '">' . esc_html__( 'Back to site', 'reservation' ) . '</a></p></body></html>';
		exit;
	}
}
