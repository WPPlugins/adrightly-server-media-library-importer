<?php
/**
 * Admin page, settings, and AJAX handlers.
 *
 * @package AdRightly_AMFS
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AdRightly_AMFS_Admin {

	/**
	 * Hook into WordPress admin.
	 */
	public function __construct() {
		add_action( 'admin_menu', array( $this, 'register_menu' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'wp_ajax_adrightly_amfs_browse', array( $this, 'ajax_browse' ) );
		add_action( 'wp_ajax_adrightly_amfs_import', array( $this, 'ajax_import' ) );
	}

	/**
	 * Add Media -> Add From Server submenu.
	 */
	public function register_menu() {
		add_media_page(
			__( 'Add Media From Server', 'adrightly-server-media-library-importer' ),
			__( 'Add From Server', 'adrightly-server-media-library-importer' ),
			'manage_options',
			'adrightly-server-media-library-importer',
			array( $this, 'render_page' )
		);
	}

	/**
	 * Register optional root subpath setting.
	 */
	public function register_settings() {
		register_setting(
			'adrightly_amfs_settings',
			'adrightly_amfs_root_subpath',
			array(
				'type'              => 'string',
				'sanitize_callback' => array( $this, 'sanitize_root_subpath' ),
				'default'           => '',
			)
		);
	}

	/**
	 * Strip traversal sequences from custom root subpath.
	 *
	 * @param string $value Raw option value.
	 * @return string
	 */
	public function sanitize_root_subpath( $value ) {
		$value = str_replace( array( '..', '\\', "\0" ), '', (string) $value );
		return trim( $value, '/' );
	}

	/**
	 * Enqueue admin CSS and JS only on our Media submenu page.
	 *
	 * @param string $hook Current admin page hook.
	 */
	public function enqueue_assets( $hook ) {
		if ( 'media_page_adrightly-server-media-library-importer' !== $hook ) {
			return;
		}

		wp_enqueue_style(
			'adrightly-amfs-admin',
			ADRIGHTLY_AMFS_URL . 'assets/css/admin.css',
			array(),
			ADRIGHTLY_AMFS_VERSION
		);

		wp_enqueue_script(
			'adrightly-amfs-admin',
			ADRIGHTLY_AMFS_URL . 'assets/js/admin.js',
			array(),
			ADRIGHTLY_AMFS_VERSION,
			true
		);

		wp_localize_script(
			'adrightly-amfs-admin',
			'adrightlyAmfsData',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'adrightly_amfs_nonce' ),
				'i18n'    => array(
					'loading'      => __( 'Loading directory...', 'adrightly-server-media-library-importer' ),
					'importing'    => __( 'Importing', 'adrightly-server-media-library-importer' ),
					'done'         => __( 'Import complete.', 'adrightly-server-media-library-importer' ),
					'noSelection'  => __( 'Select at least one allowed file to import.', 'adrightly-server-media-library-importer' ),
					'emptyDir'     => __( 'No folders or files found in this directory.', 'adrightly-server-media-library-importer' ),
					'disallowed'   => __( 'Disallowed MIME type', 'adrightly-server-media-library-importer' ),
				),
			)
		);
	}

	/**
	 * Render the Media -> Add From Server admin page.
	 */
	public function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'adrightly-server-media-library-importer' ) );
		}

		$root_subpath = get_option( 'adrightly_amfs_root_subpath', '' );
		?>
		<div class="wrap adrightly-amfs-wrap">
			<h1><?php esc_html_e( 'AdRightly Server Media Library Importer', 'adrightly-server-media-library-importer' ); ?></h1>
			<p class="description">
				<?php esc_html_e( 'Browse server folders and register or import FTP-uploaded files into the WordPress Media Library without hitting PHP upload limits.', 'adrightly-server-media-library-importer' ); ?>
			</p>

			<div class="adrightly-amfs-toolbar">
				<div class="adrightly-amfs-breadcrumbs" id="adrightly-amfs-breadcrumbs"></div>
				<div class="adrightly-amfs-actions">
					<label for="adrightly-amfs-mode"><?php esc_html_e( 'Import Mode:', 'adrightly-server-media-library-importer' ); ?></label>
					<select id="adrightly-amfs-mode">
						<option value="register"><?php esc_html_e( 'Register in place (files already in uploads/)', 'adrightly-server-media-library-importer' ); ?></option>
						<option value="copy"><?php esc_html_e( 'Copy into current uploads/YYYY/MM/', 'adrightly-server-media-library-importer' ); ?></option>
					</select>
					<button type="button" class="button button-primary" id="adrightly-amfs-import-btn" disabled>
						<?php esc_html_e( 'Import Selected', 'adrightly-server-media-library-importer' ); ?>
					</button>
				</div>
			</div>

			<div id="adrightly-amfs-progress" class="adrightly-amfs-progress" hidden>
				<div class="adrightly-amfs-progress-bar"><span id="adrightly-amfs-progress-fill"></span></div>
				<p id="adrightly-amfs-progress-text"></p>
			</div>

			<div id="adrightly-amfs-results" class="adrightly-amfs-results" hidden></div>

			<table class="wp-list-table widefat fixed striped adrightly-amfs-table">
				<thead>
					<tr>
						<td class="manage-column column-cb check-column">
							<input type="checkbox" id="adrightly-amfs-select-all" />
						</td>
						<th><?php esc_html_e( 'Name', 'adrightly-server-media-library-importer' ); ?></th>
						<th><?php esc_html_e( 'Type', 'adrightly-server-media-library-importer' ); ?></th>
						<th><?php esc_html_e( 'Size', 'adrightly-server-media-library-importer' ); ?></th>
						<th><?php esc_html_e( 'Modified (UTC)', 'adrightly-server-media-library-importer' ); ?></th>
					</tr>
				</thead>
				<tbody id="adrightly-amfs-tbody">
					<tr><td colspan="5"><?php esc_html_e( 'Loading directory...', 'adrightly-server-media-library-importer' ); ?></td></tr>
				</tbody>
			</table>

			<?php if ( current_user_can( 'manage_options' ) ) : ?>
				<form method="post" action="options.php" class="adrightly-amfs-settings">
					<?php settings_fields( 'adrightly_amfs_settings' ); ?>
					<h2><?php esc_html_e( 'Root Folder Setting', 'adrightly-server-media-library-importer' ); ?></h2>
					<table class="form-table" role="presentation">
						<tr>
							<th scope="row">
								<label for="adrightly_amfs_root_subpath"><?php esc_html_e( 'Custom Root Subpath (relative to WordPress root)', 'adrightly-server-media-library-importer' ); ?></label>
							</th>
							<td>
								<input type="text" id="adrightly_amfs_root_subpath" name="adrightly_amfs_root_subpath" value="<?php echo esc_attr( $root_subpath ); ?>" class="regular-text" placeholder="wp-content/uploads" />
								<p class="description">
									<?php esc_html_e( 'Leave blank to browse wp-content/uploads by default. Example: wp-content/ftp-imports', 'adrightly-server-media-library-importer' ); ?>
								</p>
							</td>
						</tr>
					</table>
					<?php submit_button( __( 'Save Root Setting', 'adrightly-server-media-library-importer' ) ); ?>
				</form>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * AJAX handler: list directory contents.
	 */
	public function ajax_browse() {
		check_ajax_referer( 'adrightly_amfs_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'adrightly-server-media-library-importer' ) ), 403 );
		}

		$path   = isset( $_POST['path'] ) ? sanitize_text_field( wp_unslash( $_POST['path'] ) ) : '';
		$result = AdRightly_AMFS_Filesystem::list_directory( $path );

		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ), 400 );
		}

		wp_send_json_success( $result );
	}

	/**
	 * AJAX handler: import a single file (called sequentially in batches by JS).
	 */
	public function ajax_import() {
		check_ajax_referer( 'adrightly_amfs_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'adrightly-server-media-library-importer' ) ), 403 );
		}

		$file = isset( $_POST['file'] ) ? sanitize_text_field( wp_unslash( $_POST['file'] ) ) : '';
		$mode = isset( $_POST['mode'] ) ? sanitize_key( wp_unslash( $_POST['mode'] ) ) : 'register';

		if ( ! in_array( $mode, array( 'register', 'copy' ), true ) ) {
			$mode = 'register';
		}

		$result = AdRightly_AMFS_Importer::import_file( $file, $mode );

		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ), 400 );
		}

		wp_send_json_success( $result );
	}
}
