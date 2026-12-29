<?php
/**
 * Must-use plugin for the browser test: adds the field types that rely on the
 * settings page scripts, a second image field, a multi-select with no saved
 * value, a second tab, a tab with an image field but no colour field, and a
 * stand-in for the WP Consent API.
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
	// "_button" in the ID checks that settings.js cuts only the ending off.
	$settings['standard']['fields'][] = array(
		'id'          => 'test_button_image',
		'label'       => 'second image',
		'description' => '',
		'type'        => 'image',
	);
	$settings['extra'] = array(
		'title'       => 'Extra',
		'description' => '',
		'fields'      => array(
			array(
				'id'          => 'test_extra',
				'label'       => 'extra',
				'description' => '',
				'type'        => 'text',
				'placeholder' => '',
			),
		),
	);
	$settings['image'] = array(
		'title'       => 'Image',
		'description' => '',
		'fields'      => array(
			array(
				'id'          => 'test_only_image',
				'label'       => 'only image',
				'description' => '',
				'type'        => 'image',
			),
		),
	);
	return $settings;
} );

// Stands in for the WP Consent API plugin. browser.js adds its scripts.
function wp_has_consent() {
	return true;
}
