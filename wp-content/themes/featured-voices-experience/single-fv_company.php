<?php
/**
 * Company detail page: automatically aggregates leadership, people and
 * related articles - no duplicate admin data entry.
 */
get_header();
the_post();

$company_id = get_the_ID();
$website    = get_post_meta( $company_id, 'fv_website', true );
$logo       = get_the_post_thumbnail_url( $company_id, 'large' );
$types      = wp_get_post_terms( $company_id, 'fv_company_type', array( 'fields' => 'names' ) );

$people = get_posts(
	array(
		'post_type'      => 'fv_person',
		'post_status'    => 'publish',
		'meta_key'       => 'fv_company_id',
		'meta_value'     => $company_id,
		'posts_per_page' => 50,
		'orderby'        => 'title',
		'order'          => 'ASC',
	)
);

$articles = get_posts(
	array(
		'post_type'      => 'fv_article',
		'post_status'    => 'publish',
		'meta_key'       => 'fv_company_id',
		'meta_value'     => $company_id,
		'posts_per_page' => 20,
	)
);
?>

<article class="fv-profile-hero">
	<div class="fv-container fv-profile-hero-inner">
		<div class="fv-profile-portrait" style="border-radius:16px;<?php echo $logo ? 'background-image:url(' . esc_url( $logo ) . ')' : ''; ?>" role="img" aria-label="<?php the_title_attribute(); ?>"></div>
		<div class="fv-profile-identity">
			<h1><?php the_title(); ?></h1>
			<?php if ( ! empty( $types ) ) : ?>
				<p class="fv-profile-role"><?php echo esc_html( implode( ' · ', $types ) ); ?></p>
			<?php endif; ?>
			<?php if ( $website ) : ?>
				<div class="fv-profile-social"><a href="<?php echo esc_url( $website ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Visit Website', 'featured-voices' ); ?></a></div>
			<?php endif; ?>
		</div>
	</div>
</article>

<div class="fv-container fv-profile-body">
	<div class="fv-profile-article">
		<?php if ( get_the_content() ) : ?>
			<h2><?php esc_html_e( 'About', 'featured-voices' ); ?></h2>
			<?php the_content(); ?>
		<?php endif; ?>

		<h2><?php esc_html_e( 'People at ', 'featured-voices' ); ?><?php the_title(); ?></h2>
		<?php if ( $people ) : ?>
			<div class="fv-grid-cards">
				<?php foreach ( $people as $p ) : setup_postdata( $p ); ?>
					<?php get_template_part( 'template-parts/card', 'person' ); ?>
				<?php endforeach; wp_reset_postdata(); ?>
			</div>
		<?php else : ?>
			<p><?php esc_html_e( 'No featured people linked yet.', 'featured-voices' ); ?></p>
		<?php endif; ?>
	</div>

	<aside class="fv-profile-sidebar">
		<?php if ( $articles ) : ?>
			<div class="fv-sidebar-card">
				<h3><?php esc_html_e( 'Related Stories', 'featured-voices' ); ?></h3>
				<ul class="fv-related-list">
					<?php foreach ( $articles as $a ) : ?>
						<li><a href="<?php echo esc_url( get_permalink( $a ) ); ?>"><?php echo esc_html( $a->post_title ); ?></a></li>
					<?php endforeach; ?>
				</ul>
			</div>
		<?php endif; ?>
	</aside>
</div>

<?php get_footer(); ?>
