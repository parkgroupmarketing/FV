<?php
$company_id = get_the_ID();
$types      = wp_get_post_terms( $company_id, 'fv_company_type', array( 'fields' => 'names' ) );
$logo       = get_the_post_thumbnail_url( $company_id, 'medium' );
$people_count = count(
	get_posts(
		array(
			'post_type'      => 'fv_person',
			'post_status'    => 'publish',
			'meta_key'       => 'fv_company_id',
			'meta_value'     => $company_id,
			'posts_per_page' => -1,
			'fields'         => 'ids',
		)
	)
);
?>
<a class="fv-card-company" href="<?php the_permalink(); ?>">
	<div class="fv-card-top">
		<span class="fv-card-logo" style="<?php echo $logo ? 'background-image:url(' . esc_url( $logo ) . ')' : ''; ?>"></span>
		<div>
			<h3 class="fv-card-name"><?php the_title(); ?></h3>
			<div class="fv-card-role">
				<?php
				printf(
					/* translators: %d: number of people */
					esc_html( _n( '%d featured person', '%d featured people', $people_count, 'featured-voices' ) ),
					(int) $people_count
				);
				?>
			</div>
		</div>
	</div>
	<?php if ( ! empty( $types ) ) : ?>
		<div class="fv-card-tags">
			<?php foreach ( $types as $tag ) : ?>
				<span class="fv-card-tag"><?php echo esc_html( $tag ); ?></span>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>
</a>
