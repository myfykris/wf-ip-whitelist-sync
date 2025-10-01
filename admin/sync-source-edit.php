<?php
/**
 * Edit/Add Sync Source page template.
 *
 * @package WF_IP_Whitelist_Sync
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}

// Get source ID if editing
$source_id = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0;
$source    = null;
$is_edit   = false;

if ( $source_id > 0 ) {
	$source = WFIPWS_Sync_Source::get( $source_id );
	if ( ! $source ) {
		wp_die( esc_html__( 'Sync source not found.', 'wf-ip-whitelist-sync' ) );
	}
	$is_edit = true;
}

// Set defaults for new sources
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
);

$data = $source ? $source : $defaults;

// Get available WP-Cron intervals
$cron_schedules = wp_get_schedules();
?>

<div class="wrap wfipws-edit-source">
	<h1>
		<?php
		if ( $is_edit ) {
			esc_html_e( 'Edit Sync Source', 'wf-ip-whitelist-sync' );
		} else {
			esc_html_e( 'Add New Sync Source', 'wf-ip-whitelist-sync' );
		}
		?>
	</h1>

	<form method="post" action="<?php echo esc_url( admin_url( 'admin.php?page=wfipws-edit-source' ) ); ?>">
		<?php wp_nonce_field( 'wfipws_save_source' ); ?>
		<input type="hidden" name="wfipws_save_source" value="1">
		<?php if ( $source_id ) : ?>
			<input type="hidden" name="source_id" value="<?php echo esc_attr( $source_id ); ?>">
		<?php endif; ?>

		<table class="form-table" role="presentation">
			<tbody>
				<tr>
					<th scope="row">
						<label for="label">
							<?php esc_html_e( 'Label', 'wf-ip-whitelist-sync' ); ?>
							<span class="required">*</span>
						</label>
					</th>
					<td>
						<input type="text"
							   id="label"
							   name="label"
							   class="regular-text"
							   value="<?php echo esc_attr( $data['label'] ); ?>"
							   required>
						<p class="description">
							<?php esc_html_e( 'Display name for this sync source.', 'wf-ip-whitelist-sync' ); ?>
						</p>
					</td>
				</tr>

				<tr>
					<th scope="row">
						<label for="description">
							<?php esc_html_e( 'Description', 'wf-ip-whitelist-sync' ); ?>
						</label>
					</th>
					<td>
						<textarea id="description"
								  name="description"
								  class="large-text"
								  rows="3"><?php echo esc_textarea( $data['description'] ); ?></textarea>
						<p class="description">
							<?php esc_html_e( 'Optional description for this sync source.', 'wf-ip-whitelist-sync' ); ?>
						</p>
					</td>
				</tr>

				<tr>
					<th scope="row">
						<label for="status">
							<?php esc_html_e( 'Status', 'wf-ip-whitelist-sync' ); ?>
						</label>
					</th>
					<td>
						<select id="status" name="status">
							<option value="enabled" <?php selected( $data['status'], 'enabled' ); ?>>
								<?php esc_html_e( 'Enabled (Manual Only)', 'wf-ip-whitelist-sync' ); ?>
							</option>
							<option value="enabled_automatic" <?php selected( $data['status'], 'enabled_automatic' ); ?>>
								<?php esc_html_e( 'Enabled (Automatic)', 'wf-ip-whitelist-sync' ); ?>
							</option>
							<option value="disabled" <?php selected( $data['status'], 'disabled' ); ?>>
								<?php esc_html_e( 'Disabled', 'wf-ip-whitelist-sync' ); ?>
							</option>
						</select>
						<p class="description">
							<?php esc_html_e( 'Control whether this source syncs automatically on a schedule or only manually.', 'wf-ip-whitelist-sync' ); ?>
						</p>
					</td>
				</tr>

				<tr>
					<th scope="row">
						<label for="url">
							<?php esc_html_e( 'URL', 'wf-ip-whitelist-sync' ); ?>
							<span class="required">*</span>
						</label>
					</th>
					<td>
						<input type="url"
							   id="url"
							   name="url"
							   class="large-text code"
							   value="<?php echo esc_attr( $data['url'] ); ?>"
							   required>
						<p class="description">
							<?php esc_html_e( 'URL to fetch IP data from.', 'wf-ip-whitelist-sync' ); ?>
						</p>
					</td>
				</tr>

				<tr>
					<th scope="row">
						<label for="format">
							<?php esc_html_e( 'File Format', 'wf-ip-whitelist-sync' ); ?>
						</label>
					</th>
					<td>
						<select id="format" name="format">
							<option value="json" <?php selected( $data['format'], 'json' ); ?>>
								<?php esc_html_e( 'JSON', 'wf-ip-whitelist-sync' ); ?>
							</option>
							<option value="xml" <?php selected( $data['format'], 'xml' ); ?>>
								<?php esc_html_e( 'XML', 'wf-ip-whitelist-sync' ); ?>
							</option>
							<option value="csv" <?php selected( $data['format'], 'csv' ); ?>>
								<?php esc_html_e( 'CSV', 'wf-ip-whitelist-sync' ); ?>
							</option>
						</select>
						<p class="description">
							<?php esc_html_e( 'Format of the remote file.', 'wf-ip-whitelist-sync' ); ?>
						</p>
					</td>
				</tr>

				<tr>
					<th scope="row">
						<label for="ip_format">
							<?php esc_html_e( 'IP Address Format', 'wf-ip-whitelist-sync' ); ?>
						</label>
					</th>
					<td>
						<select id="ip_format" name="ip_format">
							<option value="cidr" <?php selected( $data['ip_format'], 'cidr' ); ?>>
								<?php esc_html_e( 'CIDR (e.g., 192.168.1.0/24)', 'wf-ip-whitelist-sync' ); ?>
							</option>
							<option value="plain" <?php selected( $data['ip_format'], 'plain' ); ?>>
								<?php esc_html_e( 'Plain IP (e.g., 192.168.1.1)', 'wf-ip-whitelist-sync' ); ?>
							</option>
						</select>
						<p class="description">
							<?php esc_html_e( 'How IP addresses are formatted in the source file.', 'wf-ip-whitelist-sync' ); ?>
						</p>
					</td>
				</tr>

				<tr>
					<th scope="row">
						<label for="ip_version">
							<?php esc_html_e( 'IP Version', 'wf-ip-whitelist-sync' ); ?>
						</label>
					</th>
					<td>
						<select id="ip_version" name="ip_version">
							<option value="both" <?php selected( $data['ip_version'], 'both' ); ?>>
								<?php esc_html_e( 'Both IPv4 and IPv6', 'wf-ip-whitelist-sync' ); ?>
							</option>
							<option value="ipv4" <?php selected( $data['ip_version'], 'ipv4' ); ?>>
								<?php esc_html_e( 'IPv4 Only', 'wf-ip-whitelist-sync' ); ?>
							</option>
							<option value="ipv6" <?php selected( $data['ip_version'], 'ipv6' ); ?>>
								<?php esc_html_e( 'IPv6 Only', 'wf-ip-whitelist-sync' ); ?>
							</option>
						</select>
						<p class="description">
							<?php esc_html_e( 'Which IP versions to use from this source.', 'wf-ip-whitelist-sync' ); ?>
						</p>
					</td>
				</tr>

				<tr>
					<th scope="row">
						<label for="remove_old_entries">
							<?php esc_html_e( 'Remove Old Entries', 'wf-ip-whitelist-sync' ); ?>
						</label>
					</th>
					<td>
						<label>
							<input type="checkbox"
								   id="remove_old_entries"
								   name="remove_old_entries"
								   value="1"
								   <?php checked( $data['remove_old_entries'], 1 ); ?>>
							<?php esc_html_e( 'Remove IPs that are no longer in the source', 'wf-ip-whitelist-sync' ); ?>
						</label>
						<p class="description">
							<?php esc_html_e( 'If unchecked, IPs will only be added, never removed.', 'wf-ip-whitelist-sync' ); ?>
						</p>
					</td>
				</tr>

				<tr>
					<th scope="row">
						<label for="sync_interval">
							<?php esc_html_e( 'Sync Interval', 'wf-ip-whitelist-sync' ); ?>
						</label>
					</th>
					<td>
						<select id="sync_interval" name="sync_interval">
							<?php foreach ( $cron_schedules as $schedule_key => $schedule ) : ?>
								<option value="<?php echo esc_attr( $schedule_key ); ?>"
										<?php selected( $data['sync_interval'], $schedule_key ); ?>>
									<?php echo esc_html( $schedule['display'] ); ?>
								</option>
							<?php endforeach; ?>
						</select>
						<p class="description">
							<?php esc_html_e( 'How often to automatically sync this source (only applies when status is Automatic).', 'wf-ip-whitelist-sync' ); ?>
						</p>
					</td>
				</tr>

				<?php if ( $is_edit && ! empty( $data['last_fetched_at'] ) ) : ?>
					<tr>
						<th scope="row">
							<?php esc_html_e( 'Last Fetched', 'wf-ip-whitelist-sync' ); ?>
						</th>
						<td>
							<p>
								<?php
								echo esc_html(
									human_time_diff( strtotime( $data['last_fetched_at'] ), current_time( 'timestamp' ) ) . ' ago'
								);
								?>
							</p>
							<?php if ( ! empty( $data['last_fetch_error'] ) ) : ?>
								<p class="description" style="color: #d63638;">
									<strong><?php esc_html_e( 'Error:', 'wf-ip-whitelist-sync' ); ?></strong>
									<?php echo esc_html( $data['last_fetch_error'] ); ?>
								</p>
							<?php endif; ?>
						</td>
					</tr>

					<tr>
						<th scope="row">
							<?php esc_html_e( 'Last Applied', 'wf-ip-whitelist-sync' ); ?>
						</th>
						<td>
							<?php
							if ( ! empty( $data['last_applied_data'] ) ) {
								$applied_ips = WFIPWS_Diff_Calculator::parse_json_ips( $data['last_applied_data'] );
								printf(
									/* translators: %d: number of IPs */
									esc_html__( '%d IP addresses/ranges', 'wf-ip-whitelist-sync' ),
									count( $applied_ips )
								);
							} else {
								esc_html_e( 'Never applied', 'wf-ip-whitelist-sync' );
							}
							?>
						</td>
					</tr>
				<?php endif; ?>
			</tbody>
		</table>

		<p class="submit">
			<input type="submit"
				   class="button button-primary"
				   value="<?php echo $is_edit ? esc_attr__( 'Update Source', 'wf-ip-whitelist-sync' ) : esc_attr__( 'Add Source', 'wf-ip-whitelist-sync' ); ?>">
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=wfipws-sync-sources' ) ); ?>"
			   class="button">
				<?php esc_html_e( 'Cancel', 'wf-ip-whitelist-sync' ); ?>
			</a>
		</p>
	</form>
</div>
