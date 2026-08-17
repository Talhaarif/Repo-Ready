<?php
/**
 * Generic pattern-backed rule.
 *
 * @package SPP_Ready_Repo
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class SPP_Pattern_Rule implements SPP_Rule_Interface {

	/** @var array */
	private $config;

	/**
	 * Constructor.
	 *
	 * @param array $config Rule configuration.
	 */
	public function __construct( array $config ) {
		$this->config = wp_parse_args(
			$config,
			array(
				'id'             => '',
				'category'       => 'code-quality',
				'severity'       => 'medium',
				'repo_impact'    => 'advisory',
				'title'          => '',
				'message'        => '',
				'recommendation' => '',
				'docs_url'       => '',
				'extensions'     => array( 'php' ),
				'filenames'      => array(),
				'pattern'        => '',
				'code_only'      => false,
				'max_findings'   => 10,
				'exclude_paths'  => array(),
				'redact_snippet' => false,
			)
		);
	}

	/** {@inheritDoc} */
	public function get_id() {
		return $this->config['id'];
	}

	/** {@inheritDoc} */
	public function scan_file( array $file, array $scan ) {
		$relative = isset( $file['relative'] ) ? $file['relative'] : '';
		$ext      = isset( $file['extension'] ) ? $file['extension'] : '';
		$basename = strtolower( basename( $relative ) );

		if ( ! empty( $this->config['extensions'] ) && ! in_array( $ext, $this->config['extensions'], true ) ) {
			if ( empty( $this->config['filenames'] ) || ! in_array( $basename, array_map( 'strtolower', $this->config['filenames'] ), true ) ) {
				return array();
			}
		}

		foreach ( $this->config['exclude_paths'] as $excluded ) {
			if ( false !== strpos( '/' . $relative, '/' . trim( $excluded, '/' ) . '/' ) ) {
				return array();
			}
		}

		$content = isset( $file['content'] ) ? $file['content'] : '';
		$subject = $this->config['code_only'] && in_array( $ext, array( 'php', 'inc', 'phtml' ), true ) ? SPP_Utils::php_code_only( $content ) : $content;

		if ( '' === $subject || empty( $this->config['pattern'] ) ) {
			return array();
		}

		$matches = array();
		$count   = preg_match_all( $this->config['pattern'], $subject, $matches, PREG_OFFSET_CAPTURE );
		if ( false === $count || 0 === $count ) {
			return array();
		}

		$findings = array();
		$limit    = max( 1, (int) $this->config['max_findings'] );

		for ( $i = 0; $i < min( $count, $limit ); $i++ ) {
			$match  = $matches[0][ $i ][0];
			$offset = $matches[0][ $i ][1];
			$line   = SPP_Utils::line_from_offset( $subject, $offset );
			$snippet = $this->config['redact_snippet'] ? __( '[Sensitive value redacted]', 'spp-ready-repo' ) : SPP_Utils::snippet( $content, $line );

			$findings[] = new SPP_Finding(
				array(
					'rule_id'        => $this->config['id'],
					'category'       => $this->config['category'],
					'severity'       => $this->config['severity'],
					'repo_impact'    => $this->config['repo_impact'],
					'title'          => $this->config['title'],
					'message'        => $this->config['message'],
					'file_path'      => $relative,
					'line'           => $line,
					'code_snippet'   => $snippet,
					'recommendation' => $this->config['recommendation'],
					'docs_url'       => $this->config['docs_url'],
					'fingerprint'    => SPP_Utils::fingerprint( $scan['plugin_slug'], $this->config['id'], $relative, $match ),
				)
			);
		}

		return $findings;
	}
}
