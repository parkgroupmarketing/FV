<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Featured Voices Admin Control Room: a dedicated, fast, operational
 * dashboard distinct from the cinematic public site. Every page here is a
 * thin PHP shell that mounts a small vanilla-JS app talking to the fv/v1
 * REST API, so the owner can process several profiles in minutes.
 */
class FV_Admin {

	public function __construct() {
		add_action( 'admin_menu', array( $this, 'register_menu' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'admin_notices', array( $this, 'maybe_show_dev_password_notice' ) );

		new FV_Admin_Meta_Boxes();
	}

	public function register_menu() {
		add_menu_page(
			__( 'Featured Voices', 'featured-voices-core' ),
			__( 'Featured Voices', 'featured-voices-core' ),
			'edit_posts',
			'featured-voices',
			array( $this, 'render_dashboard' ),
			'dashicons-lightbulb',
			3
		);

		add_submenu_page( 'featured-voices', __( 'Dashboard', 'featured-voices-core' ), __( 'Dashboard', 'featured-voices-core' ), 'edit_posts', 'featured-voices', array( $this, 'render_dashboard' ) );
		add_submenu_page( 'featured-voices', __( 'Submissions', 'featured-voices-core' ), __( 'Submissions', 'featured-voices-core' ), 'edit_posts', 'fv-submissions', array( $this, 'render_submissions' ) );

		add_submenu_page( 'featured-voices', __( 'People', 'featured-voices-core' ), __( 'People', 'featured-voices-core' ), 'edit_posts', 'edit.php?post_type=fv_person' );
		add_submenu_page( 'featured-voices', __( 'Companies', 'featured-voices-core' ), __( 'Companies', 'featured-voices-core' ), 'edit_posts', 'edit.php?post_type=fv_company' );
		add_submenu_page( 'featured-voices', __( 'Articles / Stories', 'featured-voices-core' ), __( 'Articles / Stories', 'featured-voices-core' ), 'edit_posts', 'edit.php?post_type=fv_article' );

		add_submenu_page( 'featured-voices', __( 'Profile Updates', 'featured-voices-core' ), __( 'Profile Updates', 'featured-voices-core' ), 'edit_posts', 'fv-profile-updates', array( $this, 'render_profile_updates' ) );
		add_submenu_page( 'featured-voices', __( 'Final Approval', 'featured-voices-core' ), __( 'Final Approval', 'featured-voices-core' ), 'edit_posts', 'fv-final-approval', array( $this, 'render_final_approval' ) );
		add_submenu_page( 'featured-voices', __( 'Media', 'featured-voices-core' ), __( 'Media', 'featured-voices-core' ), 'upload_files', 'upload.php' );
		add_submenu_page( 'featured-voices', __( 'AI Processing', 'featured-voices-core' ), __( 'AI Processing', 'featured-voices-core' ), 'edit_posts', 'fv-ai-processing', array( $this, 'render_ai_processing' ) );
		add_submenu_page( 'featured-voices', __( 'Automation', 'featured-voices-core' ), __( 'Automation', 'featured-voices-core' ), 'manage_options', 'fv-automation', array( $this, 'render_automation' ) );
		add_submenu_page( 'featured-voices', __( 'Audit Log', 'featured-voices-core' ), __( 'Audit Log', 'featured-voices-core' ), 'edit_posts', 'fv-audit-log', array( $this, 'render_audit_log' ) );
		add_submenu_page( 'featured-voices', __( 'Settings', 'featured-voices-core' ), __( 'Settings', 'featured-voices-core' ), 'manage_options', 'fv-settings', array( $this, 'render_settings' ) );
	}

	public function enqueue_assets( $hook ) {
		if ( strpos( $hook, 'featured-voices' ) === false && strpos( $hook, 'fv-' ) === false && ! in_array( get_current_screen()->post_type ?? '', array( 'fv_person', 'fv_company', 'fv_article' ), true ) ) {
			return;
		}

		wp_enqueue_style( 'fv-admin', FV_CORE_URL . 'assets/admin/admin.css', array(), FV_CORE_VERSION );
		wp_enqueue_script( 'fv-admin', FV_CORE_URL . 'assets/admin/admin.js', array(), FV_CORE_VERSION, true );
		wp_localize_script(
			'fv-admin',
			'FV_ADMIN',
			array(
				'root'        => esc_url_raw( rest_url( 'fv/v1' ) ),
				'nonce'       => wp_create_nonce( 'wp_rest' ),
				'canApprove'  => current_user_can( 'fv_final_approve' ) || current_user_can( 'manage_options' ),
				'adminUrl'    => admin_url(),
			)
		);
	}

	public function maybe_show_dev_password_notice() {
		$user = wp_get_current_user();
		if ( get_user_meta( $user->ID, 'fv_force_password_change', true ) ) {
			echo '<div class="notice notice-warning"><p><strong>' . esc_html__( 'Featured Voices:', 'featured-voices-core' ) . '</strong> ' . esc_html__( 'You are signed in with the development seed admin account. Change this password (and the account) before any production deployment.', 'featured-voices-core' ) . '</p></div>';
		}
	}

	private function shell( $title, $mount_id, $extra = '' ) {
		echo '<div class="wrap fv-admin-wrap">';
		echo '<h1>' . esc_html( $title ) . '</h1>';
		echo $extra; // phpcs:ignore
		echo '<div id="' . esc_attr( $mount_id ) . '" class="fv-mount">' . esc_html__( 'Loading…', 'featured-voices-core' ) . '</div>';
		echo '</div>';
	}

	public function render_dashboard() {
		$this->shell( __( 'Featured Voices Dashboard', 'featured-voices-core' ), 'fv-app-dashboard' );
	}

	public function render_submissions() {
		$this->shell( __( 'Submissions', 'featured-voices-core' ), 'fv-app-submissions' );
	}

	public function render_final_approval() {
		$this->shell( __( 'Final Approval', 'featured-voices-core' ), 'fv-app-final-approval' );
	}

	public function render_profile_updates() {
		$this->shell( __( 'Profile Update Requests', 'featured-voices-core' ), 'fv-app-profile-updates' );
	}

	public function render_ai_processing() {
		$this->shell( __( 'AI Processing', 'featured-voices-core' ), 'fv-app-ai-processing' );
	}

	public function render_audit_log() {
		$this->shell( __( 'Audit Log', 'featured-voices-core' ), 'fv-app-audit-log' );
	}

	public function render_automation() {
		$seed_url = wp_nonce_url( admin_url( 'admin-post.php?action=fv_run_seed_import' ), 'fv_seed_import' );
		$extra = '<p>' . esc_html__( 'Import the Featured Voices Profile & Article Master seed content as Draft submissions that flow through the normal AI + Final Approval pipeline.', 'featured-voices-core' ) . '</p>';
		$extra .= '<p><a href="' . esc_url( $seed_url ) . '" class="button button-secondary">' . esc_html__( 'Run seed import', 'featured-voices-core' ) . '</a></p>';
		$extra .= '<hr/>';
		$this->shell( __( 'Automation', 'featured-voices-core' ), 'fv-app-automation', $extra );
	}

	public function render_settings() {
		$this->shell( __( 'AI & Editorial Settings', 'featured-voices-core' ), 'fv-app-settings' );
	}
}
