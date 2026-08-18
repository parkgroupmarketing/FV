</main>

<?php if ( ! is_front_page() ) : ?>
<footer class="fvx-footer">
	<div class="fvx-container">
		<div class="fvx-footer-top">
			<div>
				<?php echo fvx_logo_lockup( 'dark' ); ?>
				<p class="fvx-footer-blurb"><?php esc_html_e( 'The permanent editorial record of the people shaping Dubai real estate.', 'featured-voices-experience' ); ?></p>
			</div>
			<div>
				<div class="fvx-footer-heading"><?php esc_html_e( 'Explore', 'featured-voices-experience' ); ?></div>
				<ul class="fvx-footer-links">
					<li><a href="<?php echo esc_url( home_url( '/people/' ) ); ?>" data-fvx-link><?php esc_html_e( 'People', 'featured-voices-experience' ); ?></a></li>
					<li><a href="<?php echo esc_url( home_url( '/companies/' ) ); ?>" data-fvx-link><?php esc_html_e( 'Companies', 'featured-voices-experience' ); ?></a></li>
				</ul>
			</div>
			<div>
				<div class="fvx-footer-heading"><?php esc_html_e( 'Categories', 'featured-voices-experience' ); ?></div>
				<ul class="fvx-footer-links">
					<?php $cats = array_slice( fv_person_primary_categories(), 0, 4, true ); ?>
					<?php foreach ( $cats as $slug => $label ) : ?>
						<li><a href="<?php echo esc_url( home_url( '/people/?category=' . $slug ) ); ?>" data-fvx-link><?php echo esc_html( $label ); ?></a></li>
					<?php endforeach; ?>
				</ul>
			</div>
			<div>
				<div class="fvx-footer-heading"><?php esc_html_e( 'Participate', 'featured-voices-experience' ); ?></div>
				<ul class="fvx-footer-links">
					<li><a href="<?php echo esc_url( home_url( '/get-featured/' ) ); ?>" data-fvx-link><?php esc_html_e( 'Get Featured', 'featured-voices-experience' ); ?></a></li>
					<li><a href="<?php echo esc_url( home_url( '/update-profile/' ) ); ?>" data-fvx-link><?php esc_html_e( 'Update Profile', 'featured-voices-experience' ); ?></a></li>
					<li><a href="<?php echo esc_url( wp_login_url() ); ?>"><?php esc_html_e( 'Editorial Login', 'featured-voices-experience' ); ?></a></li>
				</ul>
			</div>
		</div>
		<div class="fvx-footer-bottom">
			<span>&copy; <?php echo esc_html( gmdate( 'Y' ) ); ?> Featured Voices, Dubai UAE.</span>
			<span><?php esc_html_e( 'Untold Stories. Permanent Recognition.', 'featured-voices-experience' ); ?></span>
		</div>
	</div>
</footer>
<?php endif; ?>

<?php wp_footer(); ?>
</body>
</html>
