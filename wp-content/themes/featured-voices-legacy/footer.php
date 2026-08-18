</main>

<footer class="fv-footer" role="contentinfo">
	<div class="fv-footer-inner">
		<a class="fv-logo fv-logo-small" href="<?php echo esc_url( home_url( '/' ) ); ?>">
			<?php echo fv_get_bookmark_mark( 'fv-logo-mark' ); ?>
			<span class="fv-logo-text">Featured Voices</span>
		</a>
		<p class="fv-footer-tagline"><?php esc_html_e( 'Untold Stories of Dubai Real Estate.', 'featured-voices' ); ?></p>
		<nav class="fv-footer-nav" aria-label="<?php esc_attr_e( 'Footer', 'featured-voices' ); ?>">
			<?php foreach ( fv_primary_nav_items() as $item ) : ?>
				<a href="<?php echo esc_url( $item['url'] ); ?>"><?php echo esc_html( $item['label'] ); ?></a>
			<?php endforeach; ?>
		</nav>
		<p class="fv-footer-legal">&copy; <?php echo esc_html( gmdate( 'Y' ) ); ?> Featured Voices. <?php esc_html_e( 'All profiles are editorially curated and reviewed before publication.', 'featured-voices' ); ?></p>
	</div>
</footer>

<?php wp_footer(); ?>
</body>
</html>
