<?php
get_header();
?>
<div class="fvx-container" style="padding:160px 24px 100px;text-align:center;">
	<?php if ( have_posts() ) : ?>
		<?php while ( have_posts() ) : the_post(); ?>
			<article style="max-width:720px;margin:0 auto 40px;text-align:left;">
				<h2><a href="<?php the_permalink(); ?>" data-fvx-link><?php the_title(); ?></a></h2>
				<?php the_excerpt(); ?>
			</article>
		<?php endwhile; ?>
	<?php else : ?>
		<p><?php esc_html_e( 'Nothing to see here.', 'featured-voices-experience' ); ?></p>
		<p><a class="fvx-btn fvx-btn-red" href="<?php echo esc_url( home_url( '/people/' ) ); ?>" data-fvx-link><?php esc_html_e( 'Browse People', 'featured-voices-experience' ); ?></a></p>
	<?php endif; ?>
</div>
<?php get_footer(); ?>
