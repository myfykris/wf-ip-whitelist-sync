<?php
/**
 * Sync Source CRUD class.
 *
 * @package WF_IP_Whitelist_Sync
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * Class WFIPWS_Sync_Source
 *
 * Handles CRUD operations for sync sources.
 */
class WFIPWS_Sync_Source {

	/**
	 * Get all sync sources.
	 *
	 * @param array $args Query arguments.
	 * @return array
	 */
	public static function get_all( $args = array() ) {
		global $wpdb;
		$table_name = WFIPWS_Database::get_table_name();

		$defaults = array(
			'status'   => null,
			'order_by' => 'id',
			'order'    => 'ASC',
			'limit'    => null,
			'offset'   => null,
		);

		$args = wp_parse_args( $args, $defaults );

		$where = '1=1';
		if ( ! empty( $args['status'] ) ) {
			$where .= $wpdb->prepare( ' AND status = %s', $args['status'] );
		}

		$order_by = sanitize_sql_orderby( $args['order_by'] . ' ' . $args['order'] );
		$limit    = '';
		if ( ! empty( $args['limit'] ) ) {
			$limit = $wpdb->prepare( ' LIMIT %d', absint( $args['limit'] ) );
			if ( ! empty( $args['offset'] ) ) {
				$limit .= $wpdb->prepare( ' OFFSET %d', absint( $args['offset'] ) );
			}
		}

		$query = "SELECT * FROM $table_name WHERE $where ORDER BY $order_by $limit";

		return $wpdb->get_results( $query, ARRAY_A );
	}

	/**
	 * Get a single sync source by ID.
	 *
	 * @param int $id Source ID.
	 * @return array|null
	 */
	public static function get( $id ) {
		global $wpdb;
		$table_name = WFIPWS_Database::get_table_name();

		return $wpdb->get_row(
			$wpdb->prepare( "SELECT * FROM $table_name WHERE id = %d", $id ),
			ARRAY_A
		);
	}

	/**
	 * Get sources that are not disabled.
	 *
	 * @return array
	 */
	public static function get_active() {
		global $wpdb;
		$table_name = WFIPWS_Database::get_table_name();

		return $wpdb->get_results(
			"SELECT * FROM $table_name WHERE status != 'disabled' ORDER BY label ASC",
			ARRAY_A
		);
	}

	/**
	 * Get sources that have automatic sync enabled.
	 *
	 * @return array
	 */
	public static function get_automatic() {
		return self::get_all( array( 'status' => 'enabled_automatic' ) );
	}

	/**
	 * Create a new sync source.
	 *
	 * @param array $data Source data.
	 * @return int|false Insert ID on success, false on failure.
	 */
	public static function create( $data ) {
		global $wpdb;
		$table_name = WFIPWS_Database::get_table_name();

		$now = current_time( 'mysql' );

		$defaults = array(
			'label'              => '',
			'description'        => '',
			'status'             => 'enabled',
			'url'                => '',
			'format'             => 'json',
			'ip_format'          => 'cidr',
			'ip_version'         => 'both',
			'remove_old_entries' => 1,
			'sync_interval'      => 'daily',
			'created_at'         => $now,
			'updated_at'         => $now,
		);

		$data = wp_parse_args( $data, $defaults );

		$result = $wpdb->insert(
			$table_name,
			$data,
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
				'%s', // last_applied_data
				'%s', // last_fetched_data
				'%s', // last_fetch_status
				'%s', // last_fetch_error
				'%s', // last_fetched_at
				'%s', // last_file_modified
				'%s', // last_applied_file_modified
				'%s', // created_at
				'%s', // updated_at
			)
		);

		if ( false !== $result ) {
			return $wpdb->insert_id;
		}

		return false;
	}

	/**
	 * Update a sync source.
	 *
	 * @param int   $id   Source ID.
	 * @param array $data Data to update.
	 * @return bool
	 */
	public static function update( $id, $data ) {
		global $wpdb;
		$table_name = WFIPWS_Database::get_table_name();

		$data['updated_at'] = current_time( 'mysql' );

		$format = array();
		foreach ( $data as $key => $value ) {
			if ( 'remove_old_entries' === $key || 'id' === $key ) {
				$format[] = '%d';
			} else {
				$format[] = '%s';
			}
		}

		$result = $wpdb->update(
			$table_name,
			$data,
			array( 'id' => $id ),
			$format,
			array( '%d' )
		);

		return false !== $result;
	}

	/**
	 * Delete a sync source.
	 *
	 * @param int $id Source ID.
	 * @return bool
	 */
	public static function delete( $id ) {
		global $wpdb;
		$table_name = WFIPWS_Database::get_table_name();

		$result = $wpdb->delete(
			$table_name,
			array( 'id' => $id ),
			array( '%d' )
		);

		return false !== $result;
	}

	/**
	 * Update fetch results for a source.
	 *
	 * @param int    $id             Source ID.
	 * @param string $fetched_data   Fetched data (JSON).
	 * @param string $status         Fetch status ('success' or 'error').
	 * @param string $error          Error message (if any).
	 * @param string $file_modified  Last-Modified header value.
	 * @return bool
	 */
	public static function update_fetch_results( $id, $fetched_data, $status, $error = '', $file_modified = null ) {
		$data = array(
			'last_fetched_data' => $fetched_data,
			'last_fetch_status' => $status,
			'last_fetch_error'  => $error,
			'last_fetched_at'   => current_time( 'mysql' ),
		);

		if ( ! empty( $file_modified ) ) {
			$data['last_file_modified'] = $file_modified;
		}

		return self::update( $id, $data );
	}

	/**
	 * Update applied data for a source.
	 *
	 * @param int    $id            Source ID.
	 * @param string $applied_data  Applied data (JSON).
	 * @param string $file_modified Last-Modified header value.
	 * @return bool
	 */
	public static function update_applied_data( $id, $applied_data, $file_modified = null ) {
		$data = array(
			'last_applied_data' => $applied_data,
		);

		if ( ! empty( $file_modified ) ) {
			$data['last_applied_file_modified'] = $file_modified;
		}

		return self::update( $id, $data );
	}

	/**
	 * Get count of sources by status.
	 *
	 * @return array
	 */
	public static function get_stats() {
		global $wpdb;
		$table_name = WFIPWS_Database::get_table_name();

		$results = $wpdb->get_results(
			"SELECT
				status,
				COUNT(*) as count,
				SUM(CASE WHEN last_fetch_status = 'success' THEN 1 ELSE 0 END) as success_count,
				SUM(CASE WHEN last_fetch_status = 'error' THEN 1 ELSE 0 END) as error_count,
				MAX(last_fetched_at) as last_sync_time
			FROM $table_name
			GROUP BY status",
			ARRAY_A
		);

		$stats = array(
			'total'          => 0,
			'enabled'        => 0,
			'automatic'      => 0,
			'disabled'       => 0,
			'success_count'  => 0,
			'error_count'    => 0,
			'last_sync_time' => null,
		);

		foreach ( $results as $row ) {
			$stats['total']         += $row['count'];
			$stats['success_count'] += $row['success_count'];
			$stats['error_count']   += $row['error_count'];

			if ( 'enabled' === $row['status'] ) {
				$stats['enabled'] = $row['count'];
			} elseif ( 'enabled_automatic' === $row['status'] ) {
				$stats['automatic'] = $row['count'];
			} elseif ( 'disabled' === $row['status'] ) {
				$stats['disabled'] = $row['count'];
			}

			if ( ! empty( $row['last_sync_time'] ) && ( empty( $stats['last_sync_time'] ) || $row['last_sync_time'] > $stats['last_sync_time'] ) ) {
				$stats['last_sync_time'] = $row['last_sync_time'];
			}
		}

		return $stats;
	}
}
