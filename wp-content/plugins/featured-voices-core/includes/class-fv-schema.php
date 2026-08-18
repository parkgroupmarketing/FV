<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Handles plugin activation: custom tables, default options, roles, seed admin.
 */
class FV_Schema {

	public static function activate() {
		self::create_tables();
		self::add_capabilities();
		self::seed_default_options();
		self::maybe_create_dev_admin();

		// Ensure CPT rewrite rules exist before flushing.
		new FV_CPT();
		new FV_Taxonomies();
		flush_rewrite_rules();
	}

	public static function deactivate() {
		flush_rewrite_rules();
	}

	private static function create_tables() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$charset_collate = $wpdb->get_charset_collate();
		$table           = $wpdb->prefix . 'fv_audit_log';

		$sql = "CREATE TABLE {$table} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			actor_id BIGINT UNSIGNED NULL,
			actor_name VARCHAR(191) NULL,
			action VARCHAR(100) NOT NULL,
			object_type VARCHAR(50) NOT NULL,
			object_id BIGINT UNSIGNED NULL,
			old_state LONGTEXT NULL,
			new_state LONGTEXT NULL,
			created_at DATETIME NOT NULL,
			PRIMARY KEY  (id),
			KEY object_type_id (object_type, object_id),
			KEY action_idx (action),
			KEY created_at_idx (created_at)
		) {$charset_collate};";

		dbDelta( $sql );

		update_option( 'fv_core_db_version', FV_CORE_VERSION );
	}

	private static function add_capabilities() {
		$admin = get_role( 'administrator' );
		if ( $admin ) {
			$caps = array(
				'fv_manage_submissions',
				'fv_manage_people',
				'fv_manage_companies',
				'fv_manage_articles',
				'fv_manage_profile_updates',
				'fv_final_approve',
				'fv_manage_ai_settings',
				'fv_view_audit_log',
			);
			foreach ( $caps as $cap ) {
				$admin->add_cap( $cap );
			}
		}

		// Featured Voices Editor role: can process everything except final publish.
		if ( ! get_role( 'fv_editor' ) ) {
			add_role(
				'fv_editor',
				__( 'Featured Voices Editor', 'featured-voices-core' ),
				array(
					'read'                    => true,
					'fv_manage_submissions'   => true,
					'fv_manage_people'        => true,
					'fv_manage_companies'     => true,
					'fv_manage_articles'      => true,
					'fv_manage_profile_updates' => true,
					'fv_manage_ai_settings'   => true,
					'fv_view_audit_log'       => true,
					'fv_final_approve'        => false,
				)
			);
		}
	}

	private static function seed_default_options() {
		if ( false === get_option( 'fv_ai_prompts' ) ) {
			update_option( 'fv_ai_prompts', FV_AI_Settings::default_prompts() );
		}
		if ( false === get_option( 'fv_ai_provider' ) ) {
			update_option( 'fv_ai_provider', 'mock' );
		}
		if ( false === get_option( 'fv_hero_pool_size' ) ) {
			update_option( 'fv_hero_pool_size', 30 );
		}
	}

	/**
	 * Create a development-only admin seed account. Never runs on a site
	 * flagged as production (WP_ENVIRONMENT_TYPE === 'production').
	 */
	private static function maybe_create_dev_admin() {
		if ( function_exists( 'wp_get_environment_type' ) && 'production' === wp_get_environment_type() ) {
			return;
		}

		$existing = get_user_by( 'login', 'fv_dev_admin' );
		if ( $existing ) {
			return;
		}

		$email    = 'admin@featuredvoices.local';
		$password = 'FV-Dev-2026!ChangeMe';

		if ( get_user_by( 'email', $email ) ) {
			return;
		}

		$user_id = wp_insert_user(
			array(
				'user_login' => 'fv_dev_admin',
				'user_pass'  => $password,
				'user_email' => $email,
				'role'       => 'administrator',
				'first_name' => 'Featured Voices',
				'last_name'  => 'Dev Admin',
			)
		);

		if ( ! is_wp_error( $user_id ) ) {
			update_user_meta( $user_id, 'fv_force_password_change', 1 );
		}
	}
}
