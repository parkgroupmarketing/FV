<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Handles validated media uploads coming from the public Get Featured and
 * Update Profile forms: file type/MIME/size/dimension checks and safe
 * renaming, then hands off to the WordPress media library.
 */
class FV_Uploads {

	const MAX_BYTES        = 8 * 1024 * 1024; // 8MB
	const ALLOWED_MIME     = array( 'image/jpeg', 'image/png', 'image/webp' );
	const MIN_DIMENSION_PX = 200;

	public function __construct() {
		// Hook point for future thumbnail/webp pipeline; kept explicit for clarity.
	}

	/**
	 * Validates and imports a single $_FILES entry into the media library.
	 *
	 * @return array|WP_Error Attachment data on success.
	 */
	public static function handle_public_upload( array $file, $field_label = 'file' ) {
		if ( empty( $file['tmp_name'] ) || ! is_uploaded_file( $file['tmp_name'] ) ) {
			return fv_rest_error( 'fv_upload_missing', sprintf( __( '%s was not received correctly.', 'featured-voices-core' ), $field_label ) );
		}

		if ( ! empty( $file['error'] ) && UPLOAD_ERR_OK !== $file['error'] ) {
			return fv_rest_error( 'fv_upload_error', sprintf( __( '%s upload failed.', 'featured-voices-core' ), $field_label ) );
		}

		if ( $file['size'] > self::MAX_BYTES ) {
			return fv_rest_error( 'fv_upload_too_large', sprintf( __( '%s exceeds the 8MB upload limit.', 'featured-voices-core' ), $field_label ) );
		}

		$filetype = wp_check_filetype_and_ext( $file['tmp_name'], $file['name'] );
		if ( empty( $filetype['type'] ) || ! in_array( $filetype['type'], self::ALLOWED_MIME, true ) ) {
			return fv_rest_error( 'fv_upload_bad_type', sprintf( __( '%s must be a JPEG, PNG or WebP image.', 'featured-voices-core' ), $field_label ) );
		}

		$image_size = @getimagesize( $file['tmp_name'] );
		if ( ! $image_size || $image_size[0] < self::MIN_DIMENSION_PX || $image_size[1] < self::MIN_DIMENSION_PX ) {
			return fv_rest_error( 'fv_upload_too_small', sprintf( __( '%s must be at least %dx%d pixels.', 'featured-voices-core' ), $field_label, self::MIN_DIMENSION_PX, self::MIN_DIMENSION_PX ) );
		}

		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';

		// Safe rename: strip original name, keep a slugified extension only.
		$ext             = strtolower( pathinfo( $file['name'], PATHINFO_EXTENSION ) );
		$safe_ext        = in_array( $ext, array( 'jpg', 'jpeg', 'png', 'webp' ), true ) ? $ext : 'jpg';
		$file['name']    = 'fv-upload-' . wp_generate_password( 12, false, false ) . '.' . $safe_ext;

		$overrides = array( 'test_form' => false );
		$attachment_id = media_handle_sideload( $file, 0 );

		if ( is_wp_error( $attachment_id ) ) {
			return fv_rest_error( 'fv_upload_failed', $attachment_id->get_error_message() );
		}

		return array(
			'attachment_id' => $attachment_id,
			'url'           => wp_get_attachment_url( $attachment_id ),
		);
	}
}
