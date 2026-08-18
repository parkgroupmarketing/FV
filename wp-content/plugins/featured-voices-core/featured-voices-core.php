<?php
/**
 * Plugin Name: Featured Voices Core
 * Plugin URI: https://featuredvoices.local
 * Description: Custom product logic for the Featured Voices AI Profiling Portal - data models, submissions, AI profiling pipeline, final approval and publishing automation, and the Admin Control Room.
 * Version: 1.0.0
 * Author: Featured Voices
 * Text Domain: featured-voices-core
 * Requires PHP: 7.4
 *
 * Featured Voices is a curated Dubai real estate people intelligence and
 * editorial platform. This plugin implements the non-negotiable operating
 * model: AI prepares, admin reviews, only final admin approval can publish.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'FV_CORE_VERSION', '1.0.0' );
define( 'FV_CORE_PATH', plugin_dir_path( __FILE__ ) );
define( 'FV_CORE_URL', plugin_dir_url( __FILE__ ) );
define( 'FV_CORE_FILE', __FILE__ );

/**
 * Autoload plugin classes on demand.
 */
spl_autoload_register(
	function ( $class ) {
		if ( strpos( $class, 'FV_' ) !== 0 ) {
			return;
		}
		$file_name = 'class-' . strtolower( str_replace( '_', '-', $class ) ) . '.php';
		$paths     = array(
			FV_CORE_PATH . 'includes/' . $file_name,
			FV_CORE_PATH . 'includes/ai/' . $file_name,
			FV_CORE_PATH . 'includes/admin/' . $file_name,
		);
		foreach ( $paths as $path ) {
			if ( file_exists( $path ) ) {
				require_once $path;
				return;
			}
		}
	}
);

require_once FV_CORE_PATH . 'includes/functions-fv-helpers.php';
require_once FV_CORE_PATH . 'includes/ai/interface-fv-ai-provider.php';

/**
 * Core bootstrap.
 */
final class Featured_Voices_Core {

	private static $instance = null;

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		$this->init_hooks();
		$this->init_modules();
	}

	private function init_hooks() {
		register_activation_hook( FV_CORE_FILE, array( 'FV_Schema', 'activate' ) );
		register_deactivation_hook( FV_CORE_FILE, array( 'FV_Schema', 'deactivate' ) );
		add_action( 'plugins_loaded', array( $this, 'load_textdomain' ) );
	}

	public function load_textdomain() {
		load_plugin_textdomain( 'featured-voices-core', false, dirname( plugin_basename( FV_CORE_FILE ) ) . '/languages' );
	}

	private function init_modules() {
		// Data model: custom post types, taxonomies, meta fields.
		new FV_CPT();
		new FV_Taxonomies();
		new FV_Meta();

		// Security helpers (nonces, rate limiting, sanitization, uploads).
		new FV_Security();
		new FV_Uploads();

		// Audit log.
		new FV_Audit();

		// AI engine.
		new FV_AI_Settings();
		new FV_AI_Engine();

		// Public intake workflows.
		new FV_Submissions();
		new FV_Profile_Updates();

		// Editorial workflow.
		new FV_Approval();

		// REST API.
		new FV_Rest_People();
		new FV_Rest_Companies();
		new FV_Rest_Submissions();
		new FV_Rest_Profile_Updates();
		new FV_Rest_Approval();
		new FV_Rest_Hero();
		new FV_Rest_Ai();

		// Admin Control Room.
		if ( is_admin() ) {
			new FV_Admin();
		}

		// SEO / structured data / sitemap.
		new FV_SEO();

		// Seed importer (dev tool + WP-CLI command).
		new FV_Seed_Importer();

		if ( defined( 'WP_CLI' ) && WP_CLI ) {
			WP_CLI::add_command( 'fv seed', array( new FV_Seed_Importer(), 'cli_seed' ) );
			WP_CLI::add_command( 'fv create-admin', array( 'FV_CLI_Commands', 'create_admin' ) );
		}
	}
}

Featured_Voices_Core::instance();
