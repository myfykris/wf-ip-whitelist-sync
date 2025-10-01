<?php
/**
 * Settings page template.
 *
 * @package WF_IP_Whitelist_Sync
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}

$settings = WFIPWS_Settings::get_all();

// Show success message
if ( get_transient( 'wfipws_settings_saved' ) ) {
	delete_transient( 'wfipws_settings_saved' );
	?>
	<div class="notice notice-success is-dismissible">
		<p><?php esc_html_e( 'Settings saved successfully.', 'wf-ip-whitelist-sync' ); ?></p>
	</div>
	<?php
}
?>

<div class="wrap wfipws-settings">
	<h1><?php esc_html_e( 'WordFence IP Whitelist Sync - Settings', 'wf-ip-whitelist-sync' ); ?></h1>

	<form method="post" action="">
		<?php wp_nonce_field( 'wfipws_save_settings' ); ?>

		<table class="form-table">
			<tbody>
				<tr>
					<th scope="row">
						<label for="automated_sync_enabled">
							<?php esc_html_e( 'Automated Sync', 'wf-ip-whitelist-sync' ); ?>
						</label>
					</th>
					<td>
						<label>
							<input type="checkbox"
								   id="automated_sync_enabled"
								   name="automated_sync_enabled"
								   value="1"
								   <?php checked( $settings['automated_sync_enabled'] ); ?>>
							<?php esc_html_e( 'Enable automatic syncing of IP ranges', 'wf-ip-whitelist-sync' ); ?>
						</label>
						<p class="description">
							<?php esc_html_e( 'When enabled, sources marked as "Automatic" will sync based on their configured schedule.', 'wf-ip-whitelist-sync' ); ?>
						</p>
					</td>
				</tr>

				<tr>
					<th scope="row">
						<?php esc_html_e( 'IP Version Support', 'wf-ip-whitelist-sync' ); ?>
					</th>
					<td>
						<label>
							<input type="checkbox"
								   id="use_ipv4"
								   name="use_ipv4"
								   value="1"
								   <?php checked( $settings['use_ipv4'] ); ?>>
							<?php esc_html_e( 'Use IPv4 addresses', 'wf-ip-whitelist-sync' ); ?>
						</label>
						<br>
						<label>
							<input type="checkbox"
								   id="use_ipv6"
								   name="use_ipv6"
								   value="1"
								   <?php checked( $settings['use_ipv6'] ); ?>>
							<?php esc_html_e( 'Use IPv6 addresses', 'wf-ip-whitelist-sync' ); ?>
						</label>
						<p class="description">
							<?php esc_html_e( 'Select which IP versions to include when syncing.', 'wf-ip-whitelist-sync' ); ?>
						</p>
					</td>
				</tr>

				<tr>
					<th scope="row">
						<label for="global_ignore_list">
							<?php esc_html_e( 'Global Ignore List', 'wf-ip-whitelist-sync' ); ?>
						</label>
					</th>
					<td>
						<textarea id="global_ignore_list"
								  name="global_ignore_list"
								  rows="5"
								  class="large-text code"
								  placeholder="<?php esc_attr_e( 'One IP or range per line', 'wf-ip-whitelist-sync' ); ?>"><?php echo esc_textarea( WFIPWS_Settings::format_ip_list( $settings['global_ignore_list'] ) ); ?></textarea>
						<p class="description">
							<?php esc_html_e( 'IP addresses or ranges to completely ignore (never add or remove). One per line.', 'wf-ip-whitelist-sync' ); ?>
							<br>
							<?php esc_html_e( 'Examples: 192.168.1.1, 192.168.1.0/24, 192.168.1.0-192.168.1.255', 'wf-ip-whitelist-sync' ); ?>
						</p>
					</td>
				</tr>

				<tr>
					<th scope="row">
						<label for="global_never_remove_list">
							<?php esc_html_e( 'Never Remove List', 'wf-ip-whitelist-sync' ); ?>
						</label>
					</th>
					<td>
						<textarea id="global_never_remove_list"
								  name="global_never_remove_list"
								  rows="5"
								  class="large-text code"
								  placeholder="<?php esc_attr_e( 'One IP or range per line', 'wf-ip-whitelist-sync' ); ?>"><?php echo esc_textarea( WFIPWS_Settings::format_ip_list( $settings['global_never_remove_list'] ) ); ?></textarea>
						<p class="description">
							<?php esc_html_e( 'IP addresses or ranges that should never be removed from the whitelist. One per line.', 'wf-ip-whitelist-sync' ); ?>
						</p>
					</td>
				</tr>

				<tr>
					<th scope="row">
						<label for="global_never_add_list">
							<?php esc_html_e( 'Never Add List', 'wf-ip-whitelist-sync' ); ?>
						</label>
					</th>
					<td>
						<textarea id="global_never_add_list"
								  name="global_never_add_list"
								  rows="5"
								  class="large-text code"
								  placeholder="<?php esc_attr_e( 'One IP or range per line', 'wf-ip-whitelist-sync' ); ?>"><?php echo esc_textarea( WFIPWS_Settings::format_ip_list( $settings['global_never_add_list'] ) ); ?></textarea>
						<p class="description">
							<?php esc_html_e( 'IP addresses or ranges that should never be added to the whitelist. One per line.', 'wf-ip-whitelist-sync' ); ?>
						</p>
					</td>
				</tr>
			</tbody>
		</table>

		<p class="submit">
			<input type="submit"
				   name="wfipws_save_settings"
				   class="button button-primary"
				   value="<?php esc_attr_e( 'Save Settings', 'wf-ip-whitelist-sync' ); ?>">
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=wfipws-dashboard' ) ); ?>" class="button button-secondary">
				<?php esc_html_e( 'Cancel', 'wf-ip-whitelist-sync' ); ?>
			</a>
		</p>
	</form>
</div>
