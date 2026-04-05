<?php
/**
 * AQA for WordPress uninstall.
 *
 * Removes all plugin data when the plugin is deleted.
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

// Delete all AQA FAQ posts and their meta.
$posts = get_posts(
	array(
		'post_type'      => 'aqa_faq',
		'posts_per_page' => -1,
		'post_status'    => 'any',
		'fields'         => 'ids',
	)
);

foreach ( $posts as $post_id ) {
	wp_delete_post( $post_id, true );
}

// Delete plugin options.
$options = array(
	'aqa_default_organization',
	'aqa_default_author',
	'aqa_default_update_frequency',
	'aqa_enable_html_meta',
	'aqa_enable_jsonld',
	'aqa_default_nace',
	'aqa_default_naf',
	'aqa_default_sic',
	'aqa_default_sector_label',
	'aqa_default_monitoring_sources',
	'aqa_context_url',
	'aqa_disable_yoast_faq',
	'aqa_disable_rankmath_faq',
	'aqa_disable_aioseo_faq',
	'aqa_badge_enabled',
	'aqa_badge_position',
	'aqa_badge_link_url',
);

foreach ( $options as $option ) {
	delete_option( $option );
}

// Clear transients.
global $wpdb;
$wpdb->query(
	"DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_aqa_jsonld_%' OR option_name LIKE '_transient_timeout_aqa_jsonld_%'"
);
