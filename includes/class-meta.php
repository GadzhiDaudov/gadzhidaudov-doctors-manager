<?php
/**
 * Native metadata registration and helpers.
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
 * Defines native metadata schemas and shared persistence helpers.
 */
final class Meta {
	/**
	 * Register all plugin metadata with WordPress.
	 *
	 * @return void
	 */
	public static function register() {
		self::register_fields( 'doctor', self::get_fields( 'doctor' ) );
		self::register_fields( 'service', self::get_fields( 'service' ) );

		add_filter( 'is_protected_meta', array( __CLASS__, 'protect_editor_meta' ), 10, 3 );
		add_filter( 'rest_prepare_doctor', array( __CLASS__, 'prepare_rest_meta' ), 10, 3 );
		add_filter( 'rest_prepare_service', array( __CLASS__, 'prepare_rest_meta' ), 10, 3 );
		add_filter( 'rest_pre_insert_service', array( __CLASS__, 'validate_rest_relationship' ), 10, 2 );
	}

	/**
	 * Get a post type's supported metadata definitions.
	 *
	 * @param string $post_type Post type slug.
	 * @return array<string, array<string, mixed>>
	 */
	public static function get_fields( $post_type ) {
		$fields = array(
			'doctor'  => array(
				'dgdr_doctor_position'        => array(
					'type'              => 'string',
					'sanitize_callback' => 'sanitize_text_field',
				),
				'dgdr_doctor_experience'      => array(
					'type'              => 'string',
					'sanitize_callback' => 'sanitize_text_field',
				),
				'dgdr_doctor_is_featured'     => array(
					'type'              => 'boolean',
					'default'           => false,
					'sanitize_callback' => array( __CLASS__, 'sanitize_boolean' ),
				),
				'dgdr_doctor_education'       => array(
					'type'              => 'string',
					'sanitize_callback' => 'sanitize_textarea_field',
				),
				'dgdr_doctor_career'          => array(
					'type'              => 'string',
					'sanitize_callback' => 'sanitize_textarea_field',
				),
				'dgdr_doctor_specializations' => array(
					'type'              => 'string',
					'sanitize_callback' => 'sanitize_textarea_field',
				),
				'dgdr_doctor_certificates'    => array(
					'type'              => 'string',
					'sanitize_callback' => 'sanitize_textarea_field',
				),
			),
			'service' => array(
				'dgdr_service_related_doctors' => array(
					'type'              => 'array',
					'default'           => array(),
					'sanitize_callback' => array( Relations::class, 'normalize_doctor_ids' ),
					'rest_schema'       => array(
						'type'  => 'array',
						'items' => array(
							'type'    => 'integer',
							'minimum' => 1,
						),
					),
				),
				'dgdr_service_duration'      => array(
					'type'              => 'string',
					'sanitize_callback' => 'sanitize_text_field',
				),
				'dgdr_service_price_note'    => array(
					'type'              => 'string',
					'sanitize_callback' => 'sanitize_text_field',
				),
				'dgdr_service_key_facts'     => array(
					'type'              => 'string',
					'sanitize_callback' => 'sanitize_textarea_field',
				),
				'dgdr_service_benefits'      => array(
					'type'              => 'string',
					'sanitize_callback' => 'sanitize_textarea_field',
				),
				'dgdr_service_process_steps' => array(
					'type'              => 'string',
					'sanitize_callback' => 'sanitize_textarea_field',
				),
				'dgdr_service_faq'           => array(
					'type'              => 'string',
					'sanitize_callback' => 'sanitize_textarea_field',
				),
			),
		);

		return isset( $fields[ $post_type ] ) ? $fields[ $post_type ] : array();
	}

	/**
	 * Get a metadata value for an editor field.
	 *
	 * @param int    $post_id Post ID.
	 * @param string $meta_key Metadata key.
	 * @return mixed
	 */
	public static function get_value( $post_id, $meta_key ) {
		$value = get_post_meta( $post_id, $meta_key, true );
		return is_scalar( $value ) ? $value : '';
	}

	/**
	 * Save an optional string value, deleting empty values.
	 *
	 * @param int    $post_id Post ID.
	 * @param string $meta_key Metadata key.
	 * @param mixed  $value Raw submitted value.
	 * @return void
	 */
	public static function save_optional_string( $post_id, $meta_key, $value ) {
		$field = self::get_definition( $meta_key );

		if ( empty( $field ) || 'string' !== $field['type'] || ! is_string( $value ) ) {
			return;
		}

		$sanitized_value = call_user_func( $field['sanitize_callback'], $value );

		if ( '' === $sanitized_value ) {
			delete_post_meta( $post_id, $meta_key );
			return;
		}

		update_post_meta( $post_id, $meta_key, wp_slash( $sanitized_value ) );
	}

	/**
	 * Save a boolean value, deleting false values.
	 *
	 * A missing featured flag is publicly equivalent to false.
	 *
	 * @param int    $post_id Post ID.
	 * @param string $meta_key Metadata key.
	 * @param bool   $value Boolean value.
	 * @return void
	 */
	public static function save_boolean( $post_id, $meta_key, $value ) {
		$field = self::get_definition( $meta_key );

		if ( empty( $field ) || 'boolean' !== $field['type'] ) {
			return;
		}

		if ( $value ) {
			update_post_meta( $post_id, $meta_key, true );
			return;
		}

		delete_post_meta( $post_id, $meta_key );
	}

	/**
	 * Determine whether a boolean value is true.
	 *
	 * @param mixed $value Metadata value.
	 * @return bool
	 */
	public static function is_true( $value ) {
		return true === $value || '1' === $value || 1 === $value;
	}

	/**
	 * Sanitize a boolean metadata value.
	 *
	 * @param mixed $value Raw metadata value.
	 * @return bool
	 */
	public static function sanitize_boolean( $value ) {
		return self::is_true( $value );
	}

	/**
	 * Authorize metadata changes for users who can edit the post.
	 *
	 * @param bool   $allowed Whether editing is allowed.
	 * @param string $meta_key Metadata key.
	 * @param int    $post_id Post ID.
	 * @param int    $user_id User checked by map_meta_cap.
	 * @return bool
	 */
	public static function authorize_edit( $allowed, $meta_key, $post_id, $user_id ) {
		return isset( self::get_fields( get_post_type( $post_id ) )[ $meta_key ] ) && user_can( $user_id, 'edit_post', $post_id );
	}

	/**
	 * Route writes through the dedicated forms and native REST schema.
	 */
	public static function protect_editor_meta( $protected, $meta_key, $meta_type ) {
		return $protected || ( 'post' === $meta_type && ! empty( self::get_definition( $meta_key ) ) );
	}

	public static function prepare_rest_meta( $response, $post, $request ) {
		$data = $response->get_data();
		if ( ! isset( $data['meta'] ) ) {
			return $response;
		}
		$editable = 'edit' === $request['context'] && current_user_can( 'edit_post', $post->ID );
		foreach ( self::get_fields( $post->post_type ) as $key => $field ) {
			if ( ! array_key_exists( $key, $data['meta'] ) ) {
				continue;
			}
			if ( ! $editable && ! Relations::is_public_post( $post ) ) {
				$data['meta'][ $key ] = $field['default'] ?? '';
			} elseif ( Relations::SERVICE_DOCTORS_META_KEY === $key ) {
				$data['meta'][ $key ] = Relations::visible_doctor_ids( Relations::get_doctor_ids_for_service( $post->ID ), $editable );
			}
		}
		$response->set_data( $data );
		return $response;
	}

	public static function validate_rest_relationship( $prepared_post, $request ) {
		$key = Relations::SERVICE_DOCTORS_META_KEY;
		$meta = $request['meta'];
		if ( is_wp_error( $prepared_post ) || ! is_array( $meta ) || ! array_key_exists( $key, $meta ) ) {
			return $prepared_post;
		}

		$ids = Relations::prepare_doctor_ids( $meta[ $key ] ?? array(), $request['id'] );
		if ( is_wp_error( $ids ) ) {
			return $ids;
		}

		if ( null !== $meta[ $key ] || ! empty( $ids ) ) {
			$meta[ $key ] = $ids;
			$request->set_param( 'meta', $meta );
		}
		return $prepared_post;
	}

	/**
	 * Register all fields for one post type.
	 *
	 * @param string                             $post_type Post type slug.
	 * @param array<string, array<string, mixed>> $fields Metadata definitions.
	 * @return void
	 */
	private static function register_fields( $post_type, $fields ) {
		foreach ( $fields as $meta_key => $field ) {
			$rest_schema = array(
				'type' => $field['type'],
			);

			if ( isset( $field['rest_schema'] ) ) {
				$rest_schema = $field['rest_schema'];
			}

			$args = array(
				'type'          => $field['type'],
				'single'        => true,
				'show_in_rest'  => array(
					'schema' => $rest_schema,
				),
				'auth_callback' => array( __CLASS__, 'authorize_edit' ),
			);

			if ( isset( $field['sanitize_callback'] ) ) {
				$args['sanitize_callback'] = $field['sanitize_callback'];
			}

			if ( array_key_exists( 'default', $field ) ) {
				$args['default'] = $field['default'];
			}

			register_post_meta( $post_type, $meta_key, $args );
		}
	}

	/**
	 * Get the definition for one approved metadata key.
	 *
	 * @param string $meta_key Metadata key.
	 * @return array<string, mixed>
	 */
	private static function get_definition( $meta_key ) {
		foreach ( array( 'doctor', 'service' ) as $post_type ) {
			$fields = self::get_fields( $post_type );

			if ( isset( $fields[ $meta_key ] ) ) {
				return $fields[ $meta_key ];
			}
		}

		return array();
	}
}
