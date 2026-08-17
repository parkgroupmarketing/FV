<?php
/**
 * Shared helper functions used across the Featured Voices Core plugin.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Generate a short, human-friendly submission reference number.
 */
function fv_generate_reference( $prefix = 'FV' ) {
	return sprintf( '%s-%s-%s', $prefix, gmdate( 'ymd' ), strtoupper( substr( wp_generate_password( 8, false, false ), 0, 5 ) ) );
}

/**
 * Read a structured (array) post-meta value.
 *
 * Note: this stores/reads native PHP arrays via WordPress' own
 * serialization rather than hand-rolled JSON strings. update_metadata()
 * always runs stored values through wp_unslash(), which silently corrupts
 * literal backslash sequences (e.g. the "\n\n" produced by wp_json_encode()
 * for paragraph breaks) - letting WordPress serialize the array natively
 * avoids that entirely.
 */
function fv_json_meta( $post_id, $key, $default = array() ) {
	$value = get_post_meta( $post_id, $key, true );
	if ( is_array( $value ) ) {
		return $value;
	}
	// Backward compatible fallback for any legacy hand-encoded JSON strings.
	if ( is_string( $value ) && '' !== $value ) {
		$decoded = json_decode( $value, true );
		if ( is_array( $decoded ) ) {
			return $decoded;
		}
	}
	return $default;
}

/**
 * Persist an array as structured post meta.
 */
function fv_update_json_meta( $post_id, $key, $value ) {
	return update_post_meta( $post_id, $key, (array) $value );
}

/**
 * Return the canonical list of Person primary category options.
 */
function fv_person_primary_categories() {
	return array(
		'founders-ceos'        => __( 'Founders & CEOs', 'featured-voices-core' ),
		'developer-leadership'  => __( 'Developer Leadership', 'featured-voices-core' ),
		'sales'                 => __( 'Sales', 'featured-voices-core' ),
		'marketing'             => __( 'Marketing', 'featured-voices-core' ),
		'people-hr'             => __( 'People & HR', 'featured-voices-core' ),
		'investment'            => __( 'Investment', 'featured-voices-core' ),
		'international-sales'   => __( 'International Sales', 'featured-voices-core' ),
		'proptech'              => __( 'PropTech', 'featured-voices-core' ),
		'legal-finance'         => __( 'Legal & Finance', 'featured-voices-core' ),
		'emerging-leaders'      => __( 'Emerging Leaders', 'featured-voices-core' ),
	);
}

/**
 * Return the canonical list of Company category options.
 */
function fv_company_categories() {
	return array(
		'developers'              => __( 'Developers', 'featured-voices-core' ),
		'brokerages'              => __( 'Brokerages', 'featured-voices-core' ),
		'proptech'                => __( 'PropTech', 'featured-voices-core' ),
		'property-portals'        => __( 'Property portals', 'featured-voices-core' ),
		'mortgage-finance'        => __( 'Mortgage & finance', 'featured-voices-core' ),
		'investment'              => __( 'Investment', 'featured-voices-core' ),
		'legal'                   => __( 'Legal', 'featured-voices-core' ),
		'recruitment-talent'      => __( 'Recruitment & talent', 'featured-voices-core' ),
		'consultancies'           => __( 'Consultancies', 'featured-voices-core' ),
		'architecture-design'     => __( 'Architecture & design', 'featured-voices-core' ),
		'property-management'     => __( 'Property management', 'featured-voices-core' ),
	);
}

/**
 * Verification / feature status values shared by Person records.
 */
function fv_verification_statuses() {
	return array(
		'newly_added' => __( 'Newly Added', 'featured-voices-core' ),
		'verified'    => __( 'Verified', 'featured-voices-core' ),
		'featured'    => __( 'Featured', 'featured-voices-core' ),
	);
}

/**
 * Workflow statuses shared by Submission / Profile Update / Article records.
 */
function fv_workflow_statuses() {
	return array(
		'new'                => __( 'New', 'featured-voices-core' ),
		'ai_processing'      => __( 'AI Processing', 'featured-voices-core' ),
		'needs_review'       => __( 'Needs Review', 'featured-voices-core' ),
		'ready_for_approval' => __( 'Ready for Approval', 'featured-voices-core' ),
		'approved'           => __( 'Approved', 'featured-voices-core' ),
		'scheduled'          => __( 'Scheduled', 'featured-voices-core' ),
		'published'          => __( 'Published', 'featured-voices-core' ),
		'rejected'           => __( 'Rejected', 'featured-voices-core' ),
	);
}

/**
 * Get (and lazily create) the current REST nonce for public AJAX use.
 */
function fv_rest_nonce() {
	return wp_create_nonce( 'wp_rest' );
}

/**
 * Consistent error response for REST endpoints.
 */
function fv_rest_error( $code, $message, $status = 400 ) {
	return new WP_Error( $code, $message, array( 'status' => $status ) );
}

/**
 * Basic in-memory-safe rate limiter keyed by IP + action, backed by transients.
 * Returns true if the request is allowed, false if rate limited.
 */
function fv_rate_limit_check( $action, $max_attempts = 10, $window_seconds = 600 ) {
	$ip  = fv_get_client_ip();
	$key = 'fv_rl_' . md5( $action . '|' . $ip );
	$count = (int) get_transient( $key );
	if ( $count >= $max_attempts ) {
		return false;
	}
	set_transient( $key, $count + 1, $window_seconds );
	return true;
}

function fv_get_client_ip() {
	foreach ( array( 'HTTP_X_FORWARDED_FOR', 'REMOTE_ADDR' ) as $key ) {
		if ( ! empty( $_SERVER[ $key ] ) ) {
			$ip = explode( ',', wp_unslash( $_SERVER[ $key ] ) )[0];
			return trim( $ip );
		}
	}
	return '0.0.0.0';
}

/**
 * Format an AED currency-like figure that was explicitly supplied (never invented).
 */
function fv_esc_multiline( $text ) {
	return wpautop( esc_html( $text ) );
}
