<?php
/** Scan details view. */
if ( ! defined( 'ABSPATH' ) ) { exit; }
$status_labels = array( 'ready' => __( 'Ready for final review', 'spp-ready-repo' ), 'review' => __( 'Review recommended', 'spp-ready-repo' ), 'not-ready' => __( 'Not ready yet', 'spp-ready-repo' ) );
$status_help = array(
	'ready' => __( 'No open repository blockers were detected. Automated checks cannot guarantee WordPress.org approval, so a final human review is still recommended.', 'spp-ready-repo' ),
	'review' => __( 'No hard blocker is open, but one or more findings need a developer decision before release.', 'spp-ready-repo' ),
	'not-ready' => __( 'At least one open finding is marked as a repository blocker. Start with those items before submission.', 'spp-ready-repo' ),
);
$export_base = admin_url( 'admin-post.php?action=spp_export_report&scan_id=' . absint( $scan['id'] ) );
?>
<section class="spp-result-hero spp-result-<?php echo esc_attr( $scan['readiness_status'] ); ?>">
	<div class="spp-score-ring" style="--spp-score:<?php echo esc_attr( max( 0, min( 100, (int) round( $scan['score'] ) ) ) ); ?>"><div><strong><?php echo esc_html( round( (float) $scan['score'] ) ); ?></strong><span>/100</span></div></div>
	<div class="spp-result-copy">
		<span class="spp-status spp-status-<?php echo esc_attr( $scan['readiness_status'] ); ?>"><?php echo esc_html( $status_labels[ $scan['readiness_status'] ] ); ?></span>
		<h2><?php echo esc_html( $status_labels[ $scan['readiness_status'] ] ); ?></h2>
		<p><?php echo esc_html( $status_help[ $scan['readiness_status'] ] ); ?></p>
		<div class="spp-result-meta">
			<span><span class="dashicons dashicons-media-code"></span><?php
				printf(
					/* translators: %s: number of files scanned. */
					esc_html__( '%s files', 'spp-ready-repo' ),
					esc_html( number_format_i18n( $scan['total_files'] ) )
				);
			?></span>
			<span><span class="dashicons dashicons-editor-code"></span><?php
				printf(
					/* translators: %s: number of source-code lines read. */
					esc_html__( '%s lines read', 'spp-ready-repo' ),
					esc_html( number_format_i18n( $scan['total_lines'] ) )
				);
			?></span>
			<span><span class="dashicons dashicons-clock"></span><?php echo esc_html( number_format_i18n( $scan['duration_ms'] / 1000, 2 ) . 's' ); ?></span>
			<span><span class="dashicons dashicons-media-archive"></span><?php echo esc_html( 'zip' === $scan['source_type'] ? __( 'Release ZIP', 'spp-ready-repo' ) : __( 'Installed plugin', 'spp-ready-repo' ) ); ?></span>
		</div>
	</div>
	<div class="spp-result-actions">
		<a class="spp-button spp-button-primary" href="<?php echo esc_url( admin_url( 'admin.php?page=spp-ready-repo' ) ); ?>"><span class="dashicons dashicons-update"></span><?php esc_html_e( 'Run another scan', 'spp-ready-repo' ); ?></a>
		<div class="spp-export-menu"><button type="button" class="spp-button spp-button-secondary spp-menu-toggle"><span class="dashicons dashicons-download"></span><?php esc_html_e( 'Export report', 'spp-ready-repo' ); ?></button><div class="spp-menu"><a href="<?php echo esc_url( wp_nonce_url( $export_base . '&format=html', 'spp_export_' . $scan['id'] ) ); ?>">HTML</a><a href="<?php echo esc_url( wp_nonce_url( $export_base . '&format=json', 'spp_export_' . $scan['id'] ) ); ?>">JSON</a><a href="<?php echo esc_url( wp_nonce_url( $export_base . '&format=csv', 'spp_export_' . $scan['id'] ) ); ?>">CSV</a></div></div>
	</div>
</section>

<section class="spp-metrics-row">
	<div class="spp-metric-card spp-metric-critical"><span><?php esc_html_e( 'Critical', 'spp-ready-repo' ); ?> <span class="spp-tooltip" tabindex="0" aria-label="<?php esc_attr_e( 'High-confidence issues that can create serious security, compatibility, or repository problems.', 'spp-ready-repo' ); ?>">?</span></span><strong><?php echo absint( $scan['critical_count'] ); ?></strong></div>
	<div class="spp-metric-card"><span><?php esc_html_e( 'High', 'spp-ready-repo' ); ?></span><strong><?php echo absint( $scan['high_count'] ); ?></strong></div>
	<div class="spp-metric-card"><span><?php esc_html_e( 'Medium', 'spp-ready-repo' ); ?></span><strong><?php echo absint( $scan['medium_count'] ); ?></strong></div>
	<div class="spp-metric-card"><span><?php esc_html_e( 'Low', 'spp-ready-repo' ); ?></span><strong><?php echo absint( $scan['low_count'] ); ?></strong></div>
	<div class="spp-metric-card spp-metric-blocker"><span><?php esc_html_e( 'Repo blockers', 'spp-ready-repo' ); ?> <span class="spp-tooltip" tabindex="0" aria-label="<?php esc_attr_e( 'Open findings that SPP Ready Repo considers likely to require attention before a WordPress.org submission. This is guidance, not an approval guarantee.', 'spp-ready-repo' ); ?>">?</span></span><strong><?php echo absint( $scan['blocker_count'] ); ?></strong></div>
</section>

<?php if ( $previous ) :
	$comparison = SPP_Repository::compare_scans( $previous['id'], $scan['id'] );
	$delta = round( (float) $scan['score'] - (float) $previous['score'] ); ?>
<section class="spp-card spp-progress-card">
	<div class="spp-section-heading"><div><span class="spp-eyebrow"><?php esc_html_e( 'Since the previous scan', 'spp-ready-repo' ); ?></span><h2><?php echo $delta >= 0 ? esc_html__( 'Release confidence improved', 'spp-ready-repo' ) : esc_html__( 'New work needs attention', 'spp-ready-repo' ); ?></h2></div><a class="spp-text-link" href="<?php echo esc_url( admin_url( 'admin.php?page=spp-ready-repo&view=compare&old=' . absint( $previous['id'] ) . '&new=' . absint( $scan['id'] ) ) ); ?>"><?php esc_html_e( 'Open full comparison', 'spp-ready-repo' ); ?> <span class="dashicons dashicons-arrow-right-alt2"></span></a></div>
	<div class="spp-progress-metrics"><div><strong><?php echo esc_html( ( $delta > 0 ? '+' : '' ) . $delta ); ?></strong><span><?php esc_html_e( 'score change', 'spp-ready-repo' ); ?></span></div><div><strong><?php echo absint( count( $comparison['fixed'] ) ); ?></strong><span><?php esc_html_e( 'findings removed', 'spp-ready-repo' ); ?></span></div><div><strong><?php echo absint( count( $comparison['new'] ) ); ?></strong><span><?php esc_html_e( 'new findings', 'spp-ready-repo' ); ?></span></div><div><strong><?php echo absint( count( $comparison['existing'] ) ); ?></strong><span><?php esc_html_e( 'still present', 'spp-ready-repo' ); ?></span></div></div>
</section>
<?php endif; ?>

<section class="spp-card">
	<div class="spp-section-heading"><div><span class="spp-eyebrow"><?php esc_html_e( 'Category health', 'spp-ready-repo' ); ?></span><h2><?php esc_html_e( 'Where to focus next', 'spp-ready-repo' ); ?></h2><p><?php esc_html_e( 'Category scores are guidance based on open findings, not a certification.', 'spp-ready-repo' ); ?></p></div></div>
	<div class="spp-category-grid">
	<?php foreach ( $category_scores as $category => $score ) : ?>
		<div class="spp-category-card"><div><strong><?php echo esc_html( SPP_Utils::category_label( $category ) ); ?></strong><span><?php echo esc_html( $score ); ?>/100</span></div><div class="spp-progress"><i style="width:<?php echo esc_attr( $score ); ?>%"></i></div></div>
	<?php endforeach; ?>
	</div>
</section>

<section class="spp-card spp-findings-card">
	<div class="spp-section-heading"><div><span class="spp-eyebrow"><?php esc_html_e( 'Detailed findings', 'spp-ready-repo' ); ?></span><h2><?php
		printf(
			/* translators: %d: number of findings currently displayed after filters. */
			esc_html__( '%d results shown', 'spp-ready-repo' ),
			absint( count( $findings ) )
		);
	?></h2><p><?php esc_html_e( 'Open a finding for plain-language context, source location, a suggested next step, and developer status controls.', 'spp-ready-repo' ); ?></p></div></div>
	<form class="spp-filter-bar" method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>">
		<input type="hidden" name="page" value="spp-ready-repo"><input type="hidden" name="view" value="scan"><input type="hidden" name="scan_id" value="<?php echo absint( $scan['id'] ); ?>">
		<div class="spp-search"><span class="dashicons dashicons-search"></span><input type="search" name="s" value="<?php echo esc_attr( $filters['search'] ); ?>" placeholder="<?php esc_attr_e( 'Search rule, file, or issue…', 'spp-ready-repo' ); ?>"></div>
		<select name="severity"><option value=""><?php esc_html_e( 'All severities', 'spp-ready-repo' ); ?></option><?php foreach ( array( 'critical', 'high', 'medium', 'low', 'info' ) as $v ) : ?><option value="<?php echo esc_attr( $v ); ?>" <?php selected( $filters['severity'], $v ); ?>><?php echo esc_html( ucfirst( $v ) ); ?></option><?php endforeach; ?></select>
		<select name="category"><option value=""><?php esc_html_e( 'All categories', 'spp-ready-repo' ); ?></option><?php foreach ( array_keys( $category_scores ) as $v ) : ?><option value="<?php echo esc_attr( $v ); ?>" <?php selected( $filters['category'], $v ); ?>><?php echo esc_html( SPP_Utils::category_label( $v ) ); ?></option><?php endforeach; ?></select>
		<select name="status"><option value=""><?php esc_html_e( 'All statuses', 'spp-ready-repo' ); ?></option><?php foreach ( array( 'open' => __( 'Open', 'spp-ready-repo' ), 'fixed' => __( 'Fixed', 'spp-ready-repo' ), 'ignored' => __( 'Ignored', 'spp-ready-repo' ), 'false-positive' => __( 'False positive', 'spp-ready-repo' ), 'accepted-risk' => __( 'Accepted risk', 'spp-ready-repo' ) ) as $v => $label ) : ?><option value="<?php echo esc_attr( $v ); ?>" <?php selected( $filters['status'], $v ); ?>><?php echo esc_html( $label ); ?></option><?php endforeach; ?></select>
		<button class="spp-button spp-button-secondary spp-button-small" type="submit"><?php esc_html_e( 'Apply filters', 'spp-ready-repo' ); ?></button>
	</form>

	<?php if ( empty( $findings ) ) : ?>
		<div class="spp-empty"><span class="dashicons dashicons-yes-alt"></span><h3><?php esc_html_e( 'Nothing matches these filters', 'spp-ready-repo' ); ?></h3><p><?php esc_html_e( 'Clear the filters to see the complete scan report.', 'spp-ready-repo' ); ?></p></div>
	<?php else : ?>
		<div class="spp-findings-list">
		<?php foreach ( $findings as $finding ) :
			$status_text = array( 'open' => __( 'Open', 'spp-ready-repo' ), 'fixed' => __( 'Fixed', 'spp-ready-repo' ), 'ignored' => __( 'Ignored', 'spp-ready-repo' ), 'false-positive' => __( 'False positive', 'spp-ready-repo' ), 'accepted-risk' => __( 'Accepted risk', 'spp-ready-repo' ) ); ?>
			<article class="spp-finding is-<?php echo esc_attr( $finding['severity'] ); ?> <?php echo 'open' !== $finding['status'] ? 'is-muted' : ''; ?>">
				<button class="spp-finding-toggle" type="button" aria-expanded="false">
					<div class="spp-finding-main"><div class="spp-finding-pills"><span class="spp-severity spp-severity-<?php echo esc_attr( $finding['severity'] ); ?>"><?php echo esc_html( ucfirst( $finding['severity'] ) ); ?></span><span class="spp-soft-pill"><?php echo esc_html( SPP_Utils::category_label( $finding['category'] ) ); ?></span><?php if ( 'blocker' === $finding['repo_impact'] ) : ?><span class="spp-repo-pill"><?php esc_html_e( 'Repo blocker', 'spp-ready-repo' ); ?></span><?php elseif ( 'needs-review' === $finding['repo_impact'] ) : ?><span class="spp-review-pill"><?php esc_html_e( 'Needs review', 'spp-ready-repo' ); ?></span><?php endif; ?><span class="spp-decision-pill"><?php echo esc_html( $status_text[ $finding['status'] ] ); ?></span></div><h3><?php echo esc_html( $finding['title'] ); ?></h3><p><?php echo esc_html( $finding['message'] ); ?></p><?php if ( $finding['file_path'] ) : ?><div class="spp-file"><span class="dashicons dashicons-media-code"></span><code><?php echo esc_html( $finding['file_path'] ); ?><?php if ( $finding['line'] ) : ?>:<?php echo absint( $finding['line'] ); ?><?php endif; ?></code></div><?php endif; ?></div><span class="dashicons dashicons-arrow-down-alt2 spp-chevron"></span>
				</button>
				<div class="spp-finding-details" hidden>
					<div class="spp-detail-grid"><div class="spp-detail-main"><h4><?php esc_html_e( 'Why this was flagged', 'spp-ready-repo' ); ?></h4><p><?php echo esc_html( $finding['message'] ); ?></p><?php if ( $finding['code_snippet'] ) : ?><div class="spp-code-head"><span><?php esc_html_e( 'Source context', 'spp-ready-repo' ); ?></span><button class="spp-copy" type="button" data-copy-target="spp-code-<?php echo absint( $finding['id'] ); ?>"><?php esc_html_e( 'Copy', 'spp-ready-repo' ); ?></button></div><pre id="spp-code-<?php echo absint( $finding['id'] ); ?>"><code><?php echo esc_html( $finding['code_snippet'] ); ?></code></pre><?php endif; ?><div class="spp-recommendation"><span class="dashicons dashicons-lightbulb"></span><div><strong><?php esc_html_e( 'Suggested next step', 'spp-ready-repo' ); ?></strong><p><?php echo esc_html( $finding['recommendation'] ); ?></p><?php if ( $finding['docs_url'] ) : ?><a href="<?php echo esc_url( $finding['docs_url'] ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Open relevant documentation', 'spp-ready-repo' ); ?> <span class="dashicons dashicons-external"></span></a><?php endif; ?></div></div><div class="spp-rule-id"><strong><?php esc_html_e( 'Rule ID:', 'spp-ready-repo' ); ?></strong> <code><?php echo esc_html( $finding['rule_id'] ); ?></code></div></div>
						<aside class="spp-decision-box"><h4><?php esc_html_e( 'Developer decision', 'spp-ready-repo' ); ?> <span class="spp-tooltip" tabindex="0" aria-label="<?php esc_attr_e( 'Ignored, false-positive, and accepted-risk decisions use a stable fingerprint so SPP Ready Repo can reuse those exceptions on later scans.', 'spp-ready-repo' ); ?>">?</span></h4><p><?php esc_html_e( 'Use this after reviewing the finding. Persistent exceptions are reused when the same issue is detected again; Fixed is specific to the current scan.', 'spp-ready-repo' ); ?></p><form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"><input type="hidden" name="action" value="spp_set_decision"><input type="hidden" name="finding_id" value="<?php echo absint( $finding['id'] ); ?>"><input type="hidden" name="scan_id" value="<?php echo absint( $scan['id'] ); ?>"><?php wp_nonce_field( 'spp_decision_' . $finding['id'] ); ?><label><?php esc_html_e( 'Status', 'spp-ready-repo' ); ?><select name="status"><?php foreach ( $status_text as $v => $label ) : ?><option value="<?php echo esc_attr( $v ); ?>" <?php selected( $finding['status'], $v ); ?>><?php echo esc_html( $label ); ?></option><?php endforeach; ?></select></label><label><?php esc_html_e( 'Note (optional)', 'spp-ready-repo' ); ?><textarea name="note" rows="3" placeholder="<?php esc_attr_e( 'Example: Public endpoint is intentional and returns only published data.', 'spp-ready-repo' ); ?>"><?php echo esc_textarea( isset( $finding['decision_note'] ) ? $finding['decision_note'] : '' ); ?></textarea></label><button class="spp-button spp-button-secondary spp-button-small" type="submit"><?php esc_html_e( 'Save decision', 'spp-ready-repo' ); ?></button></form></aside></div>
				</div>
			</article>
		<?php endforeach; ?>
		</div>
	<?php endif; ?>
</section>
