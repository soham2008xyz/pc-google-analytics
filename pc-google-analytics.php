<?php
/**
 * Plugin Name: Google Analytics for WordPress
 * Plugin URI: https://wordpress.org/plugins/pc-google-analytics/
 * Description: This Google Analytics for WordPress plugin adds and enables Google Analytics tracking code on your website.
 * Version: 1.2
 * Author: praveenchauhan1984
 * Author URI: http://lifesoftwares.com/
 * Requires at least: 5.9
 * Tested up to: 7.2
 * Requires PHP: 7.4
 *
 * Text Domain: pc-google-analytics
 * Domain Path: /lang/
 * License: GPL2
 */


if ( ! defined( 'ABSPATH' ) ) exit;         

// Load plugin class files
require_once( __DIR__ . '/includes/class-pc-google-analytics.php' );
require_once( __DIR__ . '/includes/class-pc-google-analytics-settings.php' );

// Load plugin libraries
require_once( __DIR__ . '/includes/lib/class-pc-google-analytics-admin-api.php' );

/**
 * Returns the main instance of Pc_Google_Analytics to prevent the need to use globals.
 *
 * @since  1.0.0
 * @return object Pc_Google_Analytics
 */
function Pc_Google_Analytics () {
	$instance = Pc_Google_Analytics::instance( __FILE__, '1.2' );

	if ( is_null( $instance->settings ) ) {
		$instance->settings = Pc_Google_Analytics_Settings::instance( $instance );
	}

	return $instance;
}

Pc_Google_Analytics();


function pc_google_analytics_front() { 
         $flag=0;
		 $role='';
		 $user_ID = get_current_user_id();		 
		 $analytics_id=  get_option( 'pcga_google_analytics_id' );
		
		 $exclude_users=get_option('pcga_exclude_users');
		 $disable_tracking=get_option('pcga_disable_tracking');
		
		
		if ( is_user_logged_in() ) { 
			$user = new WP_User( $user_ID );
			if ( !empty( $user->roles ) && is_array( $user->roles ) ) {
				foreach ( $user->roles as $role )
					 $role;
			}
		}		
		
		 
		 if ( ! Pc_Google_Analytics_Settings::is_valid_tag_id( $analytics_id ) ) {
		 	$flag=1; 
		 }
		 else if($disable_tracking=='on'){
		 	$flag=1; 
		 }
		 
		 if(!empty($exclude_users) && is_array($exclude_users) && is_user_logged_in()){
		 
			 if (in_array('administrator',$exclude_users) && $role=='administrator' ) {
				$flag=1; 
			 }
			 else if (in_array('author',$exclude_users) && $role=='author' ) {
				$flag=1; 
			 }
			 else if (in_array('contributor',$exclude_users) && $role=='contributor' ) {
				$flag=1; 
			 }
			 else if (in_array('editor',$exclude_users) && $role=='editor' ) {
				$flag=1; 
			 }
			 else if (in_array('subscriber',$exclude_users) && $role=='subscriber' ) {
				$flag=1; 
			 }
		 }
		 
	
		 
		 
        if($flag!='1'){ ?>
	<!-- Google tag -->
	<script async src="<?php echo esc_url( 'https://www.googletagmanager.com/gtm.js?id=' . $analytics_id ); ?>"></script>
	<script>
		window.dataLayer = window.dataLayer || [];
		function gtag(){dataLayer.push(arguments);}
		gtag('js', new Date());
	</script>
<?php } }  
add_action( 'wp_head', 'pc_google_analytics_front', 10 );