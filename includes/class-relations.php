<?php
/**
 * Doctor and Service relationship queries and normalization.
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
 * Centralizes the Service-to-Doctor source-of-truth relationship.
 */
final class Relations {
	/**
	 * Service metadata key that stores ordered Doctor post IDs.
	 *
	 * @var string
	 */
	const SERVICE_DOCTORS_META_KEY = 'dgdr_service_related_doctors';

	/**
	 * Normalize a submitted list of related Doctor IDs.
	 *
	 * @param mixed $doctor_ids Raw relationship value.
	 * @return int[] Valid, unique Doctor IDs in submitted order.
	 */
	public static function normalize_doctor_ids( $doctor_ids ) {
		if ( ! is_array( $doctor_ids ) ) {
			return array();
		}

		$normalized_ids = array();

		foreach ( $doctor_ids as $doctor_id ) {
			$doctor_id = self::normalize_post_id( $doctor_id );

			if ( 0 === $doctor_id || in_array( $doctor_id, $normalized_ids, true ) || ! self::is_valid_doctor( $doctor_id ) ) {
				continue;
			}

			$normalized_ids[] = $doctor_id;
		}

		return $normalized_ids;
	}

	/**
	 * Get valid Doctor IDs assigned to a Service without persisting cleanup.
	 *
	 * @param int $service_id Service post ID.
	 * @return int[] Valid Doctor IDs in stored order.
	 */
	public static function get_doctor_ids_for_service( $service_id ) {
		$service_id = self::normalize_post_id( $service_id );

		if ( ! self::is_valid_service( $service_id ) ) {
			return array();
		}

		return self::normalize_doctor_ids( get_post_meta( $service_id, self::SERVICE_DOCTORS_META_KEY, true ) );
	}

	/**
	 * Get Doctor posts assigned to a Service.
	 *
	 * Unpublished Doctors are included only when explicitly requested from an
	 * administrative context where the current user can edit the Service.
	 *
	 * @param int                  $service_id Service post ID.
	 * @param array<string, mixed> $args       Only include_unpublished is supported.
	 * @return \WP_Post[] Doctor posts in relationship order.
	 */
	public static function get_doctors_for_service( $service_id, $args = array() ) {
		$service_id = self::normalize_post_id( $service_id );
		$service = $service_id ? get_post( $service_id ) : null;
		$include_unpublished = is_array( $args ) && isset( $args['include_unpublished'] ) && Meta::is_true( $args['include_unpublished'] ) && is_admin() && current_user_can( 'edit_post', $service_id );
		if ( ! $service instanceof \WP_Post || ( ! $include_unpublished && ! self::is_public_post( $service ) ) ) {
			return array();
		}

		$doctor_ids = self::visible_doctor_ids( self::get_doctor_ids_for_service( $service_id ), $include_unpublished );
		if ( empty( $doctor_ids ) ) {
			return array();
		}

		return get_posts(
			array(
				'post_type'           => 'doctor',
				'post__in'            => $doctor_ids,
				'orderby'             => 'post__in',
				'posts_per_page'      => -1,
				'ignore_sticky_posts' => true,
				'post_status'         => $include_unpublished ? array( 'publish', 'draft', 'pending', 'private', 'future' ) : 'publish',
			)
		);
	}

	/**
	 * Get Services that reference a Doctor.
	 *
	 * The reverse relationship is derived from Service metadata. Both integer
	 * and legacy decimal-string values are considered, then checked by value.
	 *
	 * @param int                  $doctor_id Doctor post ID.
	 * @param array<string, mixed> $args      Reserved for internal compatibility and ignored.
	 * @return \WP_Post[] Service posts.
	 */
	public static function get_services_for_doctor( $doctor_id, $args = array() ) {
		$doctor_id = self::normalize_post_id( $doctor_id );

		if ( ! self::is_valid_doctor( $doctor_id ) ) {
			return array();
		}

		$services = get_posts(
			array(
				'post_type'           => 'service',
				'has_password'        => false,
				'post_status'         => 'publish',
				'posts_per_page'      => -1,
				'ignore_sticky_posts' => true,
				'meta_query'          => array(
					'relation' => 'OR',
					array(
						'key'     => self::SERVICE_DOCTORS_META_KEY,
						'value'   => 'i:' . $doctor_id . ';',
						'compare' => 'LIKE',
					),
					array(
						'key'     => self::SERVICE_DOCTORS_META_KEY,
						'value'   => 's:[0-9]+:"0*' . $doctor_id . '";',
						'compare' => 'REGEXP',
					),
				),
			)
		);

		// Integer array indexes can match the SQL token. Verify actual values.
		return array_values( array_filter( $services, static function ( $service ) use ( $doctor_id ) {
			return in_array( $doctor_id, self::get_doctor_ids_for_service( $service->ID ), true );
		} ) );
	}

	/**
	 * Get Doctors available for assignment in the Service editor.
	 *
	 * @return \WP_Post[] Editable-status Doctors in deterministic order.
	 */
	public static function get_doctors_for_service_editor() {
		$doctors = get_posts(
			array(
				'post_type'      => 'doctor',
				'post_status'    => array( 'publish', 'draft', 'pending', 'private', 'future' ),
				'posts_per_page' => -1,
				'orderby'        => array(
					'menu_order' => 'ASC',
					'title'      => 'ASC',
					'ID'         => 'ASC',
				),
				'order'          => 'ASC',
			)
		);
		return array_values( array_filter( $doctors, static function ( $doctor ) {
			return self::can_select_doctor( $doctor );
		} ) );
	}

	/**
	 * Public catalog data excludes non-published and password-protected posts.
	 */
	public static function is_public_post( \WP_Post $post ) {
		return 'publish' === $post->post_status && '' === $post->post_password;
	}

	public static function visible_doctor_ids( $doctor_ids, $editable = false ) {
		return array_values( array_filter( self::normalize_doctor_ids( $doctor_ids ), static function ( $id ) use ( $editable ) {
			$doctor = get_post( $id );
			return $doctor && ( $editable ? self::can_select_doctor( $doctor ) : self::is_public_post( $doctor ) );
		} ) );
	}

	private static function can_select_doctor( \WP_Post $doctor ) {
		return self::is_public_post( $doctor ) || (
			in_array( $doctor->post_status, array( 'publish', 'draft', 'pending', 'private', 'future' ), true ) &&
			current_user_can( 'edit_post', $doctor->ID )
		);
	}

	/**
	 * Validate the entire selection before writing it. Retain inaccessible
	 * existing relationships when the editor replaces the visible selection.
	 *
	 * @return int[]|\WP_Error
	 */
	public static function prepare_doctor_ids( $submitted, $service_id, $preserve_order = false ) {
		$ids = self::visible_doctor_ids( $submitted, true );
		if ( ! is_array( $submitted ) ) {
			return self::invalid_doctors();
		}
		foreach ( $submitted as $value ) {
			if ( ! in_array( self::normalize_post_id( $value ), $ids, true ) ) {
				return self::invalid_doctors();
			}
		}

		$existing = self::get_doctor_ids_for_service( $service_id );
		$editable = self::visible_doctor_ids( $existing, true );
		if ( $preserve_order ) {
			$ids = array_values( array_merge( array_intersect( $editable, $ids ), array_diff( $ids, $editable ) ) );
		}

		$merged = array();
		$index = 0;
		foreach ( $existing as $id ) {
			if ( ! in_array( $id, $editable, true ) ) {
				$merged[] = $id;
			} elseif ( isset( $ids[ $index ] ) ) {
				$merged[] = $ids[ $index++ ];
			}
		}
		return array_merge( $merged, array_slice( $ids, $index ) );
	}

	private static function invalid_doctors() {
		return new \WP_Error( 'dgdr_invalid_related_doctors', __( 'Select existing doctors that you can access.', 'gadzhidaudov-doctors-manager' ), array( 'status' => 400 ) );
	}

	/**
	 * Determine whether a post is a current, non-trashed Doctor.
	 *
	 * @param int $doctor_id Doctor post ID.
	 * @return bool
	 */
	private static function is_valid_doctor( $doctor_id ) {
		return 'doctor' === get_post_type( $doctor_id ) && 'trash' !== get_post_status( $doctor_id ) && false !== get_post_status( $doctor_id );
	}

	/**
	 * Determine whether a post is a current Service.
	 *
	 * @param int $service_id Service post ID.
	 * @return bool
	 */
	private static function is_valid_service( $service_id ) {
		return 'service' === get_post_type( $service_id ) && 'trash' !== get_post_status( $service_id ) && false !== get_post_status( $service_id );
	}

	/**
	 * Normalize a scalar post ID without converting nested request input.
	 *
	 * @param mixed $post_id Potential post ID.
	 * @return int Post ID, or zero when invalid.
	 */
	public static function normalize_post_id( $post_id ) {
		if ( is_int( $post_id ) ) {
			return max( 0, $post_id );
		}
		if ( ! is_string( $post_id ) || ! ctype_digit( $post_id ) ) {
			return 0;
		}
		$id = (int) $post_id;
		return (string) $id === ltrim( $post_id, '0' ) ? $id : 0;
	}
}
