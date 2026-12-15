<?php
/**
 * Get upcoming anniversary dates within the next $look_forward days.
 *
 *   GET                         week beginning the next Sunday (today, if Sunday)
 *   GET ?start_date=YYYY-MM-DD  week beginning the first Sunday on or after that date
 */
require_once __DIR__ . '/bootstrap.php';
global $cota_db, $connect,  $cota_app_settings;
require_once $cota_app_settings->COTA_APP_INCLUDES . 'headers.php';
require_once $cota_app_settings->COTA_APP_INCLUDES . 'helper-functions.php';

function cota_get_last_name($family_id) {
    global $cota_db, $connect;
    $family = $connect->query("SELECT familyname FROM families WHERE id = " . intval($family_id))->fetch_assoc();

    return $family['familyname'] ?? 'Unknown';
}

function get_anniversary_members($family_id, $limit = null) {
    global $cota_db, $connect;
    $members = [];
    $sql = "SELECT first_name, last_name FROM members WHERE family_id = " . intval($family_id) . " ORDER BY id ASC";
    if ($limit !== null) {
        $sql .= " LIMIT " . intval($limit);
    }
    $result = $connect->query($sql);
    while ($row = $result->fetch_assoc()) {
        $members[] = trim($row['first_name'] . ' ' . $row['last_name']);
    }
    return implode(' & ', $members);
}

// $from_date format = '2024-06-14';
// Returns DateTime object of next Sunday from given date (or today if null)
function cota_get_next_sunday_date($from_date = null) {
    // If no date is provided, use today
    $date = $from_date ? new DateTime($from_date) : new DateTime();
    $day_of_week = $date->format('w'); // 0 (Sunday) to 6 (Saturday)
    if ($day_of_week != 0) {
        // Add days to get to next Sunday
        $days_to_add = 7 - $day_of_week;
        $date->modify("+$days_to_add days");
    }
    return $date;
}

// Sort one category's entries by date and return just the display text.
function cota_sort_anniversary_entries( $entries ) {
    usort( $entries, fn( $a, $b ) => $a['date'] <=> $b['date'] );
    return array_column( $entries, 'text' );
}

// $upcoming_sunday = DateTime of the first day to display.
function cota_get_upcoming_anniversaries( $look_forward, DateTime $upcoming_sunday ) {
    global $cota_db, $connect;

    $end = (clone $upcoming_sunday)->modify("+$look_forward days");
    $today = $upcoming_sunday;
    $results = [
        'Marriage Anniversaries' => [],
        'Birthdays' => [],
        'Baptisms' => [],
    ];

    // Robust helper to check whether a stored date (various formats) occurs
    // between $today and $end. Accepts formats: YYYY-MM-DD, MM/DD/YYYY, MM/DD.
    // Returns the date it falls on in that period, or null if it does not.
    $get_occurrence = function($date_to_check, DateTime $today, DateTime $end) {
        if (empty($date_to_check)) return null;

        $month = null;
        $day = null;

        // YYYY-MM-DD
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date_to_check)) {
            $src = DateTime::createFromFormat('Y-m-d', $date_to_check);
            if (!$src) return null;
            $month = $src->format('m');
            $day = $src->format('d');
        }
        // MM/DD/YYYY
        elseif (preg_match('/^\d{2}\/\d{2}\/\d{4}$/', $date_to_check)) {
            $src = DateTime::createFromFormat('m/d/Y', $date_to_check);
            if (!$src) return null;
            $month = $src->format('m');
            $day = $src->format('d');
        }
        // MM/DD
        elseif (preg_match('/^\d{2}\/\d{2}$/', $date_to_check)) {
            list($month, $day) = explode('/', $date_to_check);
        } else {
            return null;
        }

        // Normalize times for comparison
        $today_clone = (clone $today)->setTime(0,0,0);
        $end_clone = (clone $end)->setTime(23,59,59);

        // Build anniversary date in current year
        $anniv_str = $today_clone->format('Y') . "-{$month}-{$day}";
        $anniv = DateTime::createFromFormat('Y-m-d', $anniv_str);
        if (!$anniv) return null;
        $anniv->setTime(0,0,0);

        // If already passed this year, use next year
        if ($anniv < $today_clone) {
            $anniv->modify('+1 year');
        }

        return $anniv <= $end_clone ? $anniv : null;
    };



    // 1. Marriage Anniversaries (families table)
    $members = $connect->query("SELECT DISTINCT family_id, anniversary FROM members WHERE anniversary IS NOT NULL");
    while ( $mem = $members->fetch_assoc() ) {
        if ($occurs_on = $get_occurrence($mem['anniversary'], $today, $end)) {
            $names = get_anniversary_members($mem['family_id'], 2);
            $anniversary_date = DateTime::createFromFormat('Y-m-d', $mem['anniversary']);
            if (!$anniversary_date) {
                $anniversary_date = DateTime::createFromFormat('m/d/Y', $mem['anniversary']);
            }
            if (!$anniversary_date) {
                $anniversary_date = DateTime::createFromFormat('m/d', $mem['anniversary']);
            }
            $formatted_date = $anniversary_date ? $anniversary_date->format('m/d') : $mem['anniversary'];
            $results['Marriage Anniversaries'][] = ['date' => $occurs_on, 'text' => "{$formatted_date} - {$names}"];
        }
    }
    // 2. Birthdays (members table)
    $members = $connect->query("SELECT family_id, first_name, last_name, birthday FROM members WHERE birthday IS NOT NULL");
    while ($mem = $members->fetch_assoc()) {
        if ($occurs_on = $get_occurrence($mem['birthday'], $today, $end)) {
            if ($mem['last_name'] === '') {
                $mem['last_name'] = cota_get_last_name($mem['family_id']);
            }
            $birthday_date = DateTime::createFromFormat('Y-m-d', $mem['birthday']);
            if (!$birthday_date) {
                $birthday_date = DateTime::createFromFormat('m/d/Y', $mem['birthday']);
            }
            if (!$birthday_date) {
                $birthday_date = DateTime::createFromFormat('m/d', $mem['birthday']);
            }
            $formatted_date = $birthday_date ? $birthday_date->format('m/d') : $mem['birthday'];
    
            $results['Birthdays'][] = ['date' => $occurs_on, 'text' => "{$formatted_date} - {$mem['first_name']} {$mem['last_name']}"];
        }
    }

    // 3. Baptisms (members table)
    $members = $connect->query("SELECT family_id, first_name, last_name, baptism FROM members WHERE baptism IS NOT NULL");
    while ($mem = $members->fetch_assoc()) {
        if ($occurs_on = $get_occurrence($mem['baptism'], $today, $end)) {
            if ($mem['last_name'] === '') {
                $mem['last_name'] = cota_get_last_name($mem['family_id']);
            }
            $baptism_date = DateTime::createFromFormat('Y-m-d', $mem['baptism']);
            if (!$baptism_date) {
                $baptism_date = DateTime::createFromFormat('m/d/Y', $mem['baptism']);
            }
            if (!$baptism_date) {
                $baptism_date = DateTime::createFromFormat('m/d', $mem['baptism']);
            }
            $formatted_date = $baptism_date ? $baptism_date->format('m/d') : $mem['baptism'];

            $results['Baptisms'][] = ['date' => $occurs_on, 'text' => "{$formatted_date} - {$mem['first_name']} {$mem['last_name']}"];
        }
    }

    return array_map( 'cota_sort_anniversary_entries', $results );
}

// Echo page header
echo cota_page_header();
$families = $cota_db->read_family_database();
$num_families = $families->num_rows;
if ( 0 === $num_families ) {
	empty_database_alert( 'Display Anniversaries' );
    exit();
} 
$look_forward = 6;

// Optional starting date. Blank or missing means today.
$start_date = $_GET['start_date'] ?? '';
$start_date = is_string( $start_date ) ? trim( $start_date ) : 'invalid';
if ( '' !== $start_date
    && ! ( preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/', $start_date, $parts )
        && checkdate( (int) $parts[2], (int) $parts[3], (int) $parts[1] ) ) ) {
    write_error_notice( 'That starting date is not valid. Showing the next upcoming week instead.' );
    $start_date = '';
}
$week_start = cota_get_next_sunday_date( $start_date );
// Dump out remainder of import page. 
?>
    <div id="cota-anniversary" class="container">
    <h2>Upcoming Anniversaries</h2>

    <p><?php echo 'Week Beginning: ' . $week_start->format('D M j, Y'); ?></p>
    <form method="get" action="upcoming-anniversary-dates.php" class="d-flex flex-wrap gap-2 justify-content-center align-items-center mb-2">
        <label for="start_date">Starting date:</label>
        <input class="form-control w-auto" type="date" id="start_date" name="start_date" value="<?php echo htmlspecialchars( '' !== $start_date ? $start_date : $week_start->format('Y-m-d') ); ?>" required>
        <button type="submit" class="btn btn-primary">Show</button>
    </form>
    <?php if ( '' !== $start_date ) : ?>
        <p><a href="upcoming-anniversary-dates.php">Reset to upcoming week</a></p>
    <?php endif; ?>
    <ul class='cota-anniversary-list'>
        <?php
        $upcoming_anniversaries = cota_get_upcoming_anniversaries( $look_forward, $week_start );
        foreach ($upcoming_anniversaries as $category => $anniversaries) {
            echo "<strong>" . htmlspecialchars($category) . "</strong>";
            echo "<ul class='cota-anniversary-sublist'>";
            if (empty($anniversaries)) {
                echo '<li>No upcoming anniversaries on record.</li>';
            } else {
                foreach ($anniversaries as $anniversary) {
                    echo '<li>' . htmlspecialchars($anniversary) . '</li>';
                }
            }
            echo '</ul>';
        }
        ?>
    </ul>
    </div>
</body>
</html>