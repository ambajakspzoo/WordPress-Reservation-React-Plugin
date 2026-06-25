<?php
/**
 * Availability calculation for reservations.
 *
 * @package Reservation
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Computes available dates and time slots.
 */
class RVN_Availability {

	/**
	 * Get available dates for a given month.
	 *
	 * @param int $year    Year.
	 * @param int $month   Month (1-12).
	 * @param int $item_id Reservable item ID.
	 * @return array
	 */
	public static function get_available_dates( $year, $month, $item_id ) {
		$settings = RVN_Item_Settings::get_availability_settings( $item_id );
		$dates    = array();
		$days     = (int) gmdate( 't', gmmktime( 0, 0, 0, $month, 1, $year ) );

		for ( $day = 1; $day <= $days; $day++ ) {
			$date = sprintf( '%04d-%02d-%02d', $year, $month, $day );
			if ( self::is_date_bookable( $date, $settings ) ) {
				$slots = self::get_slots_for_date( $date, $item_id, $settings );
				if ( ! empty( $slots ) ) {
					$dates[] = $date;
				}
			}
		}

		return $dates;
	}

	/**
	 * Get available time slots for a date.
	 *
	 * @param string     $date    Date in Y-m-d format.
	 * @param int        $item_id Reservable item ID.
	 * @param array|null $settings Optional settings override.
	 * @return array
	 */
	public static function get_slots_for_date( $date, $item_id, $settings = null ) {
		$settings = $settings ?: RVN_Item_Settings::get_availability_settings( $item_id );

		if ( ! self::is_date_bookable( $date, $settings ) ) {
			return array();
		}

		$existing     = RVN_Post_Type::get_for_date( $date, $item_id );
		$has_full_day = self::has_full_day_booking( $existing );
		$all_slots    = self::generate_slots( $settings );
		$available    = array();
		$duration     = $settings['default_duration'];

		foreach ( $all_slots as $slot ) {
			if ( $has_full_day ) {
				break;
			}

			if ( self::slot_is_available( $slot, $duration, $existing, $settings, $item_id ) ) {
				$available[] = array(
					'start'    => $slot,
					'end'      => self::calculate_end_time( $slot, $duration, $settings, $item_id ),
					'duration' => $duration,
				);
			}
		}

		return $available;
	}

	/**
	 * Get slots for a specific duration choice.
	 *
	 * @param string $date     Date in Y-m-d format.
	 * @param string $duration Duration value.
	 * @param int    $item_id  Reservable item ID.
	 * @return array
	 */
	public static function get_slots_for_duration( $date, $duration, $item_id ) {
		$settings = RVN_Item_Settings::get_availability_settings( $item_id );

		if ( ! self::is_date_bookable( $date, $settings ) ) {
			return array();
		}

		$existing = RVN_Post_Type::get_for_date( $date, $item_id );

		if ( 'full_day' === $duration ) {
			if ( ! empty( $existing ) ) {
				return array();
			}
			return array(
				array(
					'start'    => $settings['start_time'],
					'end'      => $settings['end_time'],
					'duration' => 'full_day',
				),
			);
		}

		if ( self::has_full_day_booking( $existing ) ) {
			return array();
		}

		$all_slots = self::generate_slots( $settings );
		$available = array();

		foreach ( $all_slots as $slot ) {
			if ( self::slot_is_available( $slot, $duration, $existing, $settings, $item_id ) ) {
				$available[] = array(
					'start'    => $slot,
					'end'      => self::calculate_end_time( $slot, $duration, $settings, $item_id ),
					'duration' => $duration,
				);
			}
		}

		return $available;
	}

	/**
	 * Check if a specific slot can be booked.
	 *
	 * @param string $date     Date.
	 * @param string $start    Start time.
	 * @param string $duration Duration.
	 * @param int    $item_id  Reservable item ID.
	 * @return bool
	 */
	public static function can_book( $date, $start, $duration, $item_id ) {
		$settings = RVN_Item_Settings::get_availability_settings( $item_id );

		if ( ! self::is_date_bookable( $date, $settings ) ) {
			return false;
		}

		if ( ! RVN_Item_Post_Type::get( $item_id ) ) {
			return false;
		}

		if ( ! RVN_Item_Settings::is_valid_duration( $duration, $item_id ) ) {
			return false;
		}

		$existing = RVN_Post_Type::get_for_date( $date, $item_id );

		if ( 'full_day' === $duration ) {
			return empty( $existing );
		}

		if ( self::has_full_day_booking( $existing ) ) {
			return false;
		}

		return self::slot_is_available( $start, $duration, $existing, $settings, $item_id );
	}

	/**
	 * Check if a date is within booking rules.
	 *
	 * @param string $date     Date in Y-m-d format.
	 * @param array  $settings Settings.
	 * @return bool
	 */
	private static function is_date_bookable( $date, $settings ) {
		$timestamp = strtotime( $date . ' 00:00:00' );
		if ( false === $timestamp ) {
			return false;
		}

		$day_of_week = (int) gmdate( 'w', $timestamp );
		if ( ! in_array( $day_of_week, array_map( 'intval', $settings['available_days'] ), true ) ) {
			return false;
		}

		$now      = current_time( 'timestamp' );
		$min_time = $now + ( (int) $settings['min_advance_hours'] * HOUR_IN_SECONDS );
		$max_time = $now + ( (int) $settings['max_advance_days'] * DAY_IN_SECONDS );
		$date_end = strtotime( $date . ' 23:59:59' );

		if ( $date_end < $min_time ) {
			return false;
		}

		if ( $timestamp > $max_time ) {
			return false;
		}

		return true;
	}

	/**
	 * Generate all possible slot start times.
	 *
	 * @param array $settings Settings.
	 * @return array
	 */
	private static function generate_slots( $settings ) {
		$slots    = array();
		$interval = (int) $settings['slot_interval'];
		$current  = self::time_to_minutes( $settings['start_time'] );
		$end      = self::time_to_minutes( $settings['end_time'] );

		while ( $current < $end ) {
			$slots[] = self::minutes_to_time( $current );
			$current += $interval;
		}

		return $slots;
	}

	/**
	 * Check if slot overlaps existing bookings.
	 *
	 * @param string $start    Slot start.
	 * @param string $duration Duration.
	 * @param array  $existing Existing reservations.
	 * @param array  $settings Settings.
	 * @param int    $item_id  Item ID.
	 * @return bool
	 */
	private static function slot_is_available( $start, $duration, $existing, $settings, $item_id ) {
		$end = self::calculate_end_time( $start, $duration, $settings, $item_id );

		if ( self::time_to_minutes( $end ) > self::time_to_minutes( $settings['end_time'] ) ) {
			return false;
		}

		$slot_start = self::time_to_minutes( $start );
		$slot_end   = self::time_to_minutes( $end );

		foreach ( $existing as $booking ) {
			if ( 'full_day' === $booking['duration'] ) {
				return false;
			}

			$book_start = self::time_to_minutes( $booking['start_time'] );
			$book_end   = self::time_to_minutes( $booking['end_time'] );

			if ( $slot_start < $book_end && $slot_end > $book_start ) {
				return false;
			}
		}

		return true;
	}

	/**
	 * Check for full-day booking on date.
	 *
	 * @param array $existing Existing reservations.
	 * @return bool
	 */
	private static function has_full_day_booking( $existing ) {
		foreach ( $existing as $booking ) {
			if ( 'full_day' === $booking['duration'] ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Calculate end time from start and duration.
	 *
	 * @param string     $start    Start time.
	 * @param string     $duration Duration value.
	 * @param array|null $settings Settings.
	 * @param int|null   $item_id  Item ID.
	 * @return string
	 */
	public static function calculate_end_time( $start, $duration, $settings = null, $item_id = null ) {
		if ( 'full_day' === $duration ) {
			$settings = $settings ?: RVN_Item_Settings::get_availability_settings( $item_id );
			return $settings['end_time'];
		}

		$resolved = $item_id ? RVN_Item_Settings::resolve_duration( $duration, $item_id ) : (int) $duration;
		if ( false === $resolved || 'full_day' === $resolved ) {
			$resolved = (int) $duration;
		}

		$minutes = self::time_to_minutes( $start ) + (int) $resolved;
		return self::minutes_to_time( $minutes );
	}

	/**
	 * Convert HH:MM to minutes since midnight.
	 *
	 * @param string $time Time string.
	 * @return int
	 */
	private static function time_to_minutes( $time ) {
		list( $hours, $minutes ) = array_map( 'intval', explode( ':', $time ) );
		return ( $hours * 60 ) + $minutes;
	}

	/**
	 * Convert minutes since midnight to HH:MM.
	 *
	 * @param int $minutes Minutes.
	 * @return string
	 */
	private static function minutes_to_time( $minutes ) {
		$hours = (int) floor( $minutes / 60 );
		$mins  = $minutes % 60;
		return sprintf( '%02d:%02d', $hours, $mins );
	}
}
