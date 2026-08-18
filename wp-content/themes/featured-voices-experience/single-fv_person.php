<?php
/**
 * Individual Featured Voice - a premium, interactive editorial profile.
 */
get_header();
the_post();

$person_id  = get_the_ID();
$company_id = (int) get_post_meta( $person_id, 'fv_company_id', true );
$position   = get_post_meta( $person_id, 'fv_position', true );
$experience = get_post_meta( $person_id, 'fv_experience_label', true );
$status     = get_post_meta( $person_id, 'fv_verification_status', true ) ?: 'newly_added';
$headline   = get_post_meta( $person_id, 'fv_headline_recommended', true );
$story      = get_post_meta( $person_id, 'fv_untold_story', true );
$bio        = get_post_meta( $person_id, 'fv_bio', true );
$note       = get_post_meta( $person_id, 'fv_personal_note', true );
$quotes     = fv_json_meta( $person_id, 'fv_quotes', array() );
$timeline   = fv_json_meta( $person_id, 'fv_career_history', array() );
$achievements = fv_json_meta( $person_id, 'fv_achievements', array() );
$expertise  = wp_get_post_terms( $person_id, 'fv_expertise', array( 'fields' => 'names' ) );
$markets    = wp_get_post_terms( $person_id, 'fv_market', array( 'fields' => 'names' ) );
$linkedin   = get_post_meta( $person_id, 'fv_linkedin', true );
$instagram  = get_post_meta( $person_id, 'fv_instagram', true );
$video      = get_post_meta( $person_id, 'fv_video_url', true );
$portrait   = fvx_person_portrait_url( $person_id, 'large' );

$stat_source = $headline ?: ( $achievements[0] ?? '' );
$stat        = fvx_extract_stat( $stat_source );

$related_articles = get_posts(
	array(
		'post_type'      => 'fv_article',
		'post_status'    => 'publish',
		'meta_key'       => 'fv_person_id',
		'meta_value'     => $person_id,
		'posts_per_page' => 6,
	)
);

$related_people = $company_id ? get_posts(
	array(
		'post_type'      => 'fv_person',
		'post_status'    => 'publish',
		'meta_key'       => 'fv_company_id',
		'meta_value'     => $company_id,
		'post__not_in'   => array( $person_id ),
		'posts_per_page' => 4,
	)
) : array();
?>

<article class="fvx-container fvx-profile-hero">
	<div class="fvx-profile-hero-grid">
		<div class="fvx-profile-portrait-frame" data-fvx-portrait>
			<img src="<?php echo fvx_portrait_src( $portrait ); ?>" alt="<?php the_title_attribute(); ?>" />
			<?php if ( 'newly_added' !== $status ) : ?>
				<span class="fvx-profile-verified-chip"><?php echo fvx_verified_check_svg(); ?><?php echo esc_html( 'featured' === $status ? __( 'Featured', 'featured-voices-experience' ) : __( 'Verified', 'featured-voices-experience' ) ); ?></span>
			<?php endif; ?>
		</div>
		<div class="fvx-profile-identity">
			<span class="fvx-eyebrow" data-fvx-reveal><?php esc_html_e( 'Featured Voice', 'featured-voices-experience' ); ?></span>
			<h1 data-fvx-reveal><?php the_title(); ?></h1>
			<p class="fvx-profile-role"><?php echo esc_html( $position ); ?><?php if ( $company_id ) : ?> · <a href="<?php echo esc_url( get_permalink( $company_id ) ); ?>" data-fvx-link><?php echo esc_html( get_the_title( $company_id ) ); ?></a><?php endif; ?></p>
			<?php if ( $experience ) : ?><p class="fvx-profile-experience"><?php echo esc_html( $experience ); ?></p><?php endif; ?>

			<?php if ( $linkedin || $instagram || $video ) : ?>
				<div class="fvx-profile-social">
					<?php if ( $linkedin ) : ?><a href="<?php echo esc_url( $linkedin ); ?>" target="_blank" rel="noopener">LinkedIn</a><?php endif; ?>
					<?php if ( $instagram ) : ?><a href="https://instagram.com/<?php echo esc_attr( ltrim( $instagram, '@' ) ); ?>" target="_blank" rel="noopener">Instagram</a><?php endif; ?>
					<?php if ( $video ) : ?><a href="<?php echo esc_url( $video ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Watch / Listen', 'featured-voices-experience' ); ?></a><?php endif; ?>
				</div>
			<?php endif; ?>
		</div>
	</div>

	<?php if ( $stat ) : ?>
		<div class="fvx-stat-band" data-fvx-reveal-scroll>
			<div class="fvx-stat-number"><?php echo esc_html( $stat ); ?></div>
			<?php if ( $headline ) : ?><div class="fvx-stat-caption"><?php echo esc_html( $headline ); ?></div><?php endif; ?>
		</div>
	<?php elseif ( $headline ) : ?>
		<p class="fvx-headline-only" data-fvx-reveal-scroll><?php echo esc_html( $headline ); ?></p>
	<?php endif; ?>
</article>

<div class="fvx-container fvx-profile-body">
	<div class="fvx-profile-main">

		<?php if ( $bio ) : ?>
			<section class="fvx-profile-section" data-fvx-reveal-scroll>
				<div class="fvx-section-label"><?php esc_html_e( 'Profile Summary', 'featured-voices-experience' ); ?></div>
				<?php foreach ( array_filter( explode( "\n\n", $bio ) ) as $para ) : ?>
					<p><?php echo esc_html( $para ); ?></p>
				<?php endforeach; ?>
			</section>
		<?php endif; ?>

		<?php if ( $story ) : ?>
			<section class="fvx-profile-section" data-fvx-reveal-scroll>
				<div class="fvx-section-label"><?php esc_html_e( 'The Untold Story', 'featured-voices-experience' ); ?></div>
				<h2><?php esc_html_e( 'Untold Story', 'featured-voices-experience' ); ?></h2>
				<?php foreach ( array_filter( explode( "\n\n", $story ) ) as $para ) : ?>
					<p><?php echo esc_html( $para ); ?></p>
				<?php endforeach; ?>
			</section>
		<?php endif; ?>

		<?php if ( ! empty( $timeline ) ) : ?>
			<section class="fvx-profile-section" data-fvx-reveal-scroll>
				<div class="fvx-section-label"><?php esc_html_e( 'Career Journey', 'featured-voices-experience' ); ?></div>
				<h2><?php esc_html_e( 'Career Journey', 'featured-voices-experience' ); ?></h2>
				<ul class="fvx-timeline">
					<?php foreach ( $timeline as $item ) : ?><li><?php echo esc_html( $item ); ?></li><?php endforeach; ?>
				</ul>
			</section>
		<?php endif; ?>

		<?php if ( ! empty( $achievements ) ) : ?>
			<section class="fvx-profile-section" data-fvx-reveal-scroll>
				<div class="fvx-section-label"><?php esc_html_e( 'Achievements', 'featured-voices-experience' ); ?></div>
				<h2><?php esc_html_e( 'Achievements', 'featured-voices-experience' ); ?></h2>
				<div class="fvx-achievement-grid">
					<?php foreach ( $achievements as $a ) : ?><div class="fvx-achievement-item"><?php echo esc_html( $a ); ?></div><?php endforeach; ?>
				</div>
			</section>
		<?php endif; ?>

		<?php if ( ! empty( $quotes ) || $note ) : ?>
			<section class="fvx-profile-section" data-fvx-reveal-scroll>
				<div class="fvx-section-label"><?php esc_html_e( 'Philosophy', 'featured-voices-experience' ); ?></div>
				<h2><?php esc_html_e( 'Philosophy & Quotes', 'featured-voices-experience' ); ?></h2>
				<?php foreach ( $quotes as $q ) : ?>
					<blockquote class="fvx-pullquote">&ldquo;<?php echo esc_html( $q ); ?>&rdquo;</blockquote>
				<?php endforeach; ?>
				<?php if ( $note ) : ?><p><?php echo esc_html( $note ); ?></p><?php endif; ?>
			</section>
		<?php endif; ?>

		<?php if ( $related_articles ) : ?>
			<section class="fvx-profile-section" data-fvx-reveal-scroll>
				<div class="fvx-section-label"><?php esc_html_e( 'Industry Voices', 'featured-voices-experience' ); ?></div>
				<h2><?php esc_html_e( 'Related Stories', 'featured-voices-experience' ); ?></h2>
				<ul class="fvx-timeline">
					<?php foreach ( $related_articles as $a ) : ?>
						<li><a href="<?php echo esc_url( get_permalink( $a ) ); ?>" data-fvx-link><?php echo esc_html( $a->post_title ); ?></a></li>
					<?php endforeach; ?>
				</ul>
			</section>
		<?php endif; ?>
	</div>

	<aside class="fvx-profile-sidebar">
		<?php if ( $company_id ) : ?>
			<div class="fvx-side-card">
				<h3><?php esc_html_e( 'Company', 'featured-voices-experience' ); ?></h3>
				<a class="fvx-company-card" href="<?php echo esc_url( get_permalink( $company_id ) ); ?>" data-fvx-link>
					<strong><?php echo esc_html( get_the_title( $company_id ) ); ?></strong>
					<span><?php esc_html_e( 'View company profile', 'featured-voices-experience' ); ?></span>
				</a>
			</div>
		<?php endif; ?>

		<?php if ( ! empty( $expertise ) ) : ?>
			<div class="fvx-side-card">
				<h3><?php esc_html_e( 'Expertise', 'featured-voices-experience' ); ?></h3>
				<div class="fvx-side-tags"><?php foreach ( $expertise as $tag ) : ?><span class="fvx-side-tag"><?php echo esc_html( $tag ); ?></span><?php endforeach; ?></div>
			</div>
		<?php endif; ?>

		<?php if ( ! empty( $markets ) ) : ?>
			<div class="fvx-side-card">
				<h3><?php esc_html_e( 'Market', 'featured-voices-experience' ); ?></h3>
				<div class="fvx-side-tags"><?php foreach ( $markets as $tag ) : ?><span class="fvx-side-tag"><?php echo esc_html( $tag ); ?></span><?php endforeach; ?></div>
			</div>
		<?php endif; ?>

		<?php if ( $related_people ) : ?>
			<div class="fvx-side-card">
				<h3><?php esc_html_e( 'People Moves', 'featured-voices-experience' ); ?></h3>
				<?php foreach ( $related_people as $rp ) : ?>
					<a class="fvx-related-person" href="<?php echo esc_url( get_permalink( $rp ) ); ?>" data-fvx-link>
						<img src="<?php echo esc_url( fvx_person_portrait_url( $rp->ID, 'thumbnail' ) ); ?>" alt="" />
						<span><span><?php echo esc_html( $rp->post_title ); ?></span><small><?php echo esc_html( get_post_meta( $rp->ID, 'fv_position', true ) ); ?></small></span>
					</a>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>

		<div class="fvx-side-card fvx-update-cta">
			<h3><?php esc_html_e( 'Keep This Record Accurate', 'featured-voices-experience' ); ?></h3>
			<a class="fvx-btn fvx-btn-outline" href="<?php echo esc_url( home_url( '/update-profile/?profile=' . rawurlencode( get_permalink( $person_id ) ) ) ); ?>" data-fvx-link><?php esc_html_e( 'Request an Update', 'featured-voices-experience' ); ?></a>
		</div>
	</aside>
</div>

<?php get_footer(); ?>
