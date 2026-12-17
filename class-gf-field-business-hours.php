<?php

if ( ! class_exists( 'GF_Field' ) ) {
	die();
}

/**
 * @since 2.0
 */
class GF_Field_Business_Hours extends GF_Field {

	public $type = 'business_hours';

	public $inputType = 'business_hours';

	public function __construct( $data = array() ) {
		parent::__construct( $data );

		$this->add_hooks();
	}

	/**
	 * Add filters to improve GravityView output
	 *
	 * @since 2.0
	 */
	private function add_hooks() {

		if ( function_exists( 'gravityview_strip_whitespace' ) ) {
			add_filter( 'gravityforms_business_hours_output_template', 'gravityview_strip_whitespace' );
		}

		add_action( 'gform_editor_js_set_default_values', array( $this, 'js_set_default_values' ) );

	}

	/**
	 * Set default label to "Business Hours"
     *
     * @since 2.1
     *
     * @return void
	 */
	function js_set_default_values() {
		?>
		case "<?php echo $this->type; ?>" :
			field.label = <?php echo json_encode( esc_html__( 'Business Hours', 'gravity-forms-business-hours' ) ); ?>;
			field.inputs = null;
			field.clockType = '12';
			break;
		<?php
	}

	/**
	 * Set the field value on the Entries page
	 * @param  [type] $value    [description]
	 * @param  [type] $form_id  [description]
	 * @param  [type] $field_id [description]
	 * @param  array  $entry    GF entry array
	 * @return [type]           [description]
	 */
	public function business_hours_entries( $value, $form_id, $field_id, $entry = array() ) {

		$form = GFAPI::get_form( $form_id );

		return $this->display_entry_field_value( $value );
	}

	/**
	 * Limit the settings available for the field
	 *
	 * @return array
	 */
	function get_form_editor_field_settings() {
		return array(
			'label_setting',
			'visibility_setting',
			'admin_label_setting',
			'rules_setting',
			'description_setting',
			'conditional_logic_field_setting',
			'css_class_setting',
		);
	}

	/**
	 * Modify the name of the field type in the Form Editor
	 * @return string       Field type string
	 */
	public function get_form_editor_field_title() {
		return esc_attr__( 'Business Hours', 'gravity-forms-business-hours' );
	}

	/**
	 * Icon for the field's button in the form editor.
	 *
	 * @since 2.2.0
	 *
	 * @return string
	 */
	public function get_form_editor_field_icon() {
		return 'gform-icon--time';
	}

	/**
	 * Groups the dropdowns for screen readers, with the field label as the group's name.
	 *
	 * @since 2.2.0
	 *
	 * @param array $form The form.
	 *
	 * @return string
	 */
	public function get_field_container_tag( $form ) {
		return GFCommon::is_legacy_markup_enabled( $form ) ? parent::get_field_container_tag( $form ) : 'fieldset';
	}

	/**
	 * Generate the field input HTML
	 *
	 * @param array $form
	 * @param string $value
	 * @param null $entry
	 *
	 * @return string
	 */
	function get_field_input( $form, $value = '', $entry = null ) {

		// In the editor, just show the placeholder
		if ( $this->is_form_editor() ) {
			return "<div class='gf-html-container gf-business-hours-container'><span class='gf_blockheader'><i class='gform-icon gform-icon--time' aria-hidden='true'></i> " . __('Business Hours', 'gravity-forms-business-hours') . '</span><span>' . __('This is a content placeholder. Preview this form to view the Business Hours field.', 'gravity-forms-business-hours') . "</span></div>";
		}

		$return = '';

		$list = gf_business_hours_get_list_from_value( $value );

		$list_string = '';

		// Populate existing list items
		if (!empty($list)) {

			foreach ($list as $list_value) {
				$list_string .= '<div class="business_hours_list_item">';

				$list_string .= '<strong>' . esc_html( $list_value['daylabel'] ) . '</strong>';
				$list_string .= '<span>' . esc_html( $list_value['fromtimelabel'] ) . '</span>';
				$list_string .= ' - ';
				$list_string .= '<span>' . esc_html( $list_value['totimelabel'] ) . '</span>';
				$remove_label = sprintf( '%s %s %s - %s', __( 'Remove', 'gravity-forms-business-hours' ), $list_value['daylabel'], $list_value['fromtimelabel'], $list_value['totimelabel'] );
				$list_string .= '<button type="button" class="business_hours_remove_button gform-theme-no-framework" aria-label="' . esc_attr( $remove_label ) . '"><i class="dashicons dashicons-dismiss" aria-hidden="true"></i></button>';
				$list_string .= '</div>';
			}
		}

		$return .= '
				<div rel="business_hours_' . absint( $this->id ) . '" class="business_hours field_setting business_hours_item ginput_container ginput_container_business_hours">
					<input type="hidden" name="input_' . absint( $this->id ) . '" value="' . esc_attr( wp_json_encode( $list ) ) . '" />
						<div class="business_hours_list">' . $list_string . '</div>
					   <div class="business_hours_add_form">
							';
		$return .= $this->get_control_html( __( 'Day', 'gravity-forms-business-hours' ), $this->get_day_select( $this->get_first_input_id( $form ) ) );

		/**
		 * Change the default start time.
		 * @param string $time Time in 'H:i' format
		 */
		$default_start_time = apply_filters( 'gravityforms_business_hours_default_start_time', '09:00' );

		/**
		 * Change the default end time
		 * @param string $time Time in 'H:i' format
		 */
		$default_end_time = apply_filters( 'gravityforms_business_hours_default_end_time', '17:00' );

		$return .= $this->get_control_html( __( 'Opens', 'gravity-forms-business-hours' ), gf_business_hours_get_times_select( 'item_fromtime', $default_start_time ) );
		$return .= $this->get_control_html( __( 'Closes', 'gravity-forms-business-hours' ), gf_business_hours_get_times_select( 'item_totime', $default_end_time, true ) );

		$return .= '<button type="button" class="button gform-theme-button gform-theme-button--secondary business_hours_add_button"><span aria-hidden="true">+</span> ' . esc_html__( 'Add Hours', 'gravity-forms-business-hours' ) . '</button>
					   </div>
					   <div class="business_hours_message" role="status"></div>
				</div>
			';

		return $return;
	}

	/**
	 * Wraps a dropdown in its visible label.
	 *
	 * @since 2.2.0
	 *
	 * @param string $label  Plain-text label.
	 * @param string $select Dropdown HTML.
	 *
	 * @return string
	 */
	private function get_control_html( $label, $select ) {
		return '<label class="business_hours_control"><span class="business_hours_control_label">' . esc_html( $label ) . '</span>' . $select . '</label>';
	}

	/**
	 * Build a select field with the full name of the day as the value and abreviation as the label
	 *
	 * Starts on an empty choice, so a selected day is always one the visitor picked.
	 *
	 * @since 2.2.0 Added `$id`.
	 *
	 * @param string $id HTML ID for the select.
	 *
	 * @return string HTML <select> field
	 */
	private function get_day_select( $id ) {

		$output = '<select class="item_day" id="' . esc_attr( $id ) . '" ' . $this->get_aria_describedby() . '>';

		$output .= '<option value="">' . esc_html__( 'Choose a day', 'gravity-forms-business-hours' ) . '</option>';

		$days = gf_business_hours_get_days();

		foreach ($days as $key => $value) {
			$output .= '<option value="'.esc_attr( $key ).'">'.esc_html( $value ).'</option>';
		}

		$output .= '</select>';

		return $output;
	}


	/**
	 * Encode the field value
	 * @param  [type] $value [description]
	 * @param  [type] $lead  [description]
	 * @param  [type] $field [description]
	 * @param  [type] $form  [description]
	 * @return [type]        [description]
	 */
	public function get_value_save_entry( $value, $form, $input_name, $lead_id, $lead ) {

		$list = gf_business_hours_get_list_from_value( $value );

		// Only well-formed hours are stored, with labels the plugin built itself.
		return empty( $list ) ? '' : wp_json_encode( $list );
	}

	/**
	 * Validate the field value.
	 *
	 * @param  mixed $value  Field value
	 * @param  array $form   Gravity Forms form array
	 * @return void
	 */
	public function validate( $value, $form ) {

		$list = gf_business_hours_get_list_from_value( $value );

		if ( $this->isRequired && empty( $list ) ) {
			$this->failed_validation = true;
			$this->validation_message = __( 'This field is required. Choose a day and its hours, then click Add Hours.', 'gravity-forms-business-hours' );
		}
	}

	/**
	 * Show the business hours in the Admin
	 *
	 * @param array|string $value
	 * @param array $entry
	 * @param string $field_id
	 * @param array $columns
	 * @param array $form
	 *
	 * @return string
	 */
	public function get_value_entry_list( $value, $entry, $field_id, $columns, $form ) {

		if ( is_array( $value ) ) {
			return '';
		}

		$value = $this->display_entry_field_value( $value );

		return parent::get_value_entry_list( $value, $entry, $field_id, $columns, $form );
	}

	/**
	 * Display the populated field value - not editable
	 *
	  * @param  mixed $value           Field value
	  * @param  bool  $show_open_label Whether to mark a span that is open right now
	  * @return string                 HTML output of the field, or an empty string when no hours are set
	  */
	 private function display_entry_field_value( $value, $show_open_label = true ) {

	 	$list = gf_business_hours_get_list_from_value( $value );

	 	if ( $list ) {

			/**
			 * @link https://schema.org/LocalBusiness
			 */
			$content = '<div class="business_hours_list_item" itemscope itemtype="https://schema.org/LocalBusiness">';

			// HTML for each day, keyed by full English day name, so the output follows the week.
			$items = array();

			foreach ($list as $time_span) {

				/**
				 * Generate schema.org markup
				 * @link https://schema.org/openingHours
				 */
				$datetime = sprintf( '%s %s-%s', substr($time_span['day'], 0, 2), $time_span['fromtime'], str_replace('+', '', $time_span['totime'] ) );

				$open_label = $show_open_label ? $this->get_open_label( $time_span ) : '';

				if ( '' !== $open_label ) {
					// GravityView and the entry screens show hours without the form's own styles.
					wp_enqueue_style( 'business_hours_output_style', plugins_url( 'assets/css/output.css', __FILE__ ), array(), GFBusinessHours::VERSION );
				}

				$output_template = '
					<div class="business-hours business-hours-open">
						<time itemprop="openingHoursSpecification" itemscope itemtype="https://schema.org/OpeningHoursSpecification" datetime="{{datetime}}">
							<strong itemprop="dayOfWeek" itemscope itemtype="https://schema.org/DayOfWeek" rel="{{daylabel}}"><span itemprop="name" content="{{day}}">{{daylabel}}</span></strong>
							<span itemprop="opens" content="{{fromtime}}">{{fromtimelabel}}</span> - <span itemprop="closes" content="{{totime}}">{{totimelabel}}</span>
							{{open_label}}
						</time>
					</div>';

				$replacements = array(
					'{{datetime}}' => esc_attr( $datetime ),
					'{{day}}' => esc_attr( $time_span['day'] ),
					'{{daylabel}}' => esc_html( $time_span['daylabel'] ),
					'{{fromtime}}' => esc_attr( $time_span['fromtime'] ),
					'{{fromtimelabel}}' => esc_html( $time_span['fromtimelabel'] ),
					'{{totime}}' => esc_attr( $time_span['totime'] ),
					'{{totimelabel}}' => esc_html( $time_span['totimelabel'] ),
					'{{open_label}}' => $open_label,
				);

				/**
				 * Modify the output of the open days. Data inside {{brackets}} will be replaced with the appropriate values.
				 * @param string $output_template HTML code
				 * @param  array $time_span description
				 * @param  array $replacements Default values to replace with
				 */
				$output_template = apply_filters( 'gravityforms_business_hours_output_template', $output_template, $time_span, $replacements );

				// Replace the keys ({{placeholders}}) with the data values
				$item_output = str_replace( array_keys( $replacements ), array_values( $replacements), $output_template );

				$items[ $time_span['day'] ][] = $item_output;
			}

			// List the days with no hours as closed
			foreach ( gf_business_hours_get_closed_days( $list, $this ) as $closed_day => $day_label ) {

				$output_template = '
					<div class="business-hours business-hours-closed">
						<strong>{{day}}</strong> <span>{{closed_label}}</span>
					</div>';

				$replacements = array(
					'{{day}}' => esc_html( $day_label ),
					'{{closed_label}}' => esc_html__( 'Closed', 'gravity-forms-business-hours' ),
				);

				/**
				 * Modify the output of the open days. Data inside {{brackets}} will be replaced with the appropriate values.
				 * @param string $output_template HTML code
				 * @param  string $day Day of the week value
				 * @param  array $replacements Default values to replace with
				 */
				$output_template = apply_filters( 'gravityforms_business_hours_output_closed_template', $output_template, $day_label, $replacements );

				// Replace the keys ({{placeholders}}) with the data values
				$item_output = str_replace( array_keys( $replacements ), array_values( $replacements), $output_template );

				$items[ $closed_day ][] = $item_output;
			}

			// Week order first, then hours saved for a day the gravityforms_business_hours_days filter removed.
			$week_order = array_fill_keys( array( 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday' ), array() );

			foreach ( array_merge( $week_order, $items ) as $day_items ) {
				$content .= implode( '', $day_items );
			}

			$content .= "</div>";

			return $content;
		}

		return '';
	}

	/**
	 * Generate the Open Now lael
	 * @param  array $time_span Time span array
	 * @return string            HTML output, if open. Empty string if not.
	 */
	private function get_open_label( $time_span ) {

		$output = '';

		if( gf_business_hours_is_open_now( $time_span ) ) {

			$output = '<span class="open_label">';
			$output .= esc_html__('Open Now', 'gravity-forms-business-hours');
			$output .= '</span>';
		}

		/**
		 * Modify the label for Open now
		 * @var string
		 */
		$output = apply_filters('gravityforms_business_hours_open_label', $output, $time_span );

		return $output;
	}

	function get_value_entry_detail( $value, $currency = '', $use_text = false, $format = 'html', $media = 'screen' ) {

		if ( 'text' === $format ) {
			return $this->get_text_value( $value, "\n" );
		}

		// "Open Now" describes the moment the page is viewed, which is wrong by the time an email is read.
		$value = $this->display_entry_field_value( $value, 'email' !== $media );

		$value = parent::get_value_entry_detail( $value, $currency, $use_text, $format, $media ); // TODO: Change the autogenerated stub

		// Don't nl2br() the HTML we send
		$value = str_replace( array( '<br />', '<br>' ), '', $value );

		return $value;
	}

	/**
	 * Hours as plain text, one day per line or joined by `$separator`.
	 *
	 * @since 2.2.0
	 *
	 * @param mixed  $value     Field value.
	 * @param string $separator Separator between days.
	 *
	 * @return string Empty string when no hours are set.
	 */
	public function get_text_value( $value, $separator ) {

		$list = gf_business_hours_get_list_from_value( $value );

		if ( empty( $list ) ) {
			return '';
		}

		return implode( $separator, gf_business_hours_get_text_lines( $list, $this ) );
	}

	/**
	 * Output for the field's merge tag, used in notifications and confirmations.
	 *
	 * @since 2.2.0
	 *
	 * @return string
	 */
	public function get_value_merge_tag( $value, $input_id, $entry, $form, $modifier, $raw_value, $url_encode, $esc_html, $format, $nl2br ) {

		$output = ( 'text' === $format ) ? $this->get_text_value( $raw_value, "\n" ) : $this->display_entry_field_value( $raw_value, false );

		return $url_encode ? urlencode( $output ) : $output;
	}

	/**
	 * Hours in CSV entry exports, as "Mon: 9:00 am - 5:00 pm; Tue: …".
	 *
	 * Feed add-ons call this without `$is_csv` and receive the stored JSON, as before.
	 *
	 * @since 2.2.0
	 *
	 * @return string
	 */
	public function get_value_export( $entry, $input_id = '', $use_text = false, $is_csv = false ) {

		$input_id = $input_id ? $input_id : $this->id;

		if ( ! $is_csv ) {
			return parent::get_value_export( $entry, $input_id, $use_text, $is_csv );
		}

		return $this->get_text_value( rgar( $entry, $input_id ), '; ' );
	}

	function allow_html() {
		return true;
	}

	function get_allowable_tags( $form_id = null ) {
		return '<div><time><strong><span>';
	}

	/**
	 * Returns the field button properties for the form editor. The array contains two elements:
	 * 'group' => 'standard_fields' // or  'advanced_fields', 'post_fields', 'pricing_fields'
	 * 'text'  => 'Button text'
	 *
	 * Built-in fields don't need to implement this because the buttons are added in sequence in GFFormDetail
	 *
	 * @return array
	 */
	public function get_form_editor_button() {
		return array(
			'group' => 'advanced_fields',
			'text'  => $this->get_form_editor_field_title()
		);
	}

}

GF_Fields::register( new GF_Field_Business_Hours() );