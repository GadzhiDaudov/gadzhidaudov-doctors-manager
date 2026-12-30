<?php
/**
 * Service editor metadata fields.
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
 * Registers and saves Service editor metadata fields.
 */
final class Service_Meta_Box {
	/**
	 * Nonce action.
	 *
	 * @var string
	 */
	const NONCE_ACTION = 'dgdr_save_service_details';

	/**
	 * Nonce input name.
	 *
	 * @var string
	 */
	const NONCE_NAME = 'dgdr_service_details_nonce';

	/**
	 * Register editor hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'add_meta_boxes_service', array( __CLASS__, 'add_meta_box' ) );
		add_action( 'save_post_service', array( __CLASS__, 'save' ), 10, 3 );
	}

	/**
	 * Add the Service Details meta box.
	 *
	 * @return void
	 */
	public static function add_meta_box() {
		add_meta_box(
			'dgdr_service_details',
			__( 'Service Details', 'gadzhidaudov-doctors-manager' ),
			array( __CLASS__, 'render' ),
			'service',
			'normal',
			'high'
		);
	}

	/**
	 * Render the Service Details meta box.
	 *
	 * @param \WP_Post $post Current post.
	 * @return void
	 */
	public static function render( $post ) {
		wp_nonce_field( self::NONCE_ACTION . '_' . $post->ID, self::NONCE_NAME );
		?>
		<h3><?php esc_html_e( 'Basic Details', 'gadzhidaudov-doctors-manager' ); ?></h3>
		<p>
			<label for="dgdr_service_duration"><strong><?php esc_html_e( 'Duration', 'gadzhidaudov-doctors-manager' ); ?></strong></label><br>
			<input class="widefat" type="text" id="dgdr_service_duration" name="dgdr_service_duration" value="<?php echo esc_attr( Meta::get_value( $post->ID, 'dgdr_service_duration' ) ); ?>">
		</p>
		<p>
			<label for="dgdr_service_price_note"><strong><?php esc_html_e( 'Price Note', 'gadzhidaudov-doctors-manager' ); ?></strong></label><br>
			<input class="widefat" type="text" id="dgdr_service_price_note" name="dgdr_service_price_note" value="<?php echo esc_attr( Meta::get_value( $post->ID, 'dgdr_service_price_note' ) ); ?>">
		</p>

		<h3><?php esc_html_e( 'Structured Content', 'gadzhidaudov-doctors-manager' ); ?></h3>
		<?php self::render_textarea( $post->ID, 'dgdr_service_key_facts', __( 'Key Facts', 'gadzhidaudov-doctors-manager' ) ); ?>
		<?php self::render_textarea( $post->ID, 'dgdr_service_benefits', __( 'Benefits', 'gadzhidaudov-doctors-manager' ) ); ?>
		<?php self::render_textarea( $post->ID, 'dgdr_service_process_steps', __( 'Process Steps', 'gadzhidaudov-doctors-manager' ) ); ?>
		<?php self::render_textarea( $post->ID, 'dgdr_service_faq', __( 'FAQ', 'gadzhidaudov-doctors-manager' ) ); ?>

		<h3><?php esc_html_e( 'Related Doctors', 'gadzhidaudov-doctors-manager' ); ?></h3>
		<?php self::render_related_doctors( $post->ID ); ?>
		<?php
	}

	/**
	 * Save Service Details metadata.
	 *
	 * @param int      $post_id Post ID.
	 * @param \WP_Post $post Post object.
	 * @param bool     $update Whether this is an update.
	 * @return void
	 */
	public static function save( $post_id, $post, $update ) {
		if ( ! isset( $_POST[ self::NONCE_NAME ] ) || ! is_string( $_POST[ self::NONCE_NAME ] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST[ self::NONCE_NAME ] ) ), self::NONCE_ACTION . '_' . $post_id ) ) {
			return;
		}

		if ( wp_is_post_autosave( $post_id ) || wp_is_post_revision( $post_id ) || 'service' !== get_post_type( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		$fields = Meta::get_fields( 'service' );
		foreach ( $fields as $key => $field ) {
			if ( isset( $_POST[ $key ] ) && 'string' === $field['type'] && ! is_string( $_POST[ $key ] ) ) {
				Admin::reject_invalid_fields();
				return;
			}
		}

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- The relationship validator rejects malformed, inaccessible, or foreign IDs.
		$related_doctors = Relations::prepare_doctor_ids( wp_unslash( $_POST[ Relations::SERVICE_DOCTORS_META_KEY ] ?? array() ), $post_id, true );
		if ( is_wp_error( $related_doctors ) ) {
			Admin::reject_invalid_fields();
			return;
		}

		foreach ( $fields as $key => $field ) {
			if ( 'string' === $field['type'] && isset( $_POST[ $key ] ) ) {
				// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- This method applies the registered field sanitizer before writing.
				Meta::save_optional_string( $post_id, $key, wp_unslash( $_POST[ $key ] ) );
			}
		}

		if ( empty( $related_doctors ) ) {
			delete_post_meta( $post_id, Relations::SERVICE_DOCTORS_META_KEY );
		} else {
			update_post_meta( $post_id, Relations::SERVICE_DOCTORS_META_KEY, $related_doctors );
		}
	}

	/**
	 * Render the Service-to-Doctor relationship selector.
	 *
	 * @param int $post_id Service post ID.
	 * @return void
	 */
	private static function render_related_doctors( $post_id ) {
		$selected_doctor_ids = Relations::get_doctor_ids_for_service( $post_id );
		$doctors             = Relations::get_doctors_for_service_editor();
		?>
		<label for="dgdr_service_related_doctors"><?php esc_html_e( 'Select the doctors associated with this service.', 'gadzhidaudov-doctors-manager' ); ?></label>
		<select class="widefat" id="dgdr_service_related_doctors" name="dgdr_service_related_doctors[]" multiple size="8">
			<?php foreach ( $doctors as $doctor ) : ?>
				<option value="<?php echo esc_attr( $doctor->ID ); ?>" <?php selected( in_array( $doctor->ID, $selected_doctor_ids, true ) ); ?>><?php echo esc_html( get_the_title( $doctor ) ); ?></option>
			<?php endforeach; ?>
		</select>
		<?php
	}

	/**
	 * Render one multiline field.
	 *
	 * @param int    $post_id Post ID.
	 * @param string $meta_key Metadata key.
	 * @param string $label Field label.
	 * @return void
	 */
	private static function render_textarea( $post_id, $meta_key, $label ) {
		?>
		<p>
			<label for="<?php echo esc_attr( $meta_key ); ?>"><strong><?php echo esc_html( $label ); ?></strong></label><br>
			<textarea class="widefat" rows="5" id="<?php echo esc_attr( $meta_key ); ?>" name="<?php echo esc_attr( $meta_key ); ?>"><?php echo esc_textarea( Meta::get_value( $post_id, $meta_key ) ); ?></textarea>
			<span class="description"><?php esc_html_e( 'Enter one item per line.', 'gadzhidaudov-doctors-manager' ); ?></span>
		</p>
		<?php
	}
}
