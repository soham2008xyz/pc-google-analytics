<?php
/**
 * Loads WordPress's test library and the plugin. Run through tests/run.sh,
 * which sets WP_TESTS_DIR (the library) and WP_CORE_DIR (a WordPress folder
 * with the plugin in it).
 */

if ( ! getenv( 'WP_TESTS_DIR' ) || ! getenv( 'WP_CORE_DIR' ) ) {
	echo "Run these tests with tests/run.sh.\n";
	exit( 1 );
}

define( 'WP_TESTS_CONFIG_FILE_PATH', __DIR__ . '/wp-tests-config.php' );

require_once getenv( 'WP_TESTS_DIR' ) . '/includes/functions.php';

tests_add_filter( 'muplugins_loaded', function () {
	require WP_PLUGIN_DIR . '/pc-google-analytics/pc-google-analytics.php';
} );

require getenv( 'WP_TESTS_DIR' ) . '/includes/bootstrap.php';
