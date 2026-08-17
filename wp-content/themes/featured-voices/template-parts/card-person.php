<?php
/**
 * Server-rendered People card, used both for the initial crawlable archive
 * output and mirrored in JS (people-filter.js) for AJAX-updated results.
 */
$person_id  = get_the_ID();
$company_id = (int) get_post_meta( $person_id, 'fv_company_id', true );
$position   = get_post_meta( $person_id, 'fv_position', true );
$summary    = get_post_meta( $person_id, 'fv_profile_summary', true );
$status     = get_post_meta( $person_id, 'fv_verification_status', true ) ?: 'newly_added';
$expertise  = wp_get_post_terms( $person_id, 'fv_expertise', array( 'fields' => 'names' ) );
$portrait   = get_the_post_thumbnail_url( $person_id, 'medium' );
?>
<a class="fv-card-person" href="<?php the_permalink(); ?>">
	<div class="fv-card-top">
		<span class="fv-card-portrait" style="<?php echo $portrait ? 'background-image:url(' . esc_url( $portrait ) . ')' : ''; ?>"></span>
		<div>
			<h3 class="fv-card-name"><?php the_title(); ?></h3>
			<div class="fv-card-role"><?php echo esc_html( $position ); ?><?php echo $company_id ? ' · ' . esc_html( get_the_title( $company_id ) ) : ''; ?></div>
			<?php echo fv_verification_badge( $status ); ?>
		</div>
	</div>
	<?php if ( $summary ) : ?>
		<p class="fv-card-summary"><?php echo esc_html( fv_trim( $summary, 22 ) ); ?></p>
	<?php endif; ?>
	<?php if ( ! empty( $expertise ) ) : ?>
		<div class="fv-card-tags">
			<?php foreach ( array_slice( $expertise, 0, 4 ) as $tag ) : ?>
				<span class="fv-card-tag"><?php echo esc_html( $tag ); ?></span>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>
</a>
