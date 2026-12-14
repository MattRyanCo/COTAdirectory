<?php
/**
 * Activity log.
 *
 * Keeps a one-line record of every change made to the directory database:
 * when, what was done (add / modify / delete), to what (family, member,
 * vestry, leadership, staff), the name affected, and who did it (signed-in
 * user and IP address).
 *
 * The log is a CSV file in the downloads folder, which the web server refuses
 * to serve directly (.htaccess and deploy/nginx/cotadirectory-security.conf).
 * It is viewed, downloaded and deleted through app-includes/activity-log.php,
 * which requires sign-in.
 *
 * @package COTAdirectory
 */

/** Column headings written as the first line of a new log file. */
const COTA_ACTIVITY_LOG_COLUMNS = array( 'Date', 'Action', 'Target', 'Name', 'User', 'IP Address' );

/**
 * Full path of the activity log file.
 *
 * @return string
 */
function cota_activity_log_path() {
	return dirname( __DIR__ ) . '/downloads/activity-log.csv';
}

/**
 * Who is making the current request: the signed-in member's email, or the
 * HTTP Basic Auth user name, or "unknown".
 *
 * @return string
 */
function cota_activity_log_user() {
	if ( isset( $GLOBALS['cota_member_auth'] ) && $GLOBALS['cota_member_auth']->is_authenticated() ) {
		return (string) $GLOBALS['cota_member_auth']->get_authenticated_email();
	}
	if ( ! empty( $_SERVER['PHP_AUTH_USER'] ) ) {
		return (string) $_SERVER['PHP_AUTH_USER'];
	}
	if ( class_exists( 'COTA_Member_Auth' ) && ! COTA_Member_Auth::is_auth_enabled() ) {
		return '(sign-in disabled)';
	}
	return 'unknown';
}

/**
 * Make a value safe for one CSV field on one line: no line breaks, and no
 * leading character that a spreadsheet would treat as a formula.
 *
 * @param mixed $value
 * @return string
 */
function cota_activity_log_clean( $value ) {
	$value = trim( preg_replace( '/[\r\n\t]+/', ' ', (string) $value ) );
	if ( '' !== $value && false !== strpos( '=+-@', $value[0] ) ) {
		$value = "'" . $value;
	}
	return $value;
}

/**
 * Add one line to the activity log. Creates the log (and the downloads
 * folder) if they don't exist. A failure to write is logged as an error but
 * never stops the change being made.
 *
 * @param string $action add, modify, delete, import or reset.
 * @param string $target family, member, vestry, leadership, staff, ...
 * @param string $name   The name affected.
 * @return bool True if the line was written.
 */
function cota_activity_log( $action, $target, $name ) {
	$path = cota_activity_log_path();
	$dir  = dirname( $path );
	if ( ! is_dir( $dir ) && ! @mkdir( $dir, 0755, true ) ) {
		error_log( 'Activity log: cannot create folder ' . $dir );
		return false;
	}

	// Log in the church's local time (the server may run on UTC).
	// Override with ACTIVITY_LOG_TIMEZONE in .env.
	try {
		$timezone = new DateTimeZone( $_ENV['ACTIVITY_LOG_TIMEZONE'] ?? 'America/New_York' );
	} catch ( Exception $e ) {
		$timezone = new DateTimeZone( date_default_timezone_get() );
	}

	$fields = array(
		( new DateTime( 'now', $timezone ) )->format( 'Y-m-d H:i:s T' ),
		$action,
		$target,
		$name,
		cota_activity_log_user(),
		$_SERVER['REMOTE_ADDR'] ?? '',
	);

	// Build the CSV line(s) in memory, then append in one locked write so
	// two requests at once can't interleave their lines.
	$buffer = fopen( 'php://memory', 'r+' );
	if ( ! is_file( $path ) || 0 === filesize( $path ) ) {
		fputcsv( $buffer, COTA_ACTIVITY_LOG_COLUMNS, ',', '"', '' );
	}
	fputcsv( $buffer, array_map( 'cota_activity_log_clean', $fields ), ',', '"', '' );
	rewind( $buffer );
	$lines = stream_get_contents( $buffer );
	fclose( $buffer );

	if ( false === @file_put_contents( $path, $lines, FILE_APPEND | LOCK_EX ) ) {
		error_log( 'Activity log: cannot write to ' . $path );
		return false;
	}
	return true;
}

/**
 * Read every entry in the activity log (header line excluded), oldest first.
 *
 * @return array<int, string[]> Rows of fields in COTA_ACTIVITY_LOG_COLUMNS order.
 */
function cota_activity_log_read() {
	$path = cota_activity_log_path();
	$rows = array();
	if ( ! is_file( $path ) ) {
		return $rows;
	}
	$handle = fopen( $path, 'r' );
	if ( false === $handle ) {
		return $rows;
	}
	$first = true;
	while ( false !== ( $row = fgetcsv( $handle, 0, ',', '"', '' ) ) ) {
		if ( $first ) {
			$first = false;
			if ( $row === COTA_ACTIVITY_LOG_COLUMNS ) {
				continue;
			}
		}
		if ( array( null ) === $row ) {
			continue; // Blank line.
		}
		$rows[] = array_pad( $row, count( COTA_ACTIVITY_LOG_COLUMNS ), '' );
	}
	fclose( $handle );
	return $rows;
}

/**
 * A member's display name: first and last, with the family name standing in
 * for a blank last name (as elsewhere in the app).
 *
 * @param string|null $first_name
 * @param string|null $last_name
 * @param string|null $familyname
 * @return string
 */
function cota_activity_log_member_name( $first_name, $last_name, $familyname = '' ) {
	$last = trim( (string) $last_name );
	if ( '' === $last ) {
		$last = trim( (string) $familyname );
	}
	return trim( trim( (string) $first_name ) . ' ' . $last );
}
