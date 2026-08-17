<?php
/** Dashboard view. */
if ( ! defined( 'ABSPATH' ) ) { exit; }
?>
<section class="spp-grid spp-grid-2 spp-scan-grid">
	<div class="spp-card spp-card-primary">
		<div class="spp-card-head">
			<div class="spp-icon-box"><span class="dashicons dashicons-admin-plugins"></span></div>
			<div><h2><?php esc_html_e( 'Scan an installed plugin', 'spp-ready-repo' ); ?></h2><p><?php esc_html_e( 'Choose a plugin already installed on this site. Nothing is changed during the scan.', 'spp-ready-repo' ); ?></p></div>
		</div>
		<form class="spp-scan-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="spp_run_scan">
			<?php wp_nonce_field( 'spp_run_scan' ); ?>
			<label class="spp-field-label" for="spp-plugin-select"><?php esc_html_e( 'Plugin to review', 'spp-ready-repo' ); ?> <span class="spp-tooltip" tabindex="0" aria-label="<?php esc_attr_e( 'SPP Ready Repo reads the selected plugin files and saves only scan findings and metadata in its own database tables.', 'spp-ready-repo' ); ?>">?</span></label>
			<select class="spp-select" id="spp-plugin-select" name="plugin" required>
				<option value=""><?php esc_html_e( 'Select a plugin…', 'spp-ready-repo' ); ?></option>
				<?php foreach ( $plugins as $plugin_file => $plugin ) : ?>
					<option value="<?php echo esc_attr( $plugin_file ); ?>"><?php echo esc_html( $plugin['Name'] . ( ! empty( $plugin['Version'] ) ? ' — ' . $plugin['Version'] : '' ) ); ?></option>
				<?php endforeach; ?>
			</select>
			<div class="spp-choice-row" role="radiogroup" aria-label="<?php esc_attr_e( 'Scan depth', 'spp-ready-repo' ); ?>">
				<label class="spp-choice"><input type="radio" name="scan_type" value="full" checked><span><strong><?php esc_html_e( 'Full scan', 'spp-ready-repo' ); ?></strong><small><?php esc_html_e( 'Security, repo, performance, quality, compatibility and dependencies.', 'spp-ready-repo' ); ?></small></span></label>
				<label class="spp-choice"><input type="radio" name="scan_type" value="quick"><span><strong><?php esc_html_e( 'Quick scan', 'spp-ready-repo' ); ?></strong><small><?php esc_html_e( 'Focus on release blockers and higher-risk checks.', 'spp-ready-repo' ); ?></small></span></label>
			</div>
			<button class="spp-button spp-button-primary" type="submit"><span class="dashicons dashicons-search"></span><?php esc_html_e( 'Run plugin scan', 'spp-ready-repo' ); ?></button>
		</form>
	</div>

	<div class="spp-card">
		<div class="spp-card-head">
			<div class="spp-icon-box spp-icon-box-soft"><span class="dashicons dashicons-upload"></span></div>
			<div><h2><?php esc_html_e( 'Check a release ZIP', 'spp-ready-repo' ); ?></h2><p><?php esc_html_e( 'Audit the exact package you plan to submit, without installing or activating it.', 'spp-ready-repo' ); ?></p></div>
		</div>
		<form class="spp-scan-form" method="post" enctype="multipart/form-data" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="spp_scan_zip">
			<?php wp_nonce_field( 'spp_scan_zip' ); ?>
			<label class="spp-upload" for="spp-plugin-zip">
				<span class="dashicons dashicons-media-archive"></span>
				<strong><?php esc_html_e( 'Choose a .zip file', 'spp-ready-repo' ); ?></strong>
				<small id="spp-zip-name"><?php esc_html_e( 'The ZIP is unpacked temporarily, scanned locally, then removed.', 'spp-ready-repo' ); ?></small>
				<input id="spp-plugin-zip" type="file" name="plugin_zip" accept=".zip,application/zip" required>
			</label>
			<div class="spp-choice-row" role="radiogroup" aria-label="<?php esc_attr_e( 'ZIP scan depth', 'spp-ready-repo' ); ?>">
				<label class="spp-choice"><input type="radio" name="scan_type" value="full" checked><span><strong><?php esc_html_e( 'Full scan', 'spp-ready-repo' ); ?></strong><small><?php esc_html_e( 'Best choice before a WordPress.org submission.', 'spp-ready-repo' ); ?></small></span></label>
				<label class="spp-choice"><input type="radio" name="scan_type" value="quick"><span><strong><?php esc_html_e( 'Quick scan', 'spp-ready-repo' ); ?></strong><small><?php esc_html_e( 'A faster release-blocker check.', 'spp-ready-repo' ); ?></small></span></label>
			</div>
			<button class="spp-button spp-button-secondary" type="submit"><span class="dashicons dashicons-visibility"></span><?php esc_html_e( 'Scan release ZIP', 'spp-ready-repo' ); ?></button>
		</form>
	</div>
</section>

<section class="spp-card spp-coverage-card">
	<div class="spp-section-heading"><div><span class="spp-eyebrow"><?php esc_html_e( 'What the full scan covers', 'spp-ready-repo' ); ?></span><h2><?php esc_html_e( 'One report, organized by what you need to fix', 'spp-ready-repo' ); ?></h2></div></div>
	<div class="spp-coverage-grid">
		<?php
		$coverage = array(
			array( 'shield', __( 'Security', 'spp-ready-repo' ), __( 'Request data, SQL, REST permissions, AJAX, risky execution and secrets.', 'spp-ready-repo' ) ),
			array( 'wordpress', __( 'Repository readiness', 'spp-ready-repo' ), __( 'Headers, readme, licensing signals, naming, packaging and release metadata.', 'spp-ready-repo' ) ),
			array( 'performance', __( 'Performance', 'spp-ready-repo' ), __( 'Potentially unbounded queries, blocking work, remote requests and expensive patterns.', 'spp-ready-repo' ) ),
			array( 'editor-code', __( 'Code quality', 'spp-ready-repo' ), __( 'Deprecated or fragile patterns, hardcoded paths and development leftovers.', 'spp-ready-repo' ) ),
			array( 'update', __( 'Compatibility', 'spp-ready-repo' ), __( 'Declared PHP support compared with language features used in the source.', 'spp-ready-repo' ) ),
			array( 'translation', __( 'Dependencies & i18n', 'spp-ready-repo' ), __( 'Composer/npm metadata, text-domain consistency and translation patterns.', 'spp-ready-repo' ) ),
		);
		foreach ( $coverage as $item ) : ?>
			<div class="spp-coverage-item"><span class="dashicons dashicons-<?php echo esc_attr( $item[0] ); ?>"></span><div><strong><?php echo esc_html( $item[1] ); ?></strong><p><?php echo esc_html( $item[2] ); ?></p></div></div>
		<?php endforeach; ?>
	</div>
</section>

<section class="spp-card">
	<div class="spp-section-heading"><div><span class="spp-eyebrow"><?php esc_html_e( 'Recent activity', 'spp-ready-repo' ); ?></span><h2><?php esc_html_e( 'Latest scans', 'spp-ready-repo' ); ?></h2></div><a class="spp-text-link" href="<?php echo esc_url( admin_url( 'admin.php?page=spp-ready-repo-history' ) ); ?>"><?php esc_html_e( 'View all history', 'spp-ready-repo' ); ?> <span class="dashicons dashicons-arrow-right-alt2"></span></a></div>
	<?php if ( empty( $recent ) ) : ?>
		<div class="spp-empty"><span class="dashicons dashicons-chart-area"></span><h3><?php esc_html_e( 'No scans yet', 'spp-ready-repo' ); ?></h3><p><?php esc_html_e( 'Your scan history and progress comparisons will appear here.', 'spp-ready-repo' ); ?></p></div>
	<?php else : ?>
		<div class="spp-table-wrap">
			<table class="spp-table spp-responsive-table">
				<thead>
					<tr>
						<th scope="col"><?php esc_html_e( 'Plugin', 'spp-ready-repo' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Status', 'spp-ready-repo' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Score', 'spp-ready-repo' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Blockers', 'spp-ready-repo' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Scanned', 'spp-ready-repo' ); ?></th>
						<th scope="col"><span class="screen-reader-text"><?php esc_html_e( 'Action', 'spp-ready-repo' ); ?></span></th>
					</tr>
				</thead>
				<tbody>
				<?php foreach ( $recent as $row ) :
					$labels = array( 'ready' => __( 'Ready', 'spp-ready-repo' ), 'review' => __( 'Review', 'spp-ready-repo' ), 'not-ready' => __( 'Not ready', 'spp-ready-repo' ) ); ?>
					<tr>
						<td data-label="<?php esc_attr_e( 'Plugin', 'spp-ready-repo' ); ?>"><strong><?php echo esc_html( $row['plugin_name'] ); ?></strong><small><?php echo esc_html( $row['plugin_version'] ? 'v' . $row['plugin_version'] : $row['plugin_slug'] ); ?></small></td>
						<td data-label="<?php esc_attr_e( 'Status', 'spp-ready-repo' ); ?>"><span class="spp-status spp-status-<?php echo esc_attr( $row['readiness_status'] ); ?>"><?php echo esc_html( $labels[ $row['readiness_status'] ] ); ?></span></td>
						<td data-label="<?php esc_attr_e( 'Score', 'spp-ready-repo' ); ?>"><strong><?php echo esc_html( round( (float) $row['score'] ) ); ?></strong>/100</td>
						<td data-label="<?php esc_attr_e( 'Blockers', 'spp-ready-repo' ); ?>"><?php echo absint( $row['blocker_count'] ); ?></td>
						<td data-label="<?php esc_attr_e( 'Scanned', 'spp-ready-repo' ); ?>"><?php echo esc_html( human_time_diff( strtotime( $row['created_at'] ), current_time( 'timestamp' ) ) ); ?> <?php esc_html_e( 'ago', 'spp-ready-repo' ); ?></td>
						<td class="spp-table-action" data-label="<?php esc_attr_e( 'Action', 'spp-ready-repo' ); ?>"><a class="spp-icon-link" href="<?php echo esc_url( admin_url( 'admin.php?page=spp-ready-repo&view=scan&scan_id=' . absint( $row['id'] ) ) ); ?>" aria-label="<?php esc_attr_e( 'Open scan', 'spp-ready-repo' ); ?>"><span class="dashicons dashicons-arrow-right-alt2"></span></a></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		</div>
	<?php endif; ?>
</section>
