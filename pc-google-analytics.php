<?php
/**
 * Plugin Name: PC Google Analytics
 * Plugin URI: https://github.com/soham2008xyz/pc-google-analytics
 * Description: Adds the Google tag to your site. Enter your Google Analytics ID and choose who to leave out of tracking.
 * Version: 1.4.0
 * Author: Renderbit Technologies
 * Author URI: https://www.renderbit.com
 * Requires at least: 5.9
 * Tested up to: 7.2
 * Requires PHP: 7.4
 * Update URI: https://github.com/soham2008xyz/pc-google-analytics
 *
 * Text Domain: pc-google-analytics
 * Domain Path: /lang/
 * License: GPL-2.0-or-later
 */


if ( ! defined( 'ABSPATH' ) ) exit;         

// Load plugin class files
require_once( __DIR__ . '/includes/class-pc-google-analytics.php' );
require_once( __DIR__ . '/includes/class-pc-google-analytics-settings.php' );
require_once( __DIR__ . '/includes/class-pc-google-analytics-updater.php' );

// Load plugin libraries
require_once( __DIR__ . '/includes/lib/class-pc-google-analytics-admin-api.php' );

/**
 * Returns the main instance of Pc_Google_Analytics to prevent the need to use globals.
 *
 * It has the same name as the class. Keep it, as other code may call it.
 *
 * @since  1.0.0
 * @return Pc_Google_Analytics
 */
function Pc_Google_Analytics () { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid -- See above.
	$instance = Pc_Google_Analytics::instance( __FILE__, '1.4.0' );

	if ( is_null( $instance->settings ) ) {
		$instance->settings = Pc_Google_Analytics_Settings::instance( $instance );
	}

	return $instance;
}

Pc_Google_Analytics();
( new Pc_Google_Analytics_Updater( plugin_basename( __FILE__ ) ) )->register();

/**
 * Prints the Google tag, unless tracking is off for this visit.
 *
 * @return void
 */
function pc_google_analytics_front() {
	$analytics_id = get_option( 'pcga_google_analytics_id' );

	if ( ! Pc_Google_Analytics_Settings::is_valid_tag_id( $analytics_id ) ) {
		return;
	}

	if ( 'on' === get_option( 'pcga_disable_tracking' ) ) {
		return;
	}

	$exclude_users = get_option( 'pcga_exclude_users', Pc_Google_Analytics_Settings::DEFAULT_EXCLUDED_ROLES );

	if ( is_array( $exclude_users ) && is_user_logged_in() ) {
		$roles = wp_get_current_user()->roles;

		// Super admins may have no role on this site, but can do all an administrator can
		if ( is_multisite() && is_super_admin() ) {
			$roles[] = 'administrator';
		}

		foreach ( $roles as $role ) {
			if ( in_array( $role, $exclude_users, true ) ) {
				return;
			}
		}
	}

	if ( ! pc_google_analytics_print_allowed() ) {
		return;
	}

	echo "\t<!-- Google tag -->\n";
	if ( pc_google_analytics_waits_for_consent() ) {
		wp_print_inline_script_tag( pc_google_analytics_consent_script() );
	}
	wp_print_script_tag(
		array(
			'async' => true,
			'src'   => 'https://www.googletagmanager.com/gtag/js?id=' . $analytics_id,
		)
	);
	wp_print_inline_script_tag(
		"window.dataLayer = window.dataLayer || [];
		function gtag(){dataLayer.push(arguments);}
		gtag('js', new Date());
		gtag('config', '" . esc_js( $analytics_id ) . "'" . pc_google_analytics_config_argument( $analytics_id ) . ');'
	);
}
add_action( 'wp_head', 'pc_google_analytics_front', 10 );

/**
 * Check whether this page may have the tag. Runs only if the settings allow it.
 * @return boolean False for previews, unless a filter says otherwise
 */
function pc_google_analytics_print_allowed() {
	return (bool) apply_filters( 'pc_google_analytics_print_tag', ! is_preview() && ! is_customize_preview() );
}

/**
 * Build the last argument of the config command from the filtered parameters
 * @param  string $analytics_id Google tag ID
 * @return string               ', {...}', or '' when there is nothing to send
 */
function pc_google_analytics_config_argument( $analytics_id ) {
	$config = apply_filters( 'pc_google_analytics_config', array(), $analytics_id );
	// JSON_HEX_TAG stops a value from closing the script element.
	$json = $config && is_array( $config ) ? wp_json_encode( $config, JSON_HEX_TAG ) : false;

	return $json ? ', ' . $json : '';
}

/**
 * Build the script that denies consent until the visitor gives it. Must come
 * before the config command.
 * @return string JavaScript
 */
function pc_google_analytics_consent_script() {
	$script = "window.dataLayer = window.dataLayer || [];
		function gtag(){dataLayer.push(arguments);}
		gtag('consent', 'default', {
			ad_storage: 'denied',
			ad_user_data: 'denied',
			ad_personalization: 'denied',
			analytics_storage: 'denied',
			wait_for_update: 500
		});";

	if ( ! function_exists( 'wp_has_consent' ) ) {
		return $script;
	}

	// The WP Consent API loads in the footer. It allows everything while no
	// consent type is set, so leave consent denied until a banner sets one.
	return $script . "
		(function(){
			function update(){
				var type = window.wp_consent_type || ( ! window.waitfor_consent_hook && window.wp_fallback_consent_type );
				if ( ! type || typeof window.wp_has_consent !== 'function' ) return;
				var statistics = window.wp_has_consent('statistics') ? 'granted' : 'denied';
				var marketing = window.wp_has_consent('marketing') ? 'granted' : 'denied';
				gtag('consent', 'update', {
					ad_storage: marketing,
					ad_user_data: marketing,
					ad_personalization: marketing,
					analytics_storage: statistics
				});
			}
			document.addEventListener('DOMContentLoaded', update);
			document.addEventListener('wp_consent_type_defined', update);
			document.addEventListener('wp_listen_for_consent_change', update);
		})();";
}

/**
 * Check the "Wait for consent" setting. Also tells the WP Consent API whether
 * the plugin follows it.
 * @return boolean
 */
function pc_google_analytics_waits_for_consent() {
	return 'on' === get_option( 'pcga_wait_for_consent' );
}
add_filter( 'wp_consent_api_registered_' . plugin_basename( __FILE__ ), 'pc_google_analytics_waits_for_consent' );
