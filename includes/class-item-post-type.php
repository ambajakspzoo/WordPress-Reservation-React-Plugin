<?php
/**
 * Reservable items custom post type (cars, rooms, etc.).
 *
 * @package Reservation
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers and manages reservable items.
 */
class RVN_Item_Post_Type {

	const POST_TYPE = 'rvn_item';

	/**
	 * Register the custom post type.
	 */
	public static function register() {
		register_post_type(
			self::POST_TYPE,
			array(
				'labels'              => array(
					'name'               => __( 'Reservation Items', 'reservation' ),
					'singular_name'      => __( 'Reservation Item', 'reservation' ),
					'add_new'            => __( 'Add Item', 'reservation' ),
					'add_new_item'       => __( 'Add New Item', 'reservation' ),
					'edit_item'          => __( 'Edit Item', 'reservation' ),
					'new_item'           => __( 'New Item', 'reservation' ),
					'view_item'          => __( 'View Item', 'reservation' ),
					'search_items'       => __( 'Search Items', 'reservation' ),
					'not_found'          => __( 'No items found.', 'reservation' ),
					'not_found_in_trash' => __( 'No items found in Trash.', 'reservation' ),
					'all_items'          => __( 'All Items', 'reservation' ),
					'menu_name'          => __( 'Items', 'reservation' ),
				),
				'public'              => true,
				'show_ui'             => true,
				'show_in_menu'        => 'rvn-reservations',
				'show_in_rest'        => true,
				'has_archive'         => false,
				'menu_icon'           => 'dashicons-car',
				'capability_type'     => 'post',
				'map_meta_cap'        => true,
				'supports'            => array( 'title', 'editor', 'thumbnail', 'excerpt', 'page-attributes' ),
				'rewrite'             => array( 'slug' => 'reservation-item' ),
				'exclude_from_search' => true,
			)
		);

		add_action( 'rest_api_init', array( __CLASS__, 'register_rest_fields' ) );
		add_action( 'add_meta_boxes', array( __CLASS__, 'add_meta_boxes' ) );
		add_action( 'save_post_' . self::POST_TYPE, array( __CLASS__, 'save_config' ) );
	}

	/**
	 * Register item availability meta box.
	 */
	public static function add_meta_boxes() {
		add_meta_box(
			'rvn_item_availability',
			__( 'Availability & Durations', 'reservation' ),
			array( __CLASS__, 'render_config_meta_box' ),
			self::POST_TYPE,
			'normal',
			'high'
		);
	}

	/**
	 * Render per-item availability settings.
	 *
	 * @param WP_Post $post Post object.
	 */
	public static function render_config_meta_box( $post ) {
		wp_nonce_field( 'rvn_save_item_config', 'rvn_item_config_nonce' );

		$config       = RVN_Item_Settings::get_for_item( $post->ID );
		$days         = RVN_Settings::day_labels();
		$pool         = RVN_Settings::get_duration_pool();
		$options      = RVN_Item_Settings::build_duration_options( $config );
		?>
		<div class="rvn-item-config">
			<table class="form-table">
				<tr>
					<th scope="row"><?php esc_html_e( 'Available days', 'reservation' ); ?></th>
					<td>
						<fieldset class="rvn-days">
							<?php foreach ( $days as $day_num => $label ) : ?>
								<label>
									<input
										type="checkbox"
										name="rvn_item_config[available_days][]"
										value="<?php echo esc_attr( $day_num ); ?>"
										<?php checked( in_array( $day_num, $config['available_days'], true ) ); ?>
									/>
									<?php echo esc_html( $label ); ?>
								</label>
							<?php endforeach; ?>
						</fieldset>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Available hours', 'reservation' ); ?></th>
					<td>
						<label>
							<?php esc_html_e( 'From', 'reservation' ); ?>
							<input type="time" name="rvn_item_config[start_time]" value="<?php echo esc_attr( $config['start_time'] ); ?>" />
						</label>
						<label>
							<?php esc_html_e( 'To', 'reservation' ); ?>
							<input type="time" name="rvn_item_config[end_time]" value="<?php echo esc_attr( $config['end_time'] ); ?>" />
						</label>
					</td>
				</tr>
				<tr>
					<th scope="row">
						<label for="rvn_item_slot_interval"><?php esc_html_e( 'Slot interval', 'reservation' ); ?></label>
					</th>
					<td>
						<input
							type="number"
							id="rvn_item_slot_interval"
							name="rvn_item_config[slot_interval]"
							value="<?php echo esc_attr( $config['slot_interval'] ); ?>"
							min="15"
							max="480"
							step="15"
						/>
						<span><?php esc_html_e( 'minutes', 'reservation' ); ?></span>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Duration options', 'reservation' ); ?></th>
					<td>
						<?php if ( empty( $pool ) ) : ?>
							<p class="description">
								<?php
								printf(
									/* translators: %s: settings page link */
									esc_html__( 'No duration options are enabled yet. Configure them under %s.', 'reservation' ),
									'<a href="' . esc_url( admin_url( 'admin.php?page=rvn-settings' ) ) . '">' . esc_html__( 'Reservation Settings', 'reservation' ) . '</a>'
								);
								?>
							</p>
						<?php else : ?>
							<fieldset class="rvn-item-durations">
								<legend class="screen-reader-text"><?php esc_html_e( 'Duration options for this item', 'reservation' ); ?></legend>
								<?php foreach ( $pool as $option ) : ?>
									<label>
										<input
											type="checkbox"
											name="rvn_item_config[enabled_durations][]"
											value="<?php echo esc_attr( $option['value'] ); ?>"
											<?php checked( in_array( $option['value'], $config['enabled_durations'], true ) ); ?>
										/>
										<?php echo esc_html( $option['label'] ); ?>
										<?php if ( ! empty( $option['minutes'] ) ) : ?>
											<span class="description">(<?php echo esc_html( $option['minutes'] . ' min' ); ?>)</span>
										<?php endif; ?>
									</label>
								<?php endforeach; ?>
							</fieldset>
							<p class="description">
								<?php esc_html_e( 'Choose which global duration options visitors can book for this item.', 'reservation' ); ?>
							</p>
						<?php endif; ?>
					</td>
				</tr>
				<tr>
					<th scope="row">
						<label for="rvn_item_default_duration"><?php esc_html_e( 'Default duration', 'reservation' ); ?></label>
					</th>
					<td>
						<select id="rvn_item_default_duration" name="rvn_item_config[default_duration]" class="rvn-default-duration">
							<?php foreach ( $options as $option ) : ?>
								<option value="<?php echo esc_attr( $option['value'] ); ?>" <?php selected( $config['default_duration'], $option['value'] ); ?>>
									<?php echo esc_html( $option['label'] ); ?>
								</option>
							<?php endforeach; ?>
						</select>
					</td>
				</tr>
			</table>
		</div>
		<?php
	}

	/**
	 * Save item config meta.
	 *
	 * @param int $post_id Post ID.
	 */
	public static function save_config( $post_id ) {
		if ( ! isset( $_POST['rvn_item_config_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['rvn_item_config_nonce'] ) ), 'rvn_save_item_config' ) ) {
			return;
		}

		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}

		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		if ( empty( $_POST['rvn_item_config'] ) || ! is_array( $_POST['rvn_item_config'] ) ) {
			return;
		}

		$config = RVN_Item_Settings::sanitize( wp_unslash( $_POST['rvn_item_config'] ) );
		update_post_meta( $post_id, RVN_Item_Settings::META_KEY, $config );
	}

	/**
	 * Expose featured image URL in REST.
	 */
	public static function register_rest_fields() {
		register_rest_field(
			self::POST_TYPE,
			'featured_image_url',
			array(
				'get_callback' => array( __CLASS__, 'get_featured_image_url' ),
				'schema'       => array(
					'type'    => 'string',
					'context' => array( 'view', 'edit' ),
				),
			)
		);
	}

	/**
	 * Get featured image URL for REST.
	 *
	 * @param array $post Post data.
	 * @return string
	 */
	public static function get_featured_image_url( $post ) {
		$image_id = get_post_thumbnail_id( $post['id'] );
		if ( ! $image_id ) {
			return '';
		}
		$url = wp_get_attachment_image_url( $image_id, 'medium' );
		return $url ? $url : '';
	}

	/**
	 * Get all published reservable items.
	 *
	 * @return array
	 */
	public static function get_all() {
		$query = new WP_Query(
			array(
				'post_type'      => self::POST_TYPE,
				'post_status'    => 'publish',
				'posts_per_page' => -1,
				'orderby'        => 'menu_order title',
				'order'          => 'ASC',
			)
		);

		$items = array();

		foreach ( $query->posts as $post ) {
			$items[] = self::format_item( $post );
		}

		return $items;
	}

	/**
	 * Get a single item by ID.
	 *
	 * @param int $item_id Item post ID.
	 * @return array|null
	 */
	public static function get( $item_id ) {
		$post = get_post( $item_id );

		if ( ! $post || self::POST_TYPE !== $post->post_type || 'publish' !== $post->post_status ) {
			return null;
		}

		return self::format_item( $post );
	}

	/**
	 * Format item for API responses.
	 *
	 * @param WP_Post $post Post object.
	 * @return array
	 */
	public static function format_item( $post ) {
		$image_id = get_post_thumbnail_id( $post->ID );
		$image    = $image_id ? wp_get_attachment_image_url( $image_id, 'medium' ) : '';

		return array(
			'id'                 => $post->ID,
			'title'              => get_the_title( $post ),
			'excerpt'            => get_the_excerpt( $post ),
			'featured_image_url' => $image ? $image : '',
		);
	}

	/**
	 * Seed demo items if none exist.
	 */
	public static function seed_defaults() {
		$existing = get_posts(
			array(
				'post_type'      => self::POST_TYPE,
				'post_status'    => 'any',
				'posts_per_page' => 1,
				'fields'         => 'ids',
			)
		);

		if ( ! empty( $existing ) ) {
			return;
		}

		$defaults = array(
			array(
				'title'   => __( 'Compact Car', 'reservation' ),
				'content' => __( 'Fuel-efficient compact car, ideal for city trips.', 'reservation' ),
			),
			array(
				'title'   => __( 'SUV', 'reservation' ),
				'content' => __( 'Spacious SUV with room for the whole family.', 'reservation' ),
			),
			array(
				'title'   => __( 'Electric Vehicle', 'reservation' ),
				'content' => __( 'Zero-emission electric vehicle for eco-friendly travel.', 'reservation' ),
			),
		);

		foreach ( $defaults as $index => $item ) {
			$post_id = wp_insert_post(
				array(
					'post_type'    => self::POST_TYPE,
					'post_title'   => $item['title'],
					'post_content' => $item['content'],
					'post_status'  => 'publish',
					'menu_order'   => $index,
				)
			);

			if ( $post_id && ! is_wp_error( $post_id ) ) {
				update_post_meta( $post_id, RVN_Item_Settings::META_KEY, RVN_Item_Settings::defaults() );
			}
		}
	}
}
