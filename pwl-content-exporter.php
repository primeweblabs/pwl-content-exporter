<?php
/**
 * Plugin Name: PWL Content Exporter
 * Description: Adds CSV Export buttons to all Post Types (Posts, Pages, Custom Post Types), Taxonomies, and Media Library, with a global field inclusion/exclusion settings page under Tools.
 * Version: 1.0.0
 * Requires at least: 6.0
 * Requires PHP: 8.0
 * Author: Prime Web Labs
 * Author URI: https://primeweblabs.com
 * Text Domain: pwl-content-exporter
 * Update URI: https://github.com/primeweblabs/pwl-content-exporter
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 *
 * @package PWL_Content_Exporter
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'PWL_CE_VERSION', '1.0.0' );
define( 'PWL_CE_FILE', __FILE__ );
define( 'PWL_CE_DIR', plugin_dir_path( __FILE__ ) );
define( 'PWL_CE_URL', plugin_dir_url( __FILE__ ) );
define( 'PWL_CE_OPTION', 'pwl_ce_settings' );

require_once PWL_CE_DIR . 'includes/class-pwl-ce-settings.php';
require_once PWL_CE_DIR . 'includes/class-pwl-ce-handler.php';
require_once PWL_CE_DIR . 'includes/class-pwl-ce-buttons.php';
require_once PWL_CE_DIR . 'includes/class-pwl-ce-updater.php';

/**
 * Initialize plugin components in WordPress admin.
 */
function pwl_ce_init() {
	if ( is_admin() ) {
		$updater = new PWL_CE_Updater( PWL_CE_FILE, PWL_CE_VERSION );
		$updater->init();
	}
	PWL_CE_Settings::init();
	PWL_CE_Handler::init();
	PWL_CE_Buttons::init();
}
add_action( 'plugins_loaded', 'pwl_ce_init' );

/**
 * Add a quick "Settings" link on the Plugins list table.
 *
 * @param array $links Existing plugin action links.
 * @return array
 */
function pwl_ce_plugin_action_links( $links ) {
	$settings_url  = admin_url( 'tools.php?page=pwl-content-exporter' );
	$settings_link = '<a href="' . esc_url( $settings_url ) . '">' . esc_html__( 'Export Settings', 'pwl-content-exporter' ) . '</a>';
	$links[]       = $settings_link;
	return $links;
}
add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), 'pwl_ce_plugin_action_links' );
