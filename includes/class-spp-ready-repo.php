<?php
/**
 * Main plugin coordinator.
 *
 * @package SPP_Ready_Repo
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class SPP_Ready_Repo {

	/** @var SPP_Ready_Repo|null */
	private static $instance = null;

	/**
	 * Get singleton.
	 *
	 * @return SPP_Ready_Repo
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor.
	 */
	private function __construct() {
		$this->load_dependencies();
		$this->register_hooks();
	}

	/**
	 * Load classes.
	 *
	 * @return void
	 */
	private function load_dependencies() {
		$files = array(
			'includes/class-spp-finding.php',
			'includes/class-spp-scan-result.php',
			'includes/class-spp-utils.php',
			'includes/class-spp-rule-interface.php',
			'includes/class-spp-rule-registry.php',
			'includes/rules/class-spp-pattern-rule.php',
			'includes/rules/class-spp-structural-rules.php',
			'includes/rules/class-spp-security-rules.php',
			'includes/rules/class-spp-performance-rules.php',
			'includes/rules/class-spp-compatibility-rules.php',
			'includes/class-spp-repository.php',
			'includes/class-spp-scanner.php',
			'includes/class-spp-reports.php',
			'admin/class-spp-admin.php',
		);

		foreach ( $files as $file ) {
			require_once SPP_READY_REPO_DIR . $file;
		}
	}

	/**
	 * Register runtime hooks.
	 *
	 * @return void
	 */
	private function register_hooks() {
		if ( is_admin() ) {
			SPP_Admin::instance();
		}
	}

}
