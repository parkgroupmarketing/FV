<?php
/**
 * Featured Voices brand mark.
 *
 * The theme ships a faithful, editable HTML/SVG reconstruction of the
 * approved Featured Voices logo lockup (bookmark ribbon mark + "FEATURED"
 * / "VOICES." wordmark on its red block + "UNTOLD STORIES" tagline),
 * because the original binary logo asset file was not available to place
 * in this repository. If/when the real exported logo files (SVG/PNG) are
 * provided, drop them into assets/images/ as:
 *   - logo-lockup-light.svg  (for light backgrounds)
 *   - logo-lockup-dark.svg   (for dark backgrounds)
 *   - logo-mark.svg          (bookmark only, for the hero screening node)
 * and fvx_logo_lockup() / fvx_bookmark_mark() below will automatically use
 * them instead of the HTML/SVG reconstruction.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function fvx_has_real_asset( $filename ) {
	return file_exists( FVX_DIR . '/assets/images/' . $filename );
}

/**
 * The bookmark/ribbon screening mark - used standalone at the homepage
 * screening node and small in the header/footer lockups.
 */
function fvx_bookmark_mark( $classes = 'fvx-mark' ) {
	if ( fvx_has_real_asset( 'logo-mark.svg' ) ) {
		return file_get_contents( FVX_DIR . '/assets/images/logo-mark.svg' ); // phpcs:ignore
	}

	return '<svg class="' . esc_attr( $classes ) . '" viewBox="0 0 48 64" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">'
		. '<path d="M4 0H44C46.2091 0 48 1.79086 48 4V60C48 62.9598 44.5987 64.5924 42.2929 62.7929L26.4571 50.4809C24.8965 49.2632 22.7112 49.2632 21.1506 50.4809L5.31066 62.7929C3.00476 64.5924 0 62.9598 0 60V4C0 1.79086 1.79086 0 4 0Z" fill="currentColor"/>'
		. '</svg>';
}

/**
 * Full lockup: mark + FEATURED / VOICES. + UNTOLD STORIES tagline.
 *
 * @param string $variant 'light' (charcoal text, for light/ivory backgrounds)
 *                         or 'dark' (white text, for charcoal/black backgrounds).
 * @param bool   $tagline  Whether to render the "Untold Stories" tagline row.
 */
function fvx_logo_lockup( $variant = 'light', $tagline = true ) {
	$asset = 'dark' === $variant ? 'logo-lockup-dark.svg' : 'logo-lockup-light.svg';
	if ( fvx_has_real_asset( $asset ) ) {
		return file_get_contents( FVX_DIR . '/assets/images/' . $asset ); // phpcs:ignore
	}

	$class = 'fvx-logo-lockup fvx-logo-lockup--' . esc_attr( $variant );

	ob_start();
	?>
	<span class="<?php echo esc_attr( $class ); ?>">
		<span class="fvx-logo-mark-wrap"><?php echo fvx_bookmark_mark( 'fvx-logo-mark' ); ?></span>
		<span class="fvx-logo-text">
			<span class="fvx-logo-line">
				<span class="fvx-logo-featured">FEATURED</span>
			</span>
			<span class="fvx-logo-line fvx-logo-voices-row">
				<span class="fvx-logo-voices">VOICES<span class="fvx-logo-dot">.</span></span>
			</span>
			<?php if ( $tagline ) : ?>
				<span class="fvx-logo-tagline">Untold Stories</span>
			<?php endif; ?>
		</span>
	</span>
	<?php
	return ob_get_clean();
}
