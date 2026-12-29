<?php
/**
 * Pc_Google_Analytics_Updater: update notices from GitHub releases. Every HTTP
 * response is faked.
 */
class Test_Updater extends WP_UnitTestCase {

	const FILE    = 'pc-google-analytics/pc-google-analytics.php';
	const RELEASE = 'https://github.com/soham2008xyz/pc-google-analytics/releases/';

	/** Requests sent to GitHub. */
	private $requests = array();

	/** What GitHub answers. */
	private $response;

	public function set_up() {
		parent::set_up();
		delete_site_transient( Pc_Google_Analytics_Updater::TRANSIENT );
		$this->respond( $this->release( '99.1' ) );
		add_filter( 'pre_http_request', function ( $result, $args, $url ) {
			if ( 0 === strpos( $url, 'https://api.github.com/' ) ) {
				$this->requests[] = array( $url, $args );
				return $this->response;
			}
			return array( 'headers' => array(), 'body' => '{"plugins":[],"no_update":[],"translations":[]}', 'response' => array( 'code' => 200, 'message' => 'OK' ), 'cookies' => array() );
		}, 10, 3 );
	}

	private function respond( $body, $code = 200 ) {
		$this->response = array( 'headers' => array(), 'body' => is_string( $body ) ? $body : wp_json_encode( $body ), 'response' => array( 'code' => $code, 'message' => '' ), 'cookies' => array() );
	}

	private function release( $version ) {
		$zip = "pc-google-analytics-$version.zip";
		return array(
			'tag_name' => $version,
			'assets'   => array(
				array( 'name' => 'other.zip', 'browser_download_url' => self::RELEASE . "download/$version/other.zip" ),
				array( 'name' => $zip, 'browser_download_url' => self::RELEASE . "download/$version/$zip" ),
			),
		);
	}

	private function update( $file = self::FILE, $value = false ) {
		return apply_filters( 'update_plugins_github.com', $value, array(), $file, array() );
	}

	public function test_offers_the_zip_of_the_latest_release() {
		$update = $this->update();
		$this->assertSame( '99.1', $update['version'] );
		$this->assertSame( 'pc-google-analytics', $update['slug'] );
		$this->assertSame( self::RELEASE . 'tag/99.1', $update['url'] );
		$this->assertSame( self::RELEASE . 'download/99.1/pc-google-analytics-99.1.zip', $update['package'] );
		$this->assertSame( 'https://api.github.com/repos/soham2008xyz/pc-google-analytics/releases/latest', $this->requests[0][0] );
	}

	public function test_does_not_send_the_site_address() {
		$this->update();
		$this->assertStringNotContainsString( home_url(), $this->requests[0][1]['user-agent'] );
	}

	public function test_wordpress_lists_a_newer_release() {
		delete_site_transient( 'update_plugins' );
		wp_update_plugins();
		$updates = get_site_transient( 'update_plugins' );
		$this->assertSame( '99.1', $updates->response[ self::FILE ]->new_version );
	}

	public function test_wordpress_lists_no_update_for_an_old_release() {
		$this->respond( $this->release( '1.2' ) );
		delete_site_transient( 'update_plugins' );
		wp_update_plugins();
		$updates = get_site_transient( 'update_plugins' );
		$this->assertArrayNotHasKey( self::FILE, $updates->response );
		$this->assertArrayHasKey( self::FILE, $updates->no_update );
	}

	public function test_leaves_other_plugins_alone() {
		$other = array( 'version' => '5' );
		$this->assertSame( $other, $this->update( 'other/other.php', $other ) );
		$this->assertFalse( $this->update( 'other/other.php' ) );
		$this->assertSame( array(), $this->requests );
	}

	public function test_release_is_cached() {
		$first = $this->update();
		$this->assertSame( $first, $this->update() );
		$this->assertCount( 1, $this->requests );
	}

	/** @dataProvider data_bad_responses */
	public function test_bad_response_offers_nothing_and_is_cached_for_less_time( $body, $code = 200 ) {
		$this->respond( $body, $code );
		$this->assert_offers_nothing();
	}

	public static function data_bad_responses() {
		$name = 'pc-google-analytics-99.1.zip';
		$url  = self::RELEASE . "download/99.1/$name";
		$one  = function ( $asset, $tag = '99.1' ) {
			return array( array( 'tag_name' => $tag, 'assets' => array( $asset ) ) );
		};
		return array(
			'rate limit'          => array( '{"message":"API rate limit exceeded"}', 403 ),
			'error with a release' => array( $one( array( 'name' => $name, 'browser_download_url' => $url ) )[0], 500 ),
			'empty'               => array( '' ),
			'not JSON'            => array( '<html>' ),
			'JSON string'         => array( '"text"' ),
			'no assets'           => array( array( 'tag_name' => '99.1' ) ),
			'assets not a list'   => array( array( 'tag_name' => '99.1', 'assets' => 'x' ) ),
			'asset not an array'  => $one( 'x' ),
			'asset without a URL' => $one( array( 'name' => $name ) ),
			'other asset'         => $one( array( 'name' => 'other.zip', 'browser_download_url' => $url ) ),
			'other version'       => $one( array( 'name' => $name, 'browser_download_url' => $url ), '99.2' ),
			'other repository'    => $one( array( 'name' => $name, 'browser_download_url' => str_replace( 'soham2008xyz', 'someone', $url ) ) ),
			'tag not a string'    => $one( array( 'name' => $name, 'browser_download_url' => $url ), array( '99.1' ) ),
			'tag not a version'   => $one( array( 'name' => 'pc-google-analytics-../x.zip', 'browser_download_url' => self::RELEASE . 'download/../x/pc-google-analytics-../x.zip' ), '../x' ),
		);
	}

	public function test_network_error_offers_nothing_and_is_cached_for_less_time() {
		$this->response = new WP_Error( 'http_request_failed', 'Timed out' );
		$this->assert_offers_nothing();
	}

	private function assert_offers_nothing() {
		$this->assertFalse( $this->update() );
		$this->assertFalse( $this->update() );
		$this->assertCount( 1, $this->requests );
		$timeout = get_site_option( '_site_transient_timeout_' . Pc_Google_Analytics_Updater::TRANSIENT );
		$this->assertLessThanOrEqual( time() + HOUR_IN_SECONDS, $timeout );
	}

	public function test_details_window_links_to_the_release() {
		$details = apply_filters( 'plugins_api', false, 'plugin_information', (object) array( 'slug' => 'pc-google-analytics' ) );
		$this->assertSame( 'PC Google Analytics', $details->name );
		$this->assertSame( '99.1', $details->version );
		$this->assertStringContainsString( 'href="' . self::RELEASE . 'tag/99.1"', $details->sections['changelog'] );
		$this->assertFalse( apply_filters( 'plugins_api', false, 'plugin_information', (object) array( 'slug' => 'other' ) ) );
		$this->assertFalse( apply_filters( 'plugins_api', false, 'query_plugins', (object) array() ) );
	}

	/** WordPress names the plugin's folder after the zip's top folder. */
	public function test_update_keeps_a_renamed_plugin_folder() {
		require_once ABSPATH . 'wp-admin/includes/file.php';
		WP_Filesystem();
		$work   = get_temp_dir() . wp_unique_id( 'pcga-' . getmypid() . '-' ) . '/';
		$source = $work . 'pc-google-analytics/';
		wp_mkdir_p( $source );
		$updater = new Pc_Google_Analytics_Updater( 'renamed/pc-google-analytics.php' );

		$this->assertSame( $source, $updater->keep_folder( $source, $work, null, array() ) );
		$this->assertSame( $source, $updater->keep_folder( $source, $work, null, array( 'plugin' => 'other/other.php' ) ) );
		$this->assertSame( $source, apply_filters( 'upgrader_source_selection', $source, $work, null, array( 'plugin' => self::FILE ) ) );
		$this->assertSame( $work . 'renamed/', $updater->keep_folder( $source, $work, null, array( 'plugin' => 'renamed/pc-google-analytics.php' ) ) );
		$this->assertDirectoryExists( $work . 'renamed' );
		$GLOBALS['wp_filesystem']->delete( $work, true );
	}
}
