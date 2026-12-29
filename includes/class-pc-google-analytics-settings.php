<?php
 
if ( ! defined( 'ABSPATH' ) ) exit;

class Pc_Google_Analytics_Settings {

	/**
	 * Roles that are not tracked until the settings are saved.
	 * @var 	array
	 * @since 	1.3.1
	 */
	const DEFAULT_EXCLUDED_ROLES = array( 'administrator' );

	/**
	 * The single instance of Pc_Google_Analytics_Settings.
	 * @var 	object
	 * @access  private
	 * @since 	1.0.0
	 */
	private static $_instance = null;

	/**
	 * The main plugin object.
	 * @var 	object
	 * @access  public
	 * @since 	1.0.0
	 */
	public $parent = null;

	/**
	 * Prefix for plugin settings.
	 * @var     string
	 * @access  public
	 * @since   1.0.0
	 */
	public $base = '';

	/**
	 * Available settings for plugin.
	 * @var     array
	 * @access  public
	 * @since   1.0.0
	 */
	public $settings = array();

	public function __construct ( $parent ) {
		$this->parent = $parent;

		$this->base = 'pcga_';

		// Initialise settings once other plugins have added their roles on init
		add_action( 'wp_loaded', array( $this, 'init_settings' ) );

		// Register plugin settings
		add_action( 'admin_init' , array( $this, 'register_settings' ) );

		// Suggest text for the site's privacy policy
		add_action( 'admin_init', array( $this, 'suggest_privacy_policy' ) );

		// Add settings page to menu
		add_action( 'admin_menu' , array( $this, 'add_menu_item' ) );

		// Load the scripts that the fields need
		add_action( 'admin_enqueue_scripts', array( $this, 'settings_assets' ) );

		// Warn when the saved ID can no longer collect data
		add_action( 'admin_notices', array( $this, 'invalid_id_notice' ) );

		// Add settings link to plugins page
		add_filter( 'plugin_action_links_' . plugin_basename( $this->parent->file ) , array( $this, 'add_settings_link' ) );
	}

	/**
	 * Initialise settings
	 * @return void
	 */
	public function init_settings () {
		$this->settings = $this->settings_fields();
	}

	/**
	 * Check for a Google tag ID that works with Google Analytics 4
	 * @param  mixed   $id ID to check
	 * @return boolean     True for G- and GT- IDs
	 */
	public static function is_valid_tag_id ( $id ) {
		return is_string( $id ) && 1 === preg_match( '/^GT?-[A-Z0-9]+$/D', $id );
	}

	/**
	 * Clean the submitted ID. Keeps the saved ID if the new one is not valid.
	 * @param  mixed  $id Submitted ID
	 * @return string     ID to save
	 */
	public function sanitize_tag_id ( $id ) {
		$id = is_string( $id ) ? strtoupper( trim( $id ) ) : '';

		if ( '' === $id || self::is_valid_tag_id( $id ) ) {
			return $id;
		}

		add_settings_error( $this->base . 'google_analytics_id', 'invalid_tag_id', __( 'Google Analytics ID not saved. Enter a Google Analytics 4 ID that starts with G- or GT-. Old UA- IDs no longer work.', 'pc-google-analytics' ) );

		return get_option( $this->base . 'google_analytics_id', '' );
	}

	/**
	 * Clean the value of an image field, which holds an attachment ID
	 * @param  mixed      $id Submitted value
	 * @return int|string     Attachment ID, or '' for no image
	 */
	public static function sanitize_image_id ( $id ) {
		$id = is_scalar( $id ) ? absint( $id ) : 0;

		return $id ? $id : '';
	}

	/**
	 * Clean the submitted roles. Unlike an unsaved option, an empty list
	 * means that no role is excluded.
	 * @param  mixed $roles Submitted roles
	 * @return array        Roles that exist on this site
	 */
	public static function sanitize_roles ( $roles ) {
		return self::keep_known( $roles, array_keys( wp_roles()->roles ) );
	}

	/**
	 * Keep the submitted values that are on a list
	 * @param  mixed $values Submitted values
	 * @param  array $known  Values to keep
	 * @return array
	 */
	private static function keep_known ( $values, $known ) {
		$values = is_array( $values ) ? array_map( 'strval', array_filter( $values, 'is_scalar' ) ) : array();

		return array_values( array_unique( array_intersect( $values, array_map( 'strval', $known ) ) ) );
	}

	/**
	 * Clean the value of a field that has no callback of its own. Checks only
	 * what holds for every field of the type. Text is not changed, as added
	 * fields may hold markup, encoded URLs or several email addresses.
	 * @param  mixed  $value       Submitted value, or null if the form sent none
	 * @param  array  $field       Field data
	 * @param  string $option_name Name of the option that holds the saved value
	 * @return mixed               Value to save
	 */
	public static function sanitize_field ( $value, $field, $option_name ) {
		$type    = isset( $field['type'] ) ? $field['type'] : '';
		$options = isset( $field['options'] ) && is_array( $field['options'] ) ? array_keys( $field['options'] ) : array();

		switch ( $type ) {
			case 'text':
			case 'url':
			case 'email':
			case 'password':
			case 'hidden':
			case 'textarea':
			case 'color':
				return is_scalar( $value ) ? (string) $value : '';

			case 'number':
				return is_numeric( $value ) ? (string) $value : '';

			case 'checkbox':
				return 'on' === $value ? 'on' : '';

			case 'radio':
			case 'select':
				$known = self::keep_known( array( $value ), $options );
				return $known ? $known[0] : '';

			case 'checkbox_multi':
			case 'select_multi':
				return self::keep_known( $value, $options );

			case 'image':
				return self::sanitize_image_id( $value );

			case 'text_secret':
				// The form never shows the saved value, so an empty one means "no change"
				return null === $value || '' === $value ? get_option( $option_name, '' ) : $value;
		}

		return $value;
	}

	/**
	 * Tell admins when the saved ID (such as an old UA- ID) cannot collect data
	 * @return void
	 */
	public function invalid_id_notice () {
		$id = get_option( $this->base . 'google_analytics_id' );

		if ( ! $id || self::is_valid_tag_id( $id ) || ! current_user_can( 'manage_options' ) ) return;

		$screen = get_current_screen();
		if ( ! $screen || ! in_array( $screen->id, array( 'dashboard', 'plugins', 'settings_page_' . $this->parent->_token . '_settings' ), true ) ) return;

		echo '<div class="notice notice-warning"><p>' . esc_html__( 'Google Analytics is not tracking visits: the saved ID is not a Google Analytics 4 ID. Google has shut down Universal Analytics (UA- IDs).', 'pc-google-analytics' ) . ' <a href="' . esc_url( admin_url( 'options-general.php?page=' . $this->parent->_token . '_settings' ) ) . '">' . esc_html__( 'Enter your G- ID', 'pc-google-analytics' ) . '</a></p></div>' . "\n";
	}

	/**
	 * Suggest text for the site's privacy policy
	 * @return void
	 */
	public function suggest_privacy_policy () {
		$text  = '<p>' . esc_html__( 'This site uses Google Analytics to measure how visitors use it. Google receives data such as the pages you visit, your browser and device, and your approximate location.', 'pc-google-analytics' ) . '</p>';
		$text .= '<p>' . esc_html__( 'Google Analytics stores cookies whose names start with _ga in your browser. They tell one visitor from another and last up to two years after your latest visit.', 'pc-google-analytics' ) . '</p>';
		$text .= '<p>' . esc_html__( 'See how Google uses this data: https://policies.google.com/technologies/partner-sites', 'pc-google-analytics' ) . '</p>';

		wp_add_privacy_policy_content( __( 'Google Analytics', 'pc-google-analytics' ), $text );
	}

	/**
	 * Add settings page to admin menu
	 * @return void
	 */
	public function add_menu_item () {
		add_options_page( __( 'Google Analytics', 'pc-google-analytics' ) , __( 'Google Analytics', 'pc-google-analytics' ) , 'manage_options' , $this->parent->_token . '_settings' ,  array( $this, 'settings_page' ) );
	}

	/**
	 * Load the JS & CSS that the fields on the open tab need
	 * @param  string $hook_suffix Current admin page
	 * @return void
	 */
	public function settings_assets ( $hook_suffix ) {
		global $wp_settings_fields;

		$page = $this->parent->_token . '_settings';
		if ( 'settings_page_' . $page !== $hook_suffix || empty( $wp_settings_fields[ $page ] ) ) return;

		// register_settings() adds only the open tab's fields
		$types = array();
		foreach ( $wp_settings_fields[ $page ] as $fields ) {
			foreach ( $fields as $field ) {
				if ( isset( $field['args']['field']['type'] ) ) {
					$types[] = $field['args']['field']['type'];
				}
			}
		}

		// The built-in fields need no scripts. Fields added with the
		// pc_google_analytics_settings_fields filter can.
		$has_color = in_array( 'color', $types, true );
		$has_image = in_array( 'image', $types, true );
		if ( ! $has_color && ! $has_image ) return;

		$dependencies = array( 'jquery' );

		if ( $has_color ) {
			wp_enqueue_style( 'wp-color-picker' );
			$dependencies[] = 'wp-color-picker';
		}

		if ( $has_image ) {
			wp_enqueue_media();
		}

		wp_enqueue_script( $this->parent->_token . '-settings-js', $this->parent->assets_url . 'js/settings' . $this->parent->script_suffix . '.js', $dependencies, $this->parent->_version, true );
	}

	/**
	 * Add settings link to plugin list table
	 * @param  array $links Existing links
	 * @return array 		Modified links
	 */
	public function add_settings_link ( $links ) {
		$settings_link = '<a href="' . esc_url( admin_url( 'options-general.php?page=' . $this->parent->_token . '_settings' ) ) . '">' . esc_html__( 'Settings', 'pc-google-analytics' ) . '</a>';
  		array_push( $links, $settings_link );
  		return $links;
	}

	/**
	 * List the site's roles, including those other plugins add
	 * @return array Escaped role names in the user's language, by role
	 */
	private function role_options () {
		return array_map( 'esc_html', array_map( 'translate_user_role', wp_roles()->get_names() ) );
	}

	/**
	 * Build settings fields
	 * @return array Fields to be displayed on settings page
	 */
	private function settings_fields () {

		$settings['standard'] = array(
			'title'					=> '',
			'description'			=> '',
			'fields'				=> array(
				array(
					'id' 			=> 'google_analytics_id',
					'label'			=> __( 'Google Analytics ID' , 'pc-google-analytics' ),
					'description'	=> __( 'Enter your Google Analytics 4 measurement ID (starts with G-) or Google tag ID (starts with GT-)', 'pc-google-analytics' ),
					'type'			=> 'text',
					'default'		=> '',
					'placeholder'	=> __( 'G-XXXXXXXXXX', 'pc-google-analytics' ),
					'callback'		=> array( $this, 'sanitize_tag_id' )
				),
				
				array(
					'id' 			=> 'disable_tracking',
					'label'			=> __( 'Disable Tracking', 'pc-google-analytics' ),
					'description'	=> __( 'Check this if you want to disable tracking', 'pc-google-analytics' ),
					'type'			=> 'checkbox',
					'default'		=> ''
				),
				
				array(
					'id' 			=> 'wait_for_consent',
					'label'			=> __( 'Wait for consent', 'pc-google-analytics' ),
					'description'	=> __( 'Check this to deny Google consent for cookies until the visitor agrees. You need a consent banner that works with Google Consent Mode or the WP Consent API. Google\'s script still loads, and sends data without cookies until then.', 'pc-google-analytics' ),
					'type'			=> 'checkbox',
					'default'		=> ''
				),
				
				array(
					'id' 			=> 'exclude_users',
					'label'			=> __( 'Exclude Users From Tracking by role', 'pc-google-analytics' ),
					'description'	=> __( 'Check if you want to disable tracking of some users by role', 'pc-google-analytics' ),
					'type'			=> 'checkbox_multi',
					'options'		=> $this->role_options(),
					'default'		=> self::DEFAULT_EXCLUDED_ROLES,
					'callback'		=> array( __CLASS__, 'sanitize_roles' )
				)
			)
		);

		

		$settings = apply_filters( $this->parent->_token . '_settings_fields', $settings );

		// Added sections may leave out keys
		if ( is_array( $settings ) ) {
			foreach ( $settings as $section => $data ) {
				$settings[ $section ] = wp_parse_args( $data, array( 'title' => '', 'description' => '', 'fields' => array() ) );
			}
		}

		return $settings;
	}

	/**
	 * Find the submitted or open tab
	 * @return string Key of a section in the settings, or '' for none
	 */
	private function current_tab () {
		if ( ! is_array( $this->settings ) || ! $this->settings ) return '';

		$posted = isset( $_POST['tab'] ) && '' !== $_POST['tab'];
		$tab    = $posted ? $_POST['tab'] : ( isset( $_GET['tab'] ) ? $_GET['tab'] : '' );

		// Not sanitize_key(), as added tabs can have keys with capitals or spaces
		$tab = is_string( $tab ) ? wp_unslash( $tab ) : '';
		if ( isset( $this->settings[ $tab ] ) ) return $tab;

		// Saving an unknown tab as the first one would blank the first tab's options
		return $posted ? '' : (string) array_key_first( $this->settings );
	}

	/**
	 * Register plugin settings
	 * @return void
	 */
	public function register_settings () {
		if ( is_array( $this->settings ) ) {

			$current_section = $this->current_tab();

			// Defaults that the front end shares. WordPress doesn't store a value
			// that equals a registered default, and defaults are registered only
			// in the admin area, so other fields' defaults must not be registered.
			$defaults = array(
				'google_analytics_id' => '',
				'disable_tracking'    => '',
				'wait_for_consent'    => '',
				'exclude_users'       => self::DEFAULT_EXCLUDED_ROLES,
			);

			foreach ( $this->settings as $section => $data ) {

				if ( (string) $section !== $current_section ) continue;

				// Add section to page
				add_settings_section( $section, wp_kses_post( $data['title'] ), array( $this, 'settings_section' ), $this->parent->_token . '_settings' );

				foreach ( $data['fields'] as $field ) {

					if ( empty( $field['id'] ) || empty( $field['type'] ) ) continue;

					$field = wp_parse_args( $field, array( 'label' => '' ) );

					$option_name = $this->base . $field['id'];

					// A field's own callback wins, and an empty one turns the checks off
					if ( isset( $field['callback'] ) ) {
						$validation = is_callable( $field['callback'] ) ? $field['callback'] : null;
					} else {
						$validation = function ( $value ) use ( $field, $option_name ) {
							return self::sanitize_field( $value, $field, $option_name );
						};
					}

					$args = array(
						'type'              => in_array( $field['type'], array( 'checkbox_multi', 'select_multi' ), true ) ? 'array' : 'string',
						'sanitize_callback' => $validation,
					);
					if ( isset( $field['default'], $defaults[ $field['id'] ] ) && $field['default'] === $defaults[ $field['id'] ] ) {
						$args['default'] = $field['default'];
					}

					// Register field
					register_setting( $this->parent->_token . '_settings', $option_name, $args );

					// Tie the label to the input. Groups get a legend, and hidden inputs cannot have a label.
					$args = array( 'field' => $field, 'prefix' => $this->base );
					if ( 'hidden' !== $field['type'] && ! in_array( $field['type'], Pc_Google_Analytics_Admin_API::GROUP_TYPES, true ) ) {
						$args['label_for'] = $field['id'];
					}

					// Add field to page
					add_settings_field( $field['id'], wp_kses_post( $field['label'] ), array( $this->parent->admin, 'display_field' ), $this->parent->_token . '_settings', $section, $args );
				}
			}
		}
	}

	public function settings_section ( $section ) {
		echo '<p> ' . wp_kses_post( $this->settings[ $section['id'] ]['description'] ) . '</p>' . "\n";
	}

	/**
	 * Load settings page content
	 * @return void
	 */
	public function settings_page () {

		// Build page HTML
		$html = '<div class="wrap" id="' . $this->parent->_token . '_settings">' . "\n";
			$html .= '<h1>' . esc_html__( 'Google Analytics Settings' , 'pc-google-analytics' ) . '</h1>' . "\n";

			$tab = $this->current_tab();

			// Show page tabs
			if ( is_array( $this->settings ) && 1 < count( $this->settings ) ) {

				$html .= '<nav class="nav-tab-wrapper" aria-label="' . esc_attr__( 'Secondary menu' ) . '">' . "\n"; // phpcs:ignore WordPress.WP.I18n.MissingArgDomain -- WordPress's own string.

				foreach ( $this->settings as $section => $data ) {

					// Set tab class
					$class = 'nav-tab';
					if ( (string) $section === $tab ) {
						$class .= ' nav-tab-active';
					}

					// Set tab link
					$tab_link = add_query_arg( array( 'tab' => $section ) );
					if ( isset( $_GET['settings-updated'] ) ) {
						$tab_link = remove_query_arg( 'settings-updated', $tab_link );
					}

					// Output tab
					$html .= '<a href="' . esc_url( $tab_link ) . '" class="' . esc_attr( $class ) . '">' . esc_html( $data['title'] ) . '</a>' . "\n";
				}

				$html .= '</nav>' . "\n";
			}

			$html .= '<form method="post" action="options.php" enctype="multipart/form-data">' . "\n";

				// Get settings fields
				ob_start();
				settings_fields( $this->parent->_token . '_settings' );
				do_settings_sections( $this->parent->_token . '_settings' );
				$html .= ob_get_clean();

				$html .= '<p class="submit">' . "\n";
					$html .= '<input type="hidden" name="tab" value="' . esc_attr( $tab ) . '" />' . "\n";
					$html .= '<input name="Submit" type="submit" class="button-primary" value="' . esc_attr( __( 'Save Settings' , 'pc-google-analytics' ) ) . '" />' . "\n";
				$html .= '</p>' . "\n";
			$html .= '</form>' . "\n";
		$html .= '</div>' . "\n";

		echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Each part is escaped above.
	}

	/**
	 * Main Pc_Google_Analytics_Settings Instance
	 *
	 * Ensures only one instance of Pc_Google_Analytics_Settings is loaded or can be loaded.
	 *
	 * @since 1.0.0
	 * @static
	 * @see Pc_Google_Analytics()
	 * @return Pc_Google_Analytics_Settings
	 */
	public static function instance ( $parent ) {
		if ( is_null( self::$_instance ) ) {
			self::$_instance = new self( $parent );
		}
		return self::$_instance;
	} // End instance()

	/**
	 * Cloning is forbidden.
	 *
	 * @since 1.0.0
	 */
	public function __clone () {
		_doing_it_wrong( __FUNCTION__, esc_html__( 'Cheatin&#8217; huh?', 'pc-google-analytics' ), esc_html( $this->parent->_version ) );
	} // End __clone()

	/**
	 * Unserializing instances of this class is forbidden.
	 *
	 * @since 1.0.0
	 */
	public function __wakeup () {
		_doing_it_wrong( __FUNCTION__, esc_html__( 'Cheatin&#8217; huh?', 'pc-google-analytics' ), esc_html( $this->parent->_version ) );
	} // End __wakeup()

}