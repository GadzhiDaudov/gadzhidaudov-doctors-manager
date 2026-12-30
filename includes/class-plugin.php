<?php
/**
 * Main plugin bootstrap.
 *
 * Modified for Site Production Library on 9 November and 30 December 2026.
 *
 * @package DGDoctors
 */

namespace DGDoctors;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Coordinates plugin module loading.
 */
final class Plugin {
	/**
	 * Plugin instance.
	 *
	 * @var Plugin|null
	 */
	private static $instance = null;

	/** @var bool Whether this plugin registered the catalog on this request. */
	private static $registered = false;

	/**
	 * Get the plugin singleton.
	 *
	 * @return Plugin
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Load plugin modules and register WordPress hooks.
	 *
	 * @return void
	 */
	public function init() {
		$this->load_dependencies();
		add_action( 'init', array( __CLASS__, 'register_content_types' ), 20 );

		add_action( 'after_setup_theme', array( __CLASS__, 'fire_loaded' ), 0 );
	}

	/**
	 * Signal that the public API is available to plugins and themes.
	 *
	 * @return void
	 */
	public static function fire_loaded() {
		/**
		 * Fires after Gadzhidaudov Doctors Manager has completed its normal bootstrap.
		 *
		 * @since 0.1.0
		 */
		do_action( 'dgdr_loaded' );
	}

	/**
	 * Register plugin-owned content types.
	 *
	 * @return void
	 */
	public static function register_content_types() {
		if ( self::$registered ) {
			return;
		}

		if ( post_type_exists( 'doctor' ) || post_type_exists( 'service' ) || taxonomy_exists( 'doctor_specialty' ) || taxonomy_exists( 'service_category' ) ) {
			add_action( 'admin_notices', array( __CLASS__, 'show_collision' ) );
			return;
		}

		Post_Types::register();
		Taxonomies::register();
		Meta::register();
		self::$registered = true;

		if ( is_admin() ) {
			Admin::init();
		}
	}

	public static function show_collision() {
		if ( current_user_can( 'activate_plugins' ) ) {
			echo '<div class="notice notice-error"><p>' . esc_html__( 'Doctors Manager requires exclusive ownership of the doctor and service content types and their taxonomies.', 'gadzhidaudov-doctors-manager' ) . '</p></div>';
		}
	}

	/**
	 * Register rewrite-producing content types before flushing rewrite rules.
	 *
	 * @return void
	 */
	public static function activate() {
		self::register_content_types();
		if ( ! self::$registered ) {
			wp_die( esc_html__( 'A doctor or service content type or taxonomy is already registered.', 'gadzhidaudov-doctors-manager' ) );
		}
		flush_rewrite_rules( false );
	}

	/**
	 * Flush rewrite rules after plugin deactivation.
	 *
	 * @return void
	 */
	public static function deactivate() {
		if ( self::$registered ) {
			unregister_post_type( 'doctor' );
			unregister_post_type( 'service' );
			unregister_taxonomy( 'doctor_specialty' );
			unregister_taxonomy( 'service_category' );
			self::$registered = false;
		}
		flush_rewrite_rules( false );
	}

	/**
	 * Load class boundaries without invoking domain behavior.
	 *
	 * @return void
	 */
	private function load_dependencies() {
		require_once DGDR_PATH . 'includes/class-post-types.php';
		require_once DGDR_PATH . 'includes/class-taxonomies.php';
		require_once DGDR_PATH . 'includes/class-meta.php';
		require_once DGDR_PATH . 'includes/class-relations.php';
		require_once DGDR_PATH . 'includes/class-api.php';
		require_once DGDR_PATH . 'admin/class-admin.php';
		require_once DGDR_PATH . 'admin/class-doctor-meta-box.php';
		require_once DGDR_PATH . 'admin/class-service-meta-box.php';
	}
}
