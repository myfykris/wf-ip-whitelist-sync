<?php
/**
 * Manual Sync Step 3 - Results page template.
 *
 * @package WF_IP_Whitelist_Sync
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}

// Verify nonce and get data from step 2
if ( ! isset( $_POST['apply_sources'] ) || ! is_array( $_POST['apply_sources'] ) ) {
	wp_die( esc_html__( 'No sources selected to apply.', 'wf-ip-whitelist-sync' ) );
}

check_admin_referer( 'wfipws_manual_sync_step2' );

$sources_to_apply = array_map( 'absint', wp_unslash( $_POST['apply_sources'] ) );
$results          = array();
$overall_success  = true;

// Check if WordFence is available
if ( ! WFIPWS_Whitelist_Manager::is_wordfence_available() ) {
	?>
	<div class="wrap wfipws-manual-sync">
		<h1><?php esc_html_e( 'Manual Sync - Error', 'wf-ip-whitelist-sync' ); ?></h1>
		<div class="notice notice-error">
			<p><?php esc_html_e( 'WordFence is not installed or active. Please install and activate WordFence Security plugin before syncing.', 'wf-ip-whitelist-sync' ); ?></p>
		</div>
		<p>
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=wfipws-dashboard' ) ); ?>" class="button">
				<?php esc_html_e( 'Back to Dashboard', 'wf-ip-whitelist-sync' ); ?>
			</a>
		</p>
	</div>
	<?php
	return;
}

// Process each selected source
foreach ( $sources_to_apply as $source_id ) {
	$source = WFIPWS_Sync_Source::get( $source_id );

	if ( ! $source ) {
		continue;
	}

	// Get the edited IP lists from step 2
	$to_remove_key = 'to_remove_' . $source_id;
	$to_add_key    = 'to_add_' . $source_id;

	$to_remove_text = isset( $_POST[ $to_remove_key ] ) ? sanitize_textarea_field( wp_unslash( $_POST[ $to_remove_key ] ) ) : '';
	$to_add_text    = isset( $_POST[ $to_add_key ] ) ? sanitize_textarea_field( wp_unslash( $_POST[ $to_add_key ] ) ) : '';

	// Parse IP lists (one per line)
	$to_remove = array_filter( array_map( 'trim', explode( "\n", $to_remove_text ) ) );
	$to_add    = array_filter( array_map( 'trim', explode( "\n", $to_add_text ) ) );

	$result = array(
		'source'         => $source,
		'success'        => false,
		'error'          => '',
		'added_count'    => 0,
		'removed_count'  => 0,
		'to_add_count'   => count( $to_add ),
		'to_remove_count' => count( $to_remove ),
	);

	// Apply changes to whitelist
	$apply_result = WFIPWS_Whitelist_Manager::apply_changes( $to_add, $to_remove );

	if ( is_wp_error( $apply_result ) ) {
		$result['error']   = $apply_result->get_error_message();
		$overall_success   = false;
	} else {
		$result['success']       = true;
		$result['added_count']   = $apply_result['added_count'];
		$result['removed_count'] = $apply_result['removed_count'];

		// Update the source with the applied data
		$fetched_ips_key = 'fetched_ips_' . $source_id;
		$fetched_ips     = isset( $_POST[ $fetched_ips_key ] ) ? sanitize_text_field( wp_unslash( $_POST[ $fetched_ips_key ] ) ) : '';

		$last_modified_key = 'last_modified_' . $source_id;
		$last_modified     = isset( $_POST[ $last_modified_key ] ) ? sanitize_text_field( wp_unslash( $_POST[ $last_modified_key ] ) ) : null;

		if ( ! empty( $fetched_ips ) ) {
			WFIPWS_Sync_Source::update_applied_data( $source_id, $fetched_ips, $last_modified );
		}
	}

	$results[] = $result;
}

// Fire completion action
do_action( 'wfipws_sync_completed', $results );
?>

<div class="wrap wfipws-manual-sync">
	<h1><?php esc_html_e( 'Manual Sync - Results', 'wf-ip-whitelist-sync' ); ?></h1>

	<?php if ( $overall_success ) : ?>
		<div class="notice notice-success">
			<p><?php esc_html_e( 'Manual sync completed successfully!', 'wf-ip-whitelist-sync' ); ?></p>
		</div>
	<?php else : ?>
		<div class="notice notice-warning">
			<p><?php esc_html_e( 'Manual sync completed with some errors. Please review the results below.', 'wf-ip-whitelist-sync' ); ?></p>
		</div>
	<?php endif; ?>

	<h2><?php esc_html_e( 'Sync Results', 'wf-ip-whitelist-sync' ); ?></h2>

	<?php foreach ( $results as $result ) : ?>
		<div class="wfipws-result-item" style="margin-bottom: 20px; border: 1px solid #c3c4c7; padding: 15px; background: #fff;">
			<h3 style="margin-top: 0;">
				<?php echo esc_html( $result['source']['label'] ); ?>
				<?php if ( $result['success'] ) : ?>
					<span style="color: #00a32a;">✓</span>
				<?php else : ?>
					<span style="color: #d63638;">✗</span>
				<?php endif; ?>
			</h3>

			<?php if ( ! $result['success'] ) : ?>
				<!-- Apply Failed -->
				<div class="notice notice-error inline" style="padding: 10px; margin: 10px 0;">
					<p>
						<strong><?php esc_html_e( 'Error:', 'wf-ip-whitelist-sync' ); ?></strong>
						<?php echo esc_html( $result['error'] ); ?>
					</p>
				</div>
			<?php else : ?>
				<!-- Apply Successful -->
				<table class="widefat" style="margin-top: 10px;">
					<tbody>
						<tr>
							<th style="width: 200px;"><?php esc_html_e( 'IPs Added:', 'wf-ip-whitelist-sync' ); ?></th>
							<td>
								<strong><?php echo esc_html( $result['added_count'] ); ?></strong>
								<?php if ( $result['to_add_count'] !== $result['added_count'] ) : ?>
									<span class="description">
										<?php
										/* translators: %d: number of IPs */
										printf( esc_html__( '(of %d requested)', 'wf-ip-whitelist-sync' ), $result['to_add_count'] );
										?>
									</span>
								<?php endif; ?>
							</td>
						</tr>
						<tr class="alternate">
							<th><?php esc_html_e( 'IPs Removed:', 'wf-ip-whitelist-sync' ); ?></th>
							<td>
								<strong><?php echo esc_html( $result['removed_count'] ); ?></strong>
								<?php if ( $result['to_remove_count'] !== $result['removed_count'] ) : ?>
									<span class="description">
										<?php
										/* translators: %d: number of IPs */
										printf( esc_html__( '(of %d requested)', 'wf-ip-whitelist-sync' ), $result['to_remove_count'] );
										?>
									</span>
								<?php endif; ?>
							</td>
						</tr>
					</tbody>
				</table>

				<?php if ( $result['added_count'] === 0 && $result['removed_count'] === 0 ) : ?>
					<p style="margin-top: 10px; color: #646970;">
						<em><?php esc_html_e( 'No changes were made to the whitelist for this source.', 'wf-ip-whitelist-sync' ); ?></em>
					</p>
				<?php endif; ?>
			<?php endif; ?>
		</div>
	<?php endforeach; ?>

	<h2><?php esc_html_e( 'Summary', 'wf-ip-whitelist-sync' ); ?></h2>

	<?php
	$total_added   = 0;
	$total_removed = 0;
	$total_success = 0;
	$total_failed  = 0;

	foreach ( $results as $result ) {
		if ( $result['success'] ) {
			$total_success++;
			$total_added   += $result['added_count'];
			$total_removed += $result['removed_count'];
		} else {
			$total_failed++;
		}
	}
	?>

	<table class="widefat" style="max-width: 600px;">
		<tbody>
			<tr>
				<th style="width: 250px;"><?php esc_html_e( 'Sources Applied:', 'wf-ip-whitelist-sync' ); ?></th>
				<td><strong><?php echo esc_html( $total_success ); ?></strong></td>
			</tr>
			<?php if ( $total_failed > 0 ) : ?>
				<tr class="alternate">
					<th><?php esc_html_e( 'Sources Failed:', 'wf-ip-whitelist-sync' ); ?></th>
					<td><strong style="color: #d63638;"><?php echo esc_html( $total_failed ); ?></strong></td>
				</tr>
			<?php endif; ?>
			<tr class="alternate">
				<th><?php esc_html_e( 'Total IPs Added:', 'wf-ip-whitelist-sync' ); ?></th>
				<td><strong style="color: #00a32a;"><?php echo esc_html( $total_added ); ?></strong></td>
			</tr>
			<tr>
				<th><?php esc_html_e( 'Total IPs Removed:', 'wf-ip-whitelist-sync' ); ?></th>
				<td><strong style="color: #d63638;"><?php echo esc_html( $total_removed ); ?></strong></td>
			</tr>
		</tbody>
	</table>

	<p class="submit" style="margin-top: 20px;">
		<a href="<?php echo esc_url( admin_url( 'admin.php?page=wfipws-dashboard' ) ); ?>"
		   class="button button-primary">
			<?php esc_html_e( 'Back to Dashboard', 'wf-ip-whitelist-sync' ); ?>
		</a>
		<a href="<?php echo esc_url( admin_url( 'admin.php?page=wfipws-sync-sources' ) ); ?>"
		   class="button">
			<?php esc_html_e( 'Manage Sync Sources', 'wf-ip-whitelist-sync' ); ?>
		</a>
		<a href="<?php echo esc_url( admin_url( 'admin.php?page=wfipws-manual-sync' ) ); ?>"
		   class="button">
			<?php esc_html_e( 'Run Another Sync', 'wf-ip-whitelist-sync' ); ?>
		</a>
	</p>
</div>
