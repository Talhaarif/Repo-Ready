<?php
/**
 * Rule contract.
 *
 * @package SPP_Ready_Repo
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

interface SPP_Rule_Interface {
	/**
	 * Return the rule identifier.
	 *
	 * @return string
	 */
	public function get_id();

	/**
	 * Run a rule against a file.
	 *
	 * @param array $file File context.
	 * @param array $scan Scan context.
	 * @return SPP_Finding[]
	 */
	public function scan_file( array $file, array $scan );
}
