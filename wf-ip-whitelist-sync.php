<?php
/**
 * Plugin Name: WordFence IP Whitelist Sync
 * Plugin URI: https://github.com/myfykris/wf-ip-whitelist-sync
 * Description: Automatically fetch and sync IP ranges from various services to the WordFence whitelist.
 * Version: 1.0.0
 * Author: Kris Bailey
 * Author URI: mailto:kris@krisbailey.com
 * License: Apache 2.0
 * Text Domain: wf-ip-whitelist-sync
 *
 * @package WF_IP_Whitelist_Sync
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * Currently plugin version.
 */
define( 'WFIPWS_VERSION', '1.0.0' );
define( 'WFIPWS_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'WFIPWS_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'WFIPWS_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );

/**
 * The code that runs during plugin activation.
 */
function wfipws_activate_plugin() {
	require_once WFIPWS_PLUGIN_DIR . 'includes/class-database.php';
	WFIPWS_Database::create_tables();
	WFIPWS_Database::seed_initial_sources();

	require_once WFIPWS_PLUGIN_DIR . 'includes/class-settings.php';
	WFIPWS_Settings::initialize_defaults();

	require_once WFIPWS_PLUGIN_DIR . 'includes/class-cron.php';
	WFIPWS_Cron::schedule_events();
}
register_activation_hook( __FILE__, 'wfipws_activate_plugin' );

/**
 * The code that runs during plugin deactivation.
 */
function wfipws_deactivate_plugin() {
	require_once WFIPWS_PLUGIN_DIR . 'includes/class-cron.php';
	WFIPWS_Cron::clear_scheduled_events();
}
register_deactivation_hook( __FILE__, 'wfipws_deactivate_plugin' );

/**
 * Load plugin text domain for translations.
 */
function wfipws_load_textdomain() {
	load_plugin_textdomain(
		'wf-ip-whitelist-sync',
		false,
		dirname( WFIPWS_PLUGIN_BASENAME ) . '/languages/'
	);
}
add_action( 'plugins_loaded', 'wfipws_load_textdomain' );

/**
 * Initialize the plugin.
 */
function wfipws_init() {
	// Load core classes
	require_once WFIPWS_PLUGIN_DIR . 'includes/class-database.php';
	require_once WFIPWS_PLUGIN_DIR . 'includes/class-settings.php';
	require_once WFIPWS_PLUGIN_DIR . 'includes/class-sync-source.php';
	require_once WFIPWS_PLUGIN_DIR . 'includes/class-ip-normalizer.php';
	require_once WFIPWS_PLUGIN_DIR . 'includes/class-fetcher.php';
	require_once WFIPWS_PLUGIN_DIR . 'includes/class-parser.php';
	require_once WFIPWS_PLUGIN_DIR . 'includes/class-diff-calculator.php';
	require_once WFIPWS_PLUGIN_DIR . 'includes/class-whitelist-manager.php';
	require_once WFIPWS_PLUGIN_DIR . 'includes/class-cron.php';

	// Load admin functionality
	if ( is_admin() ) {
		require_once WFIPWS_PLUGIN_DIR . 'includes/class-admin.php';
		WFIPWS_Admin::init();
	}
}
add_action( 'plugins_loaded', 'wfipws_init' );
