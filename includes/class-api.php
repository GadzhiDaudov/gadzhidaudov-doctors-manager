<?php
/**
 * Public theme and plugin integration API.
 *
 * Изменено для Site Production Library 9 ноября 2026 г.
 *
 * @package DGDoctors
 */

namespace DGDoctors;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Provides stable, data-only access to plugin-owned structured content.
 */
final class API {
	/**
	 * Supported taxonomy ordering values.
	 *
	 * @var string[]
	 */
	private const TERM_ORDERBY = array(
		'term_id',
		'name',
		'slug',
		'term_group',
		'description',
		'count',
		'parent',
		'term_order',
		'include',
		'none',
	);

	/**
	 * Public Doctor field identifiers mapped to internal metadata keys.
	 *
	 * @var array<string, string>
	 */
	private const DOCTOR_FIELDS = array(
		'position'        => 'dgdr_doctor_position',
		'experience'      => 'dgdr_doctor_experience',
		'is_featured'     => 'dgdr_doctor_is_featured',
		'education'       => 'dgdr_doctor_education',
		'career'          => 'dgdr_doctor_career',
		'specializations' => 'dgdr_doctor_specializations',
		'certificates'    => 'dgdr_doctor_certificates',
	);

	/**
	 * Public Service field identifiers mapped to internal metadata keys.
	 *
	 * @var array<string, string>
	 */
	private const SERVICE_FIELDS = array(
		'duration'      => 'dgdr_service_duration',
		'price_note'    => 'dgdr_service_price_note',
		'key_facts'     => 'dgdr_service_key_facts',
		'benefits'      => 'dgdr_service_benefits',
		'process_steps' => 'dgdr_service_process_steps',
		'faq'           => 'dgdr_service_faq',
	);

	/**
	 * Get one structured Doctor field.
	 *
	 * @param int    $doctor_id Doctor post ID.
	 * @param string $field     Supported public field identifier.
	 * @param mixed  $default   Value returned for invalid or missing data.
	 * @return mixed String values for string fields, boolean for is_featured, or $default.
	 */
	public static function get_doctor_field( $doctor_id, $field, $default = null ) {
		$doctor_id = self::normalize_post_id( $doctor_id );

		if ( ! self::is_valid_post_type( $doctor_id, 'doctor' ) || ! is_string( $field ) || ! isset( self::DOCTOR_FIELDS[ $field ] ) ) {
			return $default;
		}

		$value = get_post_meta( $doctor_id, self::DOCTOR_FIELDS[ $field ], true );

		if ( 'is_featured' === $field ) {
			$value = Meta::is_true( $value );
		} elseif ( ! is_string( $value ) || '' === $value ) {
			return $default;
		}

		$filtered_value = apply_filters( 'dgdr_doctor_field_value', $value, $field, $doctor_id );

		if ( 'is_featured' === $field ) {
			return is_bool( $filtered_value ) ? $filtered_value : $value;
		}

		return is_string( $filtered_value ) ? $filtered_value : $value;
	}

	/**
	 * Get one structured Service field.
	 *
	 * @param int    $service_id Service post ID.
	 * @param string $field      Supported public field identifier.
	 * @param mixed  $default    Value returned for invalid or missing data.
	 * @return mixed String value or $default.
	 */
	public static function get_service_field( $service_id, $field, $default = null ) {
		$service_id = self::normalize_post_id( $service_id );

		if ( ! self::is_valid_post_type( $service_id, 'service' ) || ! is_string( $field ) || ! isset( self::SERVICE_FIELDS[ $field ] ) ) {
			return $default;
		}

		$value = get_post_meta( $service_id, self::SERVICE_FIELDS[ $field ], true );

		if ( ! is_string( $value ) || '' === $value ) {
			return $default;
		}

		$filtered_value = apply_filters( 'dgdr_service_field_value', $value, $field, $service_id );

		return is_string( $filtered_value ) ? $filtered_value : $value;
	}

	/**
	 * Get valid Doctor IDs assigned to a Service in stored order.
	 *
	 * @param int $service_id Service post ID.
	 * @return int[] Valid Doctor IDs.
	 */
	public static function get_doctor_ids_for_service( $service_id ) {
		$service_id = self::normalize_post_id( $service_id );

		if ( ! self::is_valid_post_type( $service_id, 'service' ) ) {
			return array();
		}

		$doctor_ids = Relations::visible_doctor_ids( Relations::get_doctor_ids_for_service( $service_id ) );

		$filtered_ids = apply_filters( 'dgdr_doctor_ids_for_service', $doctor_ids, $service_id );
		return Relations::visible_doctor_ids( $filtered_ids );
	}

	/**
	 * Get published Doctors assigned to a Service in relationship order.
	 *
	 * The only supported optional argument is include_unpublished, which is
	 * honored solely by the centralized relationship query in authorized admin
	 * contexts. The post type, included IDs, order, and default public status
	 * remain fixed.
	 *
	 * @param int                  $service_id Service post ID.
	 * @param array<string, mixed> $args       Optional query arguments.
	 * @return \WP_Post[] Doctor posts.
	 */
	public static function get_doctors_for_service( $service_id, $args = array() ) {
		$args = is_array( $args ) ? $args : array();

		return Relations::get_doctors_for_service(
			self::normalize_post_id( $service_id ),
			array(
				'include_unpublished' => isset( $args['include_unpublished'] ) && Meta::is_true( $args['include_unpublished'] ),
			)
		);
	}

	/**
	 * Get published Services related to a Doctor.
	 *
	 * The reverse relationship is derived from Service-to-Doctor data. Optional
	 * arguments are currently reserved and do not change the public contract.
	 *
	 * @param int                  $doctor_id Doctor post ID.
	 * @param array<string, mixed> $args      Optional query arguments.
	 * @return \WP_Post[] Service posts.
	 */
	public static function get_services_for_doctor( $doctor_id, $args = array() ) {
		$doctor_id = self::normalize_post_id( $doctor_id );

		if ( ! self::is_valid_post_type( $doctor_id, 'doctor' ) ) {
			return array();
		}

		$services  = Relations::get_services_for_doctor( $doctor_id );
		$services  = apply_filters( 'dgdr_services_for_doctor', $services, $doctor_id );

		if ( ! is_array( $services ) ) {
			return array();
		}

		return array_values(
			array_filter(
				$services,
				static function ( $service ) {
					return $service instanceof \WP_Post && 'service' === $service->post_type && Relations::is_public_post( $service );
				}
			)
		);
	}

	/**
	 * Get Doctor Specialty terms for a Doctor.
	 *
	 * @param int                  $doctor_id Doctor post ID.
	 * @param array<string, mixed> $args      Optional term query arguments.
	 * @return \WP_Term[] Doctor Specialty terms, or an empty array.
	 */
	public static function get_doctor_specialties( $doctor_id, $args = array() ) {
		return self::get_terms( self::normalize_post_id( $doctor_id ), 'doctor', 'doctor_specialty', $args );
	}

	/**
	 * Get Service Category terms for a Service.
	 *
	 * @param int                  $service_id Service post ID.
	 * @param array<string, mixed> $args      Optional term query arguments.
	 * @return \WP_Term[] Service Category terms, or an empty array.
	 */
	public static function get_service_categories( $service_id, $args = array() ) {
		return self::get_terms( self::normalize_post_id( $service_id ), 'service', 'service_category', $args );
	}

	/**
	 * Get terms for a valid plugin post type, normalizing errors to an array.
	 *
	 * @param int                  $post_id  Post ID.
	 * @param string               $post_type Expected post type.
	 * @param string               $taxonomy Taxonomy slug.
	 * @param array<string, mixed> $args     Optional term query arguments.
	 * @return \WP_Term[] Terms, or an empty array.
	 */
	private static function get_terms( $post_id, $post_type, $taxonomy, $args ) {
		if ( ! self::is_valid_post_type( $post_id, $post_type ) ) {
			return array();
		}

		$terms = wp_get_post_terms( $post_id, $taxonomy, self::normalize_term_args( $args ) );

		return is_wp_error( $terms ) ? array() : $terms;
	}

	/**
	 * Keep taxonomy results as WP_Term objects while allowing stable ordering.
	 *
	 * @param mixed $args Raw optional arguments.
	 * @return array<string, string> Supported term query arguments.
	 */
	private static function normalize_term_args( $args ) {
		if ( ! is_array( $args ) ) {
			return array();
		}

		$allowed_args = array();

		if ( isset( $args['orderby'] ) && is_string( $args['orderby'] ) ) {
			$orderby = sanitize_key( $args['orderby'] );

			if ( in_array( $orderby, self::TERM_ORDERBY, true ) ) {
				$allowed_args['orderby'] = $orderby;
			}
		}

		if ( isset( $args['order'] ) && is_string( $args['order'] ) ) {
			$order = strtoupper( sanitize_key( $args['order'] ) );

			if ( in_array( $order, array( 'ASC', 'DESC' ), true ) ) {
				$allowed_args['order'] = $order;
			}
		}

		return $allowed_args;
	}

	/**
	 * Determine whether a post ID belongs to the expected non-trashed post type.
	 *
	 * @param int    $post_id  Post ID.
	 * @param string $post_type Expected post type.
	 * @return bool Whether the post is valid for public data access.
	 */
	private static function is_valid_post_type( $post_id, $post_type ) {
		$post = $post_id ? get_post( $post_id ) : null;
		return $post instanceof \WP_Post && $post_type === $post->post_type && Relations::is_public_post( $post );
	}

	/**
	 * Normalize a scalar post ID without notices for malformed public input.
	 *
	 * @param mixed $post_id Potential post ID.
	 * @return int Post ID, or zero when invalid.
	 */
	private static function normalize_post_id( $post_id ) {
		return Relations::normalize_post_id( $post_id );
	}
}
