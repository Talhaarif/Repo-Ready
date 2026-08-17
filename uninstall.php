<?php
/**
 * Uninstall cleanup.
 *
 * @package SPP_Ready_Repo
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

if ( ! defined( 'SPP_READY_REPO_REMOVE_DATA' ) || ! SPP_READY_REPO_REMOVE_DATA ) {
	return;
}

global $wpdb;

$findings_table  = $wpdb->prefix . 'spp_findings';
$scans_table     = $wpdb->prefix . 'spp_scans';
$decisions_table = $wpdb->prefix . 'spp_decisions';

// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.DirectDatabaseQuery.SchemaChange -- The user explicitly opted into deleting SPP-owned data during uninstall.
foreach ( array( $findings_table, $scans_table, $decisions_table ) as $table ) {
	$wpdb->query(
		$wpdb->prepare( 'DROP TABLE IF EXISTS %i', $table )
	);
}
// phpcs:enable

delete_option( 'spp_ready_repo_settings' );
delete_option( 'spp_ready_repo_db_version' );
