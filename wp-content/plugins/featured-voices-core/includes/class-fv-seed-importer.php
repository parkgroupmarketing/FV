<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/data/seed-profiles.php';

/**
 * Imports the Featured Voices Profile & Article Master seed content as
 * Submission records that flow through the normal AI + Final Approval
 * pipeline. Nothing is published directly; the admin must still review and
 * Approve & Publish each one from the Final Approval queue.
 */
class FV_Seed_Importer {

	public function __construct() {
		add_action( 'admin_post_fv_run_seed_import', array( $this, 'handle_admin_trigger' ) );
	}

	public function handle_admin_trigger() {
		if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'fv_seed_import' ) ) {
			wp_die( esc_html__( 'Not authorized.', 'featured-voices-core' ) );
		}
		$result = $this->run();
		wp_safe_redirect( add_query_arg( array( 'page' => 'fv-submissions', 'seeded' => $result['created'] ), admin_url( 'admin.php' ) ) );
		exit;
	}

	public function cli_seed( $args, $assoc_args ) {
		$result = $this->run();
		WP_CLI::success( sprintf( 'Seeded %d profiles (%d skipped as already present).', $result['created'], $result['skipped'] ) );
	}

	/**
	 * @return array{created:int, skipped:int, ids:int[]}
	 */
	public function run() {
		$profiles = fv_get_seed_profiles();
		$created  = 0;
		$skipped  = 0;
		$ids      = array();

		foreach ( $profiles as $profile ) {
			$already = get_posts(
				array(
					'post_type'      => 'fv_submission',
					'post_status'    => 'private',
					's'              => $profile['full_name'],
					'posts_per_page' => 1,
				)
			);
			if ( $already ) {
				$skipped++;
				continue;
			}

			$id = $this->import_profile( $profile );
			if ( $id ) {
				$created++;
				$ids[] = $id;
			}
		}

		return array( 'created' => $created, 'skipped' => $skipped, 'ids' => $ids );
	}

	private function import_profile( array $p ) {
		$answers = array(
			'full_name'             => $p['full_name'],
			'title'                 => $p['title'],
			'company'               => $p['company'],
			'email'                 => 'editorial-seed@featuredvoices.local',
			'phone'                 => '',
			'linkedin'              => '',
			'instagram'             => $p['instagram'] ?? '',
			'journey_start'         => '',
			'background'            => '',
			'motivation'            => '',
			'biggest_challenge'     => '',
			'turning_point'         => '',
			'main_achievement'      => $p['key_achievements'][0] ?? '',
			'measurable_results'    => implode( "\n", $p['key_achievements'] ),
			'major_projects'        => '',
			'milestones'            => '',
			'best_known_for'        => $p['headline'],
			'evidence_url'          => '',
			'biggest_lesson'        => '',
			'advice_newcomers'      => '',
			'leadership_philosophy' => $p['quotes'][0] ?? '',
			'professional_mindset'  => '',
			'function'              => $p['person_category'],
			'market'                => 'Dubai, UAE',
			'expertise'             => implode( ', ', $p['artwork_tags'] ),
			'languages'             => '',
			'geographies'           => 'Dubai, UAE',
			'specialist_topics'     => implode( ', ', $p['artwork_tags'] ),
			'accuracy_confirmed'    => '1',
			'permission_edit'       => '1',
			'permission_publish'    => '1',
			'video_links'           => '',
			'experience_label'      => $p['experience_label'],
		);

		$reference = fv_generate_reference( 'FVSEED' );

		$submission_id = wp_insert_post(
			array(
				'post_type'   => 'fv_submission',
				'post_status' => 'private',
				'post_title'  => sprintf( '%s - %s (%s)', $p['full_name'], $p['company'], $reference ),
			),
			true
		);

		if ( is_wp_error( $submission_id ) ) {
			return 0;
		}

		fv_update_json_meta( $submission_id, 'fv_answers', $answers );
		update_post_meta( $submission_id, 'fv_reference', $reference );
		update_post_meta( $submission_id, 'fv_status', 'needs_review' );
		update_post_meta( $submission_id, 'fv_is_final', 1 );
		update_post_meta( $submission_id, 'fv_submitted_at', current_time( 'mysql' ) );
		update_post_meta( $submission_id, 'fv_source', 'profile_article_master_seed' );
		update_post_meta( $submission_id, 'fv_person_category_suggested', $p['person_category'] );
		update_post_meta( $submission_id, 'fv_company_type_suggested', $p['company_type'] ?? '' );

		// Build the AI package directly from the approved editorial source
		// material (preserving original wording) rather than regenerating it,
		// per the master document's editorial instructions.
		$expertise_tags = array_slice( array_map( array( $this, 'tag_to_slug_label' ), $p['artwork_tags'] ), 0, 8 );

		$package = array(
			'profile_summary'      => wp_trim_words( $p['article_body'], 90 ),
			'bio'                  => $this->first_paragraphs( $p['article_body'], 2 ),
			'article_body'         => $p['article_body'],
			'opening_hook'         => $this->first_sentence( $p['article_body'] ),
			'headline_options'     => array_values( array_unique( array_filter( array_merge( array( $p['headline'] ), array() ) ) ) ),
			'recommended_headline' => $p['headline'],
			'career_timeline'      => array(),
			'key_achievements'     => $p['key_achievements'],
			'main_achievement'     => $p['key_achievements'][0] ?? '',
			'quotes'               => $p['quotes'],
			'philosophy_summary'   => $p['quotes'][0] ?? '',
			'personal_note'        => '',
			'instagram_caption'    => 'Meet ' . $p['full_name'] . ', ' . $p['title'] . ( $p['company'] ? ' at ' . $p['company'] : '' ) . '. #FeaturedVoices #DubaiRealEstate',
			'linkedin_caption'     => $p['headline'] . ' Read the full Featured Voices story.',
			'seo_title'            => substr( $p['full_name'] . ' | ' . $p['title'] . ' | Featured Voices', 0, 60 ),
			'seo_description'      => substr( $p['headline'], 0, 155 ),
			'og_summary'           => substr( wp_trim_words( $p['article_body'], 40 ), 0, 200 ),
			'expertise_tags'       => $expertise_tags,
			'provider'             => 'editorial_seed',
			'provider_label'       => __( 'Featured Voices Profile & Article Master (approved source)', 'featured-voices-core' ),
		);

		$engine  = new FV_AI_Engine();
		$quality = $engine->score_quality( $answers, $package );
		$package = array_merge( $package, $quality );

		fv_update_json_meta( $submission_id, 'fv_ai_result', $package );
		update_post_meta( $submission_id, 'fv_admin_notes', $p['admin_notes'] ?? '' );

		$log = array(
			array(
				'time'    => current_time( 'mysql' ),
				'message' => 'Imported from Featured Voices Profile & Article Master as approved editorial seed content.',
			),
		);
		fv_update_json_meta( $submission_id, 'fv_processing_log', $log );

		FV_Audit::log( 'submission_seeded', 'submission', $submission_id, null, array( 'reference' => $reference, 'source' => 'profile_article_master' ) );

		return $submission_id;
	}

	private function tag_to_slug_label( $tag ) {
		return $tag;
	}

	private function first_sentence( $text ) {
		$text = trim( (string) $text );
		if ( preg_match( '/^(.*?[.!?])(\s|$)/s', $text, $m ) ) {
			return trim( $m[1] );
		}
		return wp_trim_words( $text, 25 );
	}

	private function first_paragraphs( $text, $count ) {
		$paras = explode( "\n\n", trim( (string) $text ) );
		return implode( "\n\n", array_slice( $paras, 0, $count ) );
	}
}
