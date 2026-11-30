<?php
/**
 * Post-activation smoke test, run with `wp eval-file` by bin/smoke.sh.
 *
 * Adds a Business Hours field to a new form, submits an entry through Gravity Forms, and checks
 * what was saved and how it displays. Exits non-zero on the first failure.
 */

$gf_bh_check = static function ( $passed, $message ) {
	if ( ! $passed ) {
		WP_CLI::error( 'FAIL: ' . $message );
	}

	WP_CLI::log( 'ok: ' . $message );
};

WP_CLI::log( sprintf( 'WordPress %s, Gravity Forms %s, PHP %s', get_bloginfo( 'version' ), GFForms::$version, PHP_VERSION ) );

$gf_bh_check( is_plugin_active( 'gravity-forms-business-hours/gravity-forms-business-hours.php' ), 'plugin is active' );
$gf_bh_check( 'business_hours' === GF_Fields::get( 'business_hours' )->type, 'the business_hours field type is registered' );

$form_id = GFAPI::add_form(
	array(
		'title'  => 'Smoke ' . wp_generate_uuid4(),
		'fields' => array(
			array( 'id' => 1, 'type' => 'text', 'label' => 'Business name' ),
			array( 'id' => 2, 'type' => 'business_hours', 'label' => 'Hours' ),
		),
	)
);

$gf_bh_check( is_int( $form_id ), 'form with a Business Hours field created' );

$form = GFAPI::get_form( $form_id );

$gf_bh_check( 'business_hours' === GFAPI::get_field( $form, 2 )->type, 'form keeps the field as business_hours' );

$html = GFFormDisplay::get_form( $form_id, false, false );

$gf_bh_check( false !== strpos( $html, '<option value="Monday">Mon</option>' ), 'form renders the day dropdown' );

$result = GFAPI::submit_form(
	$form_id,
	array(
		'input_1' => 'Smoke Bakery',
		'input_2' => wp_json_encode(
			array(
				array( 'day' => 'Monday', 'daylabel' => '<b>x</b>', 'fromtime' => '09:00', 'totime' => '17:00' ),
				array( 'day' => 'Tuesday', 'fromtime' => '10:00', 'totime' => '+01:00' ),
			)
		),
	)
);

$gf_bh_check( ! is_wp_error( $result ) && ! empty( $result['is_valid'] ), 'entry submitted' );

$entry = GFAPI::get_entry( $result['entry_id'] );
$saved = json_decode( rgar( $entry, '2' ), true );

$gf_bh_check( 'Mon' === rgars( $saved, '0/daylabel' ), 'saved value uses the plugin\'s own labels' );
$gf_bh_check( '1:00 am (next day)' === rgars( $saved, '1/totimelabel' ), 'after-midnight closing time saved' );

$field = GFAPI::get_field( $form, 2 );

// The CSV export gets readable text; feed add-ons (no $is_csv) keep the stored JSON.
$gf_bh_csv = $field->get_value_export( $entry, '', false, true );

$gf_bh_check(
	0 === strpos( $gf_bh_csv, 'Mon: 9:00 am - 5:00 pm; Tue: 10:00 am - 1:00 am (next day); Wed: Closed' ),
	'CSV export text: ' . $gf_bh_csv
);

$gf_bh_check(
	is_array( json_decode( $field->get_value_export( $entry ), true ) ),
	'feed export keeps the stored value: ' . $field->get_value_export( $entry )
);

GFAPI::delete_form( $form_id );

WP_CLI::success( 'Smoke test passed.' );
