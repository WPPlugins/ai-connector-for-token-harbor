<?php
/**
 * Plugin Name:       AI Connector for Token Harbor
 * Plugin URI:        https://greenlifeit.com/plugins
 * Description:       Connect WordPress to Token Harbor with your Universal API key. Registers on Settings → Connectors for the WordPress AI Client.
 * Version:           1.0.0
 * Requires at least: 7.0
 * Requires PHP:      7.4
 * Author:            Asiqur Rahman
 * Author URI:        https://asique.net
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       ai-connector-for-token-harbor
 * Domain Path:       /languages
 *
 * @package Ai_Connector_For_Token_Harbor
 */

defined( 'ABSPATH' ) || exit;

define( 'ACTH_VERSION', '1.0.0' );
define( 'ACTH_PLUGIN_FILE', __FILE__ );
define( 'ACTH_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'ACTH_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'ACTH_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );

/**
 * Default OpenAI-compatible API base URL for Token Harbor.
 *
 * @see https://tokenharbor.ai/docs/getting-started/quickstart
 */
define( 'ACTH_DEFAULT_BASE_URL', 'https://tokenharbor.ai/v1' );

/**
 * Transient for the last Token Harbor model catalog (ids + covered_by_plans).
 *
 * Populated when the AI Client fetches model metadata (credentials injected by Core).
 */
define( 'ACTH_MODEL_CATALOG_TRANSIENT', 'acth_model_catalog' );

require_once ACTH_PLUGIN_DIR . 'src/autoload.php';
require_once ACTH_PLUGIN_DIR . 'includes/functions.php';
require_once ACTH_PLUGIN_DIR . 'includes/class-settings.php';
require_once ACTH_PLUGIN_DIR . 'includes/class-admin.php';
require_once ACTH_PLUGIN_DIR . 'includes/class-rest.php';
require_once ACTH_PLUGIN_DIR . 'includes/class-plugin.php';

/**
 * Bootstrap the plugin.
 *
 * @return Ai_Connector_For_Token_Harbor_Plugin
 */
function acth() {
	return Ai_Connector_For_Token_Harbor_Plugin::instance();
}

register_activation_hook( __FILE__, array( 'Ai_Connector_For_Token_Harbor_Plugin', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'Ai_Connector_For_Token_Harbor_Plugin', 'deactivate' ) );

add_action( 'plugins_loaded', 'acth' );
