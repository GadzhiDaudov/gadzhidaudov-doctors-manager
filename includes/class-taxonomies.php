<?php
/**
 * Taxonomy registration.
 *
 * @package DGDoctors
 */

namespace DGDoctors;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers plugin taxonomies.
 */
final class Taxonomies {
	/**
	 * Register Doctor Specialty and Service Category taxonomies.
	 *
	 * @return void
	 */
	public static function register() {
		if ( ! taxonomy_exists( 'doctor_specialty' ) ) {
			register_taxonomy(
				'doctor_specialty',
				array( 'doctor' ),
				array(
					'labels'            => self::get_doctor_specialty_labels(),
					'hierarchical'      => true,
					'public'            => true,
					'show_ui'           => true,
					'show_admin_column' => true,
					'show_in_rest'      => true,
					'rewrite'           => array( 'slug' => 'doctor-specialty' ),
				)
			);
		}

		if ( ! taxonomy_exists( 'service_category' ) ) {
			register_taxonomy(
				'service_category',
				array( 'service' ),
				array(
					'labels'            => self::get_service_category_labels(),
					'hierarchical'      => true,
					'public'            => true,
					'show_ui'           => true,
					'show_admin_column' => true,
					'show_in_rest'      => true,
					'rewrite'           => array( 'slug' => 'service-category' ),
				)
			);
		}
	}

	/**
	 * Get Doctor Specialty taxonomy labels.
	 *
	 * @return array<string, string>
	 */
	private static function get_doctor_specialty_labels() {
		return array(
			'name'              => __( 'Doctor Specialties', 'gadzhidaudov-doctors-manager' ),
			'singular_name'     => __( 'Doctor Specialty', 'gadzhidaudov-doctors-manager' ),
			'search_items'      => __( 'Search Doctor Specialties', 'gadzhidaudov-doctors-manager' ),
			'all_items'         => __( 'All Doctor Specialties', 'gadzhidaudov-doctors-manager' ),
			'parent_item'       => __( 'Parent Doctor Specialty', 'gadzhidaudov-doctors-manager' ),
			'parent_item_colon' => __( 'Parent Doctor Specialty:', 'gadzhidaudov-doctors-manager' ),
			'edit_item'         => __( 'Edit Doctor Specialty', 'gadzhidaudov-doctors-manager' ),
			'update_item'       => __( 'Update Doctor Specialty', 'gadzhidaudov-doctors-manager' ),
			'add_new_item'      => __( 'Add New Doctor Specialty', 'gadzhidaudov-doctors-manager' ),
			'new_item_name'     => __( 'New Doctor Specialty Name', 'gadzhidaudov-doctors-manager' ),
			'menu_name'         => __( 'Doctor Specialties', 'gadzhidaudov-doctors-manager' ),
		);
	}

	/**
	 * Get Service Category taxonomy labels.
	 *
	 * @return array<string, string>
	 */
	private static function get_service_category_labels() {
		return array(
			'name'              => __( 'Service Categories', 'gadzhidaudov-doctors-manager' ),
			'singular_name'     => __( 'Service Category', 'gadzhidaudov-doctors-manager' ),
			'search_items'      => __( 'Search Service Categories', 'gadzhidaudov-doctors-manager' ),
			'all_items'         => __( 'All Service Categories', 'gadzhidaudov-doctors-manager' ),
			'parent_item'       => __( 'Parent Service Category', 'gadzhidaudov-doctors-manager' ),
			'parent_item_colon' => __( 'Parent Service Category:', 'gadzhidaudov-doctors-manager' ),
			'edit_item'         => __( 'Edit Service Category', 'gadzhidaudov-doctors-manager' ),
			'update_item'       => __( 'Update Service Category', 'gadzhidaudov-doctors-manager' ),
			'add_new_item'      => __( 'Add New Service Category', 'gadzhidaudov-doctors-manager' ),
			'new_item_name'     => __( 'New Service Category Name', 'gadzhidaudov-doctors-manager' ),
			'menu_name'         => __( 'Service Categories', 'gadzhidaudov-doctors-manager' ),
		);
	}
}
