<?php
/**
 * Settings management class.
 *
 * @package WF_IP_Whitelist_Sync
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * Class WFIPWS_Settings
 *
 * Manages global plugin settings.
 */
class WFIPWS_Settings {

	/**
	 * Option name for storing settings.
	 */
	const OPTION_NAME = 'wfipws_settings';

	/**
	 * Default settings.
	 *
	 * @return array
	 */
	public static function get_defaults() {
		return array(
			'automated_sync_enabled'  => true,
			'use_ipv4'                => true,
			'use_ipv6'                => true,
			'global_ignore_list'      => array(),
			'global_never_remove_list' => array(),
			'global_never_add_list'   => array(),
		);
	}

	/**
	 * Initialize default settings.
	 */
	public static function initialize_defaults() {
		if ( false === get_option( self::OPTION_NAME ) ) {
			update_option( self::OPTION_NAME, self::get_defaults() );
		}
	}

	/**
	 * Get all settings.
	 *
	 * @return array
	 */
	public static function get_all() {
		$settings = get_option( self::OPTION_NAME, array() );
		return wp_parse_args( $settings, self::get_defaults() );
	}

	/**
	 * Get a specific setting.
	 *
	 * @param string $key     Setting key.
	 * @param mixed  $default Default value if setting doesn't exist.
	 * @return mixed
	 */
	public static function get( $key, $default = null ) {
		$settings = self::get_all();
		if ( isset( $settings[ $key ] ) ) {
			return $settings[ $key ];
		}
		return $default;
	}

	/**
	 * Update a specific setting.
	 *
	 * @param string $key   Setting key.
	 * @param mixed  $value Setting value.
	 * @return bool
	 */
	public static function set( $key, $value ) {
		$settings         = self::get_all();
		$settings[ $key ] = $value;
		return update_option( self::OPTION_NAME, $settings );
	}

	/**
	 * Update multiple settings at once.
	 *
	 * @param array $new_settings Array of settings to update.
	 * @return bool
	 */
	public static function update( $new_settings ) {
		$settings = self::get_all();
		$settings = array_merge( $settings, $new_settings );
		return update_option( self::OPTION_NAME, $settings );
	}

	/**
	 * Delete all settings.
	 *
	 * @return bool
	 */
	public static function delete_all() {
		return delete_option( self::OPTION_NAME );
	}

	/**
	 * Parse IP list from textarea input (one per line).
	 *
	 * @param string $input Raw textarea input.
	 * @return array
	 */
	public static function parse_ip_list( $input ) {
		if ( empty( $input ) ) {
			return array();
		}

		$lines = explode( "\n", $input );
		$ips   = array();

		foreach ( $lines as $line ) {
			$line = trim( $line );
			if ( ! empty( $line ) ) {
				$ips[] = $line;
			}
		}

		return $ips;
	}

	/**
	 * Format IP list for textarea display (one per line).
	 *
	 * @param array $ips Array of IP addresses/ranges.
	 * @return string
	 */
	public static function format_ip_list( $ips ) {
		if ( ! is_array( $ips ) ) {
			return '';
		}
		return implode( "\n", $ips );
	}
}
