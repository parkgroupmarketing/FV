<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Feeds the homepage live filtration engine from real published profiles
 * (with a dummy fallback pool while the directory is still empty), so the
 * hero animation is database-driven rather than hardcoded.
 */
class FV_Rest_Hero {

	public function __construct() {
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
	}

	public function register_routes() {
		register_rest_route(
			'fv/v1',
			'/hero-pool',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'get_pool' ),
				'permission_callback' => '__return_true',
			)
		);
	}

	public function get_pool( WP_REST_Request $request ) {
		$pool_size = (int) get_option( 'fv_hero_pool_size', 30 );
		$preview   = '1' === $request->get_param( 'preview' ) && FV_Dev_Preview::is_allowed();

		$people = get_posts(
			array(
				'post_type'      => 'fv_person',
				'post_status'    => 'publish',
				'posts_per_page' => $pool_size,
				'orderby'        => 'rand',
				'meta_query'     => array(
					array(
						'key'   => 'fv_homepage_eligible',
						'value' => '1',
					),
				),
			)
		);

		$selected = array_map(
			function ( $p ) {
				return array(
					'id'       => $p->ID,
					'name'     => $p->post_title,
					'role'     => get_post_meta( $p->ID, 'fv_position', true ),
					'company'  => ( $cid = (int) get_post_meta( $p->ID, 'fv_company_id', true ) ) ? get_the_title( $cid ) : '',
					'portrait' => get_the_post_thumbnail_url( $p->ID, 'medium' ) ?: '',
					'verified' => true,
					'url'      => get_permalink( $p->ID ),
				);
			},
			$people
		);

		$used_preview = false;
		if ( $preview && count( $selected ) < $pool_size ) {
			$preview_items = FV_Dev_Preview::get_preview_hero_items( $pool_size - count( $selected ) );
			if ( $preview_items ) {
				$selected     = array_merge( $selected, $preview_items );
				$used_preview = true;
			}
		}

		$response = array(
			'selected'    => $selected,
			'total_ready' => count( $selected ),
			'is_live'     => count( $selected ) > 0,
			'preview'     => $used_preview,
		);

		return rest_ensure_response( $response );
	}
}
