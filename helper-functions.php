<?php

/**
 * Generate array of times with key in `H:i` format and after-midnight in `+H:i` format
 *
 * @since 2.0
 * @since 2.2.0 Same-day times can be limited with the `gravityforms_business_hours_first_time` and
 *              `gravityforms_business_hours_last_time` filters.
 *
 * @param  boolean $with_after_midnight Include times for next day
 *
 * @return array Array of times, with keys as `H:i`-formatted time, and values as formatted labels
 */
function gf_business_hours_get_times( $with_after_midnight = false ) {

	$starttime = '00:00';
	$time      = new DateTime( $starttime );

	/**
	 * Time interval for the time dropdown options
	 * @var int
	 */
	$interval_minutes = apply_filters( 'gravityforms_business_hours_interval', 30 );
	$interval_minutes = max( 1, intval( $interval_minutes ) );
	$interval         = new DateInterval( 'PT' . $interval_minutes . 'M' );

	$all_times = array();

	do {
		$key               = $time->format( 'H:i' );
		$all_times[ $key ] = gf_business_hours_get_time_label( $key );

		$time->add( $interval );
	} while ( $time->format( 'H:i' ) !== $starttime );

	/**
	 * Earliest time offered in the time dropdowns.
	 *
	 * @since 2.2.0
	 *
	 * @param string $first_time Time in `H:i` format. Default `00:00`.
	 */
	$first_time = gf_business_hours_normalize_time( apply_filters( 'gravityforms_business_hours_first_time', '00:00' ), '00:00' );

	/**
	 * Latest same-day time offered in the time dropdowns.
	 *
	 * @since 2.2.0
	 *
	 * @param string $last_time Time in `H:i` format. Default `23:59`.
	 */
	$last_time = gf_business_hours_normalize_time( apply_filters( 'gravityforms_business_hours_last_time', '23:59' ), '23:59' );

	$times = array();

	foreach ( $all_times as $key => $label ) {
		// `H:i` strings sort the same way as the times they name.
		if ( $key >= $first_time && $key <= $last_time ) {
			$times[ $key ] = $label;
		}
	}

	/**
	 * Whether closing times can be after midnight (shown as "next day", until 7 am).
	 *
	 * @since 2.2.0
	 *
	 * @param bool $show_next_day_times Default true.
	 */
	$show_next_day_times = apply_filters( 'gravityforms_business_hours_next_day_times', true );

	if ( $with_after_midnight && $show_next_day_times ) {

		foreach ( $all_times as $key => $label ) {

			if ( $key > '07:00' ) {
				break;
			}

			$times[ '+' . $key ] = gf_business_hours_get_time_label( '+' . $key );
		}
	}

	return $times;
}

/**
 * Returns a time in `H:i` format, or the default when the time is not in that format.
 *
 * @since 2.2.0
 *
 * @param mixed  $time    Time to check.
 * @param string $default Value to use when `$time` is not valid.
 *
 * @return string
 */
function gf_business_hours_normalize_time( $time, $default ) {
	return ( is_string( $time ) && preg_match( '/^(?:[01]\d|2[0-3]):[0-5]\d$/D', $time ) ) ? $time : $default;
}

/**
 * Formats a stored time (`H:i`, or `+H:i` for the next day) for display.
 *
 * @since 2.2.0
 *
 * @param string $time Stored time.
 *
 * @return string Plain-text label, or an empty string when `$time` is not a valid stored time.
 */
function gf_business_hours_get_time_label( $time ) {

	$is_next_day = is_string( $time ) && 0 === strpos( $time, '+' );
	$clock_time  = gf_business_hours_normalize_time( $is_next_day ? substr( $time, 1 ) : $time, '' );

	if ( '' === $clock_time ) {
		return '';
	}

	/**
	 * Modify the time format for the displayed value
	 * @param string
	 */
	$value_format = apply_filters( 'gravityforms_business_hours_time_format', get_option( 'time_format' ) );

	$date  = DateTime::createFromFormat( '!H:i', $clock_time );
	$label = ( $date && is_string( $value_format ) && '' !== $value_format ) ? $date->format( $value_format ) : $clock_time;

	if ( $is_next_day ) {
		$label = sprintf( '%s (%s)', $label, __( 'next day', 'gravity-forms-business-hours' ) );
	}

	return $label;
}

/**
 * Finds the stored time for a label, such as `17:00` for "5:00 pm".
 *
 * Versions before 2.2.0 saved only the label when the closing time was before the opening time.
 *
 * @since 2.2.0
 *
 * @param mixed $label Time label saved with the hours.
 *
 * @return string Time in `H:i` format, or an empty string when the label is not a time.
 */
function gf_business_hours_get_time_from_label( $label ) {

	if ( ! is_string( $label ) || '' === $label ) {
		return '';
	}

	/** This filter is documented in gf_business_hours_get_time_label() */
	$site_format = apply_filters( 'gravityforms_business_hours_time_format', get_option( 'time_format' ) );

	// The site's format may have changed since the hours were saved.
	foreach ( array( $site_format, 'g:i a', 'g:i A', 'H:i' ) as $format ) {

		$has_format = is_string( $format ) && '' !== $format;
		$date       = $has_format ? DateTime::createFromFormat( '!' . $format, $label ) : false;

		// Formatting it again rules out times that PHP rolled over, such as 25:00.
		if ( $date && $date->format( $format ) === $label ) {
			return $date->format( 'H:i' );
		}
	}

	return '';
}

/**
 * Keeps only well-formed time spans and rebuilds their labels.
 *
 * Submitted values carry their own labels; they are replaced here so that only the plugin's own
 * text is ever displayed.
 *
 * @since 2.2.0
 *
 * @param mixed $list Decoded field value.
 *
 * @return array List of time spans with `day`, `daylabel`, `fromtime`, `fromtimelabel`, `totime` and `totimelabel`.
 */
function gf_business_hours_sanitize_list( $list ) {

	if ( ! is_array( $list ) ) {
		return array();
	}

	$days  = gf_business_hours_get_days();
	$clean = array();

	// The seven English day names are the stored keys; the filter only changes labels, so a day it
	// removes keeps its hours under its own name instead of losing them on the next save.
	$day_keys = array( 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday' );

	foreach ( $list as $time_span ) {

		if ( ! is_array( $time_span ) ) {
			continue;
		}

		if ( ! isset( $time_span['totime'] ) && isset( $time_span['totimelabel'] ) ) {
			$time_span['totime'] = gf_business_hours_get_time_from_label( $time_span['totimelabel'] );
		}

		if ( ! isset( $time_span['day'], $time_span['fromtime'], $time_span['totime'] ) ) {
			continue;
		}

		$day = $time_span['day'];

		$is_known_day = is_string( $day ) && in_array( $day, $day_keys, true );

		$from_label = gf_business_hours_get_time_label( $time_span['fromtime'] );
		$to_label   = gf_business_hours_get_time_label( $time_span['totime'] );

		if ( ! $is_known_day || '' === $from_label || '' === $to_label ) {
			continue;
		}

		$clean[] = array(
			'day'           => $day,
			'daylabel'      => isset( $days[ $day ] ) ? $days[ $day ] : $day,
			'fromtime'      => $time_span['fromtime'],
			'fromtimelabel' => $from_label,
			'totime'        => $time_span['totime'],
			'totimelabel'   => $to_label,
		);
	}

	return $clean;
}

/**
 * Whether days with no hours are listed as "Closed".
 *
 * @since 2.2.0
 *
 * @param GF_Field|null $field The Business Hours field.
 *
 * @return bool
 */
function gf_business_hours_show_closed_days( $field = null ) {

	/**
	 * Whether days with no hours are listed as "Closed" in entries, merge tags, exports and GravityView.
	 *
	 * @since 2.2.0
	 *
	 * @param bool          $show_closed_days Default true.
	 * @param GF_Field|null $field            The Business Hours field.
	 */
	return (bool) apply_filters( 'gravityforms_business_hours_show_closed_days', true, $field );
}

/**
 * Plain-text lines for a list of time spans, such as "Mon: 9:00 am - 5:00 pm".
 *
 * @since 2.2.0
 *
 * @param array         $list  Sanitized, sorted time spans.
 * @param GF_Field|null $field The Business Hours field.
 *
 * @return string[]
 */
function gf_business_hours_get_text_lines( $list, $field = null ) {

	$closed_days = gf_business_hours_get_closed_days( $list, $field );
	$lines       = array();

	// Week order: each day's hours, or "Closed" in the day's own place.
	foreach ( array_keys( gf_business_hours_get_days() ) as $day ) {

		foreach ( wp_list_filter( $list, array( 'day' => $day ) ) as $time_span ) {
			$lines[] = sprintf( '%s: %s - %s', $time_span['daylabel'], $time_span['fromtimelabel'], $time_span['totimelabel'] );
		}

		if ( isset( $closed_days[ $day ] ) ) {
			$lines[] = sprintf( '%s: %s', $closed_days[ $day ], __( 'Closed', 'gravity-forms-business-hours' ) );
		}
	}

	// Hours saved for a day the gravityforms_business_hours_days filter removed.
	foreach ( $list as $time_span ) {
		if ( ! array_key_exists( $time_span['day'], gf_business_hours_get_days() ) ) {
			$lines[] = sprintf( '%s: %s - %s', $time_span['daylabel'], $time_span['fromtimelabel'], $time_span['totimelabel'] );
		}
	}

	return $lines;
}

/**
 * Days with no hours in the list, when closed days are shown.
 *
 * @since 2.2.0
 *
 * @param array         $list  Sanitized time spans.
 * @param GF_Field|null $field The Business Hours field.
 *
 * @return array Day labels keyed by full English day name, in week order. Empty when closed days are hidden.
 */
function gf_business_hours_get_closed_days( $list, $field = null ) {

	if ( ! gf_business_hours_show_closed_days( $field ) ) {
		return array();
	}

	return array_diff_key( gf_business_hours_get_days(), array_flip( wp_list_pluck( $list, 'day' ) ) );
}

/**
 * Sort the list by the day and times entered
 *
 * @since 2.0
 *
 * @param  array $a Item 1 to be compared
 * @param  array $b Item 2 to be compared
 *
 * @return int    0 no change; -1 move down; +1 move up
 */
function gf_business_hours_sort_days( $a, $b ) {

	// Generate a timestamp for the different options
	$a_time = gf_business_hours_get_timestamp_from_time_span( $a );
	$b_time = gf_business_hours_get_timestamp_from_time_span( $b );

	// If same time, don't up/down sort
	if( $a_time === $b_time ) {
		return 0;
	}

	// If A > B, move down the list (+1). Otherwise, move up (-1).
	return ( $a_time > $b_time ) ? +1 : -1;
}

/**
 * Convert a timespan item into a timestamp for the blog's timezone
 *
 * @since 2.0
 *
 * @param  array $time_span Timespan array with at least day, fromtime keys
 *
 * @return float            Timestamp in float format, since that's what WP's `current_time()` returns
 */
function gf_business_hours_get_timestamp_from_time_span( $time_span, $from_or_to = 'from' ) {

	// Only allow from or to
	if( $from_or_to !== 'from' ) {
		$from_or_to = 'to';
	}

	// `fromtime` or `totime`
	$time_value = $time_span[$from_or_to.'time'];

	// Full weekday in English
	$day_value = $time_span['day'];

	// After midnight!
	// We add a day to the strtotime value
	// And strip the + from the time to use the standard `H:i` value
	if( substr( $time_value, 0, 1 ) === '+' ) {
		$day_value .= ' +1 day';
		$time_value = str_replace('+', '', $time_value);
	}

	// strtotime sentence
	$str_to_time_string = $day_value .' this week '.$time_value;

	// Blog timestamp
	$current_time = current_time( 'timestamp' );

	$timestamp = strtotime($str_to_time_string , $current_time );

	return floatval( $timestamp );
}

/**
 * Get an array of days
 *
 * @since 2.0
 *
 * @filter gravityforms_business_hours_days Modify the days array
 *
 * @return array Array of days of the week (displayed using PHP "D" formatting)
 */
function gf_business_hours_get_days() {

	/**
	 * Modify the date format for how the days appear, in PHP Date formatting
	 * @param string $date PHP Date format
	 */
	$day_format = apply_filters( 'gravityforms_business_hours_day_format', 'D' );

	// A fixed week at noon UTC. date_i18n() formats it in UTC, so neither PHP's timezone (which some
	// plugins change) nor the site's timezone can move a label onto the neighboring day.
	$monday = gmmktime( 12, 0, 0, 1, 1, 2024 );

	$days = array();

	foreach ( array( 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday' ) as $offset => $day ) {
		$days[ $day ] = date_i18n( $day_format, $monday + $offset * DAY_IN_SECONDS );
	}

	/**
	 * Modify the day values. Don't change the keys!
	 * @var array
	 */
	$days = apply_filters( 'gravityforms_business_hours_days', $days );

	return $days;
}

/**
 * Is the business open now for the passed time span?
 *
 * Uses the site's timezone (Settings > General), whatever PHP's own timezone is set to. A span that
 * closes after midnight also counts as open on the next morning.
 *
 * @since 2.0
 * @since 2.2.0 Added `$now`; uses the site timezone and handles spans that end after midnight.
 *
 * @param array                   $time_span Time span with `day`, `fromtime` and `totime`.
 * @param DateTimeInterface|null  $now       The moment to check. Default: now.
 *
 * @return bool True: open; False: not open.
 */
function gf_business_hours_is_open_now( $time_span, $now = null ) {

	$day_index = array_search( rgar( $time_span, 'day' ), array( 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday' ), true );
	$from_time = gf_business_hours_normalize_time( rgar( $time_span, 'fromtime' ), '' );
	$to_raw    = (string) rgar( $time_span, 'totime' );
	$ends_next = 0 === strpos( $to_raw, '+' );
	$to_time   = gf_business_hours_normalize_time( $ends_next ? substr( $to_raw, 1 ) : $to_raw, '' );

	if ( false === $day_index || '' === $from_time || '' === $to_time ) {
		return false;
	}

	$timezone = wp_timezone();
	$now      = $now instanceof DateTimeInterface ? DateTimeImmutable::createFromFormat( 'U', (string) $now->getTimestamp() )->setTimezone( $timezone ) : new DateTimeImmutable( 'now', $timezone );
	$monday   = $now->setISODate( (int) $now->format( 'o' ), (int) $now->format( 'W' ), 1 );

	// Check this week's span and last week's, so Sunday night's hours still count early on Monday.
	foreach ( array( 0, -7 ) as $week_offset ) {

		$date  = $monday->modify( ( $day_index + $week_offset ) . ' days' );
		$opens = $date->modify( $from_time );
		$close = $date->modify( ( $ends_next ? '+1 day ' : '' ) . $to_time );

		$is_open = $now >= $opens && $now < $close;

		if ( $is_open ) {
			return true;
		}
	}

	return false;
}

/**
 * Generate the HTML for the times select
 *
 * @param string $class Class for the select input
 * @param string $default Default value
 * @param boolean $with_after_midnight Include the hours after midnight of the next day?
 *
 * @return string HTML <select> of time options
 */
function gf_business_hours_get_times_select( $class = 'item_fromtime', $default = '', $with_after_midnight = false ) {

	$output_times = gf_business_hours_get_times( $with_after_midnight );

	$output = '<select class="' . sanitize_html_class( $class ) . '">';

	foreach( $output_times as $value => $label ) {
		$selected = selected( $default, $value, false );

		$output .= '<option value="' . esc_attr( $value ) .'"'.$selected.'>' . esc_html( $label ) . '</option>';
	}

	$output .= '</select>';

	return $output;
}

/**
 * Convert the field value into an array of days
 * @param  string $value Value of the field
 * @return array|NULL        NULL if not valid or empty; array if exists and is JSON
 */
function gf_business_hours_get_list_from_value( $value ) {

	if ( is_array( $value ) ) {
		$list = $value;
	} elseif ( is_string( $value ) ) {
		$list = json_decode( html_entity_decode( $value ), true );

		// Sometimes it's double-encoded
		if ( is_string( $list ) ) {
			$list = json_decode( $list, true );
		}
	} else {
		return NULL;
	}

	$list = gf_business_hours_sanitize_list( $list );

	if( empty( $list ) ) {
		return NULL;
	}

	// Sort the days of the week
	usort( $list, 'gf_business_hours_sort_days' );

	return $list;
}