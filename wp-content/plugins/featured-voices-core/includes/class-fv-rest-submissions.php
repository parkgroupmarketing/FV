<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Public-facing Get Featured intake endpoints (AJAX multi-step form), plus
 * admin-only listing helpers used by the Admin Control Room.
 */
class FV_Rest_Submissions {

	public function __construct() {
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
	}

	public function register_routes() {
		register_rest_route(
			'fv/v1',
			'/get-featured/autosave',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'autosave' ),
				'permission_callback' => '__return_true',
			)
		);

		register_rest_route(
			'fv/v1',
			'/get-featured',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'submit' ),
				'permission_callback' => '__return_true',
			)
		);

		register_rest_route(
			'fv/v1',
			'/submissions',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'list_submissions' ),
				'permission_callback' => array( $this, 'admin_permission' ),
			)
		);

		register_rest_route(
			'fv/v1',
			'/submissions/(?P<id>\d+)',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'get_submission' ),
				'permission_callback' => array( $this, 'admin_permission' ),
			)
		);
	}

	public function admin_permission() {
		return current_user_can( 'edit_posts' );
	}

	public function autosave( WP_REST_Request $request ) {
		$token = $request->get_param( 'draft_token' ) ?: wp_generate_password( 12, false, false );
		$submissions = new FV_Submissions();
		$result = $submissions->autosave_draft( $token, $request->get_params() );
		$result['draft_token'] = $token;
		return rest_ensure_response( $result );
	}

	public function submit( WP_REST_Request $request ) {
		if ( ! $this->verify_nonce( $request ) ) {
			return fv_rest_error( 'fv_bad_nonce', __( 'Security check failed. Please refresh and try again.', 'featured-voices-core' ), 403 );
		}

		$submissions = new FV_Submissions();
		$result = $submissions->create_from_request( $request->get_params(), $_FILES ?: array(), true );

		if ( is_wp_error( $result ) ) {
			return $result;
		}

		return rest_ensure_response(
			array(
				'ok'        => true,
				'reference' => $result['reference'],
				'message'   => __( 'Thank you. Your submission has been received. This does not guarantee publication - our editorial team will review it.', 'featured-voices-core' ),
			)
		);
	}

	private function verify_nonce( WP_REST_Request $request ) {
		$nonce = $request->get_header( 'X-WP-Nonce' ) ?: $request->get_param( '_wpnonce' );
		return $nonce && wp_verify_nonce( $nonce, 'wp_rest' );
	}

	public function list_submissions( WP_REST_Request $request ) {
		$status = sanitize_text_field( $request->get_param( 'status' ) ?: '' );
		$args = array(
			'post_type'      => 'fv_submission',
			'post_status'    => 'private',
			'posts_per_page' => 100,
			'orderby'        => 'date',
			'order'          => 'DESC',
		);
		if ( $status ) {
			$args['meta_key']   = 'fv_status';
			$args['meta_value'] = $status;
		}
		$posts = get_posts( $args );

		return rest_ensure_response( array_map( array( $this, 'summary_payload' ), $posts ) );
	}

	public function get_submission( WP_REST_Request $request ) {
		$id   = absint( $request->get_param( 'id' ) );
		$post = get_post( $id );
		if ( ! $post || 'fv_submission' !== $post->post_type ) {
			return fv_rest_error( 'fv_not_found', __( 'Submission not found.', 'featured-voices-core' ), 404 );
		}

		return rest_ensure_response(
			array_merge(
				$this->summary_payload( $post ),
				array(
					'answers'        => fv_json_meta( $id, 'fv_answers', array() ),
					'ai_result'      => fv_json_meta( $id, 'fv_ai_result', array() ),
					'processing_log' => fv_json_meta( $id, 'fv_processing_log', array() ),
					'gallery_ids'    => fv_json_meta( $id, 'fv_gallery_ids', array() ),
				)
			)
		);
	}

	public function summary_payload( $post ) {
		$answers = fv_json_meta( $post->ID, 'fv_answers', array() );
		return array(
			'id'            => $post->ID,
			'reference'     => get_post_meta( $post->ID, 'fv_reference', true ),
			'status'        => get_post_meta( $post->ID, 'fv_status', true ) ?: 'new',
			'full_name'     => $answers['full_name'] ?? '',
			'title'         => $answers['title'] ?? '',
			'company'       => $answers['company'] ?? '',
			'submitted_at'  => get_post_meta( $post->ID, 'fv_submitted_at', true ),
			'completeness'  => fv_json_meta( $post->ID, 'fv_ai_result', array() )['completeness_score'] ?? null,
			'risk'          => fv_json_meta( $post->ID, 'fv_ai_result', array() )['verification_risk'] ?? null,
			'person_id'     => get_post_meta( $post->ID, 'fv_person_id', true ),
		);
	}
}
