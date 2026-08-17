<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class FV_Rest_Ai {

	public function __construct() {
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
	}

	public function register_routes() {
		register_rest_route(
			'fv/v1',
			'/ai/reprocess/(?P<id>\d+)',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'reprocess' ),
				'permission_callback' => function() {
					return current_user_can( 'edit_posts' );
				},
			)
		);

		register_rest_route(
			'fv/v1',
			'/ai/settings',
			array(
				array(
					'methods'             => 'GET',
					'callback'            => array( $this, 'get_settings' ),
					'permission_callback' => function() {
						return current_user_can( 'manage_options' );
					},
				),
				array(
					'methods'             => 'POST',
					'callback'            => array( $this, 'update_settings' ),
					'permission_callback' => function() {
						return current_user_can( 'manage_options' );
					},
				),
			)
		);
	}

	public function reprocess( WP_REST_Request $request ) {
		$id     = absint( $request->get_param( 'id' ) );
		$engine = new FV_AI_Engine();
		$result = $engine->process_submission( $id );

		if ( is_wp_error( $result ) ) {
			return $result;
		}
		return rest_ensure_response( $result );
	}

	public function get_settings() {
		$settings = new FV_AI_Settings();
		return rest_ensure_response(
			array(
				'provider' => $settings->get_provider(),
				'has_key'  => $settings->has_api_key(),
				'prompts'  => $settings->get_prompts(),
			)
		);
	}

	public function update_settings( WP_REST_Request $request ) {
		$settings = new FV_AI_Settings();

		if ( $request->get_param( 'provider' ) ) {
			$settings->set_provider( $request->get_param( 'provider' ) );
		}
		if ( $request->get_param( 'api_key' ) ) {
			update_option( 'fv_ai_api_key', sanitize_text_field( $request->get_param( 'api_key' ) ) );
		}
		if ( is_array( $request->get_param( 'prompts' ) ) ) {
			$settings->update_prompts( $request->get_param( 'prompts' ) );
		}

		return rest_ensure_response( array( 'ok' => true ) );
	}
}
