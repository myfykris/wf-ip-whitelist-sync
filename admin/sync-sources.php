<?php
/**
 * Sync Sources list page template.
 *
 * @package WF_IP_Whitelist_Sync
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}

$sources = WFIPWS_Sync_Source::get_all();

// Show success messages
if ( get_transient( 'wfipws_source_saved' ) ) {
	$message = get_transient( 'wfipws_source_saved' );
	delete_transient( 'wfipws_source_saved' );
	?>
	<div class="notice notice-success is-dismissible">
		<p><?php echo esc_html( $message ); ?></p>
	</div>
	<?php
}

if ( get_transient( 'wfipws_source_deleted' ) ) {
	delete_transient( 'wfipws_source_deleted' );
	?>
	<div class="notice notice-success is-dismissible">
		<p><?php esc_html_e( 'Sync source deleted successfully.', 'wf-ip-whitelist-sync' ); ?></p>
	</div>
	<?php
}
?>

<div class="wrap wfipws-sync-sources">
	<h1><?php esc_html_e( 'Sync Sources', 'wf-ip-whitelist-sync' ); ?></h1>

	<p>
		<a href="<?php echo esc_url( admin_url( 'admin.php?page=wfipws-edit-source' ) ); ?>" class="button button-primary">
			<?php esc_html_e( 'Add New Sync Source', 'wf-ip-whitelist-sync' ); ?>
		</a>
	</p>

	<?php if ( empty( $sources ) ) : ?>
		<p><?php esc_html_e( 'No sync sources found.', 'wf-ip-whitelist-sync' ); ?></p>
	<?php else : ?>
		<table class="wp-list-table widefat fixed striped">
			<thead>
				<tr>
					<th><?php esc_html_e( 'Label', 'wf-ip-whitelist-sync' ); ?></th>
					<th><?php esc_html_e( 'Status', 'wf-ip-whitelist-sync' ); ?></th>
					<th><?php esc_html_e( 'URL', 'wf-ip-whitelist-sync' ); ?></th>
					<th><?php esc_html_e( 'Format', 'wf-ip-whitelist-sync' ); ?></th>
					<th><?php esc_html_e( 'Last Fetched', 'wf-ip-whitelist-sync' ); ?></th>
					<th><?php esc_html_e( 'Last Applied', 'wf-ip-whitelist-sync' ); ?></th>
					<th><?php esc_html_e( 'Fetch Status', 'wf-ip-whitelist-sync' ); ?></th>
					<th><?php esc_html_e( 'Actions', 'wf-ip-whitelist-sync' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $sources as $source ) : ?>
					<tr>
						<td><strong><?php echo esc_html( $source['label'] ); ?></strong></td>
						<td>
							<?php
							$status_labels = array(
								'enabled'           => __( 'Manual', 'wf-ip-whitelist-sync' ),
								'enabled_automatic' => __( 'Automatic', 'wf-ip-whitelist-sync' ),
								'disabled'          => __( 'Disabled', 'wf-ip-whitelist-sync' ),
							);
							$status_classes = array(
								'enabled'           => 'wfipws-status-manual',
								'enabled_automatic' => 'wfipws-status-auto',
								'disabled'          => 'wfipws-status-disabled',
							);
							?>
							<span class="<?php echo esc_attr( $status_classes[ $source['status'] ] ?? '' ); ?>">
								<?php echo esc_html( $status_labels[ $source['status'] ] ?? $source['status'] ); ?>
							</span>
						</td>
						<td>
							<a href="<?php echo esc_url( $source['url'] ); ?>" target="_blank" title="<?php echo esc_attr( $source['url'] ); ?>">
								<?php echo esc_html( wp_parse_url( $source['url'], PHP_URL_HOST ) ); ?>
							</a>
						</td>
						<td><?php echo esc_html( strtoupper( $source['format'] ) ); ?></td>
						<td>
							<?php
							if ( ! empty( $source['last_fetched_at'] ) ) {
								echo esc_html( human_time_diff( strtotime( $source['last_fetched_at'] ), current_time( 'timestamp' ) ) . ' ago' );
							} else {
								esc_html_e( 'Never', 'wf-ip-whitelist-sync' );
							}
							?>
						</td>
						<td>
							<?php
							if ( ! empty( $source['last_applied_data'] ) ) {
								$applied_ips = WFIPWS_Diff_Calculator::parse_json_ips( $source['last_applied_data'] );
								printf(
									/* translators: %d: number of IPs */
									esc_html__( '%d IPs', 'wf-ip-whitelist-sync' ),
									count( $applied_ips )
								);
							} else {
								esc_html_e( 'Never', 'wf-ip-whitelist-sync' );
							}
							?>
						</td>
						<td>
							<?php if ( 'success' === $source['last_fetch_status'] ) : ?>
								<span class="wfipws-success"><?php esc_html_e( 'Success', 'wf-ip-whitelist-sync' ); ?></span>
							<?php elseif ( 'error' === $source['last_fetch_status'] ) : ?>
								<span class="wfipws-error" title="<?php echo esc_attr( $source['last_fetch_error'] ); ?>">
									<?php esc_html_e( 'Error', 'wf-ip-whitelist-sync' ); ?>
								</span>
							<?php else : ?>
								<span><?php esc_html_e( 'N/A', 'wf-ip-whitelist-sync' ); ?></span>
							<?php endif; ?>
						</td>
						<td>
							<a href="<?php echo esc_url( admin_url( 'admin.php?page=wfipws-edit-source&id=' . $source['id'] ) ); ?>" class="button button-small">
								<?php esc_html_e( 'Edit', 'wf-ip-whitelist-sync' ); ?>
							</a>
							<a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin.php?page=wfipws-sync-sources&action=delete&id=' . $source['id'] ), 'wfipws_delete_source_' . $source['id'] ) ); ?>"
							   class="button button-small button-link-delete"
							   onclick="return confirm('<?php esc_attr_e( 'Are you sure you want to delete this sync source?', 'wf-ip-whitelist-sync' ); ?>');">
								<?php esc_html_e( 'Delete', 'wf-ip-whitelist-sync' ); ?>
							</a>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	<?php endif; ?>
</div>
