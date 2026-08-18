<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Development Mode preview support.
 *
 * Lets the *frontend theme* optionally render Submission records that are
 * still awaiting Final Approval (e.g. freshly seeded content) so the public
 * design can be art-directed before real published content exists.
 *
 * This is purely additive and read-only: it never changes a Submission's
 * status, never touches the Person/Company/Article publish pipeline, and is
 * only reachable when the site is not flagged as a production environment.
 * The hard publishing rule is unaffected - Approve & Publish in
 * FV_Approval remains the only path that makes anything publicly live for
 * a normal (non-preview) visitor.
 */
class FV_Dev_Preview {

	public static function is_allowed() {
		if ( function_exists( 'wp_get_environment_type' ) && 'production' === wp_get_environment_type() ) {
			return false;
		}
		return true;
	}

	/**
	 * Submissions that have an AI package but are not yet published,
	 * formatted like the public Person card payload plus a `preview` flag.
	 */
	public static function get_preview_people( $limit = 30 ) {
		if ( ! self::is_allowed() ) {
			return array();
		}

		$posts = get_posts(
			array(
				'post_type'      => 'fv_submission',
				'post_status'    => 'private',
				'posts_per_page' => $limit,
				'meta_query'     => array(
					array(
						'key'     => 'fv_status',
						'value'   => array( 'published' ),
						'compare' => 'NOT IN',
					),
				),
			)
		);

		$items = array();
		foreach ( $posts as $post ) {
			$answers = fv_json_meta( $post->ID, 'fv_answers', array() );
			$package = fv_json_meta( $post->ID, 'fv_ai_result', array() );
			if ( empty( $answers['full_name'] ) ) {
				continue;
			}

			$items[] = array(
				'id'         => 'preview-' . $post->ID,
				'slug'       => sanitize_title( $answers['full_name'] ),
				'name'       => $answers['full_name'],
				'position'   => $answers['title'] ?? '',
				'company'    => $answers['company'] ?? '',
				'summary'    => $package['profile_summary'] ?? '',
				'headline'   => $package['recommended_headline'] ?? '',
				'portrait'   => '',
				'verification_status' => 'newly_added',
				'categories' => array(),
				'expertise'  => $package['expertise_tags'] ?? array(),
				'url'        => '#preview-' . $post->ID,
				'preview'    => true,
			);
		}

		return $items;
	}

	/**
	 * Same records shaped for the homepage hero pool payload.
	 */
	public static function get_preview_hero_items( $limit = 12 ) {
		$people = self::get_preview_people( $limit );
		return array_map(
			function ( $p ) {
				return array(
					'id'       => $p['id'],
					'name'     => $p['name'],
					'role'     => $p['position'],
					'company'  => $p['company'],
					'portrait' => '',
					'verified' => true,
					'url'      => $p['url'],
					'preview'  => true,
				);
			},
			$people
		);
	}
}
