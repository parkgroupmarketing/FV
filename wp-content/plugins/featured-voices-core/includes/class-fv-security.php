<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Shared security helpers: nonces for public REST mutations, sanitization,
 * rate limiting hooks. All admin publishing capability checks live in
 * FV_Approval / FV_Admin.
 */
class FV_Security {

	const NONCE_ACTION = 'fv_public_action';

	public function __construct() {
		add_filter( 'rest_pre_dispatch', array( $this, 'enforce_rate_limits' ), 10, 3 );
	}

	/**
	 * Recursively sanitize an associative array of form input using
	 * sanitize_textarea_field so line breaks in long answers are preserved.
	 */
	public static function sanitize_form_array( $data ) {
		$clean = array();
		if ( ! is_array( $data ) ) {
			return $clean;
		}
		foreach ( $data as $key => $value ) {
			$clean_key = sanitize_key( $key );
			if ( is_array( $value ) ) {
				$clean[ $clean_key ] = self::sanitize_form_array( $value );
			} else {
				$clean[ $clean_key ] = sanitize_textarea_field( wp_unslash( (string) $value ) );
			}
		}
		return $clean;
	}

	public static function sanitize_url_field( $url ) {
		return esc_url_raw( trim( (string) $url ) );
	}

	/**
	 * Basic endpoint-level throttling for the public submission endpoints.
	 * Uses exact route matches (not prefix matches) so the frequent, low-risk
	 * autosave endpoint gets its own generous allowance instead of sharing -
	 * and starving - the final-submission limit.
	 */
	public function enforce_rate_limits( $result, $server, $request ) {
		$route = $request->get_route();

		$protected_routes = array(
			'/fv/v1/get-featured'          => array( 10, 3600 ),
			'/fv/v1/get-featured/autosave' => array( 120, 3600 ),
			'/fv/v1/update-profile'        => array( 15, 3600 ),
		);

		if ( isset( $protected_routes[ $route ] ) && 'POST' === $request->get_method() ) {
			list( $max, $window ) = $protected_routes[ $route ];
			if ( ! fv_rate_limit_check( $route, $max, $window ) ) {
				return fv_rest_error( 'fv_rate_limited', __( 'Too many requests. Please try again later.', 'featured-voices-core' ), 429 );
			}
		}

		return $result;
	}
}
