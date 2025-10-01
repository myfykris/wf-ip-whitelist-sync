<?php
/**
 * IP Normalizer class.
 *
 * @package WF_IP_Whitelist_Sync
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * Class WFIPWS_IP_Normalizer
 *
 * Handles IP address normalization and validation.
 */
class WFIPWS_IP_Normalizer {

	/**
	 * Normalize an IP address or range to standard format.
	 *
	 * Standard format:
	 * - Single IP: Keep as-is (e.g., 192.168.1.1)
	 * - CIDR: Convert to range (e.g., 192.168.1.0/24 -> 192.168.1.0-192.168.1.255)
	 * - Range: Keep as-is (e.g., 192.168.1.0-192.168.1.255)
	 *
	 * @param string $ip IP address or range.
	 * @return string|false Normalized IP or false on failure.
	 */
	public static function normalize( $ip ) {
		$ip = trim( $ip );

		if ( empty( $ip ) ) {
			return false;
		}

		// Already a range (contains hyphen)?
		if ( strpos( $ip, '-' ) !== false ) {
			return self::validate_range( $ip ) ? $ip : false;
		}

		// CIDR notation?
		if ( strpos( $ip, '/' ) !== false ) {
			return self::cidr_to_range( $ip );
		}

		// Single IP address
		if ( self::validate_ip( $ip ) ) {
			return $ip;
		}

		return false;
	}

	/**
	 * Convert CIDR notation to IP range.
	 *
	 * @param string $cidr CIDR notation (e.g., 192.168.1.0/24).
	 * @return string|false IP range or false on failure.
	 */
	public static function cidr_to_range( $cidr ) {
		$parts = explode( '/', $cidr );
		if ( count( $parts ) !== 2 ) {
			return false;
		}

		$ip     = trim( $parts[0] );
		$prefix = intval( $parts[1] );

		// IPv4
		if ( filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 ) ) {
			if ( $prefix < 0 || $prefix > 32 ) {
				return false;
			}

			$ip_long  = ip2long( $ip );
			$mask     = -1 << ( 32 - $prefix );
			$start_ip = $ip_long & $mask;
			$end_ip   = $start_ip | ( ~$mask & 0xFFFFFFFF );

			return long2ip( $start_ip ) . '-' . long2ip( $end_ip );
		}

		// IPv6
		if ( filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6 ) ) {
			if ( $prefix < 0 || $prefix > 128 ) {
				return false;
			}

			// For IPv6, we'll keep the CIDR notation as-is since range conversion is complex
			// WordFence should support CIDR notation
			return $cidr;
		}

		return false;
	}

	/**
	 * Validate an IP address.
	 *
	 * @param string $ip IP address.
	 * @return bool
	 */
	public static function validate_ip( $ip ) {
		return filter_var( $ip, FILTER_VALIDATE_IP ) !== false;
	}

	/**
	 * Validate an IP range.
	 *
	 * @param string $range IP range (e.g., 192.168.1.0-192.168.1.255).
	 * @return bool
	 */
	public static function validate_range( $range ) {
		$parts = explode( '-', $range );
		if ( count( $parts ) !== 2 ) {
			return false;
		}

		$start = trim( $parts[0] );
		$end   = trim( $parts[1] );

		return self::validate_ip( $start ) && self::validate_ip( $end );
	}

	/**
	 * Check if an IP is IPv4.
	 *
	 * @param string $ip IP address.
	 * @return bool
	 */
	public static function is_ipv4( $ip ) {
		// Extract just the IP part if it's a range or CIDR
		if ( strpos( $ip, '-' ) !== false ) {
			$parts = explode( '-', $ip );
			$ip    = trim( $parts[0] );
		} elseif ( strpos( $ip, '/' ) !== false ) {
			$parts = explode( '/', $ip );
			$ip    = trim( $parts[0] );
		}

		return filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 ) !== false;
	}

	/**
	 * Check if an IP is IPv6.
	 *
	 * @param string $ip IP address.
	 * @return bool
	 */
	public static function is_ipv6( $ip ) {
		// Extract just the IP part if it's a range or CIDR
		if ( strpos( $ip, '-' ) !== false ) {
			$parts = explode( '-', $ip );
			$ip    = trim( $parts[0] );
		} elseif ( strpos( $ip, '/' ) !== false ) {
			$parts = explode( '/', $ip );
			$ip    = trim( $parts[0] );
		}

		return filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6 ) !== false;
	}

	/**
	 * Normalize a list of IPs.
	 *
	 * @param array $ips Array of IP addresses/ranges.
	 * @return array Array of normalized IPs (invalid ones removed).
	 */
	public static function normalize_list( $ips ) {
		$normalized = array();

		foreach ( $ips as $ip ) {
			$normalized_ip = self::normalize( $ip );
			if ( false !== $normalized_ip ) {
				$normalized[] = $normalized_ip;
			}
		}

		return array_unique( $normalized );
	}

	/**
	 * Filter IPs by version.
	 *
	 * @param array  $ips     Array of IP addresses/ranges.
	 * @param string $version Version filter ('ipv4', 'ipv6', 'both').
	 * @return array Filtered IPs.
	 */
	public static function filter_by_version( $ips, $version = 'both' ) {
		if ( 'both' === $version ) {
			return $ips;
		}

		$filtered = array();

		foreach ( $ips as $ip ) {
			if ( 'ipv4' === $version && self::is_ipv4( $ip ) ) {
				$filtered[] = $ip;
			} elseif ( 'ipv6' === $version && self::is_ipv6( $ip ) ) {
				$filtered[] = $ip;
			}
		}

		return $filtered;
	}

	/**
	 * Check if two IPs/ranges match (for comparison purposes).
	 *
	 * @param string $ip1 First IP.
	 * @param string $ip2 Second IP.
	 * @return bool
	 */
	public static function matches( $ip1, $ip2 ) {
		$normalized1 = self::normalize( $ip1 );
		$normalized2 = self::normalize( $ip2 );

		if ( false === $normalized1 || false === $normalized2 ) {
			return false;
		}

		return $normalized1 === $normalized2;
	}
}
