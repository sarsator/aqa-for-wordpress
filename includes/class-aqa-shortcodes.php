<?php
/**
 * AQA FAQ shortcodes.
 *
 * Provides [aqa_faq] shortcode with filtering by id, question, category, conformance.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AQA_Shortcodes {

	/**
	 * Tracks post IDs rendered on this page for JSON-LD injection.
	 *
	 * @var array<int>
	 */
	private array $rendered_posts = array();

	public function __construct() {
		add_shortcode( 'aqa_faq', array( $this, 'render_shortcode' ) );
		add_action( 'wp_footer', array( $this, 'inject_jsonld' ) );
	}

	/**
	 * Checks if the current page/post has the shortcode.
	 *
	 * @return bool
	 */
	public function has_shortcode_on_page(): bool {
		global $post;
		if ( $post && has_shortcode( $post->post_content, 'aqa_faq' ) ) {
			return true;
		}
		return false;
	}

	/**
	 * Renders the [aqa_faq] shortcode.
	 *
	 * @param array $atts Shortcode attributes.
	 * @return string HTML output.
	 */
	public function render_shortcode( array $atts ): string {
		$atts = shortcode_atts(
			array(
				'id'          => '',
				'question'    => '',
				'category'    => '',
				'conformance' => '',
			),
			$atts,
			'aqa_faq'
		);

		// Single post by ID.
		if ( ! empty( $atts['id'] ) ) {
			return $this->render_single_faq( (int) $atts['id'], $atts['question'] ? (int) $atts['question'] - 1 : null );
		}

		// Query by category or conformance.
		$query_args = array(
			'post_type'      => 'aqa_faq',
			'posts_per_page' => -1,
			'post_status'    => 'publish',
		);

		if ( ! empty( $atts['category'] ) ) {
			$query_args['tax_query'] = array(
				array(
					'taxonomy' => 'aqa_faq_category',
					'field'    => 'slug',
					'terms'    => sanitize_text_field( $atts['category'] ),
				),
			);
		}

		if ( ! empty( $atts['conformance'] ) ) {
			$query_args['meta_query'] = array(
				array(
					'key'   => '_aqa_conformance_level',
					'value' => sanitize_text_field( $atts['conformance'] ),
				),
			);
		}

		$query = new WP_Query( $query_args );
		if ( ! $query->have_posts() ) {
			return '';
		}

		$output = '';
		while ( $query->have_posts() ) {
			$query->the_post();
			$output .= $this->render_single_faq( get_the_ID() );
		}
		wp_reset_postdata();

		return $output;
	}

	/**
	 * Renders a single AQA FAQ post as HTML.
	 *
	 * @param int      $post_id        Post ID.
	 * @param int|null $question_index  Specific question index or null for all.
	 * @return string HTML output.
	 */
	private function render_single_faq( int $post_id, ?int $question_index = null ): string {
		$post = get_post( $post_id );
		if ( ! $post || 'aqa_faq' !== $post->post_type ) {
			return '';
		}

		$questions = get_post_meta( $post_id, '_aqa_questions', true );
		if ( ! is_array( $questions ) || empty( $questions ) ) {
			return '';
		}

		$this->rendered_posts[] = $post_id;

		$html_meta  = aqa_plugin()->get( 'html_meta' );
		$level      = get_post_meta( $post_id, '_aqa_conformance_level', true );
		$has_shield = get_post_meta( $post_id, '_aqa_has_shield', true );
		$badge_pos  = get_option( 'aqa_badge_position', 'after' );
		$show_badge = '1' === get_option( 'aqa_badge_enabled', '1' ) && $level;

		$output = '<div class="aqa-faq-block" itemscope itemtype="https://schema.org/FAQPage" data-aqa-id="' . esc_attr( $post_id ) . '">' . "\n";

		// Badge before.
		if ( $show_badge && 'before' === $badge_pos ) {
			$output .= $this->render_badge( $level );
			if ( $has_shield ) {
				$output .= $this->render_badge( 'shield' );
			}
		}

		$output .= '<h2 class="aqa-faq-title">' . esc_html( $post->post_title ) . '</h2>' . "\n";

		// Determine which questions to render.
		if ( null !== $question_index && isset( $questions[ $question_index ] ) ) {
			$render_questions = array( $questions[ $question_index ] );
		} else {
			$render_questions = $questions;
		}

		foreach ( $render_questions as $q ) {
			$output .= '<div class="aqa-question-item" itemscope itemprop="mainEntity" itemtype="https://schema.org/Question">' . "\n";
			$output .= '  <h3 class="aqa-question-text" itemprop="name">' . esc_html( $q['name'] ) . '</h3>' . "\n";
			$output .= '  <div class="aqa-answer" itemscope itemprop="acceptedAnswer" itemtype="https://schema.org/Answer">' . "\n";
			$output .= '    <div class="aqa-answer-text" itemprop="text">' . wp_kses_post( $q['answer'] ) . '</div>' . "\n";

			// Citation abstracts.
			$output .= $html_meta->render_citation_abstracts( $q );

			// HTML data-to-text redundancy.
			$output .= $html_meta->render_question_meta( $q );

			$output .= '  </div>' . "\n";
			$output .= '</div>' . "\n";
		}

		// Badge after.
		if ( $show_badge && 'after' === $badge_pos ) {
			$output .= $this->render_badge( $level );
			if ( $has_shield ) {
				$output .= $this->render_badge( 'shield' );
			}
		}

		// Badge floating.
		if ( $show_badge && 'floating' === $badge_pos ) {
			$output .= '<div class="aqa-badge-floating">' . $this->render_badge( $level );
			if ( $has_shield ) {
				$output .= $this->render_badge( 'shield' );
			}
			$output .= '</div>' . "\n";
		}

		$output .= '</div>' . "\n";

		return $output;
	}

	/**
	 * Renders the AQA conformance badge.
	 *
	 * @param string $level Conformance level.
	 * @return string SVG badge HTML.
	 */
	private function render_badge( string $level ): string {
		$badge_urls = array(
			'basic'    => 'https://aqa-spec.org/badges/aqa-basic.svg',
			'standard' => 'https://aqa-spec.org/badges/aqa-standard.svg',
			'full'     => 'https://aqa-spec.org/badges/aqa-full.svg',
			'shield'   => 'https://aqa-spec.org/badges/aqa-shield.svg',
		);

		$link_url  = get_option( 'aqa_badge_link_url', 'https://aqa-spec.org' );
		$badge_url = $badge_urls[ $level ] ?? $badge_urls['basic'];
		$label     = ucfirst( $level );

		$img = '<img src="' . esc_url( $badge_url ) . '" alt="AQA ' . esc_attr( $label ) . '" height="20" loading="lazy" />';

		$html = '<div class="aqa-badge">';
		if ( $link_url ) {
			$html .= '<a href="' . esc_url( $link_url ) . '" target="_blank" rel="noopener">' . $img . '</a>';
		} else {
			$html .= $img;
		}
		$html .= '</div>' . "\n";

		return $html;
	}

	/**
	 * Injects JSON-LD for shortcode-rendered posts in the footer.
	 */
	public function inject_jsonld(): void {
		if ( empty( $this->rendered_posts ) ) {
			return;
		}

		$jsonld = aqa_plugin()->get( 'jsonld' );
		foreach ( array_unique( $this->rendered_posts ) as $post_id ) {
			$jsonld->output_jsonld_for_post( $post_id );
		}
	}
}
