<?php
/**
 * Scan result value object.
 *
 * @package SPP_Ready_Repo
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class SPP_Scan_Result {
	public $plugin_slug = '';
	public $plugin_file = '';
	public $plugin_name = '';
	public $plugin_version = '';
	public $source_type = 'installed';
	public $scan_type = 'full';
	public $findings = array();
	public $total_files = 0;
	public $total_lines = 0;
	public $duration_ms = 0;
	public $score = 100;
	public $readiness_status = 'ready';
	public $scan_hash = '';
	public $metadata = array();

	/**
	 * Add a finding.
	 *
	 * @param SPP_Finding $finding Finding.
	 * @return void
	 */
	public function add_finding( SPP_Finding $finding ) {
		$this->findings[] = $finding;
	}
}
