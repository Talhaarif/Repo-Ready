<?php
/**
 * Scan report exports.
 *
 * @package SPP_Ready_Repo
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class SPP_Reports {

	/**
	 * Stream a report to the browser.
	 *
	 * @param int    $scan_id Scan id.
	 * @param string $format json|csv|html.
	 * @return void
	 */
	public static function stream( $scan_id, $format ) {
		$scan = SPP_Repository::get_scan( $scan_id );
		if ( ! $scan ) {
			wp_die( esc_html__( 'The requested scan report could not be found.', 'spp-ready-repo' ) );
		}
		$findings = SPP_Repository::get_findings( $scan_id, array( 'limit' => 2000 ) );
		$format   = in_array( $format, array( 'json', 'csv', 'html' ), true ) ? $format : 'json';
		$filename = sanitize_file_name( $scan['plugin_slug'] . '-spp-ready-repo-scan-' . $scan_id . '.' . $format );

		nocache_headers();
		header( 'Content-Disposition: attachment; filename="' . $filename . '"' );

		if ( 'json' === $format ) {
			header( 'Content-Type: application/json; charset=utf-8' );
			echo wp_json_encode( array( 'scan' => $scan, 'findings' => $findings ), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES );
			exit;
		}

		if ( 'csv' === $format ) {
			header( 'Content-Type: text/csv; charset=utf-8' );
			$out = fopen( 'php://output', 'w' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- Streaming a download response.
			fputcsv( $out, array( 'Severity', 'Category', 'Repository impact', 'Status', 'Rule', 'Title', 'File', 'Line', 'Explanation', 'Recommendation' ) );
			foreach ( $findings as $finding ) {
				fputcsv(
					$out,
					array(
						$finding['severity'], $finding['category'], $finding['repo_impact'], $finding['status'], $finding['rule_id'], $finding['title'],
						$finding['file_path'], $finding['line'], $finding['message'], $finding['recommendation'],
					)
				);
			}
			fclose( $out ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Streaming a download response.
			exit;
		}

		header( 'Content-Type: text/html; charset=utf-8' );
		self::render_html( $scan, $findings );
		exit;
	}

	/** Render standalone HTML report. */
	private static function render_html( array $scan, array $findings ) {
		$status_label = array( 'ready' => 'Ready', 'review' => 'Review recommended', 'not-ready' => 'Not ready' );
		?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title><?php echo esc_html( $scan['plugin_name'] ); ?> — SPP Ready Repo Report</title>
<style>
body{font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif;margin:0;background:#f5f7fb;color:#172033}main{max-width:1100px;margin:0 auto;padding:42px 24px}.hero,.finding{background:#fff;border:1px solid #e4e8f0;border-radius:16px;padding:24px;margin-bottom:18px}.hero h1{margin:0 0 8px;font-size:30px}.muted{color:#657086}.grid{display:grid;grid-template-columns:repeat(4,1fr);gap:12px;margin-top:20px}.metric{background:#f8fafc;border-radius:12px;padding:15px}.metric strong{display:block;font-size:25px}.pill{display:inline-block;border-radius:99px;background:#eef2ff;padding:5px 10px;font-size:12px;font-weight:700;text-transform:uppercase}.finding h2{font-size:18px;margin:10px 0 6px}.meta{font-size:13px;color:#657086}.code{white-space:pre-wrap;background:#111827;color:#e5e7eb;border-radius:10px;padding:14px;overflow:auto;font:12px/1.55 ui-monospace,monospace}.fix{border-left:3px solid #5b63e6;padding-left:14px}@media(max-width:700px){.grid{grid-template-columns:1fr 1fr}}
</style>
</head>
<body><main>
<section class="hero">
<span class="pill">SPP Ready Repo</span>
<h1><?php echo esc_html( $scan['plugin_name'] ); ?></h1>
<p class="muted">Version <?php echo esc_html( $scan['plugin_version'] ? $scan['plugin_version'] : '—' ); ?> · Scan #<?php echo absint( $scan['id'] ); ?> · <?php echo esc_html( mysql2date( 'M j, Y H:i', $scan['created_at'] ) ); ?></p>
<div class="grid">
<div class="metric"><span>Score</span><strong><?php echo esc_html( round( (float) $scan['score'] ) ); ?>/100</strong></div>
<div class="metric"><span>Status</span><strong style="font-size:18px"><?php echo esc_html( isset( $status_label[ $scan['readiness_status'] ] ) ? $status_label[ $scan['readiness_status'] ] : $scan['readiness_status'] ); ?></strong></div>
<div class="metric"><span>Open blockers</span><strong><?php echo absint( $scan['blocker_count'] ); ?></strong></div>
<div class="metric"><span>Files scanned</span><strong><?php echo absint( $scan['total_files'] ); ?></strong></div>
</div>
</section>
<?php foreach ( $findings as $finding ) : ?>
<section class="finding">
<div><span class="pill"><?php echo esc_html( $finding['severity'] ); ?></span> <span class="pill"><?php echo esc_html( SPP_Utils::category_label( $finding['category'] ) ); ?></span></div>
<h2><?php echo esc_html( $finding['title'] ); ?></h2>
<p class="meta"><?php echo esc_html( $finding['rule_id'] ); ?><?php if ( $finding['file_path'] ) : ?> · <?php echo esc_html( $finding['file_path'] ); ?><?php if ( $finding['line'] ) : ?>:<?php echo absint( $finding['line'] ); ?><?php endif; ?><?php endif; ?> · <?php echo esc_html( $finding['status'] ); ?></p>
<p><?php echo esc_html( $finding['message'] ); ?></p>
<?php if ( $finding['code_snippet'] ) : ?><div class="code"><?php echo esc_html( $finding['code_snippet'] ); ?></div><?php endif; ?>
<?php if ( $finding['recommendation'] ) : ?><p class="fix"><strong>Suggested next step:</strong> <?php echo esc_html( $finding['recommendation'] ); ?></p><?php endif; ?>
</section>
<?php endforeach; ?>
</main></body></html>
		<?php
	}
}
