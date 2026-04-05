<?php
/**
 * Manages meta boxes for the AQA FAQ post type.
 *
 * Handles the questions repeater, citations, changelog, monitoring sources,
 * sector classification, and author fields.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AQA_Meta_Boxes {

	public function __construct() {
		add_action( 'add_meta_boxes', array( $this, 'register_meta_boxes' ) );
		add_action( 'save_post_aqa_faq', array( $this, 'save_meta' ), 10, 2 );
	}

	/**
	 * Registers all meta boxes.
	 */
	public function register_meta_boxes(): void {
		add_meta_box(
			'aqa-questions',
			__( 'Questions & Réponses AQA', 'aqa-for-wordpress' ),
			array( $this, 'render_questions_box' ),
			'aqa_faq',
			'normal',
			'high'
		);

		add_meta_box(
			'aqa-settings-box',
			__( 'Paramètres AQA', 'aqa-for-wordpress' ),
			array( $this, 'render_settings_box' ),
			'aqa_faq',
			'side',
			'high'
		);

		add_meta_box(
			'aqa-sector',
			__( 'Classification sectorielle', 'aqa-for-wordpress' ),
			array( $this, 'render_sector_box' ),
			'aqa_faq',
			'side',
			'default'
		);

		add_meta_box(
			'aqa-monitoring',
			__( 'Sources de veille', 'aqa-for-wordpress' ),
			array( $this, 'render_monitoring_box' ),
			'aqa_faq',
			'normal',
			'default'
		);

		add_meta_box(
			'aqa-author',
			__( 'Auteur global AQA', 'aqa-for-wordpress' ),
			array( $this, 'render_author_box' ),
			'aqa_faq',
			'normal',
			'default'
		);

		add_meta_box(
			'aqa-v11-features',
			__( 'Fonctionnalités V1.1 / V1.2', 'aqa-for-wordpress' ),
			array( $this, 'render_v11_box' ),
			'aqa_faq',
			'normal',
			'default'
		);

		add_meta_box(
			'aqa-validation',
			__( 'Validation AQA', 'aqa-for-wordpress' ),
			array( $this, 'render_validation_box' ),
			'aqa_faq',
			'side',
			'high'
		);
	}

	/**
	 * Renders the questions repeater meta box.
	 *
	 * @param WP_Post $post Current post.
	 */
	public function render_questions_box( WP_Post $post ): void {
		wp_nonce_field( 'aqa_save_meta', 'aqa_meta_nonce' );
		$questions = get_post_meta( $post->ID, '_aqa_questions', true );
		if ( ! is_array( $questions ) ) {
			$questions = array();
		}
		?>
		<div id="aqa-questions-repeater" class="aqa-repeater">
			<?php
			if ( ! empty( $questions ) ) {
				foreach ( $questions as $index => $question ) {
					$this->render_question_row( $index, $question );
				}
			}
			?>
		</div>
		<button type="button" class="button aqa-add-question" data-template="question">
			<?php esc_html_e( 'Ajouter une question', 'aqa-for-wordpress' ); ?>
		</button>

		<!-- Hidden template for JS -->
		<script type="text/template" id="aqa-question-template">
			<?php $this->render_question_row( '__INDEX__', array() ); ?>
		</script>
		<script type="text/template" id="aqa-citation-template">
			<?php $this->render_citation_row( '__QINDEX__', '__CINDEX__', array() ); ?>
		</script>
		<script type="text/template" id="aqa-changelog-template">
			<?php $this->render_changelog_row( '__QINDEX__', '__CLINDEX__', array() ); ?>
		</script>
		<?php
	}

	/**
	 * Renders a single question row in the repeater.
	 *
	 * @param int|string $index    Row index.
	 * @param array      $question Question data.
	 */
	private function render_question_row( int|string $index, array $question ): void {
		$name            = $question['name'] ?? '';
		$answer          = $question['answer'] ?? '';
		$date_created    = $question['date_created'] ?? wp_date( 'Y-m-d' );
		$date_modified   = $question['date_modified'] ?? wp_date( 'Y-m-d' );
		$version         = $question['version'] ?? '1.0';
		$is_major        = $question['is_major_change'] ?? '';
		$citations       = $question['citations'] ?? array();
		$changelog       = $question['changelog'] ?? array();
		$author_name     = $question['author_name'] ?? '';
		$author_type     = $question['author_type'] ?? 'Person';
		$author_job      = $question['author_job'] ?? '';
		$author_sameas   = $question['author_sameas'] ?? '';
		$author_affiliation = $question['author_affiliation'] ?? '';
		$rag_summary         = $question['rag_summary'] ?? '';
		$verification_status = $question['verification_status'] ?? '';
		$valid_through       = $question['valid_through'] ?? '';
		$prefix          = "aqa_questions[{$index}]";
		?>
		<div class="aqa-question-row" data-index="<?php echo esc_attr( $index ); ?>">
			<div class="aqa-question-header">
				<span class="aqa-drag-handle dashicons dashicons-menu"></span>
				<span class="aqa-question-number">Q<?php echo is_numeric( $index ) ? (int) $index + 1 : ''; ?></span>
				<span class="aqa-question-title-preview"><?php echo esc_html( mb_substr( $name, 0, 60 ) ); ?></span>
				<button type="button" class="aqa-toggle-question button-link">
					<span class="dashicons dashicons-arrow-down-alt2"></span>
				</button>
				<button type="button" class="aqa-remove-question button-link" title="<?php esc_attr_e( 'Supprimer', 'aqa-for-wordpress' ); ?>">
					<span class="dashicons dashicons-trash"></span>
				</button>
			</div>
			<div class="aqa-question-body">
				<!-- Question text -->
				<div class="aqa-field-group">
					<label><?php esc_html_e( 'Question', 'aqa-for-wordpress' ); ?></label>
					<input type="text" name="<?php echo esc_attr( $prefix ); ?>[name]"
						   value="<?php echo esc_attr( $name ); ?>" class="widefat aqa-question-name" />
				</div>

				<!-- Answer text (textarea, WYSIWYG handled via JS) -->
				<div class="aqa-field-group">
					<label><?php esc_html_e( 'Réponse', 'aqa-for-wordpress' ); ?></label>
					<textarea name="<?php echo esc_attr( $prefix ); ?>[answer]"
							  rows="6" class="widefat aqa-answer-text"><?php echo esc_textarea( $answer ); ?></textarea>
				</div>

				<!-- Dates & version -->
				<div class="aqa-field-row">
					<div class="aqa-field-group aqa-field-third">
						<label><?php esc_html_e( 'Date de création', 'aqa-for-wordpress' ); ?></label>
						<input type="date" name="<?php echo esc_attr( $prefix ); ?>[date_created]"
							   value="<?php echo esc_attr( $date_created ); ?>" class="widefat" />
					</div>
					<div class="aqa-field-group aqa-field-third">
						<label><?php esc_html_e( 'Date de modification', 'aqa-for-wordpress' ); ?></label>
						<input type="date" name="<?php echo esc_attr( $prefix ); ?>[date_modified]"
							   value="<?php echo esc_attr( $date_modified ); ?>" class="widefat" readonly />
					</div>
					<div class="aqa-field-group aqa-field-third">
						<label><?php esc_html_e( 'Version', 'aqa-for-wordpress' ); ?></label>
						<input type="text" name="<?php echo esc_attr( $prefix ); ?>[version]"
							   value="<?php echo esc_attr( $version ); ?>" class="widefat" readonly />
						<label class="aqa-checkbox-label">
							<input type="checkbox" name="<?php echo esc_attr( $prefix ); ?>[is_major_change]"
								   value="1" <?php checked( $is_major, '1' ); ?> />
							<?php esc_html_e( 'Changement substantiel (version majeure)', 'aqa-for-wordpress' ); ?>
						</label>
					</div>
				</div>

				<!-- Citations repeater -->
				<div class="aqa-sub-repeater">
					<h4><?php esc_html_e( 'Citations', 'aqa-for-wordpress' ); ?></h4>
					<div class="aqa-citations-list" data-question-index="<?php echo esc_attr( $index ); ?>">
						<?php
						if ( ! empty( $citations ) ) {
							foreach ( $citations as $ci => $citation ) {
								$this->render_citation_row( $index, $ci, $citation );
							}
						}
						?>
					</div>
					<button type="button" class="button aqa-add-citation" data-question-index="<?php echo esc_attr( $index ); ?>">
						<?php esc_html_e( 'Ajouter une citation', 'aqa-for-wordpress' ); ?>
					</button>
				</div>

				<!-- Changelog -->
				<div class="aqa-sub-repeater">
					<h4><?php esc_html_e( 'Historique des modifications', 'aqa-for-wordpress' ); ?></h4>
					<div class="aqa-changelog-list" data-question-index="<?php echo esc_attr( $index ); ?>">
						<?php
						if ( ! empty( $changelog ) ) {
							foreach ( $changelog as $cli => $entry ) {
								$this->render_changelog_row( $index, $cli, $entry );
							}
						}
						?>
					</div>
					<button type="button" class="button aqa-add-changelog" data-question-index="<?php echo esc_attr( $index ); ?>">
						<?php esc_html_e( 'Ajouter une entrée', 'aqa-for-wordpress' ); ?>
					</button>
				</div>

				<!-- Per-question author (Full level) -->
				<div class="aqa-sub-repeater">
					<h4><?php esc_html_e( 'Auteur de la question (niveau Full)', 'aqa-for-wordpress' ); ?></h4>
					<div class="aqa-field-row">
						<div class="aqa-field-group aqa-field-quarter">
							<label><?php esc_html_e( 'Type', 'aqa-for-wordpress' ); ?></label>
							<select name="<?php echo esc_attr( $prefix ); ?>[author_type]" class="widefat">
								<option value="Person" <?php selected( $author_type, 'Person' ); ?>><?php esc_html_e( 'Personne', 'aqa-for-wordpress' ); ?></option>
								<option value="Organization" <?php selected( $author_type, 'Organization' ); ?>><?php esc_html_e( 'Organisation', 'aqa-for-wordpress' ); ?></option>
							</select>
						</div>
						<div class="aqa-field-group aqa-field-quarter">
							<label><?php esc_html_e( 'Nom', 'aqa-for-wordpress' ); ?></label>
							<input type="text" name="<?php echo esc_attr( $prefix ); ?>[author_name]"
								   value="<?php echo esc_attr( $author_name ); ?>" class="widefat" />
						</div>
						<div class="aqa-field-group aqa-field-quarter">
							<label><?php esc_html_e( 'Titre / Poste', 'aqa-for-wordpress' ); ?></label>
							<input type="text" name="<?php echo esc_attr( $prefix ); ?>[author_job]"
								   value="<?php echo esc_attr( $author_job ); ?>" class="widefat" />
						</div>
						<div class="aqa-field-group aqa-field-quarter">
							<label><?php esc_html_e( 'Affiliation', 'aqa-for-wordpress' ); ?></label>
							<input type="text" name="<?php echo esc_attr( $prefix ); ?>[author_affiliation]"
								   value="<?php echo esc_attr( $author_affiliation ); ?>" class="widefat" />
						</div>
					</div>
					<div class="aqa-field-group">
						<label><?php esc_html_e( 'URL profil (sameAs)', 'aqa-for-wordpress' ); ?></label>
						<input type="url" name="<?php echo esc_attr( $prefix ); ?>[author_sameas]"
							   value="<?php echo esc_attr( $author_sameas ); ?>" class="widefat" />
					</div>
				</div>

				<!-- V1.1 per-question fields -->
				<div class="aqa-sub-repeater">
					<h4><?php esc_html_e( 'Fonctionnalités V1.1 (optionnel)', 'aqa-for-wordpress' ); ?></h4>
					<div class="aqa-field-row">
						<div class="aqa-field-group aqa-field-third">
							<label><?php esc_html_e( 'Résumé RAG (max 300 car.)', 'aqa-for-wordpress' ); ?></label>
							<textarea name="<?php echo esc_attr( $prefix ); ?>[rag_summary]"
									  rows="2" class="widefat" maxlength="300"><?php echo esc_textarea( $rag_summary ); ?></textarea>
						</div>
						<div class="aqa-field-group aqa-field-third">
							<label><?php esc_html_e( 'Statut de vérification', 'aqa-for-wordpress' ); ?></label>
							<select name="<?php echo esc_attr( $prefix ); ?>[verification_status]" class="widefat">
								<option value=""><?php esc_html_e( '— Aucun —', 'aqa-for-wordpress' ); ?></option>
								<option value="verified" <?php selected( $verification_status, 'verified' ); ?>><?php esc_html_e( 'Vérifié', 'aqa-for-wordpress' ); ?></option>
								<option value="outdated" <?php selected( $verification_status, 'outdated' ); ?>><?php esc_html_e( 'Obsolète', 'aqa-for-wordpress' ); ?></option>
								<option value="under-review" <?php selected( $verification_status, 'under-review' ); ?>><?php esc_html_e( 'En cours de révision', 'aqa-for-wordpress' ); ?></option>
							</select>
						</div>
						<div class="aqa-field-group aqa-field-third">
							<label><?php esc_html_e( 'Valide jusqu\'au', 'aqa-for-wordpress' ); ?></label>
							<input type="date" name="<?php echo esc_attr( $prefix ); ?>[valid_through]"
								   value="<?php echo esc_attr( $valid_through ); ?>" class="widefat" />
						</div>
					</div>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Renders a citation sub-row.
	 *
	 * @param int|string $q_index Question index.
	 * @param int|string $c_index Citation index.
	 * @param array      $citation Citation data.
	 */
	private function render_citation_row( int|string $q_index, int|string $c_index, array $citation ): void {
		$prefix = "aqa_questions[{$q_index}][citations][{$c_index}]";
		$name     = $citation['name'] ?? '';
		$url      = $citation['url'] ?? '';
		$date     = $citation['date_published'] ?? '';
		$abstract = $citation['abstract'] ?? '';
		?>
		<div class="aqa-citation-row aqa-sub-row">
			<div class="aqa-field-row">
				<div class="aqa-field-group aqa-field-quarter">
					<label><?php esc_html_e( 'Nom de la source', 'aqa-for-wordpress' ); ?></label>
					<input type="text" name="<?php echo esc_attr( $prefix ); ?>[name]"
						   value="<?php echo esc_attr( $name ); ?>" class="widefat" />
				</div>
				<div class="aqa-field-group aqa-field-quarter">
					<label><?php esc_html_e( 'URL', 'aqa-for-wordpress' ); ?></label>
					<input type="url" name="<?php echo esc_attr( $prefix ); ?>[url]"
						   value="<?php echo esc_attr( $url ); ?>" class="widefat" />
				</div>
				<div class="aqa-field-group aqa-field-quarter">
					<label><?php esc_html_e( 'Date de publication', 'aqa-for-wordpress' ); ?></label>
					<input type="date" name="<?php echo esc_attr( $prefix ); ?>[date_published]"
						   value="<?php echo esc_attr( $date ); ?>" class="widefat" />
				</div>
				<div class="aqa-field-group aqa-field-quarter">
					<button type="button" class="button-link aqa-remove-sub-row" title="<?php esc_attr_e( 'Supprimer', 'aqa-for-wordpress' ); ?>">
						<span class="dashicons dashicons-dismiss"></span>
					</button>
				</div>
			</div>
			<div class="aqa-field-group">
				<label><?php esc_html_e( 'Extrait verbatim (abstract)', 'aqa-for-wordpress' ); ?></label>
				<textarea name="<?php echo esc_attr( $prefix ); ?>[abstract]"
						  rows="2" class="widefat"><?php echo esc_textarea( $abstract ); ?></textarea>
			</div>
		</div>
		<?php
	}

	/**
	 * Renders a changelog sub-row.
	 *
	 * @param int|string $q_index  Question index.
	 * @param int|string $cl_index Changelog index.
	 * @param array      $entry    Changelog entry data.
	 */
	private function render_changelog_row( int|string $q_index, int|string $cl_index, array $entry ): void {
		$prefix      = "aqa_questions[{$q_index}][changelog][{$cl_index}]";
		$change_date = $entry['change_date'] ?? wp_date( 'Y-m-d' );
		$description = $entry['change_description'] ?? __( 'Mise à jour de la réponse', 'aqa-for-wordpress' );
		$source_url  = $entry['change_source_url'] ?? '';
		$version_note = $entry['change_version_note'] ?? '';
		?>
		<div class="aqa-changelog-row aqa-sub-row">
			<div class="aqa-field-row">
				<div class="aqa-field-group aqa-field-quarter">
					<label><?php esc_html_e( 'Date', 'aqa-for-wordpress' ); ?></label>
					<input type="date" name="<?php echo esc_attr( $prefix ); ?>[change_date]"
						   value="<?php echo esc_attr( $change_date ); ?>" class="widefat" />
				</div>
				<div class="aqa-field-group aqa-field-quarter">
					<label><?php esc_html_e( 'Description', 'aqa-for-wordpress' ); ?></label>
					<input type="text" name="<?php echo esc_attr( $prefix ); ?>[change_description]"
						   value="<?php echo esc_attr( $description ); ?>" class="widefat" />
				</div>
				<div class="aqa-field-group aqa-field-quarter">
					<label><?php esc_html_e( 'URL source', 'aqa-for-wordpress' ); ?></label>
					<input type="url" name="<?php echo esc_attr( $prefix ); ?>[change_source_url]"
						   value="<?php echo esc_attr( $source_url ); ?>" class="widefat" />
				</div>
				<div class="aqa-field-group aqa-field-quarter">
					<label><?php esc_html_e( 'Note de version', 'aqa-for-wordpress' ); ?></label>
					<input type="text" name="<?php echo esc_attr( $prefix ); ?>[change_version_note]"
						   value="<?php echo esc_attr( $version_note ); ?>" class="widefat" />
					<button type="button" class="button-link aqa-remove-sub-row" title="<?php esc_attr_e( 'Supprimer', 'aqa-for-wordpress' ); ?>">
						<span class="dashicons dashicons-dismiss"></span>
					</button>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Renders the AQA settings side meta box.
	 *
	 * @param WP_Post $post Current post.
	 */
	public function render_settings_box( WP_Post $post ): void {
		$frequency = get_post_meta( $post->ID, '_aqa_update_frequency', true );
		if ( ! $frequency ) {
			$frequency = get_option( 'aqa_default_update_frequency', 'monthly' );
		}
		$conformance = get_post_meta( $post->ID, '_aqa_conformance_level', true );
		?>
		<div class="aqa-side-field">
			<label for="aqa_update_frequency"><?php esc_html_e( 'Fréquence de mise à jour', 'aqa-for-wordpress' ); ?></label>
			<select name="aqa_update_frequency" id="aqa_update_frequency" class="widefat">
				<option value="weekly" <?php selected( $frequency, 'weekly' ); ?>><?php esc_html_e( 'Hebdomadaire', 'aqa-for-wordpress' ); ?></option>
				<option value="monthly" <?php selected( $frequency, 'monthly' ); ?>><?php esc_html_e( 'Mensuelle', 'aqa-for-wordpress' ); ?></option>
				<option value="quarterly" <?php selected( $frequency, 'quarterly' ); ?>><?php esc_html_e( 'Trimestrielle', 'aqa-for-wordpress' ); ?></option>
				<option value="yearly" <?php selected( $frequency, 'yearly' ); ?>><?php esc_html_e( 'Annuelle', 'aqa-for-wordpress' ); ?></option>
			</select>
		</div>
		<div class="aqa-side-field">
			<label><?php esc_html_e( 'Niveau de conformité', 'aqa-for-wordpress' ); ?></label>
			<p class="description">
				<?php
				if ( $conformance ) {
					$colors = array(
						'basic'    => '#3182CE',
						'standard' => '#D69E2E',
						'full'     => '#38A169',
					);
					$color = $colors[ $conformance ] ?? '#999';
					printf(
						'<span style="background:%s;color:#fff;padding:3px 10px;border-radius:3px;font-weight:600;">%s</span>',
						esc_attr( $color ),
						esc_html( ucfirst( $conformance ) )
					);
				} else {
					esc_html_e( 'Calculé automatiquement à la sauvegarde', 'aqa-for-wordpress' );
				}
				?>
			</p>
		</div>
		<?php
	}

	/**
	 * Renders the sector classification meta box.
	 *
	 * @param WP_Post $post Current post.
	 */
	public function render_sector_box( WP_Post $post ): void {
		$nace  = get_post_meta( $post->ID, '_aqa_nace', true ) ?: get_option( 'aqa_default_nace', '' );
		$naf   = get_post_meta( $post->ID, '_aqa_naf', true ) ?: get_option( 'aqa_default_naf', '' );
		$sic   = get_post_meta( $post->ID, '_aqa_sic', true ) ?: get_option( 'aqa_default_sic', '' );
		$label = get_post_meta( $post->ID, '_aqa_sector_label', true ) ?: get_option( 'aqa_default_sector_label', '' );
		?>
		<div class="aqa-side-field">
			<label for="aqa_nace"><?php esc_html_e( 'Code NACE', 'aqa-for-wordpress' ); ?></label>
			<input type="text" name="aqa_nace" id="aqa_nace" value="<?php echo esc_attr( $nace ); ?>" class="widefat" placeholder="69.10" />
		</div>
		<div class="aqa-side-field">
			<label for="aqa_naf"><?php esc_html_e( 'Code NAF', 'aqa-for-wordpress' ); ?></label>
			<input type="text" name="aqa_naf" id="aqa_naf" value="<?php echo esc_attr( $naf ); ?>" class="widefat" placeholder="69.10Z" />
		</div>
		<div class="aqa-side-field">
			<label for="aqa_sic"><?php esc_html_e( 'Code SIC', 'aqa-for-wordpress' ); ?></label>
			<input type="text" name="aqa_sic" id="aqa_sic" value="<?php echo esc_attr( $sic ); ?>" class="widefat" placeholder="7211" />
		</div>
		<div class="aqa-side-field">
			<label for="aqa_sector_label"><?php esc_html_e( 'Libellé du secteur', 'aqa-for-wordpress' ); ?></label>
			<input type="text" name="aqa_sector_label" id="aqa_sector_label" value="<?php echo esc_attr( $label ); ?>" class="widefat" />
		</div>
		<?php
	}

	/**
	 * Renders the V1.1/V1.2 features meta box (Article-level).
	 *
	 * @param WP_Post $post Current post.
	 */
	public function render_v11_box( WP_Post $post ): void {
		$v11 = get_post_meta( $post->ID, '_aqa_v11', true );
		if ( ! is_array( $v11 ) ) {
			$v11 = array();
		}

		$spec_version    = $v11['spec_version'] ?? '1.2';
		$rag_citation    = $v11['rag_citation'] ?? 'allow';
		$model_training  = $v11['model_training'] ?? 'disallow';
		$summarization   = $v11['summarization'] ?? 'allow';
		$direct_quote    = $v11['direct_quote'] ?? 'allow-with-attribution';
		$commercial_use  = $v11['commercial_use'] ?? 'allow';
		$content_expiry  = $v11['content_expiry'] ?? '';
		$unanswered_url  = $v11['unanswered_query_endpoint'] ?? '';
		$update_feed_url = $v11['update_feed_url'] ?? '';
		$pingback        = $v11['pingback_endpoints'] ?? '';

		$ai_permission_options = array(
			'allow'                  => __( 'Autorisé', 'aqa-for-wordpress' ),
			'disallow'               => __( 'Interdit', 'aqa-for-wordpress' ),
			'allow-with-attribution' => __( 'Autorisé avec attribution', 'aqa-for-wordpress' ),
		);
		?>
		<div class="aqa-field-row">
			<div class="aqa-field-group aqa-field-third">
				<label><?php esc_html_e( 'Version de la spec AQA', 'aqa-for-wordpress' ); ?></label>
				<select name="aqa_v11[spec_version]" class="widefat">
					<option value="1.0" <?php selected( $spec_version, '1.0' ); ?>>1.0</option>
					<option value="1.1" <?php selected( $spec_version, '1.1' ); ?>>1.1</option>
					<option value="1.2" <?php selected( $spec_version, '1.2' ); ?>>1.2</option>
				</select>
			</div>
			<div class="aqa-field-group aqa-field-third">
				<label><?php esc_html_e( 'URL flux de mises à jour (V1.2)', 'aqa-for-wordpress' ); ?></label>
				<input type="url" name="aqa_v11[update_feed_url]" value="<?php echo esc_attr( $update_feed_url ); ?>" class="widefat"
					   placeholder="https://example.com/.well-known/aqa-updates.json" />
			</div>
			<div class="aqa-field-group aqa-field-third">
				<label><?php esc_html_e( 'Endpoint questions sans réponse', 'aqa-for-wordpress' ); ?></label>
				<input type="url" name="aqa_v11[unanswered_query_endpoint]" value="<?php echo esc_attr( $unanswered_url ); ?>" class="widefat" />
			</div>
		</div>

		<div class="aqa-field-group">
			<label><?php esc_html_e( 'Endpoints pingback (V1.2, un par ligne)', 'aqa-for-wordpress' ); ?></label>
			<textarea name="aqa_v11[pingback_endpoints]" rows="2" class="widefat"
					  placeholder="https://ai-system-1.com/aqa-ping&#10;https://ai-system-2.com/aqa-ping"><?php echo esc_textarea( $pingback ); ?></textarea>
		</div>

		<h4><?php esc_html_e( 'Politique d\'utilisation IA (aiUsagePolicy)', 'aqa-for-wordpress' ); ?></h4>
		<div class="aqa-field-row">
			<?php
			$fields = array(
				'rag_citation'   => __( 'Citation RAG', 'aqa-for-wordpress' ),
				'model_training' => __( 'Entraînement de modèles', 'aqa-for-wordpress' ),
				'summarization'  => __( 'Résumé', 'aqa-for-wordpress' ),
				'direct_quote'   => __( 'Citation directe', 'aqa-for-wordpress' ),
				'commercial_use' => __( 'Usage commercial', 'aqa-for-wordpress' ),
			);
			foreach ( $fields as $field_key => $field_label ) :
				$current_val = $$field_key;
				?>
				<div class="aqa-field-group" style="flex:1;min-width:140px;">
					<label><?php echo esc_html( $field_label ); ?></label>
					<select name="aqa_v11[<?php echo esc_attr( $field_key ); ?>]" class="widefat">
						<?php foreach ( $ai_permission_options as $val => $label_text ) : ?>
							<option value="<?php echo esc_attr( $val ); ?>" <?php selected( $current_val, $val ); ?>><?php echo esc_html( $label_text ); ?></option>
						<?php endforeach; ?>
					</select>
				</div>
			<?php endforeach; ?>
			<div class="aqa-field-group" style="flex:1;min-width:140px;">
				<label><?php esc_html_e( 'Expiration du contenu', 'aqa-for-wordpress' ); ?></label>
				<input type="date" name="aqa_v11[content_expiry]" value="<?php echo esc_attr( $content_expiry ); ?>" class="widefat" />
			</div>
		</div>
		<?php
	}

	/**
	 * Renders the monitoring sources meta box.
	 *
	 * @param WP_Post $post Current post.
	 */
	public function render_monitoring_box( WP_Post $post ): void {
		$sources = get_post_meta( $post->ID, '_aqa_monitoring_sources', true );
		if ( ! is_array( $sources ) ) {
			$sources = array();
		}
		?>
		<div class="aqa-monitoring-repeater aqa-repeater">
			<?php
			foreach ( $sources as $i => $source ) {
				$this->render_monitoring_row( $i, $source );
			}
			?>
		</div>
		<button type="button" class="button aqa-add-monitoring-source">
			<?php esc_html_e( 'Ajouter une source de veille', 'aqa-for-wordpress' ); ?>
		</button>
		<script type="text/template" id="aqa-monitoring-template">
			<?php $this->render_monitoring_row( '__MINDEX__', array() ); ?>
		</script>
		<?php
	}

	/**
	 * Renders a monitoring source row.
	 *
	 * @param int|string $index  Row index.
	 * @param array      $source Source data.
	 */
	private function render_monitoring_row( int|string $index, array $source ): void {
		$prefix     = "aqa_monitoring_sources[{$index}]";
		$name       = $source['name'] ?? '';
		$url        = $source['url'] ?? '';
		$sourceType = $source['source_type'] ?? 'official';
		?>
		<div class="aqa-monitoring-row aqa-sub-row">
			<div class="aqa-field-row">
				<div class="aqa-field-group aqa-field-third">
					<label><?php esc_html_e( 'Nom', 'aqa-for-wordpress' ); ?></label>
					<input type="text" name="<?php echo esc_attr( $prefix ); ?>[name]"
						   value="<?php echo esc_attr( $name ); ?>" class="widefat" />
				</div>
				<div class="aqa-field-group aqa-field-third">
					<label><?php esc_html_e( 'URL', 'aqa-for-wordpress' ); ?></label>
					<input type="url" name="<?php echo esc_attr( $prefix ); ?>[url]"
						   value="<?php echo esc_attr( $url ); ?>" class="widefat" />
				</div>
				<div class="aqa-field-group aqa-field-third">
					<label><?php esc_html_e( 'Type de source', 'aqa-for-wordpress' ); ?></label>
					<select name="<?php echo esc_attr( $prefix ); ?>[source_type]" class="widefat">
						<option value="official" <?php selected( $sourceType, 'official' ); ?>><?php esc_html_e( 'Officielle', 'aqa-for-wordpress' ); ?></option>
						<option value="government" <?php selected( $sourceType, 'government' ); ?>><?php esc_html_e( 'Gouvernementale', 'aqa-for-wordpress' ); ?></option>
						<option value="regulatory" <?php selected( $sourceType, 'regulatory' ); ?>><?php esc_html_e( 'Réglementaire', 'aqa-for-wordpress' ); ?></option>
						<option value="legal" <?php selected( $sourceType, 'legal' ); ?>><?php esc_html_e( 'Légale', 'aqa-for-wordpress' ); ?></option>
						<option value="professional" <?php selected( $sourceType, 'professional' ); ?>><?php esc_html_e( 'Professionnelle', 'aqa-for-wordpress' ); ?></option>
						<option value="professional_body" <?php selected( $sourceType, 'professional_body' ); ?>><?php esc_html_e( 'Ordre professionnel', 'aqa-for-wordpress' ); ?></option>
						<option value="academic" <?php selected( $sourceType, 'academic' ); ?>><?php esc_html_e( 'Académique', 'aqa-for-wordpress' ); ?></option>
						<option value="media" <?php selected( $sourceType, 'media' ); ?>><?php esc_html_e( 'Média', 'aqa-for-wordpress' ); ?></option>
						<option value="rss" <?php selected( $sourceType, 'rss' ); ?>><?php esc_html_e( 'Flux RSS', 'aqa-for-wordpress' ); ?></option>
					</select>
					<button type="button" class="button-link aqa-remove-sub-row" title="<?php esc_attr_e( 'Supprimer', 'aqa-for-wordpress' ); ?>">
						<span class="dashicons dashicons-dismiss"></span>
					</button>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Renders the global author meta box.
	 *
	 * @param WP_Post $post Current post.
	 */
	public function render_author_box( WP_Post $post ): void {
		$author = get_post_meta( $post->ID, '_aqa_author', true );
		if ( ! is_array( $author ) ) {
			$author = array();
		}
		$type        = $author['type'] ?? get_option( 'aqa_default_author', array() )['type'] ?? 'Person';
		$name        = $author['name'] ?? get_option( 'aqa_default_author', array() )['name'] ?? '';
		$job_title   = $author['job_title'] ?? get_option( 'aqa_default_author', array() )['job_title'] ?? '';
		$same_as     = $author['same_as'] ?? get_option( 'aqa_default_author', array() )['same_as'] ?? '';
		$affiliation = $author['affiliation'] ?? get_option( 'aqa_default_author', array() )['affiliation'] ?? '';
		?>
		<div class="aqa-field-row">
			<div class="aqa-field-group aqa-field-quarter">
				<label><?php esc_html_e( 'Type', 'aqa-for-wordpress' ); ?></label>
				<select name="aqa_author[type]" class="widefat">
					<option value="Person" <?php selected( $type, 'Person' ); ?>><?php esc_html_e( 'Personne', 'aqa-for-wordpress' ); ?></option>
					<option value="Organization" <?php selected( $type, 'Organization' ); ?>><?php esc_html_e( 'Organisation', 'aqa-for-wordpress' ); ?></option>
				</select>
			</div>
			<div class="aqa-field-group aqa-field-quarter">
				<label><?php esc_html_e( 'Nom', 'aqa-for-wordpress' ); ?></label>
				<input type="text" name="aqa_author[name]" value="<?php echo esc_attr( $name ); ?>" class="widefat" />
			</div>
			<div class="aqa-field-group aqa-field-quarter">
				<label><?php esc_html_e( 'Titre / Poste', 'aqa-for-wordpress' ); ?></label>
				<input type="text" name="aqa_author[job_title]" value="<?php echo esc_attr( $job_title ); ?>" class="widefat" />
			</div>
			<div class="aqa-field-group aqa-field-quarter">
				<label><?php esc_html_e( 'Affiliation', 'aqa-for-wordpress' ); ?></label>
				<input type="text" name="aqa_author[affiliation]" value="<?php echo esc_attr( $affiliation ); ?>" class="widefat" />
			</div>
		</div>
		<div class="aqa-field-group">
			<label><?php esc_html_e( 'URL profil (sameAs)', 'aqa-for-wordpress' ); ?></label>
			<input type="url" name="aqa_author[same_as]" value="<?php echo esc_attr( $same_as ); ?>" class="widefat" />
		</div>
		<?php
	}

	/**
	 * Renders the validation results meta box.
	 *
	 * @param WP_Post $post Current post.
	 */
	public function render_validation_box( WP_Post $post ): void {
		$score  = get_post_meta( $post->ID, '_aqa_validation_score', true );
		$level  = get_post_meta( $post->ID, '_aqa_conformance_level', true );
		$errors = get_post_meta( $post->ID, '_aqa_validation_errors', true );

		if ( $score ) {
			$colors = array(
				'basic'    => '#3182CE',
				'standard' => '#D69E2E',
				'full'     => '#38A169',
			);
			$color = $colors[ $level ] ?? '#999';
			?>
			<div class="aqa-validation-result">
				<div class="aqa-score-display" style="text-align:center;margin:10px 0;">
					<span style="font-size:36px;font-weight:700;color:<?php echo esc_attr( $color ); ?>">
						<?php echo esc_html( $score ); ?>
					</span>
					<span style="font-size:18px;color:#666">/100</span>
				</div>
				<p style="text-align:center;">
					<?php
					printf(
						/* translators: %s: conformance level */
						esc_html__( 'Niveau : %s', 'aqa-for-wordpress' ),
						'<strong>' . esc_html( ucfirst( $level ) ) . '</strong>'
					);
					?>
				</p>
				<?php
				if ( is_array( $errors ) && ! empty( $errors ) ) {
					echo '<ul class="aqa-validation-errors">';
					foreach ( $errors as $error ) {
						echo '<li>' . esc_html( $error ) . '</li>';
					}
					echo '</ul>';
				}
				?>
			</div>
			<?php
		} else {
			echo '<p class="description">' . esc_html__( 'La validation sera effectuée à la sauvegarde.', 'aqa-for-wordpress' ) . '</p>';
		}
		?>
		<button type="button" class="button button-secondary widefat aqa-validate-btn" style="margin-top:10px;">
			<?php esc_html_e( 'Valider maintenant', 'aqa-for-wordpress' ); ?>
		</button>
		<?php
	}

	/**
	 * Saves all meta data on post save.
	 *
	 * @param int     $post_id Post ID.
	 * @param WP_Post $post    Post object.
	 */
	public function save_meta( int $post_id, WP_Post $post ): void {
		if ( ! isset( $_POST['aqa_meta_nonce'] ) || ! wp_verify_nonce( $_POST['aqa_meta_nonce'], 'aqa_save_meta' ) ) {
			return;
		}

		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}

		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		// Save questions.
		$raw_questions = isset( $_POST['aqa_questions'] ) ? $_POST['aqa_questions'] : array();
		$old_questions = get_post_meta( $post_id, '_aqa_questions', true );
		if ( ! is_array( $old_questions ) ) {
			$old_questions = array();
		}

		$questions = $this->sanitize_questions( $raw_questions, $old_questions );
		update_post_meta( $post_id, '_aqa_questions', $questions );

		// Save update frequency.
		$frequency = sanitize_text_field( $_POST['aqa_update_frequency'] ?? 'monthly' );
		$allowed   = array( 'weekly', 'monthly', 'quarterly', 'yearly' );
		if ( in_array( $frequency, $allowed, true ) ) {
			update_post_meta( $post_id, '_aqa_update_frequency', $frequency );
		}

		// Save sector classification.
		update_post_meta( $post_id, '_aqa_nace', sanitize_text_field( $_POST['aqa_nace'] ?? '' ) );
		update_post_meta( $post_id, '_aqa_naf', sanitize_text_field( $_POST['aqa_naf'] ?? '' ) );
		update_post_meta( $post_id, '_aqa_sic', sanitize_text_field( $_POST['aqa_sic'] ?? '' ) );
		update_post_meta( $post_id, '_aqa_sector_label', sanitize_text_field( $_POST['aqa_sector_label'] ?? '' ) );

		// Save monitoring sources.
		$raw_sources = isset( $_POST['aqa_monitoring_sources'] ) ? $_POST['aqa_monitoring_sources'] : array();
		$sources     = $this->sanitize_monitoring_sources( $raw_sources );
		update_post_meta( $post_id, '_aqa_monitoring_sources', $sources );

		// Save author.
		$raw_author = isset( $_POST['aqa_author'] ) ? $_POST['aqa_author'] : array();
		$author     = $this->sanitize_author( $raw_author );
		update_post_meta( $post_id, '_aqa_author', $author );

		// Save V1.1/V1.2 features.
		$raw_v11 = isset( $_POST['aqa_v11'] ) ? $_POST['aqa_v11'] : array();
		if ( is_array( $raw_v11 ) ) {
			$allowed_permissions = array( 'allow', 'disallow', 'allow-with-attribution' );
			$v11 = array(
				'spec_version'              => sanitize_text_field( $raw_v11['spec_version'] ?? '1.2' ),
				'rag_citation'              => in_array( $raw_v11['rag_citation'] ?? '', $allowed_permissions, true ) ? $raw_v11['rag_citation'] : 'allow',
				'model_training'            => in_array( $raw_v11['model_training'] ?? '', $allowed_permissions, true ) ? $raw_v11['model_training'] : 'disallow',
				'summarization'             => in_array( $raw_v11['summarization'] ?? '', $allowed_permissions, true ) ? $raw_v11['summarization'] : 'allow',
				'direct_quote'              => in_array( $raw_v11['direct_quote'] ?? '', $allowed_permissions, true ) ? $raw_v11['direct_quote'] : 'allow-with-attribution',
				'commercial_use'            => in_array( $raw_v11['commercial_use'] ?? '', $allowed_permissions, true ) ? $raw_v11['commercial_use'] : 'allow',
				'content_expiry'            => sanitize_text_field( $raw_v11['content_expiry'] ?? '' ),
				'unanswered_query_endpoint' => esc_url_raw( $raw_v11['unanswered_query_endpoint'] ?? '' ),
				'update_feed_url'           => esc_url_raw( $raw_v11['update_feed_url'] ?? '' ),
				'pingback_endpoints'        => sanitize_textarea_field( $raw_v11['pingback_endpoints'] ?? '' ),
			);
			update_post_meta( $post_id, '_aqa_v11', $v11 );
		}

		// Run validation.
		$validator = aqa_plugin()->get( 'validator' );
		$result    = $validator->validate( $post_id );
		update_post_meta( $post_id, '_aqa_validation_score', $result['score'] );
		update_post_meta( $post_id, '_aqa_conformance_level', $result['level'] );
		update_post_meta( $post_id, '_aqa_validation_errors', $result['errors'] );
		update_post_meta( $post_id, '_aqa_has_shield', ! empty( $result['has_shield'] ) ? '1' : '' );

		// Clear JSON-LD cache.
		delete_transient( 'aqa_jsonld_' . $post_id );
	}

	/**
	 * Sanitizes question data and handles auto-versioning and changelog generation.
	 *
	 * @param array $raw_questions Submitted question data.
	 * @param array $old_questions Previously saved question data.
	 * @return array Sanitized questions.
	 */
	private function sanitize_questions( array $raw_questions, array $old_questions ): array {
		$questions = array();
		$index     = 0;

		foreach ( $raw_questions as $raw ) {
			$name   = sanitize_text_field( $raw['name'] ?? '' );
			$answer = wp_kses_post( $raw['answer'] ?? '' );

			if ( empty( $name ) ) {
				continue;
			}

			$date_created  = sanitize_text_field( $raw['date_created'] ?? wp_date( 'Y-m-d' ) );
			$old           = $old_questions[ $index ] ?? null;
			$old_answer    = $old['answer'] ?? '';
			$old_version   = $old['version'] ?? '0.0';
			$is_major      = ! empty( $raw['is_major_change'] );

			// Auto-update dateModified if answer changed.
			$answer_changed = ( $answer !== $old_answer );
			$date_modified  = $answer_changed ? wp_date( 'Y-m-d' ) : sanitize_text_field( $raw['date_modified'] ?? wp_date( 'Y-m-d' ) );

			// Auto-increment version.
			if ( $answer_changed ) {
				$version = $this->increment_version( $old_version, $is_major );
			} else {
				$version = sanitize_text_field( $raw['version'] ?? $old_version );
			}

			// Sanitize citations.
			$citations = array();
			if ( ! empty( $raw['citations'] ) && is_array( $raw['citations'] ) ) {
				foreach ( $raw['citations'] as $cit ) {
					$cit_name = sanitize_text_field( $cit['name'] ?? '' );
					$cit_url  = esc_url_raw( $cit['url'] ?? '' );
					if ( $cit_name || $cit_url ) {
						$citations[] = array(
							'name'           => $cit_name,
							'url'            => $cit_url,
							'date_published' => sanitize_text_field( $cit['date_published'] ?? '' ),
							'abstract'       => sanitize_textarea_field( $cit['abstract'] ?? '' ),
						);
					}
				}
			}

			// Handle changelog — keep existing + auto-add if answer changed.
			$changelog = array();
			if ( ! empty( $raw['changelog'] ) && is_array( $raw['changelog'] ) ) {
				foreach ( $raw['changelog'] as $cl ) {
					$changelog[] = array(
						'change_date'         => sanitize_text_field( $cl['change_date'] ?? wp_date( 'Y-m-d' ) ),
						'change_description'  => sanitize_text_field( $cl['change_description'] ?? '' ),
						'change_source_url'   => esc_url_raw( $cl['change_source_url'] ?? '' ),
						'change_version_note' => sanitize_text_field( $cl['change_version_note'] ?? '' ),
					);
				}
			}

			// Auto-generate changelog entry if answer changed.
			if ( $answer_changed && $old ) {
				$auto_entry = array(
					'change_date'         => wp_date( 'Y-m-d' ),
					'change_description'  => __( 'Mise à jour de la réponse', 'aqa-for-wordpress' ),
					'change_source_url'   => '',
					'change_version_note' => $version,
				);
				$changelog[] = $auto_entry;
			}

			$questions[] = array(
				'name'               => $name,
				'answer'             => $answer,
				'date_created'       => $date_created,
				'date_modified'      => $date_modified,
				'version'            => $version,
				'is_major_change'    => '',
				'citations'          => $citations,
				'changelog'          => $changelog,
				'author_type'        => sanitize_text_field( $raw['author_type'] ?? 'Person' ),
				'author_name'        => sanitize_text_field( $raw['author_name'] ?? '' ),
				'author_job'         => sanitize_text_field( $raw['author_job'] ?? '' ),
				'author_sameas'      => esc_url_raw( $raw['author_sameas'] ?? '' ),
				'author_affiliation'  => sanitize_text_field( $raw['author_affiliation'] ?? '' ),
				'rag_summary'         => sanitize_textarea_field( mb_substr( $raw['rag_summary'] ?? '', 0, 300 ) ),
				'verification_status' => in_array( $raw['verification_status'] ?? '', array( 'verified', 'outdated', 'under-review' ), true ) ? $raw['verification_status'] : '',
				'valid_through'       => sanitize_text_field( $raw['valid_through'] ?? '' ),
			);

			$index++;
		}

		return $questions;
	}

	/**
	 * Increments a semantic version string.
	 *
	 * @param string $version Current version.
	 * @param bool   $major   Whether this is a major change.
	 * @return string New version.
	 */
	private function increment_version( string $version, bool $major ): string {
		$parts     = explode( '.', $version );
		$major_num = (int) ( $parts[0] ?? 1 );
		$minor_num = (int) ( $parts[1] ?? 0 );

		if ( $major ) {
			$major_num++;
			$minor_num = 0;
		} else {
			$minor_num++;
		}

		return $major_num . '.' . $minor_num;
	}

	/**
	 * Sanitizes monitoring sources data.
	 *
	 * @param array $raw_sources Raw source data.
	 * @return array Sanitized sources.
	 */
	private function sanitize_monitoring_sources( array $raw_sources ): array {
		$sources = array();
		foreach ( $raw_sources as $src ) {
			$name = sanitize_text_field( $src['name'] ?? '' );
			$url  = esc_url_raw( $src['url'] ?? '' );
			if ( $name || $url ) {
				$sources[] = array(
					'name'        => $name,
					'url'         => $url,
					'source_type' => sanitize_text_field( $src['source_type'] ?? 'official' ),
				);
			}
		}
		return $sources;
	}

	/**
	 * Sanitizes author data.
	 *
	 * @param array $raw_author Raw author data.
	 * @return array Sanitized author.
	 */
	private function sanitize_author( array $raw_author ): array {
		return array(
			'type'        => sanitize_text_field( $raw_author['type'] ?? 'Person' ),
			'name'        => sanitize_text_field( $raw_author['name'] ?? '' ),
			'job_title'   => sanitize_text_field( $raw_author['job_title'] ?? '' ),
			'same_as'     => esc_url_raw( $raw_author['same_as'] ?? '' ),
			'affiliation' => sanitize_text_field( $raw_author['affiliation'] ?? '' ),
		);
	}
}
