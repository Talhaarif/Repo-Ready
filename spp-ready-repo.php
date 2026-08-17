<?php
/**
 * Plugin Name:       SPP Ready Repo
 * Description:       Audit WordPress plugins for repository readiness, security, performance, compatibility, internationalization, dependencies, and packaging issues with clear fix guidance.
 * Version:           1.5.1
 * Requires at least: 6.4
 * Requires PHP:      7.4
 * Author:            SPP
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       spp-ready-repo
 * Domain Path:       /languages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'SPP_READY_REPO_VERSION', '1.5.1' );
define( 'SPP_READY_REPO_FILE', __FILE__ );
define( 'SPP_READY_REPO_DIR', plugin_dir_path( __FILE__ ) );
define( 'SPP_READY_REPO_URL', plugin_dir_url( __FILE__ ) );
define( 'SPP_READY_REPO_BASENAME', plugin_basename( __FILE__ ) );

require_once SPP_READY_REPO_DIR . 'includes/class-spp-activator.php';
require_once SPP_READY_REPO_DIR . 'includes/class-spp-deactivator.php';
require_once SPP_READY_REPO_DIR . 'includes/class-spp-ready-repo.php';

register_activation_hook( __FILE__, array( 'SPP_Activator', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'SPP_Deactivator', 'deactivate' ) );

/**
 * Boot the plugin.
 *
 * @return SPP_Ready_Repo
 */
function spp_ready_repo() {
	return SPP_Ready_Repo::instance();
}

spp_ready_repo();
