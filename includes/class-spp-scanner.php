<?php
/**
 * Scanning engine.
 *
 * @package SPP_Ready_Repo
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class SPP_Scanner {

	/** @var array */
	private $settings;

	/** Constructor. */
	public function __construct() {
		$this->settings = wp_parse_args(
			get_option( 'spp_ready_repo_settings', array() ),
			array(
				'max_file_kb'       => 1024,
				'max_files'         => 5000,
				'scan_vendor'       => 1,
				'scan_minified'     => 0,
				'secret_detection'  => 1,
				'history_limit'     => 50,
				'development_files' => 1,
			)
		);
	}

	/**
	 * Scan an installed plugin.
	 *
	 * @param string $plugin_file Plugin basename.
	 * @param string $scan_type quick|full.
	 * @return int|WP_Error Scan id.
	 */
	public function scan_installed( $plugin_file, $scan_type = 'full' ) {
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
		$plugins = get_plugins();
		if ( ! isset( $plugins[ $plugin_file ] ) ) {
			return new WP_Error( 'spp_plugin_missing', __( 'The selected plugin could not be found.', 'spp-ready-repo' ) );
		}

		$plugin_file = plugin_basename( $plugin_file );
		$full_main   = wp_normalize_path( WP_PLUGIN_DIR . '/' . $plugin_file );
		$plugin_dir  = dirname( $plugin_file );
		$single      = '.' === $plugin_dir;
		$root        = $single ? wp_normalize_path( WP_PLUGIN_DIR ) : wp_normalize_path( WP_PLUGIN_DIR . '/' . $plugin_dir );
		$slug        = $single ? sanitize_key( basename( $plugin_file, '.php' ) ) : sanitize_key( basename( $plugin_dir ) );

		return $this->scan_target(
			array(
				'root'          => $root,
				'main_path'     => $full_main,
				'main_relative' => $single ? basename( $plugin_file ) : SPP_Utils::relative_path( $full_main, $root ),
				'plugin_slug'   => $slug,
				'plugin_file'   => $plugin_file,
				'source_type'   => 'installed',
				'scan_type'     => $scan_type,
				'single_file'   => $single,
			)
		);
	}

	/**
	 * Scan an uploaded ZIP without installing it.
	 *
	 * @param string $zip_path Uploaded ZIP path.
	 * @param string $original_name Original filename.
	 * @param string $scan_type Scan type.
	 * @return int|WP_Error
	 */
	public function scan_zip( $zip_path, $original_name, $scan_type = 'full' ) {
		require_once ABSPATH . 'wp-admin/includes/file.php';
		WP_Filesystem();
		global $wp_filesystem;

		$temp_root = trailingslashit( get_temp_dir() ) . 'spp-ready-repo-' . wp_generate_password( 10, false, false );
		if ( ! wp_mkdir_p( $temp_root ) ) {
			return new WP_Error( 'spp_temp_failed', __( 'A temporary scan directory could not be created.', 'spp-ready-repo' ) );
		}

		$unzipped = unzip_file( $zip_path, $temp_root );
		if ( is_wp_error( $unzipped ) ) {
			$wp_filesystem->delete( $temp_root, true );
			return $unzipped;
		}

		$root = $this->detect_zip_root( $temp_root );
		$main = $this->find_main_plugin_file( $root );
		if ( is_wp_error( $main ) ) {
			$wp_filesystem->delete( $temp_root, true );
			return $main;
		}

		$slug = sanitize_key( basename( $root ) );
		if ( 0 === strpos( wp_normalize_path( $root ), wp_normalize_path( $temp_root ) ) && wp_normalize_path( $root ) === untrailingslashit( wp_normalize_path( $temp_root ) ) ) {
			$slug = sanitize_key( basename( $original_name, '.zip' ) );
		}

		$result = $this->scan_target(
			array(
				'root'          => $root,
				'main_path'     => $main,
				'main_relative' => SPP_Utils::relative_path( $main, $root ),
				'plugin_slug'   => $slug,
				'plugin_file'   => basename( $main ),
				'source_type'   => 'zip',
				'scan_type'     => $scan_type,
				'single_file'   => false,
			)
		);

		$wp_filesystem->delete( $temp_root, true );
		return $result;
	}

	/** Core scanning routine. */
	private function scan_target( array $target ) {
		$started = microtime( true );
		$root    = wp_normalize_path( $target['root'] );
		$main    = wp_normalize_path( $target['main_path'] );

		if ( ! file_exists( $main ) || ! is_readable( $main ) ) {
			return new WP_Error( 'spp_main_file_unreadable', __( 'The plugin main file cannot be read.', 'spp-ready-repo' ) );
		}

		$real_root = realpath( $root );
		$real_main = realpath( $main );
		if ( false === $real_root || false === $real_main || 0 !== strpos( wp_normalize_path( $real_main ), trailingslashit( wp_normalize_path( $real_root ) ) ) && wp_normalize_path( $real_main ) !== wp_normalize_path( $real_root ) ) {
			return new WP_Error( 'spp_invalid_target', __( 'The selected plugin path is outside the allowed scan directory.', 'spp-ready-repo' ) );
		}

		$headers = $this->read_headers( $main );
		$files   = $this->collect_files( $root, ! empty( $target['single_file'] ) ? $main : '' );
		if ( is_wp_error( $files ) ) {
			return $files;
		}

		$readme_path = trailingslashit( $root ) . 'readme.txt';
		$readme      = ( empty( $target['single_file'] ) && is_readable( $readme_path ) ) ? file_get_contents( $readme_path ) : ''; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local source inspection only.
		$deps        = $this->analyze_dependencies( $root, $files );
		$context     = array(
			'root'          => $root,
			'main_path'     => $main,
			'main_relative' => $target['main_relative'],
			'plugin_slug'   => $target['plugin_slug'],
			'plugin_file'   => $target['plugin_file'],
			'headers'       => $headers,
			'text_domain'   => ! empty( $headers['TextDomain'] ) ? $headers['TextDomain'] : $target['plugin_slug'],
			'requires_php'  => ! empty( $headers['RequiresPHP'] ) ? $headers['RequiresPHP'] : '7.4',
			'readme'        => (string) $readme,
			'files'         => $files,
			'dependencies'  => $deps,
		);

		$findings = SPP_Structural_Rules::scan_project( $context );
		$rules    = SPP_Rule_Registry::get_rules();
		$total_lines = 0;

		foreach ( $files as $file ) {
			if ( empty( $file['content'] ) ) {
				continue;
			}
			$total_lines += substr_count( $file['content'], "\n" ) + 1;
			foreach ( $rules as $rule ) {
				foreach ( $rule->scan_file( $file, $context ) as $finding ) {
					$findings[] = $finding;
				}
			}
		}

		$findings = $this->filter_findings( $findings, $target['scan_type'] );
		$findings = $this->deduplicate_findings( $findings );
		$findings = SPP_Repository::apply_decisions( $target['plugin_slug'], $findings );

		$result                 = new SPP_Scan_Result();
		$result->plugin_slug    = $target['plugin_slug'];
		$result->plugin_file    = $target['plugin_file'];
		$result->plugin_name    = ! empty( $headers['Name'] ) ? wp_strip_all_tags( $headers['Name'] ) : $target['plugin_slug'];
		$result->plugin_version = ! empty( $headers['Version'] ) ? sanitize_text_field( $headers['Version'] ) : '';
		$result->source_type    = $target['source_type'];
		$result->scan_type      = in_array( $target['scan_type'], array( 'quick', 'full' ), true ) ? $target['scan_type'] : 'full';
		$result->findings       = $findings;
		$result->total_files    = count( $files );
		$result->total_lines    = $total_lines;
		$result->scan_hash      = $this->scan_hash( $files );
		$result->score          = $this->calculate_score( $findings );
		$result->readiness_status = $this->readiness_status( $findings );
		$result->duration_ms    = (int) round( ( microtime( true ) - $started ) * 1000 );
		$result->metadata       = array(
			'requires_php' => $context['requires_php'],
			'text_domain'  => $context['text_domain'],
			'dependencies' => array(
				'composer' => isset( $deps['composer'] ) ? $deps['composer'] : array(),
				'npm'      => isset( $deps['npm'] ) ? $deps['npm'] : array(),
			),
			'rule_count' => count( $rules ),
			'scanner_version' => SPP_READY_REPO_VERSION,
		);

		return SPP_Repository::save_scan( $result );
	}

	/** Read plugin headers. */
	private function read_headers( $main ) {
		$headers = array(
			'Name'        => 'Plugin Name',
			'PluginURI'   => 'Plugin URI',
			'Version'     => 'Version',
			'Description' => 'Description',
			'Author'      => 'Author',
			'License'     => 'License',
			'LicenseURI'  => 'License URI',
			'TextDomain'  => 'Text Domain',
			'DomainPath'  => 'Domain Path',
			'RequiresWP'  => 'Requires at least',
			'RequiresPHP' => 'Requires PHP',
			'RequiresPlugins' => 'Requires Plugins',
		);
		return get_file_data( $main, $headers, 'plugin' );
	}

	/** Collect files with bounded text reads. */
	private function collect_files( $root, $single_file = '' ) {
		$max_files = max( 100, min( 20000, (int) $this->settings['max_files'] ) );
		$max_bytes = max( 64 * KB_IN_BYTES, min( 10 * MB_IN_BYTES, (int) $this->settings['max_file_kb'] * KB_IN_BYTES ) );
		$paths     = array();

		if ( $single_file ) {
			$paths[] = $single_file;
		} else {
			try {
				$iterator = new RecursiveIteratorIterator(
					new RecursiveDirectoryIterator( $root, FilesystemIterator::SKIP_DOTS ),
					RecursiveIteratorIterator::LEAVES_ONLY
				);
				foreach ( $iterator as $info ) {
					if ( ! $info->isFile() || $info->isLink() ) {
						continue;
					}
					$path     = wp_normalize_path( $info->getPathname() );
					$relative = SPP_Utils::relative_path( $path, $root );
					if ( ! $this->should_include_file( $relative ) ) {
						continue;
					}
					$paths[] = $path;
					if ( count( $paths ) >= $max_files ) {
						break;
					}
				}
			} catch ( UnexpectedValueException $e ) {
				return new WP_Error( 'spp_scan_directory_failed', __( 'The plugin directory could not be read completely.', 'spp-ready-repo' ) );
			}
		}

		$files = array();
		foreach ( $paths as $path ) {
			$size    = @filesize( $path );
			$relative = SPP_Utils::relative_path( $path, $root );
			$content = '';
			if ( SPP_Utils::is_text_file( $path ) && false !== $size && $size <= $max_bytes && is_readable( $path ) ) {
				$content = file_get_contents( $path ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local source inspection only.
				if ( false === $content ) { $content = ''; }
			}
			$files[] = array(
				'path'      => $path,
				'relative'  => $relative,
				'extension' => SPP_Utils::extension( $path ),
				'size'      => false === $size ? 0 : (int) $size,
				'mtime'     => @filemtime( $path ) ? (int) @filemtime( $path ) : 0,
				'content'   => $content,
			);
		}
		return $files;
	}

	/** Inclusion rules. */
	private function should_include_file( $relative ) {
		$normalized = '/' . strtolower( wp_normalize_path( $relative ) );
		if ( ! $this->settings['scan_vendor'] && false !== strpos( $normalized, '/vendor/' ) ) {
			return false;
		}
		if ( ! $this->settings['scan_minified'] && preg_match( '/\.min\.(?:js|css)$/', $normalized ) ) {
			return false;
		}
		return true;
	}

	/** Dependency metadata. */
	private function analyze_dependencies( $root, array $files ) {
		$map = array();
		foreach ( $files as $file ) { $map[ strtolower( $file['relative'] ) ] = $file; }
		$data = array( 'composer' => array(), 'npm' => array(), 'composer_json' => false, 'composer_lock' => false, 'vendor_present' => false );

		if ( isset( $map['composer.json'] ) && $map['composer.json']['content'] ) {
			$json = json_decode( $map['composer.json']['content'], true );
			$data['composer_json'] = true;
			if ( is_array( $json ) && ! empty( $json['require'] ) && is_array( $json['require'] ) ) {
				$data['composer'] = array_filter( $json['require'], static function ( $key ) { return 'php' !== strtolower( $key ); }, ARRAY_FILTER_USE_KEY );
			}
		}
		$data['composer_lock'] = isset( $map['composer.lock'] );
		if ( isset( $map['package.json'] ) && $map['package.json']['content'] ) {
			$json = json_decode( $map['package.json']['content'], true );
			if ( is_array( $json ) && ! empty( $json['dependencies'] ) && is_array( $json['dependencies'] ) ) {
				$data['npm'] = $json['dependencies'];
			}
		}
		foreach ( $files as $file ) {
			if ( 0 === strpos( strtolower( $file['relative'] ), 'vendor/' ) ) {
				$data['vendor_present'] = true;
				break;
			}
		}
		return $data;
	}

	/** Filter rules based on quick/full mode and settings. */
	private function filter_findings( array $findings, $scan_type ) {
		$quick_categories = array( 'repository', 'security', 'compatibility', 'packaging', 'i18n' );
		return array_values(
			array_filter(
				$findings,
				function ( $finding ) use ( $scan_type, $quick_categories ) {
					if ( 'quick' === $scan_type && ! in_array( $finding->category, $quick_categories, true ) ) {
						return false;
					}
					if ( ! $this->settings['secret_detection'] && 0 === strpos( $finding->rule_id, 'SPP.SECURITY.' ) && preg_match( '/(?:Secret|PrivateKey|AwsAccessKey)/', $finding->rule_id ) ) {
						return false;
					}
					if ( ! $this->settings['development_files'] && 0 === strpos( $finding->rule_id, 'SPP.PACKAGE.Development' ) ) {
						return false;
					}
					return true;
				}
			)
		);
	}

	/** De-duplicate exact fingerprints. */
	private function deduplicate_findings( array $findings ) {
		$out = array();
		$seen = array();
		foreach ( $findings as $finding ) {
			$key = $finding->fingerprint;
			if ( isset( $seen[ $key ] ) ) { continue; }
			$seen[ $key ] = true;
			$out[] = $finding;
		}
		return $out;
	}

	/** Weighted score. */
	private function calculate_score( array $findings ) {
		$weights = array( 'critical' => 18, 'high' => 8, 'medium' => 3, 'low' => 1, 'info' => 0 );
		$penalty = 0;
		foreach ( $findings as $finding ) {
			if ( in_array( $finding->status, array( 'ignored', 'false-positive', 'accepted-risk', 'fixed' ), true ) ) { continue; }
			$penalty += isset( $weights[ $finding->severity ] ) ? $weights[ $finding->severity ] : 2;
			if ( 'blocker' === $finding->repo_impact ) { $penalty += 2; }
		}
		return max( 0, min( 100, round( 100 - $penalty, 2 ) ) );
	}

	/** Human readiness state. */
	private function readiness_status( array $findings ) {
		$review = false;
		foreach ( $findings as $finding ) {
			if ( in_array( $finding->status, array( 'ignored', 'false-positive', 'accepted-risk', 'fixed' ), true ) ) { continue; }
			if ( 'blocker' === $finding->repo_impact ) { return 'not-ready'; }
			if ( 'needs-review' === $finding->repo_impact ) { $review = true; }
		}
		return $review ? 'review' : 'ready';
	}

	/** Scan hash based on package file metadata and text content hashes. */
	private function scan_hash( array $files ) {
		$ctx = hash_init( 'sha256' );
		foreach ( $files as $file ) {
			hash_update( $ctx, $file['relative'] . '|' . $file['size'] . '|' . hash( 'sha256', (string) $file['content'] ) . "\n" );
		}
		return hash_final( $ctx );
	}

	/** Detect a single top-level directory in ZIP. */
	private function detect_zip_root( $temp_root ) {
		$entries = array_values( array_filter( glob( trailingslashit( $temp_root ) . '*' ) ?: array() ) );
		if ( 1 === count( $entries ) && is_dir( $entries[0] ) ) {
			return wp_normalize_path( $entries[0] );
		}
		return untrailingslashit( wp_normalize_path( $temp_root ) );
	}

	/** Locate plugin file by Plugin Name header, favoring root-level files. */
	private function find_main_plugin_file( $root ) {
		$candidates = array_merge( glob( trailingslashit( $root ) . '*.php' ) ?: array(), glob( trailingslashit( $root ) . '*/*.php' ) ?: array() );
		foreach ( $candidates as $candidate ) {
			$data = get_file_data( $candidate, array( 'Name' => 'Plugin Name' ), 'plugin' );
			if ( ! empty( $data['Name'] ) ) {
				return wp_normalize_path( $candidate );
			}
		}
		return new WP_Error( 'spp_zip_no_plugin', __( 'No WordPress plugin main file with a Plugin Name header was found in the ZIP.', 'spp-ready-repo' ) );
	}
}
