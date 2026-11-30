<?php

/**
 * @covers ::gf_business_hours_get_times
 */
class Times_Test extends WP_UnitTestCase {

	public function test_default_range_is_the_whole_day_in_half_hours() {
		$times = gf_business_hours_get_times();

		$this->assertCount( 48, $times );
		$this->assertSame( '00:00', array_key_first( $times ) );
		$this->assertSame( '23:30', array_key_last( $times ) );
	}

	public function test_first_and_last_time_filters_limit_the_range() {
		add_filter(
			'gravityforms_business_hours_first_time',
			static function () {
				return '08:00';
			}
		);
		add_filter(
			'gravityforms_business_hours_last_time',
			static function () {
				return '18:00';
			}
		);

		$times = gf_business_hours_get_times();

		$this->assertSame( '08:00', array_key_first( $times ) );
		$this->assertSame( '18:00', array_key_last( $times ) );
		$this->assertCount( 21, $times );
	}

	public function test_limits_apply_to_the_dropdown_html() {
		add_filter(
			'gravityforms_business_hours_first_time',
			static function () {
				return '08:00';
			}
		);

		$select = gf_business_hours_get_times_select( 'item_fromtime', '09:00' );

		$this->assertStringNotContainsString( 'value="07:30"', $select );
		$this->assertStringContainsString( 'value="08:00"', $select );
		$this->assertStringContainsString( 'value="09:00" selected', $select );
	}

	public function test_invalid_filter_values_are_ignored() {
		add_filter(
			'gravityforms_business_hours_first_time',
			static function () {
				return '8am';
			}
		);
		add_filter(
			'gravityforms_business_hours_last_time',
			static function () {
				return array();
			}
		);

		$this->assertCount( 48, gf_business_hours_get_times() );
	}

	public function test_closing_times_include_the_next_morning_until_seven() {
		$times = gf_business_hours_get_times( true );

		$this->assertArrayHasKey( '+07:00', $times );
		$this->assertArrayNotHasKey( '+07:30', $times );
		$this->assertSame( '12:00 am (next day)', $times['+00:00'] );
	}

	public function test_next_day_times_stop_at_seven_for_any_interval() {
		add_filter(
			'gravityforms_business_hours_interval',
			static function () {
				return 45;
			}
		);

		$next_day = array_filter( array_keys( gf_business_hours_get_times( true ) ), static function ( $key ) {
			return 0 === strpos( $key, '+' );
		} );

		$this->assertSame( '+06:45', end( $next_day ) );
	}

	public function test_an_empty_time_format_keeps_the_hours() {
		add_filter( 'gravityforms_business_hours_time_format', '__return_empty_string' );

		$list = gf_business_hours_get_list_from_value( wp_json_encode( array( array( 'day' => 'Monday', 'fromtime' => '09:00', 'totime' => '+01:00' ) ) ) );

		$this->assertSame( '09:00', $list[0]['fromtimelabel'] );
		$this->assertSame( '01:00 (next day)', $list[0]['totimelabel'] );
	}

	public function test_next_day_times_can_be_turned_off() {
		add_filter( 'gravityforms_business_hours_next_day_times', '__return_false' );

		$this->assertArrayNotHasKey( '+00:00', gf_business_hours_get_times( true ) );
	}

	public function test_saved_hours_outside_the_range_still_display() {
		add_filter(
			'gravityforms_business_hours_first_time',
			static function () {
				return '12:00';
			}
		);

		$list = gf_business_hours_get_list_from_value( wp_json_encode( array( array( 'day' => 'Monday', 'fromtime' => '06:00', 'totime' => '09:00' ) ) ) );

		$this->assertSame( '6:00 am', $list[0]['fromtimelabel'] );
	}
}
