<?php
/**
 * Cron management class.
 *
 * @package WF_IP_Whitelist_Sync
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * Class WFIPWS_Cron
 *
 * Handles WP-Cron scheduling and automatic sync.
 */
class WFIPWS_Cron {

	/**
	 * Hook name for the cron event.
	 */
	const CRON_HOOK = 'wfipws_auto_sync';

	/**
	 * Schedule cron events.
	 */
	public static function schedule_events() {
		if ( ! wp_next_scheduled( self::CRON_HOOK ) ) {
			wp_schedule_event( time(), 'hourly', self::CRON_HOOK );
		}

		// Register the hook
		add_action( self::CRON_HOOK, array( __CLASS__, 'run_automatic_sync' ) );
	}

	/**
	 * Clear scheduled events.
	 */
	public static function clear_scheduled_events() {
		$timestamp = wp_next_scheduled( self::CRON_HOOK );
		if ( $timestamp ) {
			wp_unschedule_event( $timestamp, self::CRON_HOOK );
		}
		wp_clear_scheduled_hook( self::CRON_HOOK );
	}

	/**
	 * Run automatic sync for all enabled sources.
	 */
	public static function run_automatic_sync() {
		// Check if automated sync is globally enabled
		if ( ! WFIPWS_Settings::get( 'automated_sync_enabled', true ) ) {
			return;
		}

		// Get all automatic sources
		$sources = WFIPWS_Sync_Source::get_automatic();

		if ( empty( $sources ) ) {
			return;
		}

		foreach ( $sources as $source ) {
			// Check if sync is due based on interval
			if ( ! self::is_sync_due( $source ) ) {
				continue;
			}

			// Fetch data
			$fetch_result = WFIPWS_Fetcher::fetch_source( $source );

			if ( ! $fetch_result['success'] ) {
				// Update with error
				WFIPWS_Sync_Source::update_fetch_results(
					$source['id'],
					'',
					'error',
					$fetch_result['error'],
					$fetch_result['last_modified']
				);
				continue;
			}

			// Store fetched data
			$fetched_ips_json = WFIPWS_Diff_Calculator::encode_ips_to_json( $fetch_result['ips'] );

			WFIPWS_Sync_Source::update_fetch_results(
				$source['id'],
				$fetched_ips_json,
				'success',
				'',
				$fetch_result['last_modified']
			);

			// Calculate diff
			$old_ips = WFIPWS_Diff_Calculator::parse_json_ips( $source['last_applied_data'] );
			$diff    = WFIPWS_Diff_Calculator::calculate( $old_ips, $fetch_result['ips'], $source );

			// Apply changes to whitelist
			if ( ! empty( $diff['to_add'] ) || ! empty( $diff['to_remove'] ) ) {
				$apply_result = WFIPWS_Whitelist_Manager::apply_changes(
					$diff['to_add'],
					$diff['to_remove']
				);

				if ( ! is_wp_error( $apply_result ) && $apply_result['success'] ) {
					// Update applied data
					WFIPWS_Sync_Source::update_applied_data(
						$source['id'],
						$fetched_ips_json,
						$fetch_result['last_modified']
					);
				}
			}
		}

		do_action( 'wfipws_sync_completed' );
	}

	/**
	 * Check if sync is due for a source based on its interval.
	 *
	 * @param array $source Source data.
	 * @return bool
	 */
	private static function is_sync_due( $source ) {
		// If never synced, it's due
		if ( empty( $source['last_fetched_at'] ) ) {
			return true;
		}

		$last_sync  = strtotime( $source['last_fetched_at'] );
		$interval   = $source['sync_interval'];
		$now        = current_time( 'timestamp' );
		$time_diff  = $now - $last_sync;

		// Map intervals to seconds
		$intervals = array(
			'hourly'       => HOUR_IN_SECONDS,
			'twicedaily'   => 12 * HOUR_IN_SECONDS,
			'daily'        => DAY_IN_SECONDS,
			'weekly'       => WEEK_IN_SECONDS,
			'monthly'      => 30 * DAY_IN_SECONDS,
		);

		$interval_seconds = isset( $intervals[ $interval ] ) ? $intervals[ $interval ] : DAY_IN_SECONDS;

		return $time_diff >= $interval_seconds;
	}

	/**
	 * Get available sync intervals.
	 *
	 * @return array
	 */
	public static function get_intervals() {
		return array(
			'hourly'     => __( 'Hourly', 'wf-ip-whitelist-sync' ),
			'twicedaily' => __( 'Twice Daily', 'wf-ip-whitelist-sync' ),
			'daily'      => __( 'Daily', 'wf-ip-whitelist-sync' ),
			'weekly'     => __( 'Weekly', 'wf-ip-whitelist-sync' ),
			'monthly'    => __( 'Monthly', 'wf-ip-whitelist-sync' ),
		);
	}
}

// Register cron hook
add_action( WFIPWS_Cron::CRON_HOOK, array( 'WFIPWS_Cron', 'run_automatic_sync' ) );
