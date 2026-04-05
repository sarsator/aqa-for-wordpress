<?php
/**
 * Registers the AQA FAQ custom post type and taxonomy.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AQA_Post_Type {

	public function __construct() {
		add_action( 'init', array( $this, 'register' ) );
		add_action( 'init', array( $this, 'register_taxonomy' ) );
		add_filter( 'manage_aqa_faq_posts_columns', array( $this, 'add_columns' ) );
		add_action( 'manage_aqa_faq_posts_custom_column', array( $this, 'render_columns' ), 10, 2 );
		add_filter( 'single_template', array( $this, 'single_template' ) );
		add_filter( 'archive_template', array( $this, 'archive_template' ) );
	}

	/**
	 * Registers the aqa_faq custom post type.
	 */
	public function register(): void {
		$labels = array(
			'name'                  => __( 'FAQ AQA', 'aqa-for-wordpress' ),
			'singular_name'        => __( 'FAQ AQA', 'aqa-for-wordpress' ),
			'menu_name'            => __( 'AQA FAQ', 'aqa-for-wordpress' ),
			'add_new'              => __( 'Ajouter', 'aqa-for-wordpress' ),
			'add_new_item'         => __( 'Ajouter une FAQ AQA', 'aqa-for-wordpress' ),
			'edit_item'            => __( 'Modifier la FAQ AQA', 'aqa-for-wordpress' ),
			'new_item'             => __( 'Nouvelle FAQ AQA', 'aqa-for-wordpress' ),
			'view_item'            => __( 'Voir la FAQ AQA', 'aqa-for-wordpress' ),
			'search_items'         => __( 'Rechercher des FAQ AQA', 'aqa-for-wordpress' ),
			'not_found'            => __( 'Aucune FAQ AQA trouvée', 'aqa-for-wordpress' ),
			'not_found_in_trash'   => __( 'Aucune FAQ AQA dans la corbeille', 'aqa-for-wordpress' ),
			'all_items'            => __( 'Toutes les FAQ', 'aqa-for-wordpress' ),
		);

		$args = array(
			'labels'              => $labels,
			'public'              => true,
			'publicly_queryable'  => true,
			'show_ui'             => true,
			'show_in_menu'        => true,
			'show_in_rest'        => true,
			'query_var'           => true,
			'rewrite'             => array( 'slug' => 'faq-aqa' ),
			'capability_type'     => 'post',
			'has_archive'         => true,
			'hierarchical'        => false,
			'menu_position'       => 25,
			'menu_icon'           => 'dashicons-format-chat',
			'supports'            => array( 'title', 'editor', 'thumbnail', 'excerpt', 'revisions' ),
		);

		register_post_type( 'aqa_faq', $args );
	}

	/**
	 * Registers the aqa_faq_category taxonomy.
	 */
	public function register_taxonomy(): void {
		$labels = array(
			'name'              => __( 'Catégories FAQ', 'aqa-for-wordpress' ),
			'singular_name'     => __( 'Catégorie FAQ', 'aqa-for-wordpress' ),
			'search_items'      => __( 'Rechercher des catégories', 'aqa-for-wordpress' ),
			'all_items'         => __( 'Toutes les catégories', 'aqa-for-wordpress' ),
			'parent_item'       => __( 'Catégorie parente', 'aqa-for-wordpress' ),
			'parent_item_colon' => __( 'Catégorie parente :', 'aqa-for-wordpress' ),
			'edit_item'         => __( 'Modifier la catégorie', 'aqa-for-wordpress' ),
			'update_item'       => __( 'Mettre à jour la catégorie', 'aqa-for-wordpress' ),
			'add_new_item'      => __( 'Ajouter une catégorie', 'aqa-for-wordpress' ),
			'new_item_name'     => __( 'Nom de la catégorie', 'aqa-for-wordpress' ),
			'menu_name'         => __( 'Catégories', 'aqa-for-wordpress' ),
		);

		register_taxonomy(
			'aqa_faq_category',
			'aqa_faq',
			array(
				'hierarchical'      => true,
				'labels'            => $labels,
				'show_ui'           => true,
				'show_in_rest'      => true,
				'show_admin_column' => true,
				'query_var'         => true,
				'rewrite'           => array( 'slug' => 'faq-categorie' ),
			)
		);
	}

	/**
	 * Adds custom columns to the post list.
	 *
	 * @param array $columns Existing columns.
	 * @return array Modified columns.
	 */
	public function add_columns( array $columns ): array {
		$new_columns = array();
		foreach ( $columns as $key => $value ) {
			$new_columns[ $key ] = $value;
			if ( 'title' === $key ) {
				$new_columns['aqa_questions']   = __( 'Questions', 'aqa-for-wordpress' );
				$new_columns['aqa_conformance'] = __( 'Conformité AQA', 'aqa-for-wordpress' );
				$new_columns['aqa_score']       = __( 'Score', 'aqa-for-wordpress' );
			}
		}
		return $new_columns;
	}

	/**
	 * Renders custom column content.
	 *
	 * @param string $column  Column name.
	 * @param int    $post_id Post ID.
	 */
	public function render_columns( string $column, int $post_id ): void {
		switch ( $column ) {
			case 'aqa_questions':
				$questions = get_post_meta( $post_id, '_aqa_questions', true );
				echo is_array( $questions ) ? count( $questions ) : '0';
				break;

			case 'aqa_conformance':
				$level      = get_post_meta( $post_id, '_aqa_conformance_level', true );
				$has_shield = get_post_meta( $post_id, '_aqa_has_shield', true );
				if ( $level ) {
					$colors = array(
						'basic'    => '#2563eb',
						'standard' => '#f59e0b',
						'full'     => '#10b981',
					);
					$color = $colors[ $level ] ?? '#999';
					printf(
						'<span class="aqa-badge-inline" style="background:%s;color:#fff;padding:2px 8px;border-radius:3px;font-size:12px;font-weight:600;">%s</span>',
						esc_attr( $color ),
						esc_html( ucfirst( $level ) )
					);
					if ( $has_shield ) {
						echo ' <span class="aqa-badge-inline" style="background:#8b5cf6;color:#fff;padding:2px 8px;border-radius:3px;font-size:12px;font-weight:600;">Shield</span>';
					}
				} else {
					echo '—';
				}
				break;

			case 'aqa_score':
				$score = get_post_meta( $post_id, '_aqa_validation_score', true );
				echo $score ? esc_html( $score . '/100' ) : '—';
				break;
		}
	}

	/**
	 * Overrides single post template.
	 *
	 * @param string $template Template path.
	 * @return string
	 */
	public function single_template( string $template ): string {
		if ( is_singular( 'aqa_faq' ) ) {
			$plugin_template = AQA_PLUGIN_DIR . 'templates/single-aqa-faq.php';
			if ( file_exists( $plugin_template ) ) {
				return $plugin_template;
			}
		}
		return $template;
	}

	/**
	 * Overrides archive template.
	 *
	 * @param string $template Template path.
	 * @return string
	 */
	public function archive_template( string $template ): string {
		if ( is_post_type_archive( 'aqa_faq' ) ) {
			$plugin_template = AQA_PLUGIN_DIR . 'templates/archive-aqa-faq.php';
			if ( file_exists( $plugin_template ) ) {
				return $plugin_template;
			}
		}
		return $template;
	}
}
