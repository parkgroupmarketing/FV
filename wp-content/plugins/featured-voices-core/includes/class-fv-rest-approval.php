<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Admin-only Final Approval actions. This is the sole gateway through which
 * content can be published, per the hard publishing rule in the spec.
 */
class FV_Rest_Approval {

	public function __construct() {
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
	}

	public function register_routes() {
		register_rest_route(
			'fv/v1',
			'/approval/(?P<id>\d+)/(?P<action>approve|approve-publish|reject|request-revision)',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'handle' ),
				'permission_callback' => array( $this, 'permission' ),
			)
		);

		register_rest_route(
			'fv/v1',
			'/approval/(?P<id>\d+)/schedule',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'handle_schedule' ),
				'permission_callback' => array( $this, 'permission' ),
			)
		);
	}

	public function permission() {
		return current_user_can( 'edit_posts' );
	}

	public function handle( WP_REST_Request $request ) {
		$id     = absint( $request->get_param( 'id' ) );
		$action = $request->get_param( 'action' );
		$approval = new FV_Approval();

		switch ( $action ) {
			case 'approve':
				$result = $approval->approve( $id );
				break;
			case 'approve-publish':
				$overrides = $request->get_param( 'overrides' );
				$overrides = is_array( $overrides ) ? $overrides : array();
				$result = $approval->approve_and_publish( $id, $overrides );
				break;
			case 'reject':
				$result = $approval->reject( $id, $request->get_param( 'reason' ) ?: '' );
				break;
			case 'request-revision':
				$result = $approval->request_revision( $id, $request->get_param( 'notes' ) ?: '' );
				break;
			default:
				return fv_rest_error( 'fv_bad_action', __( 'Unknown approval action.', 'featured-voices-core' ) );
		}

		if ( is_wp_error( $result ) ) {
			return $result;
		}

		return rest_ensure_response( array_merge( array( 'ok' => true ), (array) $result ) );
	}

	public function handle_schedule( WP_REST_Request $request ) {
		$id        = absint( $request->get_param( 'id' ) );
		$timestamp = absint( $request->get_param( 'timestamp' ) );
		$approval  = new FV_Approval();
		$result    = $approval->schedule( $id, $timestamp );

		if ( is_wp_error( $result ) ) {
			return $result;
		}

		return rest_ensure_response( array_merge( array( 'ok' => true ), $result ) );
	}
}
