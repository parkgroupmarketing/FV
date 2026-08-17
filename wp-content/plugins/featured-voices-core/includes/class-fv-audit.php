<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Append-only audit trail for profile creation, AI generation, approval,
 * update and publishing events.
 */
class FV_Audit {

	public function __construct() {}

	public static function log( $action, $object_type, $object_id = null, $old_state = null, $new_state = null ) {
		global $wpdb;
		$table = $wpdb->prefix . 'fv_audit_log';
		$user  = wp_get_current_user();

		$wpdb->insert(
			$table,
			array(
				'actor_id'    => $user && $user->ID ? $user->ID : null,
				'actor_name'  => $user && $user->ID ? $user->display_name : 'system',
				'action'      => sanitize_key( $action ),
				'object_type' => sanitize_key( $object_type ),
				'object_id'   => $object_id ? absint( $object_id ) : null,
				'old_state'   => $old_state ? wp_json_encode( $old_state ) : null,
				'new_state'   => $new_state ? wp_json_encode( $new_state ) : null,
				'created_at'  => current_time( 'mysql' ),
			),
			array( '%d', '%s', '%s', '%s', '%d', '%s', '%s', '%s' )
		);

		return $wpdb->insert_id;
	}

	public static function get_recent( $limit = 50, $object_type = '', $object_id = 0 ) {
		global $wpdb;
		$table = $wpdb->prefix . 'fv_audit_log';

		$where  = '1=1';
		$params = array();

		if ( $object_type ) {
			$where   .= ' AND object_type = %s';
			$params[] = $object_type;
		}
		if ( $object_id ) {
			$where   .= ' AND object_id = %d';
			$params[] = $object_id;
		}

		$sql = "SELECT * FROM {$table} WHERE {$where} ORDER BY created_at DESC LIMIT %d";
		$params[] = $limit;

		$prepared = $wpdb->prepare( $sql, $params );
		return $wpdb->get_results( $prepared, ARRAY_A );
	}
}
