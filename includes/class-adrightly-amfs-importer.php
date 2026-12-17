<?php
/**
 * Media Library importer for server files.
 *
 * @package AdRightly_AMFS
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AdRightly_AMFS_Importer {

	/**
	 * Import a single server file into the WordPress Media Library.
	 *
	 * @param string $relative_path Relative path from configured root.
	 * @param string $mode          Import mode: 'register' or 'copy'.
	 * @return array|WP_Error Attachment data array or WP_Error.
	 */
	public static function import_file( $relative_path, $mode = 'register' ) {
		$source_path = AdRightly_AMFS_Filesystem::resolve_safe_path( $relative_path );
		if ( is_wp_error( $source_path ) ) {
			return $source_path;
		}

		if ( ! is_file( $source_path ) || ! is_readable( $source_path ) ) {
			return new WP_Error( 'unreadable_file', __( 'File is not readable.', 'adrightly-server-media-library-importer' ) );
		}

		$filename = basename( $source_path );
		$allowed  = array(
			'jpg|jpeg|jpe' => 'image/jpeg',
			'gif'          => 'image/gif',
			'png'          => 'image/png',
			'webp'         => 'image/webp',
			'avif'         => 'image/avif',
			'mp3|m4a|m4b'  => 'audio/mpeg',
			'wav'          => 'audio/wav',
			'ogg|oga'      => 'audio/ogg',
			'mp4|m4v'      => 'video/mp4',
			'mov|qt'       => 'video/quicktime',
			'webm'         => 'video/webm',
			'pdf'          => 'application/pdf',
		);
		$checked  = wp_check_filetype_and_ext( $source_path, $filename, $allowed );

		if ( empty( $checked['type'] ) || empty( $checked['ext'] ) ) {
			return new WP_Error( 'disallowed_type', __( 'File type is not permitted for server import.', 'adrightly-server-media-library-importer' ) );
		}

		$upload_dir  = wp_upload_dir();
		$uploads_abs = wp_normalize_path( untrailingslashit( $upload_dir['basedir'] ) );
		$uploads_url = untrailingslashit( $upload_dir['baseurl'] );
		$in_uploads  = ( 0 === strpos( $source_path, $uploads_abs . '/' ) );

		if ( 'register' === $mode && ! $in_uploads ) {
			$mode = 'copy';
		}

		$dest_path = $source_path;

		if ( 'copy' === $mode ) {
			$subdir     = ! empty( $upload_dir['subdir'] ) ? $upload_dir['subdir'] : '';
			$target_dir = wp_normalize_path( untrailingslashit( $uploads_abs . '/adrightly-server-media-library-importer' . $subdir ) );
			if ( ! wp_mkdir_p( $target_dir ) ) {
				return new WP_Error( 'mkdir_failed', __( 'Could not create target uploads directory.', 'adrightly-server-media-library-importer' ) );
			}

			$unique_name = wp_unique_filename( $target_dir, $filename );
			$dest_path   = $target_dir . '/' . $unique_name;

			if ( ! @copy( $source_path, $dest_path ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
				return new WP_Error( 'copy_failed', __( 'Could not copy file to uploads directory.', 'adrightly-server-media-library-importer' ) );
			}
		}

		$rel_to_uploads = ltrim( str_replace( $uploads_abs, '', $dest_path ), '/' );
		$file_url       = $uploads_url . '/' . $rel_to_uploads;
		$title          = preg_replace( '/\.[^.]+$/', '', basename( $dest_path ) );

		$attachment = array(
			'guid'           => $file_url,
			'post_mime_type' => $checked['type'],
			'post_title'     => sanitize_text_field( $title ),
			'post_content'   => '',
			'post_status'    => 'inherit',
		);

		$attach_id = wp_insert_attachment( $attachment, $dest_path, 0, true );
		if ( is_wp_error( $attach_id ) ) {
			return $attach_id;
		}

		if ( ! function_exists( 'wp_generate_attachment_metadata' ) ) {
			require_once ABSPATH . 'wp-admin/includes/image.php';
		}

		$attach_data = wp_generate_attachment_metadata( $attach_id, $dest_path );
		wp_update_attachment_metadata( $attach_id, $attach_data );

		return array(
			'id'       => $attach_id,
			'filename' => basename( $dest_path ),
			'url'      => $file_url,
			'edit_url' => get_edit_post_link( $attach_id, 'raw' ),
		);
	}
}
