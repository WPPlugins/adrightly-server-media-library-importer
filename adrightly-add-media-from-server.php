<?php
/**
 * Plugin Name:       AdRightly Server Media Library Importer
 * Plugin URI:        https://wordpress.org/plugins/adrightly-server-media-library-importer/
 * Description:       Browse server folders and register or import FTP-uploaded files into the WordPress Media Library in batches without PHP upload limits.
 * Version:           1.0.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            AdRightly
 * Author URI:        https://profiles.wordpress.org/adrightly/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       adrightly-server-media-library-importer
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'ADRIGHTLY_AMFS_VERSION', '1.0.0' );
define( 'ADRIGHTLY_AMFS_FILE', __FILE__ );
define( 'ADRIGHTLY_AMFS_DIR', plugin_dir_path( __FILE__ ) );
define( 'ADRIGHTLY_AMFS_URL', plugin_dir_url( __FILE__ ) );

require_once ADRIGHTLY_AMFS_DIR . 'includes/class-adrightly-amfs-filesystem.php';
require_once ADRIGHTLY_AMFS_DIR . 'includes/class-adrightly-amfs-importer.php';
require_once ADRIGHTLY_AMFS_DIR . 'includes/class-adrightly-amfs-admin.php';

add_action(
	'plugins_loaded',
	static function () {
		if ( is_admin() ) {
			new AdRightly_AMFS_Admin();
		}
	}
);
