<?php
/**
 * Server-rendered editorial People card (mirrored in JS by
 * people-experience.js for AJAX-updated results).
 */
$person_id  = get_the_ID();
$company_id = (int) get_post_meta( $person_id, 'fv_company_id', true );
$position   = get_post_meta( $person_id, 'fv_position', true );
$status     = get_post_meta( $person_id, 'fv_verification_status', true ) ?: 'newly_added';
$expertise  = wp_get_post_terms( $person_id, 'fv_expertise', array( 'fields' => 'names' ) );
$portrait   = fvx_person_portrait_url( $person_id, 'large' );
?>
<a class="fvx-person-card" href="<?php the_permalink(); ?>" data-fvx-link>
	<div class="fvx-person-portrait">
		<img src="<?php echo fvx_portrait_src( $portrait ); ?>" alt="<?php the_title_attribute(); ?>" loading="lazy" />
		<?php if ( 'newly_added' !== $status ) : ?>
			<span class="fvx-person-verified"><?php echo fvx_verified_check_svg(); ?></span>
		<?php endif; ?>
		<div class="fvx-person-overlay"><span class="fvx-view-profile"><?php esc_html_e( 'View Profile', 'featured-voices-experience' ); ?></span></div>
	</div>
	<div class="fvx-person-meta">
		<div class="fvx-person-name"><?php the_title(); ?></div>
		<div class="fvx-person-role"><?php echo esc_html( $position ); ?><?php echo $company_id ? ' · ' . esc_html( get_the_title( $company_id ) ) : ''; ?></div>
		<?php if ( ! empty( $expertise ) ) : ?>
			<div class="fvx-person-tags">
				<?php foreach ( array_slice( $expertise, 0, 2 ) as $tag ) : ?>
					<span class="fvx-person-tag"><?php echo esc_html( $tag ); ?></span>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>
	</div>
</a>
