<?php
/**
 * AQA Hub integration.
 *
 * Sends ping notifications to the AQA Hub when AQA FAQ content
 * is published or updated. Also generates the well-known update feed.
 *
 * @see https://aqa-spec.org/hub/
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AQA_Hub {

	private const HUB_PING_URL = 'https://aqa-spec.org/hub/api/v1/ping';
	private const WELL_KNOWN_PATH = 'aqa-updates.json';

	public function __construct() {
		add_action( 'save_post_aqa_faq', array( $this, 'on_save' ), 20, 2 );
		add_action( 'init', array( $this, 'register_rewrite' ) );
		add_action( 'template_redirect', array( $this, 'serve_update_feed' ) );
	}

	/**
	 * Sends a ping to the AQA Hub when a post is saved/published.
	 *
	 * @param int     $post_id Post ID.
	 * @param WP_Post $post    Post object.
	 */
	public function on_save( int $post_id, WP_Post $post ): void {
		if ( 'publish' !== $post->post_status ) {
			return;
		}

		if ( '1' !== get_option( 'aqa_hub_enabled', '1' ) ) {
			return;
		}

		$questions = get_post_meta( $post_id, '_aqa_questions', true );
		if ( ! is_array( $questions ) || empty( $questions ) ) {
			return;
		}

		// Record update for the well-known feed.
		$this->record_update( $post_id, $post, $questions );

		// Send async ping to AQA Hub.
		$this->send_ping( $post_id, $post, $questions );
	}

	/**
	 * Sends a ping notification to the AQA Hub.
	 *
	 * @param int     $post_id   Post ID.
	 * @param WP_Post $post      Post object.
	 * @param array   $questions Questions data.
	 */
	private function send_ping( int $post_id, WP_Post $post, array $questions ): void {
		$org = get_option( 'aqa_default_organization', array() );

		foreach ( $questions as $q ) {
			$payload = array(
				'pageUrl'       => get_permalink( $post_id ),
				'questionName'  => $q['name'],
				'newVersion'    => $q['version'] ?? '1.0',
				'updateDate'    => wp_date( 'c' ),
				'publisher'     => $org['name'] ?? get_bloginfo( 'name' ),
				'language'      => substr( get_locale(), 0, 2 ),
			);

			$nace = get_post_meta( $post_id, '_aqa_nace', true );
			if ( $nace ) {
				$payload['sector'] = $nace;
			}

			wp_remote_post(
				self::HUB_PING_URL,
				array(
					'body'      => wp_json_encode( $payload ),
					'headers'   => array( 'Content-Type' => 'application/json' ),
					'timeout'   => 5,
					'blocking'  => false,
					'sslverify' => true,
				)
			);
		}
	}

	/**
	 * Records an update entry for the well-known feed.
	 *
	 * @param int     $post_id   Post ID.
	 * @param WP_Post $post      Post object.
	 * @param array   $questions Questions data.
	 */
	private function record_update( int $post_id, WP_Post $post, array $questions ): void {
		$updates = get_option( 'aqa_hub_updates', array() );
		if ( ! is_array( $updates ) ) {
			$updates = array();
		}

		$now = wp_date( 'c' );

		foreach ( $questions as $q ) {
			$updates[] = array(
				'pageUrl'          => get_permalink( $post_id ),
				'questionName'     => $q['name'],
				'newVersion'       => $q['version'] ?? '1.0',
				'updateDate'       => $now,
				'changeDescription' => __( 'Contenu mis à jour', 'aqa-for-wordpress' ),
				'isNewQuestion'    => false,
			);
		}

		// Keep only last 30 days.
		$cutoff = strtotime( '-30 days' );
		$updates = array_filter( $updates, function ( $u ) use ( $cutoff ) {
			return strtotime( $u['updateDate'] ) >= $cutoff;
		} );

		// Keep max 500 entries.
		$updates = array_slice( array_values( $updates ), -500 );

		update_option( 'aqa_hub_updates', $updates, false );
	}

	/**
	 * Registers the well-known rewrite rule.
	 */
	public function register_rewrite(): void {
		add_rewrite_rule(
			'^\.well-known/aqa-updates\.json$',
			'index.php?aqa_update_feed=1',
			'top'
		);
		add_filter( 'query_vars', function ( $vars ) {
			$vars[] = 'aqa_update_feed';
			return $vars;
		} );
	}

	/**
	 * Serves the well-known AQA update feed.
	 */
	public function serve_update_feed(): void {
		if ( ! get_query_var( 'aqa_update_feed' ) ) {
			return;
		}

		$updates = get_option( 'aqa_hub_updates', array() );
		if ( ! is_array( $updates ) ) {
			$updates = array();
		}

		$org = get_option( 'aqa_default_organization', array() );

		$feed = array(
			'version'     => '1.2',
			'publisher'   => $org['name'] ?? get_bloginfo( 'name' ),
			'lastUpdated' => ! empty( $updates ) ? end( $updates )['updateDate'] : wp_date( 'c' ),
			'updates'     => array_values( $updates ),
		);

		header( 'Content-Type: application/json; charset=utf-8' );
		header( 'Cache-Control: public, max-age=3600' );
		echo wp_json_encode( $feed, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT );
		exit;
	}
}
