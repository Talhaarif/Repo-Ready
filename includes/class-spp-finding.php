<?php
/**
 * Finding value object.
 *
 * @package SPP_Ready_Repo
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class SPP_Finding {
	public $rule_id;
	public $category;
	public $severity;
	public $repo_impact;
	public $title;
	public $message;
	public $file_path;
	public $line;
	public $code_snippet;
	public $recommendation;
	public $docs_url;
	public $fingerprint;
	public $status;
	public $decision_note;

	/**
	 * Build a finding.
	 *
	 * @param array $data Finding data.
	 */
	public function __construct( array $data ) {
		$defaults = array(
			'rule_id'        => '',
			'category'       => 'code-quality',
			'severity'       => 'medium',
			'repo_impact'    => 'advisory',
			'title'          => '',
			'message'        => '',
			'file_path'      => '',
			'line'           => 0,
			'code_snippet'   => '',
			'recommendation' => '',
			'docs_url'       => '',
			'fingerprint'    => '',
			'status'         => 'open',
			'decision_note'  => '',
		);
		$data = wp_parse_args( $data, $defaults );

		foreach ( $defaults as $key => $unused ) {
			$this->{$key} = $data[ $key ];
		}
	}

	/**
	 * Convert to an array.
	 *
	 * @return array
	 */
	public function to_array() {
		return get_object_vars( $this );
	}
}
