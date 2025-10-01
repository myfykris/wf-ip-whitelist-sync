<?php
/**
 * Database management class.
 *
 * @package WF_IP_Whitelist_Sync
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * Class WFIPWS_Database
 *
 * Handles database table creation and management.
 */
class WFIPWS_Database {

	/**
	 * Get the table name with WordPress prefix.
	 *
	 * @return string
	 */
	public static function get_table_name() {
		global $wpdb;
		return $wpdb->prefix . 'wfipws_sync_sources';
	}

	/**
	 * Create database tables.
	 */
	public static function create_tables() {
		global $wpdb;

		$table_name      = self::get_table_name();
		$charset_collate = $wpdb->get_charset_collate();

		$sql = "CREATE TABLE IF NOT EXISTS $table_name (
			id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
			label VARCHAR(255) NOT NULL,
			description TEXT,
			status ENUM('enabled', 'enabled_automatic', 'disabled') NOT NULL DEFAULT 'enabled',
			url VARCHAR(500) NOT NULL,
			format ENUM('json', 'xml', 'csv') NOT NULL DEFAULT 'json',
			ip_format ENUM('cidr', 'plain') NOT NULL DEFAULT 'cidr',
			ip_version ENUM('ipv4', 'ipv6', 'both') NOT NULL DEFAULT 'both',
			remove_old_entries TINYINT(1) NOT NULL DEFAULT 1,
			sync_interval VARCHAR(50) NOT NULL DEFAULT 'daily',
			last_applied_data LONGTEXT,
			last_fetched_data LONGTEXT,
			last_fetch_status VARCHAR(50),
			last_fetch_error TEXT,
			last_fetched_at DATETIME,
			last_file_modified DATETIME,
			last_applied_file_modified DATETIME,
			created_at DATETIME NOT NULL,
			updated_at DATETIME NOT NULL,
			PRIMARY KEY  (id),
			KEY status (status)
		) $charset_collate;";

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta( $sql );
	}

	/**
	 * Seed initial Google sync sources.
	 */
	public static function seed_initial_sources() {
		global $wpdb;
		$table_name = self::get_table_name();

		// Check if we already have sources
		$count = $wpdb->get_var( "SELECT COUNT(*) FROM $table_name" );
		if ( $count > 0 ) {
			return; // Already seeded
		}

		$sources = array(
			array(
				'label'       => 'Google Crawler Bots',
				'description' => 'IP ranges for Google crawler bots',
				'url'         => 'https://developers.google.com/static/search/apis/ipranges/googlebot.json',
			),
			array(
				'label'       => 'Google Special Case Crawlers',
				'description' => 'IP ranges for Google special case crawlers including ad bots',
				'url'         => 'https://developers.google.com/static/search/apis/ipranges/special-crawlers.json',
			),
			array(
				'label'       => 'Google User Triggered Fetches',
				'description' => 'IP ranges for Google user triggered fetchers',
				'url'         => 'https://developers.google.com/static/search/apis/ipranges/user-triggered-fetchers.json',
			),
			array(
				'label'       => 'Google Google Triggered Fetches',
				'description' => 'IP ranges for Google triggered fetchers',
				'url'         => 'https://developers.google.com/static/search/apis/ipranges/user-triggered-fetchers-google.json',
			),
		);

		$now = current_time( 'mysql' );

		foreach ( $sources as $source ) {
			$wpdb->insert(
				$table_name,
				array(
					'label'              => $source['label'],
					'description'        => $source['description'],
					'status'             => 'enabled_automatic',
					'url'                => $source['url'],
					'format'             => 'json',
					'ip_format'          => 'cidr',
					'ip_version'         => 'both',
					'remove_old_entries' => 1,
					'sync_interval'      => 'daily',
					'created_at'         => $now,
					'updated_at'         => $now,
				),
				array(
					'%s', // label
					'%s', // description
					'%s', // status
					'%s', // url
					'%s', // format
					'%s', // ip_format
					'%s', // ip_version
					'%d', // remove_old_entries
					'%s', // sync_interval
					'%s', // created_at
					'%s', // updated_at
				)
			);
		}
	}

	/**
	 * Drop the database table (used during uninstall).
	 */
	public static function drop_table() {
		global $wpdb;
		$table_name = self::get_table_name();
		$wpdb->query( "DROP TABLE IF EXISTS $table_name" );
	}
}
