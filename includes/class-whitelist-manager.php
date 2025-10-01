<?php
/**
 * Whitelist Manager class.
 *
 * @package WF_IP_Whitelist_Sync
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * Class WFIPWS_Whitelist_Manager
 *
 * Manages WordFence whitelist operations.
 */
class WFIPWS_Whitelist_Manager {

	/**
	 * Check if WordFence is available.
	 *
	 * @return bool
	 */
	public static function is_wordfence_available() {
		return class_exists( 'wfConfig' );
	}

	/**
	 * Get the current whitelist.
	 *
	 * @return array|WP_Error Array of IPs or WP_Error on failure.
	 */
	public static function get_current_whitelist() {
		if ( ! self::is_wordfence_available() ) {
			return new WP_Error(
				'wordfence_unavailable',
				__( 'WordFence is not installed or active', 'wf-ip-whitelist-sync' )
			);
		}

		$whitelist_str = wfConfig::get( 'whitelisted', '' );

		if ( empty( $whitelist_str ) ) {
			return array();
		}

		// Split by comma and newline
		$ips = preg_split( '/[,\n\r]+/', $whitelist_str );

		// Trim and filter empty entries
		$ips = array_map( 'trim', $ips );
		$ips = array_filter( $ips );

		// Normalize all entries
		$normalized = array();
		foreach ( $ips as $ip ) {
			$normalized_ip = WFIPWS_IP_Normalizer::normalize( $ip );
			if ( false !== $normalized_ip ) {
				$normalized[] = $normalized_ip;
			}
		}

		return $normalized;
	}

	/**
	 * Apply changes to the whitelist.
	 *
	 * @param array $to_add    IPs to add.
	 * @param array $to_remove IPs to remove.
	 * @return array|WP_Error Array with 'success', 'added_count', 'removed_count' or WP_Error.
	 */
	public static function apply_changes( $to_add, $to_remove ) {
		do_action( 'wfipws_before_apply', $to_add, $to_remove );

		if ( ! self::is_wordfence_available() ) {
			return new WP_Error(
				'wordfence_unavailable',
				__( 'WordFence is not installed or active', 'wf-ip-whitelist-sync' )
			);
		}

		// Get current whitelist
		$current_whitelist = self::get_current_whitelist();
		if ( is_wp_error( $current_whitelist ) ) {
			return $current_whitelist;
		}

		// Normalize removal and addition lists
		$to_add_normalized    = WFIPWS_IP_Normalizer::normalize_list( $to_add );
		$to_remove_normalized = WFIPWS_IP_Normalizer::normalize_list( $to_remove );

		$original_count = count( $current_whitelist );

		// Remove entries
		$removed_count = 0;
		foreach ( $to_remove_normalized as $ip_to_remove ) {
			$key = array_search( $ip_to_remove, $current_whitelist, true );
			if ( false !== $key ) {
				unset( $current_whitelist[ $key ] );
				$removed_count++;
			}
		}

		// Add entries (avoid duplicates)
		$added_count = 0;
		foreach ( $to_add_normalized as $ip_to_add ) {
			if ( ! in_array( $ip_to_add, $current_whitelist, true ) ) {
				$current_whitelist[] = $ip_to_add;
				$added_count++;
			}
		}

		// Re-index array
		$current_whitelist = array_values( $current_whitelist );

		// Save to WordFence
		$whitelist_str = implode( ',', $current_whitelist );
		wfConfig::set( 'whitelisted', $whitelist_str );

		$result = array(
			'success'        => true,
			'added_count'    => $added_count,
			'removed_count'  => $removed_count,
			'total_count'    => count( $current_whitelist ),
			'original_count' => $original_count,
		);

		do_action( 'wfipws_after_apply', $result );

		return $result;
	}

	/**
	 * Add IPs to whitelist.
	 *
	 * @param array $ips IPs to add.
	 * @return array|WP_Error Result array or WP_Error.
	 */
	public static function add_ips( $ips ) {
		return self::apply_changes( $ips, array() );
	}

	/**
	 * Remove IPs from whitelist.
	 *
	 * @param array $ips IPs to remove.
	 * @return array|WP_Error Result array or WP_Error.
	 */
	public static function remove_ips( $ips ) {
		return self::apply_changes( array(), $ips );
	}

	/**
	 * Test if an IP is in the whitelist.
	 *
	 * @param string $ip IP to test.
	 * @return bool|WP_Error True if in whitelist, false if not, WP_Error on failure.
	 */
	public static function is_whitelisted( $ip ) {
		$current_whitelist = self::get_current_whitelist();
		if ( is_wp_error( $current_whitelist ) ) {
			return $current_whitelist;
		}

		$normalized_ip = WFIPWS_IP_Normalizer::normalize( $ip );
		if ( false === $normalized_ip ) {
			return false;
		}

		return in_array( $normalized_ip, $current_whitelist, true );
	}
}
