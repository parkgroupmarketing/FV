<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers the Featured Voices custom post types: Person, Company, Article,
 * Submission (Get Featured intake) and Profile Update Request.
 */
class FV_CPT {

	public function __construct() {
		add_action( 'init', array( $this, 'register_post_types' ) );
	}

	public function register_post_types() {
		$this->register_person();
		$this->register_company();
		$this->register_article();
		$this->register_submission();
		$this->register_profile_update();
	}

	private function register_person() {
		register_post_type(
			'fv_person',
			array(
				'labels'             => array(
					'name'          => __( 'People', 'featured-voices-core' ),
					'singular_name' => __( 'Person', 'featured-voices-core' ),
					'add_new_item'  => __( 'Add New Person', 'featured-voices-core' ),
					'edit_item'     => __( 'Edit Person', 'featured-voices-core' ),
					'search_items'  => __( 'Search People', 'featured-voices-core' ),
				),
				'public'             => true,
				'has_archive'        => 'people',
				'rewrite'            => array( 'slug' => 'people', 'with_front' => false ),
				'show_in_rest'       => true,
				'menu_icon'          => 'dashicons-groups',
				'supports'           => array( 'title', 'editor', 'thumbnail', 'revisions', 'custom-fields' ),
				'capability_type'    => 'post',
				'map_meta_cap'       => true,
				'show_in_menu'       => 'featured-voices',
			)
		);
	}

	private function register_company() {
		register_post_type(
			'fv_company',
			array(
				'labels'             => array(
					'name'          => __( 'Companies', 'featured-voices-core' ),
					'singular_name' => __( 'Company', 'featured-voices-core' ),
					'add_new_item'  => __( 'Add New Company', 'featured-voices-core' ),
					'edit_item'     => __( 'Edit Company', 'featured-voices-core' ),
				),
				'public'             => true,
				'has_archive'        => 'companies',
				'rewrite'            => array( 'slug' => 'companies', 'with_front' => false ),
				'show_in_rest'       => true,
				'menu_icon'          => 'dashicons-building',
				'supports'           => array( 'title', 'editor', 'thumbnail', 'revisions', 'custom-fields' ),
				'capability_type'    => 'post',
				'map_meta_cap'       => true,
				'show_in_menu'       => 'featured-voices',
			)
		);
	}

	private function register_article() {
		register_post_type(
			'fv_article',
			array(
				'labels'             => array(
					'name'          => __( 'Articles', 'featured-voices-core' ),
					'singular_name' => __( 'Article', 'featured-voices-core' ),
					'add_new_item'  => __( 'Add New Article', 'featured-voices-core' ),
					'edit_item'     => __( 'Edit Article', 'featured-voices-core' ),
				),
				'public'             => true,
				'has_archive'        => 'articles',
				'rewrite'            => array( 'slug' => 'articles', 'with_front' => false ),
				'show_in_rest'       => true,
				'menu_icon'          => 'dashicons-media-text',
				'supports'           => array( 'title', 'editor', 'thumbnail', 'revisions', 'custom-fields', 'excerpt' ),
				'capability_type'    => 'post',
				'map_meta_cap'       => true,
				'show_in_menu'       => 'featured-voices',
			)
		);
	}

	private function register_submission() {
		register_post_type(
			'fv_submission',
			array(
				'labels'          => array(
					'name'          => __( 'Submissions', 'featured-voices-core' ),
					'singular_name' => __( 'Submission', 'featured-voices-core' ),
				),
				'public'          => false,
				'show_ui'         => true,
				'show_in_rest'    => false,
				'show_in_menu'    => false,
				'menu_icon'       => 'dashicons-media-document',
				'supports'        => array( 'title', 'custom-fields' ),
				'capability_type' => 'post',
				'map_meta_cap'    => true,
			)
		);
	}

	private function register_profile_update() {
		register_post_type(
			'fv_profile_update',
			array(
				'labels'          => array(
					'name'          => __( 'Profile Updates', 'featured-voices-core' ),
					'singular_name' => __( 'Profile Update Request', 'featured-voices-core' ),
				),
				'public'          => false,
				'show_ui'         => true,
				'show_in_rest'    => false,
				'show_in_menu'    => false,
				'menu_icon'       => 'dashicons-update',
				'supports'        => array( 'title', 'custom-fields' ),
				'capability_type' => 'post',
				'map_meta_cap'    => true,
			)
		);
	}
}
