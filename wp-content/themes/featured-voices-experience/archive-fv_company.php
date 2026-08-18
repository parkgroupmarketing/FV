<?php
/**
 * NOTE: carried over unchanged from featured-voices-legacy for now (legacy
 * CSS/JS enqueued in functions.php). Companies gets its own dedicated
 * visual identity in the next redesign pass, after Home / People / Profile
 * are approved - see the build-order note in page-get-featured.php.
 *
 * Companies discovery portal - same instant-filter model as People.
 */
get_header();
$types = fv_company_categories();
?>

<div class="fv-directory fv-container">
	<div class="fv-directory-head">
		<h1><?php esc_html_e( 'Companies', 'featured-voices' ); ?></h1>
		<p><?php esc_html_e( 'The organizations shaping Dubai real estate, automatically connected to their people and stories.', 'featured-voices' ); ?></p>
	</div>

	<div class="fv-filter-bar" id="fv-companies-filters">
		<div class="fv-filter-row">
			<div class="fv-filter-search">
				<label class="fv-visually-hidden" for="fv-companies-search"><?php esc_html_e( 'Search companies', 'featured-voices' ); ?></label>
				<input type="search" id="fv-companies-search" placeholder="<?php esc_attr_e( 'Search companies…', 'featured-voices' ); ?>" />
			</div>
		</div>
		<div class="fv-filter-row" id="fv-companies-types" role="group" aria-label="<?php esc_attr_e( 'Filter by company type', 'featured-voices' ); ?>">
			<button type="button" class="fv-chip-btn is-active" data-type=""><?php esc_html_e( 'All', 'featured-voices' ); ?></button>
			<?php foreach ( $types as $slug => $label ) : ?>
				<button type="button" class="fv-chip-btn" data-type="<?php echo esc_attr( $slug ); ?>"><?php echo esc_html( $label ); ?></button>
			<?php endforeach; ?>
		</div>
	</div>

	<div class="fv-result-meta" id="fv-companies-meta" aria-live="polite"></div>

	<div class="fv-grid-cards" id="fv-companies-grid">
		<?php
		$initial = new WP_Query(
			array(
				'post_type'      => 'fv_company',
				'post_status'    => 'publish',
				'posts_per_page' => 12,
				'orderby'        => 'title',
				'order'          => 'ASC',
			)
		);
		if ( $initial->have_posts() ) :
			while ( $initial->have_posts() ) :
				$initial->the_post();
				get_template_part( 'template-parts/card', 'company' );
			endwhile;
			wp_reset_postdata();
		else :
			?>
			<div class="fv-empty-state"><p><?php esc_html_e( 'No companies are published yet.', 'featured-voices' ); ?></p></div>
			<?php
		endif;
		?>
	</div>

	<div class="fv-pagination" id="fv-companies-pagination"></div>
</div>

<?php get_footer(); ?>
