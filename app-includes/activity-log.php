<?php
/**
 * Activity Log page (Utilities menu).
 *
 * View the log of database changes, download it as a CSV file, or delete it.
 *
 *   GET                      show the log, newest first
 *   GET  ?download=1         download the log file
 *   POST confirm=DELETE      delete the log (a new log is started with one
 *                            line recording who deleted it)
 *
 * @package COTAdirectory
 */

require_once __DIR__ . '/bootstrap.php';

global $cota_db;

$log_path = cota_activity_log_path();

// Download: must be sent before any page output.
if ( isset( $_GET['download'] ) ) {
	if ( ! is_file( $log_path ) ) {
		http_response_code( 404 );
		exit( 'The activity log is empty.' );
	}
	$download_name = 'activity-log_' . date( 'Y-m-d' ) . '.csv';
	header( 'Content-Type: text/csv; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename="' . $download_name . '"' );
	header( 'Content-Length: ' . filesize( $log_path ) );
	header( 'Cache-Control: private, no-store' );
	header( 'X-Content-Type-Options: nosniff' );
	readfile( $log_path );
	exit;
}

// Delete: POST, with the word DELETE typed to confirm.
$delete_error = '';
if ( 'POST' === $_SERVER['REQUEST_METHOD'] && isset( $_POST['delete_log'] ) ) {
	if ( 'DELETE' !== ( $_POST['confirm'] ?? '' ) ) {
		$delete_error = 'The log was not deleted. Type DELETE (in capitals) to confirm.';
	} else {
		$deleted_count = count( cota_activity_log_read() );
		if ( is_file( $log_path ) && ! @unlink( $log_path ) ) {
			$delete_error = 'The log file could not be deleted. Check the downloads folder permissions.';
		} else {
			// Start the new log with a record of who deleted the old one.
			cota_activity_log( 'delete', 'activity log', $deleted_count . ' entries deleted' );
			header( 'Location: activity-log.php?deleted=' . $deleted_count );
			exit;
		}
	}
}

$entries = array_reverse( cota_activity_log_read() );

echo cota_page_header();

if ( isset( $_GET['deleted'] ) ) {
	write_success_notice( 'Activity log deleted (' . (int) $_GET['deleted'] . ' entries). A new log has been started.' );
}
if ( '' !== $delete_error ) {
	write_error_notice( $delete_error );
}
?>
<div class="container my-4">
	<h2>Activity Log</h2>
	<p>
		One line for each change made to the directory database, newest first.
		Times are US Eastern unless set otherwise.
		<?php if ( is_file( $log_path ) ) : ?>
			<br><small class="text-muted">
				<?php echo count( $entries ); ?> entries &middot;
				<?php echo number_format( filesize( $log_path ) / 1024, 1 ); ?> KB &middot;
				started <?php echo htmlspecialchars( end( $entries )[0] ?? '' ); ?>
			</small>
		<?php endif; ?>
	</p>

	<?php if ( empty( $entries ) ) : ?>
		<p class="fst-italic">The activity log is empty. Entries are added as families, members and vestry are added, changed or deleted.</p>
	<?php else : ?>
		<div class="d-flex flex-wrap gap-2 align-items-center mb-3">
			<a class="btn btn-primary" href="activity-log.php?download=1">Download Log (CSV)</a>
			<input type="search" id="activity-log-filter" class="form-control" style="max-width: 20rem;" placeholder="Filter (name, user, action...)" aria-label="Filter log entries">
		</div>

		<div class="table-responsive" style="max-height: 70vh;">
			<table class="table table-sm table-striped table-hover align-middle" id="activity-log-table">
				<thead class="table-light" style="position: sticky; top: 0;">
					<tr>
						<?php foreach ( COTA_ACTIVITY_LOG_COLUMNS as $heading ) : ?>
							<th scope="col"><?php echo htmlspecialchars( $heading ); ?></th>
						<?php endforeach; ?>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $entries as $entry ) : ?>
						<tr>
							<?php foreach ( $entry as $i => $field ) : ?>
								<td<?php echo 0 === $i ? ' class="text-nowrap"' : ''; ?>><?php echo htmlspecialchars( $field ); ?></td>
							<?php endforeach; ?>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
		<script>
		(function () {
			var input = document.getElementById('activity-log-filter');
			var rows = document.querySelectorAll('#activity-log-table tbody tr');
			input.addEventListener('input', function () {
				var term = input.value.toLowerCase();
				rows.forEach(function (row) {
					row.style.display = row.textContent.toLowerCase().indexOf(term) === -1 ? 'none' : '';
				});
			});
		})();
		</script>
	<?php endif; ?>

	<?php if ( is_file( $log_path ) ) : ?>
		<div class="border border-danger rounded p-3 mt-4" style="max-width: 36rem;">
			<h3 class="h5 text-danger">⚠️ Delete Activity Log ⚠️</h3>
			<p class="mb-2">
				This permanently deletes <strong>all <?php echo count( $entries ); ?> entries</strong>.
				It cannot be undone. <strong>Download the log first</strong> if you may need it.
			</p>
			<p class="mb-2">A new log is started with one entry recording who deleted the old one.</p>
			<form method="post" onsubmit="return confirm('Permanently delete the activity log? This cannot be undone.');">
				<label for="confirm-delete-log" class="form-label">Type "DELETE" to confirm (case sensitive):</label>
				<div class="d-flex gap-2">
					<input type="text" id="confirm-delete-log" name="confirm" class="form-control" autocomplete="off" required style="max-width: 12rem;">
					<button type="submit" name="delete_log" value="1" class="btn btn-danger">Delete Log</button>
				</div>
			</form>
		</div>
	<?php endif; ?>
</div>
</body>
</html>
<?php
$cota_db->close_connection();
