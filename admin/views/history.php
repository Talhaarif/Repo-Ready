<?php
/** History view. */
if ( ! defined( 'ABSPATH' ) ) { exit; }
?>
<section class="spp-card">
	<div class="spp-section-heading"><div><span class="spp-eyebrow"><?php esc_html_e( 'V1.5 regression tracking', 'spp-ready-repo' ); ?></span><h2><?php esc_html_e( 'Every saved scan', 'spp-ready-repo' ); ?></h2><p><?php esc_html_e( 'Open a scan to compare it with the previous scan of the same plugin.', 'spp-ready-repo' ); ?></p></div><a class="spp-button spp-button-primary spp-button-small" href="<?php echo esc_url( admin_url( 'admin.php?page=spp-ready-repo' ) ); ?>"><span class="dashicons dashicons-search"></span><?php esc_html_e( 'New scan', 'spp-ready-repo' ); ?></a></div>
	<?php if ( empty( $scans ) ) : ?>
		<div class="spp-empty"><span class="dashicons dashicons-backup"></span><h3><?php esc_html_e( 'History starts after your first scan', 'spp-ready-repo' ); ?></h3><p><?php esc_html_e( 'Run a full scan to establish a baseline for future comparisons.', 'spp-ready-repo' ); ?></p></div>
	<?php else : ?>
	<div class="spp-table-wrap">
		<table class="spp-table spp-history-table spp-responsive-table">
			<thead>
				<tr>
					<th scope="col"><?php esc_html_e( 'ID', 'spp-ready-repo' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Plugin', 'spp-ready-repo' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Source', 'spp-ready-repo' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Scan', 'spp-ready-repo' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Status', 'spp-ready-repo' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Score', 'spp-ready-repo' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Critical / High', 'spp-ready-repo' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Date', 'spp-ready-repo' ); ?></th>
					<th scope="col"><span class="screen-reader-text"><?php esc_html_e( 'Action', 'spp-ready-repo' ); ?></span></th>
				</tr>
			</thead>
			<tbody>
			<?php foreach ( $scans as $row ) :
				$labels      = array( 'ready' => __( 'Ready', 'spp-ready-repo' ), 'review' => __( 'Review', 'spp-ready-repo' ), 'not-ready' => __( 'Not ready', 'spp-ready-repo' ) );
				$scan_labels = array( 'full' => __( 'Full', 'spp-ready-repo' ), 'quick' => __( 'Quick', 'spp-ready-repo' ) ); ?>
				<tr>
					<td class="spp-muted" data-label="<?php esc_attr_e( 'ID', 'spp-ready-repo' ); ?>">#<?php echo absint( $row['id'] ); ?></td>
					<td data-label="<?php esc_attr_e( 'Plugin', 'spp-ready-repo' ); ?>"><strong><?php echo esc_html( $row['plugin_name'] ); ?></strong><small><?php echo esc_html( $row['plugin_version'] ? 'v' . $row['plugin_version'] : $row['plugin_slug'] ); ?></small></td>
					<td data-label="<?php esc_attr_e( 'Source', 'spp-ready-repo' ); ?>"><span class="spp-soft-pill"><?php echo esc_html( 'zip' === $row['source_type'] ? __( 'Release ZIP', 'spp-ready-repo' ) : __( 'Installed', 'spp-ready-repo' ) ); ?></span></td>
					<td data-label="<?php esc_attr_e( 'Scan', 'spp-ready-repo' ); ?>"><?php echo esc_html( isset( $scan_labels[ $row['scan_type'] ] ) ? $scan_labels[ $row['scan_type'] ] : $row['scan_type'] ); ?></td>
					<td data-label="<?php esc_attr_e( 'Status', 'spp-ready-repo' ); ?>"><span class="spp-status spp-status-<?php echo esc_attr( $row['readiness_status'] ); ?>"><?php echo esc_html( $labels[ $row['readiness_status'] ] ); ?></span></td>
					<td data-label="<?php esc_attr_e( 'Score', 'spp-ready-repo' ); ?>"><strong><?php echo esc_html( round( (float) $row['score'] ) ); ?></strong>/100</td>
					<td data-label="<?php esc_attr_e( 'Critical / High', 'spp-ready-repo' ); ?>"><strong><?php echo absint( $row['critical_count'] ); ?></strong> / <?php echo absint( $row['high_count'] ); ?></td>
					<td data-label="<?php esc_attr_e( 'Date', 'spp-ready-repo' ); ?>"><?php echo esc_html( mysql2date( 'M j, Y H:i', $row['created_at'] ) ); ?></td>
					<td class="spp-table-action" data-label="<?php esc_attr_e( 'Action', 'spp-ready-repo' ); ?>"><a class="spp-icon-link" href="<?php echo esc_url( admin_url( 'admin.php?page=spp-ready-repo&view=scan&scan_id=' . absint( $row['id'] ) ) ); ?>" aria-label="<?php esc_attr_e( 'Open scan', 'spp-ready-repo' ); ?>"><span class="dashicons dashicons-arrow-right-alt2"></span></a></td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
	</div>
	<?php endif; ?>
</section>
