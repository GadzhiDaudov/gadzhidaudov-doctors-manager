<?php
/**
 * Plugin Name: Gadzhidaudov Doctors Manager
 * Description: Manage doctors, services, specialties, categories, and doctor-service relationships.
 * Version: 0.2.1
 * Requires at least: 7.1.4
 * Requires PHP: 8.5.4
 * Author: DG
 * Text Domain: gadzhidaudov-doctors-manager
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 *
 * Modified for Site Production Library on 9 November and 30 December 2026.
 *
 * @package DGDoctors
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( defined( 'DGDR_FILE' ) ) {
	register_activation_hook( __FILE__, static function () {
		wp_die( esc_html__( 'Deactivate the existing Doctors Manager plugin before activating this copy.', 'gadzhidaudov-doctors-manager' ) );
	} );
	return;
}

define( 'DGDR_VERSION', '0.2.1' );
define( 'DGDR_FILE', __FILE__ );
define( 'DGDR_PATH', plugin_dir_path( __FILE__ ) );

require_once DGDR_PATH . 'includes/class-plugin.php';

DGDoctors\Plugin::instance()->init();

register_activation_hook( DGDR_FILE, array( 'DGDoctors\\Plugin', 'activate' ) );
register_deactivation_hook( DGDR_FILE, array( 'DGDoctors\\Plugin', 'deactivate' ) );
