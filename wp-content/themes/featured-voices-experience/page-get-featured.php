<?php
/**
 * Template Name: Get Featured
 *
 * NOTE: carried over unchanged from featured-voices-legacy for now. Per the
 * agreed build order, only Home / People / Profile are being redesigned in
 * this pass - this route keeps working (same AJAX backend) with its
 * previous visual treatment (legacy CSS enqueued in functions.php) until
 * it is approved for redesign next.
 *
 * The main intake system for new profiles: a polished multi-step AJAX form.
 * Submission does not guarantee publication - AI prepares a draft package,
 * an admin makes the final call in Final Approval.
 */
get_header();
?>
<div class="fv-form-page fv-container">
	<div class="fv-directory-head">
		<h1><?php esc_html_e( 'Get Featured', 'featured-voices' ); ?></h1>
		<p><?php esc_html_e( 'Tell us your story. Our editorial team and AI profiling engine will prepare a draft profile for review - submission does not guarantee publication.', 'featured-voices' ); ?></p>
	</div>

	<div class="fv-form-shell">
		<form id="fv-get-featured-form" novalidate>
			<div class="fv-progress" id="fv-gf-progress"></div>
			<p class="fv-autosave-note" id="fv-gf-autosave-note"></p>

			<!-- Step 1: Identity -->
			<section class="fv-step is-active" data-step="1">
				<p class="fv-step-label"><?php esc_html_e( 'Step 1 of 7 — Identity', 'featured-voices' ); ?></p>
				<div class="fv-field-row">
					<div class="fv-field"><label for="full_name"><?php esc_html_e( 'Full Name', 'featured-voices' ); ?> *</label><input type="text" id="full_name" name="full_name" required /><div class="fv-field-error"><?php esc_html_e( 'Please enter your full name.', 'featured-voices' ); ?></div></div>
					<div class="fv-field"><label for="title"><?php esc_html_e( 'Current Title', 'featured-voices' ); ?> *</label><input type="text" id="title" name="title" required /><div class="fv-field-error"><?php esc_html_e( 'Please enter your current title.', 'featured-voices' ); ?></div></div>
				</div>
				<div class="fv-field-row">
					<div class="fv-field"><label for="company"><?php esc_html_e( 'Company', 'featured-voices' ); ?> *</label><input type="text" id="company" name="company" required /><div class="fv-field-error"><?php esc_html_e( 'Please enter your company.', 'featured-voices' ); ?></div></div>
					<div class="fv-field"><label for="email"><?php esc_html_e( 'Email', 'featured-voices' ); ?> *</label><input type="email" id="email" name="email" required /><div class="fv-field-error"><?php esc_html_e( 'Please enter a valid email.', 'featured-voices' ); ?></div></div>
				</div>
				<div class="fv-field-row">
					<div class="fv-field"><label for="phone"><?php esc_html_e( 'Phone (optional)', 'featured-voices' ); ?></label><input type="tel" id="phone" name="phone" /></div>
					<div class="fv-field"><label for="linkedin"><?php esc_html_e( 'LinkedIn URL', 'featured-voices' ); ?></label><input type="url" id="linkedin" name="linkedin" /></div>
				</div>
				<div class="fv-field"><label for="instagram"><?php esc_html_e( 'Instagram', 'featured-voices' ); ?></label><input type="text" id="instagram" name="instagram" placeholder="@handle" /></div>
			</section>

			<!-- Step 2: Journey -->
			<section class="fv-step" data-step="2">
				<p class="fv-step-label"><?php esc_html_e( 'Step 2 of 7 — Journey', 'featured-voices' ); ?></p>
				<div class="fv-field"><label for="journey_start"><?php esc_html_e( 'How did your journey start?', 'featured-voices' ); ?></label><textarea id="journey_start" name="journey_start"></textarea></div>
				<div class="fv-field"><label for="background"><?php esc_html_e( 'Previous background', 'featured-voices' ); ?></label><textarea id="background" name="background"></textarea></div>
				<div class="fv-field"><label for="motivation"><?php esc_html_e( 'Motivation', 'featured-voices' ); ?></label><textarea id="motivation" name="motivation"></textarea></div>
				<div class="fv-field"><label for="biggest_challenge"><?php esc_html_e( 'Biggest challenge', 'featured-voices' ); ?></label><textarea id="biggest_challenge" name="biggest_challenge"></textarea></div>
				<div class="fv-field"><label for="turning_point"><?php esc_html_e( 'Turning point', 'featured-voices' ); ?></label><textarea id="turning_point" name="turning_point"></textarea></div>
			</section>

			<!-- Step 3: Achievements -->
			<section class="fv-step" data-step="3">
				<p class="fv-step-label"><?php esc_html_e( 'Step 3 of 7 — Achievements', 'featured-voices' ); ?></p>
				<div class="fv-field"><label for="main_achievement"><?php esc_html_e( 'Main achievement', 'featured-voices' ); ?></label><textarea id="main_achievement" name="main_achievement"></textarea></div>
				<div class="fv-field"><label for="measurable_results"><?php esc_html_e( 'Measurable results', 'featured-voices' ); ?></label><textarea id="measurable_results" name="measurable_results"></textarea><p class="fv-hint"><?php esc_html_e( 'Any figures will be flagged for a supporting source unless you add one below.', 'featured-voices' ); ?></p></div>
				<div class="fv-field"><label for="major_projects"><?php esc_html_e( 'Major projects', 'featured-voices' ); ?></label><textarea id="major_projects" name="major_projects"></textarea></div>
				<div class="fv-field"><label for="milestones"><?php esc_html_e( 'Milestones', 'featured-voices' ); ?></label><textarea id="milestones" name="milestones"></textarea></div>
				<div class="fv-field"><label for="best_known_for"><?php esc_html_e( 'What are you best known for?', 'featured-voices' ); ?></label><textarea id="best_known_for" name="best_known_for"></textarea></div>
				<div class="fv-field"><label for="evidence_url"><?php esc_html_e( 'Source / evidence URL for material claims (optional)', 'featured-voices' ); ?></label><input type="url" id="evidence_url" name="evidence_url" /></div>
			</section>

			<!-- Step 4: Philosophy -->
			<section class="fv-step" data-step="4">
				<p class="fv-step-label"><?php esc_html_e( 'Step 4 of 7 — Philosophy', 'featured-voices' ); ?></p>
				<div class="fv-field"><label for="biggest_lesson"><?php esc_html_e( 'Biggest lesson', 'featured-voices' ); ?></label><textarea id="biggest_lesson" name="biggest_lesson"></textarea></div>
				<div class="fv-field"><label for="advice_newcomers"><?php esc_html_e( 'Advice to newcomers', 'featured-voices' ); ?></label><textarea id="advice_newcomers" name="advice_newcomers"></textarea></div>
				<div class="fv-field"><label for="leadership_philosophy"><?php esc_html_e( 'Leadership philosophy', 'featured-voices' ); ?></label><textarea id="leadership_philosophy" name="leadership_philosophy"></textarea></div>
				<div class="fv-field"><label for="professional_mindset"><?php esc_html_e( 'Professional mindset', 'featured-voices' ); ?></label><textarea id="professional_mindset" name="professional_mindset"></textarea></div>
			</section>

			<!-- Step 5: Media -->
			<section class="fv-step" data-step="5">
				<p class="fv-step-label"><?php esc_html_e( 'Step 5 of 7 — Media', 'featured-voices' ); ?></p>
				<div class="fv-field">
					<label for="main_portrait"><?php esc_html_e( 'Main portrait', 'featured-voices' ); ?></label>
					<div class="fv-upload-field" data-upload="main_portrait">
						<input type="file" id="main_portrait" name="main_portrait" accept="image/png,image/jpeg,image/webp" />
						<div class="fv-upload-filename"></div>
						<div class="fv-upload-progress"><div class="fv-upload-progress-bar"></div></div>
					</div>
				</div>
				<div class="fv-field">
					<label for="team_image"><?php esc_html_e( 'Team image', 'featured-voices' ); ?></label>
					<div class="fv-upload-field" data-upload="team_image">
						<input type="file" id="team_image" name="team_image" accept="image/png,image/jpeg,image/webp" />
						<div class="fv-upload-filename"></div>
						<div class="fv-upload-progress"><div class="fv-upload-progress-bar"></div></div>
					</div>
				</div>
				<div class="fv-field">
					<label for="achievement_image"><?php esc_html_e( 'Achievement / event image', 'featured-voices' ); ?></label>
					<div class="fv-upload-field" data-upload="achievement_image">
						<input type="file" id="achievement_image" name="achievement_image" accept="image/png,image/jpeg,image/webp" />
						<div class="fv-upload-filename"></div>
						<div class="fv-upload-progress"><div class="fv-upload-progress-bar"></div></div>
					</div>
				</div>
				<div class="fv-field">
					<label for="additional_images"><?php esc_html_e( 'Additional editorial photographs', 'featured-voices' ); ?></label>
					<div class="fv-upload-field" data-upload="additional_images">
						<input type="file" id="additional_images" name="additional_images[]" accept="image/png,image/jpeg,image/webp" multiple />
						<div class="fv-upload-filename"></div>
					</div>
				</div>
				<div class="fv-field"><label for="video_links"><?php esc_html_e( 'Video links (optional)', 'featured-voices' ); ?></label><input type="url" id="video_links" name="video_links" /></div>
			</section>

			<!-- Step 6: Expertise -->
			<section class="fv-step" data-step="6">
				<p class="fv-step-label"><?php esc_html_e( 'Step 6 of 7 — Expertise', 'featured-voices' ); ?></p>
				<div class="fv-field-row">
					<div class="fv-field"><label for="function"><?php esc_html_e( 'Function', 'featured-voices' ); ?></label><input type="text" id="function" name="function" /></div>
					<div class="fv-field"><label for="market"><?php esc_html_e( 'Market', 'featured-voices' ); ?></label><input type="text" id="market" name="market" /></div>
				</div>
				<div class="fv-field"><label for="expertise"><?php esc_html_e( 'Expertise (comma separated)', 'featured-voices' ); ?></label><input type="text" id="expertise" name="expertise" /></div>
				<div class="fv-field-row">
					<div class="fv-field"><label for="languages"><?php esc_html_e( 'Languages', 'featured-voices' ); ?></label><input type="text" id="languages" name="languages" /></div>
					<div class="fv-field"><label for="geographies"><?php esc_html_e( 'Geographies', 'featured-voices' ); ?></label><input type="text" id="geographies" name="geographies" /></div>
				</div>
				<div class="fv-field"><label for="specialist_topics"><?php esc_html_e( 'Specialist topics', 'featured-voices' ); ?></label><input type="text" id="specialist_topics" name="specialist_topics" /></div>
			</section>

			<!-- Step 7: Declaration -->
			<section class="fv-step" data-step="7">
				<p class="fv-step-label"><?php esc_html_e( 'Step 7 of 7 — Declaration', 'featured-voices' ); ?></p>
				<div class="fv-checkbox-field"><input type="checkbox" id="accuracy_confirmed" name="accuracy_confirmed" value="1" required /><label for="accuracy_confirmed"><?php esc_html_e( 'I confirm the information provided is accurate to the best of my knowledge.', 'featured-voices' ); ?></label></div>
				<div class="fv-checkbox-field"><input type="checkbox" id="permission_edit" name="permission_edit" value="1" required /><label for="permission_edit"><?php esc_html_e( 'I give Featured Voices permission to edit my answers for editorial presentation.', 'featured-voices' ); ?></label></div>
				<div class="fv-checkbox-field"><input type="checkbox" id="permission_publish" name="permission_publish" value="1" /><label for="permission_publish"><?php esc_html_e( 'I give permission to publish my profile if selected.', 'featured-voices' ); ?></label></div>
				<p class="fv-hint"><?php esc_html_e( 'Submission does not guarantee publication. Our editorial team reviews every profile before anything goes live.', 'featured-voices' ); ?></p>
			</section>

			<div class="fv-step-nav">
				<button type="button" class="fv-btn fv-btn-outline" id="fv-gf-back"><?php esc_html_e( 'Back', 'featured-voices' ); ?></button>
				<button type="button" class="fv-btn fv-btn-primary" id="fv-gf-next"><?php esc_html_e( 'Continue', 'featured-voices' ); ?></button>
				<button type="submit" class="fv-btn fv-btn-primary" id="fv-gf-submit" style="display:none;"><?php esc_html_e( 'Submit for Review', 'featured-voices' ); ?></button>
			</div>
		</form>

		<div id="fv-gf-confirmation" class="fv-confirmation" style="display:none;">
			<h2><?php esc_html_e( 'Thank you.', 'featured-voices' ); ?></h2>
			<p id="fv-gf-confirmation-message"></p>
			<div class="fv-reference-code" id="fv-gf-reference"></div>
		</div>

		<div id="fv-gf-error" class="fv-field-error" style="display:none;text-align:center;margin-top:16px;"></div>
	</div>
</div>
<?php get_footer(); ?>
