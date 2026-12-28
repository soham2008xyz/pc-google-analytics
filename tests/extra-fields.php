<?php
/**
 * Must-use plugin for the browser test: adds the field types that rely on the
 * settings page scripts, plus a multi-select with no saved value.
 */

add_filter( 'pc_google_analytics_settings_fields', function ( $settings ) {
	foreach ( array( 'color', 'image', 'select_multi' ) as $type ) {
		$settings['standard']['fields'][] = array(
			'id'          => 'test_' . $type,
			'label'       => $type,
			'description' => '',
			'type'        => $type,
			'options'     => array( 'a' => 'A' ),
		);
	}
	return $settings;
} );
