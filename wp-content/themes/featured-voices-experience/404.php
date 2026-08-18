<?php
get_header();
?>
<div class="fvx-container" style="padding:180px 24px 120px;text-align:center;">
	<h1><?php esc_html_e( 'This profile could not be found.', 'featured-voices-experience' ); ?></h1>
	<p style="color:var(--fvx-charcoal-soft);margin:16px 0 30px;"><?php esc_html_e( 'The page may have moved, or the profile is no longer published.', 'featured-voices-experience' ); ?></p>
	<a class="fvx-btn fvx-btn-red" href="<?php echo esc_url( home_url( '/people/' ) ); ?>" data-fvx-link><?php esc_html_e( 'Browse People', 'featured-voices-experience' ); ?></a>
</div>
<?php get_footer(); ?>
