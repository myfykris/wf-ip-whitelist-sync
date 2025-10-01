<?php
/**
 * Fetcher class for HTTP requests.
 *
 * @package WF_IP_Whitelist_Sync
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * Class WFIPWS_Fetcher
 *
 * Handles fetching IP data from remote URLs.
 */
class WFIPWS_Fetcher {

	/**
	 * Fetch data from a URL.
	 *
	 * @param string $url URL to fetch from.
	 * @return array Array with 'success', 'data', 'error', 'last_modified'.
	 */
	public static function fetch( $url ) {
		do_action( 'wfipws_before_fetch', $url );

		$timeout = apply_filters( 'wfipws_fetch_timeout', 30 );

		$response = wp_remote_get(
			$url,
			array(
				'timeout'    => $timeout,
				'user-agent' => 'WordFence-IP-Whitelist-Sync/' . WFIPWS_VERSION,
			)
		);

		$result = array(
			'success'       => false,
			'data'          => '',
			'error'         => '',
			'last_modified' => null,
		);

		if ( is_wp_error( $response ) ) {
			$result['error'] = $response->get_error_message();
			do_action( 'wfipws_after_fetch', $url, $result );
			return $result;
		}

		$response_code = wp_remote_retrieve_response_code( $response );
		if ( $response_code < 200 || $response_code >= 300 ) {
			$result['error'] = sprintf(
				/* translators: %d: HTTP response code */
				__( 'HTTP error: %d', 'wf-ip-whitelist-sync' ),
				$response_code
			);
			do_action( 'wfipws_after_fetch', $url, $result );
			return $result;
		}

		$body = wp_remote_retrieve_body( $response );
		if ( empty( $body ) ) {
			$result['error'] = __( 'Empty response received', 'wf-ip-whitelist-sync' );
			do_action( 'wfipws_after_fetch', $url, $result );
			return $result;
		}

		// Get Last-Modified header
		$last_modified = wp_remote_retrieve_header( $response, 'last-modified' );
		if ( ! empty( $last_modified ) ) {
			$result['last_modified'] = gmdate( 'Y-m-d H:i:s', strtotime( $last_modified ) );
		}

		$result['success'] = true;
		$result['data']    = $body;

		do_action( 'wfipws_after_fetch', $url, $result );

		return $result;
	}

	/**
	 * Fetch and parse data from a sync source.
	 *
	 * @param array $source Sync source data.
	 * @return array Array with 'success', 'ips', 'error', 'last_modified', 'raw_data'.
	 */
	public static function fetch_source( $source ) {
		$fetch_result = self::fetch( $source['url'] );

		$result = array(
			'success'       => false,
			'ips'           => array(),
			'error'         => '',
			'last_modified' => $fetch_result['last_modified'],
			'raw_data'      => '',
		);

		if ( ! $fetch_result['success'] ) {
			$result['error'] = $fetch_result['error'];
			return $result;
		}

		// Parse the data
		$parse_result = WFIPWS_Parser::parse(
			$fetch_result['data'],
			$source['format'],
			$source['ip_format']
		);

		if ( ! $parse_result['success'] ) {
			$result['error'] = $parse_result['error'];
			return $result;
		}

		// Store raw data
		$result['raw_data'] = $fetch_result['data'];

		// Normalize IPs
		$normalized_ips = WFIPWS_IP_Normalizer::normalize_list( $parse_result['ips'] );

		if ( empty( $normalized_ips ) ) {
			$result['error'] = __( 'No valid IP addresses found in response', 'wf-ip-whitelist-sync' );
			return $result;
		}

		// Filter by IP version (source-specific setting)
		$filtered_ips = WFIPWS_IP_Normalizer::filter_by_version(
			$normalized_ips,
			$source['ip_version']
		);

		// Apply global IP version filters
		$global_use_ipv4 = WFIPWS_Settings::get( 'use_ipv4', true );
		$global_use_ipv6 = WFIPWS_Settings::get( 'use_ipv6', true );

		if ( ! $global_use_ipv4 ) {
			$filtered_ips = array_filter(
				$filtered_ips,
				function ( $ip ) {
					return ! WFIPWS_IP_Normalizer::is_ipv4( $ip );
				}
			);
		}

		if ( ! $global_use_ipv6 ) {
			$filtered_ips = array_filter(
				$filtered_ips,
				function ( $ip ) {
					return ! WFIPWS_IP_Normalizer::is_ipv6( $ip );
				}
			);
		}

		// Apply filters hook
		$filtered_ips = apply_filters( 'wfipws_parsed_ips', $filtered_ips, $source );

		$result['success'] = true;
		$result['ips']     = array_values( $filtered_ips );

		return $result;
	}
}
