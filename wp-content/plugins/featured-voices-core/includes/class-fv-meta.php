<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers post meta fields for Person, Company and Article records so they
 * are available through get_post_meta(), REST and the admin editing screens.
 */
class FV_Meta {

	public function __construct() {
		add_action( 'init', array( $this, 'register_person_meta' ) );
		add_action( 'init', array( $this, 'register_company_meta' ) );
		add_action( 'init', array( $this, 'register_article_meta' ) );
	}

	private function auth_edit() {
		return function() {
			return current_user_can( 'edit_posts' );
		};
	}

	public function register_person_meta() {
		$string_fields = array(
			'fv_position', 'fv_experience_label', 'fv_dubai_years', 'fv_linkedin', 'fv_instagram',
			'fv_seo_title', 'fv_seo_description', 'fv_og_summary', 'fv_verification_status',
			'fv_headline_recommended', 'fv_profile_summary', 'fv_personal_note',
			'fv_ig_caption', 'fv_li_caption', 'fv_editorial_strength', 'fv_verification_risk',
			'fv_completeness_score', 'fv_workflow_status', 'fv_admin_notes', 'fv_video_url',
		);
		foreach ( $string_fields as $field ) {
			register_post_meta(
				'fv_person',
				$field,
				array(
					'type'              => 'string',
					'single'            => true,
					'show_in_rest'      => true,
					'sanitize_callback' => 'sanitize_text_field',
					'auth_callback'     => $this->auth_edit(),
				)
			);
		}

		$long_text_fields = array( 'fv_bio', 'fv_untold_story' );
		foreach ( $long_text_fields as $field ) {
			register_post_meta(
				'fv_person',
				$field,
				array(
					'type'              => 'string',
					'single'            => true,
					'show_in_rest'      => true,
					'sanitize_callback' => 'wp_kses_post',
					'auth_callback'     => $this->auth_edit(),
				)
			);
		}

		$int_fields = array( 'fv_company_id', 'fv_experience_years' );
		foreach ( $int_fields as $field ) {
			register_post_meta(
				'fv_person',
				$field,
				array(
					'type'              => 'integer',
					'single'            => true,
					'show_in_rest'      => true,
					'sanitize_callback' => 'absint',
					'auth_callback'     => $this->auth_edit(),
				)
			);
		}

		$bool_fields = array( 'fv_homepage_eligible' );
		foreach ( $bool_fields as $field ) {
			register_post_meta(
				'fv_person',
				$field,
				array(
					'type'              => 'boolean',
					'single'            => true,
					'show_in_rest'      => true,
					'auth_callback'     => $this->auth_edit(),
				)
			);
		}

		// Structured (array) fields - career history, quotes, milestones,
		// achievements, headlines, related suggestions. These are stored as
		// native PHP arrays via fv_update_json_meta()/fv_json_meta() rather
		// than registered here, because register_post_meta() sanitize
		// callbacks run on every save and a string sanitizer would corrupt
		// array values. They are exposed to the public and admin UI through
		// the plugin's own fv/v1 REST controllers instead of core REST meta.
	}

	public function register_company_meta() {
		$fields = array(
			'fv_website', 'fv_description_short', 'fv_seo_title', 'fv_seo_description', 'fv_og_summary',
		);
		foreach ( $fields as $field ) {
			register_post_meta(
				'fv_company',
				$field,
				array(
					'type'              => 'string',
					'single'            => true,
					'show_in_rest'      => true,
					'sanitize_callback' => 'sanitize_text_field',
					'auth_callback'     => $this->auth_edit(),
				)
			);
		}
	}

	public function register_article_meta() {
		$string_fields = array(
			'fv_headline', 'fv_hook', 'fv_seo_title', 'fv_seo_description', 'fv_og_summary',
			'fv_publication_status', 'fv_ig_caption', 'fv_li_caption',
		);
		foreach ( $string_fields as $field ) {
			register_post_meta(
				'fv_article',
				$field,
				array(
					'type'              => 'string',
					'single'            => true,
					'show_in_rest'      => true,
					'sanitize_callback' => 'sanitize_text_field',
					'auth_callback'     => $this->auth_edit(),
				)
			);
		}

		$int_fields = array( 'fv_person_id', 'fv_company_id' );
		foreach ( $int_fields as $field ) {
			register_post_meta(
				'fv_article',
				$field,
				array(
					'type'              => 'integer',
					'single'            => true,
					'show_in_rest'      => true,
					'sanitize_callback' => 'absint',
					'auth_callback'     => $this->auth_edit(),
				)
			);
		}

		// fv_quotes on fv_article is a structured array field - see the note
		// in register_person_meta() above for why it is intentionally not
		// registered with register_post_meta().
	}
}
