<?php

class GF_Version_Test extends WP_UnitTestCase {
	public function test_reports_gravity_forms_version() {
		fwrite( STDERR, "\nGravity Forms " . GFForms::$version . ', WordPress ' . get_bloginfo( 'version' ) . ', PHP ' . PHP_VERSION . "\n" );
		$this->assertTrue( class_exists( 'GF_Field_Business_Hours' ) );
	}
}
