<?php
/**
 * Plugin Name:       Reservation
 * Description:       Gutenberg reservation block with calendar, availability settings, and reservation management.
 * Version:           1.0.0
 * Requires at least: 6.4
 * Requires PHP:      7.4
 * Author:            Brew & Bean
 * Text Domain:       reservation
 * Domain Path:       /languages
 *
 * @package Reservation
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'RVN_VERSION', '1.0.0' );
define( 'RVN_PLUGIN_FILE', __FILE__ );
define( 'RVN_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'RVN_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

require RVN_PLUGIN_DIR . 'includes/class-item-post-type.php';
require RVN_PLUGIN_DIR . 'includes/class-item-settings.php';
require RVN_PLUGIN_DIR . 'includes/class-post-type.php';
require RVN_PLUGIN_DIR . 'includes/class-settings.php';
require RVN_PLUGIN_DIR . 'includes/class-availability.php';
require RVN_PLUGIN_DIR . 'includes/class-rest-api.php';
require RVN_PLUGIN_DIR . 'includes/class-verification.php';
require RVN_PLUGIN_DIR . 'includes/class-admin.php';

/**
 * Bootstrap the plugin.
 */
function rvn_init() {
	RVN_Item_Post_Type::register();
	RVN_Post_Type::register();
	RVN_Settings::init();
	RVN_REST_API::init();
	RVN_Verification::init();
	RVN_Admin::init();
	RVN_Settings::ensure_defaults();
}
add_action( 'init', 'rvn_init' );

/**
 * Register the reservation block.
 */
function rvn_register_block() {
	$block_dir = RVN_PLUGIN_DIR . 'build/calendar';

	if ( file_exists( $block_dir . '/block.json' ) ) {
		register_block_type( $block_dir );
	}
}
add_action( 'init', 'rvn_register_block' );

/**
 * Pass REST config to block scripts.
 */
function rvn_enqueue_block_config() {
	$config = wp_json_encode(
		array(
			'apiUrl'   => rest_url( 'reservation/v1' ),
			'nonce'    => wp_create_nonce( 'wp_rest' ),
			'settings' => RVN_Settings::get_public_settings(),
		)
	);

	$handles = array(
		'reservation-calendar-view-script',
		'reservation-calendar-editor-script',
	);

	foreach ( $handles as $handle ) {
		if ( wp_script_is( $handle, 'registered' ) ) {
			wp_add_inline_script( $handle, 'window.reservationConfig = ' . $config . ';', 'before' );
		}
	}
}
add_action( 'enqueue_block_assets', 'rvn_enqueue_block_config', 11 );

/**
 * Activation: set default settings.
 */
function rvn_activate() {
	RVN_Settings::ensure_defaults();
	RVN_Item_Post_Type::seed_defaults();
	flush_rewrite_rules();
}
register_activation_hook( __FILE__, 'rvn_activate' );

/**
 * Deactivation: flush rewrite rules.
 */
function rvn_deactivate() {
	RVN_Verification::clear_scheduled_events();
	flush_rewrite_rules();
}
register_deactivation_hook( __FILE__, 'rvn_deactivate' );
