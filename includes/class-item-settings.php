<?php
/**
 * Per-item reservation settings (days, hours, durations).
 *
 * @package Reservation
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Manages reservable item configuration.
 */
class RVN_Item_Settings {

	const META_KEY = 'rvn_item_config';

	/**
	 * Default config for a new item.
	 *
	 * @return array
	 */
	public static function defaults() {
		$pool_values = wp_list_pluck( RVN_Settings::get_duration_pool(), 'value' );

		return array(
			'available_days'    => array( 1, 2, 3, 4, 5 ),
			'start_time'        => '09:00',
			'end_time'          => '17:00',
			'slot_interval'     => 60,
			'enabled_durations' => ! empty( $pool_values ) ? $pool_values : array( '60', '120', 'full_day' ),
			'default_duration'  => ! empty( $pool_values ) ? $pool_values[0] : '60',
		);
	}

	/**
	 * Get merged config for an item.
	 *
	 * @param int $item_id Item post ID.
	 * @return array
	 */
	public static function get_for_item( $item_id ) {
		$stored = get_post_meta( $item_id, self::META_KEY, true );
		$config = wp_parse_args( is_array( $stored ) ? $stored : array(), self::defaults() );

		$config = self::migrate_legacy_config( $config );

		$config['available_days'] = array_map( 'intval', (array) $config['available_days'] );
		$config['slot_interval']  = max( 15, min( 480, (int) $config['slot_interval'] ) );

		$pool_values = wp_list_pluck( RVN_Settings::get_duration_pool(), 'value' );
		$config['enabled_durations'] = array_values(
			array_intersect(
				array_map( 'strval', (array) $config['enabled_durations'] ),
				$pool_values
			)
		);

		if ( empty( $config['enabled_durations'] ) && ! empty( $pool_values ) ) {
			$config['enabled_durations'] = $pool_values;
		}

		$valid_durations = wp_list_pluck( self::build_duration_options( $config ), 'value' );
		if ( ! in_array( (string) $config['default_duration'], $valid_durations, true ) ) {
			$config['default_duration'] = $valid_durations[0] ?? '60';
		}

		return $config;
	}

	/**
	 * Migrate older per-item duration fields.
	 *
	 * @param array $config Item config.
	 * @return array
	 */
	private static function migrate_legacy_config( $config ) {
		if ( ! empty( $config['enabled_durations'] ) ) {
			return $config;
		}

		$legacy = array();

		if ( ! empty( $config['enabled_presets'] ) ) {
			$legacy = array_merge( $legacy, (array) $config['enabled_presets'] );
		}

		if ( ! empty( $config['custom_durations'] ) ) {
			foreach ( (array) $config['custom_durations'] as $custom ) {
				if ( ! empty( $custom['id'] ) ) {
					$legacy[] = $custom['id'];
				}
			}
		}

		if ( ! empty( $legacy ) ) {
			$config['enabled_durations'] = $legacy;
		}

		unset( $config['enabled_presets'], $config['custom_durations'] );

		return $config;
	}

	/**
	 * Build duration options for an item config.
	 *
	 * @param array $config Item config.
	 * @return array
	 */
	public static function build_duration_options( $config ) {
		return RVN_Settings::build_duration_options( $config['enabled_durations'] ?? array() );
	}

	/**
	 * Public config for REST / block (merged with global booking window).
	 *
	 * @param int $item_id Item post ID.
	 * @return array
	 */
	public static function get_public_config( $item_id ) {
		$config = self::get_for_item( $item_id );
		$global = RVN_Settings::get();

		return array(
			'item_id'           => (int) $item_id,
			'available_days'    => $config['available_days'],
			'start_time'        => $config['start_time'],
			'end_time'          => $config['end_time'],
			'slot_interval'     => $config['slot_interval'],
			'duration_options'  => self::build_duration_options( $config ),
			'default_duration'  => $config['default_duration'],
			'max_advance_days'  => (int) $global['max_advance_days'],
			'min_advance_hours' => (int) $global['min_advance_hours'],
		);
	}

	/**
	 * Availability settings array used by RVN_Availability.
	 *
	 * @param int $item_id Item post ID.
	 * @return array
	 */
	public static function get_availability_settings( $item_id ) {
		$config = self::get_for_item( $item_id );
		$global = RVN_Settings::get();

		return array_merge(
			$config,
			array(
				'duration_options'  => self::build_duration_options( $config ),
				'max_advance_days'  => (int) $global['max_advance_days'],
				'min_advance_hours' => (int) $global['min_advance_hours'],
			)
		);
	}

	/**
	 * Resolve a duration value to minutes or full_day.
	 *
	 * @param string $duration Duration value.
	 * @param int    $item_id Item post ID.
	 * @return string|int|false
	 */
	public static function resolve_duration( $duration, $item_id ) {
		if ( ! self::is_valid_duration( $duration, $item_id ) ) {
			return false;
		}

		return RVN_Settings::resolve_duration( $duration );
	}

	/**
	 * Check if duration is valid for an item.
	 *
	 * @param string $duration Duration value.
	 * @param int    $item_id Item post ID.
	 * @return bool
	 */
	public static function is_valid_duration( $duration, $item_id ) {
		$options = self::build_duration_options( self::get_for_item( $item_id ) );
		$values  = wp_list_pluck( $options, 'value' );
		return in_array( (string) $duration, $values, true );
	}

	/**
	 * Sanitize config from admin form.
	 *
	 * @param array $input Raw input.
	 * @return array
	 */
	public static function sanitize( $input ) {
		$defaults    = self::defaults();
		$pool_values = wp_list_pluck( RVN_Settings::get_duration_pool(), 'value' );
		$output      = array();

		$output['available_days'] = array();
		if ( ! empty( $input['available_days'] ) && is_array( $input['available_days'] ) ) {
			foreach ( $input['available_days'] as $day ) {
				$day = (int) $day;
				if ( $day >= 0 && $day <= 6 ) {
					$output['available_days'][] = $day;
				}
			}
		}
		if ( empty( $output['available_days'] ) ) {
			$output['available_days'] = $defaults['available_days'];
		}

		$output['start_time'] = self::sanitize_time( $input['start_time'] ?? $defaults['start_time'] );
		$output['end_time']   = self::sanitize_time( $input['end_time'] ?? $defaults['end_time'] );

		if ( $output['start_time'] >= $output['end_time'] ) {
			$output['start_time'] = $defaults['start_time'];
			$output['end_time']   = $defaults['end_time'];
		}

		$output['slot_interval'] = max( 15, min( 480, (int) ( $input['slot_interval'] ?? $defaults['slot_interval'] ) ) );

		$output['enabled_durations'] = array();
		if ( ! empty( $input['enabled_durations'] ) && is_array( $input['enabled_durations'] ) ) {
			foreach ( $input['enabled_durations'] as $value ) {
				$value = sanitize_text_field( $value );
				if ( in_array( $value, $pool_values, true ) ) {
					$output['enabled_durations'][] = $value;
				}
			}
		}

		if ( empty( $output['enabled_durations'] ) && ! empty( $pool_values ) ) {
			$output['enabled_durations'] = $pool_values;
		}

		$valid_durations = wp_list_pluck( RVN_Settings::build_duration_options( $output['enabled_durations'] ), 'value' );
		$default         = sanitize_text_field( $input['default_duration'] ?? $defaults['default_duration'] );
		$output['default_duration'] = in_array( $default, $valid_durations, true ) ? $default : (string) ( $valid_durations[0] ?? '60' );

		return $output;
	}

	/**
	 * Sanitize HH:MM time string.
	 *
	 * @param string $time Time string.
	 * @return string
	 */
	private static function sanitize_time( $time ) {
		if ( preg_match( '/^([01]\d|2[0-3]):([0-5]\d)$/', $time ) ) {
			return $time;
		}
		return '09:00';
	}
}
