<?php
/**
 * Manual Sync Step 1 - Source Selection page template.
 *
 * @package WF_IP_Whitelist_Sync
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}

// Get all non-disabled sync sources
$sources = WFIPWS_Sync_Source::get_active();
?>

<div class="wrap wfipws-manual-sync">
	<h1><?php esc_html_e( 'Manual Sync - Select Sources', 'wf-ip-whitelist-sync' ); ?></h1>

	<p class="description">
		<?php esc_html_e( 'Select the sync sources you want to fetch and apply to the WordFence whitelist.', 'wf-ip-whitelist-sync' ); ?>
	</p>

	<?php if ( empty( $sources ) ) : ?>
		<div class="notice notice-warning">
			<p>
				<?php esc_html_e( 'No active sync sources found. Please add or enable at least one sync source before running a manual sync.', 'wf-ip-whitelist-sync' ); ?>
			</p>
		</div>
		<p>
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=wfipws-sync-sources' ) ); ?>" class="button button-primary">
				<?php esc_html_e( 'Manage Sync Sources', 'wf-ip-whitelist-sync' ); ?>
			</a>
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=wfipws-dashboard' ) ); ?>" class="button">
				<?php esc_html_e( 'Back to Dashboard', 'wf-ip-whitelist-sync' ); ?>
			</a>
		</p>
	<?php else : ?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin.php?page=wfipws-manual-sync&step=2' ) ); ?>">
			<?php wp_nonce_field( 'wfipws_manual_sync_step1' ); ?>

			<table class="wp-list-table widefat fixed striped">
				<thead>
					<tr>
						<td class="manage-column column-cb check-column">
							<label class="screen-reader-text" for="cb-select-all-1">
								<?php esc_html_e( 'Select All', 'wf-ip-whitelist-sync' ); ?>
							</label>
							<input id="cb-select-all-1" type="checkbox" checked>
						</td>
						<th class="manage-column"><?php esc_html_e( 'Label', 'wf-ip-whitelist-sync' ); ?></th>
						<th class="manage-column"><?php esc_html_e( 'Status', 'wf-ip-whitelist-sync' ); ?></th>
						<th class="manage-column"><?php esc_html_e( 'URL', 'wf-ip-whitelist-sync' ); ?></th>
						<th class="manage-column"><?php esc_html_e( 'Last Fetched', 'wf-ip-whitelist-sync' ); ?></th>
						<th class="manage-column"><?php esc_html_e( 'Format', 'wf-ip-whitelist-sync' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $sources as $source ) : ?>
						<tr>
							<th scope="row" class="check-column">
								<label class="screen-reader-text" for="source_<?php echo esc_attr( $source['id'] ); ?>">
									<?php
									/* translators: %s: source label */
									printf( esc_html__( 'Select %s', 'wf-ip-whitelist-sync' ), esc_html( $source['label'] ) );
									?>
								</label>
								<input type="checkbox"
									   name="source_ids[]"
									   id="source_<?php echo esc_attr( $source['id'] ); ?>"
									   value="<?php echo esc_attr( $source['id'] ); ?>"
									   checked>
							</th>
							<td>
								<strong><?php echo esc_html( $source['label'] ); ?></strong>
								<?php if ( ! empty( $source['description'] ) ) : ?>
									<br>
									<span class="description"><?php echo esc_html( $source['description'] ); ?></span>
								<?php endif; ?>
							</td>
							<td>
								<?php
								$status_labels = array(
									'enabled'           => __( 'Manual', 'wf-ip-whitelist-sync' ),
									'enabled_automatic' => __( 'Automatic', 'wf-ip-whitelist-sync' ),
								);
								echo esc_html( $status_labels[ $source['status'] ] ?? $source['status'] );
								?>
							</td>
							<td>
								<a href="<?php echo esc_url( $source['url'] ); ?>" target="_blank" rel="noopener noreferrer">
									<?php echo esc_html( wp_parse_url( $source['url'], PHP_URL_HOST ) ); ?>
								</a>
							</td>
							<td>
								<?php
								if ( ! empty( $source['last_fetched_at'] ) ) {
									echo esc_html( human_time_diff( strtotime( $source['last_fetched_at'] ), current_time( 'timestamp' ) ) . ' ago' );
									if ( 'error' === $source['last_fetch_status'] ) {
										echo '<br><span style="color: #d63638;" title="' . esc_attr( $source['last_fetch_error'] ) . '">';
										esc_html_e( 'Last fetch failed', 'wf-ip-whitelist-sync' );
										echo '</span>';
									}
								} else {
									esc_html_e( 'Never', 'wf-ip-whitelist-sync' );
								}
								?>
							</td>
							<td><?php echo esc_html( strtoupper( $source['format'] ) ); ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
				<tfoot>
					<tr>
						<td class="manage-column column-cb check-column">
							<label class="screen-reader-text" for="cb-select-all-2">
								<?php esc_html_e( 'Select All', 'wf-ip-whitelist-sync' ); ?>
							</label>
							<input id="cb-select-all-2" type="checkbox" checked>
						</td>
						<th class="manage-column"><?php esc_html_e( 'Label', 'wf-ip-whitelist-sync' ); ?></th>
						<th class="manage-column"><?php esc_html_e( 'Status', 'wf-ip-whitelist-sync' ); ?></th>
						<th class="manage-column"><?php esc_html_e( 'URL', 'wf-ip-whitelist-sync' ); ?></th>
						<th class="manage-column"><?php esc_html_e( 'Last Fetched', 'wf-ip-whitelist-sync' ); ?></th>
						<th class="manage-column"><?php esc_html_e( 'Format', 'wf-ip-whitelist-sync' ); ?></th>
					</tr>
				</tfoot>
			</table>

			<p class="submit">
				<input type="submit"
					   class="button button-primary"
					   value="<?php esc_attr_e( 'Next: Fetch & Preview', 'wf-ip-whitelist-sync' ); ?>">
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=wfipws-dashboard' ) ); ?>"
				   class="button">
					<?php esc_html_e( 'Cancel', 'wf-ip-whitelist-sync' ); ?>
				</a>
			</p>
		</form>

		<script type="text/javascript">
		jQuery(document).ready(function($) {
			// Handle "Select All" checkboxes
			$('#cb-select-all-1, #cb-select-all-2').on('click', function() {
				var isChecked = $(this).prop('checked');
				$('input[name="source_ids[]"]').prop('checked', isChecked);
				// Sync both "Select All" checkboxes
				$('#cb-select-all-1, #cb-select-all-2').prop('checked', isChecked);
			});

			// Update "Select All" checkboxes when individual checkboxes change
			$('input[name="source_ids[]"]').on('click', function() {
				var totalCheckboxes = $('input[name="source_ids[]"]').length;
				var checkedCheckboxes = $('input[name="source_ids[]"]:checked').length;
				var allChecked = totalCheckboxes === checkedCheckboxes;
				$('#cb-select-all-1, #cb-select-all-2').prop('checked', allChecked);
			});
		});
		</script>
	<?php endif; ?>
</div>
