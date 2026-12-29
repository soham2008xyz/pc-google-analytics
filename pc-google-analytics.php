<?php
/**
 * Plugin Name: Google Analytics for WordPress
 * Plugin URI: https://github.com/soham2008xyz/pc-google-analytics
 * Description: This Google Analytics for WordPress plugin adds and enables Google Analytics tracking code on your website.
 * Version: 1.3.3
 * Author: Renderbit Technologies
 * Author URI: https://www.renderbit.com
 * Requires at least: 5.9
 * Tested up to: 7.2
 * Requires PHP: 7.4
 * Update URI: https://github.com/soham2008xyz/pc-google-analytics
 *
 * Text Domain: pc-google-analytics
 * Domain Path: /lang/
 * License: GPL2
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
	$instance = Pc_Google_Analytics::instance( __FILE__, '1.3.3' );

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
		foreach ( wp_get_current_user()->roles as $role ) {
			if ( in_array( $role, $exclude_users, true ) ) {
				return;
			}
		}
	}
	?>
	<!-- Google tag -->
	<script async src="<?php echo esc_url( 'https://www.googletagmanager.com/gtag/js?id=' . $analytics_id ); ?>"></script>
	<script>
		window.dataLayer = window.dataLayer || [];
		function gtag(){dataLayer.push(arguments);}
		gtag('js', new Date());
		gtag('config', '<?php echo esc_js( $analytics_id ); ?>');
	</script>
	<?php
}
add_action( 'wp_head', 'pc_google_analytics_front', 10 );
