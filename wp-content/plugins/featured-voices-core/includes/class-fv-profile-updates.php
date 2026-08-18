<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Handles the Update Profile workflow: a change-request form against an
 * existing published Person, never a direct edit to the live record.
 */
class FV_Profile_Updates {

	const FIELDS = array(
		'profile_url', 'full_name', 'email', 'what_to_update', 'new_position', 'new_company',
		'updated_experience', 'updated_social', 'evidence_url', 'notes',
	);

	public function __construct() {}

	public function create_from_request( array $raw, array $files ) {
		$data = FV_Security::sanitize_form_array( $raw );

		if ( empty( $data['profile_url'] ) ) {
			return fv_rest_error( 'fv_missing_profile_url', __( 'Please provide the existing Featured Voices profile URL.', 'featured-voices-core' ) );
		}
		if ( empty( $data['email'] ) || ! is_email( $data['email'] ) ) {
			return fv_rest_error( 'fv_invalid_email', __( 'Please provide a valid email address.', 'featured-voices-core' ) );
		}

		$person_id = $this->resolve_person_from_url( $data['profile_url'] );

		$proposed = array();
		foreach ( self::FIELDS as $field ) {
			$proposed[ $field ] = $data[ $field ] ?? '';
		}
		if ( ! empty( $data['evidence_url'] ) ) {
			$proposed['evidence_url'] = FV_Security::sanitize_url_field( $data['evidence_url'] );
		}

		$new_portrait_id = null;
		if ( ! empty( $files['new_portrait'] ) && ! empty( $files['new_portrait']['tmp_name'] ) ) {
			$result = FV_Uploads::handle_public_upload( $files['new_portrait'], 'new_portrait' );
			if ( is_wp_error( $result ) ) {
				return $result;
			}
			$new_portrait_id = $result['attachment_id'];
		}

		$reference = fv_generate_reference( 'FVU' );

		$title = $person_id ? sprintf( 'Update request: %s (%s)', get_the_title( $person_id ), $reference ) : sprintf( 'Update request: unresolved profile (%s)', $reference );

		$update_id = wp_insert_post(
			array(
				'post_type'   => 'fv_profile_update',
				'post_status' => 'private',
				'post_title'  => $title,
			),
			true
		);

		if ( is_wp_error( $update_id ) ) {
			return $update_id;
		}

		fv_update_json_meta( $update_id, 'fv_proposed_changes', $proposed );
		update_post_meta( $update_id, 'fv_person_id', $person_id ? $person_id : 0 );
		update_post_meta( $update_id, 'fv_reference', $reference );
		update_post_meta( $update_id, 'fv_status', $person_id ? 'new' : 'needs_review' );
		if ( $new_portrait_id ) {
			update_post_meta( $update_id, 'fv_new_portrait_id', $new_portrait_id );
		}
		update_post_meta( $update_id, 'fv_submitted_at', current_time( 'mysql' ) );

		// AI comparison: diff proposed vs existing profile, flag evidence gaps.
		$engine = new FV_AI_Engine();
		$diff   = $person_id ? $engine->diff_profile_update( $person_id, $proposed ) : array();
		fv_update_json_meta( $update_id, 'fv_diff', $diff );
		update_post_meta( $update_id, 'fv_status', 'needs_review' );

		FV_Audit::log( 'profile_update_requested', 'profile_update', $update_id, null, array( 'person_id' => $person_id, 'reference' => $reference ) );

		return array( 'update_id' => $update_id, 'reference' => $reference, 'matched_profile' => (bool) $person_id );
	}

	/**
	 * Resolve a Person post ID from a submitted profile URL such as
	 * https://site.tld/people/farhan-ali or a bare slug.
	 */
	private function resolve_person_from_url( $url ) {
		$url  = trim( $url );
		$path = wp_parse_url( $url, PHP_URL_PATH );
		$path = $path ? $path : $url;
		$segments = array_values( array_filter( explode( '/', $path ) ) );
		$slug = end( $segments );
		$slug = sanitize_title( $slug );

		if ( ! $slug ) {
			return 0;
		}

		$post = get_page_by_path( $slug, OBJECT, 'fv_person' );
		return $post ? $post->ID : 0;
	}

	/**
	 * Apply an approved Profile Update Request onto the live Person record,
	 * preserving version history via WordPress post revisions.
	 */
	public function apply_update( $update_id ) {
		$person_id = (int) get_post_meta( $update_id, 'fv_person_id', true );
		if ( ! $person_id ) {
			return fv_rest_error( 'fv_no_person', __( 'This update request is not linked to an existing profile.', 'featured-voices-core' ) );
		}

		$proposed  = fv_json_meta( $update_id, 'fv_proposed_changes', array() );
		$old_state = array(
			'fv_position'          => get_post_meta( $person_id, 'fv_position', true ),
			'fv_experience_label'  => get_post_meta( $person_id, 'fv_experience_label', true ),
			'fv_linkedin'          => get_post_meta( $person_id, 'fv_linkedin', true ),
		);

		// Force a revision snapshot before mutating.
		wp_save_post_revision( $person_id );

		if ( ! empty( $proposed['new_position'] ) ) {
			update_post_meta( $person_id, 'fv_position', sanitize_text_field( $proposed['new_position'] ) );
		}
		if ( ! empty( $proposed['updated_experience'] ) ) {
			update_post_meta( $person_id, 'fv_experience_label', sanitize_text_field( $proposed['updated_experience'] ) );
		}
		if ( ! empty( $proposed['updated_social'] ) ) {
			update_post_meta( $person_id, 'fv_linkedin', sanitize_text_field( $proposed['updated_social'] ) );
		}

		$new_portrait_id = get_post_meta( $update_id, 'fv_new_portrait_id', true );
		if ( $new_portrait_id ) {
			set_post_thumbnail( $person_id, $new_portrait_id );
		}

		update_post_meta( $update_id, 'fv_status', 'approved' );

		FV_Audit::log( 'profile_update_applied', 'person', $person_id, $old_state, $proposed );

		return array( 'person_id' => $person_id );
	}
}
