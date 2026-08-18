<?php
/**
 * People - a people intelligence interface, not a card-grid archive page.
 */
get_header();
$categories = fv_person_primary_categories();
?>

<div class="fvx-people-hero fvx-container">
	<span class="fvx-eyebrow" data-fvx-reveal><?php esc_html_e( 'The Featured Voices Record', 'featured-voices-experience' ); ?></span>
	<h1 data-fvx-reveal><?php esc_html_e( 'People', 'featured-voices-experience' ); ?></h1>
	<p><?php esc_html_e( 'Search the professionals shaping Dubai real estate. Every profile here has been editorially screened and approved - this is a curated record, not an open directory.', 'featured-voices-experience' ); ?></p>
</div>

<div class="fvx-container">
	<div class="fvx-filter-field" id="fvx-people-filters">
		<div class="fvx-filter-row-top">
			<div class="fvx-search-field">
				<label for="fvx-people-search"><?php esc_html_e( 'Search by person, position, company, or expertise', 'featured-voices-experience' ); ?></label>
				<input type="search" id="fvx-people-search" placeholder="<?php esc_attr_e( 'Start typing sales, marketing, recruitment…', 'featured-voices-experience' ); ?>" />
			</div>
			<div class="fvx-sort-field">
				<label for="fvx-people-sort"><?php esc_html_e( 'Sort Voices', 'featured-voices-experience' ); ?></label>
				<select id="fvx-people-sort">
					<option value="featured"><?php esc_html_e( 'Featured', 'featured-voices-experience' ); ?></option>
					<option value="az"><?php esc_html_e( 'A - Z', 'featured-voices-experience' ); ?></option>
					<option value="newest"><?php esc_html_e( 'Newest', 'featured-voices-experience' ); ?></option>
				</select>
			</div>
		</div>
		<div class="fvx-tabs" id="fvx-people-tabs" role="group" aria-label="<?php esc_attr_e( 'Filter by category', 'featured-voices-experience' ); ?>">
			<button type="button" class="fvx-tab is-active" data-category=""><?php esc_html_e( 'All Voices', 'featured-voices-experience' ); ?></button>
			<?php foreach ( $categories as $slug => $label ) : ?>
				<button type="button" class="fvx-tab" data-category="<?php echo esc_attr( $slug ); ?>"><?php echo esc_html( $label ); ?></button>
			<?php endforeach; ?>
		</div>
	</div>

	<div class="fvx-result-meta" id="fvx-people-meta" aria-live="polite"></div>

	<div class="fvx-people-grid" id="fvx-people-grid">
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
			<div class="fvx-empty-state">
				<h3><?php esc_html_e( 'No profiles are published yet.', 'featured-voices-experience' ); ?></h3>
				<p><?php esc_html_e( 'Check back soon, or ask an admin to enable Development Mode preview.', 'featured-voices-experience' ); ?></p>
			</div>
			<?php
		endif;
		?>
	</div>

	<div class="fvx-pagination" id="fvx-people-pagination"></div>
</div>

<?php get_footer(); ?>
