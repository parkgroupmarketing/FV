<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Optional live provider. Only used when an API key is configured server
 * side (never exposed to the browser). Falls back to the mock provider
 * automatically on any failure so AI outages never block manual operation.
 */
class FV_AI_Provider_OpenAI implements FV_AI_Provider_Interface {

	private $api_key;

	public function __construct( $api_key ) {
		$this->api_key = $api_key;
	}

	public function get_label() {
		return __( 'OpenAI (server-side, editable prompts)', 'featured-voices-core' );
	}

	public function generate( array $data, array $prompts ) {
		if ( empty( $this->api_key ) ) {
			return fv_rest_error( 'fv_ai_no_key', __( 'No AI API key configured.', 'featured-voices-core' ) );
		}

		$system = $prompts['system_voice'] ?? '';
		$user_payload = wp_json_encode( $data );

		$instruction = "Using ONLY the JSON facts provided, produce a JSON object with these keys: profile_summary, bio, article_body, opening_hook, headline_options (array of 10), recommended_headline, career_timeline (array), key_achievements (array), main_achievement, quotes (array), philosophy_summary, personal_note, instagram_caption, linkedin_caption, seo_title, seo_description, og_summary, expertise_tags (array). Never invent facts not present in the JSON. If information for a field is missing, return an empty string or empty array for it instead of guessing.\n\nFacts JSON:\n" . $user_payload;

		$body = array(
			'model'    => apply_filters( 'fv_ai_openai_model', 'gpt-4o-mini' ),
			'messages' => array(
				array( 'role' => 'system', 'content' => $system ),
				array( 'role' => 'user', 'content' => $instruction ),
			),
			'response_format' => array( 'type' => 'json_object' ),
			'temperature' => 0.4,
		);

		$response = wp_remote_post(
			'https://api.openai.com/v1/chat/completions',
			array(
				'timeout' => 45,
				'headers' => array(
					'Authorization' => 'Bearer ' . $this->api_key,
					'Content-Type'  => 'application/json',
				),
				'body'    => wp_json_encode( $body ),
			)
		);

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$code = wp_remote_retrieve_response_code( $response );
		if ( $code < 200 || $code >= 300 ) {
			return fv_rest_error( 'fv_ai_provider_error', 'OpenAI request failed with status ' . $code );
		}

		$json = json_decode( wp_remote_retrieve_body( $response ), true );
		$content = $json['choices'][0]['message']['content'] ?? '';
		$parsed  = json_decode( $content, true );

		if ( ! is_array( $parsed ) ) {
			return fv_rest_error( 'fv_ai_parse_error', __( 'AI provider returned an unparseable response.', 'featured-voices-core' ) );
		}

		$parsed['provider']       = 'openai';
		$parsed['provider_label'] = $this->get_label();

		return $parsed;
	}
}
