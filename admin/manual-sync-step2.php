<?php
/**
 * Manual Sync Step 2 - Fetch & Preview page template.
 *
 * @package WF_IP_Whitelist_Sync
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}

// Verify nonce and get selected sources
$selected_source_ids = array();
$fetch_results       = array();

if ( isset( $_POST['source_ids'] ) && is_array( $_POST['source_ids'] ) ) {
	check_admin_referer( 'wfipws_manual_sync_step1' );
	$selected_source_ids = array_map( 'absint', wp_unslash( $_POST['source_ids'] ) );
} else {
	wp_die( esc_html__( 'No sources selected.', 'wf-ip-whitelist-sync' ) );
}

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

// Fetch data for each selected source
foreach ( $selected_source_ids as $source_id ) {
	$source = WFIPWS_Sync_Source::get( $source_id );

	if ( ! $source ) {
		continue;
	}

	// Fetch source data
	$fetch_result = WFIPWS_Fetcher::fetch_source( $source );

	$result = array(
		'source'        => $source,
		'success'       => $fetch_result['success'],
		'error'         => $fetch_result['error'] ?? '',
		'ips'           => $fetch_result['ips'] ?? array(),
		'last_modified' => $fetch_result['last_modified'] ?? null,
		'raw_data'      => $fetch_result['raw_data'] ?? '',
		'to_add'        => array(),
		'to_remove'     => array(),
	);

	if ( $fetch_result['success'] ) {
		// Update fetch results in database
		WFIPWS_Sync_Source::update_fetch_results(
			$source_id,
			WFIPWS_Diff_Calculator::encode_ips_to_json( $fetch_result['ips'] ),
			'success',
			'',
			$fetch_result['last_modified']
		);

		// Calculate diff between last applied and newly fetched
		$last_applied_ips = WFIPWS_Diff_Calculator::parse_json_ips( $source['last_applied_data'] ?? '' );
		$diff             = WFIPWS_Diff_Calculator::calculate( $last_applied_ips, $fetch_result['ips'], $source );

		$result['to_add']    = $diff['to_add'];
		$result['to_remove'] = $diff['to_remove'];
	} else {
		// Update fetch error in database
		WFIPWS_Sync_Source::update_fetch_results(
			$source_id,
			'',
			'error',
			$fetch_result['error']
		);
	}

	$fetch_results[] = $result;
}

// Determine if there are any successful fetches to apply
$has_successful = false;
foreach ( $fetch_results as $result ) {
	if ( $result['success'] ) {
		$has_successful = true;
		break;
	}
}
?>

<div class="wrap wfipws-manual-sync">
	<h1><?php esc_html_e( 'Manual Sync - Preview Changes', 'wf-ip-whitelist-sync' ); ?></h1>

	<p class="description">
		<?php esc_html_e( 'Review the changes below. You can edit the IP addresses to add or remove before applying. Uncheck sources you do not want to apply.', 'wf-ip-whitelist-sync' ); ?>
	</p>

	<?php if ( ! $has_successful ) : ?>
		<div class="notice notice-error">
			<p><?php esc_html_e( 'All selected sources failed to fetch. Please review the errors below and try again.', 'wf-ip-whitelist-sync' ); ?></p>
		</div>
	<?php endif; ?>

	<form method="post" action="<?php echo esc_url( admin_url( 'admin.php?page=wfipws-manual-sync&step=3' ) ); ?>">
		<?php wp_nonce_field( 'wfipws_manual_sync_step2' ); ?>

		<?php foreach ( $fetch_results as $index => $result ) : ?>
			<div class="wfipws-source-preview" style="margin-bottom: 30px; border: 1px solid #c3c4c7; padding: 15px; background: #fff;">
				<h2 style="margin-top: 0;">
					<?php if ( $result['success'] ) : ?>
						<label>
							<input type="checkbox"
								   name="apply_sources[]"
								   value="<?php echo esc_attr( $result['source']['id'] ); ?>"
								   checked>
							<?php echo esc_html( $result['source']['label'] ); ?>
						</label>
					<?php else : ?>
						<?php echo esc_html( $result['source']['label'] ); ?>
					<?php endif; ?>
				</h2>

				<?php if ( ! $result['success'] ) : ?>
					<!-- Fetch Failed -->
					<div class="notice notice-error inline">
						<p>
							<strong><?php esc_html_e( 'Fetch Failed:', 'wf-ip-whitelist-sync' ); ?></strong>
							<?php echo esc_html( $result['error'] ); ?>
						</p>
					</div>
				<?php else : ?>
					<!-- Fetch Successful -->
					<input type="hidden"
						   name="source_id_<?php echo esc_attr( $result['source']['id'] ); ?>"
						   value="<?php echo esc_attr( $result['source']['id'] ); ?>">

					<?php if ( ! empty( $result['last_modified'] ) ) : ?>
						<p>
							<strong><?php esc_html_e( 'Last Updated:', 'wf-ip-whitelist-sync' ); ?></strong>
							<?php echo esc_html( $result['last_modified'] ); ?>
						</p>
					<?php endif; ?>

					<div style="margin-top: 15px;">
						<div style="display: inline-block; width: 48%; vertical-align: top; margin-right: 2%;">
							<h3 style="margin-top: 0;">
								<?php esc_html_e( 'IPs to Remove', 'wf-ip-whitelist-sync' ); ?>
								<span class="wfipws-count">(<?php echo count( $result['to_remove'] ); ?>)</span>
							</h3>
							<textarea name="to_remove_<?php echo esc_attr( $result['source']['id'] ); ?>"
									  rows="10"
									  style="width: 100%; font-family: monospace; font-size: 12px;"
									  placeholder="<?php esc_attr_e( 'No IPs to remove', 'wf-ip-whitelist-sync' ); ?>"><?php
								if ( ! empty( $result['to_remove'] ) ) {
									echo esc_textarea( implode( "\n", $result['to_remove'] ) );
								}
							?></textarea>
							<p class="description">
								<?php esc_html_e( 'One IP or range per line. Edit to customize what will be removed.', 'wf-ip-whitelist-sync' ); ?>
							</p>
						</div>

						<div style="display: inline-block; width: 48%; vertical-align: top;">
							<h3 style="margin-top: 0;">
								<?php esc_html_e( 'IPs to Add', 'wf-ip-whitelist-sync' ); ?>
								<span class="wfipws-count">(<?php echo count( $result['to_add'] ); ?>)</span>
							</h3>
							<textarea name="to_add_<?php echo esc_attr( $result['source']['id'] ); ?>"
									  rows="10"
									  style="width: 100%; font-family: monospace; font-size: 12px;"
									  placeholder="<?php esc_attr_e( 'No IPs to add', 'wf-ip-whitelist-sync' ); ?>"><?php
								if ( ! empty( $result['to_add'] ) ) {
									echo esc_textarea( implode( "\n", $result['to_add'] ) );
								}
							?></textarea>
							<p class="description">
								<?php esc_html_e( 'One IP or range per line. Edit to customize what will be added.', 'wf-ip-whitelist-sync' ); ?>
							</p>
						</div>
					</div>

					<?php if ( empty( $result['to_add'] ) && empty( $result['to_remove'] ) ) : ?>
						<div class="notice notice-info inline">
							<p><?php esc_html_e( 'No changes detected for this source. The whitelist is already up to date.', 'wf-ip-whitelist-sync' ); ?></p>
						</div>
					<?php endif; ?>

					<!-- Store the fetched IPs for step 3 -->
					<input type="hidden"
						   name="fetched_ips_<?php echo esc_attr( $result['source']['id'] ); ?>"
						   value="<?php echo esc_attr( WFIPWS_Diff_Calculator::encode_ips_to_json( $result['ips'] ) ); ?>">
					<?php if ( ! empty( $result['last_modified'] ) ) : ?>
						<input type="hidden"
							   name="last_modified_<?php echo esc_attr( $result['source']['id'] ); ?>"
							   value="<?php echo esc_attr( $result['last_modified'] ); ?>">
					<?php endif; ?>
				<?php endif; ?>
			</div>
		<?php endforeach; ?>

		<p class="submit">
			<?php if ( $has_successful ) : ?>
				<input type="submit"
					   class="button button-primary"
					   value="<?php esc_attr_e( 'Apply IP Ranges to Whitelist', 'wf-ip-whitelist-sync' ); ?>">
			<?php endif; ?>
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=wfipws-manual-sync&step=1' ) ); ?>"
			   class="button">
				<?php esc_html_e( 'Back', 'wf-ip-whitelist-sync' ); ?>
			</a>
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=wfipws-dashboard' ) ); ?>"
			   class="button">
				<?php esc_html_e( 'Cancel', 'wf-ip-whitelist-sync' ); ?>
			</a>
		</p>
	</form>
</div>

<style>
.wfipws-source-preview h2 input[type="checkbox"] {
	margin-right: 8px;
}
.wfipws-count {
	font-size: 14px;
	color: #646970;
	font-weight: normal;
}
.notice.inline {
	padding: 10px;
	margin: 15px 0;
}
</style>
