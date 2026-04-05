<?php
/**
 * Generates AQA-compliant JSON-LD structured data.
 *
 * Builds the complete JSON-LD object conforming to the AQA specification
 * and injects it into the page <head>.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AQA_JsonLD {

	public function __construct() {
		add_action( 'wp_head', array( $this, 'output_jsonld' ), 1 );
		add_action( 'save_post_aqa_faq', array( $this, 'clear_cache' ) );

		// SEO plugin compatibility.
		add_action( 'wp_head', array( $this, 'disable_seo_faq_schema' ), 0 );
	}

	/**
	 * Outputs JSON-LD for AQA FAQ posts.
	 */
	public function output_jsonld(): void {
		if ( '1' !== get_option( 'aqa_enable_jsonld', '1' ) ) {
			return;
		}

		if ( is_singular( 'aqa_faq' ) ) {
			$post_id = get_the_ID();
			$jsonld  = $this->get_jsonld( $post_id );
			if ( $jsonld ) {
				echo "\n" . '<script type="application/ld+json">' . "\n";
				echo wp_json_encode( $jsonld, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT );
				echo "\n" . '</script>' . "\n";
			}
		}
	}

	/**
	 * Outputs JSON-LD for a specific post (used by shortcodes).
	 *
	 * @param int $post_id Post ID.
	 */
	public function output_jsonld_for_post( int $post_id ): void {
		if ( '1' !== get_option( 'aqa_enable_jsonld', '1' ) ) {
			return;
		}

		$jsonld = $this->get_jsonld( $post_id );
		if ( $jsonld ) {
			echo "\n" . '<script type="application/ld+json">' . "\n";
			echo wp_json_encode( $jsonld, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT );
			echo "\n" . '</script>' . "\n";
		}
	}

	/**
	 * Gets the JSON-LD array for a post, with caching.
	 *
	 * @param int $post_id Post ID.
	 * @return array|null JSON-LD data or null.
	 */
	public function get_jsonld( int $post_id ): ?array {
		$cached = get_transient( 'aqa_jsonld_' . $post_id );
		if ( false !== $cached ) {
			return $cached;
		}

		$jsonld = $this->build_jsonld( $post_id );
		if ( $jsonld ) {
			set_transient( 'aqa_jsonld_' . $post_id, $jsonld, DAY_IN_SECONDS );
		}

		return $jsonld;
	}

	/**
	 * Builds the complete AQA JSON-LD structure for a post.
	 *
	 * @param int $post_id Post ID.
	 * @return array|null JSON-LD data.
	 */
	public function build_jsonld( int $post_id ): ?array {
		$post = get_post( $post_id );
		if ( ! $post || 'aqa_faq' !== $post->post_type ) {
			return null;
		}

		$questions          = get_post_meta( $post_id, '_aqa_questions', true );
		$update_frequency   = get_post_meta( $post_id, '_aqa_update_frequency', true );
		$conformance_level  = get_post_meta( $post_id, '_aqa_conformance_level', true );
		$monitoring_sources = get_post_meta( $post_id, '_aqa_monitoring_sources', true );
		$author_data        = get_post_meta( $post_id, '_aqa_author', true );
		$nace               = get_post_meta( $post_id, '_aqa_nace', true );
		$naf                = get_post_meta( $post_id, '_aqa_naf', true );
		$sic                = get_post_meta( $post_id, '_aqa_sic', true );
		$sector_label       = get_post_meta( $post_id, '_aqa_sector_label', true );

		if ( ! is_array( $questions ) || empty( $questions ) ) {
			return null;
		}

		$v11         = get_post_meta( $post_id, '_aqa_v11', true );
		$context_url = get_option( 'aqa_context_url', 'https://aqa-spec.org/ns/context.jsonld' );

		// Build the Article wrapper.
		$jsonld = array(
			'@context' => array(
				'https://schema.org',
				$context_url,
			),
			'@type'          => 'Article',
			'headline'       => $post->post_title,
			'url'            => get_permalink( $post_id ),
			'datePublished'  => get_the_date( 'Y-m-d', $post ),
			'dateModified'   => get_the_modified_date( 'Y-m-d', $post ),
			'inLanguage'     => substr( get_locale(), 0, 2 ),
		);

		// Spec version (V1.2).
		if ( is_array( $v11 ) && ! empty( $v11['spec_version'] ) ) {
			$jsonld['specVersion'] = $v11['spec_version'];
		}

		// Update frequency.
		if ( $update_frequency ) {
			$jsonld['updateFrequency'] = $update_frequency;
		}

		// Conformance level.
		if ( $conformance_level ) {
			$jsonld['conformanceLevel'] = $conformance_level;
		}

		// Author.
		$author = $this->build_author( $author_data );
		if ( $author ) {
			$jsonld['author'] = $author;
		}

		// Publisher (use organization from settings).
		$org = get_option( 'aqa_default_organization', array() );
		if ( is_array( $org ) && ! empty( $org['name'] ) ) {
			$jsonld['publisher'] = array(
				'@type' => $org['type'] ?? 'Organization',
				'name'  => $org['name'],
			);
			if ( ! empty( $org['url'] ) ) {
				$jsonld['publisher']['url'] = $org['url'];
			}
		}

		// Sector classification via about.identifier.
		$identifiers = $this->build_sector_identifiers( $nace, $naf, $sic, $sector_label );
		if ( ! empty( $identifiers ) ) {
			$jsonld['about'] = array(
				'@type'      => 'Thing',
				'name'       => $sector_label ?: __( 'Secteur d\'activité', 'aqa-for-wordpress' ),
				'identifier' => $identifiers,
			);
		}

		// Monitoring sources.
		if ( is_array( $monitoring_sources ) && ! empty( $monitoring_sources ) ) {
			$jsonld['monitoringSources'] = array();
			foreach ( $monitoring_sources as $source ) {
				$ms = array(
					'@type' => 'MonitoringSource',
					'name'  => $source['name'],
				);
				if ( ! empty( $source['url'] ) ) {
					$ms['url'] = $source['url'];
				}
				if ( ! empty( $source['source_type'] ) ) {
					$ms['sourceType'] = $source['source_type'];
				}
				$jsonld['monitoringSources'][] = $ms;
			}
		}

		// V1.1: AI Usage Policy.
		if ( is_array( $v11 ) ) {
			$policy = array();
			$policy_fields = array(
				'rag_citation'  => 'ragCitation',
				'model_training' => 'modelTraining',
				'summarization'  => 'summarization',
				'direct_quote'   => 'directQuote',
				'commercial_use' => 'commercialUse',
			);
			foreach ( $policy_fields as $meta_key => $jsonld_key ) {
				if ( ! empty( $v11[ $meta_key ] ) ) {
					$policy[ $jsonld_key ] = $v11[ $meta_key ];
				}
			}
			if ( ! empty( $v11['content_expiry'] ) ) {
				$policy['contentExpiry'] = $v11['content_expiry'];
			}
			if ( ! empty( $policy ) ) {
				$policy['@type'] = 'AIUsagePolicy';
				$jsonld['aiUsagePolicy'] = $policy;
			}

			// V1.1: Unanswered query endpoint.
			if ( ! empty( $v11['unanswered_query_endpoint'] ) ) {
				$jsonld['unansweredQueryEndpoint'] = $v11['unanswered_query_endpoint'];
			}

			// V1.2: Update feed URL.
			if ( ! empty( $v11['update_feed_url'] ) ) {
				$jsonld['updateFeedUrl'] = $v11['update_feed_url'];
			}

			// V1.2: Pingback endpoints.
			if ( ! empty( $v11['pingback_endpoints'] ) ) {
				$endpoints = array_filter( array_map( 'trim', explode( "\n", $v11['pingback_endpoints'] ) ) );
				if ( ! empty( $endpoints ) ) {
					$jsonld['pingbackEndpoints'] = array_values( $endpoints );
				}
			}
		}

		// Build FAQPage with questions.
		$faq_entities = array();
		foreach ( $questions as $q ) {
			$faq_entities[] = $this->build_question( $q );
		}

		$jsonld['mainEntity'] = array(
			'@type'      => 'FAQPage',
			'mainEntity' => $faq_entities,
		);

		return $jsonld;
	}

	/**
	 * Builds a Question entity.
	 *
	 * @param array $q Question data.
	 * @return array Question JSON-LD.
	 */
	private function build_question( array $q ): array {
		$question = array(
			'@type'        => 'Question',
			'name'         => $q['name'],
			'dateCreated'  => $q['date_created'],
			'dateModified' => $q['date_modified'],
		);

		// Question version.
		if ( ! empty( $q['version'] ) ) {
			$question['questionVersion'] = $q['version'];
		}

		// Per-question author.
		if ( ! empty( $q['author_name'] ) ) {
			$question_author = array(
				'@type' => $q['author_type'] ?? 'Person',
				'name'  => $q['author_name'],
			);
			if ( ! empty( $q['author_job'] ) ) {
				$question_author['jobTitle'] = $q['author_job'];
			}
			if ( ! empty( $q['author_sameas'] ) ) {
				$question_author['sameAs'] = $q['author_sameas'];
			}
			if ( ! empty( $q['author_affiliation'] ) ) {
				$question_author['affiliation'] = array(
					'@type' => 'Organization',
					'name'  => $q['author_affiliation'],
				);
			}
			$question['author'] = $question_author;
		}

		// Citations.
		if ( ! empty( $q['citations'] ) ) {
			$citations = array();
			foreach ( $q['citations'] as $cit ) {
				$citation = array(
					'@type' => 'CreativeWork',
				);
				if ( ! empty( $cit['name'] ) ) {
					$citation['name'] = $cit['name'];
				}
				if ( ! empty( $cit['url'] ) ) {
					$citation['url'] = $cit['url'];
				}
				if ( ! empty( $cit['date_published'] ) ) {
					$citation['datePublished'] = $cit['date_published'];
				}
				if ( ! empty( $cit['abstract'] ) ) {
					$citation['abstract'] = $cit['abstract'];
				}
				$citations[] = $citation;
			}
			if ( count( $citations ) === 1 ) {
				$question['citation'] = $citations[0];
			} else {
				$question['citation'] = $citations;
			}
		}

		// Changelog.
		if ( ! empty( $q['changelog'] ) ) {
			$changelog = array();
			foreach ( $q['changelog'] as $entry ) {
				$cl = array(
					'@type' => 'ChangelogEntry',
				);
				if ( ! empty( $entry['change_date'] ) ) {
					$cl['changeDate'] = $entry['change_date'];
				}
				if ( ! empty( $entry['change_description'] ) ) {
					$cl['changeDescription'] = $entry['change_description'];
				}
				if ( ! empty( $entry['change_source_url'] ) ) {
					$cl['changeSourceUrl'] = $entry['change_source_url'];
				}
				if ( ! empty( $entry['change_version_note'] ) ) {
					$cl['changeVersionNote'] = $entry['change_version_note'];
				}
				$changelog[] = $cl;
			}
			$question['changelog'] = $changelog;
		}

		// V1.1: RAG Summary.
		if ( ! empty( $q['rag_summary'] ) ) {
			$question['ragSummary'] = $q['rag_summary'];
		}

		// V1.1: Verification status.
		if ( ! empty( $q['verification_status'] ) ) {
			$question['verificationStatus'] = $q['verification_status'];
		}

		// V1.1: Valid through.
		if ( ! empty( $q['valid_through'] ) ) {
			$question['validThrough'] = $q['valid_through'];
		}

		// Accepted answer.
		$question['acceptedAnswer'] = array(
			'@type' => 'Answer',
			'text'  => $q['answer'],
		);

		return $question;
	}

	/**
	 * Builds author JSON-LD from author data.
	 *
	 * @param mixed $author_data Author data array.
	 * @return array|null Author JSON-LD.
	 */
	private function build_author( mixed $author_data ): ?array {
		if ( ! is_array( $author_data ) || empty( $author_data['name'] ) ) {
			// Fall back to default author.
			$default = get_option( 'aqa_default_author', array() );
			if ( ! is_array( $default ) || empty( $default['name'] ) ) {
				return null;
			}
			$author_data = $default;
		}

		$author = array(
			'@type' => $author_data['type'] ?? 'Person',
			'name'  => $author_data['name'],
		);

		if ( ! empty( $author_data['job_title'] ) ) {
			$author['jobTitle'] = $author_data['job_title'];
		}
		if ( ! empty( $author_data['same_as'] ) ) {
			$author['sameAs'] = $author_data['same_as'];
		}
		if ( ! empty( $author_data['affiliation'] ) ) {
			$author['affiliation'] = array(
				'@type' => 'Organization',
				'name'  => $author_data['affiliation'],
			);
		}

		return $author;
	}

	/**
	 * Builds sector classification identifiers.
	 *
	 * @param string $nace  NACE code.
	 * @param string $naf   NAF code.
	 * @param string $sic   SIC code.
	 * @param string $label Sector label.
	 * @return array PropertyValue array.
	 */
	private function build_sector_identifiers( string $nace, string $naf, string $sic, string $label ): array {
		$identifiers = array();

		if ( $nace ) {
			$identifiers[] = array(
				'@type'      => 'PropertyValue',
				'propertyID' => 'NACE',
				'value'      => $nace,
				'name'       => $label ?: $nace,
			);
		}

		if ( $naf ) {
			$identifiers[] = array(
				'@type'      => 'PropertyValue',
				'propertyID' => 'NAF',
				'value'      => $naf,
				'name'       => $label ?: $naf,
			);
		}

		if ( $sic ) {
			$identifiers[] = array(
				'@type'      => 'PropertyValue',
				'propertyID' => 'SIC',
				'value'      => $sic,
				'name'       => $label ?: $sic,
			);
		}

		return $identifiers;
	}

	/**
	 * Disables FAQ schema from SEO plugins to avoid duplicates.
	 */
	public function disable_seo_faq_schema(): void {
		if ( ! is_singular( 'aqa_faq' ) ) {
			return;
		}

		// Yoast SEO.
		if ( '1' === get_option( 'aqa_disable_yoast_faq', '' ) ) {
			add_filter( 'wpseo_schema_graph_pieces', function ( $pieces ) {
				return array_filter( $pieces, function ( $piece ) {
					return ! ( $piece instanceof \Yoast\WP\SEO\Generators\Schema\FAQ );
				});
			});
		}

		// Rank Math.
		if ( '1' === get_option( 'aqa_disable_rankmath_faq', '' ) ) {
			add_filter( 'rank_math/json_ld', function ( $data ) {
				foreach ( $data as $key => $value ) {
					if ( isset( $value['@type'] ) && 'FAQPage' === $value['@type'] ) {
						unset( $data[ $key ] );
					}
				}
				return $data;
			});
		}
	}

	/**
	 * Clears cached JSON-LD for a post.
	 *
	 * @param int $post_id Post ID.
	 */
	public function clear_cache( int $post_id = 0 ): void {
		if ( $post_id ) {
			delete_transient( 'aqa_jsonld_' . $post_id );
		} else {
			global $wpdb;
			$wpdb->query(
				"DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_aqa_jsonld_%' OR option_name LIKE '_transient_timeout_aqa_jsonld_%'"
			);
		}
	}
}
