<?php
/**
 * Reservation plugin settings.
 *
 * @package Reservation
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Manages global reservation settings and the duration option pool.
 */
class RVN_Settings {

	const OPTION_KEY = 'rvn_settings';

	/**
	 * Initialize settings hooks.
	 */
	public static function init() {
		add_action( 'admin_init', array( __CLASS__, 'register_settings' ) );
	}

	/**
	 * Fixed duration presets.
	 *
	 * @return array
	 */
	public static function preset_options() {
		return array(
			'15'       => __( '15 minutes', 'reservation' ),
			'30'       => __( '30 minutes', 'reservation' ),
			'45'       => __( '45 minutes', 'reservation' ),
			'60'       => __( '1 hour', 'reservation' ),
			'90'       => __( '1.5 hours', 'reservation' ),
			'120'      => __( '2 hours', 'reservation' ),
			'180'      => __( '3 hours', 'reservation' ),
			'240'      => __( '4 hours', 'reservation' ),
			'full_day' => __( 'Full day', 'reservation' ),
		);
	}

	/**
	 * Default global settings.
	 *
	 * @return array
	 */
	public static function defaults() {
		return array(
			'max_advance_days'           => 90,
			'min_advance_hours'          => 2,
			'verification_timeout_minutes' => 30,
			'enabled_presets'            => array( '30', '60', '120', 'full_day' ),
			'custom_durations'          => array(),
			'enabled_custom_durations'    => array(),
		);
	}

	/**
	 * Ensure defaults exist in the database.
	 */
	public static function ensure_defaults() {
		if ( false === get_option( self::OPTION_KEY ) ) {
			add_option( self::OPTION_KEY, self::defaults() );
		}
	}

	/**
	 * Get merged settings.
	 *
	 * @return array
	 */
	public static function get() {
		self::ensure_defaults();
		$stored   = get_option( self::OPTION_KEY, array() );
		$settings = wp_parse_args( is_array( $stored ) ? $stored : array(), self::defaults() );

		$settings['verification_timeout_minutes'] = max( 5, min( 1440, (int) ( $settings['verification_timeout_minutes'] ?? 30 ) ) );

		$settings['enabled_presets'] = array_values(
			array_intersect(
				array_map( 'strval', (array) $settings['enabled_presets'] ),
				array_keys( self::preset_options() )
			)
		);
		$settings['custom_durations'] = self::sanitize_custom_durations( $settings['custom_durations'] );

		$custom_ids = wp_list_pluck( $settings['custom_durations'], 'id' );
		if ( ! array_key_exists( 'enabled_custom_durations', $stored ) && ! empty( $custom_ids ) ) {
			$settings['enabled_custom_durations'] = $custom_ids;
		}

		$settings['enabled_custom_durations'] = array_values(
			array_intersect(
				array_map( 'strval', (array) $settings['enabled_custom_durations'] ),
				$custom_ids
			)
		);

		if ( empty( $settings['enabled_presets'] ) && empty( $settings['enabled_custom_durations'] ) ) {
			$settings['enabled_presets'] = self::defaults()['enabled_presets'];
		}

		return $settings;
	}

	/**
	 * All duration options enabled in global settings.
	 *
	 * @return array
	 */
	public static function get_duration_pool() {
		$settings = self::get();
		$pool     = array();

		foreach ( $settings['enabled_presets'] as $key ) {
			$presets = self::preset_options();
			if ( isset( $presets[ $key ] ) ) {
				$pool[] = array(
					'value' => (string) $key,
					'label' => $presets[ $key ],
				);
			}
		}

		foreach ( $settings['custom_durations'] as $custom ) {
			if ( ! in_array( $custom['id'], $settings['enabled_custom_durations'], true ) ) {
				continue;
			}

			$pool[] = array(
				'value'   => $custom['id'],
				'label'   => $custom['label'],
				'minutes' => (int) $custom['minutes'],
			);
		}

		return $pool;
	}

	/**
	 * Build duration options from a list of value IDs.
	 *
	 * @param array $values Duration value IDs.
	 * @return array
	 */
	public static function build_duration_options( $values ) {
		$pool    = self::get_duration_pool();
		$lookup  = array();
		$options = array();

		foreach ( $pool as $option ) {
			$lookup[ $option['value'] ] = $option;
		}

		foreach ( (array) $values as $value ) {
			$value = (string) $value;
			if ( isset( $lookup[ $value ] ) ) {
				$options[] = $lookup[ $value ];
			}
		}

		return $options;
	}

	/**
	 * Get label for a duration value.
	 *
	 * @param string $value Duration value.
	 * @return string
	 */
	public static function get_duration_label( $value ) {
		foreach ( self::get_duration_pool() as $option ) {
			if ( $option['value'] === (string) $value ) {
				return $option['label'];
			}
		}

		$presets = self::preset_options();
		if ( isset( $presets[ $value ] ) ) {
			return $presets[ $value ];
		}

		foreach ( self::get()['custom_durations'] as $custom ) {
			if ( $custom['id'] === (string) $value ) {
				return $custom['label'];
			}
		}

		return (string) $value;
	}

	/**
	 * Resolve duration value to minutes or full_day.
	 *
	 * @param string $value Duration value.
	 * @return string|int|false
	 */
	public static function resolve_duration( $value ) {
		if ( 'full_day' === $value ) {
			return 'full_day';
		}

		$presets = self::preset_options();
		if ( isset( $presets[ $value ] ) && is_numeric( $value ) ) {
			return (int) $value;
		}

		foreach ( self::get()['custom_durations'] as $custom ) {
			if ( $custom['id'] === $value ) {
				return (int) $custom['minutes'];
			}
		}

		return false;
	}

	/**
	 * Get settings safe for public REST/block consumption.
	 *
	 * @return array
	 */
	public static function get_public_settings() {
		$settings = self::get();

		return array(
			'max_advance_days'             => (int) $settings['max_advance_days'],
			'min_advance_hours'            => (int) $settings['min_advance_hours'],
			'verification_timeout_minutes' => (int) $settings['verification_timeout_minutes'],
		);
	}

	/**
	 * Register settings with WordPress.
	 */
	public static function register_settings() {
		register_setting(
			'rvn_settings_group',
			self::OPTION_KEY,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize' ),
				'default'           => self::defaults(),
			)
		);
	}

	/**
	 * Sanitize settings on save.
	 *
	 * @param array $input Raw input.
	 * @return array
	 */
	public static function sanitize( $input ) {
		$defaults = self::defaults();
		$output   = array(
			'max_advance_days'             => max( 1, min( 365, (int) ( $input['max_advance_days'] ?? $defaults['max_advance_days'] ) ) ),
			'min_advance_hours'            => max( 0, min( 168, (int) ( $input['min_advance_hours'] ?? $defaults['min_advance_hours'] ) ) ),
			'verification_timeout_minutes' => max( 5, min( 1440, (int) ( $input['verification_timeout_minutes'] ?? $defaults['verification_timeout_minutes'] ) ) ),
			'enabled_presets'              => array(),
			'custom_durations'       => array(),
			'enabled_custom_durations' => array(),
		);

		if ( ! empty( $input['enabled_presets'] ) && is_array( $input['enabled_presets'] ) ) {
			$valid_keys = array_keys( self::preset_options() );
			foreach ( $input['enabled_presets'] as $key ) {
				$key = sanitize_text_field( $key );
				if ( in_array( $key, $valid_keys, true ) ) {
					$output['enabled_presets'][] = $key;
				}
			}
		}

		$custom_json = $input['custom_durations_json'] ?? '[]';
		if ( is_string( $custom_json ) ) {
			$decoded = json_decode( wp_unslash( $custom_json ), true );
			$output['custom_durations'] = self::sanitize_custom_durations( is_array( $decoded ) ? $decoded : array() );
		}

		$custom_ids = wp_list_pluck( $output['custom_durations'], 'id' );
		if ( ! empty( $input['enabled_custom_durations'] ) && is_array( $input['enabled_custom_durations'] ) ) {
			foreach ( $input['enabled_custom_durations'] as $id ) {
				$id = sanitize_text_field( $id );
				if ( in_array( $id, $custom_ids, true ) ) {
					$output['enabled_custom_durations'][] = $id;
				}
			}
		}

		if ( empty( $output['enabled_presets'] ) && empty( $output['enabled_custom_durations'] ) ) {
			$output['enabled_presets'] = $defaults['enabled_presets'];
		}

		return $output;
	}

	/**
	 * Sanitize custom duration rows.
	 *
	 * @param array $durations Raw durations.
	 * @return array
	 */
	public static function sanitize_custom_durations( $durations ) {
		$clean = array();

		if ( ! is_array( $durations ) ) {
			return $clean;
		}

		foreach ( $durations as $duration ) {
			$label   = sanitize_text_field( $duration['label'] ?? '' );
			$minutes = (int) ( $duration['minutes'] ?? 0 );
			$id      = sanitize_text_field( $duration['id'] ?? '' );

			if ( ! $label || $minutes < 15 || $minutes > 1440 ) {
				continue;
			}

			if ( ! $id || ! preg_match( '/^custom_[a-z0-9_]+$/', $id ) ) {
				$id = 'custom_' . wp_generate_password( 8, false, false );
			}

			$clean[] = array(
				'id'      => $id,
				'label'   => $label,
				'minutes' => $minutes,
			);
		}

		return $clean;
	}

	/**
	 * Day labels for admin UI.
	 *
	 * @return array
	 */
	public static function day_labels() {
		return array(
			0 => __( 'Sunday', 'reservation' ),
			1 => __( 'Monday', 'reservation' ),
			2 => __( 'Tuesday', 'reservation' ),
			3 => __( 'Wednesday', 'reservation' ),
			4 => __( 'Thursday', 'reservation' ),
			5 => __( 'Friday', 'reservation' ),
			6 => __( 'Saturday', 'reservation' ),
		);
	}
}
