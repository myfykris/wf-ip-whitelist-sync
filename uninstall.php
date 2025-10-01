<?php
/**
 * Fired when the plugin is uninstalled.
 *
 * @package WF_IP_Whitelist_Sync
 */

// If uninstall not called from WordPress, exit.
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

/**
 * Delete plugin data on uninstall.
 */

// Load database class for table cleanup
require_once plugin_dir_path( __FILE__ ) . 'includes/class-database.php';
require_once plugin_dir_path( __FILE__ ) . 'includes/class-settings.php';
require_once plugin_dir_path( __FILE__ ) . 'includes/class-cron.php';

// Drop database table
WFIPWS_Database::drop_table();

// Delete settings
WFIPWS_Settings::delete_all();

// Clear scheduled cron events
WFIPWS_Cron::clear_scheduled_events();

// Delete any transients
global $wpdb;
$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE 'wfipws_%' OR option_name LIKE '_transient_wfipws_%' OR option_name LIKE '_transient_timeout_wfipws_%'" );
