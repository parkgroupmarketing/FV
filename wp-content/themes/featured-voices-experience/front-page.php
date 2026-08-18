<?php
/**
 * Homepage - the Featured Voices live screening engine.
 *
 * Exactly one immersive experience plus navigation. No headline, intro
 * paragraph, cards, statistics strip or footer around it - the funnel
 * itself is the entire homepage.
 */
get_header();
?>

<section class="fvx-hero" id="fvx-hero-stage" role="img"
	aria-label="<?php esc_attr_e( 'A live visualization: many Dubai real estate profile signals continuously enter and are editorially screened by Featured Voices; a small number emerge as verified, featured profiles.', 'featured-voices-experience' ); ?>">

	<div class="fvx-hero-rays" aria-hidden="true">
		<svg viewBox="0 0 1000 1000" preserveAspectRatio="none">
			<circle cx="470" cy="500" r="230" />
			<circle cx="470" cy="500" r="340" />
			<line x1="470" y1="500" x2="60" y2="120" />
			<line x1="470" y1="500" x2="20" y2="500" />
			<line x1="470" y1="500" x2="60" y2="880" />
			<line x1="470" y1="500" x2="300" y2="60" />
			<line x1="470" y1="500" x2="300" y2="940" />
		</svg>
	</div>

	<div class="fvx-hero-stat fvx-hero-stat--left" aria-hidden="true">
		<span class="fvx-hero-stat-dot"></span>
		<span>
			<span class="fvx-hero-stat-label"><?php esc_html_e( 'Profile Signals', 'featured-voices-experience' ); ?></span>
			<span class="fvx-hero-stat-value" id="fvx-stat-signals">24</span>
		</span>
	</div>
	<div class="fvx-hero-stat fvx-hero-stat--right" aria-hidden="true">
		<span class="fvx-hero-stat-dot"></span>
		<span>
			<span class="fvx-hero-stat-label"><?php esc_html_e( 'Selected Voices', 'featured-voices-experience' ); ?></span>
			<span class="fvx-hero-stat-value" id="fvx-stat-selected">00</span>
		</span>
	</div>

	<div id="fvx-hero-field" class="fvx-hero-field" aria-hidden="true"></div>

	<div class="fvx-hero-core" aria-hidden="true">
		<span class="fvx-core-ring fvx-core-ring--2"></span>
		<span class="fvx-core-ring fvx-core-ring--1"></span>
		<span class="fvx-core-pulse"></span>
		<span class="fvx-core-pulse"></span>
		<span class="fvx-core-scan" id="fvx-core-scan"></span>
		<span class="fvx-core-mark-wrap" id="fvx-core-mark"><?php echo fvx_bookmark_mark(); ?></span>
		<span class="fvx-core-label"><?php esc_html_e( 'Editorial Screening', 'featured-voices-experience' ); ?></span>
	</div>

	<div id="fvx-hero-output" class="fvx-hero-output" aria-hidden="true"></div>

	<p id="fvx-hero-live" class="fvx-visually-hidden" aria-live="polite"></p>

	<div class="fvx-hero-caption" aria-hidden="true">
		<span><i class="dot-received"></i><?php esc_html_e( 'Received', 'featured-voices-experience' ); ?></span>
		<span><i class="dot-screening"></i><?php esc_html_e( 'Screening', 'featured-voices-experience' ); ?></span>
		<span><i class="dot-verified"></i><?php esc_html_e( 'Verified', 'featured-voices-experience' ); ?></span>
	</div>

	<noscript>
		<div class="fvx-container" style="position:relative;padding-top:160px;text-align:center;">
			<p><?php esc_html_e( 'Featured Voices is a curated Dubai real estate people intelligence platform.', 'featured-voices-experience' ); ?></p>
			<p><a class="fvx-btn fvx-btn-red" href="<?php echo esc_url( home_url( '/people/' ) ); ?>"><?php esc_html_e( 'Browse People', 'featured-voices-experience' ); ?></a></p>
		</div>
	</noscript>
</section>

<?php get_footer(); ?>
