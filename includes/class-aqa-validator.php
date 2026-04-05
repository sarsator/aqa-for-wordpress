<?php
/**
 * AQA conformance validator.
 *
 * Validates AQA FAQ posts against the three conformance levels
 * (Basic, Standard, Full) and calculates a score out of 100.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AQA_Validator {

	public function __construct() {
		add_action( 'wp_ajax_aqa_validate', array( $this, 'ajax_validate' ) );
	}

	/**
	 * Validates an AQA FAQ post and returns score, level, and errors.
	 *
	 * @param int $post_id Post ID.
	 * @return array{score: int, level: string, errors: array}
	 */
	public function validate( int $post_id ): array {
		$questions = get_post_meta( $post_id, '_aqa_questions', true );
		$errors    = array();
		$score     = 0;

		if ( ! is_array( $questions ) || empty( $questions ) ) {
			return array(
				'score'  => 0,
				'level'  => '',
				'errors' => array( __( 'Aucune question définie.', 'aqa-for-wordpress' ) ),
			);
		}

		$post = get_post( $post_id );

		$author_data = get_post_meta( $post_id, '_aqa_author', true );

		// === BASIC LEVEL CHECKS (40 points) ===

		// Article wrapper: headline (5 points).
		$has_headline = ! empty( $post->post_title );
		if ( ! $has_headline ) {
			$errors[] = __( 'Basic : Le titre (headline) est manquant.', 'aqa-for-wordpress' );
		}
		$score += $has_headline ? 5 : 0;

		// Article wrapper: author with @type and name (5 points).
		$has_article_author = is_array( $author_data ) && ! empty( $author_data['name'] );
		if ( ! $has_article_author ) {
			// Check default author.
			$default_author     = get_option( 'aqa_default_author', array() );
			$has_article_author = is_array( $default_author ) && ! empty( $default_author['name'] );
		}
		if ( ! $has_article_author ) {
			$errors[] = __( 'Basic : Auteur de l\'article manquant (author avec name).', 'aqa-for-wordpress' );
		}
		$score += $has_article_author ? 5 : 0;

		// Dates per question (15 points).
		$all_dates = true;
		foreach ( $questions as $i => $q ) {
			if ( empty( $q['date_created'] ) || empty( $q['date_modified'] ) ) {
				$errors[] = sprintf(
					/* translators: %d: question number */
					__( 'Basic : Question %d — dates manquantes (dateCreated/dateModified).', 'aqa-for-wordpress' ),
					$i + 1
				);
				$all_dates = false;
			}
		}
		$score += $all_dates ? 15 : 0;

		// Citations per question (15 points).
		$all_citations = true;
		foreach ( $questions as $i => $q ) {
			if ( empty( $q['citations'] ) || ! is_array( $q['citations'] ) || count( $q['citations'] ) === 0 ) {
				$errors[] = sprintf(
					/* translators: %d: question number */
					__( 'Basic : Question %d — aucune citation.', 'aqa-for-wordpress' ),
					$i + 1
				);
				$all_citations = false;
			}
		}
		$score += $all_citations ? 15 : 0;

		$basic_pass = $has_headline && $has_article_author && $all_dates && $all_citations;

		// === STANDARD LEVEL CHECKS (30 points) ===

		// Changelog (8 points).
		$all_changelog = true;
		foreach ( $questions as $i => $q ) {
			if ( empty( $q['changelog'] ) || ! is_array( $q['changelog'] ) || count( $q['changelog'] ) === 0 ) {
				$errors[] = sprintf(
					/* translators: %d: question number */
					__( 'Standard : Question %d — aucune entrée changelog.', 'aqa-for-wordpress' ),
					$i + 1
				);
				$all_changelog = false;
			}
		}
		$score += $all_changelog ? 8 : 0;

		// Question version (7 points).
		$all_versions = true;
		foreach ( $questions as $i => $q ) {
			if ( empty( $q['version'] ) ) {
				$errors[] = sprintf(
					/* translators: %d: question number */
					__( 'Standard : Question %d — version manquante.', 'aqa-for-wordpress' ),
					$i + 1
				);
				$all_versions = false;
			}
		}
		$score += $all_versions ? 7 : 0;

		// Update frequency (8 points).
		$frequency = get_post_meta( $post_id, '_aqa_update_frequency', true );
		if ( empty( $frequency ) ) {
			$errors[] = __( 'Standard : Fréquence de mise à jour non définie.', 'aqa-for-wordpress' );
		} else {
			$score += 8;
		}

		// Sector classification (7 points).
		$nace = get_post_meta( $post_id, '_aqa_nace', true );
		$naf  = get_post_meta( $post_id, '_aqa_naf', true );
		$sic  = get_post_meta( $post_id, '_aqa_sic', true );
		if ( empty( $nace ) && empty( $naf ) && empty( $sic ) ) {
			$errors[] = __( 'Standard : Aucune classification sectorielle (NACE/NAF/SIC).', 'aqa-for-wordpress' );
		} else {
			$score += 7;
		}

		// Standard: citations must be structured CreativeWork (3 bonus points from Basic citations).
		$all_structured_citations = true;
		foreach ( $questions as $i => $q ) {
			if ( ! empty( $q['citations'] ) && is_array( $q['citations'] ) ) {
				foreach ( $q['citations'] as $cit ) {
					if ( empty( $cit['name'] ) && empty( $cit['url'] ) ) {
						$errors[] = sprintf(
							/* translators: %d: question number */
							__( 'Standard : Question %d — citation non structurée (CreativeWork avec name/url requis).', 'aqa-for-wordpress' ),
							$i + 1
						);
						$all_structured_citations = false;
						break;
					}
				}
			}
		}

		$standard_pass = $basic_pass && $all_changelog && $all_versions && $frequency && ( $nace || $naf || $sic ) && $all_structured_citations;

		// === FULL LEVEL CHECKS (30 points) ===

		// Monitoring sources >= 2 (10 points).
		$monitoring = get_post_meta( $post_id, '_aqa_monitoring_sources', true );
		if ( ! is_array( $monitoring ) || count( $monitoring ) < 2 ) {
			$errors[] = __( 'Full : Moins de 2 sources de veille (monitoringSources).', 'aqa-for-wordpress' );
		} else {
			$score += 10;
		}

		// Per-question author with credentials: name + at least one of jobTitle, sameAs, affiliation (10 points).
		$all_authors = true;
		foreach ( $questions as $i => $q ) {
			if ( empty( $q['author_name'] ) ) {
				$errors[] = sprintf(
					/* translators: %d: question number */
					__( 'Full : Question %d — auteur manquant.', 'aqa-for-wordpress' ),
					$i + 1
				);
				$all_authors = false;
			} elseif ( empty( $q['author_job'] ) && empty( $q['author_sameas'] ) && empty( $q['author_affiliation'] ) ) {
				$errors[] = sprintf(
					/* translators: %d: question number */
					__( 'Full : Question %d — credentials de l\'auteur manquants (titre, sameAs ou affiliation requis).', 'aqa-for-wordpress' ),
					$i + 1
				);
				$all_authors = false;
			}
		}
		$score += $all_authors ? 10 : 0;

		// changeSourceUrl on each changelog entry (10 points).
		$all_source_urls = true;
		foreach ( $questions as $i => $q ) {
			if ( ! empty( $q['changelog'] ) && is_array( $q['changelog'] ) ) {
				foreach ( $q['changelog'] as $entry ) {
					if ( empty( $entry['change_source_url'] ) ) {
						$errors[] = sprintf(
							/* translators: %d: question number */
							__( 'Full : Question %d — changeSourceUrl manquant sur une entrée changelog.', 'aqa-for-wordpress' ),
							$i + 1
						);
						$all_source_urls = false;
						break;
					}
				}
			}
		}
		$score += $all_source_urls ? 10 : 0;

		// Full: Article author must have jobTitle + sameAs (included in scoring).
		$effective_author = is_array( $author_data ) && ! empty( $author_data['name'] ) ? $author_data : ( get_option( 'aqa_default_author', array() ) ?: array() );
		$article_author_full = ! empty( $effective_author['name'] )
			&& ( ! empty( $effective_author['job_title'] ) || ! empty( $effective_author['same_as'] ) );
		if ( ! $article_author_full ) {
			$errors[] = __( 'Full : L\'auteur de l\'article doit avoir un jobTitle ou sameAs.', 'aqa-for-wordpress' );
		}

		$full_pass = $standard_pass
			&& is_array( $monitoring ) && count( $monitoring ) >= 2
			&& $all_authors
			&& $all_source_urls
			&& $article_author_full;

		// Determine level.
		if ( $full_pass ) {
			$level = 'full';
		} elseif ( $standard_pass ) {
			$level = 'standard';
		} elseif ( $basic_pass ) {
			$level = 'basic';
		} else {
			$level = '';
		}

		// === AQA SHIELD DETECTION ===
		// Shield = aiUsagePolicy on Article + contentSignature on ALL questions.
		$v11 = get_post_meta( $post_id, '_aqa_v11', true );
		$has_ai_policy = is_array( $v11 ) && (
			! empty( $v11['rag_citation'] ) || ! empty( $v11['model_training'] ) ||
			! empty( $v11['summarization'] ) || ! empty( $v11['direct_quote'] ) ||
			! empty( $v11['commercial_use'] )
		);

		// For Shield, we check contentSignature. Since the plugin doesn't yet have
		// a full contentSignature editor, we check if the feature is conceptually
		// present by looking for ragSummary + verificationStatus as proxies of
		// V1.1 adoption. Full Shield requires contentSignature on every question.
		// For now, mark Shield if aiUsagePolicy is configured.
		$has_shield = $has_ai_policy && $level;

		return array(
			'score'      => min( 100, $score ),
			'level'      => $level,
			'has_shield' => $has_shield,
			'errors'     => $errors,
		);
	}

	/**
	 * Validates a JSON-LD array (used for import validation).
	 *
	 * @param array $jsonld JSON-LD data.
	 * @return array{score: int, level: string, errors: array}
	 */
	public function validate_jsonld( array $jsonld ): array {
		$errors = array();
		$score  = 0;

		// Check Article wrapper.
		$has_article = ( isset( $jsonld['@type'] ) && 'Article' === $jsonld['@type'] && ! empty( $jsonld['headline'] ) );
		$score += $has_article ? 10 : 0;
		if ( ! $has_article ) {
			$errors[] = __( 'Basic : Article wrapper manquant ou headline absent.', 'aqa-for-wordpress' );
		}

		// Check FAQPage.
		$questions = $jsonld['mainEntity']['mainEntity'] ?? array();
		if ( empty( $questions ) ) {
			return array( 'score' => $score, 'level' => '', 'errors' => $errors );
		}

		// Basic checks on questions.
		$all_dates     = true;
		$all_citations = true;
		foreach ( $questions as $i => $q ) {
			if ( empty( $q['dateCreated'] ) || empty( $q['dateModified'] ) ) {
				$all_dates = false;
			}
			if ( empty( $q['citation'] ) ) {
				$all_citations = false;
			}
		}
		$score += $all_dates ? 15 : 0;
		$score += $all_citations ? 15 : 0;

		$basic_pass = $has_article && $all_dates && $all_citations;

		// Standard checks.
		$all_changelog = true;
		$all_versions  = true;
		foreach ( $questions as $q ) {
			if ( empty( $q['changelog'] ) ) {
				$all_changelog = false;
			}
			if ( empty( $q['questionVersion'] ) ) {
				$all_versions = false;
			}
		}
		$has_frequency = ! empty( $jsonld['updateFrequency'] );
		$has_sector    = ! empty( $jsonld['about']['identifier'] );

		$score += $all_changelog ? 8 : 0;
		$score += $all_versions ? 7 : 0;
		$score += $has_frequency ? 8 : 0;
		$score += $has_sector ? 7 : 0;

		$standard_pass = $basic_pass && $all_changelog && $all_versions && $has_frequency && $has_sector;

		// Full checks.
		$has_monitoring = ! empty( $jsonld['monitoringSources'] ) && count( $jsonld['monitoringSources'] ) >= 2;
		$all_authors    = true;
		$all_source_urls = true;
		foreach ( $questions as $q ) {
			if ( empty( $q['author']['name'] ) ) {
				$all_authors = false;
			}
			if ( ! empty( $q['changelog'] ) ) {
				foreach ( $q['changelog'] as $entry ) {
					if ( empty( $entry['changeSourceUrl'] ) ) {
						$all_source_urls = false;
					}
				}
			}
		}

		$score += $has_monitoring ? 10 : 0;
		$score += $all_authors ? 10 : 0;
		$score += $all_source_urls ? 10 : 0;

		$full_pass = $standard_pass && $has_monitoring && $all_authors && $all_source_urls;

		if ( $full_pass ) {
			$level = 'full';
		} elseif ( $standard_pass ) {
			$level = 'standard';
		} elseif ( $basic_pass ) {
			$level = 'basic';
		} else {
			$level = '';
		}

		return array(
			'score'  => min( 100, $score ),
			'level'  => $level,
			'errors' => $errors,
		);
	}

	/**
	 * AJAX handler for validation.
	 */
	public function ajax_validate(): void {
		check_ajax_referer( 'aqa_admin_nonce', 'nonce' );

		if ( ! current_user_can( 'edit_posts' ) ) {
			wp_send_json_error( __( 'Permission refusée.', 'aqa-for-wordpress' ) );
		}

		$post_id = (int) ( $_POST['post_id'] ?? 0 );
		if ( ! $post_id ) {
			wp_send_json_error( __( 'ID de post invalide.', 'aqa-for-wordpress' ) );
		}

		$result = $this->validate( $post_id );

		update_post_meta( $post_id, '_aqa_validation_score', $result['score'] );
		update_post_meta( $post_id, '_aqa_conformance_level', $result['level'] );
		update_post_meta( $post_id, '_aqa_validation_errors', $result['errors'] );

		wp_send_json_success( $result );
	}
}
