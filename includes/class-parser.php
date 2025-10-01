<?php
/**
 * Parser class for different data formats.
 *
 * @package WF_IP_Whitelist_Sync
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * Class WFIPWS_Parser
 *
 * Parses IP data from various formats (JSON, XML, CSV).
 */
class WFIPWS_Parser {

	/**
	 * Parse data based on format.
	 *
	 * @param string $data      Raw data.
	 * @param string $format    Format type ('json', 'xml', 'csv').
	 * @param string $ip_format IP format in source ('cidr', 'plain').
	 * @return array Array with 'success', 'ips', 'error'.
	 */
	public static function parse( $data, $format, $ip_format = 'cidr' ) {
		$result = array(
			'success' => false,
			'ips'     => array(),
			'error'   => '',
		);

		switch ( $format ) {
			case 'json':
				return self::parse_json( $data, $ip_format );
			case 'xml':
				return self::parse_xml( $data, $ip_format );
			case 'csv':
				return self::parse_csv( $data, $ip_format );
			default:
				$result['error'] = sprintf(
					/* translators: %s: format type */
					__( 'Unsupported format: %s', 'wf-ip-whitelist-sync' ),
					$format
				);
				return $result;
		}
	}

	/**
	 * Parse JSON data.
	 *
	 * Supports Google's format:
	 * {
	 *   "prefixes": [
	 *     {"ipv4Prefix": "192.168.1.0/24"},
	 *     {"ipv6Prefix": "2001:db8::/32"}
	 *   ]
	 * }
	 *
	 * @param string $data      JSON string.
	 * @param string $ip_format IP format.
	 * @return array
	 */
	private static function parse_json( $data, $ip_format ) {
		$result = array(
			'success' => false,
			'ips'     => array(),
			'error'   => '',
		);

		$decoded = json_decode( $data, true );

		if ( json_last_error() !== JSON_ERROR_NONE ) {
			$result['error'] = sprintf(
				/* translators: %s: JSON error message */
				__( 'JSON parse error: %s', 'wf-ip-whitelist-sync' ),
				json_last_error_msg()
			);
			return $result;
		}

		$ips = array();

		// Google format: look for "prefixes" array
		if ( isset( $decoded['prefixes'] ) && is_array( $decoded['prefixes'] ) ) {
			foreach ( $decoded['prefixes'] as $prefix ) {
				if ( isset( $prefix['ipv4Prefix'] ) ) {
					$ips[] = $prefix['ipv4Prefix'];
				}
				if ( isset( $prefix['ipv6Prefix'] ) ) {
					$ips[] = $prefix['ipv6Prefix'];
				}
			}
		}

		// Alternative: flat array of IPs
		if ( empty( $ips ) && isset( $decoded['ips'] ) && is_array( $decoded['ips'] ) ) {
			$ips = $decoded['ips'];
		}

		// Alternative: root level array
		if ( empty( $ips ) && is_array( $decoded ) && isset( $decoded[0] ) ) {
			$ips = $decoded;
		}

		if ( empty( $ips ) ) {
			$result['error'] = __( 'No IP addresses found in JSON data', 'wf-ip-whitelist-sync' );
			return $result;
		}

		$result['success'] = true;
		$result['ips']     = $ips;

		return $result;
	}

	/**
	 * Parse XML data.
	 *
	 * @param string $data      XML string.
	 * @param string $ip_format IP format.
	 * @return array
	 */
	private static function parse_xml( $data, $ip_format ) {
		$result = array(
			'success' => false,
			'ips'     => array(),
			'error'   => '',
		);

		// Disable XML entity loading to prevent XXE attacks
		$previous_value = libxml_disable_entity_loader( true );

		try {
			$xml = simplexml_load_string( $data, 'SimpleXMLElement', LIBXML_NOCDATA );
		} catch ( Exception $e ) {
			$result['error'] = sprintf(
				/* translators: %s: error message */
				__( 'XML parse error: %s', 'wf-ip-whitelist-sync' ),
				$e->getMessage()
			);
			libxml_disable_entity_loader( $previous_value );
			return $result;
		}

		libxml_disable_entity_loader( $previous_value );

		if ( false === $xml ) {
			$result['error'] = __( 'Invalid XML data', 'wf-ip-whitelist-sync' );
			return $result;
		}

		$ips = array();

		// Try common XML structures
		// Example: <ips><ip>192.168.1.0/24</ip></ips>
		if ( isset( $xml->ip ) ) {
			foreach ( $xml->ip as $ip ) {
				$ips[] = (string) $ip;
			}
		}

		// Example: <prefixes><prefix>192.168.1.0/24</prefix></prefixes>
		if ( empty( $ips ) && isset( $xml->prefix ) ) {
			foreach ( $xml->prefix as $prefix ) {
				$ips[] = (string) $prefix;
			}
		}

		if ( empty( $ips ) ) {
			$result['error'] = __( 'No IP addresses found in XML data', 'wf-ip-whitelist-sync' );
			return $result;
		}

		$result['success'] = true;
		$result['ips']     = $ips;

		return $result;
	}

	/**
	 * Parse CSV data.
	 *
	 * Assumes first column contains IP addresses/ranges.
	 *
	 * @param string $data      CSV string.
	 * @param string $ip_format IP format.
	 * @return array
	 */
	private static function parse_csv( $data, $ip_format ) {
		$result = array(
			'success' => false,
			'ips'     => array(),
			'error'   => '',
		);

		$lines = explode( "\n", $data );
		$ips   = array();

		foreach ( $lines as $line ) {
			$line = trim( $line );
			if ( empty( $line ) ) {
				continue;
			}

			// Parse CSV line
			$columns = str_getcsv( $line );
			if ( ! empty( $columns[0] ) ) {
				$ip = trim( $columns[0] );
				// Skip header rows
				if ( ! in_array( strtolower( $ip ), array( 'ip', 'ipaddress', 'ip_address', 'prefix', 'cidr' ), true ) ) {
					$ips[] = $ip;
				}
			}
		}

		if ( empty( $ips ) ) {
			$result['error'] = __( 'No IP addresses found in CSV data', 'wf-ip-whitelist-sync' );
			return $result;
		}

		$result['success'] = true;
		$result['ips']     = $ips;

		return $result;
	}
}
