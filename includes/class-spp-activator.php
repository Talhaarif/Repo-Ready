<?php
/**
 * Activation tasks.
 *
 * @package SPP_Ready_Repo
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class SPP_Activator {

	/**
	 * Create database tables and defaults.
	 *
	 * @return void
	 */
	public static function activate() {
		global $wpdb;

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$charset_collate = $wpdb->get_charset_collate();
		$scans_table     = $wpdb->prefix . 'spp_scans';
		$findings_table  = $wpdb->prefix . 'spp_findings';
		$decisions_table = $wpdb->prefix . 'spp_decisions';

		$sql_scans = "CREATE TABLE {$scans_table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			plugin_slug varchar(191) NOT NULL,
			plugin_file varchar(255) NOT NULL DEFAULT '',
			plugin_name varchar(255) NOT NULL,
			plugin_version varchar(64) NOT NULL DEFAULT '',
			source_type varchar(20) NOT NULL DEFAULT 'installed',
			scan_type varchar(20) NOT NULL DEFAULT 'full',
			score decimal(5,2) NOT NULL DEFAULT 100.00,
			readiness_status varchar(32) NOT NULL DEFAULT 'ready',
			total_files int(10) unsigned NOT NULL DEFAULT 0,
			total_lines int(10) unsigned NOT NULL DEFAULT 0,
			critical_count int(10) unsigned NOT NULL DEFAULT 0,
			high_count int(10) unsigned NOT NULL DEFAULT 0,
			medium_count int(10) unsigned NOT NULL DEFAULT 0,
			low_count int(10) unsigned NOT NULL DEFAULT 0,
			info_count int(10) unsigned NOT NULL DEFAULT 0,
			blocker_count int(10) unsigned NOT NULL DEFAULT 0,
			duration_ms int(10) unsigned NOT NULL DEFAULT 0,
			scan_hash char(64) NOT NULL DEFAULT '',
			created_by bigint(20) unsigned NOT NULL DEFAULT 0,
			created_at datetime NOT NULL,
			metadata longtext NULL,
			PRIMARY KEY  (id),
			KEY plugin_slug (plugin_slug(100)),
			KEY created_at (created_at),
			KEY readiness_status (readiness_status)
		) {$charset_collate};";

		$sql_findings = "CREATE TABLE {$findings_table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			scan_id bigint(20) unsigned NOT NULL,
			fingerprint char(64) NOT NULL,
			rule_id varchar(120) NOT NULL,
			category varchar(60) NOT NULL,
			severity varchar(20) NOT NULL,
			repo_impact varchar(32) NOT NULL DEFAULT 'advisory',
			title text NOT NULL,
			message longtext NOT NULL,
			file_path text NULL,
			line int(10) unsigned NOT NULL DEFAULT 0,
			code_snippet longtext NULL,
			recommendation longtext NULL,
			docs_url text NULL,
			status varchar(20) NOT NULL DEFAULT 'open',
			decision_note text NULL,
			created_at datetime NOT NULL,
			PRIMARY KEY  (id),
			KEY scan_id (scan_id),
			KEY fingerprint (fingerprint),
			KEY rule_id (rule_id),
			KEY severity (severity),
			KEY category (category)
		) {$charset_collate};";

		$sql_decisions = "CREATE TABLE {$decisions_table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			decision_key char(64) NOT NULL,
			plugin_slug varchar(191) NOT NULL,
			fingerprint char(64) NOT NULL,
			status varchar(20) NOT NULL,
			note text NULL,
			updated_by bigint(20) unsigned NOT NULL DEFAULT 0,
			updated_at datetime NOT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY decision_key (decision_key),
			KEY plugin_slug (plugin_slug(100)),
			KEY fingerprint (fingerprint)
		) {$charset_collate};";

		dbDelta( $sql_scans );
		dbDelta( $sql_findings );
		dbDelta( $sql_decisions );

		add_option(
			'spp_ready_repo_settings',
			array(
				'max_file_kb'        => 1024,
				'max_files'          => 5000,
				'scan_vendor'        => 1,
				'scan_minified'      => 0,
				'secret_detection'   => 1,
				'history_limit'      => 50,
				'development_files'  => 1,
			)
		);

		update_option( 'spp_ready_repo_db_version', SPP_READY_REPO_VERSION );
	}
}
