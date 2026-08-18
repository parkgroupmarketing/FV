<?php
/**
 * Featured Voices Experience - the production public theme.
 *
 * This theme is a pure presentation layer. All data, workflow, AI and
 * publishing logic lives in the featured-voices-core plugin and is not
 * touched here. This file only wires templates to that existing REST API.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'FVX_VERSION', '1.0.0' );
define( 'FVX_DIR', get_template_directory() );
define( 'FVX_URI', get_template_directory_uri() );

require_once FVX_DIR . '/inc/logo.php';
require_once FVX_DIR . '/inc/theme-setup.php';
require_once FVX_DIR . '/inc/template-helpers.php';

function fvx_theme_support() {
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'html5', array( 'search-form', 'gallery', 'caption', 'style', 'script' ) );
	add_theme_support( 'responsive-embeds' );
	register_nav_menus( array( 'primary' => __( 'Primary Navigation', 'featured-voices-experience' ) ) );
}
add_action( 'after_setup_theme', 'fvx_theme_support' );

/**
 * Trim default WordPress head noise so the product never smells like a
 * stock WordPress site.
 */
function fvx_clean_head() {
	remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
	remove_action( 'admin_print_scripts', 'print_emoji_detection_script' );
	remove_action( 'wp_print_styles', 'print_emoji_styles' );
	remove_action( 'wp_head', 'rsd_link' );
	remove_action( 'wp_head', 'wlwmanifest_link' );
	remove_action( 'wp_head', 'wp_shortlink_wp_head' );
	remove_action( 'wp_head', 'wp_generator' );
	add_filter( 'show_admin_bar', '__return_false' );
}
add_action( 'init', 'fvx_clean_head' );

/**
 * Fonts: an editorial display serif (Fraunces) for headlines paired with a
 * clean contemporary sans (Inter) for interface/body text.
 */
function fvx_enqueue_fonts() {
	wp_enqueue_style(
		'fvx-fonts',
		'https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,300;9..144,400;9..144,500;9..144,600;9..144,700&family=Inter:wght@400;500;600;700;800&display=swap',
		array(),
		null
	);
}
add_action( 'wp_enqueue_scripts', 'fvx_enqueue_fonts' );

/**
 * Core motion + audio + design system - loaded on every page so navigation
 * between templates always feels like the same continuous product.
 */
function fvx_enqueue_assets() {
	wp_enqueue_style( 'fvx-tokens', FVX_URI . '/assets/css/tokens.css', array(), FVX_VERSION );
	wp_enqueue_style( 'fvx-base', FVX_URI . '/assets/css/base.css', array( 'fvx-tokens' ), FVX_VERSION );

	// GSAP core + plugins from a CDN, per the technical direction (motion
	// system built on GSAP/ScrollTrigger, with Flip for the People filters).
	wp_enqueue_script( 'gsap', 'https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/gsap.min.js', array(), '3.12.5', true );
	wp_enqueue_script( 'gsap-scrolltrigger', 'https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/ScrollTrigger.min.js', array( 'gsap' ), '3.12.5', true );
	wp_enqueue_script( 'gsap-flip', 'https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/Flip.min.js', array( 'gsap' ), '3.12.5', true );

	wp_enqueue_script( 'fvx-audio', FVX_URI . '/assets/js/audio-experience.js', array(), FVX_VERSION, true );
	wp_enqueue_script( 'fvx-motion', FVX_URI . '/assets/js/motion.js', array( 'gsap', 'gsap-scrolltrigger', 'gsap-flip' ), FVX_VERSION, true );
	wp_enqueue_script( 'fvx-site', FVX_URI . '/assets/js/site.js', array( 'fvx-motion', 'fvx-audio' ), FVX_VERSION, true );

	wp_localize_script(
		'fvx-site',
		'FVX',
		array(
			'root'       => esc_url_raw( rest_url( 'fv/v1' ) ),
			'nonce'      => wp_create_nonce( 'wp_rest' ),
			'homeUrl'    => home_url( '/' ),
			'devMode'    => fvx_is_dev_mode(),
			'reduceMotion' => false,
		)
	);

	if ( is_front_page() ) {
		wp_enqueue_style( 'fvx-hero', FVX_URI . '/assets/css/hero.css', array( 'fvx-base' ), FVX_VERSION );
		wp_enqueue_script( 'fvx-hero', FVX_URI . '/assets/js/hero-experience.js', array( 'fvx-motion', 'fvx-audio' ), FVX_VERSION, true );
	}

	if ( is_post_type_archive( 'fv_person' ) || is_tax( array( 'fv_person_category', 'fv_expertise', 'fv_market' ) ) ) {
		wp_enqueue_style( 'fvx-people', FVX_URI . '/assets/css/people.css', array( 'fvx-base' ), FVX_VERSION );
		wp_enqueue_script( 'fvx-people', FVX_URI . '/assets/js/people-experience.js', array( 'fvx-motion', 'fvx-audio' ), FVX_VERSION, true );
	}

	if ( is_singular( 'fv_person' ) ) {
		wp_enqueue_style( 'fvx-profile', FVX_URI . '/assets/css/profile.css', array( 'fvx-base' ), FVX_VERSION );
		wp_enqueue_script( 'fvx-profile', FVX_URI . '/assets/js/profile-experience.js', array( 'fvx-motion' ), FVX_VERSION, true );
	}

	fvx_enqueue_legacy_carryover_assets();
}
add_action( 'wp_enqueue_scripts', 'fvx_enqueue_assets' );

/**
 * Companies / Get Featured / Update Profile / Article are intentionally
 * not redesigned in this pass (see docs/HANDOFF.md and the build-order
 * note in page-get-featured.php). They keep working with their previous
 * visual treatment by loading the featured-voices-legacy theme's CSS/JS
 * directly, while still sharing this theme's header/footer chrome for a
 * consistent nav. This is a deliberate, temporary bridge - remove once
 * those routes get their own redesign pass.
 */
function fvx_enqueue_legacy_carryover_assets() {
	$legacy_uri = content_url( 'themes/featured-voices-legacy' );
	$needs_legacy = is_post_type_archive( 'fv_company' ) || is_singular( array( 'fv_company', 'fv_article' ) )
		|| is_page_template( 'page-get-featured.php' ) || is_page_template( 'page-update-profile.php' );

	if ( ! $needs_legacy ) {
		return;
	}

	wp_enqueue_style( 'fvx-legacy-main', $legacy_uri . '/assets/css/main.css', array(), FVX_VERSION );

	if ( is_post_type_archive( 'fv_company' ) ) {
		wp_enqueue_style( 'fvx-legacy-directory', $legacy_uri . '/assets/css/directory.css', array( 'fvx-legacy-main' ), FVX_VERSION );
		wp_enqueue_script( 'fvx-legacy-companies-filter', $legacy_uri . '/assets/js/companies-filter.js', array(), FVX_VERSION, true );
	}
	if ( is_singular( array( 'fv_company', 'fv_article' ) ) ) {
		wp_enqueue_style( 'fvx-legacy-profile', $legacy_uri . '/assets/css/profile.css', array( 'fvx-legacy-main' ), FVX_VERSION );
	}
	if ( is_page_template( 'page-get-featured.php' ) || is_page_template( 'page-update-profile.php' ) ) {
		wp_enqueue_style( 'fvx-legacy-forms', $legacy_uri . '/assets/css/forms.css', array( 'fvx-legacy-main' ), FVX_VERSION );
		wp_enqueue_script( 'fvx-legacy-get-featured', $legacy_uri . '/assets/js/get-featured-form.js', array(), FVX_VERSION, true );
		wp_enqueue_script( 'fvx-legacy-update-profile', $legacy_uri . '/assets/js/update-profile-form.js', array(), FVX_VERSION, true );
		wp_localize_script( is_page_template( 'page-get-featured.php' ) ? 'fvx-legacy-get-featured' : 'fvx-legacy-update-profile', 'FV_SHARED', array(
			'root'    => esc_url_raw( rest_url( 'fv/v1' ) ),
			'nonce'   => wp_create_nonce( 'wp_rest' ),
			'homeUrl' => home_url( '/' ),
		) );
	}
}

/**
 * Development Mode: lets the frontend preview seeded/awaiting-approval
 * profiles so the experience can be art-directed before real published
 * content exists. Never changes what an anonymous, non-dev-mode visitor
 * sees - that is still governed entirely by featured-voices-core's publish
 * status. Enabled only outside a production environment, and only when
 * explicitly requested via `?fv_preview=1` (never on by default).
 */
function fvx_is_dev_mode() {
	if ( function_exists( 'wp_get_environment_type' ) && 'production' === wp_get_environment_type() ) {
		return false;
	}
	return isset( $_GET['fv_preview'] ) && '1' === $_GET['fv_preview']; // phpcs:ignore WordPress.Security.NonceVerification
}
