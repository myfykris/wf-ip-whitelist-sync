<?php
/**
 * Admin class for page routing and management.
 *
 * @package WF_IP_Whitelist_Sync
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * Class WFIPWS_Admin
 *
 * Handles admin interface and routing.
 */
class WFIPWS_Admin {

	/**
	 * Initialize admin functionality.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'add_admin_menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ) );
		add_action( 'admin_init', array( __CLASS__, 'handle_actions' ) );
	}

	/**
	 * Add admin menu items.
	 */
	public static function add_admin_menu() {
		add_menu_page(
			__( 'WF IP Sync', 'wf-ip-whitelist-sync' ),
			__( 'WF IP Sync', 'wf-ip-whitelist-sync' ),
			'manage_options',
			'wfipws-dashboard',
			array( __CLASS__, 'render_dashboard_page' ),
			'dashicons-shield',
			100
		);

		add_submenu_page(
			'wfipws-dashboard',
			__( 'Dashboard', 'wf-ip-whitelist-sync' ),
			__( 'Dashboard', 'wf-ip-whitelist-sync' ),
			'manage_options',
			'wfipws-dashboard',
			array( __CLASS__, 'render_dashboard_page' )
		);

		add_submenu_page(
			'wfipws-dashboard',
			__( 'Sync Sources', 'wf-ip-whitelist-sync' ),
			__( 'Sync Sources', 'wf-ip-whitelist-sync' ),
			'manage_options',
			'wfipws-sync-sources',
			array( __CLASS__, 'render_sync_sources_page' )
		);

		add_submenu_page(
			'wfipws-dashboard',
			__( 'Settings', 'wf-ip-whitelist-sync' ),
			__( 'Settings', 'wf-ip-whitelist-sync' ),
			'manage_options',
			'wfipws-settings',
			array( __CLASS__, 'render_settings_page' )
		);

		add_submenu_page(
			null, // Hidden from menu
			__( 'Manual Sync', 'wf-ip-whitelist-sync' ),
			__( 'Manual Sync', 'wf-ip-whitelist-sync' ),
			'manage_options',
			'wfipws-manual-sync',
			array( __CLASS__, 'render_manual_sync_page' )
		);

		add_submenu_page(
			null, // Hidden from menu
			__( 'Edit Sync Source', 'wf-ip-whitelist-sync' ),
			__( 'Edit Sync Source', 'wf-ip-whitelist-sync' ),
			'manage_options',
			'wfipws-edit-source',
			array( __CLASS__, 'render_edit_source_page' )
		);
	}

	/**
	 * Enqueue admin assets.
	 *
	 * @param string $hook Current admin page hook.
	 */
	public static function enqueue_assets( $hook ) {
		// Only load on our plugin pages
		if ( strpos( $hook, 'wfipws' ) === false ) {
			return;
		}

		wp_enqueue_style(
			'wfipws-admin',
			WFIPWS_PLUGIN_URL . 'assets/css/admin.css',
			array(),
			WFIPWS_VERSION
		);

		wp_enqueue_script(
			'wfipws-admin',
			WFIPWS_PLUGIN_URL . 'assets/js/admin.js',
			array( 'jquery' ),
			WFIPWS_VERSION,
			true
		);
	}

	/**
	 * Handle admin actions.
	 */
	public static function handle_actions() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		// Handle settings save
		if ( isset( $_POST['wfipws_save_settings'] ) ) {
			self::handle_save_settings();
		}

		// Handle source save
		if ( isset( $_POST['wfipws_save_source'] ) ) {
			self::handle_save_source();
		}

		// Handle source delete
		if ( isset( $_GET['action'] ) && 'delete' === $_GET['action'] && isset( $_GET['id'] ) ) {
			self::handle_delete_source();
		}
	}

	/**
	 * Handle settings save.
	 */
	private static function handle_save_settings() {
		check_admin_referer( 'wfipws_save_settings' );

		$settings = array(
			'automated_sync_enabled'  => isset( $_POST['automated_sync_enabled'] ),
			'use_ipv4'                => isset( $_POST['use_ipv4'] ),
			'use_ipv6'                => isset( $_POST['use_ipv6'] ),
			'global_ignore_list'      => WFIPWS_Settings::parse_ip_list( sanitize_textarea_field( wp_unslash( $_POST['global_ignore_list'] ?? '' ) ) ),
			'global_never_remove_list' => WFIPWS_Settings::parse_ip_list( sanitize_textarea_field( wp_unslash( $_POST['global_never_remove_list'] ?? '' ) ) ),
			'global_never_add_list'   => WFIPWS_Settings::parse_ip_list( sanitize_textarea_field( wp_unslash( $_POST['global_never_add_list'] ?? '' ) ) ),
		);

		WFIPWS_Settings::update( $settings );

		add_settings_error(
			'wfipws_messages',
			'wfipws_message',
			__( 'Settings saved successfully.', 'wf-ip-whitelist-sync' ),
			'success'
		);

		set_transient( 'wfipws_settings_saved', true, 5 );
	}

	/**
	 * Handle source save.
	 */
	private static function handle_save_source() {
		check_admin_referer( 'wfipws_save_source' );

		$source_id = isset( $_POST['source_id'] ) ? absint( $_POST['source_id'] ) : 0;

		$data = array(
			'label'              => sanitize_text_field( wp_unslash( $_POST['label'] ?? '' ) ),
			'description'        => sanitize_textarea_field( wp_unslash( $_POST['description'] ?? '' ) ),
			'status'             => sanitize_text_field( wp_unslash( $_POST['status'] ?? 'enabled' ) ),
			'url'                => esc_url_raw( wp_unslash( $_POST['url'] ?? '' ) ),
			'format'             => sanitize_text_field( wp_unslash( $_POST['format'] ?? 'json' ) ),
			'ip_format'          => sanitize_text_field( wp_unslash( $_POST['ip_format'] ?? 'cidr' ) ),
			'ip_version'         => sanitize_text_field( wp_unslash( $_POST['ip_version'] ?? 'both' ) ),
			'remove_old_entries' => isset( $_POST['remove_old_entries'] ) ? 1 : 0,
			'sync_interval'      => sanitize_text_field( wp_unslash( $_POST['sync_interval'] ?? 'daily' ) ),
		);

		if ( $source_id > 0 ) {
			WFIPWS_Sync_Source::update( $source_id, $data );
			$message = __( 'Sync source updated successfully.', 'wf-ip-whitelist-sync' );
		} else {
			$source_id = WFIPWS_Sync_Source::create( $data );
			$message   = __( 'Sync source created successfully.', 'wf-ip-whitelist-sync' );
		}

		set_transient( 'wfipws_source_saved', $message, 5 );

		wp_safe_redirect( admin_url( 'admin.php?page=wfipws-sync-sources' ) );
		exit;
	}

	/**
	 * Handle source delete.
	 */
	private static function handle_delete_source() {
		check_admin_referer( 'wfipws_delete_source_' . absint( $_GET['id'] ) );

		$source_id = absint( $_GET['id'] );
		WFIPWS_Sync_Source::delete( $source_id );

		set_transient( 'wfipws_source_deleted', true, 5 );

		wp_safe_redirect( admin_url( 'admin.php?page=wfipws-sync-sources' ) );
		exit;
	}

	/**
	 * Render dashboard page.
	 */
	public static function render_dashboard_page() {
		require_once WFIPWS_PLUGIN_DIR . 'admin/dashboard.php';
	}

	/**
	 * Render sync sources page.
	 */
	public static function render_sync_sources_page() {
		require_once WFIPWS_PLUGIN_DIR . 'admin/sync-sources.php';
	}

	/**
	 * Render settings page.
	 */
	public static function render_settings_page() {
		require_once WFIPWS_PLUGIN_DIR . 'admin/settings.php';
	}

	/**
	 * Render manual sync page.
	 */
	public static function render_manual_sync_page() {
		$step = isset( $_GET['step'] ) ? absint( $_GET['step'] ) : 1;

		switch ( $step ) {
			case 2:
				require_once WFIPWS_PLUGIN_DIR . 'admin/manual-sync-step2.php';
				break;
			case 3:
				require_once WFIPWS_PLUGIN_DIR . 'admin/manual-sync-step3.php';
				break;
			default:
				require_once WFIPWS_PLUGIN_DIR . 'admin/manual-sync-step1.php';
				break;
		}
	}

	/**
	 * Render edit source page.
	 */
	public static function render_edit_source_page() {
		require_once WFIPWS_PLUGIN_DIR . 'admin/sync-source-edit.php';
	}
}
