<?php
/**
 * HTML Data-to-Text Redundancy.
 *
 * Renders AQA metadata as visible HTML under each answer,
 * per spec section 6.5.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AQA_HTML_Meta {

	public function __construct() {
		// This class is used by shortcodes and templates, no hooks needed.
	}

	/**
	 * Generates the HTML meta footer for a single question.
	 *
	 * @param array $question Question data.
	 * @return string HTML output.
	 */
	public function render_question_meta( array $question ): string {
		if ( '1' !== get_option( 'aqa_enable_html_meta', '1' ) ) {
			return '';
		}

		$parts = array();

		// Date modified.
		if ( ! empty( $question['date_modified'] ) ) {
			$timestamp  = strtotime( $question['date_modified'] );
			$date_human = date_i18n( get_option( 'date_format' ), $timestamp );
			$parts[]    = sprintf(
				/* translators: %s: formatted date */
				__( 'Dernière mise à jour : %s', 'aqa-for-wordpress' ),
				'<time datetime="' . esc_attr( $question['date_modified'] ) . '">' . esc_html( $date_human ) . '</time>'
			);
		}

		// Version.
		if ( ! empty( $question['version'] ) ) {
			$parts[] = sprintf(
				/* translators: %s: version number */
				__( 'Version %s', 'aqa-for-wordpress' ),
				esc_html( $question['version'] )
			);
		}

		// First citation as source.
		if ( ! empty( $question['citations'] ) && is_array( $question['citations'] ) ) {
			$first_cit = $question['citations'][0];
			if ( ! empty( $first_cit['url'] ) ) {
				$cit_name = ! empty( $first_cit['name'] ) ? $first_cit['name'] : $first_cit['url'];
				$parts[]  = sprintf(
					/* translators: %s: link to source */
					__( 'Source : %s', 'aqa-for-wordpress' ),
					'<a href="' . esc_url( $first_cit['url'] ) . '" rel="noopener" target="_blank">' . esc_html( $cit_name ) . '</a>'
				);
			}
		}

		// Author.
		if ( ! empty( $question['author_name'] ) ) {
			$author_str = esc_html( $question['author_name'] );
			if ( ! empty( $question['author_job'] ) ) {
				$author_str .= ', ' . esc_html( $question['author_job'] );
			}
			$parts[] = sprintf(
				/* translators: %s: author name and title */
				__( 'Auteur : %s', 'aqa-for-wordpress' ),
				$author_str
			);
		}

		if ( empty( $parts ) ) {
			return '';
		}

		$html  = '<footer class="aqa-meta">' . "\n";
		$html .= '  <small>' . implode( ' · ', $parts ) . '</small>' . "\n";
		$html .= '</footer>' . "\n";

		return $html;
	}

	/**
	 * Generates citation abstracts block for a question.
	 *
	 * @param array $question Question data.
	 * @return string HTML output.
	 */
	public function render_citation_abstracts( array $question ): string {
		if ( empty( $question['citations'] ) || ! is_array( $question['citations'] ) ) {
			return '';
		}

		$has_abstract = false;
		foreach ( $question['citations'] as $cit ) {
			if ( ! empty( $cit['abstract'] ) ) {
				$has_abstract = true;
				break;
			}
		}

		if ( ! $has_abstract ) {
			return '';
		}

		$html = '<div class="aqa-citations">' . "\n";
		foreach ( $question['citations'] as $cit ) {
			if ( ! empty( $cit['abstract'] ) ) {
				$html .= '  <blockquote class="aqa-citation-abstract" cite="' . esc_url( $cit['url'] ?? '' ) . '">' . "\n";
				$html .= '    <p>' . esc_html( $cit['abstract'] ) . '</p>' . "\n";
				if ( ! empty( $cit['name'] ) ) {
					$html .= '    <cite>';
					if ( ! empty( $cit['url'] ) ) {
						$html .= '<a href="' . esc_url( $cit['url'] ) . '" rel="noopener" target="_blank">' . esc_html( $cit['name'] ) . '</a>';
					} else {
						$html .= esc_html( $cit['name'] );
					}
					$html .= '</cite>' . "\n";
				}
				$html .= '  </blockquote>' . "\n";
			}
		}
		$html .= '</div>' . "\n";

		return $html;
	}
}
