<?php

/**
 * @covers ::gf_business_hours_is_open_now
 */
class Open_Now_Test extends WP_UnitTestCase {

	private $php_timezone;

	public function set_up() {
		parent::set_up();

		$this->php_timezone = date_default_timezone_get();

		update_option( 'timezone_string', 'America/New_York' );
	}

	public function tear_down() {
		date_default_timezone_set( $this->php_timezone );

		parent::tear_down();
	}

	/**
	 * A moment given as wall-clock time in New York, the site timezone.
	 */
	private function new_york( $local ) {
		return new DateTimeImmutable( $local, new DateTimeZone( 'America/New_York' ) );
	}

	private function span( $day, $from, $to ) {
		return array( 'day' => $day, 'fromtime' => $from, 'totime' => $to );
	}

	public function test_open_during_the_span() {
		// November 30, 2026 is a Monday.
		$this->assertTrue( gf_business_hours_is_open_now( $this->span( 'Monday', '09:00', '17:00' ), $this->new_york( '2026-11-30 12:00' ) ) );
	}

	public function test_closed_before_and_at_closing_time() {
		$span = $this->span( 'Monday', '09:00', '17:00' );

		$this->assertFalse( gf_business_hours_is_open_now( $span, $this->new_york( '2026-11-30 08:59' ) ) );
		$this->assertFalse( gf_business_hours_is_open_now( $span, $this->new_york( '2026-11-30 17:00' ) ) );
	}

	public function test_closed_on_another_day() {
		$this->assertFalse( gf_business_hours_is_open_now( $this->span( 'Monday', '09:00', '17:00' ), $this->new_york( '2026-12-01 12:00' ) ) );
	}

	public function test_uses_the_site_timezone_whatever_php_is_set_to() {
		date_default_timezone_set( 'Asia/Tokyo' );

		$this->assertTrue( gf_business_hours_is_open_now( $this->span( 'Monday', '09:00', '17:00' ), $this->new_york( '2026-11-30 12:00' ) ) );
	}

	public function test_a_span_after_midnight_counts_the_next_morning() {
		$span = $this->span( 'Tuesday', '20:00', '+02:00' );

		$this->assertTrue( gf_business_hours_is_open_now( $span, $this->new_york( '2026-12-01 23:30' ) ) );
		$this->assertTrue( gf_business_hours_is_open_now( $span, $this->new_york( '2026-12-02 01:30' ) ) );
		$this->assertFalse( gf_business_hours_is_open_now( $span, $this->new_york( '2026-12-02 02:30' ) ) );
	}

	public function test_sunday_night_hours_count_early_on_monday() {
		$this->assertTrue( gf_business_hours_is_open_now( $this->span( 'Sunday', '22:00', '+03:00' ), $this->new_york( '2026-11-30 01:00' ) ) );
	}

	public function test_a_malformed_span_is_never_open() {
		$this->assertFalse( gf_business_hours_is_open_now( $this->span( 'Funday', '09:00', '17:00' ), $this->new_york( '2026-11-30 12:00' ) ) );
		$this->assertFalse( gf_business_hours_is_open_now( $this->span( 'Monday', '9am', '17:00' ), $this->new_york( '2026-11-30 12:00' ) ) );
	}
}
