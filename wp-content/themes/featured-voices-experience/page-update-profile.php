<?php
/**
 * Template Name: Update Profile
 *
 * NOTE: carried over unchanged from featured-voices-legacy for now - see
 * the note in page-get-featured.php. Redesign of this route is next in the
 * agreed build order, after Home / People / Profile are approved.
 *
 * A change-request form against an existing published profile. Nobody
 * edits the live database directly - this creates a Profile Update Request
 * that enters the editorial review queue.
 */
get_header();
$prefill = isset( $_GET['profile'] ) ? esc_url_raw( wp_unslash( $_GET['profile'] ) ) : '';
?>
<div class="fv-form-page fv-container">
	<div class="fv-directory-head">
		<h1><?php esc_html_e( 'Update Profile', 'featured-voices' ); ?></h1>
		<p><?php esc_html_e( 'Request changes to an existing Featured Voices profile. Our editorial team reviews every request before anything changes on the live profile.', 'featured-voices' ); ?></p>
	</div>

	<div class="fv-form-shell">
		<form id="fv-update-profile-form" novalidate>
			<div class="fv-field">
				<label for="profile_url"><?php esc_html_e( 'Existing Featured Voices profile URL', 'featured-voices' ); ?> *</label>
				<input type="url" id="profile_url" name="profile_url" value="<?php echo esc_attr( $prefill ); ?>" required />
				<div class="fv-field-error"><?php esc_html_e( 'Please provide the profile URL you would like updated.', 'featured-voices' ); ?></div>
			</div>
			<div class="fv-field-row">
				<div class="fv-field"><label for="up_full_name"><?php esc_html_e( 'Full Name', 'featured-voices' ); ?></label><input type="text" id="up_full_name" name="full_name" /></div>
				<div class="fv-field"><label for="up_email"><?php esc_html_e( 'Email', 'featured-voices' ); ?> *</label><input type="email" id="up_email" name="email" required /><div class="fv-field-error"><?php esc_html_e( 'Please enter a valid email.', 'featured-voices' ); ?></div></div>
			</div>
			<div class="fv-field"><label for="what_to_update"><?php esc_html_e( 'What should be updated?', 'featured-voices' ); ?></label><textarea id="what_to_update" name="what_to_update"></textarea></div>
			<div class="fv-field-row">
				<div class="fv-field"><label for="new_position"><?php esc_html_e( 'New position', 'featured-voices' ); ?></label><input type="text" id="new_position" name="new_position" /></div>
				<div class="fv-field"><label for="new_company"><?php esc_html_e( 'New company', 'featured-voices' ); ?></label><input type="text" id="new_company" name="new_company" /></div>
			</div>
			<div class="fv-field"><label for="updated_experience"><?php esc_html_e( 'Updated experience or achievement', 'featured-voices' ); ?></label><textarea id="updated_experience" name="updated_experience"></textarea></div>
			<div class="fv-field"><label for="updated_social"><?php esc_html_e( 'Updated social links', 'featured-voices' ); ?></label><input type="url" id="updated_social" name="updated_social" /></div>
			<div class="fv-field">
				<label for="new_portrait"><?php esc_html_e( 'New portrait or supporting image (optional)', 'featured-voices' ); ?></label>
				<div class="fv-upload-field" data-upload="new_portrait">
					<input type="file" id="new_portrait" name="new_portrait" accept="image/png,image/jpeg,image/webp" />
					<div class="fv-upload-filename"></div>
					<div class="fv-upload-progress"><div class="fv-upload-progress-bar"></div></div>
				</div>
			</div>
			<div class="fv-field"><label for="evidence_url"><?php esc_html_e( 'Source/evidence URL for material claims', 'featured-voices' ); ?></label><input type="url" id="evidence_url" name="evidence_url" /></div>
			<div class="fv-field"><label for="notes"><?php esc_html_e( 'Optional notes', 'featured-voices' ); ?></label><textarea id="notes" name="notes"></textarea></div>

			<div class="fv-step-nav">
				<span></span>
				<button type="submit" class="fv-btn fv-btn-primary" id="fv-up-submit"><?php esc_html_e( 'Submit Update Request', 'featured-voices' ); ?></button>
			</div>
		</form>

		<div id="fv-up-confirmation" class="fv-confirmation" style="display:none;">
			<h2><?php esc_html_e( 'Request received.', 'featured-voices' ); ?></h2>
			<p id="fv-up-confirmation-message"></p>
			<div class="fv-reference-code" id="fv-up-reference"></div>
		</div>

		<div id="fv-up-error" class="fv-field-error" style="display:none;text-align:center;margin-top:16px;"></div>
	</div>
</div>
<?php get_footer(); ?>
