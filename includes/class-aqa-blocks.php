<?php
/**
 * Gutenberg block registration and rendering.
 *
 * Registers the AQA FAQ block for the block editor.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AQA_Blocks {

	public function __construct() {
		add_action( 'init', array( $this, 'register_block' ) );
		add_action( 'enqueue_block_editor_assets', array( $this, 'enqueue_editor_assets' ) );
	}

	/**
	 * Registers the AQA FAQ block.
	 */
	public function register_block(): void {
		if ( ! function_exists( 'register_block_type' ) ) {
			return;
		}

		register_block_type(
			AQA_PLUGIN_DIR . 'blocks/aqa-faq',
			array(
				'render_callback' => array( $this, 'render_block' ),
			)
		);
	}

	/**
	 * Enqueues block editor scripts and styles.
	 */
	public function enqueue_editor_assets(): void {
		wp_enqueue_script(
			'aqa-block-editor',
			AQA_PLUGIN_URL . 'blocks/aqa-faq/edit.js',
			array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-data', 'wp-api-fetch', 'wp-i18n' ),
			AQA_VERSION,
			true
		);

		wp_enqueue_style(
			'aqa-block-editor',
			AQA_PLUGIN_URL . 'blocks/aqa-faq/style.css',
			array(),
			AQA_VERSION
		);

		// Pass data to block editor.
		wp_localize_script(
			'aqa-block-editor',
			'aqaBlock',
			array(
				'restUrl' => rest_url( 'aqa/v1/' ),
				'nonce'   => wp_create_nonce( 'wp_rest' ),
			)
		);
	}

	/**
	 * Server-side render callback for the block.
	 *
	 * @param array $attributes Block attributes.
	 * @return string Rendered HTML.
	 */
	public function render_block( array $attributes ): string {
		$post_id = (int) ( $attributes['faqId'] ?? 0 );
		if ( ! $post_id ) {
			return '<p class="aqa-block-placeholder">' . esc_html__( 'Sélectionnez une FAQ AQA.', 'aqa-for-wordpress' ) . '</p>';
		}

		$shortcodes = aqa_plugin()->get( 'shortcodes' );
		return $shortcodes->render_shortcode( array( 'id' => $post_id ) );
	}
}
