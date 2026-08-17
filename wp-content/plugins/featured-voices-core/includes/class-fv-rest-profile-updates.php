<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class FV_Rest_Profile_Updates {

	public function __construct() {
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
	}

	public function register_routes() {
		register_rest_route(
			'fv/v1',
			'/update-profile',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'submit' ),
				'permission_callback' => '__return_true',
			)
		);

		register_rest_route(
			'fv/v1',
			'/profile-updates',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'list_updates' ),
				'permission_callback' => array( $this, 'admin_permission' ),
			)
		);

		register_rest_route(
			'fv/v1',
			'/profile-updates/(?P<id>\d+)/(?P<action>approve|reject)',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'decide' ),
				'permission_callback' => array( $this, 'admin_permission' ),
			)
		);
	}

	public function admin_permission() {
		return current_user_can( 'edit_posts' );
	}

	public function submit( WP_REST_Request $request ) {
		$nonce = $request->get_header( 'X-WP-Nonce' ) ?: $request->get_param( '_wpnonce' );
		if ( ! $nonce || ! wp_verify_nonce( $nonce, 'wp_rest' ) ) {
			return fv_rest_error( 'fv_bad_nonce', __( 'Security check failed. Please refresh and try again.', 'featured-voices-core' ), 403 );
		}

		$handler = new FV_Profile_Updates();
		$result  = $handler->create_from_request( $request->get_params(), $_FILES ?: array() );

		if ( is_wp_error( $result ) ) {
			return $result;
		}

		return rest_ensure_response(
			array_merge(
				array( 'ok' => true, 'message' => __( 'Your update request has been submitted for editorial review.', 'featured-voices-core' ) ),
				$result
			)
		);
	}

	public function list_updates( WP_REST_Request $request ) {
		$posts = get_posts(
			array(
				'post_type'      => 'fv_profile_update',
				'post_status'    => 'private',
				'posts_per_page' => 100,
				'orderby'        => 'date',
				'order'          => 'DESC',
			)
		);

		return rest_ensure_response(
			array_map(
				function ( $p ) {
					$person_id = (int) get_post_meta( $p->ID, 'fv_person_id', true );
					return array(
						'id'          => $p->ID,
						'reference'   => get_post_meta( $p->ID, 'fv_reference', true ),
						'status'      => get_post_meta( $p->ID, 'fv_status', true ),
						'person_id'   => $person_id,
						'person_name' => $person_id ? get_the_title( $person_id ) : '',
						'proposed'    => fv_json_meta( $p->ID, 'fv_proposed_changes', array() ),
						'diff'        => fv_json_meta( $p->ID, 'fv_diff', array() ),
						'submitted_at' => get_post_meta( $p->ID, 'fv_submitted_at', true ),
					);
				},
				$posts
			)
		);
	}

	public function decide( WP_REST_Request $request ) {
		$id     = absint( $request->get_param( 'id' ) );
		$action = $request->get_param( 'action' );

		if ( ! current_user_can( 'fv_final_approve' ) && ! current_user_can( 'manage_options' ) ) {
			return fv_rest_error( 'fv_forbidden', __( 'Not authorized.', 'featured-voices-core' ), 403 );
		}

		if ( 'approve' === $action ) {
			$handler = new FV_Profile_Updates();
			$result  = $handler->apply_update( $id );
			if ( is_wp_error( $result ) ) {
				return $result;
			}
			return rest_ensure_response( array( 'ok' => true, 'status' => 'approved' ) );
		}

		update_post_meta( $id, 'fv_status', 'rejected' );
		FV_Audit::log( 'profile_update_rejected', 'profile_update', $id );
		return rest_ensure_response( array( 'ok' => true, 'status' => 'rejected' ) );
	}
}
