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

		$this->assertStringContainsString( '<script async src="https://www.googletagmanager.com/gtag/js?id=' . $id . '"></script>', $html );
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
}
