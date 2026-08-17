<?php
/**
 * Persistence layer for scans, findings, and developer decisions.
 *
 * @package SPP_Ready_Repo
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class SPP_Repository {

	/**
	 * Columns returned for a scan row.
	 *
	 * @var string
	 */

	/**
	 * Save a completed scan.
	 *
	 * @param SPP_Scan_Result $result Result.
	 * @return int|WP_Error
	 */
	public static function save_scan( SPP_Scan_Result $result ) {
		global $wpdb;
		$table  = $wpdb->prefix . 'spp_scans';
		$counts = self::count_findings( $result->findings );

		$insert = $wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Scan history is intentionally stored in a dedicated SPP custom table.
			$table,
			array(
				'plugin_slug'      => $result->plugin_slug,
				'plugin_file'      => $result->plugin_file,
				'plugin_name'      => $result->plugin_name,
				'plugin_version'   => $result->plugin_version,
				'source_type'      => $result->source_type,
				'scan_type'        => $result->scan_type,
				'score'            => $result->score,
				'readiness_status' => $result->readiness_status,
				'total_files'      => $result->total_files,
				'total_lines'      => $result->total_lines,
				'critical_count'   => $counts['critical'],
				'high_count'       => $counts['high'],
				'medium_count'     => $counts['medium'],
				'low_count'        => $counts['low'],
				'info_count'       => $counts['info'],
				'blocker_count'    => $counts['blocker'],
				'duration_ms'      => $result->duration_ms,
				'scan_hash'        => $result->scan_hash,
				'created_by'       => get_current_user_id(),
				'created_at'       => current_time( 'mysql' ),
				'metadata'         => wp_json_encode( $result->metadata ),
			),
			array( '%s', '%s', '%s', '%s', '%s', '%s', '%f', '%s', '%d', '%d', '%d', '%d', '%d', '%d', '%d', '%d', '%d', '%s', '%d', '%s', '%s' )
		);

		if ( false === $insert ) {
			return new WP_Error( 'spp_scan_save_failed', __( 'The scan could not be saved.', 'spp-ready-repo' ) );
		}

		$scan_id = (int) $wpdb->insert_id;
		$f_table = $wpdb->prefix . 'spp_findings';

		foreach ( $result->findings as $finding ) {
			$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Findings belong to SPP's dedicated scan-history table.
				$f_table,
				array(
					'scan_id'        => $scan_id,
					'fingerprint'    => $finding->fingerprint,
					'rule_id'        => $finding->rule_id,
					'category'       => $finding->category,
					'severity'       => $finding->severity,
					'repo_impact'    => $finding->repo_impact,
					'title'          => $finding->title,
					'message'        => $finding->message,
					'file_path'      => $finding->file_path,
					'line'           => (int) $finding->line,
					'code_snippet'   => $finding->code_snippet,
					'recommendation' => $finding->recommendation,
					'docs_url'       => $finding->docs_url,
					'status'         => $finding->status,
					'decision_note'  => $finding->decision_note,
					'created_at'     => current_time( 'mysql' ),
				),
				array( '%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%d', '%s', '%s', '%s', '%s', '%s', '%s' )
			);
		}

		self::prune_history();
		return $scan_id;
	}

	/**
	 * Apply saved decisions to new findings.
	 *
	 * @param string        $plugin_slug Plugin slug.
	 * @param SPP_Finding[] $findings Findings.
	 * @return SPP_Finding[]
	 */
	public static function apply_decisions( $plugin_slug, array $findings ) {
		global $wpdb;
		$table = $wpdb->prefix . 'spp_decisions';
		$rows  = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Admin-only lookup against SPP's own small decision table.
			$wpdb->prepare(
				'SELECT fingerprint, status, note FROM %i WHERE plugin_slug = %s',
				$table,
				$plugin_slug
			),
			OBJECT_K
		);

		foreach ( $findings as $finding ) {
			if ( isset( $rows[ $finding->fingerprint ] ) ) {
				$finding->status        = sanitize_key( $rows[ $finding->fingerprint ]->status );
				$finding->decision_note = sanitize_textarea_field( $rows[ $finding->fingerprint ]->note );
			}
		}

		return $findings;
	}

	/**
	 * Persist a developer disposition for a finding.
	 *
	 * @param int    $finding_id Finding id.
	 * @param string $status Status.
	 * @param string $note Note.
	 * @return bool|WP_Error
	 */
	public static function set_decision( $finding_id, $status, $note = '' ) {
		global $wpdb;
		$allowed = array( 'open', 'fixed', 'ignored', 'false-positive', 'accepted-risk' );
		$status  = sanitize_key( $status );

		if ( ! in_array( $status, $allowed, true ) ) {
			return new WP_Error( 'spp_invalid_status', __( 'That finding status is not supported.', 'spp-ready-repo' ) );
		}

		$f_table = $wpdb->prefix . 'spp_findings';
		$s_table = $wpdb->prefix . 'spp_scans';
		$d_table = $wpdb->prefix . 'spp_decisions';
		$row     = $wpdb->get_row( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Admin-only lookup against SPP custom tables.
			$wpdb->prepare(
				'SELECT f.id, f.scan_id, f.fingerprint, s.plugin_slug FROM %i f INNER JOIN %i s ON s.id = f.scan_id WHERE f.id = %d',
				$f_table,
				$s_table,
				$finding_id
			)
		);

		if ( ! $row ) {
			return new WP_Error( 'spp_finding_missing', __( 'The selected finding no longer exists.', 'spp-ready-repo' ) );
		}

		$clean_note = sanitize_textarea_field( $note );
		$wpdb->update( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Updating an SPP-owned finding record after a capability/nonce-protected admin action.
			$f_table,
			array( 'status' => $status, 'decision_note' => $clean_note ),
			array( 'id' => (int) $finding_id ),
			array( '%s', '%s' ),
			array( '%d' )
		);

		$decision_key = hash( 'sha256', $row->plugin_slug . '|' . $row->fingerprint );
		if ( 'open' === $status ) {
			$wpdb->delete( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Removing an SPP-owned saved decision.
				$d_table,
				array( 'decision_key' => $decision_key ),
				array( '%s' )
			);
			self::recalculate_scan_summary( (int) $row->scan_id );
			return true;
		}

		$existing = $wpdb->get_var( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Admin-only lookup against SPP's own decision table.
			$wpdb->prepare(
				'SELECT id FROM %i WHERE decision_key = %s',
				$d_table,
				$decision_key
			)
		);

		// "Fixed" describes this scan only. If the same fingerprint appears again, it should reopen.
		if ( 'fixed' === $status ) {
			if ( $existing ) {
				$wpdb->delete( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Removing an SPP-owned saved decision.
					$d_table,
					array( 'id' => (int) $existing ),
					array( '%d' )
				);
			}
			self::recalculate_scan_summary( (int) $row->scan_id );
			return true;
		}

		$data = array(
			'decision_key' => $decision_key,
			'plugin_slug'  => $row->plugin_slug,
			'fingerprint'  => $row->fingerprint,
			'status'       => $status,
			'note'         => $clean_note,
			'updated_by'   => get_current_user_id(),
			'updated_at'   => current_time( 'mysql' ),
		);

		if ( $existing ) {
			$wpdb->update( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Updating an SPP-owned saved decision.
				$d_table,
				$data,
				array( 'id' => (int) $existing )
			);
		} else {
			$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Saving an SPP-owned developer decision.
				$d_table,
				$data
			);
		}

		self::recalculate_scan_summary( (int) $row->scan_id );
		return true;
	}

	/**
	 * Recalculate counts, score, and readiness after a decision changes.
	 *
	 * @param int $scan_id Scan id.
	 * @return void
	 */
	private static function recalculate_scan_summary( $scan_id ) {
		global $wpdb;
		$f_table = $wpdb->prefix . 'spp_findings';
		$s_table = $wpdb->prefix . 'spp_scans';
		$rows    = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Small admin-only summary query against SPP's scan table.
			$wpdb->prepare(
				'SELECT severity, repo_impact, status FROM %i WHERE scan_id = %d',
				$f_table,
				$scan_id
			),
			ARRAY_A
		);

		$counts  = array( 'critical' => 0, 'high' => 0, 'medium' => 0, 'low' => 0, 'info' => 0, 'blocker' => 0 );
		$weights = array( 'critical' => 18, 'high' => 8, 'medium' => 3, 'low' => 1, 'info' => 0 );
		$penalty = 0;
		$review  = false;
		$blocked = false;

		foreach ( $rows as $finding ) {
			if ( in_array( $finding['status'], array( 'ignored', 'false-positive', 'accepted-risk', 'fixed' ), true ) ) {
				continue;
			}
			if ( isset( $counts[ $finding['severity'] ] ) ) {
				$counts[ $finding['severity'] ]++;
			}
			$penalty += isset( $weights[ $finding['severity'] ] ) ? $weights[ $finding['severity'] ] : 2;
			if ( 'blocker' === $finding['repo_impact'] ) {
				$counts['blocker']++;
				$penalty += 2;
				$blocked  = true;
			} elseif ( 'needs-review' === $finding['repo_impact'] ) {
				$review = true;
			}
		}

		$wpdb->update( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Refreshing an SPP-owned scan summary after a decision change.
			$s_table,
			array(
				'score'            => max( 0, min( 100, round( 100 - $penalty, 2 ) ) ),
				'readiness_status' => $blocked ? 'not-ready' : ( $review ? 'review' : 'ready' ),
				'critical_count'   => $counts['critical'],
				'high_count'       => $counts['high'],
				'medium_count'     => $counts['medium'],
				'low_count'        => $counts['low'],
				'info_count'       => $counts['info'],
				'blocker_count'    => $counts['blocker'],
			),
			array( 'id' => $scan_id )
		);
	}

	/**
	 * Get one scan.
	 *
	 * @param int $scan_id Scan ID.
	 * @return array|null
	 */
	public static function get_scan( $scan_id ) {
		global $wpdb;
		$table = $wpdb->prefix . 'spp_scans';
		$row   = $wpdb->get_row( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Admin-only lookup of an SPP scan record.
			$wpdb->prepare(
				'SELECT id, plugin_slug, plugin_file, plugin_name, plugin_version, source_type, scan_type, score, readiness_status, total_files, total_lines, critical_count, high_count, medium_count, low_count, info_count, blocker_count, duration_ms, scan_hash, created_by, created_at, metadata FROM %i WHERE id = %d',
				$table,
				$scan_id
			),
			ARRAY_A
		);

		return self::decode_scan_metadata( $row );
	}

	/**
	 * Get findings for a scan.
	 *
	 * @param int   $scan_id Scan ID.
	 * @param array $args Filters.
	 * @return array[]
	 */
	public static function get_findings( $scan_id, array $args = array() ) {
		global $wpdb;
		$table = $wpdb->prefix . 'spp_findings';
		$args  = wp_parse_args(
			$args,
			array( 'severity' => '', 'category' => '', 'status' => '', 'search' => '', 'limit' => 500 )
		);

		$severity = sanitize_key( $args['severity'] );
		$category = sanitize_key( $args['category'] );
		$status   = sanitize_key( $args['status'] );
		$search   = sanitize_text_field( $args['search'] );
		$like     = '' === $search ? '' : '%' . $wpdb->esc_like( $search ) . '%';
		$limit    = min( 2000, max( 1, (int) $args['limit'] ) );

		return $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Filtered admin-only findings from SPP's own scan-history table.
			$wpdb->prepare(
				"SELECT id, scan_id, fingerprint, rule_id, category, severity, repo_impact, title, message, file_path, line, code_snippet, recommendation, docs_url, status, decision_note, created_at
				FROM %i
				WHERE scan_id = %d
				AND ( %s = '' OR severity = %s )
				AND ( %s = '' OR category = %s )
				AND ( %s = '' OR status = %s )
				AND ( %s = '' OR title LIKE %s OR message LIKE %s OR file_path LIKE %s OR rule_id LIKE %s )
				ORDER BY FIELD(severity,'critical','high','medium','low','info'), file_path ASC, line ASC
				LIMIT %d",
				$table,
				(int) $scan_id,
				$severity,
				$severity,
				$category,
				$category,
				$status,
				$status,
				$search,
				$like,
				$like,
				$like,
				$like,
				$limit
			),
			ARRAY_A
		);
	}

	/**
	 * Recent scans.
	 *
	 * @param int    $limit Maximum rows.
	 * @param string $plugin_slug Optional plugin slug.
	 * @return array[]
	 */
	public static function get_recent_scans( $limit = 20, $plugin_slug = '' ) {
		global $wpdb;
		$table = $wpdb->prefix . 'spp_scans';
		$limit = min( 200, max( 1, (int) $limit ) );

		if ( $plugin_slug ) {
			return $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Admin-only scan history from SPP's own table.
				$wpdb->prepare(
					'SELECT id, plugin_slug, plugin_file, plugin_name, plugin_version, source_type, scan_type, score, readiness_status, total_files, total_lines, critical_count, high_count, medium_count, low_count, info_count, blocker_count, duration_ms, scan_hash, created_by, created_at, metadata FROM %i WHERE plugin_slug = %s ORDER BY id DESC LIMIT %d',
					$table,
					$plugin_slug,
					$limit
				),
				ARRAY_A
			);
		}

		return $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Admin-only scan history from SPP's own table.
			$wpdb->prepare(
				'SELECT id, plugin_slug, plugin_file, plugin_name, plugin_version, source_type, scan_type, score, readiness_status, total_files, total_lines, critical_count, high_count, medium_count, low_count, info_count, blocker_count, duration_ms, scan_hash, created_by, created_at, metadata FROM %i ORDER BY id DESC LIMIT %d',
				$table,
				$limit
			),
			ARRAY_A
		);
	}

	/**
	 * Previous scan for same plugin.
	 *
	 * @param array $scan Current scan.
	 * @return array|null
	 */
	public static function get_previous_scan( array $scan ) {
		global $wpdb;
		$table = $wpdb->prefix . 'spp_scans';
		$row   = $wpdb->get_row( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Admin-only history lookup against SPP's own table.
			$wpdb->prepare(
				'SELECT id, plugin_slug, plugin_file, plugin_name, plugin_version, source_type, scan_type, score, readiness_status, total_files, total_lines, critical_count, high_count, medium_count, low_count, info_count, blocker_count, duration_ms, scan_hash, created_by, created_at, metadata FROM %i WHERE plugin_slug = %s AND id < %d ORDER BY id DESC LIMIT 1',
				$table,
				$scan['plugin_slug'],
				$scan['id']
			),
			ARRAY_A
		);

		return self::decode_scan_metadata( $row );
	}

	/**
	 * Compare two scans by fingerprint.
	 *
	 * @param int $old_id Older scan ID.
	 * @param int $new_id Newer scan ID.
	 * @return array
	 */
	public static function compare_scans( $old_id, $new_id ) {
		$old     = self::get_findings( $old_id, array( 'limit' => 2000 ) );
		$new     = self::get_findings( $new_id, array( 'limit' => 2000 ) );
		$old_map = array();
		$new_map = array();

		foreach ( $old as $row ) {
			$old_map[ $row['fingerprint'] ] = $row;
		}
		foreach ( $new as $row ) {
			$new_map[ $row['fingerprint'] ] = $row;
		}

		return array(
			'new'      => array_values( array_diff_key( $new_map, $old_map ) ),
			'fixed'    => array_values( array_diff_key( $old_map, $new_map ) ),
			'existing' => array_values( array_intersect_key( $new_map, $old_map ) ),
		);
	}

	/**
	 * Counts excluding findings deliberately suppressed by a developer.
	 *
	 * @param SPP_Finding[] $findings Findings.
	 * @return array
	 */
	public static function count_findings( array $findings ) {
		$counts = array( 'critical' => 0, 'high' => 0, 'medium' => 0, 'low' => 0, 'info' => 0, 'blocker' => 0 );

		foreach ( $findings as $finding ) {
			if ( in_array( $finding->status, array( 'ignored', 'false-positive', 'accepted-risk', 'fixed' ), true ) ) {
				continue;
			}
			if ( isset( $counts[ $finding->severity ] ) ) {
				$counts[ $finding->severity ]++;
			}
			if ( 'blocker' === $finding->repo_impact ) {
				$counts['blocker']++;
			}
		}

		return $counts;
	}

	/**
	 * Delete old scans beyond configured history limit.
	 *
	 * Deleting one scan at a time avoids dynamic IN-clause placeholder construction and
	 * keeps the query shape fully understood by WordPress's SQL checks.
	 *
	 * @return void
	 */
	private static function prune_history() {
		global $wpdb;
		$settings = get_option( 'spp_ready_repo_settings', array() );
		$keep     = isset( $settings['history_limit'] ) ? max( 5, (int) $settings['history_limit'] ) : 50;
		$s_table  = $wpdb->prefix . 'spp_scans';
		$f_table  = $wpdb->prefix . 'spp_findings';
		$ids      = $wpdb->get_col( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Maintenance lookup against SPP's own history table.
			$wpdb->prepare(
				'SELECT id FROM %i ORDER BY id DESC LIMIT 100000 OFFSET %d',
				$s_table,
				$keep
			)
		);

		if ( empty( $ids ) ) {
			return;
		}

		foreach ( array_map( 'absint', $ids ) as $scan_id ) {
			$wpdb->delete( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Pruning SPP-owned history rows.
				$f_table,
				array( 'scan_id' => $scan_id ),
				array( '%d' )
			);
			$wpdb->delete( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Pruning SPP-owned history rows.
				$s_table,
				array( 'id' => $scan_id ),
				array( '%d' )
			);
		}
	}

	/**
	 * Decode JSON metadata in a scan row.
	 *
	 * @param array|null $row Scan row.
	 * @return array|null
	 */
	private static function decode_scan_metadata( $row ) {
		if ( $row && ! empty( $row['metadata'] ) ) {
			$row['metadata'] = json_decode( $row['metadata'], true );
		}
		return $row;
	}
}
