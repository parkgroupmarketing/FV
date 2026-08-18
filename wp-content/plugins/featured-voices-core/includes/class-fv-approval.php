<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Final Approval workflow. This is the single choke point through which any
 * AI-generated or user-submitted content can become public. Nothing in the
 * rest of the plugin is allowed to set a Person/Article to `publish` status.
 */
class FV_Approval {

	public function __construct() {}

	private function require_capability() {
		if ( ! current_user_can( 'fv_final_approve' ) && ! current_user_can( 'manage_options' ) ) {
			return fv_rest_error( 'fv_forbidden', __( 'You are not authorized to approve or publish Featured Voices content.', 'featured-voices-core' ), 403 );
		}
		return true;
	}

	public function request_revision( $submission_id, $notes = '' ) {
		$cap = $this->require_capability();
		if ( is_wp_error( $cap ) ) {
			return $cap;
		}

		if ( $notes ) {
			$answers = fv_json_meta( $submission_id, 'fv_answers', array() );
			$answers['admin_revision_notes'] = sanitize_textarea_field( $notes );
			fv_update_json_meta( $submission_id, 'fv_answers', $answers );
		}

		$engine = new FV_AI_Engine();
		$result = $engine->process_submission( $submission_id );

		FV_Audit::log( 'ai_revision_requested', 'submission', $submission_id, null, array( 'notes' => $notes ) );

		return $result;
	}

	public function approve( $submission_id ) {
		$cap = $this->require_capability();
		if ( is_wp_error( $cap ) ) {
			return $cap;
		}
		update_post_meta( $submission_id, 'fv_status', 'approved' );
		FV_Audit::log( 'approved', 'submission', $submission_id );
		return array( 'status' => 'approved' );
	}

	public function reject( $submission_id, $reason = '' ) {
		$cap = $this->require_capability();
		if ( is_wp_error( $cap ) ) {
			return $cap;
		}
		update_post_meta( $submission_id, 'fv_status', 'rejected' );
		update_post_meta( $submission_id, 'fv_reject_reason', sanitize_textarea_field( $reason ) );
		FV_Audit::log( 'rejected', 'submission', $submission_id, null, array( 'reason' => $reason ) );
		return array( 'status' => 'rejected' );
	}

	public function schedule( $submission_id, $timestamp ) {
		$cap = $this->require_capability();
		if ( is_wp_error( $cap ) ) {
			return $cap;
		}
		$timestamp = absint( $timestamp );
		if ( $timestamp <= time() ) {
			return fv_rest_error( 'fv_bad_schedule', __( 'Schedule time must be in the future.', 'featured-voices-core' ) );
		}
		update_post_meta( $submission_id, 'fv_status', 'scheduled' );
		update_post_meta( $submission_id, 'fv_scheduled_at', $timestamp );
		wp_schedule_single_event( $timestamp, 'fv_publish_scheduled_submission', array( $submission_id ) );
		FV_Audit::log( 'scheduled', 'submission', $submission_id, null, array( 'timestamp' => $timestamp ) );
		return array( 'status' => 'scheduled', 'timestamp' => $timestamp );
	}

	/**
	 * The single automation described in the spec: creates/updates Person +
	 * Company + Article, wires taxonomies, homepage eligibility, SEO and the
	 * social distribution package, then writes an audit-log entry.
	 *
	 * @param int   $submission_id fv_submission post ID.
	 * @param array $overrides     Optional admin edits merged over the AI package before publish.
	 */
	public function approve_and_publish( $submission_id, array $overrides = array(), $skip_cap_check = false ) {
		if ( ! $skip_cap_check ) {
			$cap = $this->require_capability();
			if ( is_wp_error( $cap ) ) {
				return $cap;
			}
		}

		$answers = fv_json_meta( $submission_id, 'fv_answers', array() );
		$package = fv_json_meta( $submission_id, 'fv_ai_result', array() );
		$package = array_merge( $package, $overrides );

		if ( empty( $answers['full_name'] ) ) {
			return fv_rest_error( 'fv_incomplete', __( 'Submission is missing a name and cannot be published.', 'featured-voices-core' ) );
		}

		if ( empty( $overrides['person_category'] ) ) {
			$suggested = get_post_meta( $submission_id, 'fv_person_category_suggested', true );
			if ( $suggested ) {
				$overrides['person_category'] = $suggested;
			}
		}
		if ( empty( $overrides['company_type'] ) ) {
			$suggested_type = get_post_meta( $submission_id, 'fv_company_type_suggested', true );
			if ( $suggested_type ) {
				$overrides['company_type'] = $suggested_type;
			}
		}

		$company_id = $this->find_or_create_company( $answers['company'] ?? '', $overrides['company_type'] ?? '' );
		$person_id  = $this->create_or_update_person( $submission_id, $answers, $package, $company_id, $overrides );
		$article_id = $this->create_or_update_article( $person_id, $company_id, $answers, $package );

		update_post_meta( $submission_id, 'fv_status', 'published' );
		update_post_meta( $submission_id, 'fv_person_id', $person_id );
		update_post_meta( $submission_id, 'fv_article_id', $article_id );
		update_post_meta( $submission_id, 'fv_published_at', current_time( 'mysql' ) );
		update_post_meta( $submission_id, 'fv_social_ready', 1 );

		$version = count( wp_get_post_revisions( $person_id ) ) + 1;

		FV_Audit::log(
			'approved_and_published',
			'person',
			$person_id,
			null,
			array(
				'approver'      => wp_get_current_user()->display_name,
				'submission_id' => $submission_id,
				'article_id'    => $article_id,
				'company_id'    => $company_id,
				'version'       => $version,
				'timestamp'     => current_time( 'mysql' ),
			)
		);

		return array(
			'person_id'  => $person_id,
			'company_id' => $company_id,
			'article_id' => $article_id,
			'person_url' => get_permalink( $person_id ),
		);
	}

	private function find_or_create_company( $name, $company_type = '' ) {
		$name = trim( (string) $name );
		if ( '' === $name ) {
			return 0;
		}

		$existing = get_posts(
			array(
				'post_type'      => 'fv_company',
				'post_status'    => 'any',
				'title'          => $name,
				'posts_per_page' => 1,
			)
		);
		if ( $existing ) {
			return $existing[0]->ID;
		}

		$company_id = wp_insert_post(
			array(
				'post_type'   => 'fv_company',
				'post_status' => 'publish',
				'post_title'  => $name,
			),
			true
		);

		if ( is_wp_error( $company_id ) ) {
			return 0;
		}

		if ( $company_type ) {
			wp_set_object_terms( $company_id, array( $company_type ), 'fv_company_type', false );
		}

		return $company_id;
	}

	private function create_or_update_person( $submission_id, array $answers, array $package, $company_id, array $overrides ) {
		$existing_id = (int) get_post_meta( $submission_id, 'fv_person_id', true );

		$postarr = array(
			'post_type'    => 'fv_person',
			'post_status'  => 'publish',
			'post_title'   => sanitize_text_field( $answers['full_name'] ),
			'post_content' => wp_kses_post( $package['bio'] ?? '' ),
		);

		if ( $existing_id ) {
			$postarr['ID'] = $existing_id;
			$person_id     = wp_update_post( $postarr, true );
		} else {
			$person_id = wp_insert_post( $postarr, true );
		}
		if ( is_wp_error( $person_id ) ) {
			return 0;
		}

		$portrait_id = ! empty( $overrides['portrait_attachment_id'] ) ? absint( $overrides['portrait_attachment_id'] ) : absint( $answers['portrait_attachment_id'] ?? 0 );
		if ( $portrait_id ) {
			set_post_thumbnail( $person_id, $portrait_id );
		}

		$meta = array(
			'fv_position'            => $answers['title'] ?? '',
			'fv_company_id'          => $company_id,
			'fv_experience_label'    => $answers['experience_label'] ?? '',
			'fv_linkedin'            => $answers['linkedin'] ?? '',
			'fv_instagram'           => $answers['instagram'] ?? '',
			'fv_verification_status' => $overrides['verification_status'] ?? 'featured',
			'fv_headline_recommended' => $package['recommended_headline'] ?? '',
			'fv_profile_summary'     => $package['profile_summary'] ?? '',
			'fv_bio'                 => $package['bio'] ?? '',
			'fv_untold_story'        => $package['article_body'] ?? '',
			'fv_personal_note'       => $package['personal_note'] ?? '',
			'fv_ig_caption'          => $package['instagram_caption'] ?? '',
			'fv_li_caption'          => $package['linkedin_caption'] ?? '',
			'fv_seo_title'           => $package['seo_title'] ?? '',
			'fv_seo_description'     => $package['seo_description'] ?? '',
			'fv_og_summary'          => $package['og_summary'] ?? '',
			'fv_editorial_strength'  => $package['editorial_strength'] ?? '',
			'fv_verification_risk'   => $package['verification_risk'] ?? '',
			'fv_completeness_score'  => $package['completeness_score'] ?? 0,
			'fv_workflow_status'     => 'published',
			'fv_video_url'           => $answers['video_links'] ?? '',
		);
		foreach ( $meta as $key => $value ) {
			update_post_meta( $person_id, $key, $value );
		}

		fv_update_json_meta( $person_id, 'fv_career_history', $package['career_timeline'] ?? array() );
		fv_update_json_meta( $person_id, 'fv_quotes', $package['quotes'] ?? array() );
		fv_update_json_meta( $person_id, 'fv_achievements', $package['key_achievements'] ?? array() );
		fv_update_json_meta( $person_id, 'fv_headline_options', $package['headline_options'] ?? array() );

		$homepage_eligible = array_key_exists( 'homepage_eligible', $overrides ) ? (bool) $overrides['homepage_eligible'] : true;
		update_post_meta( $person_id, 'fv_homepage_eligible', $homepage_eligible ? 1 : 0 );

		// Taxonomy assignment.
		if ( ! empty( $overrides['person_category'] ) ) {
			wp_set_object_terms( $person_id, array( $overrides['person_category'] ), 'fv_person_category', false );
		}
		if ( ! empty( $package['expertise_tags'] ) ) {
			wp_set_object_terms( $person_id, $package['expertise_tags'], 'fv_expertise', false );
		}
		if ( ! empty( $answers['market'] ) ) {
			$markets = array_map( 'trim', explode( ',', $answers['market'] ) );
			wp_set_object_terms( $person_id, $markets, 'fv_market', false );
		}

		return $person_id;
	}

	private function create_or_update_article( $person_id, $company_id, array $answers, array $package ) {
		if ( empty( $package['article_body'] ) ) {
			return 0;
		}

		$existing = get_posts(
			array(
				'post_type'      => 'fv_article',
				'post_status'    => 'any',
				'meta_key'       => 'fv_person_id',
				'meta_value'     => $person_id,
				'posts_per_page' => 1,
			)
		);

		$title = $package['recommended_headline'] ?? ( $answers['full_name'] . ' | Featured Voices' );

		$postarr = array(
			'post_type'    => 'fv_article',
			'post_status'  => 'publish',
			'post_title'   => sanitize_text_field( $title ),
			'post_content' => wp_kses_post( wpautop( $package['article_body'] ) ),
			'post_excerpt' => sanitize_text_field( $package['profile_summary'] ?? '' ),
		);

		if ( $existing ) {
			$postarr['ID'] = $existing[0]->ID;
			$article_id    = wp_update_post( $postarr, true );
		} else {
			$article_id = wp_insert_post( $postarr, true );
		}
		if ( is_wp_error( $article_id ) ) {
			return 0;
		}

		update_post_meta( $article_id, 'fv_headline', $title );
		update_post_meta( $article_id, 'fv_hook', $package['opening_hook'] ?? '' );
		update_post_meta( $article_id, 'fv_person_id', $person_id );
		update_post_meta( $article_id, 'fv_company_id', $company_id );
		update_post_meta( $article_id, 'fv_seo_title', $package['seo_title'] ?? '' );
		update_post_meta( $article_id, 'fv_seo_description', $package['seo_description'] ?? '' );
		update_post_meta( $article_id, 'fv_og_summary', $package['og_summary'] ?? '' );
		update_post_meta( $article_id, 'fv_ig_caption', $package['instagram_caption'] ?? '' );
		update_post_meta( $article_id, 'fv_li_caption', $package['linkedin_caption'] ?? '' );
		update_post_meta( $article_id, 'fv_publication_status', 'published' );
		fv_update_json_meta( $article_id, 'fv_quotes', $package['quotes'] ?? array() );

		$thumb = get_post_thumbnail_id( $person_id );
		if ( $thumb ) {
			set_post_thumbnail( $article_id, $thumb );
		}

		return $article_id;
	}
}

add_action(
	'fv_publish_scheduled_submission',
	function ( $submission_id ) {
		$approval = new FV_Approval();
		$approval->approve_and_publish( $submission_id, array(), true );
	}
);
