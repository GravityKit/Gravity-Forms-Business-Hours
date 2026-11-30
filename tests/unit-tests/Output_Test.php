<?php

class Output_Test extends WP_UnitTestCase {

	/**
	 * @var GF_Field_Business_Hours
	 */
	private $field;

	/**
	 * Monday 9-5 and Tuesday 10 am until 1 am the next day.
	 *
	 * @var string
	 */
	private $value;

	public function set_up() {
		parent::set_up();

		$this->field = new GF_Field_Business_Hours( array( 'id' => 3, 'label' => 'Hours' ) );
		$this->value = wp_json_encode(
			array(
				array( 'day' => 'Tuesday', 'fromtime' => '10:00', 'totime' => '+01:00' ),
				array( 'day' => 'Monday', 'fromtime' => '09:00', 'totime' => '17:00' ),
			)
		);
	}

	public function test_empty_values_print_nothing() {
		foreach ( array( '', 'null', '"null"', '[]', null ) as $empty ) {
			$this->assertSame( '', $this->field->get_value_entry_detail( $empty ), var_export( $empty, true ) );
			$this->assertSame( '', $this->field->get_value_export( array( '3' => $empty ), '', false, true ) );
		}

		$this->assertSame( '', $this->field->get_value_save_entry( 'null', array(), 'input_3', 0, array() ) );
	}

	public function test_entry_detail_lists_open_and_closed_days() {
		$html = $this->field->get_value_entry_detail( $this->value );

		// Gravity Forms strips the schema.org attributes from entry detail HTML.
		$this->assertStringContainsString( '<strong><span>Mon</span></strong>', $html );
		$this->assertStringContainsString( '<span>9:00 am</span> - <span>5:00 pm</span>', $html );
		$this->assertSame( 5, substr_count( $html, 'business-hours-closed' ) );
	}

	public function test_text_format_is_one_day_per_line() {
		$this->assertSame(
			"Mon: 9:00 am - 5:00 pm\nTue: 10:00 am - 1:00 am (next day)\nWed: Closed\nThu: Closed\nFri: Closed\nSat: Closed\nSun: Closed",
			$this->field->get_value_entry_detail( $this->value, '', false, 'text' )
		);
	}

	public function test_export_is_readable_text() {
		$this->assertSame(
			'Mon: 9:00 am - 5:00 pm; Tue: 10:00 am - 1:00 am (next day); Wed: Closed; Thu: Closed; Fri: Closed; Sat: Closed; Sun: Closed',
			$this->field->get_value_export( array( '3' => $this->value ), '', false, true )
		);
	}

	public function test_feed_add_ons_still_receive_the_stored_value() {
		// GFAddOn::get_field_value() calls get_value_export() without $is_csv.
		$this->assertSame( $this->value, $this->field->get_value_export( array( '3' => $this->value ), '3' ) );
	}

	public function test_text_lists_days_in_week_order() {
		$saturday = wp_json_encode( array( array( 'day' => 'Saturday', 'fromtime' => '09:00', 'totime' => '12:00' ) ) );

		$this->assertSame(
			'Mon: Closed; Tue: Closed; Wed: Closed; Thu: Closed; Fri: Closed; Sat: 9:00 am - 12:00 pm; Sun: Closed',
			$this->field->get_value_export( array( '3' => $saturday ), '', false, true )
		);
	}

	public function test_html_lists_days_in_week_order() {
		$value = wp_json_encode(
			array(
				array( 'day' => 'Monday', 'fromtime' => '09:00', 'totime' => '17:00' ),
				array( 'day' => 'Saturday', 'fromtime' => '10:00', 'totime' => '14:00' ),
			)
		);

		$text = trim( preg_replace( '/\s+/', ' ', wp_strip_all_tags( $this->field->get_value_entry_detail( $value ) ) ) );

		$this->assertSame( 'Mon 9:00 am - 5:00 pm Tue Closed Wed Closed Thu Closed Fri Closed Sat 10:00 am - 2:00 pm Sun Closed', $text );
	}

	public function test_hours_survive_a_day_removed_by_the_days_filter() {
		add_filter(
			'gravityforms_business_hours_days',
			static function ( $days ) {
				unset( $days['Saturday'], $days['Sunday'] );

				return $days;
			}
		);

		$saturday = wp_json_encode( array( array( 'day' => 'Saturday', 'fromtime' => '09:00', 'totime' => '12:00' ) ) );
		$saved    = $this->field->get_value_save_entry( $saturday, array(), 'input_3', 0, array() );

		$this->assertSame( 'Saturday', json_decode( $saved, true )[0]['day'] );
		$this->assertStringContainsString( 'Saturday: 9:00 am - 12:00 pm', $this->field->get_value_export( array( '3' => $saved ), '', false, true ) );
	}

	public function test_merge_tag_html_and_text() {
		$html = $this->field->get_value_merge_tag( $this->value, 3, array(), array(), '', $this->value, false, false, 'html', false );
		$text = $this->field->get_value_merge_tag( $this->value, 3, array(), array(), '', $this->value, false, false, 'text', false );

		$this->assertStringContainsString( 'itemprop="opens" content="09:00">9:00 am', $html );
		$this->assertStringNotContainsString( 'open_label', $html );
		$this->assertStringStartsWith( "Mon: 9:00 am - 5:00 pm\nTue:", $text );
	}

	public function test_merge_tag_replacement_in_a_notification() {
		$form = array(
			'id'     => 1,
			'title'  => 'Hours',
			'fields' => array( $this->field ),
		);

		$entry = array(
			'id'      => 1,
			'form_id' => 1,
			'3'       => $this->value,
		);

		$text = GFCommon::replace_variables( 'Hours: {Hours:3}', $form, $entry, false, false, false, 'text' );

		$this->assertStringStartsWith( "Hours: Mon: 9:00 am - 5:00 pm\nTue: 10:00 am - 1:00 am (next day)", $text );
	}

	public function test_hide_closed_days_filter() {
		add_filter( 'gravityforms_business_hours_show_closed_days', '__return_false' );

		$html = $this->field->get_value_entry_detail( $this->value );

		$this->assertStringNotContainsString( 'business-hours-closed', $html );
		$this->assertStringContainsString( 'business-hours-open', $html );
		$this->assertSame(
			'Mon: 9:00 am - 5:00 pm; Tue: 10:00 am - 1:00 am (next day)',
			$this->field->get_value_export( array( '3' => $this->value ), '', false, true )
		);
	}

	public function test_hide_closed_days_filter_receives_the_field() {
		$received = null;

		add_filter(
			'gravityforms_business_hours_show_closed_days',
			static function ( $show, $field ) use ( &$received ) {
				$received = $field;

				return $show;
			},
			10,
			2
		);

		$this->field->get_value_entry_detail( $this->value );

		$this->assertSame( $this->field, $received );
	}
}
