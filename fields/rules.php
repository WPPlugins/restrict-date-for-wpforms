<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}
/**
 * The rules of a Restrict Date field, checked on the server in the same way as the calendar does it.
 * All days are compared as Y-m-d.
 */
class Superaddons_WPForms_Restrict_Date_Rules {
	const DAYS = array( 'sun', 'mon', 'tue', 'wed', 'thu', 'fri', 'sat' );
	static function get( $field, $name, $default = '' ) {
		return isset( $field[ $name ] ) && is_scalar( $field[ $name ] ) && trim( (string) $field[ $name ] ) !== '' ? trim( (string) $field[ $name ] ) : $default;
	}
	static function format( $field ) {
		return self::get( $field, 'date_format', 'yy-mm-dd' );
	}
	/** The open weekdays as numbers, 0 = Sunday. No tick at all means that every weekday is open. */
	static function weekdays( $field ) {
		$open = array();
		foreach ( self::DAYS as $number => $day ) {
			if ( ! empty( $field[ 'date_limit_days_' . $day ] ) ) {
				$open[] = $number;
			}
		}
		return $open ? $open : array( 0, 1, 2, 3, 4, 5, 6 );
	}
	/** One exception in every line: "2027-01-18", or a period "2027-01-18 to 2027-01-22". Returns a set of days. */
	static function exceptions( $field ) {
		$days = array();
		foreach ( preg_split( '/[\r\n,;]+/', self::get( $field, 'exceptions' ) ) as $line ) {
			if ( ! preg_match_all( '/\d{4}-\d{1,2}-\d{1,2}/', $line, $found ) ) {
				continue;
			}
			$start = date_create( $found[0][0], new DateTimeZone( 'UTC' ) );
			$end   = date_create( end( $found[0] ), new DateTimeZone( 'UTC' ) );
			for ( $i = 0; $start && $end && $start <= $end && $i < 3660; $i++ ) {
				$days[ $start->format( 'Y-m-d' ) ] = true;
				$start->modify( '+1 day' );
			}
		}
		return $days;
	}
	/** A listed day closes an open weekday, and opens a closed one. */
	static function is_open_day( $field, $ymd, $exceptions = null ) {
		$day  = new DateTime( $ymd, new DateTimeZone( 'UTC' ) );
		$open = in_array( (int) $day->format( 'w' ), self::weekdays( $field ), true );
		if ( null === $exceptions ) {
			$exceptions = self::exceptions( $field );
		}
		return isset( $exceptions[ $ymd ] ) ? ! $open : $open;
	}
	static function move( $ymd, $days ) {
		$day = new DateTime( $ymd, new DateTimeZone( 'UTC' ) );
		if ( $days ) {
			$day->modify( ( $days > 0 ? '+' : '-' ) . abs( $days ) . ' day' );
		}
		return $day->format( 'Y-m-d' );
	}
	/** The first ("min") or the last ("max") day. Returns Y-m-d or "". $today_moved = the visitor can be one day before or after the website. */
	static function bound( $field, $side, $today_moved = 0 ) {
		$type = self::get( $field, 'date_' . $side );
		if ( 'special' === $type ) {
			return preg_match( '/^(\d{4})-(\d{1,2})-(\d{1,2})$/', self::get( $field, $side . '_pick' ), $d ) && checkdate( (int) $d[2], (int) $d[3], (int) $d[1] ) ? sprintf( '%04d-%02d-%02d', $d[1], $d[2], $d[3] ) : '';
		}
		if ( 'current_date' !== $type ) {
			return '';
		}
		$day    = new DateTime( self::move( current_time( 'Y-m-d' ), $today_moved ), new DateTimeZone( 'UTC' ) );
		$number = min( 100000, absint( self::get( $field, 'current_date_' . $side . '_number', '0' ) ) );
		$sign   = self::get( $field, 'current_date_' . $side . '_plus', 'min' === $side ? '-' : '+' ) === '-' ? '-' : '+';
		$unit   = self::get( $field, 'current_date_' . $side . '_type', 'd' );
		if ( ! $number ) {
			return $day->format( 'Y-m-d' );
		}
		if ( 'd' === $unit && ! empty( $field['exclude_offset'] ) ) {
			$exceptions = self::exceptions( $field );
			for ( $i = 0; $number > 0 && $i < 3660; $i++ ) {
				$day->modify( $sign . '1 day' );
				if ( self::is_open_day( $field, $day->format( 'Y-m-d' ), $exceptions ) ) {
					$number--;
				}
			}
			return $day->format( 'Y-m-d' );
		}
		$units = array( 'd' => 'day', 'm' => 'month', 'y' => 'year' );
		$day->modify( $sign . $number . ' ' . ( isset( $units[ $unit ] ) ? $units[ $unit ] : 'day' ) );
		return $day->format( 'Y-m-d' );
	}
	/** The number of the field in {field_id="3"}, or 0. */
	static function linked( $field, $name ) {
		return preg_match( '/\d+/', self::get( $field, $name ), $found ) ? (int) $found[0] : 0;
	}
	/**
	 * The field that comes before this one (for example the check-in of a check-out), or null.
	 * Both fields can hold the link, and both can hold the number of days between them.
	 */
	static function start_of( $field, $fields ) {
		$id = (int) $field['id'];
		foreach ( (array) $fields as $other ) {
			if ( ! isset( $other['type'], $other['id'] ) || 'restrict_date' !== $other['type'] || (int) $other['id'] === $id ) {
				continue;
			}
			if ( self::linked( $field, 'sync_min' ) === (int) $other['id'] || self::linked( $other, 'sync_max' ) === $id ) {
				return array(
					'id'  => (int) $other['id'],
					'field' => $other,
					'min' => max( absint( self::get( $field, 'sync_min_number' ) ), absint( self::get( $other, 'sync_min_number' ) ) ),
					'max' => max( absint( self::get( $field, 'sync_max_number' ) ), absint( self::get( $other, 'sync_max_number' ) ) ),
				);
			}
		}
		return null;
	}
	/** Returns "" or the key of a message: format, min, max or closed. $start = the value of the field before this one. */
	static function check( $field, $value, $fields = array(), $start_value = '' ) {
		$day = self::parse_date( self::format( $field ), $value );
		if ( null === $day ) {
			// The format has a part that this check cannot read.
			return '';
		}
		if ( false === $day ) {
			return 'format';
		}
		// The calendar uses the day of the visitor, and this check the day of the website. They can be one day apart.
		$grace = max( 0, (int) apply_filters( 'superaddons_wpforms_restrict_date_grace_days', 1, $field ) );
		$min   = self::bound( $field, 'min', -$grace );
		$max   = self::bound( $field, 'max', $grace );
		if ( $min && $day < $min ) {
			return 'min';
		}
		if ( $max && $day > $max ) {
			return 'max';
		}
		$start = self::start_of( $field, $fields );
		$from  = $start && '' !== trim( (string) $start_value ) ? self::parse_date( self::format( $start['field'] ), trim( (string) $start_value ) ) : '';
		if ( $from && $day < self::move( $from, $start['min'] ) ) {
			return 'min';
		}
		if ( $from && $start['max'] && $day > self::move( $from, $start['max'] ) ) {
			return 'max';
		}
		return self::is_open_day( $field, $day ) ? '' : 'closed';
	}
	static function messages() {
		return apply_filters( 'superaddons_wpforms_restrict_date_messages', array(
			'format' => esc_html__( 'Please enter a valid date.', 'restrict-date-for-wpforms' ),
			'min'    => esc_html__( 'This date is too early.', 'restrict-date-for-wpforms' ),
			'max'    => esc_html__( 'This date is too late.', 'restrict-date-for-wpforms' ),
			'closed' => esc_html__( 'This day is not available.', 'restrict-date-for-wpforms' ),
		) );
	}
	/**
	 * Reads a date written in a jQuery UI datepicker format, in English or in the site's language.
	 * Returns Y-m-d, false when the text does not match the format, null when the format
	 * has a token that is not supported here or the month name is not known.
	 */
	static function parse_date($format, $value)
	{
		global $wp_locale;
		$months = array();
		$english = array('january', 'february', 'march', 'april', 'may', 'june', 'july', 'august', 'september', 'october', 'november', 'december');
		foreach ($english as $i => $name) {
			$months[$name] = $i + 1;
			$months[substr($name, 0, 3)] = $i + 1;
		}
		if (is_object($wp_locale) && !empty($wp_locale->month)) {
			foreach ($wp_locale->month as $number => $name) {
				$months[self::lower($name)] = intval($number);
				$months[self::lower($wp_locale->get_month_abbrev($name))] = intval($number);
			}
		}
		$regex = '';
		$groups = array();
		$literal = false;
		$length = strlen($format);
		for ($i = 0; $i < $length; $i++) {
			$char = $format[$i];
			if ($literal) {
				if ($char === "'") {
					if ($i + 1 < $length && $format[$i + 1] === "'") {
						$regex .= "'";
						$i++;
					} else {
						$literal = false;
					}
				} else {
					$regex .= preg_quote($char, '/');
				}
				continue;
			}
			$double = ($i + 1 < $length && $format[$i + 1] === $char);
			switch ($char) {
				case "'":
					if ($double) {
						$regex .= "'";
						$i++;
					} else {
						$literal = true;
					}
					break;
				case 'd':
					$regex .= '(\d{1,2})';
					$groups[] = 'd';
					$i += $double ? 1 : 0;
					break;
				case 'm':
					$regex .= '(\d{1,2})';
					$groups[] = 'm';
					$i += $double ? 1 : 0;
					break;
				case 'y':
					$regex .= $double ? '(\d{4})' : '(\d{2})';
					$groups[] = $double ? 'Y' : 'y';
					$i += $double ? 1 : 0;
					break;
				case 'M':
					$regex .= '(\S.*?)';
					$groups[] = 'M';
					$i += $double ? 1 : 0;
					break;
				case 'D':
					$regex .= '\S.*?';
					$i += $double ? 1 : 0;
					break;
				case 'o':
				case '@':
				case '!':
					return null;
				default:
					$regex .= ctype_space($char) ? '\s+' : preg_quote($char, '/');
			}
		}
		if (!in_array('d', $groups, true) || (!in_array('m', $groups, true) && !in_array('M', $groups, true)) || (!in_array('Y', $groups, true) && !in_array('y', $groups, true))) {
			return null;
		}
		if (!preg_match('/^' . $regex . '$/u', $value, $found)) {
			return false;
		}
		$day = $month = $year = 0;
		foreach ($groups as $index => $group) {
			$text = $found[$index + 1];
			if ($group === 'd') {
				$day = intval($text);
			} elseif ($group === 'm') {
				$month = intval($text);
			} elseif ($group === 'Y') {
				$year = intval($text);
			} elseif ($group === 'y') {
				$this_year = intval(current_time('Y'));
				$year = intval($text) + $this_year - $this_year % 100;
				if (intval($text) > $this_year % 100 + 10) {
					$year -= 100;
				}
			} else {
				$name = self::lower($text);
				if (!isset($months[$name])) {
					$name = rtrim($name, '.');
				}
				if (!isset($months[$name])) {
					// A month name from another language than this request's: leave it to the calendar.
					return null;
				}
				$month = $months[$name];
			}
		}
		if (!checkdate($month, $day, $year)) {
			return false;
		}
		return sprintf('%04d-%02d-%02d', $year, $month, $day);
	}
	static function lower($text)
	{
		return function_exists('mb_strtolower') ? mb_strtolower($text, 'UTF-8') : strtolower($text);
	}
}
