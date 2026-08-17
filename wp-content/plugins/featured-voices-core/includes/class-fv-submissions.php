<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Handles the Get Featured multi-step intake: creating Submission records,
 * validating/uploading media, and kicking off AI processing. This class
 * never publishes anything - see FV_Approval for that.
 */
class FV_Submissions {

	const FIELDS = array(
		// Step 1: Identity
		'full_name', 'title', 'company', 'email', 'phone', 'linkedin', 'instagram',
		// Step 2: Journey
		'journey_start', 'background', 'motivation', 'biggest_challenge', 'turning_point',
		// Step 3: Achievements
		'main_achievement', 'measurable_results', 'major_projects', 'milestones', 'best_known_for', 'evidence_url',
		// Step 4: Philosophy
		'biggest_lesson', 'advice_newcomers', 'leadership_philosophy', 'professional_mindset',
		// Step 6: Expertise
		'function', 'market', 'expertise', 'languages', 'geographies', 'specialist_topics',
		// Step 7: Declaration
		'accuracy_confirmed', 'permission_edit', 'permission_publish',
		// Media links (non-file)
		'video_links',
	);

	const REQUIRED_FOR_FINAL_SUBMIT = array( 'full_name', 'title', 'company', 'email', 'accuracy_confirmed', 'permission_edit' );

	public function __construct() {}

	/**
	 * Create a new Draft submission from raw, unsanitized request data
	 * (typically $_POST) plus any uploaded files ($_FILES).
	 *
	 * @return array|WP_Error ['submission_id' => int, 'reference' => string]
	 */
	public function create_from_request( array $raw, array $files, $is_final = true ) {
		$data = FV_Security::sanitize_form_array( $raw );

		if ( $is_final ) {
			foreach ( self::REQUIRED_FOR_FINAL_SUBMIT as $field ) {
				if ( empty( $data[ $field ] ) ) {
					return fv_rest_error( 'fv_missing_field', sprintf( __( 'Missing required field: %s', 'featured-voices-core' ), $field ) );
				}
			}
			if ( ! is_email( $data['email'] ?? '' ) ) {
				return fv_rest_error( 'fv_invalid_email', __( 'Please provide a valid email address.', 'featured-voices-core' ) );
			}
		}

		$answers = array();
		foreach ( self::FIELDS as $field ) {
			$answers[ $field ] = $data[ $field ] ?? '';
		}
		if ( ! empty( $data['evidence_url'] ) ) {
			$answers['evidence_url'] = FV_Security::sanitize_url_field( $data['evidence_url'] );
		}
		if ( ! empty( $data['linkedin'] ) ) {
			$answers['linkedin'] = FV_Security::sanitize_url_field( $data['linkedin'] );
		}

		// Media uploads (Step 5).
		$upload_fields = array(
			'main_portrait'     => 'portrait_attachment_id',
			'team_image'        => 'team_attachment_id',
			'achievement_image' => 'achievement_attachment_id',
		);
		$attachment_ids = array();
		foreach ( $upload_fields as $field_name => $meta_key ) {
			if ( ! empty( $files[ $field_name ] ) && ! empty( $files[ $field_name ]['tmp_name'] ) ) {
				$result = FV_Uploads::handle_public_upload( $files[ $field_name ], $field_name );
				if ( is_wp_error( $result ) ) {
					return $result;
				}
				$attachment_ids[ $meta_key ] = $result['attachment_id'];
				$answers[ $meta_key ]        = $result['attachment_id'];
			}
		}

		// Additional editorial photographs (multiple files).
		$gallery_ids = array();
		if ( ! empty( $files['additional_images'] ) && is_array( $files['additional_images']['tmp_name'] ) ) {
			foreach ( $files['additional_images']['tmp_name'] as $i => $tmp ) {
				if ( empty( $tmp ) ) {
					continue;
				}
				$single_file = array(
					'name'     => $files['additional_images']['name'][ $i ],
					'type'     => $files['additional_images']['type'][ $i ],
					'tmp_name' => $tmp,
					'error'    => $files['additional_images']['error'][ $i ],
					'size'     => $files['additional_images']['size'][ $i ],
				);
				$result = FV_Uploads::handle_public_upload( $single_file, 'additional_images' );
				if ( ! is_wp_error( $result ) ) {
					$gallery_ids[] = $result['attachment_id'];
				}
			}
		}

		$reference = fv_generate_reference( 'FV' );

		$submission_id = wp_insert_post(
			array(
				'post_type'   => 'fv_submission',
				'post_status' => 'private',
				'post_title'  => sprintf( '%s - %s (%s)', $answers['full_name'] ?: __( 'Draft submission', 'featured-voices-core' ), $answers['company'] ?? '', $reference ),
			),
			true
		);

		if ( is_wp_error( $submission_id ) ) {
			return $submission_id;
		}

		fv_update_json_meta( $submission_id, 'fv_answers', $answers );
		fv_update_json_meta( $submission_id, 'fv_gallery_ids', $gallery_ids );
		update_post_meta( $submission_id, 'fv_reference', $reference );
		update_post_meta( $submission_id, 'fv_status', $is_final ? 'new' : 'draft' );
		update_post_meta( $submission_id, 'fv_is_final', $is_final ? 1 : 0 );
		update_post_meta( $submission_id, 'fv_submitted_at', current_time( 'mysql' ) );

		if ( $is_final ) {
			FV_Audit::log( 'submission_created', 'submission', $submission_id, null, array( 'reference' => $reference ) );

			// Kick off AI processing immediately (synchronous for local/dev;
			// swap for wp_schedule_single_event on higher-traffic hosting).
			$engine = new FV_AI_Engine();
			$engine->process_submission( $submission_id );
		}

		return array(
			'submission_id' => $submission_id,
			'reference'     => $reference,
		);
	}

	/**
	 * Autosave a partial draft (before Step 7). Upserts by draft token so the
	 * browser can keep calling this as the user progresses through steps.
	 */
	public function autosave_draft( $draft_token, array $raw ) {
		$draft_token = sanitize_key( $draft_token );
		$existing    = get_posts(
			array(
				'post_type'      => 'fv_submission',
				'post_status'    => 'private',
				'meta_key'       => 'fv_draft_token',
				'meta_value'     => $draft_token,
				'posts_per_page' => 1,
			)
		);

		$data = FV_Security::sanitize_form_array( $raw );
		$answers = array();
		foreach ( self::FIELDS as $field ) {
			$answers[ $field ] = $data[ $field ] ?? '';
		}

		if ( $existing ) {
			$submission_id = $existing[0]->ID;
		} else {
			$submission_id = wp_insert_post(
				array(
					'post_type'   => 'fv_submission',
					'post_status' => 'private',
					'post_title'  => __( 'Draft submission', 'featured-voices-core' ) . ' ' . $draft_token,
				),
				true
			);
			update_post_meta( $submission_id, 'fv_draft_token', $draft_token );
			update_post_meta( $submission_id, 'fv_status', 'draft' );
			update_post_meta( $submission_id, 'fv_is_final', 0 );
		}

		fv_update_json_meta( $submission_id, 'fv_answers', $answers );
		update_post_meta( $submission_id, 'fv_autosaved_at', current_time( 'mysql' ) );

		return array( 'submission_id' => $submission_id, 'saved_at' => current_time( 'mysql' ) );
	}
}
