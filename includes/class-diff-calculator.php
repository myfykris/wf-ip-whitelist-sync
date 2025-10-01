<?php
/**
 * Diff Calculator class.
 *
 * @package WF_IP_Whitelist_Sync
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * Class WFIPWS_Diff_Calculator
 *
 * Calculates differences between IP lists.
 */
class WFIPWS_Diff_Calculator {

	/**
	 * Calculate diff between old and new IP lists.
	 *
	 * @param array $old_ips Old IP list.
	 * @param array $new_ips New IP list.
	 * @param array $source  Source configuration.
	 * @return array Array with 'to_add' and 'to_remove'.
	 */
	public static function calculate( $old_ips, $new_ips, $source = array() ) {
		// Normalize both lists
		$old_ips = array_map( 'trim', $old_ips );
		$new_ips = array_map( 'trim', $new_ips );

		// Remove duplicates
		$old_ips = array_unique( $old_ips );
		$new_ips = array_unique( $new_ips );

		// Calculate differences
		$to_add    = array_diff( $new_ips, $old_ips );
		$to_remove = array_diff( $old_ips, $new_ips );

		// Check source setting for removing old entries
		if ( ! empty( $source ) && isset( $source['remove_old_entries'] ) && ! $source['remove_old_entries'] ) {
			// Don't remove old entries
			$to_remove = array();
		}

		// Apply global filters
		$global_ignore      = WFIPWS_Settings::get( 'global_ignore_list', array() );
		$global_never_add   = WFIPWS_Settings::get( 'global_never_add_list', array() );
		$global_never_remove = WFIPWS_Settings::get( 'global_never_remove_list', array() );

		// Remove ignored IPs from both lists
		if ( ! empty( $global_ignore ) ) {
			$to_add    = self::filter_out( $to_add, $global_ignore );
			$to_remove = self::filter_out( $to_remove, $global_ignore );
		}

		// Apply never add filter
		if ( ! empty( $global_never_add ) ) {
			$to_add = self::filter_out( $to_add, $global_never_add );
		}

		// Apply never remove filter
		if ( ! empty( $global_never_remove ) ) {
			$to_remove = self::filter_out( $to_remove, $global_never_remove );
		}

		// Apply filters hook
		$to_add    = apply_filters( 'wfipws_addition_list', array_values( $to_add ), $source );
		$to_remove = apply_filters( 'wfipws_removal_list', array_values( $to_remove ), $source );

		return array(
			'to_add'    => array_values( $to_add ),
			'to_remove' => array_values( $to_remove ),
		);
	}

	/**
	 * Filter out IPs from a list based on a filter list.
	 *
	 * @param array $ips        IPs to filter.
	 * @param array $filter_ips IPs to filter out.
	 * @return array Filtered IPs.
	 */
	private static function filter_out( $ips, $filter_ips ) {
		$filtered = array();

		foreach ( $ips as $ip ) {
			$should_keep = true;

			foreach ( $filter_ips as $filter_ip ) {
				if ( self::ips_match( $ip, $filter_ip ) ) {
					$should_keep = false;
					break;
				}
			}

			if ( $should_keep ) {
				$filtered[] = $ip;
			}
		}

		return $filtered;
	}

	/**
	 * Check if two IPs match.
	 *
	 * @param string $ip1 First IP.
	 * @param string $ip2 Second IP.
	 * @return bool
	 */
	private static function ips_match( $ip1, $ip2 ) {
		// Direct match
		if ( $ip1 === $ip2 ) {
			return true;
		}

		// Normalize and compare
		$normalized1 = WFIPWS_IP_Normalizer::normalize( $ip1 );
		$normalized2 = WFIPWS_IP_Normalizer::normalize( $ip2 );

		if ( false !== $normalized1 && false !== $normalized2 ) {
			return $normalized1 === $normalized2;
		}

		return false;
	}

	/**
	 * Parse JSON IP data into array.
	 *
	 * @param string $json_data JSON string.
	 * @return array
	 */
	public static function parse_json_ips( $json_data ) {
		if ( empty( $json_data ) ) {
			return array();
		}

		$decoded = json_decode( $json_data, true );

		if ( json_last_error() !== JSON_ERROR_NONE || ! is_array( $decoded ) ) {
			return array();
		}

		return $decoded;
	}

	/**
	 * Encode IPs to JSON.
	 *
	 * @param array $ips IP list.
	 * @return string
	 */
	public static function encode_ips_to_json( $ips ) {
		if ( empty( $ips ) || ! is_array( $ips ) ) {
			return wp_json_encode( array() );
		}

		return wp_json_encode( array_values( $ips ) );
	}
}
