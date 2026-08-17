<?php
/**
 * Rule registry.
 *
 * @package SPP_Ready_Repo
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class SPP_Rule_Registry {

	/**
	 * Registered file rules.
	 *
	 * @return SPP_Rule_Interface[]
	 */
	public static function get_rules() {
		$rules = array();

		foreach ( self::pattern_definitions() as $definition ) {
			$rules[] = new SPP_Pattern_Rule( $definition );
		}

		$rules[] = new SPP_Security_Rules();
		$rules[] = new SPP_Performance_Rules();
		$rules[] = new SPP_Compatibility_Rules();

		/**
		 * Filter SPP Ready Repo scanning rules.
		 *
		 * Custom rules must implement SPP_Rule_Interface.
		 *
		 * @param SPP_Rule_Interface[] $rules Rules.
		 */
		$rules = apply_filters( 'spp_registered_rules', $rules );

		return array_values(
			array_filter(
				$rules,
				static function ( $rule ) {
					return $rule instanceof SPP_Rule_Interface;
				}
			)
		);
	}

	/**
	 * Lightweight, high-signal pattern rules.
	 *
	 * @return array[]
	 */
	private static function pattern_definitions() {
		$security_docs = 'https://developer.wordpress.org/apis/security/';
		$perf_docs     = 'https://developer.wordpress.org/apis/transients/';
		$i18n_docs     = 'https://developer.wordpress.org/plugins/internationalization/how-to-internationalize-your-plugin/';

		return array(
			array(
				'id' => 'SPP.SECURITY.Eval', 'category' => 'security', 'severity' => 'critical', 'repo_impact' => 'blocker',
				'title' => __( 'Dynamic PHP execution detected', 'spp-ready-repo' ),
				'message' => __( 'eval() executes PHP assembled at runtime. It is difficult to audit and can become a serious code-execution risk.', 'spp-ready-repo' ),
				'recommendation' => __( 'Remove eval() and replace it with explicit functions, callbacks, or a controlled parser.', 'spp-ready-repo' ),
				'docs_url' => $security_docs, 'pattern' => '/\beval\s*\(/i', 'code_only' => true,
			),
			array(
				'id' => 'SPP.SECURITY.AssertString', 'category' => 'security', 'severity' => 'high', 'repo_impact' => 'needs-review',
				'title' => __( 'Runtime assertion call detected', 'spp-ready-repo' ),
				'message' => __( 'assert() should not be used as a mechanism to execute or validate untrusted runtime input.', 'spp-ready-repo' ),
				'recommendation' => __( 'Use explicit validation and normal control flow instead of runtime assertions for user-controlled values.', 'spp-ready-repo' ),
				'docs_url' => $security_docs, 'pattern' => '/\bassert\s*\(/i', 'code_only' => true,
			),
			array(
				'id' => 'SPP.SECURITY.CommandExecution', 'category' => 'security', 'severity' => 'critical', 'repo_impact' => 'blocker',
				'title' => __( 'Operating-system command execution detected', 'spp-ready-repo' ),
				'message' => __( 'Functions that execute shell commands create a large attack surface and require careful justification.', 'spp-ready-repo' ),
				'recommendation' => __( 'Avoid shell execution. Prefer WordPress or PHP APIs that perform the required operation directly.', 'spp-ready-repo' ),
				'docs_url' => $security_docs, 'pattern' => '/\b(?:exec|system|shell_exec|passthru|proc_open|popen)\s*\(/i', 'code_only' => true,
			),
			array(
				'id' => 'SPP.SECURITY.Base64DecodeEval', 'category' => 'security', 'severity' => 'critical', 'repo_impact' => 'blocker',
				'title' => __( 'Obfuscated executable code pattern detected', 'spp-ready-repo' ),
				'message' => __( 'Encoded code that is decoded and executed is not human-readable and is commonly associated with unsafe or prohibited behavior.', 'spp-ready-repo' ),
				'recommendation' => __( 'Ship readable source code and remove runtime code decoding/execution.', 'spp-ready-repo' ),
				'pattern' => '/(?:eval\s*\(\s*base64_decode|base64_decode\s*\([^;]{0,200}\beval)/is', 'extensions' => array( 'php', 'inc', 'phtml' ),
			),
			array(
				'id' => 'SPP.SECURITY.UnserializeInput', 'category' => 'security', 'severity' => 'critical', 'repo_impact' => 'blocker',
				'title' => __( 'Untrusted data may be unserialized', 'spp-ready-repo' ),
				'message' => __( 'Passing request data directly to unserialize() can enable object-injection vulnerabilities.', 'spp-ready-repo' ),
				'recommendation' => __( 'Do not unserialize untrusted input. Use JSON or validate against a strict expected format.', 'spp-ready-repo' ),
				'docs_url' => $security_docs, 'pattern' => '/\bunserialize\s*\([^\)]*\$_(?:GET|POST|REQUEST|COOKIE)/is',
			),
			array(
				'id' => 'SPP.SECURITY.ExtractInput', 'category' => 'security', 'severity' => 'high', 'repo_impact' => 'needs-review',
				'title' => __( 'Request data passed to extract()', 'spp-ready-repo' ),
				'message' => __( 'extract() can silently overwrite variables and makes request handling difficult to audit.', 'spp-ready-repo' ),
				'recommendation' => __( 'Read and validate each expected request field explicitly.', 'spp-ready-repo' ),
				'docs_url' => $security_docs, 'pattern' => '/\bextract\s*\(\s*\$_(?:GET|POST|REQUEST|COOKIE)/is',
			),
			array(
				'id' => 'SPP.SECURITY.ParseStrInput', 'category' => 'security', 'severity' => 'medium', 'repo_impact' => 'advisory',
				'title' => __( 'Request data passed to parse_str()', 'spp-ready-repo' ),
				'message' => __( 'Parsing arbitrary request strings into variables or arrays can make validation incomplete.', 'spp-ready-repo' ),
				'recommendation' => __( 'Parse into a dedicated array and validate every expected field before use.', 'spp-ready-repo' ),
				'docs_url' => $security_docs, 'pattern' => '/\bparse_str\s*\([^\)]*\$_(?:GET|POST|REQUEST|COOKIE)/is',
			),
			array(
				'id' => 'SPP.SECURITY.PhpInput', 'category' => 'security', 'severity' => 'medium', 'repo_impact' => 'advisory',
				'title' => __( 'Raw request body is read directly', 'spp-ready-repo' ),
				'message' => __( 'Raw request bodies need explicit validation, size limits, and format checks.', 'spp-ready-repo' ),
				'recommendation' => __( 'Validate the content type, expected schema, and size before using raw request data.', 'spp-ready-repo' ),
				'docs_url' => $security_docs, 'pattern' => '/php:\/\/input/i', 'extensions' => array( 'php', 'inc', 'phtml' ),
			),
			array(
				'id' => 'SPP.SECURITY.InsecureRedirect', 'category' => 'security', 'severity' => 'medium', 'repo_impact' => 'advisory',
				'title' => __( 'wp_redirect() receives request data', 'spp-ready-repo' ),
				'message' => __( 'Redirecting directly to a request-provided URL can create an open redirect.', 'spp-ready-repo' ),
				'recommendation' => __( 'Validate the destination and prefer wp_safe_redirect() for local redirects.', 'spp-ready-repo' ),
				'docs_url' => 'https://developer.wordpress.org/reference/functions/wp_safe_redirect/', 'pattern' => '/\bwp_redirect\s*\([^\)]*\$_(?:GET|POST|REQUEST)/is',
			),
			array(
				'id' => 'SPP.SECURITY.DirectHeaderRedirect', 'category' => 'security', 'severity' => 'medium', 'repo_impact' => 'advisory',
				'title' => __( 'Direct Location header detected', 'spp-ready-repo' ),
				'message' => __( 'Direct redirect headers bypass WordPress redirect validation helpers.', 'spp-ready-repo' ),
				'recommendation' => __( 'Use wp_safe_redirect() or wp_redirect(), then exit safely.', 'spp-ready-repo' ),
				'pattern' => '/\bheader\s*\(\s*["\']Location\s*:/i', 'extensions' => array( 'php', 'inc', 'phtml' ),
			),
			array(
				'id' => 'SPP.SECURITY.FileWriteInput', 'category' => 'security', 'severity' => 'high', 'repo_impact' => 'needs-review',
				'title' => __( 'Request data may reach a file write', 'spp-ready-repo' ),
				'message' => __( 'Writing request-controlled content or paths directly to disk can lead to file overwrite or code-upload problems.', 'spp-ready-repo' ),
				'recommendation' => __( 'Validate paths against an allowed directory, restrict file types, and sanitize or validate content before writing.', 'spp-ready-repo' ),
				'pattern' => '/\b(?:file_put_contents|fwrite|move_uploaded_file)\s*\([^;]{0,300}\$_(?:GET|POST|REQUEST|FILES)/is', 'extensions' => array( 'php', 'inc', 'phtml' ),
			),
			array(
				'id' => 'SPP.SECURITY.DynamicInclude', 'category' => 'security', 'severity' => 'high', 'repo_impact' => 'needs-review',
				'title' => __( 'Dynamic include or require detected', 'spp-ready-repo' ),
				'message' => __( 'Including a path held in a variable can be unsafe when any part of the value is user controlled.', 'spp-ready-repo' ),
				'recommendation' => __( 'Resolve includes from a fixed allow-list or trusted plugin paths only.', 'spp-ready-repo' ),
				'pattern' => '/\b(?:include|include_once|require|require_once)\s*(?:\(|)\s*\$[A-Za-z_][A-Za-z0-9_]*/i', 'extensions' => array( 'php', 'inc', 'phtml' ), 'code_only' => true,
			),
			array(
				'id' => 'SPP.SECURITY.FileGetContentsUrl', 'category' => 'security', 'severity' => 'medium', 'repo_impact' => 'advisory',
				'title' => __( 'Remote URL fetched with file_get_contents()', 'spp-ready-repo' ),
				'message' => __( 'Direct URL reads bypass WordPress HTTP API controls and may behave differently across hosts.', 'spp-ready-repo' ),
				'recommendation' => __( 'Use wp_remote_get() or another WordPress HTTP API function and handle errors/timeouts explicitly.', 'spp-ready-repo' ),
				'pattern' => '/\bfile_get_contents\s*\(\s*["\']https?:\/\//i', 'extensions' => array( 'php', 'inc', 'phtml' ),
			),
			array(
				'id' => 'SPP.SECURITY.CurlDirect', 'category' => 'security', 'severity' => 'low', 'repo_impact' => 'advisory',
				'title' => __( 'Direct cURL usage detected', 'spp-ready-repo' ),
				'message' => __( 'Direct cURL can reduce portability and bypass WordPress HTTP API behavior.', 'spp-ready-repo' ),
				'recommendation' => __( 'Prefer the WordPress HTTP API unless you have a specific documented reason to use cURL directly.', 'spp-ready-repo' ),
				'pattern' => '/\bcurl_(?:init|exec|setopt)\s*\(/i', 'extensions' => array( 'php', 'inc', 'phtml' ), 'code_only' => true,
			),
			array(
				'id' => 'SPP.SECURITY.WeakRandom', 'category' => 'security', 'severity' => 'medium', 'repo_impact' => 'advisory',
				'title' => __( 'Weak random generator may be used for a sensitive value', 'spp-ready-repo' ),
				'message' => __( 'rand() and mt_rand() are not suitable for security tokens, secrets, or verification codes.', 'spp-ready-repo' ),
				'recommendation' => __( 'Use wp_generate_password(), random_bytes(), or another cryptographically secure source for security-sensitive values.', 'spp-ready-repo' ),
				'pattern' => '/\b(?:rand|mt_rand)\s*\(/i', 'extensions' => array( 'php', 'inc', 'phtml' ), 'code_only' => true,
			),
			array(
				'id' => 'SPP.SECURITY.Md5Password', 'category' => 'security', 'severity' => 'medium', 'repo_impact' => 'advisory',
				'title' => __( 'MD5 hashing detected', 'spp-ready-repo' ),
				'message' => __( 'MD5 is unsuitable for password storage and many security-sensitive integrity checks.', 'spp-ready-repo' ),
				'recommendation' => __( 'For passwords use WordPress password APIs. For modern hashes use an appropriate stronger algorithm.', 'spp-ready-repo' ),
				'pattern' => '/\bmd5\s*\(/i', 'extensions' => array( 'php', 'inc', 'phtml' ), 'code_only' => true,
			),
			array(
				'id' => 'SPP.SECURITY.Sha1', 'category' => 'security', 'severity' => 'low', 'repo_impact' => 'advisory',
				'title' => __( 'SHA-1 hashing detected', 'spp-ready-repo' ),
				'message' => __( 'SHA-1 is no longer appropriate for many security-sensitive uses.', 'spp-ready-repo' ),
				'recommendation' => __( 'Review the purpose. Use WordPress password APIs for passwords or a modern hash where cryptographic strength matters.', 'spp-ready-repo' ),
				'pattern' => '/\bsha1\s*\(/i', 'extensions' => array( 'php', 'inc', 'phtml' ), 'code_only' => true,
			),
			array(
				'id' => 'SPP.SECURITY.HardcodedPrivateKey', 'category' => 'security', 'severity' => 'critical', 'repo_impact' => 'blocker',
				'title' => __( 'Private key material detected', 'spp-ready-repo' ),
				'message' => __( 'Private keys must not be distributed inside a plugin package.', 'spp-ready-repo' ),
				'recommendation' => __( 'Remove the private key, rotate it if it has been used, and load secrets from a secure site-specific configuration.', 'spp-ready-repo' ),
				'pattern' => '/-----BEGIN (?:RSA |EC |OPENSSH )?PRIVATE KEY-----/', 'extensions' => array( 'php', 'inc', 'txt', 'pem', 'key', 'json', 'yml', 'yaml' ), 'redact_snippet' => true,
			),
			array(
				'id' => 'SPP.SECURITY.GenericSecret', 'category' => 'security', 'severity' => 'high', 'repo_impact' => 'needs-review',
				'title' => __( 'Possible hardcoded secret detected', 'spp-ready-repo' ),
				'message' => __( 'A value that looks like an API secret, token, or password appears to be hardcoded.', 'spp-ready-repo' ),
				'recommendation' => __( 'Confirm whether this is a real secret. Remove and rotate real credentials, and load them from site-specific configuration instead.', 'spp-ready-repo' ),
				'pattern' => '/(?:api[_-]?secret|secret[_-]?key|access[_-]?token|client[_-]?secret|password)\s*[=:>]\s*["\'][A-Za-z0-9_\-\.\/+=]{20,}["\']/i', 'extensions' => array( 'php', 'inc', 'js', 'json', 'yml', 'yaml', 'txt', 'env' ), 'redact_snippet' => true,
			),
			array(
				'id' => 'SPP.SECURITY.AwsAccessKey', 'category' => 'security', 'severity' => 'critical', 'repo_impact' => 'blocker',
				'title' => __( 'Possible AWS access key detected', 'spp-ready-repo' ),
				'message' => __( 'A string matching the common AWS access-key format was found.', 'spp-ready-repo' ),
				'recommendation' => __( 'Verify immediately. Remove and rotate any real credential before distributing the plugin.', 'spp-ready-repo' ),
				'pattern' => '/\bAKIA[0-9A-Z]{16}\b/', 'extensions' => array( 'php', 'inc', 'js', 'json', 'yml', 'yaml', 'txt', 'env' ), 'redact_snippet' => true,
			),
			array(
				'id' => 'SPP.QUALITY.QueryPosts', 'category' => 'code-quality', 'severity' => 'medium', 'repo_impact' => 'advisory',
				'title' => __( 'query_posts() detected', 'spp-ready-repo' ),
				'message' => __( 'query_posts() replaces the main query and can create unexpected behavior and extra database work.', 'spp-ready-repo' ),
				'recommendation' => __( 'Use pre_get_posts for the main query or WP_Query/get_posts() for a separate query.', 'spp-ready-repo' ),
				'docs_url' => 'https://developer.wordpress.org/reference/functions/query_posts/', 'pattern' => '/\bquery_posts\s*\(/i', 'code_only' => true,
			),
			array(
				'id' => 'SPP.QUALITY.CreateFunction', 'category' => 'compatibility', 'severity' => 'high', 'repo_impact' => 'needs-review',
				'title' => __( 'Removed create_function() API detected', 'spp-ready-repo' ),
				'message' => __( 'create_function() was removed from modern PHP and will break on supported environments.', 'spp-ready-repo' ),
				'recommendation' => __( 'Replace it with a normal closure or named function.', 'spp-ready-repo' ),
				'pattern' => '/\bcreate_function\s*\(/i', 'code_only' => true,
			),
			array(
				'id' => 'SPP.QUALITY.LegacyMysql', 'category' => 'compatibility', 'severity' => 'critical', 'repo_impact' => 'blocker',
				'title' => __( 'Removed mysql_* API detected', 'spp-ready-repo' ),
				'message' => __( 'The old mysql extension is removed from PHP.', 'spp-ready-repo' ),
				'recommendation' => __( 'Use WordPress database APIs such as $wpdb and prepared queries.', 'spp-ready-repo' ),
				'pattern' => '/\bmysql_(?:query|connect|select_db|real_escape_string|fetch_array|fetch_assoc)\s*\(/i', 'code_only' => true,
			),
			array(
				'id' => 'SPP.QUALITY.PhpDie', 'category' => 'code-quality', 'severity' => 'low', 'repo_impact' => 'advisory',
				'title' => __( 'Direct die() call detected', 'spp-ready-repo' ),
				'message' => __( 'Direct termination can make WordPress responses harder to control, translate, or test.', 'spp-ready-repo' ),
				'recommendation' => __( 'Where appropriate use wp_die(), wp_send_json_*(), exceptions in internal layers, or return control to WordPress.', 'spp-ready-repo' ),
				'pattern' => '/\bdie\s*\(/i', 'code_only' => true,
			),
			array(
				'id' => 'SPP.QUALITY.HardcodedWpContent', 'category' => 'code-quality', 'severity' => 'medium', 'repo_impact' => 'advisory',
				'title' => __( 'Hardcoded wp-content path detected', 'spp-ready-repo' ),
				'message' => __( 'WordPress content directories can be customized, so a literal wp-content path is not portable.', 'spp-ready-repo' ),
				'recommendation' => __( 'Use WP_CONTENT_DIR, WP_CONTENT_URL, plugin_dir_path(), plugin_dir_url(), or related WordPress helpers.', 'spp-ready-repo' ),
				'pattern' => '/["\'][^"\']*\/wp-content\//i', 'extensions' => array( 'php', 'inc', 'js' ),
			),
			array(
				'id' => 'SPP.QUALITY.HardcodedAdminAjax', 'category' => 'code-quality', 'severity' => 'medium', 'repo_impact' => 'advisory',
				'title' => __( 'Hardcoded admin-ajax.php URL detected', 'spp-ready-repo' ),
				'message' => __( 'Hardcoded WordPress admin paths can fail on customized installations.', 'spp-ready-repo' ),
				'recommendation' => __( 'Generate the endpoint with admin_url( "admin-ajax.php" ) and pass it to JavaScript safely.', 'spp-ready-repo' ),
				'pattern' => '/["\'][^"\']*\/wp-admin\/admin-ajax\.php/i', 'extensions' => array( 'php', 'inc', 'js' ),
			),
			array(
				'id' => 'SPP.QUALITY.DebugOutput', 'category' => 'packaging', 'severity' => 'medium', 'repo_impact' => 'needs-review',
				'title' => __( 'Development debug output detected', 'spp-ready-repo' ),
				'message' => __( 'Debug output can expose internal data or break responses in production.', 'spp-ready-repo' ),
				'recommendation' => __( 'Remove var_dump(), print_r() debugging, and similar temporary output before release.', 'spp-ready-repo' ),
				'pattern' => '/\b(?:var_dump|var_export)\s*\(/i', 'extensions' => array( 'php', 'inc', 'phtml' ), 'code_only' => true,
			),
			array(
				'id' => 'SPP.QUALITY.ErrorReporting', 'category' => 'packaging', 'severity' => 'medium', 'repo_impact' => 'needs-review',
				'title' => __( 'Runtime error_reporting() change detected', 'spp-ready-repo' ),
				'message' => __( 'A plugin should not globally change PHP error-reporting behavior for the entire WordPress request.', 'spp-ready-repo' ),
				'recommendation' => __( 'Remove global error_reporting() changes and use WordPress debugging configuration during development.', 'spp-ready-repo' ),
				'pattern' => '/\berror_reporting\s*\(/i', 'extensions' => array( 'php', 'inc', 'phtml' ), 'code_only' => true,
			),
			array(
				'id' => 'SPP.QUALITY.IniSetDisplayErrors', 'category' => 'packaging', 'severity' => 'medium', 'repo_impact' => 'needs-review',
				'title' => __( 'Plugin changes display_errors', 'spp-ready-repo' ),
				'message' => __( 'Forcing display_errors can leak sensitive details and alter site-wide behavior.', 'spp-ready-repo' ),
				'recommendation' => __( 'Do not force display_errors in distributed plugin code.', 'spp-ready-repo' ),
				'pattern' => '/\bini_set\s*\(\s*["\']display_errors["\']/i', 'extensions' => array( 'php', 'inc', 'phtml' ),
			),
			array(
				'id' => 'SPP.PERF.UnlimitedPosts', 'category' => 'performance', 'severity' => 'medium', 'repo_impact' => 'advisory',
				'title' => __( 'Unlimited post query detected', 'spp-ready-repo' ),
				'message' => __( 'Loading every matching post can consume large amounts of memory and database time on bigger sites.', 'spp-ready-repo' ),
				'recommendation' => __( 'Use pagination or a sensible limit unless the data set is strictly bounded.', 'spp-ready-repo' ),
				'pattern' => '/(?:posts_per_page|numberposts)["\']?\s*=>\s*-1/i', 'extensions' => array( 'php', 'inc', 'phtml' ),
			),
			array(
				'id' => 'SPP.PERF.Sleep', 'category' => 'performance', 'severity' => 'high', 'repo_impact' => 'advisory',
				'title' => __( 'Blocking sleep detected', 'spp-ready-repo' ),
				'message' => __( 'sleep() or usleep() blocks a PHP worker and can make normal web requests slow.', 'spp-ready-repo' ),
				'recommendation' => __( 'Move delayed work to cron, Action Scheduler, a queue, or another asynchronous workflow.', 'spp-ready-repo' ),
				'pattern' => '/\b(?:sleep|usleep)\s*\(/i', 'extensions' => array( 'php', 'inc', 'phtml' ), 'code_only' => true,
			),
			array(
				'id' => 'SPP.PERF.FlushRewriteRules', 'category' => 'performance', 'severity' => 'medium', 'repo_impact' => 'advisory',
				'title' => __( 'flush_rewrite_rules() detected', 'spp-ready-repo' ),
				'message' => __( 'Flushing rewrite rules is expensive when it runs during normal requests.', 'spp-ready-repo' ),
				'recommendation' => __( 'Run it only when rewrite structures actually change, commonly during activation/deactivation or controlled upgrades.', 'spp-ready-repo' ),
				'pattern' => '/\bflush_rewrite_rules\s*\(/i', 'extensions' => array( 'php', 'inc', 'phtml' ), 'code_only' => true,
			),
			array(
				'id' => 'SPP.PERF.DirectRemoteRequest', 'category' => 'performance', 'severity' => 'low', 'repo_impact' => 'advisory',
				'title' => __( 'Remote HTTP request detected', 'spp-ready-repo' ),
				'message' => __( 'Remote requests can make page loads depend on another server. The location and caching strategy should be reviewed.', 'spp-ready-repo' ),
				'recommendation' => __( 'Use short timeouts, cache stable responses, and move non-essential requests out of interactive page loads.', 'spp-ready-repo' ),
				'docs_url' => $perf_docs, 'pattern' => '/\bwp_remote_(?:get|post|request)\s*\(/i', 'extensions' => array( 'php', 'inc', 'phtml' ), 'code_only' => true, 'max_findings' => 5,
			),
			array(
				'id' => 'SPP.PERF.SelectStar', 'category' => 'performance', 'severity' => 'low', 'repo_impact' => 'advisory',
				'title' => __( 'SELECT * query detected', 'spp-ready-repo' ),
				'message' => __( 'Selecting every column can move more data than needed and makes queries less explicit.', 'spp-ready-repo' ),
				'recommendation' => __( 'Select only the columns actually required when practical.', 'spp-ready-repo' ),
				'pattern' => '/\bSELECT\s+\*\s+FROM\b/i', 'extensions' => array( 'php', 'inc', 'sql' ), 'max_findings' => 5,
			),
			array(
				'id' => 'SPP.PERF.GetAllUsers', 'category' => 'performance', 'severity' => 'medium', 'repo_impact' => 'advisory',
				'title' => __( 'Potentially unbounded user query detected', 'spp-ready-repo' ),
				'message' => __( 'Retrieving all users can become expensive on sites with large user tables.', 'spp-ready-repo' ),
				'recommendation' => __( 'Use pagination, fields limits, and a bounded number where possible.', 'spp-ready-repo' ),
				'pattern' => '/\bget_users\s*\(\s*(?:array\s*\()?[^\)]*["\']number["\']\s*=>\s*-1/is', 'extensions' => array( 'php', 'inc', 'phtml' ),
			),
			array(
				'id' => 'SPP.I18N.DynamicTextDomain', 'category' => 'i18n', 'severity' => 'medium', 'repo_impact' => 'needs-review',
				'title' => __( 'Dynamic translation text domain detected', 'spp-ready-repo' ),
				'message' => __( 'Translation tools expect a literal text domain so strings can be extracted reliably.', 'spp-ready-repo' ),
				'recommendation' => __( 'Use the plugin text domain as a literal string in translation calls.', 'spp-ready-repo' ),
				'docs_url' => $i18n_docs, 'pattern' => '/\b(?:__|_e|esc_html__|esc_html_e|esc_attr__|esc_attr_e)\s*\([^,]+,\s*\$/is', 'extensions' => array( 'php', 'inc', 'phtml' ),
			),
			array(
				'id' => 'SPP.I18N.DynamicTextDomainContext', 'category' => 'i18n', 'severity' => 'medium', 'repo_impact' => 'needs-review',
				'title' => __( 'Dynamic text domain detected in a contextual translation', 'spp-ready-repo' ),
				'message' => __( '_x() should use a literal text domain in its third argument so translation tools can extract the string reliably.', 'spp-ready-repo' ),
				'recommendation' => __( 'Use the plugin text domain as a literal third argument to _x().', 'spp-ready-repo' ),
				'docs_url' => $i18n_docs, 'pattern' => '/\b_x\s*\([^,]+,\s*[^,]+,\s*\$/is', 'extensions' => array( 'php', 'inc', 'phtml' ),
			),
			array(
				'id' => 'SPP.I18N.DynamicTextDomainPlural', 'category' => 'i18n', 'severity' => 'medium', 'repo_impact' => 'needs-review',
				'title' => __( 'Dynamic text domain detected in a plural translation', 'spp-ready-repo' ),
				'message' => __( '_n() should use a literal text domain in its fourth argument so translation tools can extract the strings reliably.', 'spp-ready-repo' ),
				'recommendation' => __( 'Use the plugin text domain as a literal fourth argument to _n().', 'spp-ready-repo' ),
				'docs_url' => $i18n_docs, 'pattern' => '/\b_n\s*\([^,]+,\s*[^,]+,\s*[^,]+,\s*\$/is', 'extensions' => array( 'php', 'inc', 'phtml' ),
			),
			array(
				'id' => 'SPP.I18N.VariableSourceString', 'category' => 'i18n', 'severity' => 'low', 'repo_impact' => 'advisory',
				'title' => __( 'Variable passed as a translatable source string', 'spp-ready-repo' ),
				'message' => __( 'Translation extraction works best when source strings are literal values in the code.', 'spp-ready-repo' ),
				'recommendation' => __( 'Use literal translatable strings and map dynamic states to those strings when possible.', 'spp-ready-repo' ),
				'docs_url' => $i18n_docs, 'pattern' => '/\b(?:__|_e|_x|esc_html__|esc_attr__)\s*\(\s*\$/is', 'extensions' => array( 'php', 'inc', 'phtml' ),
			),
			array(
				'id' => 'SPP.I18N.EscapedTranslationOrder', 'category' => 'i18n', 'severity' => 'low', 'repo_impact' => 'advisory',
				'title' => __( 'Translation is escaped with a generic function', 'spp-ready-repo' ),
				'message' => __( 'WordPress provides combined translation and escaping helpers that are clearer and easier to audit.', 'spp-ready-repo' ),
				'recommendation' => __( 'Consider esc_html__(), esc_attr__(), esc_html_e(), or esc_attr_e() where the output context matches.', 'spp-ready-repo' ),
				'docs_url' => $i18n_docs, 'pattern' => '/\b(?:esc_html|esc_attr)\s*\(\s*__\s*\(/i', 'extensions' => array( 'php', 'inc', 'phtml' ),
			),
			array(
				'id' => 'SPP.DEP.ComposerDevMaster', 'category' => 'dependencies', 'severity' => 'medium', 'repo_impact' => 'needs-review',
				'title' => __( 'Unstable Composer branch dependency detected', 'spp-ready-repo' ),
				'message' => __( 'A dev-master or dev-main dependency can change without a stable release boundary.', 'spp-ready-repo' ),
				'recommendation' => __( 'Pin to a reviewed stable version range and include a lock/build process appropriate for the distributed plugin.', 'spp-ready-repo' ),
				'pattern' => '/"[^"\n]+"\s*:\s*"dev-(?:master|main)"/i', 'extensions' => array( 'json' ), 'filenames' => array( 'composer.json' ),
			),
			array(
				'id' => 'SPP.DEP.RemoteComposerRepository', 'category' => 'dependencies', 'severity' => 'low', 'repo_impact' => 'needs-review',
				'title' => __( 'Custom Composer repository detected', 'spp-ready-repo' ),
				'message' => __( 'Custom package repositories should be reviewed for licensing, source availability, and release reproducibility.', 'spp-ready-repo' ),
				'recommendation' => __( 'Verify the dependency source and ensure all distributed code is compatible with WordPress.org requirements.', 'spp-ready-repo' ),
				'pattern' => '/"repositories"\s*:/i', 'extensions' => array( 'json' ), 'filenames' => array( 'composer.json' ),
			),
			array(
				'id' => 'SPP.DEP.NpmGitDependency', 'category' => 'dependencies', 'severity' => 'medium', 'repo_impact' => 'needs-review',
				'title' => __( 'Git-based JavaScript dependency detected', 'spp-ready-repo' ),
				'message' => __( 'Git dependencies can make builds less reproducible and should be reviewed before release.', 'spp-ready-repo' ),
				'recommendation' => __( 'Prefer a reviewed published package version or document and pin the exact source revision.', 'spp-ready-repo' ),
				'pattern' => '/"[^"\n]+"\s*:\s*"(?:git\+|github:|https?:\/\/github\.com)/i', 'extensions' => array( 'json' ), 'filenames' => array( 'package.json' ),
			),
		);
	}
}
