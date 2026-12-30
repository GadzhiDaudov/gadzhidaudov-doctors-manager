<?php
/**
 * Post type registration.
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
 * Registers plugin post types.
 */
final class Post_Types {
	/**
	 * Register Doctor and Service post types.
	 *
	 * @return void
	 */
	public static function register() {
		if ( ! post_type_exists( 'doctor' ) ) {
			register_post_type(
				'doctor',
				array(
					'labels'             => self::get_doctor_labels(),
					'public'             => true,
					'publicly_queryable' => true,
					'show_ui'            => true,
					'show_in_menu'       => true,
					'show_in_rest'       => true,
					'capability_type'    => 'post',
					'map_meta_cap'       => true,
					'has_archive'        => true,
					'rewrite'            => array( 'slug' => 'doctors' ),
					'supports'           => array( 'title', 'editor', 'excerpt', 'thumbnail', 'page-attributes', 'custom-fields' ),
					'menu_icon'          => 'dashicons-businessperson',
					'menu_position'      => 21,
				)
			);
		}

		if ( ! post_type_exists( 'service' ) ) {
			register_post_type(
				'service',
				array(
					'labels'             => self::get_service_labels(),
					'public'             => true,
					'publicly_queryable' => true,
					'show_ui'            => true,
					'show_in_menu'       => true,
					'show_in_rest'       => true,
					'capability_type'    => 'post',
					'map_meta_cap'       => true,
					'has_archive'        => true,
					'rewrite'            => array( 'slug' => 'services' ),
					'supports'           => array( 'title', 'editor', 'excerpt', 'thumbnail', 'page-attributes', 'custom-fields' ),
					'menu_icon'          => 'dashicons-admin-tools',
					'menu_position'      => 22,
				)
			);
		}
	}

	/**
	 * Get Doctor post type labels.
	 *
	 * @return array<string, string>
	 */
	private static function get_doctor_labels() {
		return array(
			'name'                  => __( 'Doctors', 'gadzhidaudov-doctors-manager' ),
			'singular_name'         => __( 'Doctor', 'gadzhidaudov-doctors-manager' ),
			'menu_name'             => __( 'Doctors', 'gadzhidaudov-doctors-manager' ),
			'name_admin_bar'        => __( 'Doctor', 'gadzhidaudov-doctors-manager' ),
			'add_new'               => __( 'Add New Doctor', 'gadzhidaudov-doctors-manager' ),
			'add_new_item'          => __( 'Add New Doctor', 'gadzhidaudov-doctors-manager' ),
			'new_item'              => __( 'New Doctor', 'gadzhidaudov-doctors-manager' ),
			'edit_item'             => __( 'Edit Doctor', 'gadzhidaudov-doctors-manager' ),
			'view_item'             => __( 'View Doctor', 'gadzhidaudov-doctors-manager' ),
			'view_items'            => __( 'View Doctors', 'gadzhidaudov-doctors-manager' ),
			'search_items'          => __( 'Search Doctors', 'gadzhidaudov-doctors-manager' ),
			'not_found'             => __( 'No doctors found', 'gadzhidaudov-doctors-manager' ),
			'not_found_in_trash'    => __( 'No doctors found in Trash', 'gadzhidaudov-doctors-manager' ),
			'all_items'             => __( 'All Doctors', 'gadzhidaudov-doctors-manager' ),
			'archives'              => __( 'Doctor Archives', 'gadzhidaudov-doctors-manager' ),
			'attributes'            => __( 'Doctor Attributes', 'gadzhidaudov-doctors-manager' ),
			'featured_image'        => __( 'Featured Image', 'gadzhidaudov-doctors-manager' ),
			'set_featured_image'    => __( 'Set featured image', 'gadzhidaudov-doctors-manager' ),
			'remove_featured_image' => __( 'Remove featured image', 'gadzhidaudov-doctors-manager' ),
			'use_featured_image'    => __( 'Use as featured image', 'gadzhidaudov-doctors-manager' ),
			'filter_items_list'     => __( 'Filter doctors list', 'gadzhidaudov-doctors-manager' ),
			'items_list_navigation' => __( 'Doctors list navigation', 'gadzhidaudov-doctors-manager' ),
			'items_list'            => __( 'Doctors list', 'gadzhidaudov-doctors-manager' ),
		);
	}

	/**
	 * Get Service post type labels.
	 *
	 * @return array<string, string>
	 */
	private static function get_service_labels() {
		return array(
			'name'                  => __( 'Services', 'gadzhidaudov-doctors-manager' ),
			'singular_name'         => __( 'Service', 'gadzhidaudov-doctors-manager' ),
			'menu_name'             => __( 'Services', 'gadzhidaudov-doctors-manager' ),
			'name_admin_bar'        => __( 'Service', 'gadzhidaudov-doctors-manager' ),
			'add_new'               => __( 'Add New Service', 'gadzhidaudov-doctors-manager' ),
			'add_new_item'          => __( 'Add New Service', 'gadzhidaudov-doctors-manager' ),
			'new_item'              => __( 'New Service', 'gadzhidaudov-doctors-manager' ),
			'edit_item'             => __( 'Edit Service', 'gadzhidaudov-doctors-manager' ),
			'view_item'             => __( 'View Service', 'gadzhidaudov-doctors-manager' ),
			'view_items'            => __( 'View Services', 'gadzhidaudov-doctors-manager' ),
			'search_items'          => __( 'Search Services', 'gadzhidaudov-doctors-manager' ),
			'not_found'             => __( 'No services found', 'gadzhidaudov-doctors-manager' ),
			'not_found_in_trash'    => __( 'No services found in Trash', 'gadzhidaudov-doctors-manager' ),
			'all_items'             => __( 'All Services', 'gadzhidaudov-doctors-manager' ),
			'archives'              => __( 'Service Archives', 'gadzhidaudov-doctors-manager' ),
			'attributes'            => __( 'Service Attributes', 'gadzhidaudov-doctors-manager' ),
			'featured_image'        => __( 'Featured Image', 'gadzhidaudov-doctors-manager' ),
			'set_featured_image'    => __( 'Set featured image', 'gadzhidaudov-doctors-manager' ),
			'remove_featured_image' => __( 'Remove featured image', 'gadzhidaudov-doctors-manager' ),
			'use_featured_image'    => __( 'Use as featured image', 'gadzhidaudov-doctors-manager' ),
			'filter_items_list'     => __( 'Filter services list', 'gadzhidaudov-doctors-manager' ),
			'items_list_navigation' => __( 'Services list navigation', 'gadzhidaudov-doctors-manager' ),
			'items_list'            => __( 'Services list', 'gadzhidaudov-doctors-manager' ),
		);
	}
}
