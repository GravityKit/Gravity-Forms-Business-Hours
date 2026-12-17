<?php
/**
 * Plugin Name:       Gravity Forms Business Hours by GravityKit
 * Plugin URI:        https://wordpress.org/plugins/gravity-forms-business-hours/
 * Description:       Add a Business Hours field to your Gravity Forms form.
 * Version:           2.2.0
 * Requires at least: 6.5
 * Requires PHP:      7.4
 * Author:            GravityKit
 * Author URI:        https://www.gravitykit.com
 * Text Domain:       gravity-forms-business-hours
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 */

add_action( 'gform_loaded', 'load_gf_business_hours' );

function load_gf_business_hours() {

	//------------------------------------------
	if ( class_exists("GFForms") ) {

		GFForms::include_addon_framework();

		include_once plugin_dir_path( __FILE__ ) . 'class-gf-field-business-hours.php';
		include_once plugin_dir_path( __FILE__ ) . 'helper-functions.php';
		include_once plugin_dir_path( __FILE__ ) . 'class-gf-business-hours.php';

		new GFBusinessHours;
	}
}
