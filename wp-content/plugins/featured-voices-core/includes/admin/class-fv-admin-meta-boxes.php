<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Native edit-screen meta boxes so an admin can manually create/edit every
 * Person, Company and Article field even with AI disabled.
 */
class FV_Admin_Meta_Boxes {

	public function __construct() {
		add_action( 'add_meta_boxes', array( $this, 'register' ) );
		add_action( 'save_post_fv_person', array( $this, 'save_person' ) );
		add_action( 'save_post_fv_company', array( $this, 'save_company' ) );
		add_action( 'save_post_fv_article', array( $this, 'save_article' ) );
	}

	public function register() {
		add_meta_box( 'fv_person_details', __( 'Featured Voices Profile Details', 'featured-voices-core' ), array( $this, 'render_person' ), 'fv_person', 'normal', 'high' );
		add_meta_box( 'fv_company_details', __( 'Company Details', 'featured-voices-core' ), array( $this, 'render_company' ), 'fv_company', 'normal', 'high' );
		add_meta_box( 'fv_article_details', __( 'Article Details', 'featured-voices-core' ), array( $this, 'render_article' ), 'fv_article', 'normal', 'high' );
	}

	private function field_row( $label, $input ) {
		echo '<tr><th style="width:220px;text-align:left;">' . esc_html( $label ) . '</th><td>' . $input . '</td></tr>'; // phpcs:ignore
	}

	public function render_person( $post ) {
		wp_nonce_field( 'fv_save_person', 'fv_person_nonce' );
		$companies = get_posts( array( 'post_type' => 'fv_company', 'posts_per_page' => -1, 'orderby' => 'title', 'order' => 'ASC' ) );
		$company_id = (int) get_post_meta( $post->ID, 'fv_company_id', true );

		echo '<table class="form-table">';
		$this->field_row( __( 'Position / Title', 'featured-voices-core' ), '<input type="text" style="width:100%" name="fv_position" value="' . esc_attr( get_post_meta( $post->ID, 'fv_position', true ) ) . '" />' );

		$options = '<option value="0">' . esc_html__( '— None —', 'featured-voices-core' ) . '</option>';
		foreach ( $companies as $c ) {
			$options .= '<option value="' . esc_attr( $c->ID ) . '"' . selected( $company_id, $c->ID, false ) . '>' . esc_html( $c->post_title ) . '</option>';
		}
		$this->field_row( __( 'Company', 'featured-voices-core' ), '<select name="fv_company_id">' . $options . '</select>' );

		$this->field_row( __( 'Experience Label', 'featured-voices-core' ), '<input type="text" style="width:100%" name="fv_experience_label" value="' . esc_attr( get_post_meta( $post->ID, 'fv_experience_label', true ) ) . '" />' );

		$statuses = fv_verification_statuses();
		$current  = get_post_meta( $post->ID, 'fv_verification_status', true ) ?: 'newly_added';
		$opts = '';
		foreach ( $statuses as $slug => $label ) {
			$opts .= '<option value="' . esc_attr( $slug ) . '"' . selected( $current, $slug, false ) . '>' . esc_html( $label ) . '</option>';
		}
		$this->field_row( __( 'Verification Status', 'featured-voices-core' ), '<select name="fv_verification_status">' . $opts . '</select>' );

		$this->field_row( __( 'Homepage Animation Eligible', 'featured-voices-core' ), '<label><input type="checkbox" name="fv_homepage_eligible" value="1" ' . checked( get_post_meta( $post->ID, 'fv_homepage_eligible', true ), 1, false ) . ' /> ' . esc_html__( 'Include this profile in the homepage screening animation pool', 'featured-voices-core' ) . '</label>' );

		$this->field_row( __( 'LinkedIn URL', 'featured-voices-core' ), '<input type="url" style="width:100%" name="fv_linkedin" value="' . esc_attr( get_post_meta( $post->ID, 'fv_linkedin', true ) ) . '" />' );
		$this->field_row( __( 'Instagram', 'featured-voices-core' ), '<input type="text" style="width:100%" name="fv_instagram" value="' . esc_attr( get_post_meta( $post->ID, 'fv_instagram', true ) ) . '" />' );
		$this->field_row( __( 'Video URL', 'featured-voices-core' ), '<input type="url" style="width:100%" name="fv_video_url" value="' . esc_attr( get_post_meta( $post->ID, 'fv_video_url', true ) ) . '" />' );
		$this->field_row( __( 'Recommended Headline', 'featured-voices-core' ), '<input type="text" style="width:100%" name="fv_headline_recommended" value="' . esc_attr( get_post_meta( $post->ID, 'fv_headline_recommended', true ) ) . '" />' );
		$this->field_row( __( 'Profile Summary (50-100 words)', 'featured-voices-core' ), '<textarea style="width:100%" rows="3" name="fv_profile_summary">' . esc_textarea( get_post_meta( $post->ID, 'fv_profile_summary', true ) ) . '</textarea>' );
		$this->field_row( __( 'Editorial Biography', 'featured-voices-core' ), '<textarea style="width:100%" rows="5" name="fv_bio">' . esc_textarea( get_post_meta( $post->ID, 'fv_bio', true ) ) . '</textarea>' );
		$this->field_row( __( 'Untold Story (long-form)', 'featured-voices-core' ), '<textarea style="width:100%" rows="10" name="fv_untold_story">' . esc_textarea( get_post_meta( $post->ID, 'fv_untold_story', true ) ) . '</textarea>' );
		$this->field_row( __( 'Personal Note', 'featured-voices-core' ), '<textarea style="width:100%" rows="3" name="fv_personal_note">' . esc_textarea( get_post_meta( $post->ID, 'fv_personal_note', true ) ) . '</textarea>' );
		$this->field_row( __( 'Quotes (one per line)', 'featured-voices-core' ), '<textarea style="width:100%" rows="3" name="fv_quotes_lines">' . esc_textarea( implode( "\n", fv_json_meta( $post->ID, 'fv_quotes', array() ) ) ) . '</textarea>' );
		$this->field_row( __( 'Key Achievements (one per line)', 'featured-voices-core' ), '<textarea style="width:100%" rows="3" name="fv_achievements_lines">' . esc_textarea( implode( "\n", fv_json_meta( $post->ID, 'fv_achievements', array() ) ) ) . '</textarea>' );
		$this->field_row( __( 'Career Timeline (one per line)', 'featured-voices-core' ), '<textarea style="width:100%" rows="3" name="fv_career_history_lines">' . esc_textarea( implode( "\n", fv_json_meta( $post->ID, 'fv_career_history', array() ) ) ) . '</textarea>' );
		$this->field_row( __( 'Instagram Caption', 'featured-voices-core' ), '<textarea style="width:100%" rows="2" name="fv_ig_caption">' . esc_textarea( get_post_meta( $post->ID, 'fv_ig_caption', true ) ) . '</textarea>' );
		$this->field_row( __( 'LinkedIn Caption', 'featured-voices-core' ), '<textarea style="width:100%" rows="2" name="fv_li_caption">' . esc_textarea( get_post_meta( $post->ID, 'fv_li_caption', true ) ) . '</textarea>' );
		$this->field_row( __( 'SEO Title', 'featured-voices-core' ), '<input type="text" style="width:100%" name="fv_seo_title" value="' . esc_attr( get_post_meta( $post->ID, 'fv_seo_title', true ) ) . '" />' );
		$this->field_row( __( 'SEO Description', 'featured-voices-core' ), '<textarea style="width:100%" rows="2" name="fv_seo_description">' . esc_textarea( get_post_meta( $post->ID, 'fv_seo_description', true ) ) . '</textarea>' );
		echo '</table>';
	}

	public function save_person( $post_id ) {
		if ( ! isset( $_POST['fv_person_nonce'] ) || ! wp_verify_nonce( $_POST['fv_person_nonce'], 'fv_save_person' ) ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		$fields = array( 'fv_position', 'fv_experience_label', 'fv_verification_status', 'fv_linkedin', 'fv_instagram', 'fv_video_url', 'fv_headline_recommended', 'fv_seo_title' );
		foreach ( $fields as $field ) {
			if ( isset( $_POST[ $field ] ) ) {
				update_post_meta( $post_id, $field, sanitize_text_field( wp_unslash( $_POST[ $field ] ) ) );
			}
		}

		$textareas = array( 'fv_profile_summary', 'fv_bio', 'fv_untold_story', 'fv_personal_note', 'fv_ig_caption', 'fv_li_caption', 'fv_seo_description' );
		foreach ( $textareas as $field ) {
			if ( isset( $_POST[ $field ] ) ) {
				update_post_meta( $post_id, $field, sanitize_textarea_field( wp_unslash( $_POST[ $field ] ) ) );
			}
		}

		update_post_meta( $post_id, 'fv_company_id', absint( $_POST['fv_company_id'] ?? 0 ) );
		update_post_meta( $post_id, 'fv_homepage_eligible', isset( $_POST['fv_homepage_eligible'] ) ? 1 : 0 );

		foreach ( array( 'fv_quotes_lines' => 'fv_quotes', 'fv_achievements_lines' => 'fv_achievements', 'fv_career_history_lines' => 'fv_career_history' ) as $input_name => $meta_key ) {
			if ( isset( $_POST[ $input_name ] ) ) {
				$lines = array_values( array_filter( array_map( 'trim', explode( "\n", sanitize_textarea_field( wp_unslash( $_POST[ $input_name ] ) ) ) ) ) );
				fv_update_json_meta( $post_id, $meta_key, $lines );
			}
		}

		FV_Audit::log( 'person_edited_manually', 'person', $post_id );
	}

	public function render_company( $post ) {
		wp_nonce_field( 'fv_save_company', 'fv_company_nonce' );
		echo '<table class="form-table">';
		$this->field_row( __( 'Website', 'featured-voices-core' ), '<input type="url" style="width:100%" name="fv_website" value="' . esc_attr( get_post_meta( $post->ID, 'fv_website', true ) ) . '" />' );
		$this->field_row( __( 'Short Description', 'featured-voices-core' ), '<textarea style="width:100%" rows="3" name="fv_description_short">' . esc_textarea( get_post_meta( $post->ID, 'fv_description_short', true ) ) . '</textarea>' );

		$types = fv_company_categories();
		$current_terms = wp_get_post_terms( $post->ID, 'fv_company_type', array( 'fields' => 'slugs' ) );
		$checkboxes = '';
		foreach ( $types as $slug => $label ) {
			$checked = in_array( $slug, $current_terms, true ) ? 'checked' : '';
			$checkboxes .= '<label style="margin-right:12px;display:inline-block;"><input type="checkbox" name="fv_company_type[]" value="' . esc_attr( $slug ) . '" ' . $checked . ' /> ' . esc_html( $label ) . '</label>';
		}
		$this->field_row( __( 'Company Type', 'featured-voices-core' ), $checkboxes );
		echo '</table>';
	}

	public function save_company( $post_id ) {
		if ( ! isset( $_POST['fv_company_nonce'] ) || ! wp_verify_nonce( $_POST['fv_company_nonce'], 'fv_save_company' ) ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		if ( isset( $_POST['fv_website'] ) ) {
			update_post_meta( $post_id, 'fv_website', esc_url_raw( wp_unslash( $_POST['fv_website'] ) ) );
		}
		if ( isset( $_POST['fv_description_short'] ) ) {
			update_post_meta( $post_id, 'fv_description_short', sanitize_textarea_field( wp_unslash( $_POST['fv_description_short'] ) ) );
		}
		$types = isset( $_POST['fv_company_type'] ) ? array_map( 'sanitize_key', (array) $_POST['fv_company_type'] ) : array();
		wp_set_object_terms( $post_id, $types, 'fv_company_type', false );
	}

	public function render_article( $post ) {
		wp_nonce_field( 'fv_save_article', 'fv_article_nonce' );
		$people = get_posts( array( 'post_type' => 'fv_person', 'posts_per_page' => -1, 'orderby' => 'title', 'order' => 'ASC' ) );
		$person_id = (int) get_post_meta( $post->ID, 'fv_person_id', true );

		echo '<table class="form-table">';
		$options = '<option value="0">' . esc_html__( '— None —', 'featured-voices-core' ) . '</option>';
		foreach ( $people as $p ) {
			$options .= '<option value="' . esc_attr( $p->ID ) . '"' . selected( $person_id, $p->ID, false ) . '>' . esc_html( $p->post_title ) . '</option>';
		}
		$this->field_row( __( 'Related Person', 'featured-voices-core' ), '<select name="fv_person_id">' . $options . '</select>' );
		$this->field_row( __( 'Headline', 'featured-voices-core' ), '<input type="text" style="width:100%" name="fv_headline" value="' . esc_attr( get_post_meta( $post->ID, 'fv_headline', true ) ) . '" />' );
		$this->field_row( __( 'Opening Hook', 'featured-voices-core' ), '<textarea style="width:100%" rows="2" name="fv_hook">' . esc_textarea( get_post_meta( $post->ID, 'fv_hook', true ) ) . '</textarea>' );
		echo '</table>';
	}

	public function save_article( $post_id ) {
		if ( ! isset( $_POST['fv_article_nonce'] ) || ! wp_verify_nonce( $_POST['fv_article_nonce'], 'fv_save_article' ) ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		if ( isset( $_POST['fv_person_id'] ) ) {
			update_post_meta( $post_id, 'fv_person_id', absint( $_POST['fv_person_id'] ) );
		}
		if ( isset( $_POST['fv_headline'] ) ) {
			update_post_meta( $post_id, 'fv_headline', sanitize_text_field( wp_unslash( $_POST['fv_headline'] ) ) );
		}
		if ( isset( $_POST['fv_hook'] ) ) {
			update_post_meta( $post_id, 'fv_hook', sanitize_textarea_field( wp_unslash( $_POST['fv_hook'] ) ) );
		}
	}
}
