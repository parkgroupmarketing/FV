<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Verification badge - editorial approval accent, blue check only.
 */
function fvx_verified_check_svg() {
	return '<svg class="fvx-check" width="14" height="14" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><circle cx="12" cy="12" r="12" fill="#2F6FED"/><path d="M7 12.5L10.2 15.7L17 8.5" stroke="white" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"/></svg>';
}

/**
 * Deterministic small integer hash of a string, used to pick a stable
 * placeholder palette/pose for a given person so the same profile always
 * gets the same avatar treatment.
 */
function fvx_seed_hash( $seed ) {
	$hash = 0;
	$seed = (string) $seed;
	for ( $i = 0; $i < strlen( $seed ); $i++ ) {
		$hash = ( $hash * 31 + ord( $seed[ $i ] ) ) % 100000;
	}
	return abs( $hash );
}

/**
 * A designed, editorial placeholder "portrait" - a bust silhouette on a
 * warm tonal gradient - used only until a real portrait is uploaded. Never
 * a flat grey circle. Palette stays inside the brand's warm-neutral /
 * charcoal family so it never reads as a broken image or a random color.
 *
 * @param string $seed    Any stable identifier (name, post ID).
 * @param string $variant 'muted' (desaturated, for raw/incoming signals)
 *                         or 'rich' (fuller tone, for verified/selected).
 */
function fvx_placeholder_portrait_uri( $seed, $variant = 'rich' ) {
	$palette = array(
		array( '#E4D9C8', '#C7B294' ),
		array( '#D9C3AE', '#B08C68' ),
		array( '#CBBBA6', '#8C7A63' ),
		array( '#B7A88F', '#6E5C48' ),
		array( '#8F8172', '#4A3F35' ),
		array( '#6B6053', '#332A22' ),
	);
	$i     = fvx_seed_hash( $seed ) % count( $palette );
	list( $c1, $c2 ) = $palette[ $i ];
	$op    = 'muted' === $variant ? '0.45' : '1';
	$satFilter = 'muted' === $variant ? '<filter id="d"><feColorMatrix type="saturate" values="0.15"/></filter>' : '';
	$filterAttr = 'muted' === $variant ? 'filter="url(#d)"' : '';

	$svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 200 200">'
		. '<defs><linearGradient id="g" x1="0" y1="0" x2="1" y2="1">'
		. '<stop offset="0" stop-color="' . $c1 . '"/><stop offset="1" stop-color="' . $c2 . '"/>'
		. '</linearGradient>' . $satFilter . '</defs>'
		. '<g opacity="' . $op . '" ' . $filterAttr . '>'
		. '<rect width="200" height="200" fill="url(#g)"/>'
		. '<circle cx="100" cy="82" r="34" fill="#ffffff" fill-opacity="0.28"/>'
		. '<path d="M40 190c6-46 34-70 60-70s54 24 60 70" fill="#ffffff" fill-opacity="0.28"/>'
		. '</g></svg>';

	return 'data:image/svg+xml;base64,' . base64_encode( $svg ); // phpcs:ignore
}

/**
 * Safely echo an <img src="..."> value that might be a real uploaded
 * portrait URL OR one of our generated data: URI placeholder avatars.
 * esc_url() strips "data:" by default (it isn't on WordPress' allowed
 * protocol list), which would otherwise silently blank out every
 * placeholder portrait - so data URIs are esc_attr()'d instead, which is
 * safe here because we generate that SVG ourselves server-side.
 */
function fvx_portrait_src( $url ) {
	if ( 0 === strpos( (string) $url, 'data:image/' ) ) {
		return esc_attr( $url );
	}
	return esc_url( $url );
}

function fvx_person_portrait_url( $person_id, $size = 'large' ) {
	$url = get_the_post_thumbnail_url( $person_id, $size );
	if ( $url ) {
		return $url;
	}
	return fvx_placeholder_portrait_uri( get_the_title( $person_id ) ?: $person_id, 'rich' );
}

function fvx_trim( $text, $words = 26 ) {
	return wp_trim_words( wp_strip_all_tags( $text ), $words );
}

/**
 * Best-effort extraction of a single striking figure (e.g. "AED 25 Billion",
 * "AED 8B+") from an already-approved headline/achievement string, purely
 * for a bigger typographic treatment on the profile hero. Never invents a
 * figure - if nothing numeric is present, returns null and the template
 * falls back to plain headline typography.
 */
function fvx_extract_stat( $text ) {
	$text = (string) $text;
	if ( preg_match( '/AED\s?[\d,.]+\s?\+?\s?(?:Billion|Million|B\+?|M\+?|K\+?)?/i', $text, $m ) ) {
		return trim( $m[0] );
	}
	if ( preg_match( '/\b\d{1,3}\+?\s?(?:years?|Years?)\b/i', $text, $m ) ) {
		return trim( $m[0] );
	}
	return null;
}
