<?php
/**
 * Must-use plugin for the test site: writes every PHP notice, warning and
 * error, and every WordPress "doing it wrong" or deprecation call, to
 * wp-content/diagnostics.log. Also blocks outgoing requests.
 */

function test_site_log( $message ) {
	file_put_contents( WP_CONTENT_DIR . '/diagnostics.log', $message . "\n", FILE_APPEND );
}

set_error_handler( function ( $number, $message, $file, $line ) {
	test_site_log( "PHP[$number] $message @ " . str_replace( ABSPATH, '', $file ) . ":$line" );
	return true;
} );

register_shutdown_function( function () {
	$error = error_get_last();
	if ( $error && ( $error['type'] & ( E_ERROR | E_PARSE | E_CORE_ERROR | E_COMPILE_ERROR ) ) ) {
		test_site_log( 'FATAL ' . $error['message'] );
	}
} );

foreach ( array( 'doing_it_wrong_run', 'deprecated_function_run', 'deprecated_argument_run', 'deprecated_hook_run' ) as $hook ) {
	add_action( $hook, function ( ...$args ) use ( $hook ) {
		test_site_log( "WP[$hook] " . wp_json_encode( $args ) );
	}, 10, 5 );
}

add_filter( 'pre_http_request', function () {
	return new WP_Error( 'offline', 'The test site is offline.' );
} );
