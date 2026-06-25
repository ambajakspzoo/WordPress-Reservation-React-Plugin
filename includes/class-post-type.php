<?php
/**
 * Reservation custom post type.
 *
 * @package Reservation
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers and manages the reservation CPT.
 */
class RVN_Post_Type {

	const POST_TYPE = 'rvn_reservation';

	/**
	 * Register the custom post type.
	 */
	public static function register() {
		register_post_type(
			self::POST_TYPE,
			array(
				'labels'              => array(
					'name'               => __( 'Bookings', 'reservation' ),
					'singular_name'      => __( 'Booking', 'reservation' ),
					'add_new'            => __( 'Add Booking', 'reservation' ),
					'add_new_item'       => __( 'Add New Booking', 'reservation' ),
					'edit_item'          => __( 'Edit Booking', 'reservation' ),
					'new_item'           => __( 'New Booking', 'reservation' ),
					'view_item'          => __( 'View Booking', 'reservation' ),
					'search_items'       => __( 'Search Bookings', 'reservation' ),
					'not_found'          => __( 'No bookings found.', 'reservation' ),
					'not_found_in_trash' => __( 'No bookings found in Trash.', 'reservation' ),
					'all_items'          => __( 'All Bookings', 'reservation' ),
					'menu_name'          => __( 'Bookings', 'reservation' ),
				),
				'public'              => false,
				'show_ui'             => true,
				'show_in_menu'        => 'rvn-reservations',
				'show_in_rest'        => true,
				'has_archive'         => false,
				'capability_type'     => 'post',
				'map_meta_cap'        => true,
				'supports'            => array( 'title' ),
				'exclude_from_search' => true,
			)
		);

		add_filter( 'manage_' . self::POST_TYPE . '_posts_columns', array( __CLASS__, 'list_columns' ) );
		add_action( 'manage_' . self::POST_TYPE . '_posts_custom_column', array( __CLASS__, 'render_column' ), 10, 2 );
		add_filter( 'manage_edit-' . self::POST_TYPE . '_sortable_columns', array( __CLASS__, 'sortable_columns' ) );
		add_action( 'pre_get_posts', array( __CLASS__, 'sort_by_date' ) );
		add_action( 'add_meta_boxes', array( __CLASS__, 'add_meta_boxes' ) );
		add_action( 'save_post_' . self::POST_TYPE, array( __CLASS__, 'save_meta' ) );
	}

	/**
	 * Register meta boxes for reservation details.
	 */
	public static function add_meta_boxes() {
		add_meta_box(
			'rvn_reservation_details',
			__( 'Reservation Details', 'reservation' ),
			array( __CLASS__, 'render_meta_box' ),
			self::POST_TYPE,
			'normal',
			'high'
		);
	}

	/**
	 * Render reservation meta box.
	 *
	 * @param WP_Post $post Post object.
	 */
	public static function render_meta_box( $post ) {
		wp_nonce_field( 'rvn_save_reservation', 'rvn_reservation_nonce' );

		$fields = array(
			'rvn_item_id'         => get_post_meta( $post->ID, 'rvn_item_id', true ),
			'rvn_date'            => get_post_meta( $post->ID, 'rvn_date', true ),
			'rvn_start_time'      => get_post_meta( $post->ID, 'rvn_start_time', true ),
			'rvn_end_time'        => get_post_meta( $post->ID, 'rvn_end_time', true ),
			'rvn_duration'        => get_post_meta( $post->ID, 'rvn_duration', true ),
			'rvn_customer_email'  => get_post_meta( $post->ID, 'rvn_customer_email', true ),
			'rvn_customer_phone'  => get_post_meta( $post->ID, 'rvn_customer_phone', true ),
			'rvn_status'          => get_post_meta( $post->ID, 'rvn_status', true ) ?: 'pending',
		);
		?>
		<table class="form-table">
			<tr>
				<th><label for="rvn_item_id"><?php esc_html_e( 'Item', 'reservation' ); ?></label></th>
				<td>
					<select id="rvn_item_id" name="rvn_item_id">
						<option value=""><?php esc_html_e( '— Select item —', 'reservation' ); ?></option>
						<?php
						$items = RVN_Item_Post_Type::get_all();
						foreach ( $items as $item ) :
							?>
							<option value="<?php echo esc_attr( $item['id'] ); ?>" <?php selected( (int) $fields['rvn_item_id'], $item['id'] ); ?>>
								<?php echo esc_html( $item['title'] ); ?>
							</option>
						<?php endforeach; ?>
					</select>
				</td>
			</tr>
			<tr>
				<th><label for="rvn_date"><?php esc_html_e( 'Date', 'reservation' ); ?></label></th>
				<td><input type="date" id="rvn_date" name="rvn_date" value="<?php echo esc_attr( $fields['rvn_date'] ); ?>" class="regular-text" /></td>
			</tr>
			<tr>
				<th><label for="rvn_start_time"><?php esc_html_e( 'Start time', 'reservation' ); ?></label></th>
				<td><input type="time" id="rvn_start_time" name="rvn_start_time" value="<?php echo esc_attr( $fields['rvn_start_time'] ); ?>" /></td>
			</tr>
			<tr>
				<th><label for="rvn_end_time"><?php esc_html_e( 'End time', 'reservation' ); ?></label></th>
				<td><input type="time" id="rvn_end_time" name="rvn_end_time" value="<?php echo esc_attr( $fields['rvn_end_time'] ); ?>" /></td>
			</tr>
			<tr>
				<th><label for="rvn_duration"><?php esc_html_e( 'Duration', 'reservation' ); ?></label></th>
				<td><input type="text" id="rvn_duration" name="rvn_duration" value="<?php echo esc_attr( $fields['rvn_duration'] ); ?>" class="regular-text" /></td>
			</tr>
			<tr>
				<th><label for="rvn_customer_email"><?php esc_html_e( 'Email', 'reservation' ); ?></label></th>
				<td><input type="email" id="rvn_customer_email" name="rvn_customer_email" value="<?php echo esc_attr( $fields['rvn_customer_email'] ); ?>" class="regular-text" /></td>
			</tr>
			<tr>
				<th><label for="rvn_customer_phone"><?php esc_html_e( 'Phone', 'reservation' ); ?></label></th>
				<td><input type="tel" id="rvn_customer_phone" name="rvn_customer_phone" value="<?php echo esc_attr( $fields['rvn_customer_phone'] ); ?>" class="regular-text" inputmode="numeric" pattern="[0-9]+" required /></td>
			</tr>
			<tr>
				<th><label for="rvn_status"><?php esc_html_e( 'Status', 'reservation' ); ?></label></th>
				<td>
					<select id="rvn_status" name="rvn_status">
						<option value="confirmed" <?php selected( $fields['rvn_status'], 'confirmed' ); ?>><?php esc_html_e( 'Confirmed', 'reservation' ); ?></option>
						<option value="pending" <?php selected( $fields['rvn_status'], 'pending' ); ?>><?php esc_html_e( 'Pending', 'reservation' ); ?></option>
						<option value="cancelled" <?php selected( $fields['rvn_status'], 'cancelled' ); ?>><?php esc_html_e( 'Cancelled', 'reservation' ); ?></option>
					</select>
				</td>
			</tr>
		</table>
		<?php
	}

	/**
	 * Save reservation meta fields.
	 *
	 * @param int $post_id Post ID.
	 */
	public static function save_meta( $post_id ) {
		if ( ! isset( $_POST['rvn_reservation_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['rvn_reservation_nonce'] ) ), 'rvn_save_reservation' ) ) {
			return;
		}

		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}

		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		$meta_fields = array(
			'rvn_item_id'        => 'absint',
			'rvn_date'           => 'sanitize_text_field',
			'rvn_start_time'     => 'sanitize_text_field',
			'rvn_end_time'       => 'sanitize_text_field',
			'rvn_duration'       => 'sanitize_text_field',
			'rvn_customer_email' => 'sanitize_email',
			'rvn_customer_phone' => array( __CLASS__, 'sanitize_phone' ),
			'rvn_status'         => 'sanitize_text_field',
		);

		foreach ( $meta_fields as $key => $callback ) {
			if ( isset( $_POST[ $key ] ) ) {
				update_post_meta( $post_id, $key, call_user_func( $callback, wp_unslash( $_POST[ $key ] ) ) );
			}
		}

		if ( isset( $_POST['post_title'] ) ) {
			update_post_meta( $post_id, 'rvn_customer_name', sanitize_text_field( wp_unslash( $_POST['post_title'] ) ) );
		}
	}

	/**
	 * Custom admin list columns.
	 *
	 * @param array $columns Existing columns.
	 * @return array
	 */
	public static function list_columns( $columns ) {
		return array(
			'cb'           => $columns['cb'],
			'title'        => __( 'Guest', 'reservation' ),
			'rvn_item'     => __( 'Item', 'reservation' ),
			'rvn_date'     => __( 'Date', 'reservation' ),
			'rvn_time' => __( 'Time', 'reservation' ),
			'rvn_duration' => __( 'Duration', 'reservation' ),
			'rvn_email' => __( 'Email', 'reservation' ),
			'rvn_status' => __( 'Status', 'reservation' ),
			'date'     => __( 'Booked', 'reservation' ),
		);
	}

	/**
	 * Render custom column content.
	 *
	 * @param string $column  Column key.
	 * @param int    $post_id Post ID.
	 */
	public static function render_column( $column, $post_id ) {
		switch ( $column ) {
			case 'rvn_item':
				$item_id = (int) get_post_meta( $post_id, 'rvn_item_id', true );
				if ( $item_id ) {
					echo esc_html( get_the_title( $item_id ) );
				}
				break;
			case 'rvn_date':
				echo esc_html( get_post_meta( $post_id, 'rvn_date', true ) );
				break;
			case 'rvn_time':
				$start = get_post_meta( $post_id, 'rvn_start_time', true );
				$end   = get_post_meta( $post_id, 'rvn_end_time', true );
				if ( $start && $end ) {
					echo esc_html( $start . ' – ' . $end );
				} elseif ( $start ) {
					echo esc_html( $start );
				}
				break;
			case 'rvn_duration':
				$item_id = (int) get_post_meta( $post_id, 'rvn_item_id', true );
				echo esc_html( self::format_duration_label( get_post_meta( $post_id, 'rvn_duration', true ), $item_id ) );
				break;
			case 'rvn_email':
				$email = get_post_meta( $post_id, 'rvn_customer_email', true );
				if ( $email ) {
					echo '<a href="mailto:' . esc_attr( $email ) . '">' . esc_html( $email ) . '</a>';
				}
				break;
			case 'rvn_status':
				$status = get_post_meta( $post_id, 'rvn_status', true ) ?: 'pending';
				echo '<span class="rvn-status rvn-status--' . esc_attr( $status ) . '">' . esc_html( ucfirst( $status ) ) . '</span>';
				break;
		}
	}

	/**
	 * Sortable columns.
	 *
	 * @param array $columns Sortable columns.
	 * @return array
	 */
	public static function sortable_columns( $columns ) {
		$columns['rvn_date'] = 'rvn_date';
		return $columns;
	}

	/**
	 * Sort list table by reservation date meta.
	 *
	 * @param WP_Query $query Query object.
	 */
	public static function sort_by_date( $query ) {
		if ( ! is_admin() || ! $query->is_main_query() ) {
			return;
		}

		if ( self::POST_TYPE !== $query->get( 'post_type' ) ) {
			return;
		}

		if ( 'rvn_date' === $query->get( 'orderby' ) ) {
			$query->set( 'meta_key', 'rvn_date' );
			$query->set( 'orderby', 'meta_value' );
		}
	}

	/**
	 * Sanitize phone to digits only.
	 *
	 * @param string $phone Phone number.
	 * @return string
	 */
	public static function sanitize_phone( $phone ) {
		return preg_replace( '/\D+/', '', (string) $phone );
	}

	/**
	 * Create a reservation post.
	 *
	 * @param array $data Reservation data.
	 * @return int|WP_Error Post ID or error.
	 */
	public static function create( $data ) {
		$post_id = wp_insert_post(
			array(
				'post_type'   => self::POST_TYPE,
				'post_title'  => sanitize_text_field( $data['name'] ),
				'post_status' => 'publish',
			),
			true
		);

		if ( is_wp_error( $post_id ) ) {
			return $post_id;
		}

		update_post_meta( $post_id, 'rvn_item_id', absint( $data['item_id'] ) );
		update_post_meta( $post_id, 'rvn_date', sanitize_text_field( $data['date'] ) );
		update_post_meta( $post_id, 'rvn_start_time', sanitize_text_field( $data['start_time'] ) );
		update_post_meta( $post_id, 'rvn_end_time', sanitize_text_field( $data['end_time'] ) );
		update_post_meta( $post_id, 'rvn_duration', sanitize_text_field( $data['duration'] ) );
		update_post_meta( $post_id, 'rvn_customer_name', sanitize_text_field( $data['name'] ) );
		update_post_meta( $post_id, 'rvn_customer_email', sanitize_email( $data['email'] ) );
		update_post_meta( $post_id, 'rvn_customer_phone', self::sanitize_phone( $data['phone'] ?? '' ) );

		$status = ! empty( $data['status'] ) ? sanitize_text_field( $data['status'] ) : 'pending';
		update_post_meta( $post_id, 'rvn_status', $status );

		if ( 'pending' === $status ) {
			RVN_Verification::assign_token( $post_id );
		}

		return $post_id;
	}

	/**
	 * Get reservations for a specific date and item.
	 *
	 * @param string   $date    Date in Y-m-d format.
	 * @param int|null $item_id Reservable item ID.
	 * @return array
	 */
	public static function get_for_date( $date, $item_id = null ) {
		RVN_Verification::expire_stale_pending();

		$meta_query = array(
			'relation' => 'AND',
			array(
				'key'   => 'rvn_date',
				'value' => $date,
			),
			array(
				'key'     => 'rvn_status',
				'value'   => 'cancelled',
				'compare' => '!=',
			),
		);

		if ( $item_id ) {
			$meta_query[] = array(
				'key'   => 'rvn_item_id',
				'value' => absint( $item_id ),
			);
		}

		$query = new WP_Query(
			array(
				'post_type'      => self::POST_TYPE,
				'post_status'    => 'publish',
				'posts_per_page' => -1,
				'meta_query'     => $meta_query,
				'fields'         => 'ids',
			)
		);

		$reservations = array();

		foreach ( $query->posts as $post_id ) {
			if ( ! RVN_Verification::blocks_slot( $post_id ) ) {
				continue;
			}

			$reservations[] = array(
				'id'         => $post_id,
				'item_id'    => (int) get_post_meta( $post_id, 'rvn_item_id', true ),
				'date'       => get_post_meta( $post_id, 'rvn_date', true ),
				'start_time' => get_post_meta( $post_id, 'rvn_start_time', true ),
				'end_time'   => get_post_meta( $post_id, 'rvn_end_time', true ),
				'duration'   => get_post_meta( $post_id, 'rvn_duration', true ),
			);
		}

		return $reservations;
	}

	/**
	 * Format duration value for display.
	 *
	 * @param string   $duration Duration value.
	 * @param int|null $item_id  Item ID for custom labels.
	 * @return string
	 */
	public static function format_duration_label( $duration, $item_id = null ) {
		unset( $item_id );
		return RVN_Settings::get_duration_label( $duration );
	}
}
