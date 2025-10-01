<?php
/**
 * Dashboard page template.
 *
 * @package WF_IP_Whitelist_Sync
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}

// Get stats
$stats    = WFIPWS_Sync_Source::get_stats();
$settings = WFIPWS_Settings::get_all();
?>

<div class="wrap wfipws-dashboard">
	<h1><?php esc_html_e( 'WordFence IP Whitelist Sync - Dashboard', 'wf-ip-whitelist-sync' ); ?></h1>

	<div class="wfipws-cards">
		<!-- Stats Card -->
		<div class="wfipws-card">
			<h2><?php esc_html_e( 'Sync Statistics', 'wf-ip-whitelist-sync' ); ?></h2>
			<table class="widefat">
				<tbody>
					<tr>
						<td><?php esc_html_e( 'Total Sources:', 'wf-ip-whitelist-sync' ); ?></td>
						<td><strong><?php echo esc_html( $stats['total'] ); ?></strong></td>
					</tr>
					<tr>
						<td><?php esc_html_e( 'Automatic Sources:', 'wf-ip-whitelist-sync' ); ?></td>
						<td><strong><?php echo esc_html( $stats['automatic'] ); ?></strong></td>
					</tr>
					<tr>
						<td><?php esc_html_e( 'Manual Sources:', 'wf-ip-whitelist-sync' ); ?></td>
						<td><strong><?php echo esc_html( $stats['enabled'] ); ?></strong></td>
					</tr>
					<tr>
						<td><?php esc_html_e( 'Disabled Sources:', 'wf-ip-whitelist-sync' ); ?></td>
						<td><strong><?php echo esc_html( $stats['disabled'] ); ?></strong></td>
					</tr>
					<tr>
						<td><?php esc_html_e( 'Successful Syncs:', 'wf-ip-whitelist-sync' ); ?></td>
						<td><strong class="wfipws-success"><?php echo esc_html( $stats['success_count'] ); ?></strong></td>
					</tr>
					<tr>
						<td><?php esc_html_e( 'Failed Syncs:', 'wf-ip-whitelist-sync' ); ?></td>
						<td><strong class="wfipws-error"><?php echo esc_html( $stats['error_count'] ); ?></strong></td>
					</tr>
					<tr>
						<td><?php esc_html_e( 'Last Sync:', 'wf-ip-whitelist-sync' ); ?></td>
						<td>
							<strong>
								<?php
								if ( ! empty( $stats['last_sync_time'] ) ) {
									echo esc_html( human_time_diff( strtotime( $stats['last_sync_time'] ), current_time( 'timestamp' ) ) . ' ago' );
								} else {
									esc_html_e( 'Never', 'wf-ip-whitelist-sync' );
								}
								?>
							</strong>
						</td>
					</tr>
				</tbody>
			</table>
		</div>

		<!-- Settings Summary Card -->
		<div class="wfipws-card">
			<h2><?php esc_html_e( 'Current Settings', 'wf-ip-whitelist-sync' ); ?></h2>
			<table class="widefat">
				<tbody>
					<tr>
						<td><?php esc_html_e( 'Automated Sync:', 'wf-ip-whitelist-sync' ); ?></td>
						<td>
							<strong class="<?php echo $settings['automated_sync_enabled'] ? 'wfipws-success' : 'wfipws-error'; ?>">
								<?php echo $settings['automated_sync_enabled'] ? esc_html__( 'Enabled', 'wf-ip-whitelist-sync' ) : esc_html__( 'Disabled', 'wf-ip-whitelist-sync' ); ?>
							</strong>
						</td>
					</tr>
					<tr>
						<td><?php esc_html_e( 'IPv4 Support:', 'wf-ip-whitelist-sync' ); ?></td>
						<td>
							<strong>
								<?php echo $settings['use_ipv4'] ? esc_html__( 'Yes', 'wf-ip-whitelist-sync' ) : esc_html__( 'No', 'wf-ip-whitelist-sync' ); ?>
							</strong>
						</td>
					</tr>
					<tr>
						<td><?php esc_html_e( 'IPv6 Support:', 'wf-ip-whitelist-sync' ); ?></td>
						<td>
							<strong>
								<?php echo $settings['use_ipv6'] ? esc_html__( 'Yes', 'wf-ip-whitelist-sync' ) : esc_html__( 'No', 'wf-ip-whitelist-sync' ); ?>
							</strong>
						</td>
					</tr>
					<tr>
						<td><?php esc_html_e( 'Global Ignore List:', 'wf-ip-whitelist-sync' ); ?></td>
						<td><strong><?php echo esc_html( count( $settings['global_ignore_list'] ) ); ?> entries</strong></td>
					</tr>
					<tr>
						<td><?php esc_html_e( 'Never Remove List:', 'wf-ip-whitelist-sync' ); ?></td>
						<td><strong><?php echo esc_html( count( $settings['global_never_remove_list'] ) ); ?> entries</strong></td>
					</tr>
					<tr>
						<td><?php esc_html_e( 'Never Add List:', 'wf-ip-whitelist-sync' ); ?></td>
						<td><strong><?php echo esc_html( count( $settings['global_never_add_list'] ) ); ?> entries</strong></td>
					</tr>
				</tbody>
			</table>
		</div>
	</div>

	<!-- Action Buttons -->
	<div class="wfipws-actions">
		<a href="<?php echo esc_url( admin_url( 'admin.php?page=wfipws-manual-sync' ) ); ?>" class="button button-primary button-hero">
			<?php esc_html_e( 'Run Sync Now', 'wf-ip-whitelist-sync' ); ?>
		</a>
		<a href="<?php echo esc_url( admin_url( 'admin.php?page=wfipws-sync-sources' ) ); ?>" class="button button-secondary button-hero">
			<?php esc_html_e( 'Manage Sync Sources', 'wf-ip-whitelist-sync' ); ?>
		</a>
		<a href="<?php echo esc_url( admin_url( 'admin.php?page=wfipws-settings' ) ); ?>" class="button button-secondary button-hero">
			<?php esc_html_e( 'Settings', 'wf-ip-whitelist-sync' ); ?>
		</a>
	</div>

	<!-- WordFence Status -->
	<div class="wfipws-card wfipws-wordfence-status">
		<h2><?php esc_html_e( 'WordFence Status', 'wf-ip-whitelist-sync' ); ?></h2>
		<?php if ( WFIPWS_Whitelist_Manager::is_wordfence_available() ) : ?>
			<p class="wfipws-success">
				<span class="dashicons dashicons-yes-alt"></span>
				<?php esc_html_e( 'WordFence is active and available.', 'wf-ip-whitelist-sync' ); ?>
			</p>
			<?php
			$current_whitelist = WFIPWS_Whitelist_Manager::get_current_whitelist();
			if ( ! is_wp_error( $current_whitelist ) ) :
				?>
				<p>
					<?php
					printf(
						/* translators: %d: number of IPs */
						esc_html__( 'Current whitelist contains %d IP addresses/ranges.', 'wf-ip-whitelist-sync' ),
						esc_html( count( $current_whitelist ) )
					);
					?>
				</p>
			<?php endif; ?>
		<?php else : ?>
			<p class="wfipws-error">
				<span class="dashicons dashicons-warning"></span>
				<?php esc_html_e( 'WordFence is not installed or not active. This plugin requires WordFence to function.', 'wf-ip-whitelist-sync' ); ?>
			</p>
		<?php endif; ?>
	</div>
</div>
