<?php
/**
 * Pc_Google_Analytics_Settings: ID checks, saving, notices and the page.
 */
class Test_Settings extends WP_UnitTestCase {

	const PAGE = 'pc_google_analytics_settings';

	/** @var Pc_Google_Analytics_Settings */
	private $settings;

	public function set_up() {
		parent::set_up();
		$plugin = Pc_Google_Analytics();
		// WordPress only sets this up in the admin area.
		$plugin->admin  = new Pc_Google_Analytics_Admin_API();
		$this->settings = $plugin->settings;
		$this->settings->init_settings();
		$_SERVER['REQUEST_URI'] = '/wp-admin/options-general.php?page=' . self::PAGE;
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
	}

	public function tear_down() {
		global $wp_settings_errors, $wp_settings_sections, $wp_settings_fields;

		foreach ( array_keys( get_registered_settings() ) as $option ) {
			if ( 0 === strpos( $option, 'pcga_' ) ) {
				unregister_setting( self::PAGE, $option );
			}
		}
		$wp_settings_errors = array();
		unset( $wp_settings_sections[ self::PAGE ], $wp_settings_fields[ self::PAGE ] );
		$_SERVER['REQUEST_URI'] = '';
		unset( $_GET['tab'], $_POST['tab'], $_GET['settings-updated'] );
		set_current_screen( 'front' );
		Pc_Google_Analytics()->admin = null;
		parent::tear_down();
		$this->settings->init_settings();
	}

	private function add_second_section() {
		add_filter( 'pc_google_analytics_settings_fields', function ( $settings ) {
			$settings['extra'] = array(
				'title'       => 'Extra',
				'description' => 'More settings',
				'fields'      => array(
					array( 'id' => 'extra_field', 'label' => 'Extra field', 'description' => '', 'type' => 'text', 'placeholder' => '' ),
				),
			);
			return $settings;
		} );
		$this->settings->init_settings();
	}

	private function registered_options() {
		$names = array_filter( array_keys( get_registered_settings() ), function ( $name ) {
			return 0 === strpos( $name, 'pcga_' );
		} );
		sort( $names );
		return $names;
	}

	/** @dataProvider data_ids */
	public function test_is_valid_tag_id( $id, $valid ) {
		$this->assertSame( $valid, Pc_Google_Analytics_Settings::is_valid_tag_id( $id ) );
	}

	public static function data_ids() {
		return array(
			'G-'            => array( 'G-ABC123', true ),
			'GT-'           => array( 'GT-ABC123', true ),
			'UA-'           => array( 'UA-12345-1', false ),
			'GTM-'          => array( 'GTM-ABC123', false ),
			'lower case'    => array( 'g-abc123', false ),
			'prefix only'   => array( 'G-', false ),
			'space'         => array( 'G-ABC 123', false ),
			'final newline' => array( "G-ABC123\n", false ),
			'markup'        => array( 'G-ABC"><script>', false ),
			'empty'         => array( '', false ),
			'false'         => array( false, false ),
			'null'          => array( null, false ),
			'number'        => array( 123, false ),
			'list'          => array( array( 'G-ABC123' ), false ),
		);
	}

	/** @dataProvider data_accepted_ids */
	public function test_sanitize_accepts_and_tidies( $submitted, $saved ) {
		$this->assertSame( $saved, $this->settings->sanitize_tag_id( $submitted ) );
		$this->assertSame( array(), get_settings_errors( 'pcga_google_analytics_id' ) );
	}

	public static function data_accepted_ids() {
		return array(
			'valid'                 => array( 'G-ABC123', 'G-ABC123' ),
			'lower case and spaces' => array( " gt-abc123 \n", 'GT-ABC123' ),
			'empty'                 => array( '', '' ),
			'only spaces'           => array( '  ', '' ),
			'list'                  => array( array( 'G-ABC123' ), '' ),
			'null'                  => array( null, '' ),
		);
	}

	public function test_sanitize_keeps_the_saved_id_and_explains_when_refusing() {
		update_option( 'pcga_google_analytics_id', 'G-OLD' );

		$this->assertSame( 'G-OLD', $this->settings->sanitize_tag_id( 'UA-12345-1' ) );

		$errors = get_settings_errors( 'pcga_google_analytics_id' );
		$this->assertCount( 1, $errors );
		$this->assertSame( 'invalid_tag_id', $errors[0]['code'] );
	}

	public function test_sanitize_returns_empty_when_refusing_with_nothing_saved() {
		$this->assertSame( '', $this->settings->sanitize_tag_id( 'UA-12345-1' ) );
	}

	public function test_saving_the_option_runs_the_id_check() {
		$this->settings->register_settings();

		update_option( 'pcga_google_analytics_id', ' g-new ' );
		$this->assertSame( 'G-NEW', get_option( 'pcga_google_analytics_id' ) );

		update_option( 'pcga_google_analytics_id', 'UA-12345-1' );
		$this->assertSame( 'G-NEW', get_option( 'pcga_google_analytics_id' ) );
	}

	/** @dataProvider data_image_ids */
	public function test_sanitize_image_id( $submitted, $saved ) {
		$this->assertSame( $saved, Pc_Google_Analytics_Settings::sanitize_image_id( $submitted ) );
	}

	public static function data_image_ids() {
		return array(
			'ID'     => array( '7', 7 ),
			'empty'  => array( '', '' ),
			'zero'   => array( '0', '' ),
			'markup' => array( '"><script>alert(1)</script>', '' ),
			'list'   => array( array( '7' ), '' ),
			'null'   => array( null, '' ),
		);
	}

	public function test_image_fields_are_cleaned_when_saved() {
		add_filter( 'pc_google_analytics_settings_fields', function ( $settings ) {
			$settings['standard']['fields'][] = array( 'id' => 'logo', 'label' => 'Logo', 'description' => '', 'type' => 'image' );
			$settings['standard']['fields'][] = array( 'id' => 'own', 'label' => 'Own', 'description' => '', 'type' => 'image', 'callback' => 'strtoupper' );
			return $settings;
		} );
		$this->settings->init_settings();
		$this->settings->register_settings();

		update_option( 'pcga_logo', '"><script>alert(1)</script>' );
		$this->assertSame( '', get_option( 'pcga_logo' ) );
		update_option( 'pcga_logo', '12' );
		$this->assertEquals( 12, get_option( 'pcga_logo' ) );

		// A field's own callback still wins.
		update_option( 'pcga_own', 'ab' );
		$this->assertSame( 'AB', get_option( 'pcga_own' ) );
	}

	private function add_field( $field ) {
		add_filter( 'pc_google_analytics_settings_fields', function ( $settings ) use ( $field ) {
			$settings['standard']['fields'][] = $field + array( 'id' => 'added', 'label' => 'Added', 'description' => '', 'placeholder' => '' );
			return $settings;
		} );
		$this->settings->init_settings();
		$this->settings->register_settings();
	}

	/** @dataProvider data_built_in_values */
	public function test_built_in_options_are_cleaned_when_saved( $option, $submitted, $saved ) {
		add_role( 'shop_manager', 'Shop manager' );
		update_option( $option, 'old' );
		$this->settings->register_settings();
		update_option( $option, $submitted );
		remove_role( 'shop_manager' );
		$this->assertSame( $saved, get_option( $option ) );
	}

	public static function data_built_in_values() {
		return array(
			'tracking off'       => array( 'pcga_disable_tracking', 'on', 'on' ),
			'tracking unticked'  => array( 'pcga_disable_tracking', null, '' ),
			'tracking odd text'  => array( 'pcga_disable_tracking', 'yes', '' ),
			'tracking list'      => array( 'pcga_disable_tracking', array( 'on' ), '' ),
			'roles'              => array( 'pcga_exclude_users', array( 'editor', 'author' ), array( 'editor', 'author' ) ),
			'role from a plugin' => array( 'pcga_exclude_users', array( 'shop_manager' ), array( 'shop_manager' ) ),
			'unknown roles'      => array( 'pcga_exclude_users', array( 'nobody', 'editor', array( 'x' ), 'editor' ), array( 'editor' ) ),
			'roles as a string'  => array( 'pcga_exclude_users', 'editor', array() ),
			'no roles'           => array( 'pcga_exclude_users', null, array() ),
		);
	}

	/** The saved empty list must not turn back into the default. */
	public function test_saving_no_roles_first_time_excludes_no_role() {
		$this->settings->register_settings();
		$this->assertSame( array( 'administrator' ), get_option( 'pcga_exclude_users' ) );

		update_option( 'pcga_exclude_users', null );
		unregister_setting( self::PAGE, 'pcga_exclude_users' );
		$this->assertSame( array(), get_option( 'pcga_exclude_users' ) );
	}

	public function test_registers_types_and_defaults_of_built_in_options() {
		$this->settings->register_settings();
		$registered = get_registered_settings();
		foreach ( array(
			'pcga_google_analytics_id' => array( 'string', '' ),
			'pcga_disable_tracking'    => array( 'string', '' ),
			'pcga_wait_for_consent'    => array( 'string', '' ),
			'pcga_exclude_users'       => array( 'array', array( 'administrator' ) ),
		) as $option => $expected ) {
			$this->assertSame( $expected, array( $registered[ $option ]['type'], $registered[ $option ]['default'] ), $option );
		}
	}

	/** @dataProvider data_added_values */
	public function test_added_fields_are_cleaned_by_type( $type, $submitted, $saved ) {
		update_option( 'pcga_added', 'old' );
		$this->add_field( array( 'type' => $type, 'options' => array( 'a' => 'A', 2 => 'Two' ) ) );
		update_option( 'pcga_added', $submitted );
		$this->assertSame( $saved, get_option( 'pcga_added' ) );
	}

	public static function data_added_values() {
		$values = array(
			'number'               => array( 'number', '-1.50', '-1.50' ),
			'number with text'     => array( 'number', '5 apples', '' ),
			'number list'          => array( 'number', array( '5' ), '' ),
			'ticked checkbox'      => array( 'checkbox', 'on', 'on' ),
			'odd checkbox'         => array( 'checkbox', 'yes', '' ),
			'radio'                => array( 'radio', 'a', 'a' ),
			'radio unknown'        => array( 'radio', 'b', '' ),
			'radio not chosen'     => array( 'radio', null, '' ),
			'select numeric key'   => array( 'select', '2', '2' ),
			'select list'          => array( 'select', array( 'a' ), '' ),
			'checkbox_multi'       => array( 'checkbox_multi', array( 'b', '2', array( 'a' ), 'a' ), array( '2', 'a' ) ),
			'checkbox_multi empty' => array( 'checkbox_multi', null, array() ),
			'select_multi'         => array( 'select_multi', array( 'a', 'b' ), array( 'a' ) ),
			'select_multi string'  => array( 'select_multi', 'a', array() ),
			'unknown type'         => array( 'own_type', array( 'x' => 'y' ), array( 'x' => 'y' ) ),
		);
		// Values that sanitize_text_field(), sanitize_email() and others would change.
		foreach ( array(
			'text'     => '<b>50%20off</b>  a < b',
			'url'      => 'example.com/{id}?q=a%20b',
			'email'    => 'a@example.org, b@example.org',
			'password' => ' p<a>%20ss ',
			'hidden'   => '{"a":"<i>"}',
			'textarea' => "<p>One</p>\n\tTwo",
			'color'    => 'rgba(0, 0, 0, .5)',
		) as $type => $value ) {
			$values[ $type ]           = array( $type, $value, $value );
			$values[ "$type as list" ] = array( $type, array( $value ), '' );
		}
		return $values;
	}

	/** @dataProvider data_own_callbacks */
	public function test_callback_of_a_field_wins( $callback, $saved ) {
		$this->add_field( array( 'type' => 'checkbox', 'callback' => $callback ) );
		update_option( 'pcga_added', 'ab' );
		$this->assertSame( $saved, get_option( 'pcga_added' ) );
	}

	public static function data_own_callbacks() {
		return array(
			'function'     => array( 'strtoupper', 'AB' ),
			'turned off'   => array( '', 'ab' ),
			'not callable' => array( 'pcga_no_such_function', 'ab' ),
		);
	}

	/**
	 * WordPress doesn't store a value that equals the registered default, and
	 * the default isn't registered on the front end.
	 */
	public function test_saving_the_default_of_an_added_field_stores_it() {
		$this->add_field( array( 'type' => 'text', 'default' => 'blue' ) );
		update_option( 'pcga_added', 'blue' );
		unregister_setting( self::PAGE, 'pcga_added' );
		$this->assertSame( 'blue', get_option( 'pcga_added' ) );
	}

	public function test_saving_a_built_in_default_changed_by_the_filter_stores_it() {
		add_filter( 'pc_google_analytics_settings_fields', function ( $settings ) {
			$settings['standard']['fields'][3]['default'] = array( 'editor' );
			return $settings;
		} );
		$this->settings->init_settings();
		$this->settings->register_settings();
		update_option( 'pcga_exclude_users', array( 'editor' ) );
		unregister_setting( self::PAGE, 'pcga_exclude_users' );
		$this->assertSame( array( 'editor' ), get_option( 'pcga_exclude_users' ) );
	}

	public function test_secret_fields_keep_the_saved_value_when_submitted_empty() {
		add_filter( 'pc_google_analytics_settings_fields', function ( $settings ) {
			$settings['standard']['fields'][] = array( 'id' => 'secret', 'label' => 'Secret', 'description' => '', 'type' => 'text_secret', 'placeholder' => '' );
			$settings['standard']['fields'][] = array( 'id' => 'own', 'label' => 'Own', 'description' => '', 'type' => 'text_secret', 'placeholder' => '', 'callback' => 'strtoupper' );
			return $settings;
		} );
		$this->settings->init_settings();
		$this->settings->register_settings();

		update_option( 'pcga_secret', '' );
		$this->assertSame( '', get_option( 'pcga_secret' ) );
		update_option( 'pcga_secret', 'hunter2' );
		$this->assertSame( 'hunter2', get_option( 'pcga_secret' ) );
		update_option( 'pcga_secret', '' );
		$this->assertSame( 'hunter2', get_option( 'pcga_secret' ) );
		// options.php saves null when the form does not send the field.
		update_option( 'pcga_secret', null );
		$this->assertSame( 'hunter2', get_option( 'pcga_secret' ) );
		update_option( 'pcga_secret', '0' );
		$this->assertSame( '0', get_option( 'pcga_secret' ) );

		// A field's own callback still wins.
		update_option( 'pcga_own', 'ab' );
		$this->assertSame( 'AB', get_option( 'pcga_own' ) );
		update_option( 'pcga_own', '' );
		$this->assertSame( '', get_option( 'pcga_own' ) );
	}

	public function test_registers_its_options_and_fields() {
		global $wp_settings_fields;
		$this->settings->register_settings();

		$this->assertSame( array( 'pcga_disable_tracking', 'pcga_exclude_users', 'pcga_google_analytics_id', 'pcga_wait_for_consent' ), $this->registered_options() );
		$this->assertSame( array( 'google_analytics_id', 'disable_tracking', 'wait_for_consent', 'exclude_users' ), array_keys( $wp_settings_fields[ self::PAGE ]['standard'] ) );
	}

	public function test_added_fields_and_sections_can_leave_out_keys() {
		global $wp_settings_fields;
		add_filter( 'pc_google_analytics_settings_fields', function ( $settings ) {
			$settings['bare']  = array( 'fields' => array(
				array( 'id' => 'short', 'type' => 'text' ),
				array( 'type' => 'text', 'label' => 'No id' ),
				array( 'id' => 'no_type', 'label' => 'No type' ),
			) );
			$settings['empty'] = array();
			return $settings;
		} );
		$this->settings->init_settings();

		$_GET['tab'] = 'bare';
		$this->settings->register_settings();
		$html = get_echo( array( $this->settings, 'settings_page' ) );
		$this->assertSame( array( 'pcga_short' ), $this->registered_options() );
		$this->assertSame( array( 'short' ), array_keys( $wp_settings_fields[ self::PAGE ]['bare'] ) );
		$this->assertStringContainsString( 'name="pcga_short"', $html );

		$_GET['tab'] = 'empty';
		$this->settings->register_settings();
		$this->assertStringContainsString( '</form>', get_echo( array( $this->settings, 'settings_page' ) ) );
	}

	public function test_only_the_first_section_is_registered_without_a_tab() {
		$this->add_second_section();
		$this->settings->register_settings();
		$this->assertNotContains( 'pcga_extra_field', $this->registered_options() );
		$this->assertContains( 'pcga_google_analytics_id', $this->registered_options() );
	}

	/** Otherwise saving one tab would clear the options on the others. */
	public function test_only_the_open_tab_is_registered() {
		$this->add_second_section();
		$_GET['tab'] = 'extra';
		$this->settings->register_settings();
		$this->assertSame( array( 'pcga_extra_field' ), $this->registered_options() );
	}

	public function test_the_submitted_tab_wins_over_the_one_in_the_address() {
		$this->add_second_section();
		$_GET['tab']  = 'standard';
		$_POST['tab'] = 'extra';
		$this->settings->register_settings();
		$this->assertSame( array( 'pcga_extra_field' ), $this->registered_options() );
	}

	/** @dataProvider data_unknown_tabs */
	public function test_an_unknown_tab_in_the_address_opens_the_first_one( $tab ) {
		$this->add_second_section();
		$_GET['tab'] = $tab;
		$this->settings->register_settings();
		$html = get_echo( array( $this->settings, 'settings_page' ) );

		$this->assertContains( 'pcga_google_analytics_id', $this->registered_options() );
		$this->assertNotContains( 'pcga_extra_field', $this->registered_options() );
		$this->assertStringContainsString( 'name="pcga_google_analytics_id"', $html );
		$this->assertStringContainsString( '<input type="hidden" name="tab" value="standard" />', $html );
		$this->assertMatchesRegularExpression( '/tab=standard" class="nav-tab nav-tab-active"/', $html );
	}

	/** Otherwise saving a tab that no longer exists would clear the first one. */
	public function test_an_unknown_submitted_tab_registers_nothing() {
		$this->add_second_section();
		$_GET['tab'] = 'extra';
		foreach ( self::data_unknown_tabs() as $args ) {
			$_POST['tab'] = $args[0];
			$this->settings->register_settings();
			$this->assertSame( array(), $this->registered_options() );
		}
	}

	public static function data_unknown_tabs() {
		return array(
			'unknown' => array( 'bogus' ),
			'list'    => array( array( 'x' ) ),
		);
	}

	/** @dataProvider data_added_tab_keys */
	public function test_added_tabs_can_have_any_key( $key ) {
		add_filter( 'pc_google_analytics_settings_fields', function ( $settings ) use ( $key ) {
			$settings[ $key ] = array(
				'title'       => 'Extra',
				'description' => '',
				'fields'      => array(
					array( 'id' => 'extra_field', 'label' => 'Extra field', 'description' => '', 'type' => 'text', 'placeholder' => '' ),
				),
			);
			return $settings;
		} );
		$this->settings->init_settings();
		// WordPress adds slashes to the request.
		$_GET['tab'] = wp_slash( (string) $key );
		$this->settings->register_settings();
		$this->assertSame( array( 'pcga_extra_field' ), $this->registered_options() );
	}

	public static function data_added_tab_keys() {
		return array(
			'capitals and space' => array( 'My Tab' ),
			'quote'              => array( "Bob's" ),
			'number'             => array( 0 ),
		);
	}

	public function test_page_shows_every_field_and_the_saved_id() {
		update_option( 'pcga_google_analytics_id', 'G-ABC123' );
		$this->settings->register_settings();
		$html = get_echo( array( $this->settings, 'settings_page' ) );

		$this->assertStringContainsString( 'name="pcga_google_analytics_id" placeholder="G-XXXXXXXXXX" value="G-ABC123"', $html );
		$this->assertStringContainsString( 'name="pcga_disable_tracking"', $html );
		$this->assertSame( 5, substr_count( $html, 'name="pcga_exclude_users[]"' ) );
		$this->assertStringContainsString( 'name="_wpnonce"', $html );
		$this->assertMatchesRegularExpression( '/name=.option_page. value=.pc_google_analytics_settings./', $html );
		$this->assertStringNotContainsString( 'nav-tab', $html );
	}

	public function test_page_has_one_main_heading_and_labels_its_fields() {
		$this->add_second_section();
		$this->settings->register_settings();
		$html = get_echo( array( $this->settings, 'settings_page' ) );

		$this->assertStringContainsString( '<h1>Google Analytics Settings</h1>', $html );
		$this->assertSame( 1, substr_count( $html, '<h1' ) );
		$this->assertStringNotContainsString( '<h2', $html );
		$this->assertMatchesRegularExpression( '#<nav class="nav-tab-wrapper" aria-label="[^"]+">.*</nav>#s', $html );
		$this->assertStringContainsString( '<label for="google_analytics_id">Google Analytics ID</label>', $html );
		$this->assertStringContainsString( '<label for="disable_tracking">Disable Tracking</label>', $html );
		$this->assertStringContainsString( '<legend class="screen-reader-text"><span>Exclude Users From Tracking by role</span></legend>', $html );
		$this->assertMatchesRegularExpression( '/<input id="google_analytics_id"[^>]* class="regular-text"/', $html );
	}

	public function test_only_single_inputs_get_a_label_for() {
		global $wp_settings_fields;
		add_filter( 'pc_google_analytics_settings_fields', function ( $settings ) {
			foreach ( array( 'color', 'select_multi', 'radio', 'image', 'hidden' ) as $type ) {
				$settings['standard']['fields'][] = array( 'id' => $type, 'label' => $type, 'description' => '', 'type' => $type );
			}
			return $settings;
		} );
		$this->settings->init_settings();
		$this->settings->register_settings();

		$labelled = array_filter( $wp_settings_fields[ self::PAGE ]['standard'], function ( $field ) {
			return isset( $field['args']['label_for'] );
		} );
		$this->assertSame( array( 'google_analytics_id', 'disable_tracking', 'wait_for_consent', 'color', 'select_multi' ), array_keys( $labelled ) );
	}

	public function test_page_ticks_administrator_by_default() {
		$this->settings->register_settings();
		$html = get_echo( array( $this->settings, 'settings_page' ) );
		$this->assertMatchesRegularExpression( '/checked=\S+\s+name="pcga_exclude_users\[\]" value="administrator"/', $html );
		$this->assertSame( 1, preg_match_all( '/checked=/', $html ) );
	}

	private function role_options() {
		return array_column( $this->settings->settings['standard']['fields'], 'options', 'id' )['exclude_users'];
	}

	public function test_lists_and_saves_roles_added_late_on_init() {
		add_action( 'init', function () {
			add_role( 'shop_manager', 'Shop <b>manager' );
		}, 999 );
		do_action( 'init' );
		do_action( 'wp_loaded' );
		$this->settings->register_settings();
		$html = get_echo( array( $this->settings, 'settings_page' ) );
		update_option( 'pcga_exclude_users', array( 'shop_manager' ) );
		remove_role( 'shop_manager' );

		$this->assertMatchesRegularExpression( '/name="pcga_exclude_users\[\]" value="shop_manager"/', $html );
		$this->assertStringContainsString( 'Shop &lt;b&gt;manager', $html );
		$this->assertSame( array( 'shop_manager' ), get_option( 'pcga_exclude_users' ) );
	}

	public function test_does_not_list_removed_roles() {
		remove_role( 'contributor' );
		$this->settings->init_settings();
		$roles = $this->role_options();
		add_role( 'contributor', 'Contributor', array( 'edit_posts' => true, 'read' => true, 'level_0' => true, 'level_1' => true, 'delete_posts' => true ) );

		$this->assertArrayNotHasKey( 'contributor', $roles );
		$this->assertArrayHasKey( 'editor', $roles );
	}

	public function test_role_names_are_translated() {
		add_filter( 'gettext_with_context', function ( $translation, $text, $context ) {
			return 'User role' === $context && 'Editor' === $text ? 'Redakteur' : $translation;
		}, 10, 3 );
		$this->settings->init_settings();
		$this->assertSame( 'Redakteur', $this->role_options()['editor'] );
	}

	public function test_page_shows_tabs_for_several_sections() {
		$this->add_second_section();
		$_GET['tab']              = 'extra';
		$_GET['settings-updated'] = 'true';
		$_SERVER['REQUEST_URI']   = '/wp-admin/options-general.php?page=' . self::PAGE . '&tab=extra&settings-updated=true';
		$this->settings->register_settings();
		$html = get_echo( array( $this->settings, 'settings_page' ) );

		$this->assertSame( 1, substr_count( $html, 'nav-tab-active' ) );
		$this->assertStringContainsString( 'class="nav-tab nav-tab-active">Extra</a>', $html );
		$this->assertStringContainsString( '<input type="hidden" name="tab" value="extra" />', $html );
		$this->assertStringContainsString( 'More settings', $html );
		$this->assertStringContainsString( 'name="pcga_extra_field"', $html );
		$this->assertStringNotContainsString( 'name="pcga_google_analytics_id"', $html );
		preg_match_all( '/href="([^"]*)" class="nav-tab/', $html, $links );
		$this->assertCount( 2, $links[1] );
		$this->assertStringNotContainsString( 'settings-updated', implode( $links[1] ) );
	}

	public function test_first_tab_is_active_by_default() {
		$this->add_second_section();
		$this->settings->register_settings();
		$html = get_echo( array( $this->settings, 'settings_page' ) );
		$this->assertMatchesRegularExpression( '/tab=standard" class="nav-tab nav-tab-active"/', $html );
		$this->assertSame( 1, substr_count( $html, 'nav-tab-active' ) );
	}

	public function test_page_escapes_the_tab() {
		$_GET['tab'] = '"><script>alert(1)</script>';
		$html        = get_echo( array( $this->settings, 'settings_page' ) );
		$this->assertStringNotContainsString( '<script>', $html );
	}

	public function test_page_keeps_only_safe_html_in_added_text() {
		add_filter( 'pc_google_analytics_settings_fields', function ( $settings ) {
			$bad = '<script>alert(1)</script>';

			$settings['standard']['title']             = '<em>Title</em>' . $bad;
			$settings['standard']['description']       = '<em>About</em>' . $bad;
			$settings['standard']['fields'][0]['label'] = '<em>Label</em>' . $bad;
			return $settings;
		} );
		$this->settings->init_settings();
		$this->settings->register_settings();
		$html = get_echo( array( $this->settings, 'settings_page' ) );

		foreach ( array( 'Title', 'About', 'Label' ) as $text ) {
			$this->assertStringContainsString( "<em>$text</em>", $html );
		}
		$this->assertStringNotContainsString( '<script>', $html );
	}

	public function test_tab_links_are_escaped() {
		$this->add_second_section();
		$_SERVER['REQUEST_URI'] = '/wp-admin/options-general.php?page=' . self::PAGE . '&other=1';
		$html = get_echo( array( $this->settings, 'settings_page' ) );
		$this->assertStringContainsString( 'href="/wp-admin/options-general.php?page=' . self::PAGE . '&#038;other=1&#038;tab=extra"', $html );
	}

	public function test_menu_item_needs_manage_options() {
		global $submenu;
		$old = $submenu;
		$this->settings->add_menu_item();
		$items = array_values( array_filter( $submenu['options-general.php'], function ( $item ) {
			return self::PAGE === $item[2];
		} ) );
		$submenu = $old;

		$this->assertCount( 1, $items );
		$this->assertSame( 'manage_options', $items[0][1] );
	}

	public function test_adds_a_settings_link_after_the_others() {
		$links = apply_filters( 'plugin_action_links_pc-google-analytics/pc-google-analytics.php', array( 'first' ) );
		$this->assertCount( 2, $links );
		$this->assertSame( 'first', $links[0] );
		$this->assertSame( '<a href="' . admin_url( 'options-general.php?page=' . self::PAGE ) . '">Settings</a>', $links[1] );
	}

	/** @dataProvider data_notice_screens */
	public function test_warns_about_an_old_id_on_relevant_screens( $screen, $shown ) {
		update_option( 'pcga_google_analytics_id', 'UA-12345-1' );
		set_current_screen( $screen );
		$html = get_echo( array( $this->settings, 'invalid_id_notice' ) );
		if ( $shown ) {
			$this->assertStringContainsString( 'notice-warning', $html );
			$this->assertStringContainsString( 'page=' . self::PAGE, $html );
		} else {
			$this->assertSame( '', $html );
		}
	}

	public static function data_notice_screens() {
		return array(
			array( 'dashboard', true ),
			array( 'plugins', true ),
			array( 'settings_page_' . self::PAGE, true ),
			array( 'edit-post', false ),
		);
	}

	/** @dataProvider data_fine_ids */
	public function test_does_not_warn_when_the_id_is_fine_or_empty( $id ) {
		update_option( 'pcga_google_analytics_id', $id );
		set_current_screen( 'dashboard' );
		$this->assertSame( '', get_echo( array( $this->settings, 'invalid_id_notice' ) ) );
	}

	public static function data_fine_ids() {
		return array( array( '' ), array( 'G-ABC123' ), array( 'GT-ABC123' ) );
	}

	public function test_does_not_warn_users_who_cannot_fix_it() {
		update_option( 'pcga_google_analytics_id', 'UA-12345-1' );
		set_current_screen( 'dashboard' );
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'editor' ) ) );
		$this->assertSame( '', get_echo( array( $this->settings, 'invalid_id_notice' ) ) );
	}

	/** Opens an admin page with fields of the given types added to the first tab. */
	private function load_assets( $types, $page = 'settings_page_' . self::PAGE ) {
		add_filter( 'pc_google_analytics_settings_fields', function ( $settings ) use ( $types ) {
			foreach ( $types as $type ) {
				$settings['standard']['fields'][] = array( 'id' => 'test_' . $type, 'label' => $type, 'description' => '', 'type' => $type );
			}
			return $settings;
		} );
		$this->settings->init_settings();
		$this->settings->register_settings();
		unset( $GLOBALS['wp_scripts'], $GLOBALS['wp_styles'] );
		set_current_screen( $page );
		do_action( 'admin_enqueue_scripts', $page );
	}

	private function assert_assets( $settings_js, $colour, $media ) {
		$this->assertSame( $settings_js, wp_script_is( 'pc_google_analytics-settings-js' ) );
		$this->assertSame( $colour, wp_script_is( 'wp-color-picker' ) );
		$this->assertSame( $colour, wp_style_is( 'wp-color-picker' ) );
		$this->assertSame( $media, wp_script_is( 'media-editor' ) );
	}

	/** @dataProvider data_assets */
	public function test_loads_only_the_assets_its_fields_need( $types, $settings_js, $colour, $media ) {
		$this->load_assets( $types );
		$this->assert_assets( $settings_js, $colour, $media );
	}

	public static function data_assets() {
		return array(
			'built-in fields' => array( array(), false, false, false ),
			'colour'          => array( array( 'color' ), true, true, false ),
			'image'           => array( array( 'image' ), true, false, true ),
			'both'            => array( array( 'color', 'image' ), true, true, true ),
		);
	}

	public function test_loads_no_assets_for_fields_on_another_tab() {
		$this->add_second_section();
		$_GET['tab'] = 'extra';
		$this->load_assets( array( 'color', 'image' ) );
		$this->assert_assets( false, false, false );
	}

	public function test_loads_no_assets_on_other_admin_pages() {
		$this->load_assets( array( 'color', 'image' ), 'options-general.php' );
		$this->assert_assets( false, false, false );
	}

	public function test_script_uses_the_plugin_version_and_loads_in_the_footer() {
		$this->load_assets( array( 'color' ) );
		$script = wp_scripts()->registered['pc_google_analytics-settings-js'];
		$this->assertSame( Pc_Google_Analytics()->_version, $script->ver );
		$this->assertSame( 1, wp_scripts()->get_data( $script->handle, 'group' ) );
	}

	public function test_is_a_single_instance() {
		$this->assertSame( $this->settings, Pc_Google_Analytics_Settings::instance( Pc_Google_Analytics() ) );
	}

	public function test_cloning_is_refused() {
		$this->setExpectedIncorrectUsage( '__clone' );
		clone $this->settings;
	}

	public function test_unserializing_is_refused() {
		$this->setExpectedIncorrectUsage( '__wakeup' );
		$this->settings->__wakeup();
	}
}
