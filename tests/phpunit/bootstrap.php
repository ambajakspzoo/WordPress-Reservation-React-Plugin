<?php
/**
 * PHPUnit bootstrap for Reservation plugin.
 *
 * @package Reservation
 */

$plugin_dir = dirname( __DIR__, 2 );
$wp_load    = dirname( $plugin_dir, 3 ) . '/wp-load.php';

if ( ! file_exists( $wp_load ) ) {
	fwrite( STDERR, "Could not find wp-load.php at {$wp_load}\n" );
	exit( 1 );
}

require $wp_load;

if ( ! class_exists( 'RVN_Verification' ) ) {
	fwrite( STDERR, "Reservation plugin is not loaded.\n" );
	exit( 1 );
}
