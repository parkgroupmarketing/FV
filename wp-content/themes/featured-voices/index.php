<?php
/**
 * Fallback template. Featured Voices does not use a conventional blog feed;
 * this exists only so WordPress' template hierarchy always has a match.
 */
get_header();
?>
<div class="fv-container" style="padding:60px 24px;text-align:center;">
	<?php if ( have_posts() ) : ?>
		<?php while ( have_posts() ) : the_post(); ?>
			<article style="max-width:720px;margin:0 auto 40px;text-align:left;">
				<h2><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
				<?php the_excerpt(); ?>
			</article>
		<?php endwhile; ?>
	<?php else : ?>
		<p><?php esc_html_e( 'Nothing to see here.', 'featured-voices' ); ?></p>
		<p><a class="fv-btn fv-btn-primary" href="<?php echo esc_url( home_url( '/people/' ) ); ?>"><?php esc_html_e( 'Browse People', 'featured-voices' ); ?></a></p>
	<?php endif; ?>
</div>
<?php get_footer(); ?>
