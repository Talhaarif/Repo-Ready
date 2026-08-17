<?php
/** Settings view. */
if ( ! defined( 'ABSPATH' ) ) { exit; }
?>
<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
	<input type="hidden" name="action" value="spp_save_settings">
	<?php wp_nonce_field( 'spp_save_settings' ); ?>
	<div class="spp-settings-layout">
		<section class="spp-card">
			<div class="spp-section-heading"><div><span class="spp-eyebrow"><?php esc_html_e( 'Scan limits', 'spp-ready-repo' ); ?></span><h2><?php esc_html_e( 'Balance depth and server resources', 'spp-ready-repo' ); ?></h2></div></div>
			<div class="spp-settings-grid">
				<label class="spp-setting"><span><strong><?php esc_html_e( 'Maximum text file size', 'spp-ready-repo' ); ?></strong><small><?php esc_html_e( 'Larger files are still counted for packaging checks but their contents are not parsed.', 'spp-ready-repo' ); ?></small></span><div class="spp-number-field"><input type="number" min="64" max="10240" name="max_file_kb" value="<?php echo absint( $settings['max_file_kb'] ); ?>"><span>KB</span></div></label>
				<label class="spp-setting"><span><strong><?php esc_html_e( 'Maximum files per scan', 'spp-ready-repo' ); ?></strong><small><?php esc_html_e( 'A safety limit for unusually large plugin trees.', 'spp-ready-repo' ); ?></small></span><input class="spp-number-input" type="number" min="100" max="20000" name="max_files" value="<?php echo absint( $settings['max_files'] ); ?>"></label>
				<label class="spp-setting"><span><strong><?php esc_html_e( 'Scans kept in history', 'spp-ready-repo' ); ?></strong><small><?php esc_html_e( 'Older scan reports are removed automatically; saved decisions are kept.', 'spp-ready-repo' ); ?></small></span><input class="spp-number-input" type="number" min="5" max="200" name="history_limit" value="<?php echo absint( $settings['history_limit'] ); ?>"></label>
			</div>
		</section>
		<section class="spp-card">
			<div class="spp-section-heading"><div><span class="spp-eyebrow"><?php esc_html_e( 'What to inspect', 'spp-ready-repo' ); ?></span><h2><?php esc_html_e( 'Content options', 'spp-ready-repo' ); ?></h2></div></div>
			<div class="spp-toggle-list">
				<label class="spp-toggle-row"><span><strong><?php esc_html_e( 'Scan Composer vendor files', 'spp-ready-repo' ); ?></strong><small><?php esc_html_e( 'Useful for the exact release package, but scanning large bundled libraries takes more time.', 'spp-ready-repo' ); ?></small></span><input type="checkbox" name="scan_vendor" value="1" <?php checked( $settings['scan_vendor'] ); ?>><i></i></label>
				<label class="spp-toggle-row"><span><strong><?php esc_html_e( 'Scan minified JavaScript and CSS', 'spp-ready-repo' ); ?></strong><small><?php esc_html_e( 'Off by default because minified files create noisy source-level findings.', 'spp-ready-repo' ); ?></small></span><input type="checkbox" name="scan_minified" value="1" <?php checked( $settings['scan_minified'] ); ?>><i></i></label>
				<label class="spp-toggle-row"><span><strong><?php esc_html_e( 'Detect possible secrets', 'spp-ready-repo' ); ?></strong><small><?php esc_html_e( 'Looks for private keys and credential-like values. Matched secret values are redacted in reports.', 'spp-ready-repo' ); ?></small></span><input type="checkbox" name="secret_detection" value="1" <?php checked( $settings['secret_detection'] ); ?>><i></i></label>
				<label class="spp-toggle-row"><span><strong><?php esc_html_e( 'Flag development-only files', 'spp-ready-repo' ); ?></strong><small><?php esc_html_e( 'Highlights build/test configuration that may not belong in a production release ZIP.', 'spp-ready-repo' ); ?></small></span><input type="checkbox" name="development_files" value="1" <?php checked( $settings['development_files'] ); ?>><i></i></label>
			</div>
		</section>
		<section class="spp-card spp-privacy-card"><span class="dashicons dashicons-privacy"></span><div><h3><?php esc_html_e( 'Local-first by design', 'spp-ready-repo' ); ?></h3><p><?php esc_html_e( 'SPP Ready Repo does not require an account or external API. Plugin source is analyzed on your server. Scan findings are stored in WordPress tables using your site prefix plus spp_.', 'spp-ready-repo' ); ?></p></div></section>
		<div class="spp-form-actions"><button type="submit" class="spp-button spp-button-primary"><span class="dashicons dashicons-saved"></span><?php esc_html_e( 'Save settings', 'spp-ready-repo' ); ?></button></div>
	</div>
</form>
