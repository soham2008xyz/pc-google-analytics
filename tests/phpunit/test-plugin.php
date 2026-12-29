<?php
/**
 * Pc_Google_Analytics: start-up, activation, versions.
 */
class Test_Plugin extends WP_UnitTestCase {

	/** @var Pc_Google_Analytics */
	private $plugin;

	public function set_up() {
		parent::set_up();
		$this->plugin = Pc_Google_Analytics();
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

	public function test_activation_saves_no_version() {
		delete_option( 'pc_google_analytics_version' );
		do_action( 'activate_pc-google-analytics/pc-google-analytics.php' );
		$this->assertFalse( get_option( 'pc_google_analytics_version' ) );
	}

	public function test_loads_translations_on_init() {
		$this->assertSame( 0, has_action( 'init', array( $this->plugin, 'load_plugin_textdomain' ) ) );
	}

	public function test_bundled_translation_reaches_the_settings_fields() {
		$file = WP_PLUGIN_DIR . '/pc-google-analytics/lang/pc-google-analytics-xx_XX.mo';
		$mo   = new MO();
		$mo->set_header( 'Project-Id-Version', 'Test' );
		$mo->add_entry( new Translation_Entry( array(
			'singular'     => 'Disable Tracking',
			'translations' => array( 'Translated' ),
		) ) );
		$mo->export_to_file( $file );
		$locale = function () {
			return 'xx_XX';
		};
		add_filter( 'locale', $locale );
		unload_textdomain( 'pc-google-analytics', true );

		$this->plugin->load_plugin_textdomain();
		$this->plugin->settings->init_settings();
		$label = $this->plugin->settings->settings['standard']['fields'][1]['label'];

		// Put everything back before the assertion, which can stop the test.
		unlink( $file );
		remove_filter( 'locale', $locale );
		unload_textdomain( 'pc-google-analytics', true );
		$this->plugin->settings->init_settings();

		$this->assertSame( 'Translated', $label );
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

	public function test_name_and_license_agree_in_every_file() {
		$root    = dirname( __DIR__, 2 );
		$headers = array( 'name' => 'Plugin Name', 'license' => 'License' );
		$plugin  = get_file_data( $root . '/pc-google-analytics.php', $headers );
		$readme  = file_get_contents( $root . '/readme.txt' );

		$this->assertSame( array( 'name' => 'PC Google Analytics', 'license' => 'GPL-2.0-or-later' ), $plugin );
		$this->assertStringStartsWith( "=== {$plugin['name']} ===\n", $readme );
		$this->assertStringStartsWith( "# {$plugin['name']}\n", file_get_contents( $root . '/README.md' ) );
		$this->assertStringContainsString( "\nLicense: {$plugin['license']}\nLicense URI: ", $readme );
	}

	public function test_changelogs_list_the_current_version() {
		$root    = dirname( __DIR__, 2 );
		$version = $this->plugin->_version;

		$this->assertStringContainsString( " - version $version\n", file_get_contents( $root . '/changelog.txt' ) );
		$this->assertStringContainsString( "\n= $version =\n", file_get_contents( $root . '/readme.txt' ) );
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
