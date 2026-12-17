<?php

/**
 * Reading what visitors submitted, and the field's controls.
 *
 * @covers GF_Field_Business_Hours
 */
class Input_Test extends WP_UnitTestCase {

	private function get_field( $properties = array() ) {
		return new GF_Field_Business_Hours( array_merge( array( 'id' => 2, 'formId' => 1, 'label' => 'Hours' ), $properties ) );
	}

	/**
	 * What 2.1.3 saved when the closing time was before the opening time.
	 */
	private function get_value_without_closing_time( $label ) {
		return wp_json_encode(
			array(
				array(
					'day'           => 'Friday',
					'daylabel'      => 'Fri',
					'fromtime'      => '18:00',
					'fromtimelabel' => '6:00 pm',
					'totime'        => null,
					'totimelabel'   => $label,
				),
			)
		);
	}

	public function test_hours_saved_without_a_closing_time_are_not_closed() {
		$text = $this->get_field()->get_text_value( $this->get_value_without_closing_time( '5:00 pm' ), "\n" );

		$this->assertStringContainsString( 'Fri: 6:00 pm - 5:00 pm', $text );
		$this->assertStringNotContainsString( 'Fri: Closed', $text );
	}

	public function test_closing_time_is_found_after_the_time_format_changed() {
		update_option( 'time_format', 'H:i' );

		$list = gf_business_hours_get_list_from_value( $this->get_value_without_closing_time( '5:00 pm' ) );

		$this->assertSame( '17:00', $list[0]['totime'] );
		$this->assertSame( '17:00', $list[0]['totimelabel'] );
	}

	/**
	 * @dataProvider data_labels_that_are_not_times
	 */
	public function test_labels_that_are_not_times_are_ignored( $label ) {
		$this->assertSame( '', gf_business_hours_get_time_from_label( $label ) );
		$this->assertNull( gf_business_hours_get_list_from_value( $this->get_value_without_closing_time( $label ) ) );
	}

	public function data_labels_that_are_not_times() {
		return array(
			'empty'     => array( '' ),
			'null'      => array( null ),
			'array'     => array( array( '5:00 pm' ) ),
			'html'      => array( '<b>5:00 pm</b>' ),
			'too large' => array( '25:00' ),
		);
	}

	public function test_required_message_says_what_to_do() {
		$field = $this->get_field( array( 'isRequired' => true ) );

		$field->validate( 'null', array() );

		$this->assertTrue( $field->failed_validation );
		$this->assertStringContainsString( 'click Add Hours', $field->validation_message );
	}

	public function test_required_field_accepts_hours() {
		$field = $this->get_field( array( 'isRequired' => true ) );

		$field->validate( wp_json_encode( array( array( 'day' => 'Monday', 'fromtime' => '09:00', 'totime' => '17:00' ) ) ), array() );

		$this->assertEmpty( $field->failed_validation );
	}

	public function test_controls_are_labeled_and_no_day_is_chosen() {
		$html = $this->get_field()->get_field_input( array( 'id' => 1 ) );

		foreach ( array( 'Day', 'Opens', 'Closes' ) as $label ) {
			$this->assertStringContainsString( '>' . $label . '</span><select', $html );
		}

		$this->assertMatchesRegularExpression( '/<select class="item_day"[^>]*><option value="">Choose a day</', $html );
		$this->assertStringContainsString( '<button type="button" class="button', $html );
	}
}
