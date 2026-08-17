<?php
/**
 * WordPress admin application.
 *
 * @package SPP_Ready_Repo
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class SPP_Admin {

	/** @var SPP_Admin|null */
	private static $instance = null;

	/** Get singleton. */
	public static function instance() {
		if ( null === self::$instance ) { self::$instance = new self(); }
		return self::$instance;
	}

	/** Constructor. */
	private function __construct() {
		add_action( 'admin_menu', array( $this, 'admin_menu' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_filter( 'plugin_action_links_' . SPP_READY_REPO_BASENAME, array( $this, 'plugin_links' ) );
		add_action( 'admin_post_spp_run_scan', array( $this, 'handle_run_scan' ) );
		add_action( 'admin_post_spp_scan_zip', array( $this, 'handle_scan_zip' ) );
		add_action( 'admin_post_spp_set_decision', array( $this, 'handle_set_decision' ) );
		add_action( 'admin_post_spp_save_settings', array( $this, 'handle_save_settings' ) );
		add_action( 'admin_post_spp_export_report', array( $this, 'handle_export_report' ) );
	}

	/** Menu registration. */
	public function admin_menu() {
		$cap = 'activate_plugins';
		add_menu_page( __( 'SPP Ready Repo', 'spp-ready-repo' ), __( 'SPP Ready Repo', 'spp-ready-repo' ), $cap, 'spp-ready-repo', array( $this, 'render_dashboard' ), 'dashicons-shield-alt', 58 );
		add_submenu_page( 'spp-ready-repo', __( 'Dashboard', 'spp-ready-repo' ), __( 'Dashboard', 'spp-ready-repo' ), $cap, 'spp-ready-repo', array( $this, 'render_dashboard' ) );
		add_submenu_page( 'spp-ready-repo', __( 'Scan History', 'spp-ready-repo' ), __( 'Scan History', 'spp-ready-repo' ), $cap, 'spp-ready-repo-history', array( $this, 'render_history' ) );
		add_submenu_page( 'spp-ready-repo', __( 'Settings', 'spp-ready-repo' ), __( 'Settings', 'spp-ready-repo' ), $cap, 'spp-ready-repo-settings', array( $this, 'render_settings' ) );
	}

	/** Admin assets. */
	public function enqueue_assets( $hook ) {
		$page = $this->query_arg( 'page', 'key' );
		if ( false === strpos( $hook, 'spp-ready-repo' ) && ( empty( $page ) || 0 !== strpos( $page, 'spp-ready-repo' ) ) ) {
			return;
		}
		wp_enqueue_style( 'spp-ready-repo-admin', SPP_READY_REPO_URL . 'assets/css/admin.css', array(), SPP_READY_REPO_VERSION );
		wp_enqueue_script( 'spp-ready-repo-admin', SPP_READY_REPO_URL . 'assets/js/admin.js', array(), SPP_READY_REPO_VERSION, true );
	}

	/** Plugin row links. */
	public function plugin_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( admin_url( 'admin.php?page=spp-ready-repo' ) ) . '">' . esc_html__( 'Run a scan', 'spp-ready-repo' ) . '</a>' );
		return $links;
	}

	/** Dashboard router. */
	public function render_dashboard() {
		$this->guard();
		$view = $this->query_arg( 'view', 'key' );
		if ( 'scan' === $view ) { $this->render_scan(); return; }
		if ( 'compare' === $view ) { $this->render_compare(); return; }

		require_once ABSPATH . 'wp-admin/includes/plugin.php';
		$plugins = get_plugins();
		$recent  = SPP_Repository::get_recent_scans( 6 );
		$this->page_start( __( 'Plugin readiness made clear', 'spp-ready-repo' ), __( 'Scan an installed plugin or a release ZIP. SPP Ready Repo explains what needs attention, why it matters, and what to do next.', 'spp-ready-repo' ), 'dashboard' );
		$this->render_notice();
		include SPP_READY_REPO_DIR . 'admin/views/dashboard.php';
		$this->page_end();
	}

	/** History screen. */
	public function render_history() {
		$this->guard();
		$scans = SPP_Repository::get_recent_scans( 100 );
		$this->page_start( __( 'Scan history', 'spp-ready-repo' ), __( 'Track progress over time and spot regressions introduced between plugin versions.', 'spp-ready-repo' ), 'history' );
		$this->render_notice();
		include SPP_READY_REPO_DIR . 'admin/views/history.php';
		$this->page_end();
	}

	/** Settings screen. */
	public function render_settings() {
		$this->guard();
		$settings = wp_parse_args( get_option( 'spp_ready_repo_settings', array() ), array( 'max_file_kb' => 1024, 'max_files' => 5000, 'scan_vendor' => 1, 'scan_minified' => 0, 'secret_detection' => 1, 'history_limit' => 50, 'development_files' => 1 ) );
		$this->page_start( __( 'Scanner settings', 'spp-ready-repo' ), __( 'Tune scan depth without changing the plugin being reviewed. Source code stays on this WordPress site.', 'spp-ready-repo' ), 'settings' );
		$this->render_notice();
		include SPP_READY_REPO_DIR . 'admin/views/settings.php';
		$this->page_end();
	}

	/** Scan details. */
	private function render_scan() {
		$scan_id = absint( $this->query_arg( 'scan_id', 'raw' ) );
		$scan    = SPP_Repository::get_scan( $scan_id );
		if ( ! $scan ) { wp_die( esc_html__( 'That scan could not be found.', 'spp-ready-repo' ) ); }

		$filters = array(
			'severity' => $this->query_arg( 'severity', 'key' ),
			'category' => $this->query_arg( 'category', 'key' ),
			'status'   => $this->query_arg( 'status', 'key' ),
			'search'   => $this->query_arg( 's', 'text' ),
		);
		$findings = SPP_Repository::get_findings( $scan_id, $filters );
		$all_findings = SPP_Repository::get_findings( $scan_id, array( 'limit' => 2000 ) );
		$previous = SPP_Repository::get_previous_scan( $scan );
		$category_scores = $this->category_scores( $all_findings );
		$subtitle = sprintf(
			/* translators: 1: scan ID, 2: scan type, 3: scan date and time. */
			__( 'Scan #%1$d · %2$s · %3$s', 'spp-ready-repo' ),
			$scan_id,
			ucfirst( $scan['scan_type'] ),
			mysql2date( 'M j, Y H:i', $scan['created_at'] )
		);
		$this->page_start( $scan['plugin_name'], $subtitle, 'scan' );
		$this->render_notice();
		include SPP_READY_REPO_DIR . 'admin/views/scan.php';
		$this->page_end();
	}

	/** Comparison. */
	private function render_compare() {
		$old_id = absint( $this->query_arg( 'old', 'raw' ) );
		$new_id = absint( $this->query_arg( 'new', 'raw' ) );
		$old = SPP_Repository::get_scan( $old_id );
		$new = SPP_Repository::get_scan( $new_id );
		if ( ! $old || ! $new || $old['plugin_slug'] !== $new['plugin_slug'] ) {
			wp_die( esc_html__( 'Choose two scans from the same plugin to compare.', 'spp-ready-repo' ) );
		}
		$comparison = SPP_Repository::compare_scans( $old_id, $new_id );
		$subtitle = sprintf(
			/* translators: 1: plugin name, 2: older scan ID, 3: newer scan ID. */
			__( '%1$s: scan #%2$d → scan #%3$d', 'spp-ready-repo' ),
			$new['plugin_name'],
			$old_id,
			$new_id
		);
		$this->page_start( __( 'Compare scans', 'spp-ready-repo' ), $subtitle, 'history' );
		include SPP_READY_REPO_DIR . 'admin/views/compare.php';
		$this->page_end();
	}

	/** Installed scan handler. */
	public function handle_run_scan() {
		$this->guard();
		check_admin_referer( 'spp_run_scan' );
		$plugin = isset( $_POST['plugin'] ) ? sanitize_text_field( wp_unslash( $_POST['plugin'] ) ) : '';
		$type   = isset( $_POST['scan_type'] ) && 'quick' === sanitize_key( wp_unslash( $_POST['scan_type'] ) ) ? 'quick' : 'full';
		$scanner = new SPP_Scanner();
		$result  = $scanner->scan_installed( $plugin, $type );
		if ( is_wp_error( $result ) ) { $this->redirect_error( $result->get_error_message() ); }
		wp_safe_redirect( admin_url( 'admin.php?page=spp-ready-repo&view=scan&scan_id=' . absint( $result ) . '&spp_notice=scan-complete' ) );
		exit;
	}

	/** ZIP scan handler. */
	public function handle_scan_zip() {
		$this->guard();
		check_admin_referer( 'spp_scan_zip' );
		if ( empty( $_FILES['plugin_zip']['name'] ) || empty( $_FILES['plugin_zip']['tmp_name'] ) ) {
			$this->redirect_error( __( 'Choose a plugin ZIP to scan.', 'spp-ready-repo' ) );
		}
		$name = sanitize_file_name( wp_unslash( $_FILES['plugin_zip']['name'] ) );
		if ( 'zip' !== strtolower( pathinfo( $name, PATHINFO_EXTENSION ) ) ) {
			$this->redirect_error( __( 'Only .zip plugin packages can be scanned here.', 'spp-ready-repo' ) );
		}
		require_once ABSPATH . 'wp-admin/includes/file.php';
		$upload = wp_handle_upload( $_FILES['plugin_zip'], array( 'test_form' => false ) );
		if ( isset( $upload['error'] ) ) { $this->redirect_error( $upload['error'] ); }

		$type    = isset( $_POST['scan_type'] ) && 'quick' === sanitize_key( wp_unslash( $_POST['scan_type'] ) ) ? 'quick' : 'full';
		$scanner = new SPP_Scanner();
		$result  = $scanner->scan_zip( $upload['file'], $name, $type );
		wp_delete_file( $upload['file'] );
		if ( is_wp_error( $result ) ) { $this->redirect_error( $result->get_error_message() ); }
		wp_safe_redirect( admin_url( 'admin.php?page=spp-ready-repo&view=scan&scan_id=' . absint( $result ) . '&spp_notice=scan-complete' ) );
		exit;
	}

	/** Finding decision handler. */
	public function handle_set_decision() {
		$this->guard();
		$finding_id = isset( $_POST['finding_id'] ) ? absint( $_POST['finding_id'] ) : 0;
		$scan_id    = isset( $_POST['scan_id'] ) ? absint( $_POST['scan_id'] ) : 0;
		check_admin_referer( 'spp_decision_' . $finding_id );
		$status = isset( $_POST['status'] ) ? sanitize_key( wp_unslash( $_POST['status'] ) ) : 'open';
		$note   = isset( $_POST['note'] ) ? sanitize_textarea_field( wp_unslash( $_POST['note'] ) ) : '';
		$result = SPP_Repository::set_decision( $finding_id, $status, $note );
		if ( is_wp_error( $result ) ) { $this->redirect_error( $result->get_error_message(), $scan_id ); }
		wp_safe_redirect( admin_url( 'admin.php?page=spp-ready-repo&view=scan&scan_id=' . $scan_id . '&spp_notice=decision-saved' ) );
		exit;
	}

	/** Settings handler. */
	public function handle_save_settings() {
		$this->guard();
		check_admin_referer( 'spp_save_settings' );
		$settings = array(
			'max_file_kb'       => isset( $_POST['max_file_kb'] ) ? min( 10240, max( 64, absint( $_POST['max_file_kb'] ) ) ) : 1024,
			'max_files'         => isset( $_POST['max_files'] ) ? min( 20000, max( 100, absint( $_POST['max_files'] ) ) ) : 5000,
			'history_limit'     => isset( $_POST['history_limit'] ) ? min( 200, max( 5, absint( $_POST['history_limit'] ) ) ) : 50,
			'scan_vendor'       => isset( $_POST['scan_vendor'] ) ? 1 : 0,
			'scan_minified'     => isset( $_POST['scan_minified'] ) ? 1 : 0,
			'secret_detection'  => isset( $_POST['secret_detection'] ) ? 1 : 0,
			'development_files' => isset( $_POST['development_files'] ) ? 1 : 0,
		);
		update_option( 'spp_ready_repo_settings', $settings );
		wp_safe_redirect( admin_url( 'admin.php?page=spp-ready-repo-settings&spp_notice=settings-saved' ) );
		exit;
	}

	/** Report export handler. */
	public function handle_export_report() {
		$this->guard();
		$scan_id = isset( $_GET['scan_id'] ) ? absint( $_GET['scan_id'] ) : 0;
		$format  = isset( $_GET['format'] ) ? sanitize_key( wp_unslash( $_GET['format'] ) ) : 'json';
		check_admin_referer( 'spp_export_' . $scan_id );
		SPP_Reports::stream( $scan_id, $format );
	}

	/** Common page header. */
	private function page_start( $title, $subtitle, $active = 'dashboard' ) {
		?>
		<div class="wrap spp-app">
			<header class="spp-topbar">
				<div class="spp-brand"><span class="spp-brand-mark">S</span><div><strong>SPP Ready Repo</strong><span><?php esc_html_e( 'Plugin release confidence', 'spp-ready-repo' ); ?></span></div></div>
				<nav class="spp-nav" aria-label="<?php esc_attr_e( 'SPP Ready Repo navigation', 'spp-ready-repo' ); ?>">
					<a class="<?php echo 'dashboard' === $active ? 'is-active' : ''; ?>" href="<?php echo esc_url( admin_url( 'admin.php?page=spp-ready-repo' ) ); ?>"><?php esc_html_e( 'Dashboard', 'spp-ready-repo' ); ?></a>
					<a class="<?php echo 'history' === $active ? 'is-active' : ''; ?>" href="<?php echo esc_url( admin_url( 'admin.php?page=spp-ready-repo-history' ) ); ?>"><?php esc_html_e( 'History', 'spp-ready-repo' ); ?></a>
					<a class="<?php echo 'settings' === $active ? 'is-active' : ''; ?>" href="<?php echo esc_url( admin_url( 'admin.php?page=spp-ready-repo-settings' ) ); ?>"><?php esc_html_e( 'Settings', 'spp-ready-repo' ); ?></a>
				</nav>
			</header>
			<section class="spp-page-heading"><div><h1><?php echo esc_html( $title ); ?></h1><p><?php echo esc_html( $subtitle ); ?></p></div><span class="spp-local-badge"><span class="dashicons dashicons-lock"></span><?php esc_html_e( 'Local scan', 'spp-ready-repo' ); ?> <span class="spp-tooltip" tabindex="0" aria-label="<?php esc_attr_e( 'Plugin source is analyzed on this WordPress site. SPP Ready Repo does not send scanned source code to an external service.', 'spp-ready-repo' ); ?>">?</span></span></section>
		<?php
	}

	/** End page. */
	private function page_end() { echo '</div>'; }

	/** Notices. */
	private function render_notice() {
		$notice = $this->query_arg( 'spp_notice', 'key' );
		$error  = $this->query_arg( 'spp_error', 'text' );
		if ( $error ) { echo '<div class="spp-notice spp-notice-error"><span class="dashicons dashicons-warning"></span><div><strong>' . esc_html__( 'We could not complete that action.', 'spp-ready-repo' ) . '</strong><p>' . esc_html( $error ) . '</p></div></div>'; return; }
		$messages = array(
			'scan-complete'  => array( __( 'Scan complete', 'spp-ready-repo' ), __( 'The report is ready. Start with blockers, then review the higher-severity findings.', 'spp-ready-repo' ) ),
			'decision-saved' => array( __( 'Finding updated', 'spp-ready-repo' ), __( 'The decision was saved for this scan. Persistent exceptions are reused on later scans when appropriate.', 'spp-ready-repo' ) ),
			'settings-saved' => array( __( 'Settings saved', 'spp-ready-repo' ), __( 'Future scans will use the updated limits and scan options.', 'spp-ready-repo' ) ),
		);
		if ( isset( $messages[ $notice ] ) ) { echo '<div class="spp-notice spp-notice-success"><span class="dashicons dashicons-yes-alt"></span><div><strong>' . esc_html( $messages[ $notice ][0] ) . '</strong><p>' . esc_html( $messages[ $notice ][1] ) . '</p></div></div>'; }
	}

	/** Category score calculator. */
	private function category_scores( array $findings ) {
		$categories = array( 'security', 'repository', 'performance', 'code-quality', 'compatibility', 'i18n', 'dependencies', 'packaging' );
		$scores = array_fill_keys( $categories, 100 );
		$weights = array( 'critical' => 22, 'high' => 10, 'medium' => 4, 'low' => 1, 'info' => 0 );
		foreach ( $findings as $f ) {
			if ( ! isset( $scores[ $f['category'] ] ) || in_array( $f['status'], array( 'ignored', 'false-positive', 'accepted-risk', 'fixed' ), true ) ) { continue; }
			$scores[ $f['category'] ] -= isset( $weights[ $f['severity'] ] ) ? $weights[ $f['severity'] ] : 2;
		}
		foreach ( $scores as $key => $score ) { $scores[ $key ] = max( 0, min( 100, $score ) ); }
		return $scores;
	}

	/**
	 * Read a query-string value used only for admin navigation, filters, and notices.
	 *
	 * These values never mutate data; state-changing actions use their own nonce-protected
	 * admin-post handlers.
	 *
	 * @param string $name Query argument name.
	 * @param string $type Sanitizer type: key, text, or raw.
	 * @return string
	 */
	private function query_arg( $name, $type = 'text' ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only admin navigation/filter input; no state is changed here.
		$value = isset( $_GET[ $name ] ) ? wp_unslash( $_GET[ $name ] ) : '';

		if ( 'key' === $type ) {
			return sanitize_key( $value );
		}
		if ( 'raw' === $type ) {
			return is_scalar( $value ) ? (string) $value : '';
		}

		return sanitize_text_field( $value );
	}

	/** Capability guard. */
	private function guard() {
		if ( ! current_user_can( 'activate_plugins' ) ) { wp_die( esc_html__( 'You do not have permission to scan plugins.', 'spp-ready-repo' ) ); }
	}

	/** Error redirect. */
	private function redirect_error( $message, $scan_id = 0 ) {
		$url = $scan_id ? admin_url( 'admin.php?page=spp-ready-repo&view=scan&scan_id=' . absint( $scan_id ) ) : admin_url( 'admin.php?page=spp-ready-repo' );
		wp_safe_redirect( add_query_arg( 'spp_error', $message, $url ) );
		exit;
	}
}
