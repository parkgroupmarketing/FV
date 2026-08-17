<?php
/**
 * People discovery portal - a structured industry intelligence directory.
 * Server-renders an initial, crawlable set of profiles; JS then takes over
 * for instant AJAX/fetch filtering with URL-shareable state.
 */
get_header();

$categories = fv_person_primary_categories();
?>

<div class="fv-directory fv-container">
	<div class="fv-directory-head">
		<h1><?php esc_html_e( 'People', 'featured-voices' ); ?></h1>
		<p><?php esc_html_e( 'Search and filter the professionals shaping Dubai real estate - editorially curated, not open-entry.', 'featured-voices' ); ?></p>
	</div>

	<div class="fv-filter-bar" id="fv-people-filters">
		<div class="fv-filter-row">
			<div class="fv-filter-search">
				<label class="fv-visually-hidden" for="fv-people-search"><?php esc_html_e( 'Search people', 'featured-voices' ); ?></label>
				<input type="search" id="fv-people-search" placeholder="<?php esc_attr_e( 'Search by name, role or company…', 'featured-voices' ); ?>" />
			</div>
			<select class="fv-filter-select" id="fv-people-company">
				<option value=""><?php esc_html_e( 'All companies', 'featured-voices' ); ?></option>
			</select>
			<select class="fv-filter-select" id="fv-people-status">
				<option value=""><?php esc_html_e( 'All profiles', 'featured-voices' ); ?></option>
				<option value="featured"><?php esc_html_e( 'Featured', 'featured-voices' ); ?></option>
				<option value="verified"><?php esc_html_e( 'Verified', 'featured-voices' ); ?></option>
				<option value="newly_added"><?php esc_html_e( 'Newly Added', 'featured-voices' ); ?></option>
			</select>
		</div>
		<div class="fv-filter-row" id="fv-people-categories" role="group" aria-label="<?php esc_attr_e( 'Filter by category', 'featured-voices' ); ?>">
			<button type="button" class="fv-chip-btn is-active" data-category="">
				<?php esc_html_e( 'All', 'featured-voices' ); ?>
			</button>
			<?php foreach ( $categories as $slug => $label ) : ?>
				<button type="button" class="fv-chip-btn" data-category="<?php echo esc_attr( $slug ); ?>"><?php echo esc_html( $label ); ?></button>
			<?php endforeach; ?>
		</div>
		<div class="fv-filter-row" id="fv-people-expertise" role="group" aria-label="<?php esc_attr_e( 'Filter by expertise', 'featured-voices' ); ?>"></div>
	</div>

	<div class="fv-result-meta" id="fv-people-meta" aria-live="polite"></div>

	<div class="fv-grid-cards" id="fv-people-grid">
		<?php
		$initial = new WP_Query(
			array(
				'post_type'      => 'fv_person',
				'post_status'    => 'publish',
				'posts_per_page' => 12,
				'orderby'        => 'title',
				'order'          => 'ASC',
			)
		);
		if ( $initial->have_posts() ) :
			while ( $initial->have_posts() ) :
				$initial->the_post();
				get_template_part( 'template-parts/card', 'person' );
			endwhile;
			wp_reset_postdata();
		else :
			?>
			<div class="fv-empty-state">
				<p><?php esc_html_e( 'No profiles are published yet. Check back soon.', 'featured-voices' ); ?></p>
			</div>
			<?php
		endif;
		?>
	</div>

	<div class="fv-pagination" id="fv-people-pagination"></div>
</div>

<?php get_footer(); ?>
