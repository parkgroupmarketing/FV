<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Stores and exposes the editable AI prompt templates and provider
 * configuration so the Featured Voices editorial voice can evolve from the
 * admin dashboard without code changes.
 */
class FV_AI_Settings {

	const OPTION_PROMPTS  = 'fv_ai_prompts';
	const OPTION_PROVIDER = 'fv_ai_provider';

	public function __construct() {}

	public static function default_prompts() {
		return array(
			'system_voice' => "You are the Featured Voices editorial engine for Dubai real estate. Write in a factual, business-editorial tone: direct, curiosity-led, achievement-led and human. Never invent sales figures, awards, dates, employers, titles, client numbers, years of experience or achievements. Preserve the submitter's meaning. Flag uncertainty instead of resolving it silently.",
			'headline'     => 'Generate 10 achievement-led, factual, business-editorial headline options (and one recommendation) from the submitted achievements and journey. Avoid generic motivational language.',
			'article'      => 'Write a long-form Featured Voices article using only the facts, quotes and context supplied. Open with a story hook. Do not add figures, dates, employers or achievements that were not supplied.',
			'bio'          => 'Write a concise editorial biography / About section (2-3 paragraphs) using only supplied facts.',
			'summary'      => 'Write a 50 to 100 word profile summary using only supplied facts.',
			'philosophy'   => "Summarise the person's leadership / professional philosophy using their own words and quotes where available.",
			'personal_note' => 'Write a short, warm Personal Note in editorial voice using only supplied facts.',
			'captions'     => 'Write one Instagram caption and one LinkedIn caption promoting the profile, achievement-led and factual.',
			'seo'          => 'Write an SEO title (<= 60 chars), meta description (<= 155 chars) and Open Graph summary using only supplied facts.',
		);
	}

	public function get_prompts() {
		$stored = get_option( self::OPTION_PROMPTS, array() );
		return wp_parse_args( $stored, self::default_prompts() );
	}

	public function update_prompts( array $prompts ) {
		$clean = array();
		foreach ( $prompts as $key => $value ) {
			$clean[ sanitize_key( $key ) ] = sanitize_textarea_field( $value );
		}
		update_option( self::OPTION_PROMPTS, wp_parse_args( $clean, $this->get_prompts() ) );
	}

	public function get_provider() {
		return get_option( self::OPTION_PROVIDER, 'mock' );
	}

	public function set_provider( $provider ) {
		update_option( self::OPTION_PROVIDER, sanitize_key( $provider ) );
	}

	public function has_api_key() {
		if ( defined( 'FV_AI_API_KEY' ) && FV_AI_API_KEY ) {
			return true;
		}
		return (bool) get_option( 'fv_ai_api_key' );
	}

	public function get_api_key() {
		if ( defined( 'FV_AI_API_KEY' ) && FV_AI_API_KEY ) {
			return FV_AI_API_KEY;
		}
		return get_option( 'fv_ai_api_key', '' );
	}
}
