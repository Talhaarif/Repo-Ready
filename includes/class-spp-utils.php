<?php
/**
 * Shared utilities.
 *
 * @package SPP_Ready_Repo
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class SPP_Utils {

	/**
	 * Convert an absolute path to a safe relative path.
	 *
	 * @param string $path Absolute path.
	 * @param string $root Root path.
	 * @return string
	 */
	public static function relative_path( $path, $root ) {
		$path = wp_normalize_path( $path );
		$root = trailingslashit( wp_normalize_path( $root ) );
		if ( 0 === strpos( $path, $root ) ) {
			return ltrim( substr( $path, strlen( $root ) ), '/' );
		}
		return basename( $path );
	}

	/**
	 * Get line number from an offset.
	 *
	 * @param string $content File content.
	 * @param int    $offset Byte offset.
	 * @return int
	 */
	public static function line_from_offset( $content, $offset ) {
		return substr_count( substr( $content, 0, max( 0, (int) $offset ) ), "\n" ) + 1;
	}

	/**
	 * Return a short code excerpt around a line.
	 *
	 * @param string $content File content.
	 * @param int    $line Line number.
	 * @param int    $radius Number of surrounding lines.
	 * @return string
	 */
	public static function snippet( $content, $line, $radius = 1 ) {
		$lines = preg_split( '/\R/', (string) $content );
		$line  = max( 1, (int) $line );
		$start = max( 0, $line - 1 - $radius );
		$end   = min( count( $lines ) - 1, $line - 1 + $radius );
		$out   = array();

		for ( $i = $start; $i <= $end; $i++ ) {
			$out[] = sprintf( '%d: %s', $i + 1, $lines[ $i ] );
		}
		return implode( "\n", $out );
	}

	/**
	 * Create a stable finding fingerprint.
	 *
	 * @param string $plugin_slug Plugin slug.
	 * @param string $rule_id Rule id.
	 * @param string $file_path Relative file path.
	 * @param string $snippet Relevant snippet.
	 * @return string
	 */
	public static function fingerprint( $plugin_slug, $rule_id, $file_path, $snippet ) {
		$normalized = strtolower( preg_replace( '/\s+/', ' ', trim( (string) $snippet ) ) );
		return hash( 'sha256', $plugin_slug . '|' . $rule_id . '|' . $file_path . '|' . $normalized );
	}

	/**
	 * File extension helper.
	 *
	 * @param string $path Path.
	 * @return string
	 */
	public static function extension( $path ) {
		return strtolower( pathinfo( $path, PATHINFO_EXTENSION ) );
	}

	/**
	 * Identify files worth reading as text.
	 *
	 * @param string $path Path.
	 * @return bool
	 */
	public static function is_text_file( $path ) {
		$allowed = array( 'php', 'inc', 'phtml', 'js', 'jsx', 'ts', 'tsx', 'css', 'scss', 'json', 'xml', 'txt', 'md', 'yml', 'yaml', 'html', 'htm', 'po', 'pot', 'env', 'pem', 'key', 'sql' );
		return in_array( self::extension( $path ), $allowed, true ) || in_array( strtolower( basename( $path ) ), array( 'composer.lock', 'composer.json', 'package.json', 'readme.txt' ), true );
	}

	/**
	 * Sanitize source before lightweight regex checks by blanking comments and string contents.
	 * Keeps line breaks intact.
	 *
	 * @param string $content PHP source.
	 * @return string
	 */
	public static function php_code_only( $content ) {
		if ( ! function_exists( 'token_get_all' ) ) {
			return $content;
		}
		$out = '';
		foreach ( token_get_all( $content ) as $token ) {
			if ( is_array( $token ) ) {
				$type = $token[0];
				$text = $token[1];
				if ( in_array( $type, array( T_COMMENT, T_DOC_COMMENT, T_CONSTANT_ENCAPSED_STRING, T_ENCAPSED_AND_WHITESPACE ), true ) ) {
					$out .= preg_replace( '/[^\n]/', ' ', $text );
				} else {
					$out .= $text;
				}
			} else {
				$out .= $token;
			}
		}
		return $out;
	}

	/**
	 * Human label for a category.
	 *
	 * @param string $category Slug.
	 * @return string
	 */
	public static function category_label( $category ) {
		$labels = array(
			'repository'      => __( 'Repository readiness', 'spp-ready-repo' ),
			'security'        => __( 'Security', 'spp-ready-repo' ),
			'performance'     => __( 'Performance', 'spp-ready-repo' ),
			'compatibility'   => __( 'Compatibility', 'spp-ready-repo' ),
			'i18n'            => __( 'Internationalization', 'spp-ready-repo' ),
			'dependencies'    => __( 'Dependencies', 'spp-ready-repo' ),
			'code-quality'    => __( 'Code quality', 'spp-ready-repo' ),
			'packaging'       => __( 'Packaging', 'spp-ready-repo' ),
		);
		return isset( $labels[ $category ] ) ? $labels[ $category ] : ucwords( str_replace( '-', ' ', $category ) );
	}
}
