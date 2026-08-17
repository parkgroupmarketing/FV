<?php
/**
 * Featured Voices theme bootstrap.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'FV_THEME_VERSION', '1.0.0' );
define( 'FV_THEME_DIR', get_template_directory() );
define( 'FV_THEME_URI', get_template_directory_uri() );

require_once FV_THEME_DIR . '/inc/theme-setup.php';

function fv_theme_support() {
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'html5', array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script' ) );
	add_theme_support( 'responsive-embeds' );
	register_nav_menus(
		array(
			'primary' => __( 'Primary Navigation', 'featured-voices' ),
		)
	);
}
add_action( 'after_setup_theme', 'fv_theme_support' );

/**
 * Trim default WordPress head output that this project does not use, to
 * keep the public site fast and console-clean (no emoji CDN script, no
 * unused REST discovery/manifest links, etc.).
 */
function fv_clean_head() {
	remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
	remove_action( 'admin_print_scripts', 'print_emoji_detection_script' );
	remove_action( 'wp_print_styles', 'print_emoji_styles' );
	remove_action( 'wp_head', 'rsd_link' );
	remove_action( 'wp_head', 'wlwmanifest_link' );
	remove_action( 'wp_head', 'wp_shortlink_wp_head' );
	remove_action( 'wp_head', 'wp_generator' );
}
add_action( 'init', 'fv_clean_head' );

/**
 * Enqueue only what each template actually needs, keeping the public site
 * fast: transforms/opacity-driven animation, no heavyweight framework.
 */
function fv_enqueue_assets() {
	wp_enqueue_style( 'fv-main', FV_THEME_URI . '/assets/css/main.css', array(), FV_THEME_VERSION );
	wp_enqueue_script( 'fv-audio-manager', FV_THEME_URI . '/assets/js/audio-manager.js', array(), FV_THEME_VERSION, true );
	wp_enqueue_script( 'fv-site', FV_THEME_URI . '/assets/js/site.js', array( 'fv-audio-manager' ), FV_THEME_VERSION, true );

	$shared = array(
		'root'        => esc_url_raw( rest_url( 'fv/v1' ) ),
		'nonce'       => wp_create_nonce( 'wp_rest' ),
		'homeUrl'     => home_url( '/' ),
		'reduceMotion' => false,
	);

	if ( is_front_page() ) {
		wp_enqueue_style( 'fv-hero', FV_THEME_URI . '/assets/css/hero.css', array( 'fv-main' ), FV_THEME_VERSION );
		wp_enqueue_script( 'fv-hero', FV_THEME_URI . '/assets/js/hero.js', array( 'fv-audio-manager' ), FV_THEME_VERSION, true );
		wp_localize_script( 'fv-hero', 'FV_SHARED', $shared );
	}

	if ( is_post_type_archive( 'fv_person' ) || is_tax( array( 'fv_person_category', 'fv_expertise', 'fv_market' ) ) ) {
		wp_enqueue_style( 'fv-directory', FV_THEME_URI . '/assets/css/directory.css', array( 'fv-main' ), FV_THEME_VERSION );
		wp_enqueue_script( 'fv-people-filter', FV_THEME_URI . '/assets/js/people-filter.js', array(), FV_THEME_VERSION, true );
		wp_localize_script( 'fv-people-filter', 'FV_SHARED', $shared );
	}

	if ( is_post_type_archive( 'fv_company' ) ) {
		wp_enqueue_style( 'fv-directory', FV_THEME_URI . '/assets/css/directory.css', array( 'fv-main' ), FV_THEME_VERSION );
		wp_enqueue_script( 'fv-companies-filter', FV_THEME_URI . '/assets/js/companies-filter.js', array(), FV_THEME_VERSION, true );
		wp_localize_script( 'fv-companies-filter', 'FV_SHARED', $shared );
	}

	if ( is_page_template( 'page-get-featured.php' ) ) {
		wp_enqueue_style( 'fv-forms', FV_THEME_URI . '/assets/css/forms.css', array( 'fv-main' ), FV_THEME_VERSION );
		wp_enqueue_script( 'fv-get-featured', FV_THEME_URI . '/assets/js/get-featured-form.js', array(), FV_THEME_VERSION, true );
		wp_localize_script( 'fv-get-featured', 'FV_SHARED', $shared );
	}

	if ( is_page_template( 'page-update-profile.php' ) ) {
		wp_enqueue_style( 'fv-forms', FV_THEME_URI . '/assets/css/forms.css', array( 'fv-main' ), FV_THEME_VERSION );
		wp_enqueue_script( 'fv-update-profile', FV_THEME_URI . '/assets/js/update-profile-form.js', array(), FV_THEME_VERSION, true );
		wp_localize_script( 'fv-update-profile', 'FV_SHARED', $shared );
	}

	if ( is_singular( array( 'fv_person', 'fv_company', 'fv_article' ) ) ) {
		wp_enqueue_style( 'fv-profile', FV_THEME_URI . '/assets/css/profile.css', array( 'fv-main' ), FV_THEME_VERSION );
	}
}
add_action( 'wp_enqueue_scripts', 'fv_enqueue_assets' );

/**
 * Small template helpers kept here to avoid duplicating markup logic across
 * archive/detail templates.
 */
function fv_verification_badge( $status ) {
	$status = $status ?: 'newly_added';
	$labels = array(
		'featured'    => __( 'Featured', 'featured-voices' ),
		'verified'    => __( 'Verified', 'featured-voices' ),
		'newly_added' => __( 'Newly Added', 'featured-voices' ),
	);
	$label = $labels[ $status ] ?? $labels['newly_added'];

	if ( 'newly_added' === $status ) {
		return '<span class="fv-chip fv-chip-new">' . esc_html( $label ) . '</span>';
	}

	return '<span class="fv-verified-badge" title="' . esc_attr__( 'Editorially approved by Featured Voices', 'featured-voices' ) . '">' .
		fv_get_check_icon() .
		'<span>' . esc_html( $label ) . '</span></span>';
}

function fv_get_check_icon() {
	return '<svg class="fv-check" width="14" height="14" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><circle cx="12" cy="12" r="12" fill="#1a73e8"/><path d="M7 12.5L10.2 15.7L17 8.5" stroke="white" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>';
}

function fv_get_bookmark_mark( $classes = 'fv-mark' ) {
	// The official Featured Voices bookmark/ribbon icon used at the homepage
	// screening node - never rendered as "FV" letters, per brand direction.
	return '<svg class="' . esc_attr( $classes ) . '" viewBox="0 0 48 64" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><path d="M4 0H44C46.2091 0 48 1.79086 48 4V60C48 62.9598 44.5987 64.5924 42.2929 62.7929L26.4571 50.4809C24.8965 49.2632 22.7112 49.2632 21.1506 50.4809L5.31066 62.7929C3.00476 64.5924 0 62.9598 0 60V4C0 1.79086 1.79086 0 4 0Z" fill="currentColor"/></svg>';
}

/**
 * A small, safe excerpt trim used across cards.
 */
function fv_trim( $text, $words = 26 ) {
	return wp_trim_words( wp_strip_all_tags( $text ), $words );
}
