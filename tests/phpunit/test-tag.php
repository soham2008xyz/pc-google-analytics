<?php
/**
 * The Google tag printed by pc_google_analytics_front().
 */
class Test_Tag extends WP_UnitTestCase {

	const ALL_ROLES = array( 'administrator', 'author', 'contributor', 'editor', 'subscriber' );

	public function set_up() {
		parent::set_up();
		update_option( 'pcga_google_analytics_id', 'G-ABC123' );
	}

	private function log_in( $role ) {
		$id = self::factory()->user->create( array( 'role' => $role ) );
		wp_set_current_user( $id );
		return wp_get_current_user();
	}

	private function assertTracked( $message = '' ) {
		$this->assertStringContainsString( 'googletagmanager.com', get_echo( 'pc_google_analytics_front' ), $message );
	}

	private function assertNotTracked( $message = '' ) {
		$this->assertSame( '', get_echo( 'pc_google_analytics_front' ), $message );
	}

	public function test_is_printed_in_the_page_head() {
		$this->assertSame( 10, has_action( 'wp_head', 'pc_google_analytics_front' ) );
	}

	/** @dataProvider data_valid_ids */
	public function test_prints_the_google_tag( $id ) {
		update_option( 'pcga_google_analytics_id', $id );
		$html = get_echo( 'pc_google_analytics_front' );

		// Attributes and their order depend on the WordPress version and the theme.
		$this->assertMatchesRegularExpression( '~<script\b(?=[^>]* async\b)[^>]* src="https://www\.googletagmanager\.com/gtag/js\?id=' . $id . '"[^>]*></script>~', $html );
		$this->assertStringContainsString( 'window.dataLayer = window.dataLayer || [];', $html );
		$this->assertStringContainsString( "gtag('js', new Date());", $html );
		$this->assertStringContainsString( "gtag('config', '" . $id . "');", $html );
		$this->assertSame( substr_count( $html, '<script' ), substr_count( $html, '</script>' ) );
	}

	public static function data_valid_ids() {
		return array( array( 'G-ABC123' ), array( 'GT-ABC123' ) );
	}

	/** @dataProvider data_unusable_ids */
	public function test_prints_nothing_without_a_usable_id( $id ) {
		update_option( 'pcga_google_analytics_id', $id );
		$this->assertNotTracked();
	}

	public static function data_unusable_ids() {
		return array(
			'empty'                => array( '' ),
			'Universal Analytics'  => array( 'UA-12345-1' ),
			'script'               => array( 'G-1"></script><script>alert(1)</script>' ),
			'list'                 => array( array( 'G-ABC123' ) ),
		);
	}

	public function test_prints_nothing_when_no_id_was_ever_saved() {
		delete_option( 'pcga_google_analytics_id' );
		$this->assertNotTracked();
	}

	public function test_prints_nothing_when_tracking_is_off() {
		update_option( 'pcga_disable_tracking', 'on' );
		$this->assertNotTracked();
	}

	public function test_visitors_are_tracked_whatever_roles_are_excluded() {
		update_option( 'pcga_exclude_users', self::ALL_ROLES );
		$this->assertTracked();
	}

	/** @dataProvider data_roles */
	public function test_only_excluded_roles_are_skipped( $role ) {
		$this->log_in( $role );

		update_option( 'pcga_exclude_users', array( $role ) );
		$this->assertNotTracked( 'own role excluded' );

		update_option( 'pcga_exclude_users', array_values( array_diff( self::ALL_ROLES, array( $role ) ) ) );
		$this->assertTracked( 'other roles excluded' );
	}

	public static function data_roles() {
		return array_map( function ( $role ) {
			return array( $role );
		}, self::ALL_ROLES );
	}

	/** @dataProvider data_role_pairs */
	public function test_any_excluded_role_counts_for_a_user_with_several( $first, $second ) {
		$this->log_in( $first )->add_role( $second );
		update_option( 'pcga_exclude_users', array( 'editor' ) );
		$this->assertNotTracked();
	}

	public static function data_role_pairs() {
		return array( array( 'editor', 'author' ), array( 'author', 'editor' ) );
	}

	/** The settings page ticks Administrator until the settings are saved. */
	public function test_administrators_are_excluded_before_the_roles_are_saved() {
		$this->log_in( 'administrator' );
		$this->assertNotTracked();
	}

	public function test_other_roles_are_tracked_before_the_roles_are_saved() {
		$this->log_in( 'editor' );
		$this->assertTracked();
	}

	/** Saving with no role ticked stores an empty string. */
	public function test_administrators_are_tracked_once_no_role_is_excluded() {
		$this->log_in( 'administrator' );
		update_option( 'pcga_exclude_users', '' );
		$this->assertTracked();
	}

	public function test_users_with_no_role_are_tracked() {
		$this->log_in( '' );
		update_option( 'pcga_exclude_users', self::ALL_ROLES );
		$this->assertTracked();
	}

	/** A super admin often has no role on a site, but can do all an administrator can. */
	public function test_super_admins_count_as_administrators() {
		$this->skipWithoutMultisite();
		$user = $this->log_in( '' );
		$this->assertTracked( 'before becoming a super admin' );

		grant_super_admin( $user->ID );
		$this->assertNotTracked( 'by default' );

		update_option( 'pcga_exclude_users', array( 'administrator' ) );
		$this->assertNotTracked( 'administrators excluded' );

		update_option( 'pcga_exclude_users', array( 'editor' ) );
		$this->assertTracked( 'only editors excluded' );
	}

	/** On a single site, is_super_admin() is true for anyone who can delete users. */
	public function test_only_multisite_has_super_admins() {
		$this->log_in( 'editor' )->add_cap( 'delete_users' );
		$this->assertTracked();
	}

	public function test_a_filter_can_leave_the_tag_out() {
		add_filter( 'pc_google_analytics_print_tag', '__return_false' );
		$this->assertNotTracked();
	}

	public function test_the_filter_cannot_override_the_settings() {
		add_filter( 'pc_google_analytics_print_tag', '__return_true' );
		update_option( 'pcga_disable_tracking', 'on' );
		$this->assertNotTracked( 'tracking off' );

		delete_option( 'pcga_disable_tracking' );
		update_option( 'pcga_google_analytics_id', 'UA-1-1' );
		$this->assertNotTracked( 'unusable ID' );
	}

	public function test_post_previews_are_skipped_unless_filtered() {
		$this->go_to( add_query_arg( 'preview', 'true', get_permalink( self::factory()->post->create() ) ) );
		$this->assertTrue( is_preview() );
		$this->assertNotTracked();

		add_filter( 'pc_google_analytics_print_tag', '__return_true' );
		$this->assertTracked();
	}

	public function test_the_customizer_preview_is_skipped() {
		require_once ABSPATH . WPINC . '/class-wp-customize-manager.php';
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'editor' ) ) );
		$GLOBALS['wp_customize'] = new WP_Customize_Manager();
		$GLOBALS['wp_customize']->start_previewing_theme();
		$previewing = is_customize_preview();
		$html       = get_echo( 'pc_google_analytics_front' );
		$GLOBALS['wp_customize']->stop_previewing_theme();
		unset( $GLOBALS['wp_customize'] );

		$this->assertTrue( $previewing );
		$this->assertSame( '', $html );
	}

	public function test_config_parameters_can_be_filtered() {
		add_filter( 'pc_google_analytics_config', function ( $config, $id ) {
			return array( 'send_page_view' => false, 'page_title' => $id . '</script>' );
		}, 10, 2 );
		$html = get_echo( 'pc_google_analytics_front' );

		$this->assertStringContainsString( "gtag('config', 'G-ABC123', {\"send_page_view\":false,\"page_title\":\"G-ABC123\\u003C", $html );
		$this->assertSame( 2, substr_count( $html, '</script>' ) );
	}

	/** @dataProvider data_unusable_configs */
	public function test_unusable_config_parameters_are_ignored( $config ) {
		add_filter( 'pc_google_analytics_config', function () use ( $config ) {
			return $config;
		} );
		$this->assertStringContainsString( "gtag('config', 'G-ABC123');", get_echo( 'pc_google_analytics_front' ) );
	}

	public static function data_unusable_configs() {
		return array(
			'null'            => array( null ),
			'string'          => array( 'a' ),
			'not JSON'        => array( array( 'a' => INF ) ),
		);
	}

	public function test_wordpress_filters_can_add_a_nonce_to_every_script() {
		update_option( 'pcga_wait_for_consent', 'on' );
		$add_nonce = function ( $attributes ) {
			$attributes['nonce'] = 'abc';
			return $attributes;
		};
		add_filter( 'wp_script_attributes', $add_nonce );
		add_filter( 'wp_inline_script_attributes', $add_nonce );
		$html = get_echo( 'pc_google_analytics_front' );

		$this->assertSame( 3, substr_count( $html, '<script' ) );
		$this->assertSame( 3, substr_count( $html, 'nonce="abc"' ) );
	}

	/** @dataProvider data_consent_off */
	public function test_consent_commands_are_off_by_default( $value ) {
		if ( null !== $value ) {
			update_option( 'pcga_wait_for_consent', $value );
		}
		$this->assertStringNotContainsString( "'consent'", get_echo( 'pc_google_analytics_front' ) );
		$this->assertFalse( apply_filters( 'wp_consent_api_registered_pc-google-analytics/pc-google-analytics.php', false ) );
	}

	public static function data_consent_off() {
		return array( 'never saved' => array( null ), 'empty' => array( '' ), 'list' => array( array( 'on' ) ) );
	}

	public function test_consent_is_denied_before_the_config_command() {
		update_option( 'pcga_wait_for_consent', 'on' );
		$html = get_echo( 'pc_google_analytics_front' );

		$default = strpos( $html, "gtag('consent', 'default'" );
		$this->assertIsInt( $default );
		$this->assertLessThan( strpos( $html, 'gtag/js?id=' ), $default );
		$this->assertLessThan( strpos( $html, "gtag('config'" ), $default );
		foreach ( array( 'ad_storage', 'ad_user_data', 'ad_personalization', 'analytics_storage' ) as $type ) {
			$this->assertStringContainsString( "$type: 'denied'", $html );
		}
		$this->assertTrue( apply_filters( 'wp_consent_api_registered_pc-google-analytics/pc-google-analytics.php', false ) );
	}
}
