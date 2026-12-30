<?php
/**
 * Admin module bootstrap.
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
 * Coordinates admin-only behavior.
 */
final class Admin {
	/**
	 * Initialize the admin module.
	 *
	 * @return void
	 */
	public static function init() {
		Doctor_Meta_Box::init();
		Service_Meta_Box::init();
		add_action( 'admin_notices', array( __CLASS__, 'show_invalid_fields' ) );
	}

	public static function reject_invalid_fields() {
		add_filter( 'redirect_post_location', static function ( $location ) {
			return add_query_arg( 'dgdr_invalid_fields', '1', $location );
		} );
	}

	public static function show_invalid_fields() {
		$screen = get_current_screen();
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- This read-only flag only displays a fixed notice.
		if ( $screen && 'post' === $screen->base && in_array( $screen->post_type, array( 'doctor', 'service' ), true ) && isset( $_GET['dgdr_invalid_fields'] ) && '1' === $_GET['dgdr_invalid_fields'] ) {
			echo '<div class="notice notice-error"><p>' . esc_html__( 'Catalog fields were kept unchanged. Check text values and select only available doctors.', 'gadzhidaudov-doctors-manager' ) . '</p></div>';
		}
	}
}
