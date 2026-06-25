<?php
/**
 * Admin UI for the Reservation plugin.
 *
 * @package Reservation
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Admin menus, settings page, and styles.
 */
class RVN_Admin {

	/**
	 * Initialize admin hooks.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'register_menus' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ) );
	}

	/**
	 * Register admin menu pages.
	 */
	public static function register_menus() {
		add_menu_page(
			__( 'Reservations', 'reservation' ),
			__( 'Reservations', 'reservation' ),
			'edit_posts',
			'rvn-reservations',
			array( __CLASS__, 'render_list_redirect' ),
			'dashicons-calendar-alt',
			25
		);

		add_submenu_page(
			'rvn-reservations',
			__( 'Reservation Settings', 'reservation' ),
			__( 'Settings', 'reservation' ),
			'manage_options',
			'rvn-settings',
			array( __CLASS__, 'render_settings_page' )
		);
	}

	/**
	 * Redirect top-level menu to CPT list.
	 */
	public static function render_list_redirect() {
		wp_safe_redirect( admin_url( 'edit.php?post_type=' . RVN_Item_Post_Type::POST_TYPE ) );
		exit;
	}

	/**
	 * Enqueue admin styles on plugin pages.
	 *
	 * @param string $hook Current admin page hook.
	 */
	public static function enqueue_assets( $hook ) {
		$screen = get_current_screen();

		if (
			( $screen && in_array( $screen->post_type, array( RVN_Post_Type::POST_TYPE, RVN_Item_Post_Type::POST_TYPE ), true ) ) ||
			'toplevel_page_rvn-reservations' === $hook ||
			'reservations_page_rvn-settings' === $hook
		) {
			wp_enqueue_style(
				'rvn-admin',
				RVN_PLUGIN_URL . 'assets/css/admin.css',
				array(),
				RVN_VERSION
			);
		}

		if ( 'reservations_page_rvn-settings' === $hook ) {
			wp_enqueue_script(
				'rvn-global-settings',
				RVN_PLUGIN_URL . 'assets/js/global-settings.js',
				array(),
				RVN_VERSION,
				true
			);
		}

		if ( $screen && RVN_Item_Post_Type::POST_TYPE === $screen->post_type && in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
			wp_enqueue_script(
				'rvn-item-settings',
				RVN_PLUGIN_URL . 'assets/js/item-settings.js',
				array(),
				RVN_VERSION,
				true
			);
		}
	}

	/**
	 * Render the settings page.
	 */
	public static function render_settings_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$settings         = RVN_Settings::get();
		$presets          = RVN_Settings::preset_options();
		$custom_json      = wp_json_encode( $settings['custom_durations'] );
		$enabled_custom   = $settings['enabled_custom_durations'];
		$option_key       = RVN_Settings::OPTION_KEY;
		?>
		<div class="wrap rvn-settings">
			<h1><?php esc_html_e( 'Reservation Settings', 'reservation' ); ?></h1>

			<p class="description">
				<?php esc_html_e( 'Define which duration options exist site-wide. Each reservation item can then choose from this list.', 'reservation' ); ?>
			</p>

			<?php if ( isset( $_GET['settings-updated'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
				<div class="notice notice-success is-dismissible">
					<p><?php esc_html_e( 'Settings saved.', 'reservation' ); ?></p>
				</div>
			<?php endif; ?>

			<form method="post" action="options.php">
				<?php settings_fields( 'rvn_settings_group' ); ?>

				<h2><?php esc_html_e( 'Duration options', 'reservation' ); ?></h2>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><?php esc_html_e( 'Duration options', 'reservation' ); ?></th>
						<td>
							<div
								class="rvn-global-config"
								data-custom="<?php echo esc_attr( $custom_json ); ?>"
								data-enabled-custom="<?php echo esc_attr( wp_json_encode( $enabled_custom ) ); ?>"
								data-option-key="<?php echo esc_attr( $option_key ); ?>"
							>
								<fieldset class="rvn-duration-options">
									<?php foreach ( $presets as $key => $label ) : ?>
										<label class="rvn-duration-option">
											<input
												type="checkbox"
												name="<?php echo esc_attr( $option_key ); ?>[enabled_presets][]"
												value="<?php echo esc_attr( $key ); ?>"
												<?php checked( in_array( $key, $settings['enabled_presets'], true ) ); ?>
											/>
											<?php echo esc_html( $label ); ?>
										</label>
									<?php endforeach; ?>

									<div class="rvn-custom-durations__rows"></div>
								</fieldset>

								<p>
									<button type="button" class="button rvn-custom-durations__add">
										<?php esc_html_e( 'Custom option', 'reservation' ); ?>
									</button>
								</p>

								<input
									type="hidden"
									name="<?php echo esc_attr( $option_key ); ?>[custom_durations_json]"
									class="rvn-custom-durations__json"
									value="<?php echo esc_attr( $custom_json ); ?>"
								/>
							</div>
							<p class="description">
								<?php esc_html_e( 'Enable the durations available site-wide. Disabled options stay saved and can be turned on later. Custom options can also be removed permanently.', 'reservation' ); ?>
							</p>
						</td>
					</tr>
				</table>

				<h2><?php esc_html_e( 'Booking rules', 'reservation' ); ?></h2>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row">
							<label for="rvn_max_advance"><?php esc_html_e( 'Booking window', 'reservation' ); ?></label>
						</th>
						<td>
							<input
								type="number"
								id="rvn_max_advance"
								name="<?php echo esc_attr( RVN_Settings::OPTION_KEY ); ?>[max_advance_days]"
								value="<?php echo esc_attr( $settings['max_advance_days'] ); ?>"
								min="1"
								max="365"
							/>
							<span><?php esc_html_e( 'days in advance', 'reservation' ); ?></span>
						</td>
					</tr>

					<tr>
						<th scope="row">
							<label for="rvn_min_advance"><?php esc_html_e( 'Minimum notice', 'reservation' ); ?></label>
						</th>
						<td>
							<input
								type="number"
								id="rvn_min_advance"
								name="<?php echo esc_attr( RVN_Settings::OPTION_KEY ); ?>[min_advance_hours]"
								value="<?php echo esc_attr( $settings['min_advance_hours'] ); ?>"
								min="0"
								max="168"
							/>
							<span><?php esc_html_e( 'hours before reservation', 'reservation' ); ?></span>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<label for="rvn_verification_timeout"><?php esc_html_e( 'Verification window', 'reservation' ); ?></label>
						</th>
						<td>
							<input
								type="number"
								id="rvn_verification_timeout"
								name="<?php echo esc_attr( RVN_Settings::OPTION_KEY ); ?>[verification_timeout_minutes]"
								value="<?php echo esc_attr( $settings['verification_timeout_minutes'] ); ?>"
								min="5"
								max="1440"
							/>
							<span><?php esc_html_e( 'minutes to verify by email', 'reservation' ); ?></span>
							<p class="description">
								<?php esc_html_e( 'Unverified reservations are cancelled after this time and the slot becomes available again.', 'reservation' ); ?>
							</p>
						</td>
					</tr>
				</table>

				<?php submit_button(); ?>
			</form>
		</div>

		<div class="rvn-modal" id="rvn-custom-duration-modal" hidden>
			<div class="rvn-modal__backdrop"></div>
			<div class="rvn-modal__dialog" role="dialog" aria-modal="true" aria-labelledby="rvn-custom-duration-title">
				<h2 id="rvn-custom-duration-title"><?php esc_html_e( 'Custom duration', 'reservation' ); ?></h2>
				<p>
					<label>
						<?php esc_html_e( 'Label', 'reservation' ); ?><br />
						<input type="text" class="rvn-modal__label regular-text" placeholder="<?php esc_attr_e( 'e.g. Morning session', 'reservation' ); ?>" />
					</label>
				</p>
				<p>
					<label>
						<?php esc_html_e( 'Duration (minutes)', 'reservation' ); ?><br />
						<input type="number" class="rvn-modal__minutes" min="15" max="1440" step="15" value="90" />
					</label>
				</p>
				<p class="rvn-modal__actions">
					<button type="button" class="button button-primary rvn-modal__save"><?php esc_html_e( 'Add', 'reservation' ); ?></button>
					<button type="button" class="button rvn-modal__cancel"><?php esc_html_e( 'Cancel', 'reservation' ); ?></button>
				</p>
			</div>
		</div>
		<?php
	}
}
