<?php
/**
 * Main plugin class.
 *
 * @package SimpleDuplicatePostPage
 */

namespace SimpleDuplicatePostPage;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Plugin
 */
class Plugin {

	/**
	 * Singleton instance.
	 *
	 * @var Plugin
	 */
	protected static $instance;

	/**
	 * Plugin version.
	 *
	 * @var string
	 */
	const VERSION = '1.0.0';

	/**
	 * Option name for settings.
	 *
	 * @var string
	 */
	const OPTION_NAME = 'simple_duplicate_settings';

	/**
	 * Get singleton instance.
	 *
	 * @return Plugin
	 */
	public static function get_instance() {
		if ( null === static::$instance ) {
			static::$instance = new static();
			static::$instance->init();
		}

		return static::$instance;
	}

	/**
	 * Plugin init.
	 *
	 * @return void
	 */
	public function init() {
		$this->define_constants();

		add_action( 'init', array( $this, 'load_textdomain' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
		add_action( 'admin_init', array( $this, 'redirect_on_activation' ) );

		$plugin_basename = plugin_basename( SDPP_PLUGIN_FILE );
		add_filter( 'plugin_action_links_' . $plugin_basename, array( $this, 'add_settings_link' ) );

		// Core components.
		new Duplicator();
		new Admin_Settings();
		// Elementor and Divi integration logic is now handled in Safe_Clone_Engine and Duplicator.
	}

	/**
	 * Define plugin constants.
	 *
	 * @return void
	 */
	protected function define_constants() {
		if ( ! defined( 'SDPP_VERSION' ) ) {
			define( 'SDPP_VERSION', self::VERSION );
		}
		if ( ! defined( 'SDPP_PLUGIN_FILE' ) ) {
			define( 'SDPP_PLUGIN_FILE', dirname( __DIR__ ) . '/simple-duplicate-post-page.php' );
		}
		if ( ! defined( 'SDPP_PLUGIN_DIR' ) ) {
			define( 'SDPP_PLUGIN_DIR', plugin_dir_path( dirname( __DIR__ ) . '/simple-duplicate-post-page.php' ) );
		}
		if ( ! defined( 'SDPP_PLUGIN_URL' ) ) {
			define( 'SDPP_PLUGIN_URL', plugin_dir_url( dirname( __DIR__ ) . '/simple-duplicate-post-page.php' ) );
		}
	}

	/**
	 * Load plugin textdomain.
	 *
	 * @return void
	 */
	public function load_textdomain() {
		load_plugin_textdomain(
			'simple-duplicate-post-page',
			false,
			dirname( plugin_basename( SDPP_PLUGIN_FILE ) ) . '/languages'
		);
	}

	/**
	 * Enqueue admin assets.
	 *
	 * @param string $hook Current admin page hook.
	 *
	 * @return void
	 */
	public function enqueue_admin_assets( $hook ) {
		// Only enqueue on our settings page.
		if ( 'toplevel_page_simple-duplicate-settings' !== $hook ) {
			// return; 
		}
        
		wp_enqueue_style(
			'sdpp-admin',
			SDPP_ASSETS_URL . 'css/admin.css',
			array(),
			self::VERSION
		);

		wp_enqueue_script(
			'sdpp-admin',
			SDPP_ASSETS_URL . 'js/admin.js',
			array( 'jquery' ),
			self::VERSION,
			true
		);
	}

	/**
	 * Redirect to settings page on activation.
	 *
	 * @return void
	 */
	public function redirect_on_activation() {
		if ( ! get_transient( 'sdpp_activation_redirect' ) ) {
			return;
		}

		delete_transient( 'sdpp_activation_redirect' );

		if ( ! current_user_can( 'activate_plugins' ) ) {
			return;
		}

		wp_safe_redirect( admin_url( 'admin.php?page=simple-duplicate-settings' ) );
		exit;
	}

	/**
	 * Add settings link to plugin action links.
	 *
	 * @param array $links Plugin actin links.
	 *
	 * @return array
	 */
	public function add_settings_link( $links ) {
		$settings_link = '<a href="' . admin_url( 'admin.php?page=simple-duplicate-settings' ) . '">' . __( 'Settings', 'simple-duplicate-post-page' ) . '</a>';
		array_unshift( $links, $settings_link );
		return $links;
	}

	/**
	 * Activation tasks.
	 *
	 * @return void
	 */
	public function activate() {
		$defaults = array(
			'status'       => 'draft',
			'title_prefix' => 'Copy of ',
			'title_suffix' => ' - Draft',
			'redirect'     => 1,
			'roles'        => array(),
			'post_types'   => array( 'post', 'page' ),
		);

		$current = get_option( self::OPTION_NAME, array() );
		if ( empty( $current ) ) {
			update_option( self::OPTION_NAME, $defaults );
		}

		set_transient( 'sdpp_activation_redirect', true, 30 );
	}

	/**
	 * Deactivation tasks.
	 *
	 * @return void
	 */
	public function deactivate() {
		// No special actions on deactivate for now.
	}
}

