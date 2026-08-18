<?php
get_header();
?>
<div class="fv-container" style="padding:100px 24px;text-align:center;">
	<h1><?php esc_html_e( 'Profile not found', 'featured-voices' ); ?></h1>
	<p><?php esc_html_e( 'This page has moved, or the profile is no longer published.', 'featured-voices' ); ?></p>
	<p><a class="fv-btn fv-btn-primary" href="<?php echo esc_url( home_url( '/people/' ) ); ?>"><?php esc_html_e( 'Browse People', 'featured-voices' ); ?></a></p>
</div>
<?php get_footer(); ?>
