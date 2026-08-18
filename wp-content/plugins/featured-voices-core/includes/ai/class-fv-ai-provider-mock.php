<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Default, fully offline "AI" provider. It never invents facts: every output
 * field is assembled and templated exclusively from the submitter's own
 * answers. This provider is what powers the pipeline out of the box (no API
 * key required) and is the safe fallback whenever a live model provider is
 * unavailable, guaranteeing "AI failure must never prevent manual operation".
 *
 * A real language-model provider (e.g. FV_AI_Provider_OpenAI) can be enabled
 * from Admin > Settings > AI without any code changes; it receives the same
 * editable prompts from FV_AI_Settings.
 */
class FV_AI_Provider_Mock implements FV_AI_Provider_Interface {

	public function get_label() {
		return __( 'Featured Voices Rules Engine (offline, no invented facts)', 'featured-voices-core' );
	}

	public function generate( array $d, array $prompts ) {
		$name        = $d['full_name'] ?? '';
		$title       = $d['title'] ?? '';
		$company     = $d['company'] ?? '';
		$achievement = trim( $d['main_achievement'] ?? '' );
		$known_for   = trim( $d['best_known_for'] ?? '' );
		$hook_fact   = $achievement ?: $known_for;

		$headline_options = $this->build_headlines( $name, $title, $company, $achievement, $known_for );
		$quotes           = $this->extract_quotes( $d );
		$timeline         = $this->build_timeline( $d );
		$achievements     = $this->list_from_text( $d['measurable_results'] ?? '' );
		if ( empty( $achievements ) ) {
			$achievements = $this->list_from_text( $d['milestones'] ?? '' );
		}
		$expertise_tags = $this->split_list( ( $d['expertise'] ?? '' ) . ',' . ( $d['specialist_topics'] ?? '' ) . ',' . ( $d['function'] ?? '' ) );

		$summary  = $this->build_summary( $name, $title, $company, $d );
		$bio      = $this->build_bio( $name, $d );
		$hook     = $this->build_hook( $name, $hook_fact );
		$article  = $this->build_article( $name, $title, $company, $hook, $d );
		$phil     = $this->build_philosophy( $d );
		$note     = $this->build_personal_note( $name, $d );

		return array(
			'profile_summary'      => $summary,
			'bio'                  => $bio,
			'article_body'         => $article,
			'opening_hook'         => $hook,
			'headline_options'     => $headline_options,
			'recommended_headline' => $headline_options[0] ?? '',
			'career_timeline'      => $timeline,
			'key_achievements'     => $achievements,
			'main_achievement'     => $achievement ?: $known_for,
			'quotes'               => $quotes,
			'philosophy_summary'   => $phil,
			'personal_note'        => $note,
			'instagram_caption'    => $this->build_caption( $name, $title, $hook_fact, 'instagram' ),
			'linkedin_caption'     => $this->build_caption( $name, $title, $hook_fact, 'linkedin' ),
			'seo_title'            => $this->truncate( trim( "$name | $title" . ( $company ? " at $company" : '' ) ) . ' | Featured Voices', 60 ),
			'seo_description'      => $this->truncate( $summary, 155 ),
			'og_summary'           => $this->truncate( $summary, 200 ),
			'expertise_tags'       => $expertise_tags,
			'provider'             => 'mock',
			'provider_label'       => $this->get_label(),
		);
	}

	private function build_summary( $name, $title, $company, $d ) {
		$parts = array();
		$intro = trim( "$name is a $title" . ( $company ? " at $company" : '' ) . '.' );
		$parts[] = $intro;
		if ( ! empty( $d['best_known_for'] ) ) {
			$parts[] = trim( $d['best_known_for'] );
		} elseif ( ! empty( $d['main_achievement'] ) ) {
			$parts[] = trim( $d['main_achievement'] );
		}
		if ( ! empty( $d['motivation'] ) ) {
			$parts[] = 'Motivated by: ' . trim( $d['motivation'] );
		}
		$summary = implode( ' ', $parts );
		return $this->fit_word_range( $summary, 50, 100 );
	}

	private function build_bio( $name, $d ) {
		$p1 = trim( $d['journey_start'] ?? '' );
		$p2 = trim( $d['background'] ?? '' );
		$p3 = trim( $d['motivation'] ?? '' );
		$paras = array_filter( array( $p1, $p2, $p3 ) );
		if ( empty( $paras ) ) {
			return '';
		}
		return implode( "\n\n", array_map( 'esc_html', $paras ) );
	}

	private function build_hook( $name, $fact ) {
		if ( $fact ) {
			return trim( "$name's story is anchored in one fact: " . $fact );
		}
		return trim( "$name's Featured Voices story begins with a simple question: what does it take to build a career in Dubai real estate?" );
	}

	private function build_article( $name, $title, $company, $hook, $d ) {
		$sections = array();
		$sections[] = $hook;

		if ( ! empty( $d['journey_start'] ) ) {
			$sections[] = trim( $d['journey_start'] );
		}
		if ( ! empty( $d['background'] ) ) {
			$sections[] = trim( $d['background'] );
		}
		if ( ! empty( $d['biggest_challenge'] ) ) {
			$sections[] = 'One of the defining challenges came down to this: ' . trim( $d['biggest_challenge'] );
		}
		if ( ! empty( $d['turning_point'] ) ) {
			$sections[] = 'The turning point: ' . trim( $d['turning_point'] );
		}
		if ( ! empty( $d['main_achievement'] ) ) {
			$sections[] = 'The achievement that anchors this profile: ' . trim( $d['main_achievement'] );
		}
		if ( ! empty( $d['major_projects'] ) ) {
			$sections[] = 'Notable projects and milestones: ' . trim( $d['major_projects'] );
		}
		if ( ! empty( $d['leadership_philosophy'] ) ) {
			$sections[] = trim( $name ) . ' summarises the philosophy behind the work directly: "' . trim( $d['leadership_philosophy'] ) . '"';
		}
		if ( ! empty( $d['advice_newcomers'] ) ) {
			$sections[] = 'Advice to newcomers: ' . trim( $d['advice_newcomers'] );
		}
		$sections[] = trim( "Featured Voices presents $name as part of the people shaping Dubai real estate, documented here for the record." );

		return implode( "\n\n", array_map( 'esc_html', array_filter( $sections ) ) );
	}

	private function build_philosophy( $d ) {
		$parts = array_filter( array(
			trim( $d['leadership_philosophy'] ?? '' ),
			trim( $d['professional_mindset'] ?? '' ),
			trim( $d['biggest_lesson'] ?? '' ),
		) );
		return implode( ' ', $parts );
	}

	private function build_personal_note( $name, $d ) {
		$fact = trim( $d['turning_point'] ?? $d['motivation'] ?? '' );
		if ( ! $fact ) {
			return '';
		}
		return "A personal note from $name's Featured Voices story: " . $fact;
	}

	private function build_caption( $name, $title, $fact, $platform ) {
		$base = trim( "Meet $name, $title." . ( $fact ? ' ' . $fact : '' ) );
		if ( 'instagram' === $platform ) {
			return $this->truncate( $base . ' #FeaturedVoices #DubaiRealEstate', 220 );
		}
		return $this->truncate( $base . ' Read the full story on Featured Voices.', 300 );
	}

	private function build_headlines( $name, $title, $company, $achievement, $known_for ) {
		$fact = $achievement ?: $known_for;
		$options = array();

		if ( $fact ) {
			$options[] = "$name: $fact";
			$options[] = "How $name Built $fact";
			$options[] = "$fact - The Story Behind $name's Career";
			$options[] = "$name On The Journey Behind $fact";
			$options[] = "Inside $fact: $name's Featured Voices Story";
		}
		$options[] = trim( "$name, $title" . ( $company ? " At $company" : '' ) );
		$options[] = trim( "The Career Behind $name's Work In Dubai Real Estate" );
		$options[] = trim( "$name On Building A Career In Dubai Real Estate" );
		$options[] = trim( "What $name Learned Building A Career At " . ( $company ?: 'Dubai Real Estate' ) );
		$options[] = trim( "Featured Voices: $name" );

		$options = array_values( array_unique( array_filter( $options ) ) );
		return array_slice( $options, 0, 10 );
	}

	private function extract_quotes( array $d ) {
		$quotes = array();
		foreach ( array( 'leadership_philosophy', 'advice_newcomers', 'biggest_lesson', 'professional_mindset' ) as $field ) {
			if ( ! empty( $d[ $field ] ) ) {
				$text = trim( $d[ $field ] );
				if ( strlen( $text ) > 5 ) {
					$quotes[] = $text;
				}
			}
		}
		return array_values( array_unique( $quotes ) );
	}

	private function build_timeline( array $d ) {
		$items = array();
		foreach ( array( 'journey_start', 'major_projects', 'milestones' ) as $field ) {
			foreach ( $this->list_from_text( $d[ $field ] ?? '' ) as $line ) {
				$items[] = $line;
			}
		}
		return $items;
	}

	private function list_from_text( $text ) {
		$text = trim( (string) $text );
		if ( '' === $text ) {
			return array();
		}
		$parts = preg_split( '/[\r\n;]+/', $text );
		$parts = array_map( 'trim', $parts );
		return array_values( array_filter( $parts ) );
	}

	private function split_list( $text ) {
		$parts = array_map( 'trim', explode( ',', (string) $text ) );
		return array_values( array_unique( array_filter( $parts ) ) );
	}

	private function fit_word_range( $text, $min, $max ) {
		$words = preg_split( '/\s+/', trim( $text ) );
		$words = array_filter( $words );
		if ( count( $words ) <= $max ) {
			return implode( ' ', $words );
		}
		return implode( ' ', array_slice( $words, 0, $max ) ) . '...';
	}

	private function truncate( $text, $len ) {
		$text = trim( wp_strip_all_tags( $text ) );
		if ( strlen( $text ) <= $len ) {
			return $text;
		}
		return rtrim( substr( $text, 0, $len - 1 ) ) . '...';
	}
}
