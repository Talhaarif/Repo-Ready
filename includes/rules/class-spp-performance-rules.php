<?php
/**
 * Context-aware performance checks.
 *
 * @package SPP_Ready_Repo
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class SPP_Performance_Rules implements SPP_Rule_Interface {

	/** {@inheritDoc} */
	public function get_id() {
		return 'SPP.PERF.Contextual';
	}

	/** {@inheritDoc} */
	public function scan_file( array $file, array $scan ) {
		if ( ! in_array( $file['extension'], array( 'php', 'inc', 'phtml' ), true ) ) {
			return array();
		}
		$content  = $file['content'];
		$relative = $file['relative'];
		$findings = array();

		$this->scan_remote_requests_on_hot_hooks( $findings, $content, $relative, $scan );
		$this->scan_queries_in_loops( $findings, $content, $relative, $scan );
		$this->scan_meta_in_loops( $findings, $content, $relative, $scan );
		$this->scan_cron_registration( $findings, $content, $relative, $scan );

		return $findings;
	}

	/** Remote requests in frequently executed hooks. */
	private function scan_remote_requests_on_hot_hooks( array &$findings, $content, $relative, array $scan ) {
		if ( ! preg_match_all( '/add_action\s*\(\s*["\'](init|admin_init|wp_loaded|template_redirect|wp_enqueue_scripts|admin_enqueue_scripts)["\']\s*,\s*["\']([A-Za-z_][A-Za-z0-9_]*)["\']\s*\)/i', $content, $matches, PREG_OFFSET_CAPTURE ) ) {
			return;
		}
		foreach ( $matches[1] as $i => $hook_match ) {
			$callback = $matches[2][ $i ][0];
			$body     = $this->find_function_body( $content, $callback );
			if ( '' === $body || ! preg_match( '/\bwp_remote_(?:get|post|request|head)\s*\(/i', $body ) ) {
				continue;
			}
			$line = SPP_Utils::line_from_offset( $content, $hook_match[1] );
			$findings[] = $this->finding(
				$scan, 'SPP.PERF.RemoteOnHotHook', 'high',
				__( 'Remote request runs on a frequently executed hook', 'spp-ready-repo' ),
				sprintf(
					/* translators: %s: WordPress hook name. */
					__( 'The callback attached to %s appears to perform an outbound HTTP request. This can make normal page loads depend on another server.', 'spp-ready-repo' ),
					$hook_match[0]
				),
				$relative, $line, SPP_Utils::snippet( $content, $line ),
				__( 'Cache stable responses, set short timeouts, and move non-essential synchronization to cron or another asynchronous process.', 'spp-ready-repo' )
			);
		}
	}

	/** Database calls inside bounded code windows that start with a loop. */
	private function scan_queries_in_loops( array &$findings, $content, $relative, array $scan ) {
		$pattern = '/\b(?:foreach|for|while)\s*\([^\)]*\)\s*\{(?:(?!\n\s*\}).){0,2500}?\$wpdb\s*->\s*(?:query|get_results|get_row|get_var|get_col)\s*\(/is';
		if ( preg_match_all( $pattern, $content, $matches, PREG_OFFSET_CAPTURE ) ) {
			foreach ( array_slice( $matches[0], 0, 3 ) as $match ) {
				$line = SPP_Utils::line_from_offset( $content, $match[1] );
				$findings[] = $this->finding( $scan, 'SPP.PERF.DatabaseQueryInLoop', 'high', __( 'Database query may run inside a loop', 'spp-ready-repo' ), __( 'Repeated database queries inside loops can turn a small task into hundreds or thousands of queries as data grows.', 'spp-ready-repo' ), $relative, $line, SPP_Utils::snippet( $content, $line ), __( 'Fetch needed data in bulk before the loop, use a join or IN query where appropriate, or cache reusable results.', 'spp-ready-repo' ) );
			}
		}
	}

	/** Common WordPress lookups inside loops. */
	private function scan_meta_in_loops( array &$findings, $content, $relative, array $scan ) {
		$pattern = '/\b(?:foreach|for|while)\s*\([^\)]*\)\s*\{(?:(?!\n\s*\}).){0,2000}?\b(?:get_post_meta|get_user_meta|get_term_meta|get_option)\s*\(/is';
		if ( preg_match( $pattern, $content, $match, PREG_OFFSET_CAPTURE ) ) {
			$line = SPP_Utils::line_from_offset( $content, $match[0][1] );
			$findings[] = $this->finding( $scan, 'SPP.PERF.LookupInLoop', 'medium', __( 'Repeated WordPress lookup may run inside a loop', 'spp-ready-repo' ), __( 'Repeated metadata or option lookups can become expensive in large loops, especially when caches are cold or values are not primed.', 'spp-ready-repo' ), $relative, $line, SPP_Utils::snippet( $content, $line ), __( 'Review whether values can be prefetched, cached, or moved outside the loop. Some WordPress APIs are cached, so treat this as a performance review item rather than an automatic defect.', 'spp-ready-repo' ) );
		}
	}

	/** Scheduling on normal requests without an obvious guard. */
	private function scan_cron_registration( array &$findings, $content, $relative, array $scan ) {
		if ( preg_match_all( '/\bwp_schedule_(?:event|single_event)\s*\(/i', $content, $matches, PREG_OFFSET_CAPTURE ) ) {
			foreach ( array_slice( $matches[0], 0, 3 ) as $match ) {
				$line   = SPP_Utils::line_from_offset( $content, $match[1] );
				$before = substr( $content, max( 0, $match[1] - 900 ), 900 );
				if ( false !== strpos( $before, 'wp_next_scheduled' ) || false !== strpos( $before, 'register_activation_hook' ) ) {
					continue;
				}
				$findings[] = $this->finding( $scan, 'SPP.PERF.CronScheduleGuard', 'medium', __( 'Cron event may be scheduled repeatedly', 'spp-ready-repo' ), __( 'A scheduling call was found without an obvious nearby wp_next_scheduled() or activation guard.', 'spp-ready-repo' ), $relative, $line, SPP_Utils::snippet( $content, $line ), __( 'Before scheduling a recurring event, confirm it is not already scheduled. Prefer activation or a controlled upgrade path for initial registration.', 'spp-ready-repo' ) );
			}
		}
	}

	/** Best-effort same-file function extraction. */
	private function find_function_body( $content, $name ) {
		if ( ! preg_match( '/function\s+' . preg_quote( $name, '/' ) . '\s*\([^\)]*\)\s*\{/i', $content, $match, PREG_OFFSET_CAPTURE ) ) {
			return '';
		}
		$start = $match[0][1] + strlen( $match[0][0] );
		$depth = 1;
		$len = strlen( $content );
		for ( $i = $start; $i < $len; $i++ ) {
			if ( '{' === $content[ $i ] ) { $depth++; }
			if ( '}' === $content[ $i ] ) {
				$depth--;
				if ( 0 === $depth ) { return substr( $content, $start, $i - $start ); }
			}
		}
		return substr( $content, $start, 5000 );
	}

	/** Finding builder. */
	private function finding( array $scan, $rule_id, $severity, $title, $message, $file, $line, $snippet, $recommendation ) {
		return new SPP_Finding(
			array(
				'rule_id' => $rule_id,
				'category' => 'performance',
				'severity' => $severity,
				'repo_impact' => 'advisory',
				'title' => $title,
				'message' => $message,
				'file_path' => $file,
				'line' => $line,
				'code_snippet' => $snippet,
				'recommendation' => $recommendation,
				'docs_url' => 'https://developer.wordpress.org/apis/transients/',
				'fingerprint' => SPP_Utils::fingerprint( $scan['plugin_slug'], $rule_id, $file, $snippet ),
			)
		);
	}
}
