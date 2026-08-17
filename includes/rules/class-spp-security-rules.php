<?php
/**
 * Context-aware security checks.
 *
 * @package SPP_Ready_Repo
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class SPP_Security_Rules implements SPP_Rule_Interface {

	/** {@inheritDoc} */
	public function get_id() {
		return 'SPP.SECURITY.Contextual';
	}

	/** {@inheritDoc} */
	public function scan_file( array $file, array $scan ) {
		if ( ! in_array( $file['extension'], array( 'php', 'inc', 'phtml' ), true ) ) {
			return array();
		}

		$content  = $file['content'];
		$relative = $file['relative'];
		$findings = array();

		$this->match(
			$findings,
			$content,
			$relative,
			$scan,
			'/\b(?:echo|print)\s+(?:\(?\s*)?\$_(?:GET|POST|REQUEST|COOKIE)\b/i',
			'SPP.SECURITY.DirectInputOutput',
			'security',
			'critical',
			'blocker',
			__( 'Request data is output directly', 'spp-ready-repo' ),
			__( 'Request data reaches output without an obvious context-appropriate escaping step.', 'spp-ready-repo' ),
			__( 'Validate/sanitize input when it enters the application, then escape at output with esc_html(), esc_attr(), esc_url(), wp_kses(), or another function that matches the output context.', 'spp-ready-repo' ),
			'https://developer.wordpress.org/apis/security/escaping/'
		);

		$this->match(
			$findings,
			$content,
			$relative,
			$scan,
			'/\$wpdb\s*->\s*(?:query|get_results|get_row|get_var|get_col)\s*\(\s*["\'][^"\']*\$[A-Za-z_][A-Za-z0-9_]*[^"\']*["\']/is',
			'SPP.SECURITY.UnpreparedSqlInterpolation',
			'security',
			'high',
			'blocker',
			__( 'Variable interpolated into a database query', 'spp-ready-repo' ),
			__( 'A variable appears inside SQL passed directly to $wpdb. If the value can be influenced externally, this can become SQL injection.', 'spp-ready-repo' ),
			__( 'Use $wpdb->prepare() with the correct placeholder for integers, floats, strings, or identifiers, and validate identifiers against an allow-list.', 'spp-ready-repo' ),
			'https://developer.wordpress.org/reference/classes/wpdb/prepare/'
		);

		$this->match(
			$findings,
			$content,
			$relative,
			$scan,
			'/\$wpdb\s*->\s*(?:query|get_results|get_row|get_var|get_col)\s*\([^;]{0,500}\$_(?:GET|POST|REQUEST|COOKIE)/is',
			'SPP.SECURITY.RequestInSql',
			'security',
			'critical',
			'blocker',
			__( 'Request data may reach a database query', 'spp-ready-repo' ),
			__( 'Request data appears in the same database-query expression. This needs manual review even if some sanitization is nearby.', 'spp-ready-repo' ),
			__( 'Validate the expected type first, then use $wpdb->prepare() for values. Never rely on sanitization alone as SQL escaping.', 'spp-ready-repo' ),
			'https://developer.wordpress.org/reference/classes/wpdb/prepare/'
		);

		$this->scan_rest_routes( $findings, $content, $relative, $scan );
		$this->scan_ajax_hooks( $findings, $content, $relative, $scan );
		$this->scan_admin_post_hooks( $findings, $content, $relative, $scan );
		$this->scan_superglobal_usage( $findings, $content, $relative, $scan );

		return $findings;
	}

	/**
	 * Detect REST routes missing a permission callback or intentionally public routes.
	 */
	private function scan_rest_routes( array &$findings, $content, $relative, array $scan ) {
		foreach ( $this->function_call_offsets( $content, 'register_rest_route' ) as $pos ) {
			$window = $this->extract_function_call( $content, $pos );
			if ( '' === $window ) {
				continue;
			}
			$line = SPP_Utils::line_from_offset( $content, $pos );

			if ( false === strpos( $window, 'permission_callback' ) ) {
				$findings[] = $this->finding(
					$scan, 'SPP.SECURITY.RestPermissionMissing', 'security', 'critical', 'blocker',
					__( 'REST route may be missing permission_callback', 'spp-ready-repo' ),
					__( 'A REST route registration was found without an obvious permission_callback in the registration block.', 'spp-ready-repo' ),
					$relative, $line, SPP_Utils::snippet( $content, $line ),
					__( 'Add a permission_callback that performs the exact authentication/capability decision required by the route. Public routes should declare that choice explicitly.', 'spp-ready-repo' ),
					'https://developer.wordpress.org/rest-api/extending-the-rest-api/adding-custom-endpoints/'
				);
			} elseif ( preg_match( '/["\']permission_callback["\']\s*=>\s*["\']__return_true["\']/', $window ) ) {
				$findings[] = $this->finding(
					$scan, 'SPP.SECURITY.RestPublicPermission', 'security', 'medium', 'needs-review',
					__( 'REST route is explicitly public', 'spp-ready-repo' ),
					__( 'This route uses __return_true as its permission callback. That can be correct for public data, but sensitive routes must not use it.', 'spp-ready-repo' ),
					$relative, $line, SPP_Utils::snippet( $content, $line ),
					__( 'Confirm the endpoint is intentionally public and that request parameters cannot trigger privileged actions or disclose private data.', 'spp-ready-repo' ),
					'https://developer.wordpress.org/rest-api/extending-the-rest-api/adding-custom-endpoints/'
				);
			}
		}
	}

	/**
	 * Find offsets for real global function calls, ignoring comments and string literals.
	 *
	 * @param string $content Source.
	 * @param string $function_name Function name.
	 * @return int[]
	 */
	private function function_call_offsets( $content, $function_name ) {
		$tokens  = token_get_all( $content );
		$offsets = array();
		$offset  = 0;
		$count   = count( $tokens );

		for ( $i = 0; $i < $count; $i++ ) {
			$token = $tokens[ $i ];
			$text  = is_array( $token ) ? $token[1] : $token;
			if ( is_array( $token ) && T_STRING === $token[0] && 0 === strcasecmp( $token[1], $function_name ) ) {
				$previous = null;
				for ( $p = $i - 1; $p >= 0; $p-- ) {
					$pt = $tokens[ $p ];
					if ( is_array( $pt ) && in_array( $pt[0], array( T_WHITESPACE, T_COMMENT, T_DOC_COMMENT ), true ) ) {
						continue;
					}
					$previous = $pt;
					break;
				}
				if ( ( is_array( $previous ) && in_array( $previous[0], array( T_OBJECT_OPERATOR, T_DOUBLE_COLON, T_FUNCTION ), true ) ) || '->' === $previous || '::' === $previous ) {
					$offset += strlen( $text );
					continue;
				}
				for ( $n = $i + 1; $n < $count; $n++ ) {
					$nt = $tokens[ $n ];
					if ( is_array( $nt ) && T_WHITESPACE === $nt[0] ) {
						continue;
					}
					if ( '(' === $nt ) {
						$offsets[] = $offset;
					}
					break;
				}
			}
			$offset += strlen( $text );
		}
		return $offsets;
	}

	/**
	 * Extract one function call with balanced parentheses and quoted strings.
	 *
	 * @param string $content Source.
	 * @param int    $start Function-name offset.
	 * @return string
	 */
	private function extract_function_call( $content, $start ) {
		$open = strpos( $content, '(', $start );
		if ( false === $open ) {
			return '';
		}
		$depth = 0;
		$quote = '';
		$escape = false;
		$length = strlen( $content );
		for ( $i = $open; $i < $length; $i++ ) {
			$char = $content[ $i ];
			if ( $quote ) {
				if ( $escape ) {
					$escape = false;
					continue;
				}
				if ( '\\' === $char ) {
					$escape = true;
					continue;
				}
				if ( $char === $quote ) {
					$quote = '';
				}
				continue;
			}
			if ( '\'' === $char || '"' === $char ) {
				$quote = $char;
				continue;
			}
			if ( '(' === $char ) {
				$depth++;
			} elseif ( ')' === $char ) {
				$depth--;
				if ( 0 === $depth ) {
					return substr( $content, $start, $i - $start + 1 );
				}
			}
		}
		return substr( $content, $start, min( 3000, $length - $start ) );
	}

	/**
	 * Detect AJAX callbacks and inspect simple same-file callbacks for nonce checks.
	 */
	private function scan_ajax_hooks( array &$findings, $content, $relative, array $scan ) {
		if ( ! preg_match_all( '/add_action\s*\(\s*["\'](wp_ajax(?:_nopriv)?_[^"\']+)["\']\s*,\s*["\']([A-Za-z_][A-Za-z0-9_]*)["\']\s*\)/i', $content, $matches, PREG_OFFSET_CAPTURE ) ) {
			return;
		}

		foreach ( $matches[1] as $i => $hook_match ) {
			$hook     = $hook_match[0];
			$callback = $matches[2][ $i ][0];
			$line     = SPP_Utils::line_from_offset( $content, $hook_match[1] );
			$body     = $this->find_function_body( $content, $callback );

			if ( '' !== $body && ! preg_match( '/\b(?:check_ajax_referer|wp_verify_nonce|check_admin_referer)\s*\(/i', $body ) ) {
				$findings[] = $this->finding(
					$scan, 'SPP.SECURITY.AjaxNonceMissing', 'security', 'high', 'needs-review',
					__( 'AJAX callback has no obvious nonce verification', 'spp-ready-repo' ),
					__( 'The callback registered for this AJAX action does not contain an obvious WordPress nonce check.', 'spp-ready-repo' ),
					$relative, $line, SPP_Utils::snippet( $content, $line ),
					__( 'For state-changing requests, verify a nonce with check_ajax_referer() or wp_verify_nonce(). A nonce does not replace capability checks.', 'spp-ready-repo' ),
					'https://developer.wordpress.org/reference/functions/check_ajax_referer/'
				);
			}

			if ( 0 === strpos( $hook, 'wp_ajax_nopriv_' ) && preg_match( '/(?:delete|remove|update|save|create|upload|admin|user|order|payment|settings)/i', $hook ) ) {
				$findings[] = $this->finding(
					$scan, 'SPP.SECURITY.SensitiveNoprivAjax', 'security', 'high', 'needs-review',
					__( 'Sensitive-looking AJAX action is available to logged-out visitors', 'spp-ready-repo' ),
					__( 'The action name suggests a state-changing operation and it is registered with wp_ajax_nopriv_. This may be intentional but needs careful review.', 'spp-ready-repo' ),
					$relative, $line, SPP_Utils::snippet( $content, $line ),
					__( 'Confirm the action must be public. Apply strict validation, rate limiting where relevant, nonce or signed-request protection when appropriate, and never rely on the action name for authorization.', 'spp-ready-repo' ),
					'https://developer.wordpress.org/plugins/javascript/ajax/'
				);
			}
		}
	}

	/**
	 * Detect admin-post callbacks with no obvious authorization for state changes.
	 */
	private function scan_admin_post_hooks( array &$findings, $content, $relative, array $scan ) {
		if ( ! preg_match_all( '/add_action\s*\(\s*["\']admin_post_([^"\']+)["\']\s*,\s*["\']([A-Za-z_][A-Za-z0-9_]*)["\']\s*\)/i', $content, $matches, PREG_OFFSET_CAPTURE ) ) {
			return;
		}
		foreach ( $matches[1] as $i => $action_match ) {
			$callback = $matches[2][ $i ][0];
			$body     = $this->find_function_body( $content, $callback );
			$line     = SPP_Utils::line_from_offset( $content, $action_match[1] );
			if ( '' !== $body && ! preg_match( '/\b(?:current_user_can|user_can)\s*\(/i', $body ) ) {
				$findings[] = $this->finding(
					$scan, 'SPP.SECURITY.AdminPostCapability', 'security', 'medium', 'needs-review',
					__( 'Admin-post handler has no obvious capability check', 'spp-ready-repo' ),
					__( 'This authenticated admin-post handler does not contain an obvious authorization check in the same callback.', 'spp-ready-repo' ),
					$relative, $line, SPP_Utils::snippet( $content, $line ),
					__( 'For privileged actions, check the specific capability required in addition to verifying a nonce.', 'spp-ready-repo' ),
					'https://developer.wordpress.org/plugins/security/checking-user-capabilities/'
				);
			}
		}
	}

	/**
	 * Flag direct request reads when nearby sanitization/validation is not obvious.
	 */
	private function scan_superglobal_usage( array &$findings, $content, $relative, array $scan ) {
		if ( ! preg_match_all( '/\$_(?:GET|POST|REQUEST|COOKIE)\s*\[[^\]]+\]/', $content, $matches, PREG_OFFSET_CAPTURE ) ) {
			return;
		}
		$count = 0;
		foreach ( $matches[0] as $match ) {
			if ( $count >= 8 ) {
				break;
			}
			$pos    = $match[1];
			$before = substr( $content, max( 0, $pos - 180 ), 180 );
			$after  = substr( $content, $pos, 260 );
			$window = $before . $after;

			if ( preg_match( '/\b(?:sanitize_[a-z0-9_]+|absint|intval|floatval|wp_unslash|filter_input|rest_sanitize_[a-z0-9_]+)\s*\(/i', $window ) ) {
				continue;
			}
			if ( preg_match( '/\b(?:isset|empty)\s*\(/i', $before ) && ! preg_match( '/=\s*' . preg_quote( $match[0], '/' ) . '/', $after ) ) {
				continue;
			}

			$line = SPP_Utils::line_from_offset( $content, $pos );
			$findings[] = $this->finding(
				$scan, 'SPP.SECURITY.RequestValidationReview', 'security', 'low', 'advisory',
				__( 'Request value needs validation review', 'spp-ready-repo' ),
				__( 'A request value is read without an obvious nearby sanitization or type-validation call. The scanner cannot prove whether validation occurs elsewhere.', 'spp-ready-repo' ),
				$relative, $line, SPP_Utils::snippet( $content, $line ),
				__( 'Confirm the value is unslashed when needed, validated against the expected type/allow-list, and escaped later for its output context.', 'spp-ready-repo' ),
				'https://developer.wordpress.org/apis/security/sanitizing/'
			);
			$count++;
		}
	}

	/**
	 * Best-effort same-file function body extraction.
	 */
	private function find_function_body( $content, $function_name ) {
		if ( ! preg_match( '/function\s+' . preg_quote( $function_name, '/' ) . '\s*\([^\)]*\)\s*\{/i', $content, $match, PREG_OFFSET_CAPTURE ) ) {
			return '';
		}
		$start = $match[0][1] + strlen( $match[0][0] );
		$depth = 1;
		$len   = strlen( $content );
		for ( $i = $start; $i < $len; $i++ ) {
			if ( '{' === $content[ $i ] ) {
				$depth++;
			} elseif ( '}' === $content[ $i ] ) {
				$depth--;
				if ( 0 === $depth ) {
					return substr( $content, $start, $i - $start );
				}
			}
		}
		return substr( $content, $start, 5000 );
	}

	/**
	 * Run a regex and add bounded findings.
	 */
	private function match( array &$findings, $content, $relative, array $scan, $pattern, $rule_id, $category, $severity, $repo_impact, $title, $message, $recommendation, $docs_url = '' ) {
		if ( ! preg_match_all( $pattern, $content, $matches, PREG_OFFSET_CAPTURE ) ) {
			return;
		}
		foreach ( array_slice( $matches[0], 0, 5 ) as $match ) {
			$line = SPP_Utils::line_from_offset( $content, $match[1] );
			$findings[] = $this->finding( $scan, $rule_id, $category, $severity, $repo_impact, $title, $message, $relative, $line, SPP_Utils::snippet( $content, $line ), $recommendation, $docs_url );
		}
	}

	/**
	 * Build a finding.
	 */
	private function finding( array $scan, $rule_id, $category, $severity, $repo_impact, $title, $message, $relative, $line, $snippet, $recommendation, $docs_url = '' ) {
		return new SPP_Finding(
			array(
				'rule_id'        => $rule_id,
				'category'       => $category,
				'severity'       => $severity,
				'repo_impact'    => $repo_impact,
				'title'          => $title,
				'message'        => $message,
				'file_path'      => $relative,
				'line'           => $line,
				'code_snippet'   => $snippet,
				'recommendation' => $recommendation,
				'docs_url'       => $docs_url,
				'fingerprint'    => SPP_Utils::fingerprint( $scan['plugin_slug'], $rule_id, $relative, $snippet ),
			)
		);
	}
}
