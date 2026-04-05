<?php
/**
 * Admin settings page with tabbed interface.
 *
 * Tabs: General, Sector, Monitoring Sources, Advanced.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AQA_Settings {

	public function __construct() {
		add_action( 'admin_menu', array( $this, 'add_menu_page' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
	}

	/**
	 * Adds the settings page under the AQA FAQ menu.
	 */
	public function add_menu_page(): void {
		add_submenu_page(
			'edit.php?post_type=aqa_faq',
			__( 'Réglages AQA', 'aqa-for-wordpress' ),
			__( 'Réglages', 'aqa-for-wordpress' ),
			'manage_options',
			'aqa-settings',
			array( $this, 'render_page' )
		);
	}

	/**
	 * Registers all settings.
	 */
	public function register_settings(): void {
		// General tab.
		register_setting( 'aqa_general', 'aqa_default_organization', array(
			'type'              => 'array',
			'sanitize_callback' => array( $this, 'sanitize_organization' ),
		) );
		register_setting( 'aqa_general', 'aqa_default_author', array(
			'type'              => 'array',
			'sanitize_callback' => array( $this, 'sanitize_author' ),
		) );
		register_setting( 'aqa_general', 'aqa_default_update_frequency', array(
			'type'              => 'string',
			'sanitize_callback' => 'sanitize_text_field',
		) );
		register_setting( 'aqa_general', 'aqa_enable_html_meta', array(
			'type'              => 'string',
			'sanitize_callback' => 'sanitize_text_field',
		) );
		register_setting( 'aqa_general', 'aqa_enable_jsonld', array(
			'type'              => 'string',
			'sanitize_callback' => 'sanitize_text_field',
		) );
		register_setting( 'aqa_general', 'aqa_badge_enabled', array(
			'type'              => 'string',
			'sanitize_callback' => 'sanitize_text_field',
		) );
		register_setting( 'aqa_general', 'aqa_badge_position', array(
			'type'              => 'string',
			'sanitize_callback' => 'sanitize_text_field',
		) );
		register_setting( 'aqa_general', 'aqa_badge_link_url', array(
			'type'              => 'string',
			'sanitize_callback' => 'esc_url_raw',
		) );

		// Sector tab.
		register_setting( 'aqa_sector', 'aqa_default_nace', array(
			'type'              => 'string',
			'sanitize_callback' => 'sanitize_text_field',
		) );
		register_setting( 'aqa_sector', 'aqa_default_naf', array(
			'type'              => 'string',
			'sanitize_callback' => 'sanitize_text_field',
		) );
		register_setting( 'aqa_sector', 'aqa_default_sic', array(
			'type'              => 'string',
			'sanitize_callback' => 'sanitize_text_field',
		) );
		register_setting( 'aqa_sector', 'aqa_default_sector_label', array(
			'type'              => 'string',
			'sanitize_callback' => 'sanitize_text_field',
		) );

		// Monitoring tab.
		register_setting( 'aqa_monitoring', 'aqa_default_monitoring_sources', array(
			'type'              => 'array',
			'sanitize_callback' => array( $this, 'sanitize_monitoring_sources' ),
		) );

		// Advanced tab.
		register_setting( 'aqa_advanced', 'aqa_context_url', array(
			'type'              => 'string',
			'sanitize_callback' => 'esc_url_raw',
		) );
		register_setting( 'aqa_advanced', 'aqa_disable_yoast_faq', array(
			'type'              => 'string',
			'sanitize_callback' => 'sanitize_text_field',
		) );
		register_setting( 'aqa_advanced', 'aqa_disable_rankmath_faq', array(
			'type'              => 'string',
			'sanitize_callback' => 'sanitize_text_field',
		) );
		register_setting( 'aqa_advanced', 'aqa_disable_aioseo_faq', array(
			'type'              => 'string',
			'sanitize_callback' => 'sanitize_text_field',
		) );
		register_setting( 'aqa_advanced', 'aqa_hub_enabled', array(
			'type'              => 'string',
			'sanitize_callback' => 'sanitize_text_field',
		) );
	}

	/**
	 * Renders the settings page.
	 */
	public function render_page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$active_tab = sanitize_text_field( $_GET['tab'] ?? 'general' );
		$tabs       = array(
			'general'    => __( 'Général', 'aqa-for-wordpress' ),
			'sector'     => __( 'Secteur', 'aqa-for-wordpress' ),
			'monitoring' => __( 'Sources de veille', 'aqa-for-wordpress' ),
			'advanced'   => __( 'Avancé', 'aqa-for-wordpress' ),
		);
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Réglages AQA', 'aqa-for-wordpress' ); ?></h1>

			<nav class="nav-tab-wrapper">
				<?php foreach ( $tabs as $slug => $label ) : ?>
					<a href="<?php echo esc_url( add_query_arg( 'tab', $slug ) ); ?>"
					   class="nav-tab <?php echo $active_tab === $slug ? 'nav-tab-active' : ''; ?>">
						<?php echo esc_html( $label ); ?>
					</a>
				<?php endforeach; ?>
			</nav>

			<form method="post" action="options.php">
				<?php
				switch ( $active_tab ) {
					case 'sector':
						settings_fields( 'aqa_sector' );
						$this->render_sector_tab();
						break;
					case 'monitoring':
						settings_fields( 'aqa_monitoring' );
						$this->render_monitoring_tab();
						break;
					case 'advanced':
						settings_fields( 'aqa_advanced' );
						$this->render_advanced_tab();
						break;
					default:
						settings_fields( 'aqa_general' );
						$this->render_general_tab();
						break;
				}
				submit_button();
				?>
			</form>
		</div>
		<?php
	}

	/**
	 * Renders the General settings tab.
	 */
	private function render_general_tab(): void {
		$org       = get_option( 'aqa_default_organization', array() );
		$author    = get_option( 'aqa_default_author', array() );
		$frequency = get_option( 'aqa_default_update_frequency', 'monthly' );
		$html_meta = get_option( 'aqa_enable_html_meta', '1' );
		$jsonld    = get_option( 'aqa_enable_jsonld', '1' );
		$badge     = get_option( 'aqa_badge_enabled', '1' );
		$badge_pos = get_option( 'aqa_badge_position', 'after' );
		$badge_url = get_option( 'aqa_badge_link_url', '' );

		if ( ! is_array( $org ) ) {
			$org = array();
		}
		if ( ! is_array( $author ) ) {
			$author = array();
		}
		?>
		<table class="form-table">
			<tr>
				<th colspan="2"><h2><?php esc_html_e( 'Organisation par défaut', 'aqa-for-wordpress' ); ?></h2></th>
			</tr>
			<tr>
				<th><label for="org_name"><?php esc_html_e( 'Nom', 'aqa-for-wordpress' ); ?></label></th>
				<td><input type="text" id="org_name" name="aqa_default_organization[name]"
						   value="<?php echo esc_attr( $org['name'] ?? '' ); ?>" class="regular-text" /></td>
			</tr>
			<tr>
				<th><label for="org_url"><?php esc_html_e( 'URL', 'aqa-for-wordpress' ); ?></label></th>
				<td><input type="url" id="org_url" name="aqa_default_organization[url]"
						   value="<?php echo esc_attr( $org['url'] ?? '' ); ?>" class="regular-text" /></td>
			</tr>
			<tr>
				<th><label for="org_type"><?php esc_html_e( 'Type', 'aqa-for-wordpress' ); ?></label></th>
				<td>
					<select id="org_type" name="aqa_default_organization[type]">
						<option value="Organization" <?php selected( $org['type'] ?? '', 'Organization' ); ?>><?php esc_html_e( 'Organisation', 'aqa-for-wordpress' ); ?></option>
						<option value="Corporation" <?php selected( $org['type'] ?? '', 'Corporation' ); ?>><?php esc_html_e( 'Entreprise', 'aqa-for-wordpress' ); ?></option>
						<option value="GovernmentOrganization" <?php selected( $org['type'] ?? '', 'GovernmentOrganization' ); ?>><?php esc_html_e( 'Organisation gouvernementale', 'aqa-for-wordpress' ); ?></option>
						<option value="EducationalOrganization" <?php selected( $org['type'] ?? '', 'EducationalOrganization' ); ?>><?php esc_html_e( 'Organisation éducative', 'aqa-for-wordpress' ); ?></option>
					</select>
				</td>
			</tr>

			<tr>
				<th colspan="2"><h2><?php esc_html_e( 'Auteur par défaut', 'aqa-for-wordpress' ); ?></h2></th>
			</tr>
			<tr>
				<th><label for="author_name"><?php esc_html_e( 'Nom', 'aqa-for-wordpress' ); ?></label></th>
				<td><input type="text" id="author_name" name="aqa_default_author[name]"
						   value="<?php echo esc_attr( $author['name'] ?? '' ); ?>" class="regular-text" /></td>
			</tr>
			<tr>
				<th><label for="author_type"><?php esc_html_e( 'Type', 'aqa-for-wordpress' ); ?></label></th>
				<td>
					<select id="author_type" name="aqa_default_author[type]">
						<option value="Person" <?php selected( $author['type'] ?? '', 'Person' ); ?>><?php esc_html_e( 'Personne', 'aqa-for-wordpress' ); ?></option>
						<option value="Organization" <?php selected( $author['type'] ?? '', 'Organization' ); ?>><?php esc_html_e( 'Organisation', 'aqa-for-wordpress' ); ?></option>
					</select>
				</td>
			</tr>
			<tr>
				<th><label for="author_job_title"><?php esc_html_e( 'Titre / Poste', 'aqa-for-wordpress' ); ?></label></th>
				<td><input type="text" id="author_job_title" name="aqa_default_author[job_title]"
						   value="<?php echo esc_attr( $author['job_title'] ?? '' ); ?>" class="regular-text" /></td>
			</tr>
			<tr>
				<th><label for="author_same_as"><?php esc_html_e( 'URL profil (sameAs)', 'aqa-for-wordpress' ); ?></label></th>
				<td><input type="url" id="author_same_as" name="aqa_default_author[same_as]"
						   value="<?php echo esc_attr( $author['same_as'] ?? '' ); ?>" class="regular-text" /></td>
			</tr>
			<tr>
				<th><label for="author_affiliation"><?php esc_html_e( 'Affiliation', 'aqa-for-wordpress' ); ?></label></th>
				<td><input type="text" id="author_affiliation" name="aqa_default_author[affiliation]"
						   value="<?php echo esc_attr( $author['affiliation'] ?? '' ); ?>" class="regular-text" /></td>
			</tr>

			<tr>
				<th colspan="2"><h2><?php esc_html_e( 'Options générales', 'aqa-for-wordpress' ); ?></h2></th>
			</tr>
			<tr>
				<th><label for="aqa_frequency"><?php esc_html_e( 'Fréquence de MAJ par défaut', 'aqa-for-wordpress' ); ?></label></th>
				<td>
					<select id="aqa_frequency" name="aqa_default_update_frequency">
						<option value="weekly" <?php selected( $frequency, 'weekly' ); ?>><?php esc_html_e( 'Hebdomadaire', 'aqa-for-wordpress' ); ?></option>
						<option value="monthly" <?php selected( $frequency, 'monthly' ); ?>><?php esc_html_e( 'Mensuelle', 'aqa-for-wordpress' ); ?></option>
						<option value="quarterly" <?php selected( $frequency, 'quarterly' ); ?>><?php esc_html_e( 'Trimestrielle', 'aqa-for-wordpress' ); ?></option>
						<option value="yearly" <?php selected( $frequency, 'yearly' ); ?>><?php esc_html_e( 'Annuelle', 'aqa-for-wordpress' ); ?></option>
					</select>
				</td>
			</tr>
			<tr>
				<th><?php esc_html_e( 'Rendu HTML métadonnées', 'aqa-for-wordpress' ); ?></th>
				<td>
					<label>
						<input type="checkbox" name="aqa_enable_html_meta" value="1" <?php checked( $html_meta, '1' ); ?> />
						<?php esc_html_e( 'Afficher les métadonnées AQA en HTML visible sous chaque réponse', 'aqa-for-wordpress' ); ?>
					</label>
				</td>
			</tr>
			<tr>
				<th><?php esc_html_e( 'JSON-LD automatique', 'aqa-for-wordpress' ); ?></th>
				<td>
					<label>
						<input type="checkbox" name="aqa_enable_jsonld" value="1" <?php checked( $jsonld, '1' ); ?> />
						<?php esc_html_e( 'Injecter automatiquement le JSON-LD AQA dans le <head>', 'aqa-for-wordpress' ); ?>
					</label>
				</td>
			</tr>
			<tr>
				<th><?php esc_html_e( 'Badge AQA', 'aqa-for-wordpress' ); ?></th>
				<td>
					<label>
						<input type="checkbox" name="aqa_badge_enabled" value="1" <?php checked( $badge, '1' ); ?> />
						<?php esc_html_e( 'Afficher le badge de conformité AQA', 'aqa-for-wordpress' ); ?>
					</label>
				</td>
			</tr>
			<tr>
				<th><label for="aqa_badge_position"><?php esc_html_e( 'Position du badge', 'aqa-for-wordpress' ); ?></label></th>
				<td>
					<select id="aqa_badge_position" name="aqa_badge_position">
						<option value="before" <?php selected( $badge_pos, 'before' ); ?>><?php esc_html_e( 'Avant la FAQ', 'aqa-for-wordpress' ); ?></option>
						<option value="after" <?php selected( $badge_pos, 'after' ); ?>><?php esc_html_e( 'Après la FAQ', 'aqa-for-wordpress' ); ?></option>
						<option value="floating" <?php selected( $badge_pos, 'floating' ); ?>><?php esc_html_e( 'Flottant', 'aqa-for-wordpress' ); ?></option>
					</select>
				</td>
			</tr>
			<tr>
				<th><label for="aqa_badge_link"><?php esc_html_e( 'Lien du badge', 'aqa-for-wordpress' ); ?></label></th>
				<td>
					<input type="url" id="aqa_badge_link" name="aqa_badge_link_url"
						   value="<?php echo esc_attr( $badge_url ); ?>" class="regular-text"
						   placeholder="https://github.com/sarsator/aqa-specification" />
				</td>
			</tr>
		</table>
		<?php
	}

	/**
	 * Renders the Sector settings tab.
	 */
	private function render_sector_tab(): void {
		$nace  = get_option( 'aqa_default_nace', '' );
		$naf   = get_option( 'aqa_default_naf', '' );
		$sic   = get_option( 'aqa_default_sic', '' );
		$label = get_option( 'aqa_default_sector_label', '' );
		?>
		<table class="form-table">
			<tr>
				<th><label for="aqa_nace"><?php esc_html_e( 'Code NACE par défaut', 'aqa-for-wordpress' ); ?></label></th>
				<td><input type="text" id="aqa_nace" name="aqa_default_nace"
						   value="<?php echo esc_attr( $nace ); ?>" class="regular-text" placeholder="69.10" /></td>
			</tr>
			<tr>
				<th><label for="aqa_naf"><?php esc_html_e( 'Code NAF par défaut', 'aqa-for-wordpress' ); ?></label></th>
				<td><input type="text" id="aqa_naf" name="aqa_default_naf"
						   value="<?php echo esc_attr( $naf ); ?>" class="regular-text" placeholder="69.10Z" /></td>
			</tr>
			<tr>
				<th><label for="aqa_sic"><?php esc_html_e( 'Code SIC par défaut', 'aqa-for-wordpress' ); ?></label></th>
				<td><input type="text" id="aqa_sic" name="aqa_default_sic"
						   value="<?php echo esc_attr( $sic ); ?>" class="regular-text" placeholder="7211" /></td>
			</tr>
			<tr>
				<th><label for="aqa_label"><?php esc_html_e( 'Libellé du secteur', 'aqa-for-wordpress' ); ?></label></th>
				<td><input type="text" id="aqa_label" name="aqa_default_sector_label"
						   value="<?php echo esc_attr( $label ); ?>" class="regular-text" /></td>
			</tr>
		</table>
		<?php
	}

	/**
	 * Renders the Monitoring Sources settings tab.
	 */
	private function render_monitoring_tab(): void {
		$sources = get_option( 'aqa_default_monitoring_sources', array() );
		if ( ! is_array( $sources ) ) {
			$sources = array();
		}
		?>
		<h2><?php esc_html_e( 'Sources de veille par défaut', 'aqa-for-wordpress' ); ?></h2>
		<p class="description"><?php esc_html_e( 'Ces sources seront injectées dans tous les blocs AQA sauf override au niveau du post.', 'aqa-for-wordpress' ); ?></p>

		<div id="aqa-default-monitoring" class="aqa-repeater">
			<?php foreach ( $sources as $i => $source ) : ?>
				<div class="aqa-monitoring-row aqa-sub-row">
					<div class="aqa-field-row">
						<div class="aqa-field-group aqa-field-third">
							<label><?php esc_html_e( 'Nom', 'aqa-for-wordpress' ); ?></label>
							<input type="text" name="aqa_default_monitoring_sources[<?php echo (int) $i; ?>][name]"
								   value="<?php echo esc_attr( $source['name'] ?? '' ); ?>" class="widefat" />
						</div>
						<div class="aqa-field-group aqa-field-third">
							<label><?php esc_html_e( 'URL', 'aqa-for-wordpress' ); ?></label>
							<input type="url" name="aqa_default_monitoring_sources[<?php echo (int) $i; ?>][url]"
								   value="<?php echo esc_attr( $source['url'] ?? '' ); ?>" class="widefat" />
						</div>
						<div class="aqa-field-group aqa-field-third">
							<label><?php esc_html_e( 'Type', 'aqa-for-wordpress' ); ?></label>
							<select name="aqa_default_monitoring_sources[<?php echo (int) $i; ?>][source_type]" class="widefat">
								<option value="official" <?php selected( $source['source_type'] ?? '', 'official' ); ?>><?php esc_html_e( 'Officielle', 'aqa-for-wordpress' ); ?></option>
								<option value="legal" <?php selected( $source['source_type'] ?? '', 'legal' ); ?>><?php esc_html_e( 'Légale', 'aqa-for-wordpress' ); ?></option>
								<option value="professional" <?php selected( $source['source_type'] ?? '', 'professional' ); ?>><?php esc_html_e( 'Professionnelle', 'aqa-for-wordpress' ); ?></option>
								<option value="academic" <?php selected( $source['source_type'] ?? '', 'academic' ); ?>><?php esc_html_e( 'Académique', 'aqa-for-wordpress' ); ?></option>
								<option value="media" <?php selected( $source['source_type'] ?? '', 'media' ); ?>><?php esc_html_e( 'Média', 'aqa-for-wordpress' ); ?></option>
							</select>
							<button type="button" class="button-link aqa-remove-sub-row">
								<span class="dashicons dashicons-dismiss"></span>
							</button>
						</div>
					</div>
				</div>
			<?php endforeach; ?>
		</div>
		<button type="button" class="button aqa-add-default-monitoring">
			<?php esc_html_e( 'Ajouter une source', 'aqa-for-wordpress' ); ?>
		</button>
		<?php
	}

	/**
	 * Renders the Advanced settings tab.
	 */
	private function render_advanced_tab(): void {
		$context_url     = get_option( 'aqa_context_url', 'https://aqa-spec.org/ns/context.jsonld' );
		$disable_yoast   = get_option( 'aqa_disable_yoast_faq', '' );
		$disable_rankmath = get_option( 'aqa_disable_rankmath_faq', '' );
		$disable_aioseo  = get_option( 'aqa_disable_aioseo_faq', '' );
		?>
		<table class="form-table">
			<tr>
				<th><label for="aqa_context_url"><?php esc_html_e( 'URL du contexte JSON-LD', 'aqa-for-wordpress' ); ?></label></th>
				<td><input type="url" id="aqa_context_url" name="aqa_context_url"
						   value="<?php echo esc_attr( $context_url ); ?>" class="large-text" /></td>
			</tr>
			<tr>
				<th colspan="2"><h2><?php esc_html_e( 'Compatibilité SEO', 'aqa-for-wordpress' ); ?></h2></th>
			</tr>
			<tr>
				<th><?php esc_html_e( 'Yoast SEO', 'aqa-for-wordpress' ); ?></th>
				<td>
					<label>
						<input type="checkbox" name="aqa_disable_yoast_faq" value="1" <?php checked( $disable_yoast, '1' ); ?> />
						<?php esc_html_e( 'Désactiver le schema FAQPage de Yoast sur les pages AQA FAQ', 'aqa-for-wordpress' ); ?>
					</label>
				</td>
			</tr>
			<tr>
				<th><?php esc_html_e( 'Rank Math', 'aqa-for-wordpress' ); ?></th>
				<td>
					<label>
						<input type="checkbox" name="aqa_disable_rankmath_faq" value="1" <?php checked( $disable_rankmath, '1' ); ?> />
						<?php esc_html_e( 'Désactiver le schema FAQPage de Rank Math sur les pages AQA FAQ', 'aqa-for-wordpress' ); ?>
					</label>
				</td>
			</tr>
			<tr>
				<th><?php esc_html_e( 'All in One SEO', 'aqa-for-wordpress' ); ?></th>
				<td>
					<label>
						<input type="checkbox" name="aqa_disable_aioseo_faq" value="1" <?php checked( $disable_aioseo, '1' ); ?> />
						<?php esc_html_e( 'Désactiver le schema FAQPage de AIOSEO sur les pages AQA FAQ', 'aqa-for-wordpress' ); ?>
					</label>
				</td>
			</tr>
			<tr>
				<th><?php esc_html_e( 'Cache JSON-LD', 'aqa-for-wordpress' ); ?></th>
				<td>
					<a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=aqa_purge_cache' ), 'aqa_purge_cache' ) ); ?>" class="button">
						<?php esc_html_e( 'Purger le cache JSON-LD', 'aqa-for-wordpress' ); ?>
					</a>
				</td>
			</tr>
			<tr>
				<th><?php esc_html_e( 'Export global', 'aqa-for-wordpress' ); ?></th>
				<td>
					<a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=aqa_export_all' ), 'aqa_export_all' ) ); ?>" class="button">
						<?php esc_html_e( 'Exporter tous les blocs AQA en JSON-LD', 'aqa-for-wordpress' ); ?>
					</a>
				</td>
			</tr>
			<tr>
				<th colspan="2"><h2><?php esc_html_e( 'AQA Hub', 'aqa-for-wordpress' ); ?></h2></th>
			</tr>
			<tr>
				<th><?php esc_html_e( 'Notifications Hub', 'aqa-for-wordpress' ); ?></th>
				<td>
					<label>
						<input type="checkbox" name="aqa_hub_enabled" value="1" <?php checked( get_option( 'aqa_hub_enabled', '1' ), '1' ); ?> />
						<?php esc_html_e( 'Envoyer une notification au AQA Hub à chaque publication ou mise à jour', 'aqa-for-wordpress' ); ?>
					</label>
					<p class="description"><?php esc_html_e( 'Le AQA Hub (aqa-spec.org/hub/) agrège les mises à jour AQA pour les systèmes IA.', 'aqa-for-wordpress' ); ?></p>
				</td>
			</tr>
			<tr>
				<th><?php esc_html_e( 'Flux de mises à jour', 'aqa-for-wordpress' ); ?></th>
				<td>
					<code><?php echo esc_url( home_url( '/.well-known/aqa-updates.json' ) ); ?></code>
					<p class="description"><?php esc_html_e( 'Généré automatiquement avec les mises à jour des 30 derniers jours.', 'aqa-for-wordpress' ); ?></p>
				</td>
			</tr>
		</table>
		<?php
	}

	/**
	 * Sanitizes organization data.
	 *
	 * @param mixed $input Raw input.
	 * @return array Sanitized data.
	 */
	public function sanitize_organization( mixed $input ): array {
		if ( ! is_array( $input ) ) {
			return array();
		}
		return array(
			'name' => sanitize_text_field( $input['name'] ?? '' ),
			'url'  => esc_url_raw( $input['url'] ?? '' ),
			'type' => sanitize_text_field( $input['type'] ?? 'Organization' ),
		);
	}

	/**
	 * Sanitizes author data.
	 *
	 * @param mixed $input Raw input.
	 * @return array Sanitized data.
	 */
	public function sanitize_author( mixed $input ): array {
		if ( ! is_array( $input ) ) {
			return array();
		}
		return array(
			'type'        => sanitize_text_field( $input['type'] ?? 'Person' ),
			'name'        => sanitize_text_field( $input['name'] ?? '' ),
			'job_title'   => sanitize_text_field( $input['job_title'] ?? '' ),
			'same_as'     => esc_url_raw( $input['same_as'] ?? '' ),
			'affiliation' => sanitize_text_field( $input['affiliation'] ?? '' ),
		);
	}

	/**
	 * Sanitizes monitoring sources data.
	 *
	 * @param mixed $input Raw input.
	 * @return array Sanitized data.
	 */
	public function sanitize_monitoring_sources( mixed $input ): array {
		if ( ! is_array( $input ) ) {
			return array();
		}
		$sources = array();
		foreach ( $input as $src ) {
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
}
