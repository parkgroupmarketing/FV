<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers taxonomies shared across People, Companies and Articles so the
 * homepage, directories, profile pages and admin all read from one source
 * of truth.
 */
class FV_Taxonomies {

	public function __construct() {
		add_action( 'init', array( $this, 'register_taxonomies' ), 5 );
		add_action( 'init', array( $this, 'maybe_seed_terms' ), 20 );
	}

	public function register_taxonomies() {
		register_taxonomy(
			'fv_person_category',
			array( 'fv_person' ),
			array(
				'labels'       => array( 'name' => __( 'Primary Categories', 'featured-voices-core' ) ),
				'hierarchical' => false,
				'public'       => true,
				'show_in_rest' => true,
				'rewrite'      => array( 'slug' => 'people-category' ),
			)
		);

		register_taxonomy(
			'fv_expertise',
			array( 'fv_person', 'fv_article' ),
			array(
				'labels'       => array( 'name' => __( 'Expertise', 'featured-voices-core' ) ),
				'hierarchical' => false,
				'public'       => true,
				'show_in_rest' => true,
				'rewrite'      => array( 'slug' => 'expertise' ),
			)
		);

		register_taxonomy(
			'fv_market',
			array( 'fv_person', 'fv_company', 'fv_article' ),
			array(
				'labels'       => array( 'name' => __( 'Market / Geography', 'featured-voices-core' ) ),
				'hierarchical' => false,
				'public'       => true,
				'show_in_rest' => true,
				'rewrite'      => array( 'slug' => 'market' ),
			)
		);

		register_taxonomy(
			'fv_company_type',
			array( 'fv_company' ),
			array(
				'labels'       => array( 'name' => __( 'Company Type', 'featured-voices-core' ) ),
				'hierarchical' => false,
				'public'       => true,
				'show_in_rest' => true,
				'rewrite'      => array( 'slug' => 'company-type' ),
			)
		);
	}

	public function maybe_seed_terms() {
		if ( get_option( 'fv_taxonomy_terms_seeded' ) ) {
			return;
		}

		foreach ( fv_person_primary_categories() as $slug => $label ) {
			if ( ! term_exists( $slug, 'fv_person_category' ) ) {
				wp_insert_term( $label, 'fv_person_category', array( 'slug' => $slug ) );
			}
		}

		foreach ( fv_company_categories() as $slug => $label ) {
			if ( ! term_exists( $slug, 'fv_company_type' ) ) {
				wp_insert_term( $label, 'fv_company_type', array( 'slug' => $slug ) );
			}
		}

		update_option( 'fv_taxonomy_terms_seeded', 1 );
	}
}
