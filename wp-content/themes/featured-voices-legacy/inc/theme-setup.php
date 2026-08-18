<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Ensures the Update Profile and Get Featured routes exist as WordPress
 * Pages using their dedicated page templates, and that permalinks are
 * flushed after the theme is activated.
 */
function fv_theme_activate() {
	fv_ensure_page( 'get-featured', 'Get Featured', 'page-get-featured.php' );
	fv_ensure_page( 'update-profile', 'Update Profile', 'page-update-profile.php' );
	flush_rewrite_rules();
}
add_action( 'after_switch_theme', 'fv_theme_activate' );

function fv_ensure_page( $slug, $title, $template ) {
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
 * The four public nav destinations, in the exact order the spec requires.
 */
function fv_primary_nav_items() {
	return array(
		array( 'label' => __( 'People', 'featured-voices' ), 'url' => home_url( '/people/' ) ),
		array( 'label' => __( 'Companies', 'featured-voices' ), 'url' => home_url( '/companies/' ) ),
		array( 'label' => __( 'Update Profile', 'featured-voices' ), 'url' => home_url( '/update-profile/' ) ),
		array( 'label' => __( 'Get Featured', 'featured-voices' ), 'url' => home_url( '/get-featured/' ), 'cta' => true ),
	);
}
