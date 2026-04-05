<?php
/**
 * Plugin Name:       AQA for WordPress
 * Plugin URI:        https://ailabsaudit.com/aqa/
 * Description:       Implémentez le standard AQA (AI Question Answer) sur votre site WordPress. Enrichissez vos FAQ avec des métadonnées exploitables par les IA.
 * Version:           1.0.0
 * Requires at least: 6.0
 * Requires PHP:      8.0
 * Author:            AI Labs Solutions
 * Author URI:        https://ailabsaudit.com
 * License:           GPL v2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       aqa-for-wordpress
 * Domain Path:       /languages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'AQA_VERSION', '1.0.0' );
define( 'AQA_PLUGIN_FILE', __FILE__ );
define( 'AQA_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'AQA_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'AQA_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );

require_once AQA_PLUGIN_DIR . 'includes/class-aqa-plugin.php';

/**
 * Returns the main plugin instance.
 *
 * @return AQA_Plugin
 */
function aqa_plugin() {
	return AQA_Plugin::get_instance();
}

/**
 * Plugin activation hook.
 */
function aqa_activate() {
	aqa_plugin()->activate();
	flush_rewrite_rules();
}

/**
 * Plugin deactivation hook.
 */
function aqa_deactivate() {
	flush_rewrite_rules();
}

register_activation_hook( __FILE__, 'aqa_activate' );
register_deactivation_hook( __FILE__, 'aqa_deactivate' );

aqa_plugin();
