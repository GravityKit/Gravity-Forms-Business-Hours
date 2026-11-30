<?php
/**
 * Business Hours unit test bootstrap.
 *
 * Loads the WordPress test suite, Gravity Forms and this plugin. `GF_PLUGIN_DIR` selects the
 * Gravity Forms build; gkunit sets it and `WP_TESTS_DIR`.
 *
 * @since 2.2.0
 */

$gf_bh_tests_dir     = __DIR__;
$gf_bh_plugin_dir    = dirname( $gf_bh_tests_dir );
$gf_bh_wp_tests_dir  = getenv( 'WP_TESTS_DIR' ) ?: '/tmp/wordpress-tests-lib';
$gf_bh_gf_plugin_dir = getenv( 'GF_PLUGIN_DIR' ) ?: dirname( $gf_bh_plugin_dir ) . '/gravityforms';

if ( ! defined( 'WP_TESTS_PHPUNIT_POLYFILLS_PATH' ) ) {
	define( 'WP_TESTS_PHPUNIT_POLYFILLS_PATH', $gf_bh_plugin_dir . '/vendor/yoast/phpunit-polyfills' );
}

require_once $gf_bh_wp_tests_dir . '/includes/functions.php';

$_SERVER['REMOTE_ADDR'] = '127.0.0.1';

tests_add_filter(
	'pre_http_request',
	static function () {
		return new WP_Error( 'http_blocked', 'HTTP calls are blocked in unit tests.' );
	}
);

// The plugin loads first so its `gform_loaded` callback is registered before Gravity Forms fires it.
tests_add_filter(
	'muplugins_loaded',
	static function () use ( $gf_bh_plugin_dir, $gf_bh_gf_plugin_dir ) {
		if ( ! file_exists( $gf_bh_gf_plugin_dir . '/gravityforms.php' ) ) {
			throw new RuntimeException( 'Gravity Forms not found at ' . $gf_bh_gf_plugin_dir . '. Set GF_PLUGIN_DIR.' );
		}

		require_once $gf_bh_plugin_dir . '/gravity-forms-business-hours.php';
		require_once $gf_bh_gf_plugin_dir . '/gravityforms.php';

		// The test suite rewrites tables to temporary ones, which Gravity Forms' schema upgrade cannot use.
		remove_all_filters( 'query' );

		if ( function_exists( 'gf_upgrade' ) ) {
			gf_upgrade()->maybe_upgrade();
		}
	}
);

// Gravity Forms warns about unbuilt asset files while it loads; nothing else should be hidden.
set_error_handler(
	static function ( $errno, $errstr, $errfile ) {
		return false !== strpos( $errfile, 'gravityforms' ) && false !== strpos( $errstr, 'filemtime()' );
	},
	E_WARNING
);

require_once $gf_bh_wp_tests_dir . '/includes/bootstrap.php';

restore_error_handler();
