<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Public Companies directory endpoint. Company pages automatically aggregate
 * their related people and articles - no duplicate admin data entry.
 */
class FV_Rest_Companies {

	public function __construct() {
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
	}

	public function register_routes() {
		register_rest_route(
			'fv/v1',
			'/companies',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'get_companies' ),
				'permission_callback' => '__return_true',
			)
		);

		register_rest_route(
			'fv/v1',
			'/companies/(?P<slug>[a-z0-9-]+)',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'get_company' ),
				'permission_callback' => '__return_true',
			)
		);

		register_rest_route(
			'fv/v1',
			'/facets/companies',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'get_facets' ),
				'permission_callback' => '__return_true',
			)
		);
	}

	public function get_companies( WP_REST_Request $request ) {
		$page     = max( 1, absint( $request->get_param( 'page' ) ?: 1 ) );
		$per_page = min( 24, max( 1, absint( $request->get_param( 'per_page' ) ?: 12 ) ) );
		$search   = sanitize_text_field( $request->get_param( 'q' ) ?: '' );
		$type     = sanitize_text_field( $request->get_param( 'type' ) ?: '' );

		$args = array(
			'post_type'      => 'fv_company',
			'post_status'    => 'publish',
			'posts_per_page' => $per_page,
			'paged'          => $page,
			'orderby'        => 'title',
			'order'          => 'ASC',
		);

		if ( $search ) {
			$args['s'] = $search;
		}
		if ( $type ) {
			$args['tax_query'] = array(
				array(
					'taxonomy' => 'fv_company_type',
					'field'    => 'slug',
					'terms'    => explode( ',', $type ),
				),
			);
		}

		$query = new WP_Query( $args );
		$items = array_map( array( $this, 'card_payload' ), $query->posts );

		return rest_ensure_response(
			array(
				'items'       => $items,
				'total'       => (int) $query->found_posts,
				'total_pages' => (int) $query->max_num_pages,
				'page'        => $page,
			)
		);
	}

	public function get_company( WP_REST_Request $request ) {
		$slug = sanitize_title( $request->get_param( 'slug' ) );
		$post = get_page_by_path( $slug, OBJECT, 'fv_company' );

		if ( ! $post || 'publish' !== $post->post_status ) {
			return fv_rest_error( 'fv_not_found', __( 'Company not found.', 'featured-voices-core' ), 404 );
		}

		$people = get_posts(
			array(
				'post_type'      => 'fv_person',
				'post_status'    => 'publish',
				'meta_key'       => 'fv_company_id',
				'meta_value'     => $post->ID,
				'posts_per_page' => 50,
			)
		);

		$articles = get_posts(
			array(
				'post_type'      => 'fv_article',
				'post_status'    => 'publish',
				'meta_key'       => 'fv_company_id',
				'meta_value'     => $post->ID,
				'posts_per_page' => 50,
			)
		);

		$rest_people = new FV_Rest_People();

		return rest_ensure_response(
			array_merge(
				$this->card_payload( $post ),
				array(
					'website'     => get_post_meta( $post->ID, 'fv_website', true ),
					'description' => $post->post_content,
					'people'      => array_map( array( $rest_people, 'card_payload' ), $people ),
					'leadership'  => array_values(
						array_filter(
							array_map( array( $rest_people, 'card_payload' ), $people ),
							function ( $p ) {
								return in_array( 'founders-ceos', $p['categories'], true ) || in_array( 'developer-leadership', $p['categories'], true );
							}
						)
					),
					'articles'    => array_map(
						function ( $a ) {
							return array(
								'id'    => $a->ID,
								'slug'  => $a->post_name,
								'title' => $a->post_title,
								'url'   => get_permalink( $a->ID ),
							);
						},
						$articles
					),
				)
			)
		);
	}

	public function get_facets() {
		$types = get_terms( array( 'taxonomy' => 'fv_company_type', 'hide_empty' => false ) );
		return rest_ensure_response(
			array(
				'types' => array_map(
					function ( $t ) {
						return array( 'slug' => $t->slug, 'name' => $t->name, 'count' => $t->count );
					},
					is_array( $types ) ? $types : array()
				),
			)
		);
	}

	public function card_payload( $post ) {
		$people_count = count(
			get_posts(
				array(
					'post_type'      => 'fv_person',
					'post_status'    => 'publish',
					'meta_key'       => 'fv_company_id',
					'meta_value'     => $post->ID,
					'posts_per_page' => -1,
					'fields'         => 'ids',
				)
			)
		);

		return array(
			'id'          => $post->ID,
			'slug'        => $post->post_name,
			'name'        => $post->post_title,
			'logo'        => get_the_post_thumbnail_url( $post->ID, 'medium' ) ?: '',
			'types'       => wp_get_post_terms( $post->ID, 'fv_company_type', array( 'fields' => 'slugs' ) ),
			'people_count' => $people_count,
			'url'         => get_permalink( $post->ID ),
		);
	}
}
