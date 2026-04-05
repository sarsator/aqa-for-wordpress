<?php
/**
 * Main plugin class.
 *
 * Bootstraps all plugin components.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AQA_Plugin {

	/**
	 * Singleton instance.
	 *
	 * @var AQA_Plugin|null
	 */
	private static ?AQA_Plugin $instance = null;

	private AQA_Post_Type $post_type;
	private AQA_Meta_Boxes $meta_boxes;
	private AQA_JsonLD $jsonld;
	private AQA_Validator $validator;
	private AQA_Settings $settings;
	private AQA_Shortcodes $shortcodes;
	private AQA_Blocks $blocks;
	private AQA_Rest_API $rest_api;
	private AQA_Import_Export $import_export;
	private AQA_HTML_Meta $html_meta;
	private AQA_Hub $hub;

	/**
	 * Returns the singleton instance.
	 *
	 * @return AQA_Plugin
	 */
	public static function get_instance(): AQA_Plugin {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		$this->load_dependencies();
		$this->init_components();
		$this->register_hooks();
	}

	/**
	 * Loads all class files.
	 */
	private function load_dependencies(): void {
		$includes = AQA_PLUGIN_DIR . 'includes/';

		require_once $includes . 'class-aqa-post-type.php';
		require_once $includes . 'class-aqa-meta-boxes.php';
		require_once $includes . 'class-aqa-jsonld.php';
		require_once $includes . 'class-aqa-validator.php';
		require_once $includes . 'class-aqa-settings.php';
		require_once $includes . 'class-aqa-shortcodes.php';
		require_once $includes . 'class-aqa-blocks.php';
		require_once $includes . 'class-aqa-rest-api.php';
		require_once $includes . 'class-aqa-import-export.php';
		require_once $includes . 'class-aqa-html-meta.php';
		require_once $includes . 'class-aqa-hub.php';
	}

	/**
	 * Instantiates all components.
	 */
	private function init_components(): void {
		$this->post_type     = new AQA_Post_Type();
		$this->meta_boxes    = new AQA_Meta_Boxes();
		$this->jsonld        = new AQA_JsonLD();
		$this->validator     = new AQA_Validator();
		$this->settings      = new AQA_Settings();
		$this->shortcodes    = new AQA_Shortcodes();
		$this->blocks        = new AQA_Blocks();
		$this->rest_api      = new AQA_Rest_API();
		$this->import_export = new AQA_Import_Export();
		$this->html_meta     = new AQA_HTML_Meta();
		$this->hub           = new AQA_Hub();
	}

	/**
	 * Registers global hooks.
	 */
	private function register_hooks(): void {
		add_action( 'init', array( $this, 'load_textdomain' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_public_assets' ) );
		add_filter( 'plugin_action_links_' . AQA_PLUGIN_BASENAME, array( $this, 'plugin_action_links' ) );
	}

	/**
	 * Loads the plugin text domain.
	 */
	public function load_textdomain(): void {
		load_plugin_textdomain(
			'aqa-for-wordpress',
			false,
			dirname( AQA_PLUGIN_BASENAME ) . '/languages'
		);
	}

	/**
	 * Enqueues admin stylesheets and scripts.
	 *
	 * @param string $hook_suffix The current admin page hook suffix.
	 */
	public function enqueue_admin_assets( string $hook_suffix ): void {
		$screen = get_current_screen();

		if ( $screen && ( 'aqa_faq' === $screen->post_type || 'aqa-faq_page_aqa-settings' === $screen->id ) ) {
			wp_enqueue_style(
				'aqa-admin',
				AQA_PLUGIN_URL . 'admin/css/aqa-admin.css',
				array(),
				AQA_VERSION
			);

			wp_enqueue_script(
				'aqa-admin',
				AQA_PLUGIN_URL . 'admin/js/aqa-admin.js',
				array( 'jquery', 'jquery-ui-sortable', 'wp-editor' ),
				AQA_VERSION,
				true
			);

			wp_localize_script(
				'aqa-admin',
				'aqaAdmin',
				array(
					'ajaxUrl' => admin_url( 'admin-ajax.php' ),
					'nonce'   => wp_create_nonce( 'aqa_admin_nonce' ),
					'i18n'    => array(
						'confirmDelete'    => __( 'Êtes-vous sûr de vouloir supprimer cet élément ?', 'aqa-for-wordpress' ),
						'addQuestion'      => __( 'Ajouter une question', 'aqa-for-wordpress' ),
						'addCitation'      => __( 'Ajouter une citation', 'aqa-for-wordpress' ),
						'addSource'        => __( 'Ajouter une source', 'aqa-for-wordpress' ),
						'addChangelog'     => __( 'Ajouter une entrée', 'aqa-for-wordpress' ),
						'responseUpdated'  => __( 'Mise à jour de la réponse', 'aqa-for-wordpress' ),
						'validating'       => __( 'Validation en cours…', 'aqa-for-wordpress' ),
					),
				)
			);
		}
	}

	/**
	 * Enqueues public stylesheets.
	 */
	public function enqueue_public_assets(): void {
		if ( is_singular( 'aqa_faq' ) || $this->shortcodes->has_shortcode_on_page() ) {
			wp_enqueue_style(
				'aqa-public',
				AQA_PLUGIN_URL . 'public/css/aqa-public.css',
				array(),
				AQA_VERSION
			);
		}
	}

	/**
	 * Adds action links to the plugins list.
	 *
	 * @param array $links Existing links.
	 * @return array Modified links.
	 */
	public function plugin_action_links( array $links ): array {
		$settings_link = sprintf(
			'<a href="%s">%s</a>',
			admin_url( 'edit.php?post_type=aqa_faq&page=aqa-settings' ),
			__( 'Réglages', 'aqa-for-wordpress' )
		);
		array_unshift( $links, $settings_link );
		return $links;
	}

	/**
	 * Runs on plugin activation.
	 */
	public function activate(): void {
		$this->post_type->register();

		// Set defaults.
		$defaults = array(
			'aqa_enable_html_meta' => '1',
			'aqa_enable_jsonld'    => '1',
			'aqa_badge_enabled'    => '1',
			'aqa_badge_position'   => 'after',
			'aqa_badge_link_url'   => 'https://aqa-spec.org',
			'aqa_context_url'      => 'https://aqa-spec.org/ns/context.jsonld',
			'aqa_default_update_frequency' => 'monthly',
			'aqa_hub_enabled'      => '1',
		);

		foreach ( $defaults as $key => $value ) {
			if ( false === get_option( $key ) ) {
				add_option( $key, $value );
			}
		}
	}

	/**
	 * Returns a component instance.
	 *
	 * @param string $component Component name.
	 * @return object|null
	 */
	public function get( string $component ): ?object {
		return match ( $component ) {
			'post_type'     => $this->post_type,
			'meta_boxes'    => $this->meta_boxes,
			'jsonld'        => $this->jsonld,
			'validator'     => $this->validator,
			'settings'      => $this->settings,
			'shortcodes'    => $this->shortcodes,
			'blocks'        => $this->blocks,
			'rest_api'      => $this->rest_api,
			'import_export' => $this->import_export,
			'html_meta'     => $this->html_meta,
			'hub'           => $this->hub,
			default         => null,
		};
	}
}
