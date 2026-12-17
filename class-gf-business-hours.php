<?php

class GFBusinessHours extends GFAddOn {

	/**
	 * @since 2.2.0
	 */
	const VERSION = '2.2.0';

	protected $_version = self::VERSION;
	protected $_min_gravityforms_version = "2.5";
	protected $_slug = 'gravity-forms-business-hours';
	protected $_path = 'gravity-forms-business-hours/gravity-forms-business-hours.php';
	protected $_full_path = __FILE__;
	protected $_title = 'Gravity Forms Business Hours by GravityKit';
	protected $_short_title = 'Business Hours';

	/**
	 * Enqueue scripts
	 * @return [type] [description]
	 */
	public function scripts() {

		$script_debug = defined('SCRIPT_DEBUG') && SCRIPT_DEBUG ? '' : '.min';

		$scripts = array(
			array(
				"handle" => "business_hours_app",
				"src" => $this->get_base_url() . "/assets/js/public{$script_debug}.js",
				"version" => $this->_version,
				"deps" => array("jquery"),
				'callback' => array($this, 'localize_scripts'),
				"enqueue" => array(
					array(
						"field_types" => array("business_hours"),
					),
					array(
						"admin_page" => array(
							"entry_edit",
							"entry_detail"
						),
					),
				),
			)
		);

		return array_merge(parent::scripts(), $scripts);
	}

	/**
	 * Provide translation for the scripts
	 * @return void
	 */
	public function localize_scripts() {

		$strings = array(
			'already_exists'  => __( 'These hours are already in the list.', 'gravity-forms-business-hours' ),
			'choose_day'      => __( 'Choose a day first.', 'gravity-forms-business-hours' ),
			'invalid_closing' => __( 'The closing time must be after the opening time.', 'gravity-forms-business-hours' ),
			/* translators: %s: closing time, such as "6:30 pm". */
			'closing_changed' => __( 'Closing time changed to %s, because it must be after the opening time.', 'gravity-forms-business-hours' ),
			/* translators: %s: day and hours, such as "Mon 9:00 am - 5:00 pm". */
			'will_be_saved'   => __( '%s will be saved too. To leave it out, set the day back to "Choose a day".', 'gravity-forms-business-hours' ),
			'remove'          => __( 'Remove', 'gravity-forms-business-hours' ),
		);

		wp_localize_script('business_hours_app', 'GFBusinessHours', $strings);


		wp_localize_script('business_hours_app_admin', 'GFBusinessHours', $strings);

	}

	/**
	 * Enqueue styles using the Gravity Forms Addons framework
	 *
	 * @see GFAddOn::styles()
	 * @return void
	 */
	public function styles() {
		$styles = array(
			array("handle" => "business_hours_admin_style",
			      "src" => $this->get_base_url() . "/assets/css/admin.css",
			      "version" => $this->_version,
			      "enqueue" => array(
				      array(
					      "admin_page" => array(
						      "entry_view",
						      "entry_detail",
						      "form_editor",
					      )
				      ),
			      ),
			),
			array("handle" => "business_hours_frontend_style",
			      "src" => $this->get_base_url() . "/assets/css/public.css",
			      "version" => $this->_version,
			      "deps" => array("dashicons"),
			      "enqueue" => array(
				      array("field_types" => array("business_hours")),
				      array(
					      "admin_page" => array(
						      "entry_edit",
						      "entry_detail"
					      ),
				      ),
			      ),
			),
		);
		return array_merge(parent::styles(), $styles);
	}
}
