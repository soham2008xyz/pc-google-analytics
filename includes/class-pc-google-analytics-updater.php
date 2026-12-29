<?php

if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Offers new GitHub releases of the plugin as WordPress updates.
 */
class Pc_Google_Analytics_Updater {

	const SLUG       = 'pc-google-analytics';
	const REPOSITORY = 'soham2008xyz/pc-google-analytics';
	const TRANSIENT  = 'pcga_latest_release';

	/**
	 * The main plugin file, relative to the plugins folder.
	 * @var string
	 */
	private $plugin;

	public function __construct ( $plugin ) {
		$this->plugin = $plugin;
	}

	public function register () {
		add_filter( 'update_plugins_github.com', array( $this, 'offer_update' ), 10, 3 );
		add_filter( 'plugins_api', array( $this, 'details' ), 10, 3 );
		add_filter( 'upgrader_source_selection', array( $this, 'keep_folder' ), 10, 4 );
	}

	/**
	 * Gives WordPress the latest release. WordPress compares the versions. Runs
	 * for every plugin whose Update URI is on github.com.
	 */
	public function offer_update ( $update, $plugin_data, $plugin_file ) {
		if ( $plugin_file !== $this->plugin ) {
			return $update;
		}
		$release = $this->latest_release();
		return $release ? $release : $update;
	}

	/**
	 * Fills the "View details" window, which would otherwise ask WordPress.org,
	 * where the listing is closed.
	 */
	public function details ( $result, $action, $args ) {
		if ( 'plugin_information' !== $action || ! isset( $args->slug ) || self::SLUG !== $args->slug ) {
			return $result;
		}
		$release = $this->latest_release();
		if ( ! $release ) {
			return $result;
		}
		$url = esc_url( $release['url'] );
		return (object) array(
			'name'     => 'PC Google Analytics',
			'slug'     => self::SLUG,
			'version'  => $release['version'],
			'homepage' => 'https://github.com/' . self::REPOSITORY,
			'external' => true,
			'sections' => array( 'changelog' => '<p><a href="' . $url . '" target="_blank">' . $url . '</a></p>' ),
		);
	}

	/**
	 * Renames the unzipped folder when the plugin's own folder has another name.
	 * Without this, the update would move the plugin and so deactivate it.
	 */
	public function keep_folder ( $source, $remote_source, $upgrader, $hook_extra ) {
		global $wp_filesystem;

		$folder = dirname( $this->plugin );
		if ( ! isset( $hook_extra['plugin'] ) || $hook_extra['plugin'] !== $this->plugin || is_wp_error( $source ) || basename( $source ) === $folder ) {
			return $source;
		}
		$target = trailingslashit( $remote_source ) . $folder . '/';
		return $wp_filesystem->move( $source, $target ) ? $target : new WP_Error( 'pcga_move_failed', __( 'Could not copy file.' ), $target ); // phpcs:ignore WordPress.WP.I18n.MissingArgDomain -- WordPress's own string.
	}

	/**
	 * The latest release in the form WordPress expects, or an empty array if
	 * GitHub gave no usable answer.
	 */
	private function latest_release () {
		$release = get_site_transient( self::TRANSIENT );
		if ( ! is_array( $release ) ) {
			$release = $this->fetch_release();
			set_site_transient( self::TRANSIENT, $release, $release ? 6 * HOUR_IN_SECONDS : HOUR_IN_SECONDS );
		}
		return $release;
	}

	private function fetch_release () {
		// WordPress's own user agent contains the site's address.
		$response = wp_remote_get( 'https://api.github.com/repos/' . self::REPOSITORY . '/releases/latest', array( 'user-agent' => self::SLUG ) );
		if ( 200 !== wp_remote_retrieve_response_code( $response ) ) {
			return array();
		}

		$data    = json_decode( wp_remote_retrieve_body( $response ), true );
		$version = isset( $data['tag_name'] ) ? $data['tag_name'] : null;
		if ( ! is_string( $version ) || ! preg_match( '/^\d+(\.\d+)+$/D', $version ) || ! isset( $data['assets'] ) || ! is_array( $data['assets'] ) ) {
			return array();
		}

		$releases = 'https://github.com/' . self::REPOSITORY . '/releases/';
		$name     = self::SLUG . "-$version.zip";
		$package  = $releases . "download/$version/$name";
		foreach ( $data['assets'] as $asset ) {
			if ( isset( $asset['name'], $asset['browser_download_url'] ) && $name === $asset['name'] && $package === $asset['browser_download_url'] ) {
				return array(
					'slug'    => self::SLUG,
					'version' => $version,
					'url'     => $releases . "tag/$version",
					'package' => $package,
				);
			}
		}
		return array();
	}
}
