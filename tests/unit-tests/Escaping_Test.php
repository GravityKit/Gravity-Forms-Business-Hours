<?php

class Escaping_Test extends WP_UnitTestCase {

	/**
	 * A time format whose output contains markup, as a site's time format or the
	 * `gravityforms_business_hours_time_format` filter can produce.
	 */
	public function test_time_dropdown_labels_are_escaped() {
		add_filter(
			'gravityforms_business_hours_time_format',
			static function () {
				return '\<\b\>g:i';
			}
		);

		$select = gf_business_hours_get_times_select( 'item_fromtime', '09:00' );

		$this->assertStringContainsString( '&lt;b&gt;9:00', $select );
		$this->assertStringNotContainsString( '<b>', $select );
	}

	public function test_time_dropdown_has_an_accessible_name() {
		$this->assertStringContainsString( '<select class="item_fromtime" aria-label="Opens">', gf_business_hours_get_times_select( 'item_fromtime', '09:00', false, 'Opens' ) );
		$this->assertStringContainsString( '<select class="item_totime">', gf_business_hours_get_times_select( 'item_totime' ) );
	}

	public function test_submitted_labels_are_replaced_with_the_plugins_own() {
		$value = wp_json_encode(
			array(
				array(
					'day'           => 'Monday',
					'daylabel'      => '<img src=x onerror=alert(1)>',
					'fromtime'      => '09:00',
					'fromtimelabel' => '<script>alert(1)</script>',
					'totime'        => '17:00',
					'totimelabel'   => '"><svg onload=alert(1)>',
				),
			)
		);

		$list = gf_business_hours_get_list_from_value( $value );

		$this->assertSame( 'Mon', $list[0]['daylabel'] );
		$this->assertSame( '9:00 am', $list[0]['fromtimelabel'] );
		$this->assertSame( '5:00 pm', $list[0]['totimelabel'] );
	}

	public function test_malformed_spans_are_dropped() {
		$value = wp_json_encode(
			array(
				array( 'day' => 'Funday', 'fromtime' => '09:00', 'totime' => '17:00' ),
				array( 'day' => 'Monday', 'fromtime' => '9am', 'totime' => '17:00' ),
				array( 'day' => 'Monday', 'fromtime' => '09:00', 'totime' => '<b>' ),
				'not an array',
				array( 'day' => 'Tuesday', 'fromtime' => '10:00', 'totime' => '+01:00' ),
			)
		);

		$list = gf_business_hours_get_list_from_value( $value );

		$this->assertCount( 1, $list );
		$this->assertSame( 'Tuesday', $list[0]['day'] );
		$this->assertSame( '1:00 am (next day)', $list[0]['totimelabel'] );
	}

	public function test_a_time_with_a_trailing_newline_is_dropped_without_an_error() {
		$list = gf_business_hours_get_list_from_value( wp_json_encode( array( array( 'day' => 'Monday', 'fromtime' => "09:00\n", 'totime' => '17:00' ) ) ) );

		$this->assertNull( $list );
	}

	public function test_saved_value_holds_only_clean_spans() {
		$field = new GF_Field_Business_Hours( array( 'id' => 1 ) );

		$saved = $field->get_value_save_entry(
			wp_json_encode( array( array( 'day' => 'Friday', 'daylabel' => '<b>x</b>', 'fromtime' => '08:00', 'totime' => '12:00' ) ) ),
			array(),
			'input_1',
			0,
			array()
		);

		$this->assertStringNotContainsString( '<b>', $saved );
		$this->assertSame( 'Fri', json_decode( $saved, true )[0]['daylabel'] );
	}
}
