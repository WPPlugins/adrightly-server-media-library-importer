<?php
/**
 * Safe filesystem browsing and path validation.
 *
 * @package AdRightly_AMFS
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AdRightly_AMFS_Filesystem {

	/**
	 * Resolve the configured root directory, strictly constrained within ABSPATH.
	 *
	 * @return string Absolute normalized path without trailing slash.
	 */
	public static function get_root_dir() {
		$upload_dir = wp_upload_dir();
		$default    = wp_normalize_path( untrailingslashit( $upload_dir['basedir'] ) );
		$custom     = get_option( 'adrightly_amfs_root_subpath', '' );

		if ( '' === $custom || ! is_string( $custom ) ) {
			return $default;
		}

		$candidate = wp_normalize_path( untrailingslashit( $default . '/' . ltrim( $custom, '/\\' ) ) );
		$real      = realpath( $candidate );

		if ( false === $real ) {
			return $default;
		}

		$real_norm = wp_normalize_path( untrailingslashit( $real ) );
		if ( 0 !== strpos( $real_norm . '/', $default . '/' ) ) {
			return $default;
		}

		return $real_norm;
	}

	/**
	 * Resolve a relative path under root_dir, blocking any directory traversal.
	 *
	 * @param string $relative_path Relative path from root_dir.
	 * @return string|WP_Error Absolute normalized path or WP_Error.
	 */
	public static function resolve_safe_path( $relative_path ) {
		$root          = self::get_root_dir();
		$relative_path = trim( str_replace( '\\', '/', (string) $relative_path ), '/' );

		if ( '' === $relative_path ) {
			return $root;
		}

		if ( false !== strpos( $relative_path, '..' ) || false !== strpos( $relative_path, "\0" ) ) {
			return new WP_Error( 'invalid_path', __( 'Invalid path.', 'adrightly-server-media-library-importer' ) );
		}

		$target = $root . '/' . $relative_path;
		$real   = realpath( $target );

		if ( false === $real ) {
			return new WP_Error( 'not_found', __( 'Path does not exist.', 'adrightly-server-media-library-importer' ) );
		}

		$real_norm = wp_normalize_path( untrailingslashit( $real ) );
		if ( $real_norm !== $root && 0 !== strpos( $real_norm, $root . '/' ) ) {
			return new WP_Error( 'outside_root', __( 'Path is outside the allowed root directory.', 'adrightly-server-media-library-importer' ) );
		}

		return $real_norm;
	}

	/**
	 * List directories and importable files inside a relative path.
	 *
	 * @param string $relative_path Relative path from root_dir.
	 * @return array|WP_Error
	 */
	public static function list_directory( $relative_path = '' ) {
		$abs_dir = self::resolve_safe_path( $relative_path );
		if ( is_wp_error( $abs_dir ) ) {
			return $abs_dir;
		}

		if ( ! is_dir( $abs_dir ) || ! is_readable( $abs_dir ) ) {
			return new WP_Error( 'unreadable_dir', __( 'Directory is not readable.', 'adrightly-server-media-library-importer' ) );
		}

		$entries = scandir( $abs_dir );
		if ( false === $entries ) {
			return new WP_Error( 'scan_failed', __( 'Could not read directory.', 'adrightly-server-media-library-importer' ) );
		}

		$root        = self::get_root_dir();
		$folders     = array();
		$files       = array();
		$allowed     = get_allowed_mime_types();
		$upload_dir  = wp_upload_dir();
		$uploads_abs = wp_normalize_path( untrailingslashit( $upload_dir['basedir'] ) );

		foreach ( $entries as $entry ) {
			if ( '.' === $entry || '..' === $entry || 0 === strpos( $entry, '.' ) ) {
				continue;
			}

			$full_path = $abs_dir . '/' . $entry;
			$rel_item  = ltrim( str_replace( $root, '', $full_path ), '/' );

			if ( is_dir( $full_path ) ) {
				$folders[] = array(
					'name' => $entry,
					'path' => $rel_item,
				);
				continue;
			}

			if ( ! is_file( $full_path ) || ! is_readable( $full_path ) ) {
				continue;
			}

			$check = wp_check_filetype_and_ext( $full_path, $entry, $allowed );
			$valid = ! empty( $check['type'] ) && ! empty( $check['ext'] );

			$files[] = array(
				'name'       => $entry,
				'path'       => $rel_item,
				'size'       => filesize( $full_path ),
				'size_human' => size_format( (int) filesize( $full_path ) ),
				'mtime'      => gmdate( 'Y-m-d H:i', (int) filemtime( $full_path ) ),
				'mime'       => $valid ? $check['type'] : '',
				'allowed'    => $valid,
				'in_uploads' => ( 0 === strpos( $full_path, $uploads_abs . '/' ) ),
			);
		}

		return array(
			'root'          => $root,
			'current_path'  => trim( str_replace( '\\', '/', (string) $relative_path ), '/' ),
			'folders'       => $folders,
			'files'         => $files,
		);
	}
}
