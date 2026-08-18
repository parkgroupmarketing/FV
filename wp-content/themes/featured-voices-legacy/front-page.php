<?php
/**
 * Homepage: the signature live filtration engine. Intentionally just the
 * navigation (from header.php) plus one continuous full-screen screening
 * visualization - no hero headline, card grid, stats strip or extra
 * homepage sections, per the locked product principle.
 */
get_header();
?>

<div class="fv-hero-wrap">
	<p class="fv-hero-caption">
		<?php esc_html_e( 'Continuously screening the people shaping Dubai real estate', 'featured-voices' ); ?>
		<span class="fv-dot">•</span>
		<?php esc_html_e( 'Featured Voices', 'featured-voices' ); ?>
	</p>

	<div id="fv-hero" class="fv-hero" role="img" aria-label="<?php esc_attr_e( 'An animated visualization of profiles entering, being editorially screened, and a smaller number emerging as Featured Voices verified profiles.', 'featured-voices' ); ?>">
		<div id="fv-hero-stream" class="fv-hero-stream" aria-hidden="true"></div>

		<div class="fv-hero-center" aria-hidden="true">
			<div class="fv-scan-line" id="fv-hero-scan-line"></div>
			<div class="fv-hero-rings"><span></span><span></span><span></span></div>
			<div class="fv-hero-mark" id="fv-hero-mark"><?php echo fv_get_bookmark_mark(); ?></div>
		</div>

		<div id="fv-hero-output" class="fv-hero-output" aria-hidden="true"></div>
	</div>

	<p id="fv-hero-live" class="fv-visually-hidden" aria-live="polite"></p>

	<noscript>
		<div class="fv-container" style="padding:40px 24px;text-align:center;">
			<p><?php esc_html_e( 'Featured Voices is a curated Dubai real estate people intelligence platform.', 'featured-voices' ); ?></p>
			<p><a class="fv-btn fv-btn-primary" href="<?php echo esc_url( home_url( '/people/' ) ); ?>"><?php esc_html_e( 'Browse People', 'featured-voices' ); ?></a></p>
		</div>
	</noscript>
</div>

<?php get_footer(); ?>
