<?php
/**
 * Import/Export functionality for AQA FAQ posts.
 *
 * Supports importing from JSON-LD files, URLs, and legacy FAQPage markup.
 * Supports exporting individual posts or all posts as JSON-LD.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AQA_Import_Export {

	public function __construct() {
		add_action( 'admin_post_aqa_export_single', array( $this, 'handle_export_single' ) );
		add_action( 'admin_post_aqa_export_all', array( $this, 'handle_export_all' ) );
		add_action( 'admin_post_aqa_purge_cache', array( $this, 'handle_purge_cache' ) );
		add_action( 'admin_post_aqa_import_file', array( $this, 'handle_import_file' ) );
		add_action( 'admin_post_aqa_import_url', array( $this, 'handle_import_url' ) );
		add_action( 'admin_post_aqa_import_faqpage', array( $this, 'handle_import_faqpage' ) );

		// Add import/export page.
		add_action( 'admin_menu', array( $this, 'add_import_export_page' ) );
	}

	/**
	 * Adds the import/export submenu page.
	 */
	public function add_import_export_page(): void {
		add_submenu_page(
			'edit.php?post_type=aqa_faq',
			__( 'Import / Export', 'aqa-for-wordpress' ),
			__( 'Import / Export', 'aqa-for-wordpress' ),
			'edit_posts',
			'aqa-import-export',
			array( $this, 'render_page' )
		);
	}

	/**
	 * Renders the import/export admin page.
	 */
	public function render_page(): void {
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Import / Export AQA', 'aqa-for-wordpress' ); ?></h1>

			<div class="aqa-import-export-sections">
				<!-- Import from file -->
				<div class="card">
					<h2><?php esc_html_e( 'Importer un fichier JSON-LD', 'aqa-for-wordpress' ); ?></h2>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" enctype="multipart/form-data">
						<?php wp_nonce_field( 'aqa_import_file' ); ?>
						<input type="hidden" name="action" value="aqa_import_file" />
						<p>
							<input type="file" name="aqa_jsonld_file" accept=".jsonld,.json" required />
						</p>
						<p class="submit">
							<button type="submit" class="button button-primary">
								<?php esc_html_e( 'Importer', 'aqa-for-wordpress' ); ?>
							</button>
						</p>
					</form>
				</div>

				<!-- Import from URL -->
				<div class="card">
					<h2><?php esc_html_e( 'Importer depuis une URL', 'aqa-for-wordpress' ); ?></h2>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<?php wp_nonce_field( 'aqa_import_url' ); ?>
						<input type="hidden" name="action" value="aqa_import_url" />
						<p>
							<input type="url" name="aqa_import_url" class="regular-text"
								   placeholder="https://example.com/faq" required />
						</p>
						<p class="description"><?php esc_html_e( 'Le plugin récupérera et parsera le JSON-LD de la page.', 'aqa-for-wordpress' ); ?></p>
						<p class="submit">
							<button type="submit" class="button button-primary">
								<?php esc_html_e( 'Importer', 'aqa-for-wordpress' ); ?>
							</button>
						</p>
					</form>
				</div>

				<!-- Migration from FAQPage -->
				<div class="card">
					<h2><?php esc_html_e( 'Migration depuis FAQPage', 'aqa-for-wordpress' ); ?></h2>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<?php wp_nonce_field( 'aqa_import_faqpage' ); ?>
						<input type="hidden" name="action" value="aqa_import_faqpage" />
						<p>
							<textarea name="aqa_faqpage_markup" rows="10" class="large-text code"
									  placeholder='{"@type":"FAQPage",...}'></textarea>
						</p>
						<p class="description"><?php esc_html_e( 'Collez votre ancien markup FAQPage (JSON-LD) et le plugin le convertira en AQA.', 'aqa-for-wordpress' ); ?></p>
						<p class="submit">
							<button type="submit" class="button button-primary">
								<?php esc_html_e( 'Convertir en AQA', 'aqa-for-wordpress' ); ?>
							</button>
						</p>
					</form>
				</div>

				<!-- Export -->
				<div class="card">
					<h2><?php esc_html_e( 'Exporter', 'aqa-for-wordpress' ); ?></h2>
					<p>
						<a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=aqa_export_all' ), 'aqa_export_all' ) ); ?>"
						   class="button button-primary">
							<?php esc_html_e( 'Exporter tous les blocs AQA (.zip)', 'aqa-for-wordpress' ); ?>
						</a>
					</p>
					<?php
					$faqs = get_posts( array(
						'post_type'      => 'aqa_faq',
						'posts_per_page' => -1,
						'post_status'    => 'publish',
					) );
					if ( $faqs ) :
						?>
						<h3><?php esc_html_e( 'Export individuel', 'aqa-for-wordpress' ); ?></h3>
						<ul>
							<?php foreach ( $faqs as $faq ) : ?>
								<li>
									<a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=aqa_export_single&post_id=' . $faq->ID ), 'aqa_export_single' ) ); ?>">
										<?php echo esc_html( $faq->post_title ); ?>
									</a>
								</li>
							<?php endforeach; ?>
						</ul>
					<?php endif; ?>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Exports a single FAQ as .jsonld file.
	 */
	public function handle_export_single(): void {
		check_admin_referer( 'aqa_export_single' );

		if ( ! current_user_can( 'edit_posts' ) ) {
			wp_die( esc_html__( 'Permission refusée.', 'aqa-for-wordpress' ) );
		}

		$post_id = (int) ( $_GET['post_id'] ?? 0 );
		$jsonld  = aqa_plugin()->get( 'jsonld' )->build_jsonld( $post_id );

		if ( ! $jsonld ) {
			wp_die( esc_html__( 'Impossible de générer le JSON-LD.', 'aqa-for-wordpress' ) );
		}

		$post     = get_post( $post_id );
		$filename = sanitize_file_name( $post->post_name . '.jsonld' );

		header( 'Content-Type: application/ld+json; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="' . $filename . '"' );
		echo wp_json_encode( $jsonld, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT );
		exit;
	}

	/**
	 * Exports all FAQs as a .zip archive.
	 */
	public function handle_export_all(): void {
		check_admin_referer( 'aqa_export_all' );

		if ( ! current_user_can( 'edit_posts' ) ) {
			wp_die( esc_html__( 'Permission refusée.', 'aqa-for-wordpress' ) );
		}

		$faqs = get_posts( array(
			'post_type'      => 'aqa_faq',
			'posts_per_page' => -1,
			'post_status'    => 'publish',
		) );

		if ( empty( $faqs ) ) {
			wp_die( esc_html__( 'Aucune FAQ à exporter.', 'aqa-for-wordpress' ) );
		}

		$jsonld_builder = aqa_plugin()->get( 'jsonld' );
		$tmp_file       = wp_tempnam( 'aqa-export' );
		$zip            = new ZipArchive();

		if ( true !== $zip->open( $tmp_file, ZipArchive::CREATE | ZipArchive::OVERWRITE ) ) {
			wp_die( esc_html__( 'Impossible de créer l\'archive.', 'aqa-for-wordpress' ) );
		}

		foreach ( $faqs as $faq ) {
			$jsonld = $jsonld_builder->build_jsonld( $faq->ID );
			if ( $jsonld ) {
				$filename = sanitize_file_name( $faq->post_name . '.jsonld' );
				$zip->addFromString(
					$filename,
					wp_json_encode( $jsonld, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT )
				);
			}
		}

		$zip->close();

		header( 'Content-Type: application/zip' );
		header( 'Content-Disposition: attachment; filename="aqa-export-' . gmdate( 'Y-m-d' ) . '.zip"' );
		header( 'Content-Length: ' . filesize( $tmp_file ) );
		readfile( $tmp_file );
		wp_delete_file( $tmp_file );
		exit;
	}

	/**
	 * Handles cache purge from admin.
	 */
	public function handle_purge_cache(): void {
		check_admin_referer( 'aqa_purge_cache' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Permission refusée.', 'aqa-for-wordpress' ) );
		}

		aqa_plugin()->get( 'jsonld' )->clear_cache();

		wp_safe_redirect( add_query_arg(
			array(
				'page'    => 'aqa-settings',
				'tab'     => 'advanced',
				'message' => 'cache_purged',
			),
			admin_url( 'edit.php?post_type=aqa_faq' )
		) );
		exit;
	}

	/**
	 * Handles file upload import.
	 */
	public function handle_import_file(): void {
		check_admin_referer( 'aqa_import_file' );

		if ( ! current_user_can( 'edit_posts' ) ) {
			wp_die( esc_html__( 'Permission refusée.', 'aqa-for-wordpress' ) );
		}

		if ( empty( $_FILES['aqa_jsonld_file']['tmp_name'] ) ) {
			wp_die( esc_html__( 'Aucun fichier uploadé.', 'aqa-for-wordpress' ) );
		}

		$content = file_get_contents( $_FILES['aqa_jsonld_file']['tmp_name'] );
		$jsonld  = json_decode( $content, true );

		if ( ! $jsonld ) {
			wp_die( esc_html__( 'Fichier JSON-LD invalide.', 'aqa-for-wordpress' ) );
		}

		$result = $this->import_from_jsonld( $jsonld );

		if ( is_wp_error( $result ) ) {
			wp_die( esc_html( $result->get_error_message() ) );
		}

		wp_safe_redirect( admin_url( 'post.php?post=' . $result['id'] . '&action=edit' ) );
		exit;
	}

	/**
	 * Handles URL import.
	 */
	public function handle_import_url(): void {
		check_admin_referer( 'aqa_import_url' );

		if ( ! current_user_can( 'edit_posts' ) ) {
			wp_die( esc_html__( 'Permission refusée.', 'aqa-for-wordpress' ) );
		}

		$url    = esc_url_raw( $_POST['aqa_import_url'] ?? '' );
		$result = $this->import_from_url( $url );

		if ( is_wp_error( $result ) ) {
			wp_die( esc_html( $result->get_error_message() ) );
		}

		wp_safe_redirect( admin_url( 'post.php?post=' . $result['id'] . '&action=edit' ) );
		exit;
	}

	/**
	 * Handles FAQPage migration.
	 */
	public function handle_import_faqpage(): void {
		check_admin_referer( 'aqa_import_faqpage' );

		if ( ! current_user_can( 'edit_posts' ) ) {
			wp_die( esc_html__( 'Permission refusée.', 'aqa-for-wordpress' ) );
		}

		$markup = wp_unslash( $_POST['aqa_faqpage_markup'] ?? '' );
		$jsonld = json_decode( $markup, true );

		if ( ! $jsonld ) {
			wp_die( esc_html__( 'Markup JSON-LD invalide.', 'aqa-for-wordpress' ) );
		}

		$result = $this->import_from_faqpage( $jsonld );

		if ( is_wp_error( $result ) ) {
			wp_die( esc_html( $result->get_error_message() ) );
		}

		wp_safe_redirect( admin_url( 'post.php?post=' . $result['id'] . '&action=edit' ) );
		exit;
	}

	/**
	 * Imports a JSON-LD array as an AQA FAQ post.
	 *
	 * @param array $jsonld AQA JSON-LD data.
	 * @return array{id: int, url: string}|WP_Error
	 */
	public function import_from_jsonld( array $jsonld ): array|WP_Error {
		$headline = $jsonld['headline'] ?? __( 'FAQ importée', 'aqa-for-wordpress' );

		$post_id = wp_insert_post(
			array(
				'post_type'   => 'aqa_faq',
				'post_title'  => sanitize_text_field( $headline ),
				'post_status' => 'draft',
			)
		);

		if ( is_wp_error( $post_id ) ) {
			return $post_id;
		}

		// Extract questions from mainEntity.mainEntity.
		$raw_questions = $jsonld['mainEntity']['mainEntity'] ?? array();
		$questions     = array();

		foreach ( $raw_questions as $q ) {
			$citations = array();
			$raw_cits  = isset( $q['citation'] ) ? ( isset( $q['citation']['@type'] ) ? array( $q['citation'] ) : $q['citation'] ) : array();
			foreach ( $raw_cits as $cit ) {
				$citations[] = array(
					'name'           => sanitize_text_field( is_array( $cit ) ? ( $cit['name'] ?? '' ) : '' ),
					'url'            => esc_url_raw( is_array( $cit ) ? ( $cit['url'] ?? '' ) : ( is_string( $cit ) ? $cit : '' ) ),
					'date_published' => sanitize_text_field( is_array( $cit ) ? ( $cit['datePublished'] ?? '' ) : '' ),
					'abstract'       => sanitize_textarea_field( is_array( $cit ) ? ( $cit['abstract'] ?? '' ) : '' ),
				);
			}

			$changelog = array();
			if ( ! empty( $q['changelog'] ) ) {
				foreach ( $q['changelog'] as $entry ) {
					$changelog[] = array(
						'change_date'         => sanitize_text_field( $entry['changeDate'] ?? '' ),
						'change_description'  => sanitize_text_field( $entry['changeDescription'] ?? '' ),
						'change_source_url'   => esc_url_raw( $entry['changeSourceUrl'] ?? '' ),
						'change_version_note' => sanitize_text_field( $entry['changeVersionNote'] ?? '' ),
					);
				}
			}

			$questions[] = array(
				'name'               => sanitize_text_field( $q['name'] ?? '' ),
				'answer'             => wp_kses_post( $q['acceptedAnswer']['text'] ?? '' ),
				'date_created'       => sanitize_text_field( $q['dateCreated'] ?? wp_date( 'Y-m-d' ) ),
				'date_modified'      => sanitize_text_field( $q['dateModified'] ?? wp_date( 'Y-m-d' ) ),
				'version'            => sanitize_text_field( $q['questionVersion'] ?? '1.0' ),
				'is_major_change'    => '',
				'citations'          => $citations,
				'changelog'          => $changelog,
				'author_type'        => sanitize_text_field( $q['author']['@type'] ?? 'Person' ),
				'author_name'        => sanitize_text_field( $q['author']['name'] ?? '' ),
				'author_job'         => sanitize_text_field( $q['author']['jobTitle'] ?? '' ),
				'author_sameas'      => esc_url_raw( $q['author']['sameAs'] ?? '' ),
				'author_affiliation'  => sanitize_text_field( $q['author']['affiliation']['name'] ?? ( $q['author']['affiliation'] ?? '' ) ),
				'rag_summary'         => sanitize_textarea_field( mb_substr( $q['ragSummary'] ?? '', 0, 300 ) ),
				'verification_status' => in_array( $q['verificationStatus'] ?? '', array( 'verified', 'outdated', 'under-review' ), true ) ? $q['verificationStatus'] : '',
				'valid_through'       => sanitize_text_field( $q['validThrough'] ?? '' ),
			);
		}

		update_post_meta( $post_id, '_aqa_questions', $questions );

		// Update frequency.
		if ( ! empty( $jsonld['updateFrequency'] ) ) {
			update_post_meta( $post_id, '_aqa_update_frequency', sanitize_text_field( $jsonld['updateFrequency'] ) );
		}

		// Sector.
		if ( ! empty( $jsonld['about']['identifier'] ) ) {
			foreach ( $jsonld['about']['identifier'] as $id ) {
				$prop_id = $id['propertyID'] ?? '';
				$value   = $id['value'] ?? '';
				$name    = $id['name'] ?? '';
				switch ( strtoupper( $prop_id ) ) {
					case 'NACE':
						update_post_meta( $post_id, '_aqa_nace', sanitize_text_field( $value ) );
						break;
					case 'NAF':
						update_post_meta( $post_id, '_aqa_naf', sanitize_text_field( $value ) );
						break;
					case 'SIC':
						update_post_meta( $post_id, '_aqa_sic', sanitize_text_field( $value ) );
						break;
				}
				if ( $name ) {
					update_post_meta( $post_id, '_aqa_sector_label', sanitize_text_field( $name ) );
				}
			}
		}

		// Monitoring sources.
		if ( ! empty( $jsonld['monitoringSources'] ) ) {
			$sources = array();
			foreach ( $jsonld['monitoringSources'] as $ms ) {
				$sources[] = array(
					'name'        => sanitize_text_field( $ms['name'] ?? '' ),
					'url'         => esc_url_raw( $ms['url'] ?? '' ),
					'source_type' => sanitize_text_field( $ms['sourceType'] ?? 'official' ),
				);
			}
			update_post_meta( $post_id, '_aqa_monitoring_sources', $sources );
		}

		// Author.
		if ( ! empty( $jsonld['author'] ) ) {
			update_post_meta( $post_id, '_aqa_author', array(
				'type'        => sanitize_text_field( $jsonld['author']['@type'] ?? 'Person' ),
				'name'        => sanitize_text_field( $jsonld['author']['name'] ?? '' ),
				'job_title'   => sanitize_text_field( $jsonld['author']['jobTitle'] ?? '' ),
				'same_as'     => esc_url_raw( $jsonld['author']['sameAs'] ?? '' ),
				'affiliation' => sanitize_text_field( $jsonld['author']['affiliation']['name'] ?? '' ),
			) );
		}

		// V1.1/V1.2 features.
		$v11 = array(
			'spec_version'              => sanitize_text_field( $jsonld['specVersion'] ?? '' ),
			'unanswered_query_endpoint' => esc_url_raw( $jsonld['unansweredQueryEndpoint'] ?? '' ),
			'update_feed_url'           => esc_url_raw( $jsonld['updateFeedUrl'] ?? '' ),
			'pingback_endpoints'        => '',
		);
		if ( ! empty( $jsonld['pingbackEndpoints'] ) && is_array( $jsonld['pingbackEndpoints'] ) ) {
			$v11['pingback_endpoints'] = implode( "\n", array_map( 'esc_url_raw', $jsonld['pingbackEndpoints'] ) );
		}
		if ( ! empty( $jsonld['aiUsagePolicy'] ) && is_array( $jsonld['aiUsagePolicy'] ) ) {
			$policy = $jsonld['aiUsagePolicy'];
			$v11['rag_citation']   = sanitize_text_field( $policy['ragCitation'] ?? '' );
			$v11['model_training'] = sanitize_text_field( $policy['modelTraining'] ?? '' );
			$v11['summarization']  = sanitize_text_field( $policy['summarization'] ?? '' );
			$v11['direct_quote']   = sanitize_text_field( $policy['directQuote'] ?? '' );
			$v11['commercial_use'] = sanitize_text_field( $policy['commercialUse'] ?? '' );
			$v11['content_expiry'] = sanitize_text_field( $policy['contentExpiry'] ?? '' );
		}
		update_post_meta( $post_id, '_aqa_v11', $v11 );

		// Validate.
		$result = aqa_plugin()->get( 'validator' )->validate( $post_id );
		update_post_meta( $post_id, '_aqa_validation_score', $result['score'] );
		update_post_meta( $post_id, '_aqa_conformance_level', $result['level'] );
		update_post_meta( $post_id, '_aqa_validation_errors', $result['errors'] );

		return array(
			'id'  => $post_id,
			'url' => get_permalink( $post_id ),
		);
	}

	/**
	 * Imports from a URL by fetching and parsing JSON-LD.
	 *
	 * @param string $url URL to fetch.
	 * @return array{id: int, url: string}|WP_Error
	 */
	public function import_from_url( string $url ): array|WP_Error {
		$response = wp_remote_get( $url, array( 'timeout' => 15 ) );

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$body = wp_remote_retrieve_body( $response );

		// Try to parse as JSON first.
		$jsonld = json_decode( $body, true );
		if ( $jsonld ) {
			return $this->import_from_jsonld( $jsonld );
		}

		// Try to extract JSON-LD from HTML.
		if ( preg_match_all( '/<script[^>]*type=["\']application\/ld\+json["\'][^>]*>(.*?)<\/script>/si', $body, $matches ) ) {
			foreach ( $matches[1] as $match ) {
				$data = json_decode( trim( $match ), true );
				if ( $data && isset( $data['@type'] ) && 'Article' === $data['@type'] && isset( $data['mainEntity'] ) ) {
					return $this->import_from_jsonld( $data );
				}
			}
			// Try FAQPage as fallback.
			foreach ( $matches[1] as $match ) {
				$data = json_decode( trim( $match ), true );
				if ( $data && isset( $data['@type'] ) && 'FAQPage' === $data['@type'] ) {
					return $this->import_from_faqpage( $data );
				}
			}
		}

		return new WP_Error( 'no_jsonld', __( 'Aucun JSON-LD AQA ou FAQPage trouvé sur cette page.', 'aqa-for-wordpress' ) );
	}

	/**
	 * Converts a standard FAQPage JSON-LD to an AQA post.
	 *
	 * @param array $faqpage FAQPage JSON-LD.
	 * @return array{id: int, url: string}|WP_Error
	 */
	public function import_from_faqpage( array $faqpage ): array|WP_Error {
		// Convert FAQPage to AQA Article format.
		$aqa = array(
			'@type'    => 'Article',
			'headline' => $faqpage['name'] ?? __( 'FAQ migrée', 'aqa-for-wordpress' ),
			'mainEntity' => array(
				'@type'      => 'FAQPage',
				'mainEntity' => array(),
			),
		);

		$questions = $faqpage['mainEntity'] ?? array();
		foreach ( $questions as $q ) {
			$aqa_q = array(
				'@type'          => 'Question',
				'name'           => $q['name'] ?? '',
				'dateCreated'    => wp_date( 'Y-m-d' ),
				'dateModified'   => wp_date( 'Y-m-d' ),
				'acceptedAnswer' => $q['acceptedAnswer'] ?? array( '@type' => 'Answer', 'text' => '' ),
			);
			$aqa['mainEntity']['mainEntity'][] = $aqa_q;
		}

		return $this->import_from_jsonld( $aqa );
	}
}
