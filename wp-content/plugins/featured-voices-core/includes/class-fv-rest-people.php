<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Public People directory endpoint: instant AJAX/fetch filtering with
 * server-side pagination, cacheable responses, no full page reload.
 */
class FV_Rest_People {

	public function __construct() {
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
	}

	public function register_routes() {
		register_rest_route(
			'fv/v1',
			'/people',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'get_people' ),
				'permission_callback' => '__return_true',
			)
		);

		register_rest_route(
			'fv/v1',
			'/people/(?P<slug>[a-z0-9-]+)',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'get_person' ),
				'permission_callback' => '__return_true',
			)
		);

		register_rest_route(
			'fv/v1',
			'/facets/people',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'get_facets' ),
				'permission_callback' => '__return_true',
			)
		);
	}

	public function get_people( WP_REST_Request $request ) {
		$page     = max( 1, absint( $request->get_param( 'page' ) ?: 1 ) );
		$per_page = min( 24, max( 1, absint( $request->get_param( 'per_page' ) ?: 12 ) ) );
		$search   = sanitize_text_field( $request->get_param( 'q' ) ?: '' );

		$tax_query = array( 'relation' => 'AND' );

		$category = sanitize_text_field( $request->get_param( 'category' ) ?: '' );
		if ( $category ) {
			$tax_query[] = array(
				'taxonomy' => 'fv_person_category',
				'field'    => 'slug',
				'terms'    => explode( ',', $category ),
			);
		}

		$expertise = sanitize_text_field( $request->get_param( 'expertise' ) ?: '' );
		if ( $expertise ) {
			$tax_query[] = array(
				'taxonomy' => 'fv_expertise',
				'field'    => 'slug',
				'terms'    => explode( ',', $expertise ),
			);
		}

		$market = sanitize_text_field( $request->get_param( 'market' ) ?: '' );
		if ( $market ) {
			$tax_query[] = array(
				'taxonomy' => 'fv_market',
				'field'    => 'slug',
				'terms'    => explode( ',', $market ),
			);
		}

		$meta_query = array( 'relation' => 'AND' );

		$company = sanitize_text_field( $request->get_param( 'company' ) ?: '' );
		if ( $company ) {
			$meta_query[] = array(
				'key'   => 'fv_company_id',
				'value' => absint( $company ),
			);
		}

		$status = sanitize_text_field( $request->get_param( 'status' ) ?: '' );
		if ( $status && in_array( $status, array( 'verified', 'featured', 'newly_added' ), true ) ) {
			$meta_query[] = array(
				'key'   => 'fv_verification_status',
				'value' => $status,
			);
		}

		$args = array(
			'post_type'      => 'fv_person',
			'post_status'    => 'publish',
			'posts_per_page' => $per_page,
			'paged'          => $page,
			'orderby'        => 'title',
			'order'          => 'ASC',
		);

		if ( $search ) {
			$args['s'] = $search;
		}
		if ( count( $tax_query ) > 1 ) {
			$args['tax_query'] = $tax_query;
		}
		if ( count( $meta_query ) > 1 ) {
			$args['meta_query'] = $meta_query;
		}

		$query = new WP_Query( $args );

		$items = array_map( array( $this, 'card_payload' ), $query->posts );

		$used_preview = false;
		$preview_requested = '1' === $request->get_param( 'preview' ) && FV_Dev_Preview::is_allowed();
		if ( $preview_requested && 1 === $page ) {
			$preview_items = FV_Dev_Preview::get_preview_people( 30 );
			if ( $search ) {
				$preview_items = array_values(
					array_filter(
						$preview_items,
						function ( $p ) use ( $search ) {
							return false !== stripos( $p['name'] . ' ' . $p['position'] . ' ' . $p['company'], $search );
						}
					)
				);
			}
			if ( $preview_items ) {
				$items        = array_merge( $items, $preview_items );
				$used_preview = true;
			}
		}

		return rest_ensure_response(
			array(
				'items'       => $items,
				'total'       => (int) $query->found_posts + ( $used_preview ? count( $preview_items ) : 0 ),
				'total_pages' => (int) $query->max_num_pages,
				'page'        => $page,
				'preview'     => $used_preview,
			)
		);
	}

	public function get_person( WP_REST_Request $request ) {
		$slug = sanitize_title( $request->get_param( 'slug' ) );
		$post = get_page_by_path( $slug, OBJECT, 'fv_person' );

		if ( ! $post || 'publish' !== $post->post_status ) {
			return fv_rest_error( 'fv_not_found', __( 'Profile not found.', 'featured-voices-core' ), 404 );
		}

		return rest_ensure_response( $this->detail_payload( $post ) );
	}

	public function get_facets() {
		$categories = get_terms( array( 'taxonomy' => 'fv_person_category', 'hide_empty' => false ) );
		$expertise  = get_terms( array( 'taxonomy' => 'fv_expertise', 'hide_empty' => false ) );
		$markets    = get_terms( array( 'taxonomy' => 'fv_market', 'hide_empty' => false ) );

		$companies = get_posts(
			array(
				'post_type'      => 'fv_company',
				'post_status'    => 'publish',
				'posts_per_page' => 200,
				'orderby'        => 'title',
				'order'          => 'ASC',
			)
		);

		$format_terms = function( $terms ) {
			return array_map(
				function ( $t ) {
					return array( 'slug' => $t->slug, 'name' => $t->name, 'count' => $t->count );
				},
				is_array( $terms ) ? $terms : array()
			);
		};

		return rest_ensure_response(
			array(
				'categories' => $format_terms( $categories ),
				'expertise'  => $format_terms( $expertise ),
				'markets'    => $format_terms( $markets ),
				'companies'  => array_map(
					function ( $c ) {
						return array( 'id' => $c->ID, 'name' => $c->post_title );
					},
					$companies
				),
			)
		);
	}

	public function card_payload( $post ) {
		$company_id = (int) get_post_meta( $post->ID, 'fv_company_id', true );
		return array(
			'id'         => $post->ID,
			'slug'       => $post->post_name,
			'name'       => $post->post_title,
			'position'   => get_post_meta( $post->ID, 'fv_position', true ),
			'company'    => $company_id ? get_the_title( $company_id ) : '',
			'company_slug' => $company_id ? get_post_field( 'post_name', $company_id ) : '',
			'summary'    => get_post_meta( $post->ID, 'fv_profile_summary', true ),
			'headline'   => get_post_meta( $post->ID, 'fv_headline_recommended', true ),
			'portrait'   => get_the_post_thumbnail_url( $post->ID, 'medium' ) ?: '',
			'verification_status' => get_post_meta( $post->ID, 'fv_verification_status', true ) ?: 'newly_added',
			'categories' => wp_get_post_terms( $post->ID, 'fv_person_category', array( 'fields' => 'slugs' ) ),
			'expertise'  => wp_get_post_terms( $post->ID, 'fv_expertise', array( 'fields' => 'names' ) ),
			'url'        => get_permalink( $post->ID ),
		);
	}

	public function detail_payload( $post ) {
		$company_id = (int) get_post_meta( $post->ID, 'fv_company_id', true );
		return array_merge(
			$this->card_payload( $post ),
			array(
				'bio'             => get_post_meta( $post->ID, 'fv_bio', true ),
				'untold_story'    => get_post_meta( $post->ID, 'fv_untold_story', true ),
				'personal_note'   => get_post_meta( $post->ID, 'fv_personal_note', true ),
				'career_history'  => fv_json_meta( $post->ID, 'fv_career_history', array() ),
				'quotes'          => fv_json_meta( $post->ID, 'fv_quotes', array() ),
				'achievements'    => fv_json_meta( $post->ID, 'fv_achievements', array() ),
				'linkedin'        => get_post_meta( $post->ID, 'fv_linkedin', true ),
				'instagram'       => get_post_meta( $post->ID, 'fv_instagram', true ),
				'video_url'       => get_post_meta( $post->ID, 'fv_video_url', true ),
				'experience_label' => get_post_meta( $post->ID, 'fv_experience_label', true ),
				'seo_title'       => get_post_meta( $post->ID, 'fv_seo_title', true ),
				'seo_description' => get_post_meta( $post->ID, 'fv_seo_description', true ),
				'markets'         => wp_get_post_terms( $post->ID, 'fv_market', array( 'fields' => 'names' ) ),
				'company_id'      => $company_id,
				'related_articles' => $this->related_articles( $post->ID ),
			)
		);
	}

	private function related_articles( $person_id ) {
		$articles = get_posts(
			array(
				'post_type'      => 'fv_article',
				'post_status'    => 'publish',
				'meta_key'       => 'fv_person_id',
				'meta_value'     => $person_id,
				'posts_per_page' => 10,
			)
		);
		return array_map(
			function ( $a ) {
				return array(
					'id'      => $a->ID,
					'slug'    => $a->post_name,
					'title'   => $a->post_title,
					'excerpt' => $a->post_excerpt,
					'url'     => get_permalink( $a->ID ),
				);
			},
			$articles
		);
	}
}
