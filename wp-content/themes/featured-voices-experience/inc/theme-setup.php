<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Ensures the Update Profile and Get Featured routes exist as WordPress
 * Pages using their page templates (same routes the legacy theme used),
 * and flushes permalinks after activation.
 */
function fvx_theme_activate() {
	fvx_ensure_page( 'get-featured', 'Get Featured', 'page-get-featured.php' );
	fvx_ensure_page( 'update-profile', 'Update Profile', 'page-update-profile.php' );
	flush_rewrite_rules();
}
add_action( 'after_switch_theme', 'fvx_theme_activate' );

function fvx_ensure_page( $slug, $title, $template ) {
	$existing = get_page_by_path( $slug );
	if ( $existing ) {
		update_post_meta( $existing->ID, '_wp_page_template', $template );
		return $existing->ID;
	}

	$page_id = wp_insert_post(
		array(
			'post_type'    => 'page',
			'post_status'  => 'publish',
			'post_title'   => $title,
			'post_name'    => $slug,
			'post_content' => '',
		)
	);

	if ( $page_id && ! is_wp_error( $page_id ) ) {
		update_post_meta( $page_id, '_wp_page_template', $template );
	}

	return $page_id;
}

/**
 * The public nav destinations. Companies / Get Featured / Update Profile
 * are intentionally still served with the pre-redesign (legacy) visual
 * treatment for their page body while sharing the new chrome (header/
 * footer/nav) - see the "still on legacy styling" note in functions.php.
 * They will be redesigned in the next pass, per the agreed build order
 * (Home -> People -> Profile first).
 */
function fvx_primary_nav_items() {
	return array(
		array( 'label' => __( 'People', 'featured-voices-experience' ), 'url' => home_url( '/people/' ) ),
		array( 'label' => __( 'Companies', 'featured-voices-experience' ), 'url' => home_url( '/companies/' ) ),
		array( 'label' => __( 'Update Profile', 'featured-voices-experience' ), 'url' => home_url( '/update-profile/' ) ),
		array( 'label' => __( 'Get Featured', 'featured-voices-experience' ), 'url' => home_url( '/get-featured/' ), 'cta' => true ),
	);
}
