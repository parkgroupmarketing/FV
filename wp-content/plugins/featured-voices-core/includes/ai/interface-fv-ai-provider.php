<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

interface FV_AI_Provider_Interface {

	/**
	 * Generate the editorial content package from structured submission data.
	 *
	 * @param array $data    Normalized submission answers (see FV_Submissions::normalize()).
	 * @param array $prompts Editable prompt templates from FV_AI_Settings.
	 * @return array|WP_Error Editorial package array, or WP_Error on provider failure.
	 */
	public function generate( array $data, array $prompts );

	public function get_label();
}
