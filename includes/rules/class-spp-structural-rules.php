<?php
/**
 * Project-level repository, packaging, i18n, and dependency checks.
 *
 * @package SPP_Ready_Repo
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class SPP_Structural_Rules {

	/**
	 * Scan project structure.
	 *
	 * @param array $scan Scan context.
	 * @return SPP_Finding[]
	 */
	public static function scan_project( array $scan ) {
		$findings = array();
		$headers  = isset( $scan['headers'] ) ? $scan['headers'] : array();
		$root     = $scan['root'];
		$slug     = $scan['plugin_slug'];
		$main_rel = isset( $scan['main_relative'] ) ? $scan['main_relative'] : '';
		$readme   = isset( $scan['readme'] ) ? $scan['readme'] : '';

		self::header_checks( $findings, $headers, $slug, $main_rel, $scan );
		self::readme_checks( $findings, $readme, $headers, $slug, $scan );
		self::package_checks( $findings, $scan );
		self::i18n_checks( $findings, $scan );
		self::dependency_checks( $findings, $scan );
		self::prefix_checks( $findings, $scan );

		return $findings;
	}

	/** Header checks. */
	private static function header_checks( array &$findings, array $headers, $slug, $main_rel, array $scan ) {
		$required = array(
			'Name'    => array( 'SPP.REPO.PluginName', 'critical', 'blocker', __( 'Plugin Name header is missing', 'spp-ready-repo' ), __( 'Add a clear Plugin Name header to the main plugin file.', 'spp-ready-repo' ) ),
			'Version' => array( 'SPP.REPO.Version', 'critical', 'blocker', __( 'Version header is missing', 'spp-ready-repo' ), __( 'Add a Version header using a normal release version such as 1.0.0.', 'spp-ready-repo' ) ),
		);
		foreach ( $required as $key => $rule ) {
			if ( empty( $headers[ $key ] ) ) {
				$findings[] = self::finding( $scan, $rule[0], 'repository', $rule[1], $rule[2], $rule[3], __( 'The main plugin file does not provide this required identity information.', 'spp-ready-repo' ), $main_rel, 1, '', $rule[4], 'https://developer.wordpress.org/plugins/plugin-basics/header-requirements/' );
			}
		}

		if ( empty( $headers['Description'] ) ) {
			$findings[] = self::finding( $scan, 'SPP.REPO.Description', 'repository', 'medium', 'needs-review', __( 'Plugin description is missing', 'spp-ready-repo' ), __( 'A short description helps users and reviewers understand what the plugin does.', 'spp-ready-repo' ), $main_rel, 1, '', __( 'Add a concise Description header that explains the plugin purpose without marketing claims that cannot be verified.', 'spp-ready-repo' ) );
		}
		if ( empty( $headers['License'] ) ) {
			$findings[] = self::finding( $scan, 'SPP.REPO.LicenseHeader', 'repository', 'high', 'blocker', __( 'License header is missing', 'spp-ready-repo' ), __( 'WordPress.org plugins must use a GPL-compatible license, and the distributed code should state its license clearly.', 'spp-ready-repo' ), $main_rel, 1, '', __( 'Add a GPL-compatible License header such as GPL-2.0-or-later and include compatible licensing for bundled code.', 'spp-ready-repo' ), 'https://developer.wordpress.org/plugins/wordpress-org/detailed-plugin-guidelines/' );
		} elseif ( ! preg_match( '/(?:GPL|GNU GENERAL PUBLIC LICENSE)/i', $headers['License'] ) ) {
			$findings[] = self::finding( $scan, 'SPP.REPO.LicenseReview', 'repository', 'high', 'needs-review', __( 'License needs compatibility review', 'spp-ready-repo' ), __( 'The declared license is not obviously identified as GPL-compatible by this scanner.', 'spp-ready-repo' ), $main_rel, 1, '', __( 'Confirm that the plugin and all bundled code use GPL-compatible licenses. This automated check cannot make a legal determination.', 'spp-ready-repo' ), 'https://developer.wordpress.org/plugins/wordpress-org/detailed-plugin-guidelines/' );
		}

		if ( empty( $headers['TextDomain'] ) ) {
			$findings[] = self::finding( $scan, 'SPP.REPO.TextDomain', 'i18n', 'medium', 'needs-review', __( 'Text Domain header is missing', 'spp-ready-repo' ), __( 'A stable text domain lets WordPress.org translation tools associate strings with the plugin.', 'spp-ready-repo' ), $main_rel, 1, '', sprintf(
				/* translators: %s: expected plugin slug/text domain. */
				__( 'Add Text Domain: %s if that will be the final plugin slug.', 'spp-ready-repo' ),
				$slug
			), 'https://developer.wordpress.org/plugins/internationalization/how-to-internationalize-your-plugin/' );
		} elseif ( sanitize_key( $headers['TextDomain'] ) !== sanitize_key( $slug ) ) {
			$findings[] = self::finding( $scan, 'SPP.REPO.TextDomainSlug', 'i18n', 'medium', 'needs-review', __( 'Text domain and plugin slug differ', 'spp-ready-repo' ), sprintf(
				/* translators: 1: detected text domain, 2: scanned plugin slug. */
				__( 'The text domain is "%1$s" while the scanned plugin slug is "%2$s".', 'spp-ready-repo' ),
				$headers['TextDomain'],
				$slug
			), $main_rel, 1, '', __( 'For WordPress.org distribution, use the final repository slug consistently as the text domain.', 'spp-ready-repo' ), 'https://developer.wordpress.org/plugins/internationalization/how-to-internationalize-your-plugin/' );
		}

		if ( empty( $headers['RequiresPHP'] ) ) {
			$findings[] = self::finding( $scan, 'SPP.REPO.RequiresPHPHeader', 'compatibility', 'low', 'advisory', __( 'Requires PHP header is missing', 'spp-ready-repo' ), __( 'Declaring the minimum supported PHP version prevents installation on incompatible environments.', 'spp-ready-repo' ), $main_rel, 1, '', __( 'Add a Requires PHP header that matches the oldest PHP version your code is tested to support.', 'spp-ready-repo' ) );
		}

		if ( preg_match( '/(?:^|-)wordpress(?:-|$)/i', $slug ) || preg_match( '/(?:^|-)plugin(?:-|$)/i', $slug ) ) {
			$findings[] = self::finding( $scan, 'SPP.REPO.RestrictedSlugWord', 'repository', 'medium', 'needs-review', __( 'Plugin slug may need a naming review', 'spp-ready-repo' ), __( 'WordPress.org has naming restrictions around terms such as “WordPress” and “Plugin” in plugin slugs.', 'spp-ready-repo' ), $main_rel, 1, '', __( 'Check the current Plugin Developer FAQ before submission and choose an independent, non-confusing slug.', 'spp-ready-repo' ), 'https://developer.wordpress.org/plugins/wordpress-org/plugin-developer-faq/' );
		}

		if ( preg_match( '/[A-Z\s]/', basename( $scan['root'] ) ) ) {
			$findings[] = self::finding( $scan, 'SPP.REPO.SlugFormat', 'repository', 'low', 'advisory', __( 'Plugin folder name is not a clean lowercase slug', 'spp-ready-repo' ), __( 'A predictable lowercase, hyphen-separated directory name is easier to package and aligns with repository slugs.', 'spp-ready-repo' ), '', 0, '', __( 'Use a lowercase folder name containing letters, numbers, and hyphens, for example spp-ready-repo.', 'spp-ready-repo' ) );
		}
	}

	/** Readme checks. */
	private static function readme_checks( array &$findings, $readme, array $headers, $slug, array $scan ) {
		if ( '' === trim( $readme ) ) {
			$findings[] = self::finding( $scan, 'SPP.REPO.ReadmeMissing', 'repository', 'critical', 'blocker', __( 'readme.txt is missing', 'spp-ready-repo' ), __( 'The WordPress.org directory uses readme.txt for the public plugin listing and release metadata.', 'spp-ready-repo' ), 'readme.txt', 0, '', __( 'Create a WordPress.org-formatted readme.txt with description, installation instructions, changelog, license, and compatibility fields.', 'spp-ready-repo' ), 'https://developer.wordpress.org/plugins/wordpress-org/how-your-readme-txt-works/' );
			return;
		}

		$fields = array(
			'Stable tag'      => array( 'SPP.REPO.ReadmeStableTag', 'high', 'blocker', __( 'Stable tag is missing from readme.txt', 'spp-ready-repo' ) ),
			'Requires at least'=> array( 'SPP.REPO.ReadmeRequiresWP', 'medium', 'needs-review', __( 'Requires at least is missing from readme.txt', 'spp-ready-repo' ) ),
			'Requires PHP'    => array( 'SPP.REPO.ReadmeRequiresPHP', 'medium', 'needs-review', __( 'Requires PHP is missing from readme.txt', 'spp-ready-repo' ) ),
			'Tested up to'    => array( 'SPP.REPO.ReadmeTested', 'medium', 'needs-review', __( 'Tested up to is missing from readme.txt', 'spp-ready-repo' ) ),
			'License'         => array( 'SPP.REPO.ReadmeLicense', 'medium', 'needs-review', __( 'License is missing from readme.txt', 'spp-ready-repo' ) ),
		);
		foreach ( $fields as $label => $rule ) {
			if ( ! preg_match( '/^' . preg_quote( $label, '/' ) . ':\s*\S+/mi', $readme ) ) {
				$findings[] = self::finding( $scan, $rule[0], 'repository', $rule[1], $rule[2], $rule[3], sprintf(
					/* translators: %s: readme metadata field name. */
					__( 'The "%s" metadata field was not found in readme.txt.', 'spp-ready-repo' ),
					$label
				), 'readme.txt', 1, '', sprintf(
					/* translators: %s: readme metadata field name. */
					__( 'Add a valid "%s:" field near the top of readme.txt.', 'spp-ready-repo' ),
					$label
				), 'https://developer.wordpress.org/plugins/wordpress-org/how-your-readme-txt-works/' );
			}
		}

		if ( ! preg_match( '/^==\s*Description\s*==/mi', $readme ) ) {
			$findings[] = self::finding( $scan, 'SPP.REPO.ReadmeDescriptionSection', 'repository', 'medium', 'needs-review', __( 'Description section is missing from readme.txt', 'spp-ready-repo' ), __( 'The public directory page needs a clear description section.', 'spp-ready-repo' ), 'readme.txt', 1, '', __( 'Add a == Description == section that explains the plugin in plain language.', 'spp-ready-repo' ) );
		}
		if ( ! preg_match( '/^==\s*Installation\s*==/mi', $readme ) ) {
			$findings[] = self::finding( $scan, 'SPP.REPO.ReadmeInstallationSection', 'repository', 'low', 'advisory', __( 'Installation section is missing from readme.txt', 'spp-ready-repo' ), __( 'Installation guidance reduces support friction for users.', 'spp-ready-repo' ), 'readme.txt', 1, '', __( 'Add a short == Installation == section with the steps needed to activate and use the plugin.', 'spp-ready-repo' ) );
		}
		if ( ! preg_match( '/^==\s*Changelog\s*==/mi', $readme ) ) {
			$findings[] = self::finding( $scan, 'SPP.REPO.ReadmeChangelogSection', 'repository', 'low', 'advisory', __( 'Changelog section is missing from readme.txt', 'spp-ready-repo' ), __( 'A changelog helps users understand what changed between releases.', 'spp-ready-repo' ), 'readme.txt', 1, '', __( 'Add a concise == Changelog == section and keep it updated with each release.', 'spp-ready-repo' ) );
		}

		if ( ! empty( $headers['Version'] ) && preg_match( '/^Stable tag:\s*([^\r\n]+)/mi', $readme, $m ) ) {
			$stable = trim( $m[1] );
			if ( 'trunk' !== strtolower( $stable ) && $stable !== trim( $headers['Version'] ) ) {
				$findings[] = self::finding( $scan, 'SPP.REPO.StableTagMismatch', 'repository', 'high', 'blocker', __( 'Stable tag and plugin version do not match', 'spp-ready-repo' ), sprintf(
				/* translators: 1: readme stable tag, 2: plugin header version. */
				__( 'readme.txt declares stable tag %1$s while the main plugin header declares version %2$s.', 'spp-ready-repo' ),
				$stable,
				$headers['Version']
			), 'readme.txt', 1, '', __( 'Keep release metadata synchronized before packaging the plugin.', 'spp-ready-repo' ) );
			}
		}

		if ( ! empty( $headers['Name'] ) && preg_match( '/^===\s*(.*?)\s*===/m', $readme, $m ) ) {
			if ( strtolower( trim( $m[1] ) ) !== strtolower( trim( $headers['Name'] ) ) ) {
				$findings[] = self::finding( $scan, 'SPP.REPO.ReadmeNameMismatch', 'repository', 'low', 'advisory', __( 'Readme title and Plugin Name differ', 'spp-ready-repo' ), __( 'Different names can confuse users and make release packaging harder to verify.', 'spp-ready-repo' ), 'readme.txt', 1, '', __( 'Use the same public plugin name in the main header and readme title unless there is a deliberate reason not to.', 'spp-ready-repo' ) );
			}
		}
	}

	/** Packaging checks. */
	private static function package_checks( array &$findings, array $scan ) {
		$files       = isset( $scan['files'] ) ? $scan['files'] : array();
		$settings    = get_option( 'spp_ready_repo_settings', array() );
		$max_files   = isset( $settings['max_files'] ) ? max( 100, (int) $settings['max_files'] ) : 5000;
		$total_bytes = 0;

		if ( count( $files ) >= $max_files ) {
			$findings[] = self::finding( $scan, 'SPP.SCAN.FileLimitReached', 'packaging', 'medium', 'needs-review', __( 'The scan reached its file safety limit', 'spp-ready-repo' ), sprintf(
			/* translators: %d: number of files processed before the scan safety limit was reached. */
			__( 'The scan processed %d files, which matches the configured maximum. Additional files may exist and may not have been reviewed.', 'spp-ready-repo' ),
			count( $files )
		), '', 0, '', __( 'Increase the maximum files setting and run the scan again before relying on the report for release readiness.', 'spp-ready-repo' ) );
		}
		$seen        = array();

		foreach ( $files as $file ) {
			$relative = $file['relative'];
			$lower    = strtolower( $relative );
			$total_bytes += isset( $file['size'] ) ? (int) $file['size'] : 0;

			$checks = array(
				array( '/(^|\/)\.env(?:\.|$)/', 'SPP.PACKAGE.EnvFile', 'critical', 'blocker', __( 'Environment file is included in the package', 'spp-ready-repo' ), __( 'Remove .env files from distributed plugin packages. They frequently contain site-specific credentials.', 'spp-ready-repo' ) ),
				array( '/(^|\/)node_modules\//', 'SPP.PACKAGE.NodeModules', 'high', 'needs-review', __( 'node_modules is included in the package', 'spp-ready-repo' ), __( 'Ship built production assets instead of the complete node_modules development tree.', 'spp-ready-repo' ) ),
				array( '/(^|\/)\.git\//', 'SPP.PACKAGE.GitDirectory', 'low', 'needs-review', __( '.git metadata is included', 'spp-ready-repo' ), __( 'Remove repository metadata from the release ZIP.', 'spp-ready-repo' ) ),
				array( '/\.(?:sql|sqlite|sqlite3)$/', 'SPP.PACKAGE.DatabaseDump', 'high', 'needs-review', __( 'Database dump file is included', 'spp-ready-repo' ), __( 'Remove database exports from the release package unless there is a documented, non-sensitive sample-data reason.', 'spp-ready-repo' ) ),
				array( '/\.(?:log|trace)$/', 'SPP.PACKAGE.LogFile', 'medium', 'needs-review', __( 'Log or trace file is included', 'spp-ready-repo' ), __( 'Remove generated logs and traces before release.', 'spp-ready-repo' ) ),
				array( '/\.(?:bak|backup|old|orig|swp|tmp)$/', 'SPP.PACKAGE.BackupFile', 'medium', 'needs-review', __( 'Backup or temporary file is included', 'spp-ready-repo' ), __( 'Remove editor backups and temporary copies from the release package.', 'spp-ready-repo' ) ),
				array( '/\.(?:zip|tar|tgz|gz|rar|7z)$/', 'SPP.PACKAGE.NestedArchive', 'medium', 'needs-review', __( 'Nested archive is included', 'spp-ready-repo' ), __( 'Confirm the nested archive is necessary. Remove build artifacts and source archives that users do not need.', 'spp-ready-repo' ) ),
				array( '/\.map$/', 'SPP.PACKAGE.SourceMap', 'low', 'advisory', __( 'JavaScript/CSS source map is included', 'spp-ready-repo' ), __( 'Source maps are valid when intentionally shipped, but review them for embedded source code, paths, or development-only material.', 'spp-ready-repo' ) ),
				array( '/(^|\/)(?:phpunit\.xml(?:\.dist)?|\.phpcs\.xml(?:\.dist)?|\.eslintrc(?:\..*)?|\.stylelintrc(?:\..*)?)$/', 'SPP.PACKAGE.DevelopmentConfig', 'low', 'advisory', __( 'Development configuration is included', 'spp-ready-repo' ), __( 'Development configuration is not automatically wrong, but release packages should contain only files that provide value to users or reviewers.', 'spp-ready-repo' ) ),
			);

			foreach ( $checks as $check ) {
				if ( preg_match( $check[0], $lower ) && empty( $seen[ $check[1] ] ) ) {
					$findings[] = self::finding( $scan, $check[1], 'packaging', $check[2], $check[3], $check[4], sprintf(
						/* translators: %s: relative file path found in the plugin package. */
						__( 'Found: %s', 'spp-ready-repo' ),
						$relative
					), $relative, 0, '', $check[5] );
					$seen[ $check[1] ] = true;
				}
			}

			$ext = strtolower( pathinfo( $relative, PATHINFO_EXTENSION ) );
			if ( in_array( $ext, array( 'exe', 'dll', 'dylib', 'so', 'bin', 'phar' ), true ) && empty( $seen['binary'] ) ) {
				$findings[] = self::finding( $scan, 'SPP.PACKAGE.BinaryExecutable', 'packaging', 'high', 'needs-review', __( 'Executable or compiled binary is included', 'spp-ready-repo' ), sprintf(
				/* translators: %s: relative path to the detected binary file. */
				__( 'The package contains %s. Binary files require careful repository and licensing review.', 'spp-ready-repo' ),
				$relative
			), $relative, 0, '', __( 'Confirm the binary is necessary, safe, redistributable, and acceptable under the current WordPress.org guidelines. Prefer auditable source where possible.', 'spp-ready-repo' ), 'https://developer.wordpress.org/plugins/wordpress-org/detailed-plugin-guidelines/' );
				$seen['binary'] = true;
			}

			if ( isset( $file['size'] ) && $file['size'] > 5 * MB_IN_BYTES && empty( $seen['large-file'] ) ) {
				$findings[] = self::finding( $scan, 'SPP.PACKAGE.LargeFile', 'packaging', 'medium', 'needs-review', __( 'Large file found in the package', 'spp-ready-repo' ), sprintf(
				/* translators: 1: relative file path, 2: human-readable file size. */
				__( '%1$s is approximately %2$s.', 'spp-ready-repo' ),
				$relative,
				size_format( $file['size'], 1 )
			), $relative, 0, '', __( 'Confirm the file is necessary for normal plugin operation and optimized for distribution.', 'spp-ready-repo' ) );
				$seen['large-file'] = true;
			}
		}

		if ( $total_bytes > 20 * MB_IN_BYTES ) {
			$findings[] = self::finding( $scan, 'SPP.PACKAGE.LargePackage', 'packaging', 'medium', 'needs-review', __( 'Plugin package is relatively large', 'spp-ready-repo' ), sprintf(
			/* translators: %s: human-readable uncompressed package size. */
			__( 'The scanned directory is approximately %s before ZIP compression.', 'spp-ready-repo' ),
			size_format( $total_bytes, 1 )
		), '', 0, '', __( 'Review large assets, bundled dependencies, development files, and duplicate libraries. Keep only what the distributed plugin needs.', 'spp-ready-repo' ) );
		}
	}

	/** Internationalization consistency checks. */
	private static function i18n_checks( array &$findings, array $scan ) {
		$text_domain = ! empty( $scan['text_domain'] ) ? $scan['text_domain'] : $scan['plugin_slug'];
		$seen        = array();

		foreach ( $scan['files'] as $file ) {
			if ( ! in_array( $file['extension'], array( 'php', 'inc', 'phtml' ), true ) || empty( $file['content'] ) ) {
				continue;
			}

			foreach ( self::translation_domain_literals( $file['content'] ) as $literal ) {
				$domain = $literal['domain'];
				if ( $domain === $text_domain || isset( $seen[ $domain ] ) ) {
					continue;
				}
				$line = SPP_Utils::line_from_offset( $file['content'], $literal['offset'] );
				$findings[] = self::finding(
					$scan,
					'SPP.I18N.TextDomainMismatch',
					'i18n',
					'medium',
					'needs-review',
					__( 'A different text domain is used in translation calls', 'spp-ready-repo' ),
					sprintf(
					/* translators: 1: detected text domain, 2: expected plugin text domain. */
					__( 'Found text domain "%1$s" while the expected domain is "%2$s".', 'spp-ready-repo' ),
					$domain,
					$text_domain
				),
					$file['relative'],
					$line,
					SPP_Utils::snippet( $file['content'], $line ),
					sprintf(
					/* translators: %s: expected plugin text domain. */
					__( 'Use "%s" consistently for strings owned by this plugin. Bundled third-party libraries may legitimately use their own domain.', 'spp-ready-repo' ),
					$text_domain
				),
					'https://developer.wordpress.org/plugins/internationalization/how-to-internationalize-your-plugin/'
				);
				$seen[ $domain ] = true;
				if ( count( $seen ) >= 5 ) {
					return;
				}
			}
		}
	}

	/**
	 * Extract literal text-domain arguments from known WordPress translation calls.
	 * Token parsing avoids treating examples, comments, and regex strings as real calls.
	 *
	 * @param string $content PHP source.
	 * @return array[]
	 */
	private static function translation_domain_literals( $content ) {
		$positions = array(
			'__'          => 1,
			'_e'          => 1,
			'esc_html__'  => 1,
			'esc_html_e'  => 1,
			'esc_attr__'  => 1,
			'esc_attr_e'  => 1,
			'_x'          => 2,
			'_n'          => 3,
		);
		$tokens = token_get_all( $content );
		$stream = array();
		$offset = 0;

		foreach ( $tokens as $token ) {
			$text = is_array( $token ) ? $token[1] : $token;
			$stream[] = array( 'token' => $token, 'text' => $text, 'offset' => $offset );
			$offset += strlen( $text );
		}

		$out   = array();
		$count = count( $stream );
		for ( $i = 0; $i < $count; $i++ ) {
			$token = $stream[ $i ]['token'];
			if ( ! is_array( $token ) || T_STRING !== $token[0] ) {
				continue;
			}
			$name = strtolower( $token[1] );
			if ( ! isset( $positions[ $name ] ) ) {
				continue;
			}

			$open_index = null;
			for ( $n = $i + 1; $n < $count; $n++ ) {
				$next = $stream[ $n ]['token'];
				if ( is_array( $next ) && in_array( $next[0], array( T_WHITESPACE, T_COMMENT, T_DOC_COMMENT ), true ) ) {
					continue;
				}
				if ( '(' === $next ) {
					$open_index = $n;
				}
				break;
			}
			if ( null === $open_index ) {
				continue;
			}

			$target_arg = $positions[ $name ];
			$arg_index  = 0;
			$depth      = 0;
			$arg_tokens = array();
			for ( $n = $open_index; $n < $count; $n++ ) {
				$current = $stream[ $n ]['token'];
				if ( '(' === $current ) {
					$depth++;
					if ( 1 === $depth ) {
						continue;
					}
				} elseif ( ')' === $current ) {
					if ( 1 === $depth ) {
						if ( $arg_index === $target_arg ) {
							self::append_literal_domain( $out, $arg_tokens );
						}
						break;
					}
					$depth--;
				}

				if ( 1 === $depth && ',' === $current ) {
					if ( $arg_index === $target_arg ) {
						self::append_literal_domain( $out, $arg_tokens );
						break;
					}
					$arg_index++;
					$arg_tokens = array();
					continue;
				}

				if ( 1 === $depth && $arg_index === $target_arg ) {
					$arg_tokens[] = $stream[ $n ];
				}
			}
		}
		return $out;
	}

	/**
	 * Add a domain only when the argument is one literal string.
	 *
	 * @param array $out Output collection.
	 * @param array $tokens Argument tokens.
	 * @return void
	 */
	private static function append_literal_domain( array &$out, array $tokens ) {
		$significant = array_values(
			array_filter(
				$tokens,
				static function ( $entry ) {
					$token = $entry['token'];
					return ! ( is_array( $token ) && in_array( $token[0], array( T_WHITESPACE, T_COMMENT, T_DOC_COMMENT ), true ) );
				}
			)
		);
		if ( 1 !== count( $significant ) || ! is_array( $significant[0]['token'] ) || T_CONSTANT_ENCAPSED_STRING !== $significant[0]['token'][0] ) {
			return;
		}
		$raw = $significant[0]['token'][1];
		if ( strlen( $raw ) < 2 ) {
			return;
		}
		$quote  = $raw[0];
		$domain = substr( $raw, 1, -1 );
		$domain = "'" === $quote ? str_replace( array( "\\'", '\\\\' ), array( "'", '\\' ), $domain ) : stripcslashes( $domain );
		$out[] = array( 'domain' => $domain, 'offset' => $significant[0]['offset'] );
	}

	/** Dependency checks and summary findings. */
	private static function dependency_checks( array &$findings, array $scan ) {
		$deps = isset( $scan['dependencies'] ) ? $scan['dependencies'] : array();
		if ( ! empty( $deps['composer'] ) ) {
			$count = count( $deps['composer'] );
			$findings[] = self::finding( $scan, 'SPP.DEP.ComposerSummary', 'dependencies', 'info', 'advisory', __( 'Composer dependencies detected', 'spp-ready-repo' ), sprintf(
				/* translators: %d: number of production Composer dependencies. */
				_n( '%d production Composer dependency was detected.', '%d production Composer dependencies were detected.', $count, 'spp-ready-repo' ),
				$count
			), 'composer.json', 1, '', __( 'Review licenses, bundled source, update strategy, and whether the release ZIP includes only runtime dependencies.', 'spp-ready-repo' ) );
		}
		if ( ! empty( $deps['npm'] ) ) {
			$count = count( $deps['npm'] );
			$findings[] = self::finding( $scan, 'SPP.DEP.NpmSummary', 'dependencies', 'info', 'advisory', __( 'JavaScript dependencies detected', 'spp-ready-repo' ), sprintf(
				/* translators: %d: number of production JavaScript dependencies. */
				_n( '%d production JavaScript dependency was detected.', '%d production JavaScript dependencies were detected.', $count, 'spp-ready-repo' ),
				$count
			), 'package.json', 1, '', __( 'Ship the production build, review dependency licenses, and avoid distributing unnecessary development packages.', 'spp-ready-repo' ) );
		}
		if ( ! empty( $deps['composer_json'] ) && empty( $deps['composer_lock'] ) ) {
			$findings[] = self::finding( $scan, 'SPP.DEP.ComposerLockMissing', 'dependencies', 'low', 'advisory', __( 'composer.lock is not included', 'spp-ready-repo' ), __( 'A lock file can make application-style builds reproducible, although libraries have different practices.', 'spp-ready-repo' ), 'composer.json', 1, '', __( 'Decide on a reproducible release process. If dependencies are bundled into the release, document and pin what was reviewed.', 'spp-ready-repo' ) );
		}
		if ( ! empty( $deps['vendor_present'] ) && empty( $deps['composer_json'] ) ) {
			$findings[] = self::finding( $scan, 'SPP.DEP.VendorWithoutManifest', 'dependencies', 'medium', 'needs-review', __( 'vendor directory found without composer.json', 'spp-ready-repo' ), __( 'Bundled dependencies are harder to identify and audit without their package manifest.', 'spp-ready-repo' ), 'vendor/', 0, '', __( 'Include appropriate dependency/license metadata or document why the vendor directory is not Composer-managed.', 'spp-ready-repo' ) );
		}
	}

	/** Simple global-name collision checks. */
	private static function prefix_checks( array &$findings, array $scan ) {
		$generic = array( 'init', 'save', 'update', 'delete', 'settings', 'register', 'activate', 'deactivate', 'render', 'enqueue', 'install', 'uninstall', 'login', 'logout' );
		$count   = 0;
		foreach ( $scan['files'] as $file ) {
			if ( $count >= 5 || ! in_array( $file['extension'], array( 'php', 'inc', 'phtml' ), true ) || empty( $file['content'] ) ) {
				continue;
			}
			$code = SPP_Utils::php_code_only( $file['content'] );
			if ( preg_match_all( '/(?:^|[;{}]\s*)function\s+([A-Za-z_][A-Za-z0-9_]*)\s*\(/mi', $code, $matches, PREG_OFFSET_CAPTURE ) ) {
				foreach ( $matches[1] as $match ) {
					$name = strtolower( $match[0] );
					if ( in_array( $name, $generic, true ) || ( strlen( $name ) < 8 && false === strpos( $name, '_' ) ) ) {
						$line = SPP_Utils::line_from_offset( $code, $match[1] );
						$findings[] = self::finding( $scan, 'SPP.REPO.GlobalPrefix', 'repository', 'medium', 'needs-review', __( 'Global function may be too generic', 'spp-ready-repo' ), sprintf(
							/* translators: %s: detected global PHP function name. */
							__( 'The global function "%s" has a name that may collide with another plugin or theme.', 'spp-ready-repo' ),
							$match[0]
						), $file['relative'], $line, SPP_Utils::snippet( $file['content'], $line ), __( 'Prefix global functions uniquely or place application code inside a unique PHP namespace/class structure.', 'spp-ready-repo' ), 'https://developer.wordpress.org/plugins/plugin-basics/best-practices/' );
						$count++;
						if ( $count >= 5 ) {
							break 2;
						}
					}
				}
			}
		}
	}

	/** Finding builder. */
	private static function finding( array $scan, $rule_id, $category, $severity, $repo_impact, $title, $message, $file_path, $line, $snippet, $recommendation, $docs_url = '' ) {
		return new SPP_Finding(
			array(
				'rule_id'        => $rule_id,
				'category'       => $category,
				'severity'       => $severity,
				'repo_impact'    => $repo_impact,
				'title'          => $title,
				'message'        => $message,
				'file_path'      => $file_path,
				'line'           => $line,
				'code_snippet'   => $snippet,
				'recommendation' => $recommendation,
				'docs_url'       => $docs_url,
				'fingerprint'    => SPP_Utils::fingerprint( $scan['plugin_slug'], $rule_id, $file_path, $snippet ? $snippet : $title ),
			)
		);
	}
}
