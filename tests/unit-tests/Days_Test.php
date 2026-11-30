<?php

/**
 * @covers ::gf_business_hours_get_days
 */
class Days_Test extends WP_UnitTestCase {

	/**
	 * @var string
	 */
	private $php_timezone;

	public function set_up() {
		parent::set_up();
		$this->php_timezone = date_default_timezone_get();
	}

	public function tear_down() {
		date_default_timezone_set( $this->php_timezone );
		parent::tear_down();
	}

	public function test_days_are_monday_through_sunday() {
		$this->assertSame(
			array(
				'Monday'    => 'Mon',
				'Tuesday'   => 'Tue',
				'Wednesday' => 'Wed',
				'Thursday'  => 'Thu',
				'Friday'    => 'Fri',
				'Saturday'  => 'Sat',
				'Sunday'    => 'Sun',
			),
			gf_business_hours_get_days()
		);
	}

	/**
	 * WordPress expects PHP's timezone to be UTC, but some plugins change it. The labels must not
	 * shift to the previous day when they do.
	 *
	 * @dataProvider php_timezones
	 */
	public function test_days_do_not_depend_on_php_timezone( $timezone ) {
		date_default_timezone_set( $timezone );

		$this->assertSame(
			array( 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun' ),
			array_values( gf_business_hours_get_days() )
		);
	}

	public function php_timezones() {
		return array(
			'Tokyo'      => array( 'Asia/Tokyo' ),
			'Kiritimati' => array( 'Pacific/Kiritimati' ),
			'Honolulu'   => array( 'Pacific/Honolulu' ),
		);
	}

	public function test_days_do_not_depend_on_site_timezone() {
		update_option( 'timezone_string', 'Pacific/Kiritimati' );

		$this->assertSame(
			array( 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun' ),
			array_values( gf_business_hours_get_days() )
		);
	}

	public function test_day_format_filter_still_applies() {
		add_filter(
			'gravityforms_business_hours_day_format',
			static function () {
				return 'l';
			}
		);

		$this->assertSame( 'Wednesday', gf_business_hours_get_days()['Wednesday'] );
	}
}
