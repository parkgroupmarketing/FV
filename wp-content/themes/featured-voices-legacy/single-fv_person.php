<?php
/**
 * Person profile detail page: a permanent recognition page. Strongest
 * verified achievement and editorial story first, then structured career,
 * expertise and related intelligence.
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
$portrait   = get_the_post_thumbnail_url( $person_id, 'large' );

$related_articles = get_posts(
	array(
		'post_type'      => 'fv_article',
		'post_status'    => 'publish',
		'meta_key'       => 'fv_person_id',
		'meta_value'     => $person_id,
		'posts_per_page' => 6,
	)
);
?>

<article class="fv-profile-hero">
	<div class="fv-container fv-profile-hero-inner">
		<div class="fv-profile-portrait" style="<?php echo $portrait ? 'background-image:url(' . esc_url( $portrait ) . ')' : ''; ?>" role="img" aria-label="<?php the_title_attribute(); ?>"></div>
		<div class="fv-profile-identity">
			<h1><?php the_title(); ?></h1>
			<p class="fv-profile-role">
				<?php echo esc_html( $position ); ?>
				<?php if ( $company_id ) : ?>
					· <a href="<?php echo esc_url( get_permalink( $company_id ) ); ?>"><?php echo esc_html( get_the_title( $company_id ) ); ?></a>
				<?php endif; ?>
				<?php if ( $experience ) : ?> · <?php echo esc_html( $experience ); ?><?php endif; ?>
			</p>
			<div class="fv-profile-meta-row"><?php echo fv_verification_badge( $status ); ?></div>
			<?php if ( $headline ) : ?><p class="fv-profile-headline"><?php echo esc_html( $headline ); ?></p><?php endif; ?>
			<?php if ( $linkedin || $instagram || $video ) : ?>
				<div class="fv-profile-social">
					<?php if ( $linkedin ) : ?><a href="<?php echo esc_url( $linkedin ); ?>" target="_blank" rel="noopener">LinkedIn</a><?php endif; ?>
					<?php if ( $instagram ) : ?><a href="https://instagram.com/<?php echo esc_attr( ltrim( $instagram, '@' ) ); ?>" target="_blank" rel="noopener">Instagram</a><?php endif; ?>
					<?php if ( $video ) : ?><a href="<?php echo esc_url( $video ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Watch / Listen', 'featured-voices' ); ?></a><?php endif; ?>
				</div>
			<?php endif; ?>
		</div>
	</div>
</article>

<div class="fv-container fv-profile-body">
	<div class="fv-profile-article">
		<?php if ( $bio ) : ?>
			<h2><?php esc_html_e( 'Profile Summary', 'featured-voices' ); ?></h2>
			<?php echo fv_esc_multiline( $bio ); ?>
		<?php endif; ?>

		<?php if ( $story ) : ?>
			<h2><?php esc_html_e( 'The Untold Story', 'featured-voices' ); ?></h2>
			<?php
			foreach ( array_filter( explode( "\n\n", $story ) ) as $para ) {
				echo '<p>' . esc_html( $para ) . '</p>';
			}
			?>
		<?php endif; ?>

		<?php if ( ! empty( $quotes ) ) : ?>
			<?php foreach ( $quotes as $q ) : ?>
				<blockquote class="fv-profile-quote">&ldquo;<?php echo esc_html( $q ); ?>&rdquo;</blockquote>
			<?php endforeach; ?>
		<?php endif; ?>

		<?php if ( ! empty( $timeline ) ) : ?>
			<h2><?php esc_html_e( 'Career Journey', 'featured-voices' ); ?></h2>
			<ul class="fv-timeline">
				<?php foreach ( $timeline as $item ) : ?><li><?php echo esc_html( $item ); ?></li><?php endforeach; ?>
			</ul>
		<?php endif; ?>

		<?php if ( ! empty( $achievements ) ) : ?>
			<h2><?php esc_html_e( 'Key Achievements', 'featured-voices' ); ?></h2>
			<ul class="fv-achievement-list">
				<?php foreach ( $achievements as $a ) : ?><li><?php echo esc_html( $a ); ?></li><?php endforeach; ?>
			</ul>
		<?php endif; ?>

		<?php if ( $note ) : ?>
			<h2><?php esc_html_e( 'Personal Note', 'featured-voices' ); ?></h2>
			<p><?php echo esc_html( $note ); ?></p>
		<?php endif; ?>
	</div>

	<aside class="fv-profile-sidebar">
		<?php if ( ! empty( $expertise ) ) : ?>
			<div class="fv-sidebar-card">
				<h3><?php esc_html_e( 'Expertise', 'featured-voices' ); ?></h3>
				<?php foreach ( $expertise as $tag ) : ?><span class="fv-card-tag"><?php echo esc_html( $tag ); ?></span><?php endforeach; ?>
			</div>
		<?php endif; ?>

		<?php if ( ! empty( $markets ) ) : ?>
			<div class="fv-sidebar-card">
				<h3><?php esc_html_e( 'Market / Geography', 'featured-voices' ); ?></h3>
				<?php foreach ( $markets as $tag ) : ?><span class="fv-card-tag"><?php echo esc_html( $tag ); ?></span><?php endforeach; ?>
			</div>
		<?php endif; ?>

		<?php if ( $related_articles ) : ?>
			<div class="fv-sidebar-card">
				<h3><?php esc_html_e( 'Related Stories', 'featured-voices' ); ?></h3>
				<ul class="fv-related-list">
					<?php foreach ( $related_articles as $a ) : ?>
						<li><a href="<?php echo esc_url( get_permalink( $a ) ); ?>"><?php echo esc_html( $a->post_title ); ?></a></li>
					<?php endforeach; ?>
				</ul>
			</div>
		<?php endif; ?>

		<div class="fv-sidebar-card">
			<h3><?php esc_html_e( 'Featured Voices', 'featured-voices' ); ?></h3>
			<p style="font-size:13px;color:var(--fv-charcoal-soft);"><?php esc_html_e( 'This profile has been editorially reviewed and approved for publication. No comments, likes or messaging - Featured Voices is a curation and editorial platform, not a social network.', 'featured-voices' ); ?></p>
			<div class="fv-cta-row">
				<a class="fv-btn fv-btn-outline" href="<?php echo esc_url( home_url( '/update-profile/?profile=' . rawurlencode( get_permalink( $person_id ) ) ) ); ?>"><?php esc_html_e( 'Request an Update', 'featured-voices' ); ?></a>
			</div>
		</div>
	</aside>
</div>

<?php get_footer(); ?>
