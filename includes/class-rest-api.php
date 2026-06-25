<?php
/**
 * REST API endpoints for reservations.
 *
 * @package Reservation
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers reservation REST routes.
 */
class RVN_REST_API {

	const NAMESPACE = 'reservation/v1';

	/**
	 * Initialize REST routes.
	 */
	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'register_routes' ) );
	}

	/**
	 * Register routes.
	 */
	public static function register_routes() {
		register_rest_route(
			self::NAMESPACE,
			'/settings',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( __CLASS__, 'get_settings' ),
				'permission_callback' => '__return_true',
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/items',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( __CLASS__, 'get_items' ),
				'permission_callback' => '__return_true',
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/items/(?P<id>\d+)/config',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( __CLASS__, 'get_item_config' ),
				'permission_callback' => '__return_true',
				'args'                => array(
					'id' => array(
						'required'          => true,
						'type'              => 'integer',
						'sanitize_callback' => 'absint',
					),
				),
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/availability',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( __CLASS__, 'get_availability' ),
				'permission_callback' => '__return_true',
				'args'                => array(
					'year' => array(
						'required'          => true,
						'type'              => 'integer',
						'sanitize_callback' => 'absint',
					),
					'month' => array(
						'required'          => true,
						'type'              => 'integer',
						'sanitize_callback' => 'absint',
					),
					'item_id' => array(
						'required'          => true,
						'type'              => 'integer',
						'sanitize_callback' => 'absint',
					),
				),
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/slots',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( __CLASS__, 'get_slots' ),
				'permission_callback' => '__return_true',
				'args'                => array(
					'date' => array(
						'required'          => true,
						'type'              => 'string',
						'sanitize_callback' => 'sanitize_text_field',
					),
					'item_id' => array(
						'required'          => true,
						'type'              => 'integer',
						'sanitize_callback' => 'absint',
					),
					'duration' => array(
						'required'          => false,
						'type'              => 'string',
						'sanitize_callback' => 'sanitize_text_field',
					),
				),
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/verify',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( __CLASS__, 'verify_reservation' ),
				'permission_callback' => '__return_true',
				'args'                => array(
					'token' => array(
						'required'          => true,
						'type'              => 'string',
						'sanitize_callback' => 'sanitize_text_field',
					),
				),
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/book',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( __CLASS__, 'create_booking' ),
				'permission_callback' => '__return_true',
				'args'                => array(
					'item_id' => array(
						'required'          => true,
						'type'              => 'integer',
						'sanitize_callback' => 'absint',
					),
					'name' => array(
						'required'          => true,
						'type'              => 'string',
						'sanitize_callback' => 'sanitize_text_field',
					),
					'email' => array(
						'required'          => true,
						'type'              => 'string',
						'sanitize_callback' => 'sanitize_email',
					),
					'phone' => array(
						'required'          => true,
						'type'              => 'string',
						'sanitize_callback' => array( 'RVN_Post_Type', 'sanitize_phone' ),
					),
					'date' => array(
						'required'          => true,
						'type'              => 'string',
						'sanitize_callback' => 'sanitize_text_field',
					),
					'start_time' => array(
						'required'          => true,
						'type'              => 'string',
						'sanitize_callback' => 'sanitize_text_field',
					),
					'duration' => array(
						'required'          => true,
						'type'              => 'string',
						'sanitize_callback' => 'sanitize_text_field',
					),
				),
			)
		);
	}

	/**
	 * GET /settings
	 *
	 * @return WP_REST_Response
	 */
	public static function get_settings() {
		return rest_ensure_response( RVN_Settings::get_public_settings() );
	}

	/**
	 * GET /items
	 *
	 * @return WP_REST_Response
	 */
	public static function get_items() {
		return rest_ensure_response( RVN_Item_Post_Type::get_all() );
	}

	/**
	 * GET /items/{id}/config
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function get_item_config( $request ) {
		$item_id = (int) $request['id'];

		if ( ! RVN_Item_Post_Type::get( $item_id ) ) {
			return new WP_Error( 'invalid_item', __( 'Invalid reservation item.', 'reservation' ), array( 'status' => 404 ) );
		}

		return rest_ensure_response( RVN_Item_Settings::get_public_config( $item_id ) );
	}

	/**
	 * GET /availability
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function get_availability( $request ) {
		$year    = (int) $request['year'];
		$month   = (int) $request['month'];
		$item_id = (int) $request['item_id'];

		if ( $month < 1 || $month > 12 ) {
			return new WP_Error( 'invalid_month', __( 'Invalid month.', 'reservation' ), array( 'status' => 400 ) );
		}

		if ( ! RVN_Item_Post_Type::get( $item_id ) ) {
			return new WP_Error( 'invalid_item', __( 'Invalid reservation item.', 'reservation' ), array( 'status' => 404 ) );
		}

		$dates = RVN_Availability::get_available_dates( $year, $month, $item_id );

		return rest_ensure_response(
			array(
				'year'    => $year,
				'month'   => $month,
				'item_id' => $item_id,
				'dates'   => $dates,
			)
		);
	}

	/**
	 * GET /slots
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function get_slots( $request ) {
		$date    = $request['date'];
		$item_id = (int) $request['item_id'];

		if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) ) {
			return new WP_Error( 'invalid_date', __( 'Invalid date format.', 'reservation' ), array( 'status' => 400 ) );
		}

		if ( ! RVN_Item_Post_Type::get( $item_id ) ) {
			return new WP_Error( 'invalid_item', __( 'Invalid reservation item.', 'reservation' ), array( 'status' => 404 ) );
		}

		$duration = $request['duration'] ?: RVN_Item_Settings::get_for_item( $item_id )['default_duration'];
		$slots    = RVN_Availability::get_slots_for_duration( $date, $duration, $item_id );

		return rest_ensure_response(
			array(
				'date'     => $date,
				'item_id'  => $item_id,
				'duration' => $duration,
				'slots'    => $slots,
			)
		);
	}

	/**
	 * GET /verify
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response
	 */
	public static function verify_reservation( $request ) {
		$result = RVN_Verification::verify_token( $request['token'] );
		$status = $result['success'] ? 200 : 400;

		return new WP_REST_Response( $result, $status );
	}

	/**
	 * POST /book
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function create_booking( $request ) {
		$item_id  = (int) $request['item_id'];
		$name     = $request['name'];
		$email    = $request['email'];
		$phone    = $request['phone'] ?? '';
		$date     = $request['date'];
		$start    = $request['start_time'];
		$duration = $request['duration'];

		if ( ! RVN_Item_Post_Type::get( $item_id ) ) {
			return new WP_Error( 'invalid_item', __( 'Invalid reservation item.', 'reservation' ), array( 'status' => 404 ) );
		}

		if ( ! is_email( $email ) ) {
			return new WP_Error( 'invalid_email', __( 'Please provide a valid email address.', 'reservation' ), array( 'status' => 400 ) );
		}

		if ( '' === $phone ) {
			return new WP_Error( 'invalid_phone', __( 'Please provide a phone number.', 'reservation' ), array( 'status' => 400 ) );
		}

		if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) ) {
			return new WP_Error( 'invalid_date', __( 'Invalid date format.', 'reservation' ), array( 'status' => 400 ) );
		}

		$valid_durations = wp_list_pluck( RVN_Item_Settings::build_duration_options( RVN_Item_Settings::get_for_item( $item_id ) ), 'value' );
		if ( ! in_array( $duration, $valid_durations, true ) ) {
			return new WP_Error( 'invalid_duration', __( 'Invalid duration selected.', 'reservation' ), array( 'status' => 400 ) );
		}

		if ( ! RVN_Availability::can_book( $date, $start, $duration, $item_id ) ) {
			return new WP_Error( 'slot_unavailable', __( 'This time slot is no longer available.', 'reservation' ), array( 'status' => 409 ) );
		}

		$end_time = RVN_Availability::calculate_end_time( $start, $duration, null, $item_id );

		$post_id = RVN_Post_Type::create(
			array(
				'item_id'    => $item_id,
				'name'       => $name,
				'email'      => $email,
				'phone'      => $phone,
				'date'       => $date,
				'start_time' => $start,
				'end_time'   => $end_time,
				'duration'   => $duration,
			)
		);

		if ( is_wp_error( $post_id ) ) {
			return $post_id;
		}

		RVN_Verification::send_verification_email( $post_id );

		$minutes = (int) RVN_Settings::get()['verification_timeout_minutes'];

		return rest_ensure_response(
			array(
				'success' => true,
				'id'      => $post_id,
				'pending' => true,
				'message' => sprintf(
					/* translators: %d: number of minutes to verify */
					__( 'Check your email to verify your reservation within %d minutes.', 'reservation' ),
					$minutes
				),
			)
		);
	}
}
