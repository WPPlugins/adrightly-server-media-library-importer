=== AdRightly Server Media Library Importer ===
Contributors: adrightly
Tags: media, ftp, upload, import, server
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Browse server folders and register or import FTP-uploaded files into the WordPress Media Library in batches without PHP upload limits.

== Description ==

**AdRightly: Add Media From Server** lets site administrators browse files already uploaded to the server via FTP, SFTP, or SSH and register or import them into the WordPress Media Library.

Built as a clean, PHP 8.2+ and WordPress 6.x/7.x compatible replacement for legacy server-import tools, it runs 100% locally with zero external APIs and zero upsell nags.

**Key Features:**
* **Browse Server Folders:** Navigate `wp-content/uploads` or a custom root subfolder relative to your WordPress installation.
* **Two Import Modes:** Register files in place inside `uploads/`, or Copy into `uploads/adrightly-server-media-library-importer/`.
* **Batched AJAX Import:** Imports files sequentially with a live progress bar so large batches or big video/audio files never hit PHP execution timeouts.
* **Strict Security:** Enforces `upload_files` capability, WordPress nonces, directory traversal protection, and `wp_check_filetype_and_ext()` MIME validation.

== Installation ==

1. Upload the `adrightly-add-media-from-server` folder to `/wp-content/plugins/` or install via the WordPress Plugins screen.
2. Activate the plugin through the **Plugins** menu in WordPress.
3. Go to **Media -> Add From Server** to browse and import files.

== Changelog ==

= 1.0.0 =
* Initial release.
