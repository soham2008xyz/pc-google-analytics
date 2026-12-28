<?php
/**
 * Pc_Google_Analytics: start-up, scripts and styles, activation, versions.
 */
class Test_Plugin extends WP_UnitTestCase {

	/** @var Pc_Google_Analytics */
	private $plugin;

	public function set_up() {
		parent::set_up();
		$this->plugin = Pc_Google_Analytics();
	}

	public function tear_down() {
		set_current_screen( 'front' );
		parent::tear_down();
	}

	public function test_is_a_single_instance() {
		$this->assertInstanceOf( 'Pc_Google_Analytics', $this->plugin );
		$this->assertSame( $this->plugin, Pc_Google_Analytics() );
		$this->assertSame( $this->plugin, Pc_Google_Analytics::instance( 'other.php', '9' ) );
		$this->assertInstanceOf( 'Pc_Google_Analytics_Settings', $this->plugin->settings );
	}

	public function test_paths() {
		$this->assertSame( WP_PLUGIN_DIR . '/pc-google-analytics/assets', $this->plugin->assets_dir );
		$this->assertSame( plugins_url( '/assets/', $this->plugin->file ), $this->plugin->assets_url );
	}

	/** @dataProvider data_assets */
	public function test_loads_scripts_and_styles( $hook, $area ) {
		set_current_screen( 'admin' === $area ? 'dashboard' : 'front' );
		do_action( $hook, '' );
		$handle = 'pc_google_analytics-' . $area;
		$this->assertTrue( wp_style_is( $handle ) );
		$this->assertTrue( wp_script_is( $handle ) );

		$urls = array( wp_styles()->registered[ $handle ]->src, wp_scripts()->registered[ $handle ]->src );
		foreach ( $urls as $url ) {
			$this->assertStringStartsWith( $this->plugin->assets_url, $url );
			$this->assertFileExists( $this->plugin->assets_dir . '/' . substr( $url, strlen( $this->plugin->assets_url ) ) );
		}
		$this->assertSame( $this->plugin->_version, wp_scripts()->registered[ $handle ]->ver );
	}

	public static function data_assets() {
		return array(
			'front end'  => array( 'wp_enqueue_scripts', 'frontend' ),
			'admin area' => array( 'admin_enqueue_scripts', 'admin' ),
		);
	}

	public function test_activation_saves_the_version() {
		delete_option( 'pc_google_analytics_version' );
		do_action( 'activate_pc-google-analytics/pc-google-analytics.php' );
		$this->assertSame( $this->plugin->_version, get_option( 'pc_google_analytics_version' ) );
	}

	public function test_loads_translations_on_init() {
		$this->assertSame( 0, has_action( 'init', array( $this->plugin, 'load_plugin_textdomain' ) ) );
		$this->assertSame( 0, has_action( 'init', array( $this->plugin, 'load_localisation' ) ) );
	}

	public function test_translation_file_name_uses_the_locale() {
		$files = array();
		add_filter( 'plugin_locale', function () {
			return 'xx_XX';
		} );
		add_filter( 'load_textdomain_mofile', function ( $file, $domain ) use ( &$files ) {
			if ( 'pc-google-analytics' === $domain ) {
				$files[] = $file;
			}
			return $file;
		}, 10, 2 );
		$this->plugin->load_plugin_textdomain();
		$this->assertContains( WP_LANG_DIR . '/pc-google-analytics/pc-google-analytics-xx_XX.mo', $files );
	}

	public function test_versions_agree_in_every_file() {
		$root   = dirname( __DIR__, 2 );
		$header = get_file_data( $root . '/pc-google-analytics.php', array(
			'version'   => 'Version',
			'wordpress' => 'Requires at least',
			'tested'    => 'Tested up to',
			'php'       => 'Requires PHP',
		) );
		$readme = get_file_data( $root . '/readme.txt', array(
			'version'   => 'Stable tag',
			'wordpress' => 'Requires at least',
			'tested'    => 'Tested up to',
			'php'       => 'Requires PHP',
		) );
		$composer = json_decode( file_get_contents( $root . '/composer.json' ), true );

		$this->assertSame( $header, $readme );
		$this->assertSame( $header['version'], $this->plugin->_version );
		$this->assertSame( $header['version'], $composer['version'] );
		$this->assertSame( '>=' . $header['php'], $composer['require']['php'] );
	}

	public function test_cloning_is_refused() {
		$this->setExpectedIncorrectUsage( '__clone' );
		clone $this->plugin;
	}

	public function test_unserializing_is_refused() {
		$this->setExpectedIncorrectUsage( '__wakeup' );
		$this->plugin->__wakeup();
	}
}
