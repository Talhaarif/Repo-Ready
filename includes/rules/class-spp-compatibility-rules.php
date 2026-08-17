<?php
/**
 * PHP compatibility rules.
 *
 * @package SPP_Ready_Repo
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class SPP_Compatibility_Rules implements SPP_Rule_Interface {

	/** {@inheritDoc} */
	public function get_id() {
		return 'SPP.COMPAT.PHP';
	}

	/** {@inheritDoc} */
	public function scan_file( array $file, array $scan ) {
		if ( ! in_array( $file['extension'], array( 'php', 'inc', 'phtml' ), true ) ) {
			return array();
		}

		$min_php  = ! empty( $scan['requires_php'] ) ? $scan['requires_php'] : '7.4';
		$content  = $file['content'];
		$relative = $file['relative'];
		$checks   = array(
			array( '8.0', '/\?->/', 'SPP.COMPAT.Nullsafe', __( 'Nullsafe operator requires PHP 8.0+', 'spp-ready-repo' ), __( 'Raise the declared minimum PHP version to 8.0 or replace the nullsafe operator with PHP 7.4-compatible checks.', 'spp-ready-repo' ) ),
			array( '8.0', '/(?:^|[=({?:;,]\s*|=>\s*|\breturn\s+)match\s*\(/m', 'SPP.COMPAT.MatchExpression', __( 'match expression requires PHP 8.0+', 'spp-ready-repo' ), __( 'Raise the minimum PHP version or replace match with compatible conditional logic.', 'spp-ready-repo' ) ),
			array( '8.0', '/#\[\s*[A-Za-z_\\\\]/', 'SPP.COMPAT.Attributes', __( 'PHP attributes require PHP 8.0+', 'spp-ready-repo' ), __( 'Raise the declared minimum PHP version or remove PHP attributes from runtime code.', 'spp-ready-repo' ) ),
			array( '8.1', '/\benum\s+[A-Za-z_][A-Za-z0-9_]*/', 'SPP.COMPAT.Enum', __( 'Enums require PHP 8.1+', 'spp-ready-repo' ), __( 'Raise the declared minimum PHP version to 8.1 or replace enums with compatible classes/constants.', 'spp-ready-repo' ) ),
			array( '8.1', '/\breadonly\s+(?:class\s+|\$|[A-Za-z_\\\\])/', 'SPP.COMPAT.Readonly', __( 'readonly syntax requires PHP 8.1+', 'spp-ready-repo' ), __( 'Raise the minimum PHP version or avoid readonly syntax.', 'spp-ready-repo' ) ),
			array( '8.0', '/\bstr_(?:contains|starts_with|ends_with)\s*\(/', 'SPP.COMPAT.StringHelpers', __( 'PHP 8 string helper detected', 'spp-ready-repo' ), __( 'Raise the declared minimum PHP version to 8.0 or use a compatible implementation.', 'spp-ready-repo' ) ),
			array( '8.1', '/\barray_is_list\s*\(/', 'SPP.COMPAT.ArrayIsList', __( 'array_is_list() requires PHP 8.1+', 'spp-ready-repo' ), __( 'Raise the declared minimum PHP version to 8.1 or use a compatible list check.', 'spp-ready-repo' ) ),
			array( '8.3', '/\bjson_validate\s*\(/', 'SPP.COMPAT.JsonValidate', __( 'json_validate() requires PHP 8.3+', 'spp-ready-repo' ), __( 'Raise the declared minimum PHP version to 8.3 or validate JSON with a compatible approach.', 'spp-ready-repo' ) ),
		);

		$findings = array();
		$code     = SPP_Utils::php_code_only( $content );

		foreach ( $checks as $check ) {
			if ( version_compare( $min_php, $check[0], '>=' ) ) {
				continue;
			}
			if ( preg_match( $check[1], $code, $match, PREG_OFFSET_CAPTURE ) ) {
				$line    = SPP_Utils::line_from_offset( $code, $match[0][1] );
				$snippet = SPP_Utils::snippet( $content, $line );
				$findings[] = new SPP_Finding(
					array(
						'rule_id'        => $check[2],
						'category'       => 'compatibility',
						'severity'       => 'high',
						'repo_impact'    => 'blocker',
						'title'          => $check[3],
						'message'        => sprintf(
							/* translators: 1: declared minimum PHP version, 2: PHP version that introduced the detected feature. */
							__( 'The plugin declares PHP %1$s as its minimum, but this file appears to use functionality introduced in PHP %2$s.', 'spp-ready-repo' ),
							$min_php,
							$check[0]
						),
						'file_path'      => $relative,
						'line'           => $line,
						'code_snippet'   => $snippet,
						'recommendation' => $check[4],
						'docs_url'       => 'https://www.php.net/manual/en/migration80.php',
						'fingerprint'    => SPP_Utils::fingerprint( $scan['plugin_slug'], $check[2], $relative, $snippet ),
					)
				);
			}
		}

		return $findings;
	}
}
