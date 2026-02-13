<?php
/**
 * Plugin Name:       Simple Duplicate Post & Page
 * Description:       Ultra-lightweight post, page, and CPT duplicator with Safe-Clone support for Elementor and Divi.
 * Version:           1.0.0
 * Author:            Anisur Rahman
 * Text Domain:       simple-duplicate-post-page
 * Domain Path:       /languages
 *
 * @package SimpleDuplicatePostPage
 */

namespace SimpleDuplicatePostPage;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The core loader class.
 * Handles constants, autoloading, and lifecycle hooks.
 */
final class Bootstrap {

	/**
	 * Initialize the plugin.
	 */
	public static function init() {
		self::define_constants();
		self::register_autoloader();

		// Hook into WordPress.
		add_action( 'plugins_loaded', [ self::class, 'run_plugin' ] );

		// Register lifecycle hooks.
		register_activation_hook( __FILE__, [ self::class, 'activate' ] );
		register_deactivation_hook( __FILE__, [ self::class, 'deactivate' ] );
	}

	/**
	 * Define Plugin Constants.
	 */
	private static function define_constants() {
		define( 'SDPP_VERSION', '1.0.0' );
		define( 'SDPP_PLUGIN_FILE', __FILE__ );
		define( 'SDPP_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
		define( 'SDPP_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
		define( 'SDPP_ASSETS_URL', SDPP_PLUGIN_URL . 'assets/' );
	}

	/**
	 * PSR-4 compliant style autoloader for plugin classes.
	 */
	private static function register_autoloader() {
		spl_autoload_register( function ( $class ) {
			$prefix   = __NAMESPACE__ . '\\';
			$base_dir = __DIR__ . '/includes/';

			$len = strlen( $prefix );
			if ( 0 !== strncmp( $prefix, $class, $len ) ) {
				return;
			}

			$relative_class = substr( $class, $len );
			$file           = $base_dir . 'class-' . strtolower( str_replace( [ '_', '\\' ], [ '-', '/' ], $relative_class ) ) . '.php';

			if ( file_exists( $file ) ) {
				require_once $file;
			}
		} );
	}

	/**
	 * Starts the main plugin instance.
	 */
	public static function run_plugin() {
		if ( class_exists( __NAMESPACE__ . '\\Plugin' ) ) {
			Plugin::get_instance();
		}
	}

	/**
	 * Activation logic.
	 */
	public static function activate() {
		self::run_plugin();
		Plugin::get_instance()->activate();
	}

	/**
	 * Deactivation logic.
	 */
	public static function deactivate() {
		self::run_plugin();
		Plugin::get_instance()->deactivate();
	}
}

// Kick off the plugin.
Bootstrap::init();
