<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Misc WP-CLI helper commands for local development.
 */
class FV_CLI_Commands {

	public static function create_admin( $args, $assoc_args ) {
		$email    = $assoc_args['email'] ?? 'admin@featuredvoices.local';
		$password = $assoc_args['password'] ?? 'FV-Dev-2026!ChangeMe';
		$login    = $assoc_args['login'] ?? 'fv_dev_admin';

		if ( get_user_by( 'login', $login ) || get_user_by( 'email', $email ) ) {
			WP_CLI::warning( 'Dev admin already exists.' );
			return;
		}

		$user_id = wp_insert_user(
			array(
				'user_login' => $login,
				'user_pass'  => $password,
				'user_email' => $email,
				'role'       => 'administrator',
			)
		);

		if ( is_wp_error( $user_id ) ) {
			WP_CLI::error( $user_id->get_error_message() );
			return;
		}

		WP_CLI::success( "Created dev admin: {$login} / {$email}" );
	}
}
