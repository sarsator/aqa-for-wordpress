<?php
/**
 * AQA REST API endpoints.
 *
 * Provides endpoints for listing, reading, creating, updating,
 * validating, and importing AQA FAQ posts.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AQA_Rest_API {

	private string $namespace = 'aqa/v1';

	public function __construct() {
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
	}

	/**
	 * Registers REST API routes.
	 */
	public function register_routes(): void {
		// List all FAQs.
		register_rest_route(
			$this->namespace,
			'/faqs',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'list_faqs' ),
					'permission_callback' => '__return_true',
				),
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'create_faq' ),
					'permission_callback' => array( $this, 'can_edit' ),
				),
			)
		);

		// Single FAQ.
		register_rest_route(
			$this->namespace,
			'/faqs/(?P<id>\d+)',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'get_faq' ),
					'permission_callback' => '__return_true',
				),
				array(
					'methods'             => 'PUT',
					'callback'            => array( $this, 'update_faq' ),
					'permission_callback' => array( $this, 'can_edit' ),
				),
			)
		);

		// Validate.
		register_rest_route(
			$this->namespace,
			'/faqs/(?P<id>\d+)/validate',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'validate_faq' ),
				'permission_callback' => '__return_true',
			)
		);

		// Import.
		register_rest_route(
			$this->namespace,
			'/import',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'import_jsonld' ),
				'permission_callback' => array( $this, 'can_edit' ),
			)
		);
	}

	/**
	 * Permission callback for write operations.
	 *
	 * @return bool
	 */
	public function can_edit(): bool {
		return current_user_can( 'edit_posts' );
	}

	/**
	 * Lists all AQA FAQ posts with JSON-LD.
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response
	 */
	public function list_faqs( WP_REST_Request $request ): WP_REST_Response {
		$query = new WP_Query(
			array(
				'post_type'      => 'aqa_faq',
				'posts_per_page' => (int) ( $request->get_param( 'per_page' ) ?: 20 ),
				'paged'          => (int) ( $request->get_param( 'page' ) ?: 1 ),
				'post_status'    => 'publish',
			)
		);

		$jsonld_builder = aqa_plugin()->get( 'jsonld' );
		$faqs           = array();

		foreach ( $query->posts as $post ) {
			$faqs[] = array(
				'id'               => $post->ID,
				'title'            => $post->post_title,
				'url'              => get_permalink( $post->ID ),
				'conformance'      => get_post_meta( $post->ID, '_aqa_conformance_level', true ),
				'score'            => (int) get_post_meta( $post->ID, '_aqa_validation_score', true ),
				'questions_count'  => count( get_post_meta( $post->ID, '_aqa_questions', true ) ?: array() ),
				'jsonld'           => $jsonld_builder->build_jsonld( $post->ID ),
			);
		}

		$response = new WP_REST_Response( $faqs );
		$response->header( 'X-WP-Total', $query->found_posts );
		$response->header( 'X-WP-TotalPages', $query->max_num_pages );

		return $response;
	}

	/**
	 * Gets a single FAQ as JSON-LD.
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response|WP_Error
	 */
	public function get_faq( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		$post_id = (int) $request->get_param( 'id' );
		$post    = get_post( $post_id );

		if ( ! $post || 'aqa_faq' !== $post->post_type ) {
			return new WP_Error( 'not_found', __( 'FAQ non trouvée.', 'aqa-for-wordpress' ), array( 'status' => 404 ) );
		}

		$jsonld = aqa_plugin()->get( 'jsonld' )->build_jsonld( $post_id );

		return new WP_REST_Response( $jsonld ?: new stdClass() );
	}

	/**
	 * Creates a new AQA FAQ post.
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response|WP_Error
	 */
	public function create_faq( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		$params = $request->get_json_params();

		$post_id = wp_insert_post(
			array(
				'post_type'   => 'aqa_faq',
				'post_title'  => sanitize_text_field( $params['title'] ?? '' ),
				'post_status' => 'draft',
			)
		);

		if ( is_wp_error( $post_id ) ) {
			return $post_id;
		}

		$this->save_faq_data( $post_id, $params );

		return new WP_REST_Response(
			array(
				'id'  => $post_id,
				'url' => get_permalink( $post_id ),
			),
			201
		);
	}

	/**
	 * Updates an existing AQA FAQ post.
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response|WP_Error
	 */
	public function update_faq( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		$post_id = (int) $request->get_param( 'id' );
		$post    = get_post( $post_id );

		if ( ! $post || 'aqa_faq' !== $post->post_type ) {
			return new WP_Error( 'not_found', __( 'FAQ non trouvée.', 'aqa-for-wordpress' ), array( 'status' => 404 ) );
		}

		$params = $request->get_json_params();

		if ( ! empty( $params['title'] ) ) {
			wp_update_post(
				array(
					'ID'         => $post_id,
					'post_title' => sanitize_text_field( $params['title'] ),
				)
			);
		}

		$this->save_faq_data( $post_id, $params );

		return new WP_REST_Response(
			array(
				'id'    => $post_id,
				'jsonld' => aqa_plugin()->get( 'jsonld' )->build_jsonld( $post_id ),
			)
		);
	}

	/**
	 * Validates an AQA FAQ post.
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response|WP_Error
	 */
	public function validate_faq( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		$post_id = (int) $request->get_param( 'id' );
		$post    = get_post( $post_id );

		if ( ! $post || 'aqa_faq' !== $post->post_type ) {
			return new WP_Error( 'not_found', __( 'FAQ non trouvée.', 'aqa-for-wordpress' ), array( 'status' => 404 ) );
		}

		$result = aqa_plugin()->get( 'validator' )->validate( $post_id );

		return new WP_REST_Response( $result );
	}

	/**
	 * Imports a JSON-LD file as a new AQA FAQ post.
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response|WP_Error
	 */
	public function import_jsonld( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		$importer = aqa_plugin()->get( 'import_export' );
		$params   = $request->get_json_params();

		if ( ! empty( $params['jsonld'] ) ) {
			$result = $importer->import_from_jsonld( $params['jsonld'] );
		} elseif ( ! empty( $params['url'] ) ) {
			$result = $importer->import_from_url( $params['url'] );
		} else {
			return new WP_Error( 'invalid_input', __( 'Fournissez "jsonld" ou "url".', 'aqa-for-wordpress' ), array( 'status' => 400 ) );
		}

		if ( is_wp_error( $result ) ) {
			return $result;
		}

		return new WP_REST_Response( $result, 201 );
	}

	/**
	 * Saves FAQ data from API params to post meta.
	 *
	 * @param int   $post_id Post ID.
	 * @param array $params  API parameters.
	 */
	private function save_faq_data( int $post_id, array $params ): void {
		if ( isset( $params['questions'] ) && is_array( $params['questions'] ) ) {
			$questions = array();
			foreach ( $params['questions'] as $q ) {
				$questions[] = array(
					'name'               => sanitize_text_field( $q['name'] ?? '' ),
					'answer'             => wp_kses_post( $q['answer'] ?? '' ),
					'date_created'       => sanitize_text_field( $q['date_created'] ?? wp_date( 'Y-m-d' ) ),
					'date_modified'      => sanitize_text_field( $q['date_modified'] ?? wp_date( 'Y-m-d' ) ),
					'version'            => sanitize_text_field( $q['version'] ?? '1.0' ),
					'is_major_change'    => '',
					'citations'          => $this->sanitize_api_citations( $q['citations'] ?? array() ),
					'changelog'          => $this->sanitize_api_changelog( $q['changelog'] ?? array() ),
					'author_type'        => sanitize_text_field( $q['author_type'] ?? 'Person' ),
					'author_name'        => sanitize_text_field( $q['author_name'] ?? '' ),
					'author_job'         => sanitize_text_field( $q['author_job'] ?? '' ),
					'author_sameas'      => esc_url_raw( $q['author_sameas'] ?? '' ),
					'author_affiliation' => sanitize_text_field( $q['author_affiliation'] ?? '' ),
				);
			}
			update_post_meta( $post_id, '_aqa_questions', $questions );
		}

		if ( isset( $params['update_frequency'] ) ) {
			update_post_meta( $post_id, '_aqa_update_frequency', sanitize_text_field( $params['update_frequency'] ) );
		}

		if ( isset( $params['nace'] ) ) {
			update_post_meta( $post_id, '_aqa_nace', sanitize_text_field( $params['nace'] ) );
		}
		if ( isset( $params['naf'] ) ) {
			update_post_meta( $post_id, '_aqa_naf', sanitize_text_field( $params['naf'] ) );
		}
		if ( isset( $params['sic'] ) ) {
			update_post_meta( $post_id, '_aqa_sic', sanitize_text_field( $params['sic'] ) );
		}
		if ( isset( $params['sector_label'] ) ) {
			update_post_meta( $post_id, '_aqa_sector_label', sanitize_text_field( $params['sector_label'] ) );
		}

		if ( isset( $params['monitoring_sources'] ) && is_array( $params['monitoring_sources'] ) ) {
			$sources = array();
			foreach ( $params['monitoring_sources'] as $src ) {
				$sources[] = array(
					'name'        => sanitize_text_field( $src['name'] ?? '' ),
					'url'         => esc_url_raw( $src['url'] ?? '' ),
					'source_type' => sanitize_text_field( $src['source_type'] ?? 'official' ),
				);
			}
			update_post_meta( $post_id, '_aqa_monitoring_sources', $sources );
		}

		if ( isset( $params['author'] ) && is_array( $params['author'] ) ) {
			update_post_meta( $post_id, '_aqa_author', array(
				'type'        => sanitize_text_field( $params['author']['type'] ?? 'Person' ),
				'name'        => sanitize_text_field( $params['author']['name'] ?? '' ),
				'job_title'   => sanitize_text_field( $params['author']['job_title'] ?? '' ),
				'same_as'     => esc_url_raw( $params['author']['same_as'] ?? '' ),
				'affiliation' => sanitize_text_field( $params['author']['affiliation'] ?? '' ),
			) );
		}

		// Re-validate.
		$result = aqa_plugin()->get( 'validator' )->validate( $post_id );
		update_post_meta( $post_id, '_aqa_validation_score', $result['score'] );
		update_post_meta( $post_id, '_aqa_conformance_level', $result['level'] );
		update_post_meta( $post_id, '_aqa_validation_errors', $result['errors'] );

		// Clear cache.
		delete_transient( 'aqa_jsonld_' . $post_id );
	}

	/**
	 * Sanitizes citations from API input.
	 *
	 * @param array $citations Raw citations.
	 * @return array Sanitized citations.
	 */
	private function sanitize_api_citations( array $citations ): array {
		$result = array();
		foreach ( $citations as $cit ) {
			$result[] = array(
				'name'           => sanitize_text_field( $cit['name'] ?? '' ),
				'url'            => esc_url_raw( $cit['url'] ?? '' ),
				'date_published' => sanitize_text_field( $cit['date_published'] ?? '' ),
				'abstract'       => sanitize_textarea_field( $cit['abstract'] ?? '' ),
			);
		}
		return $result;
	}

	/**
	 * Sanitizes changelog entries from API input.
	 *
	 * @param array $changelog Raw changelog.
	 * @return array Sanitized changelog.
	 */
	private function sanitize_api_changelog( array $changelog ): array {
		$result = array();
		foreach ( $changelog as $entry ) {
			$result[] = array(
				'change_date'         => sanitize_text_field( $entry['change_date'] ?? '' ),
				'change_description'  => sanitize_text_field( $entry['change_description'] ?? '' ),
				'change_source_url'   => esc_url_raw( $entry['change_source_url'] ?? '' ),
				'change_version_note' => sanitize_text_field( $entry['change_version_note'] ?? '' ),
			);
		}
		return $result;
	}
}
