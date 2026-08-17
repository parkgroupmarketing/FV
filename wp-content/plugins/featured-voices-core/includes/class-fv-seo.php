<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Crawlable SEO: per-record meta title/description/canonical, Open Graph,
 * Person/Organization/Article/Breadcrumb structured data, and a simple XML
 * sitemap for the custom post types.
 */
class FV_SEO {

	public function __construct() {
		add_action( 'wp_head', array( $this, 'output_meta' ), 1 );
		add_action( 'wp_head', array( $this, 'output_structured_data' ), 2 );
		add_action( 'init', array( $this, 'register_sitemap_route' ) );
		add_action( 'template_redirect', array( $this, 'maybe_render_sitemap' ) );
		add_filter( 'redirect_canonical', array( $this, 'skip_canonical_for_sitemap' ) );
	}

	public function skip_canonical_for_sitemap( $redirect_url ) {
		if ( '1' === get_query_var( 'fv_sitemap' ) ) {
			return false;
		}
		return $redirect_url;
	}

	public function register_sitemap_route() {
		add_rewrite_rule( '^fv-sitemap\.xml$', 'index.php?fv_sitemap=1', 'top' );
		add_rewrite_tag( '%fv_sitemap%', '1' );
	}

	public function maybe_render_sitemap() {
		if ( '1' !== get_query_var( 'fv_sitemap' ) ) {
			return;
		}

		header( 'Content-Type: application/xml; charset=UTF-8' );
		$types = array( 'fv_person', 'fv_company', 'fv_article' );
		$posts = get_posts(
			array(
				'post_type'      => $types,
				'post_status'    => 'publish',
				'posts_per_page' => -1,
			)
		);

		echo '<?xml version="1.0" encoding="UTF-8"?>';
		echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
		foreach ( $posts as $post ) {
			printf(
				'<url><loc>%s</loc><lastmod>%s</lastmod></url>',
				esc_url( get_permalink( $post ) ),
				esc_html( get_the_modified_date( 'c', $post ) )
			);
		}
		echo '</urlset>';
		exit;
	}

	public function output_meta() {
		if ( is_singular( array( 'fv_person', 'fv_company', 'fv_article' ) ) ) {
			$id = get_the_ID();
			$title = get_post_meta( $id, 'fv_seo_title', true ) ?: get_the_title();
			$desc  = get_post_meta( $id, 'fv_seo_description', true ) ?: wp_trim_words( get_the_excerpt(), 30 );
			$og    = get_post_meta( $id, 'fv_og_summary', true ) ?: $desc;
			$image = get_the_post_thumbnail_url( $id, 'large' );

			printf( '<meta name="description" content="%s" />' . "\n", esc_attr( $desc ) );
			printf( '<link rel="canonical" href="%s" />' . "\n", esc_url( get_permalink( $id ) ) );
			printf( '<meta property="og:title" content="%s" />' . "\n", esc_attr( $title ) );
			printf( '<meta property="og:description" content="%s" />' . "\n", esc_attr( $og ) );
			printf( '<meta property="og:type" content="profile" />' . "\n" );
			if ( $image ) {
				printf( '<meta property="og:image" content="%s" />' . "\n", esc_url( $image ) );
			}
			printf( '<meta name="twitter:card" content="summary_large_image" />' . "\n" );
		}
	}

	public function output_structured_data() {
		if ( is_singular( 'fv_person' ) ) {
			$id = get_the_ID();
			$company_id = (int) get_post_meta( $id, 'fv_company_id', true );
			$schema = array(
				'@context'  => 'https://schema.org',
				'@type'     => 'Person',
				'name'      => get_the_title(),
				'jobTitle'  => get_post_meta( $id, 'fv_position', true ),
				'url'       => get_permalink(),
				'image'     => get_the_post_thumbnail_url( $id, 'large' ),
				'worksFor'  => $company_id ? array(
					'@type' => 'Organization',
					'name'  => get_the_title( $company_id ),
				) : null,
			);
			$this->print_json_ld( array_filter( $schema ) );
		}

		if ( is_singular( 'fv_company' ) ) {
			$id = get_the_ID();
			$schema = array(
				'@context' => 'https://schema.org',
				'@type'    => 'Organization',
				'name'     => get_the_title(),
				'url'      => get_permalink(),
				'logo'     => get_the_post_thumbnail_url( $id, 'large' ),
			);
			$this->print_json_ld( array_filter( $schema ) );
		}

		if ( is_singular( 'fv_article' ) ) {
			$id = get_the_ID();
			$person_id = (int) get_post_meta( $id, 'fv_person_id', true );
			$schema = array(
				'@context'      => 'https://schema.org',
				'@type'         => 'Article',
				'headline'      => get_the_title(),
				'datePublished' => get_the_date( 'c' ),
				'dateModified'  => get_the_modified_date( 'c' ),
				'author'        => $person_id ? array( '@type' => 'Person', 'name' => get_the_title( $person_id ) ) : null,
				'publisher'     => array( '@type' => 'Organization', 'name' => 'Featured Voices' ),
				'mainEntityOfPage' => get_permalink(),
			);
			$this->print_json_ld( array_filter( $schema ) );
		}
	}

	private function print_json_ld( $data ) {
		echo '<script type="application/ld+json">' . wp_json_encode( $data ) . '</script>' . "\n";
	}
}
