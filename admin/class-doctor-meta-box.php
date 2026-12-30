<?php
/**
 * Doctor editor metadata fields.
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
 * Registers and saves Doctor editor metadata fields.
 */
final class Doctor_Meta_Box {
	/**
	 * Nonce action.
	 *
	 * @var string
	 */
	const NONCE_ACTION = 'dgdr_save_doctor_details';

	/**
	 * Nonce input name.
	 *
	 * @var string
	 */
	const NONCE_NAME = 'dgdr_doctor_details_nonce';

	/**
	 * Register editor hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'add_meta_boxes_doctor', array( __CLASS__, 'add_meta_box' ) );
		add_action( 'save_post_doctor', array( __CLASS__, 'save' ), 10, 3 );
	}

	/**
	 * Add the Doctor Details meta box.
	 *
	 * @return void
	 */
	public static function add_meta_box() {
		add_meta_box(
			'dgdr_doctor_details',
			__( 'Doctor Details', 'gadzhidaudov-doctors-manager' ),
			array( __CLASS__, 'render' ),
			'doctor',
			'normal',
			'high'
		);
	}

	/**
	 * Render the Doctor Details meta box.
	 *
	 * @param \WP_Post $post Current post.
	 * @return void
	 */
	public static function render( $post ) {
		wp_nonce_field( self::NONCE_ACTION . '_' . $post->ID, self::NONCE_NAME );
		?>
		<h3><?php esc_html_e( 'Professional Details', 'gadzhidaudov-doctors-manager' ); ?></h3>
		<p>
			<label for="dgdr_doctor_position"><strong><?php esc_html_e( 'Position', 'gadzhidaudov-doctors-manager' ); ?></strong></label><br>
			<input class="widefat" type="text" id="dgdr_doctor_position" name="dgdr_doctor_position" value="<?php echo esc_attr( Meta::get_value( $post->ID, 'dgdr_doctor_position' ) ); ?>">
		</p>
		<p>
			<label for="dgdr_doctor_experience"><strong><?php esc_html_e( 'Experience', 'gadzhidaudov-doctors-manager' ); ?></strong></label><br>
			<input class="widefat" type="text" id="dgdr_doctor_experience" name="dgdr_doctor_experience" value="<?php echo esc_attr( Meta::get_value( $post->ID, 'dgdr_doctor_experience' ) ); ?>">
		</p>
		<p>
			<label for="dgdr_doctor_is_featured">
				<input type="checkbox" id="dgdr_doctor_is_featured" name="dgdr_doctor_is_featured" value="1" <?php checked( Meta::is_true( Meta::get_value( $post->ID, 'dgdr_doctor_is_featured' ) ) ); ?>>
				<?php esc_html_e( 'Featured Doctor', 'gadzhidaudov-doctors-manager' ); ?>
			</label>
		</p>

		<h3><?php esc_html_e( 'Professional Information', 'gadzhidaudov-doctors-manager' ); ?></h3>
		<?php self::render_textarea( $post->ID, 'dgdr_doctor_education', __( 'Education', 'gadzhidaudov-doctors-manager' ) ); ?>
		<?php self::render_textarea( $post->ID, 'dgdr_doctor_career', __( 'Career', 'gadzhidaudov-doctors-manager' ) ); ?>
		<?php self::render_textarea( $post->ID, 'dgdr_doctor_specializations', __( 'Additional Specializations', 'gadzhidaudov-doctors-manager' ) ); ?>
		<?php self::render_textarea( $post->ID, 'dgdr_doctor_certificates', __( 'Certificates / Credentials', 'gadzhidaudov-doctors-manager' ) ); ?>
		<?php
	}

	/**
	 * Save Doctor Details metadata.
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

		if ( wp_is_post_autosave( $post_id ) || wp_is_post_revision( $post_id ) || 'doctor' !== get_post_type( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		$fields = Meta::get_fields( 'doctor' );
		foreach ( $fields as $key => $field ) {
			if ( isset( $_POST[ $key ] ) && 'string' === $field['type'] && ! is_string( $_POST[ $key ] ) ) {
				Admin::reject_invalid_fields();
				return;
			}
		}

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- The checkbox value must match the strict allowlist below.
		$featured = wp_unslash( $_POST['dgdr_doctor_is_featured'] ?? '0' );
		if ( ! in_array( $featured, array( '0', '1' ), true ) ) {
			Admin::reject_invalid_fields();
			return;
		}

		foreach ( $fields as $key => $field ) {
			if ( 'string' === $field['type'] && isset( $_POST[ $key ] ) ) {
				// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- This method applies the registered field sanitizer before writing.
				Meta::save_optional_string( $post_id, $key, wp_unslash( $_POST[ $key ] ) );
			}
		}

		Meta::save_boolean( $post_id, 'dgdr_doctor_is_featured', '1' === $featured );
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
		</p>
		<?php
	}
}
