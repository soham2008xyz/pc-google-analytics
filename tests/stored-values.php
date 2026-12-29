<?php
/**
 * Run with "wp eval-file". Feeds odd stored values to every field type and to
 * the front-end code. Any error raised in the plugin is a failure.
 */

$errors = array();
set_error_handler( function ( $number, $message, $file, $line ) use ( &$errors ) {
	if ( false !== strpos( $file, 'pc-google-analytics' ) ) {
		$errors[] = "$message @ " . basename( $file ) . ":$line";
	}
	return true;
} );

$check = function ( $label, $callback ) use ( &$errors ) {
	$before = count( $errors );
	ob_start();
	try {
		$callback();
	} catch ( Throwable $e ) {
		$errors[] = $e->getMessage() . ' @ ' . basename( $e->getFile() ) . ':' . $e->getLine();
	}
	ob_end_clean();
	foreach ( array_slice( $errors, $before ) as $error ) {
		echo "    $label: $error\n";
	}
};

require_once WP_PLUGIN_DIR . '/pc-google-analytics/includes/lib/class-pc-google-analytics-admin-api.php';
$api   = new Pc_Google_Analytics_Admin_API();
$types = array( 'text', 'url', 'email', 'password', 'number', 'hidden', 'text_secret', 'textarea', 'checkbox', 'checkbox_multi', 'radio', 'select', 'select_multi', 'image', 'color' );

foreach ( $types as $type ) {
	$values = array( false, '', 'a', null );
	if ( in_array( $type, array( 'checkbox_multi', 'select_multi' ), true ) ) {
		$values[] = array( 'a' );
	}
	foreach ( $values as $value ) {
		$check( "$type field with " . wp_json_encode( $value ), function () use ( $api, $type, $value ) {
			$filter = function () use ( $value ) {
				return $value;
			};
			add_filter( 'default_option_test_field', $filter );
			$api->display_field( array(
				'prefix' => 'test_',
				'field'  => array( 'id' => 'field', 'type' => $type, 'description' => '', 'placeholder' => '', 'options' => array( 'a' => 'A' ) ),
			) );
			remove_filter( 'default_option_test_field', $filter );
		} );
	}
}

foreach ( $types as $type ) {
	$check( "$type field with only an id and type", function () use ( $api, $type ) {
		$api->display_field( array( 'prefix' => 'test_', 'field' => array( 'id' => 'field', 'type' => $type ) ) );
	} );
}
foreach ( array( array( 'type' => 'text' ), array( 'id' => 'field' ) ) as $field ) {
	$check( 'field with only ' . wp_json_encode( $field ), function () use ( $api, $field ) {
		$api->display_field( array( 'prefix' => 'test_', 'field' => $field ) );
	} );
}

wp_set_current_user( 1 );
update_option( 'pcga_google_analytics_id', 'G-ABC123' );
foreach ( array( '', 'editor', array( 'editor' ) ) as $value ) {
	update_option( 'pcga_exclude_users', $value );
	$check( 'front end with excluded roles ' . wp_json_encode( $value ), 'pc_google_analytics_front' );
}
delete_option( 'pcga_google_analytics_id' );
delete_option( 'pcga_exclude_users' );

if ( $errors ) {
	exit( 1 );
}
