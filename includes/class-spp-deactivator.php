<?php
/**
 * Deactivation tasks.
 *
 * @package SPP_Ready_Repo
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class SPP_Deactivator {
	/**
	 * Deactivate without deleting scan history.
	 *
	 * @return void
	 */
	public static function deactivate() {
		// Data is intentionally kept. uninstall.php handles explicit removal.
	}
}
