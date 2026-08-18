<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Orchestrates the AI profiling pipeline. The engine never has publishing
 * authority: it only writes Draft / Needs Review data onto Submission and
 * Profile Update records for a human editor to review in Final Approval.
 */
class FV_AI_Engine {

	private $settings;

	public function __construct() {
		$this->settings = new FV_AI_Settings();
	}

	public function get_active_provider() {
		$provider = $this->settings->get_provider();
		if ( 'openai' === $provider && $this->settings->has_api_key() ) {
			return new FV_AI_Provider_OpenAI( $this->settings->get_api_key() );
		}
		return new FV_AI_Provider_Mock();
	}

	/**
	 * Run the full AI package generation for a Get Featured submission.
	 *
	 * @param int $submission_id fv_submission post ID.
	 * @return array Result envelope: ['ok' => bool, 'package' => array, 'provider_used' => string, 'fallback' => bool]
	 */
	public function process_submission( $submission_id ) {
		$data = fv_json_meta( $submission_id, 'fv_answers', array() );
		update_post_meta( $submission_id, 'fv_status', 'ai_processing' );

		$provider = $this->get_active_provider();
		$package  = $provider->generate( $data, $this->settings->get_prompts() );
		$fallback = false;

		if ( is_wp_error( $package ) ) {
			// Guarantee availability: AI failure must never block manual operation.
			$mock     = new FV_AI_Provider_Mock();
			$package  = $mock->generate( $data, $this->settings->get_prompts() );
			$fallback = true;
			$this->log_processing( $submission_id, 'AI provider failed, used offline rules-engine fallback.' );
		}

		$quality = $this->score_quality( $data, $package );
		$package = array_merge( $package, $quality );

		fv_update_json_meta( $submission_id, 'fv_ai_result', $package );
		update_post_meta( $submission_id, 'fv_status', 'needs_review' );
		update_post_meta( $submission_id, 'fv_ai_processed_at', current_time( 'mysql' ) );

		$this->log_processing( $submission_id, 'AI package generated via ' . $package['provider_label'] . '.' );
		FV_Audit::log( 'ai_processed', 'submission', $submission_id, null, array( 'provider' => $package['provider'] ) );

		return array(
			'ok'            => true,
			'package'       => $package,
			'provider_used' => $package['provider'],
			'fallback'      => $fallback,
		);
	}

	private function log_processing( $submission_id, $message ) {
		$log   = fv_json_meta( $submission_id, 'fv_processing_log', array() );
		$log[] = array(
			'time'    => current_time( 'mysql' ),
			'message' => $message,
		);
		fv_update_json_meta( $submission_id, 'fv_processing_log', $log );
	}

	/**
	 * Quality-control scoring, independent of provider, so the standard is
	 * consistent whether mock or a live model produced the draft.
	 */
	public function score_quality( array $data, array $package ) {
		$required = array( 'full_name', 'title', 'company', 'email', 'main_achievement', 'best_known_for', 'journey_start', 'leadership_philosophy', 'expertise' );
		$filled   = 0;
		$missing  = array();
		foreach ( $required as $field ) {
			if ( ! empty( trim( (string) ( $data[ $field ] ?? '' ) ) ) ) {
				$filled++;
			} else {
				$missing[] = $field;
			}
		}
		if ( empty( $data['portrait_attachment_id'] ) ) {
			$missing[] = 'main_portrait';
		}

		$completeness = (int) round( ( $filled / count( $required ) ) * 100 );

		$has_quotes    = ! empty( $package['quotes'] );
		$has_timeline  = ! empty( $package['career_timeline'] );
		$has_achievement = ! empty( $package['main_achievement'] );

		if ( $has_achievement && $has_quotes && $has_timeline ) {
			$strength = 'strong';
		} elseif ( $has_achievement || $has_quotes ) {
			$strength = 'medium';
		} else {
			$strength = 'weak';
		}

		$claim_text = ( $data['main_achievement'] ?? '' ) . ' ' . ( $data['measurable_results'] ?? '' );
		$has_numeric_claim = (bool) preg_match( '/\d/', $claim_text );
		$has_evidence      = ! empty( trim( (string) ( $data['evidence_url'] ?? '' ) ) );

		if ( $has_numeric_claim && ! $has_evidence ) {
			$risk = 'high';
		} elseif ( $has_numeric_claim && $has_evidence ) {
			$risk = 'low';
		} else {
			$risk = 'medium';
		}

		$duplicates = $this->find_duplicates( $data['full_name'] ?? '', $data['company'] ?? '' );

		return array(
			'completeness_score'  => $completeness,
			'editorial_strength'  => $strength,
			'verification_risk'   => $risk,
			'missing_items'       => $missing,
			'duplicate_candidates' => $duplicates,
		);
	}

	/**
	 * Lightweight duplicate check against existing Person and open Submission
	 * records, surfaced to the admin rather than silently merged.
	 */
	private function find_duplicates( $name, $company ) {
		if ( empty( $name ) ) {
			return array();
		}
		$results = array();

		$existing = get_posts(
			array(
				'post_type'      => array( 'fv_person', 'fv_submission' ),
				'post_status'    => 'any',
				's'              => $name,
				'posts_per_page' => 5,
			)
		);

		foreach ( $existing as $post ) {
			similar_text( strtolower( $post->post_title ), strtolower( $name ), $percent );
			if ( $percent > 55 ) {
				$results[] = array(
					'id'      => $post->ID,
					'type'    => $post->post_type,
					'title'   => $post->post_title,
					'match'   => round( $percent ),
				);
			}
		}

		return $results;
	}

	/**
	 * Compare an existing Person profile to a Profile Update Request's
	 * proposed changes and produce a field-level diff with evidence gaps.
	 */
	public function diff_profile_update( $person_id, array $proposed ) {
		$diff = array();
		$field_map = array(
			'new_position'   => 'fv_position',
			'new_company'    => 'fv_company_id',
			'updated_experience' => 'fv_experience_label',
			'updated_social' => 'fv_linkedin',
		);

		foreach ( $field_map as $proposed_key => $meta_key ) {
			$new_value = trim( (string) ( $proposed[ $proposed_key ] ?? '' ) );
			if ( '' === $new_value ) {
				continue;
			}
			$current_value = $person_id ? (string) get_post_meta( $person_id, $meta_key, true ) : '';
			if ( $current_value !== $new_value ) {
				$diff[ $proposed_key ] = array(
					'field'    => $proposed_key,
					'current'  => $current_value,
					'proposed' => $new_value,
					'has_evidence' => ! empty( trim( (string) ( $proposed['evidence_url'] ?? '' ) ) ),
				);
			}
		}

		return $diff;
	}
}
