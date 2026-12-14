<?php
require_once __DIR__ . '/bootstrap.php';
global $cota_db, $connect,  $cota_app_settings;
require_once $cota_app_settings->COTA_APP_INCLUDES . 'headers.php';
require_once $cota_app_settings->COTA_APP_INCLUDES . 'helper-functions.php';

$m_id = -1; // Default for new family member
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["family_id"])) {

    // Pull off family info from form. 
    $family_id = intval($_POST["family_id"]);
    $familyname = trim($_POST["familyname"]);
    $address = trim($_POST["address"]);
    $address2 = trim($_POST["address2"]);
    $address3 = trim($_POST["address3"]);
    $city = trim($_POST["city"]);
    $state = trim($_POST["state"]);
    $zip = trim($_POST["zip"]);
    $homephone = trim($_POST["homephone"]);
    // Anniversary date is NULL if blank. All dates are optional and are set to Null if blank. 

    // Save the family and all members as one transaction, so a database error
    // (e.g. a value too long for its column) never leaves a half-saved family.
    // Name before the change, so a renamed family is logged as "Old -> New".
    $old_familyname = '';
    $stmt = $connect->prepare("SELECT familyname FROM families WHERE id=?");
    $stmt->bind_param("i", $family_id);
    $stmt->execute();
    $stmt->bind_result($old_familyname);
    $stmt->fetch();
    $stmt->close();

    // Activity log lines, written only once the transaction is committed.
    $log_entries = array();

    $connect->begin_transaction();
    try {

    // Update family record
    $stmt = $connect->prepare("UPDATE families SET familyname=?, address=?, address2=?, address3=?, city=?, state=?, zip=?, homephone=? WHERE id=?");
    $stmt->bind_param("ssssssssi", $familyname, $address, $address2, $address3, $city, $state, $zip, $homephone, $family_id);
    $stmt->execute();
    // affected_rows is 0 when nothing actually changed.
    if ($stmt->affected_rows > 0) {
        $logged_name = ($old_familyname !== '' && $old_familyname !== $familyname) ? $old_familyname . ' -> ' . $familyname : $familyname;
        $log_entries[] = array('modify', 'family', $logged_name);
    }
    $stmt->close();

    // Update each member
    //   Pull off any family member info from lower portion of form. 
    if (isset($_POST["members"]["id"])) {
        $member_ids = $_POST["members"]["id"];
        $first_names = $_POST["members"]["first_name"];
        $last_names = $_POST["members"]["last_name"];
        $cell_phones = $_POST["members"]["cell_phone"];
        $emails = $_POST["members"]["email"];

        // Ensure dates are arrays and set empty values to null
        $birthdays = isset($_POST['members']['birthday']) ? $_POST['members']['birthday'] : [];
        $baptisms = isset($_POST['members']['baptism']) ? $_POST['members']['baptism'] : [];
        $anniversaries = isset($_POST['members']['anniversary']) ? $_POST['members']['anniversary'] : [];
    }

    for ($i = 0; $i < count($member_ids); $i++) {
        $m_id = intval($member_ids[$i]);
        // Check for and add new member here. 
        if ( -1 == $m_id && isset($_POST["members"]["first_name"][$i]) && !empty(trim($_POST["members"]["first_name"][$i])) ) {
        // We do have a new member to add. 
            $fname = trim($_POST["members"]["first_name"][$i]);
            $lname = trim($_POST["members"]["last_name"][$i]);
            $cell = cota_validate_phone(trim($_POST["members"]["cell_phone"][$i]));
            $email = trim($_POST["members"]["email"][$i]);
            $bday = isset($_POST['members']['birthday'][$i]) ? trim($_POST['members']['birthday'][$i]) : null;
            $bap = isset($_POST['members']['baptism'][$i]) ? trim($_POST['members']['baptism'][$i]) : null;
            $anniv = isset($anniversaries[$i]) ? trim($anniversaries[$i]) : null;

            // Set empty date strings to null
            $bday = ($bday === '' ? null : $bday);
            $bap = ($bap === '' ? null : $bap);
            $anniv = ($anniv === '' ? null : $anniv);

            // Insert new member.
            $stmt = $connect->prepare("INSERT INTO members (family_id, first_name, last_name, cell_phone, email, birthday, baptism, anniversary ) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("isssssss", $family_id, $fname, $lname, $cell, $email, $bday, $bap, $anniv );
            $stmt->execute();
            $stmt->close();
            $log_entries[] = array('add', 'member', cota_activity_log_member_name($fname, $lname, $familyname));
        } else {
            $fname = trim($first_names[$i]);
            $lname = trim($last_names[$i]);
            $cell = cota_validate_phone(trim($cell_phones[$i]));
            $email = trim($emails[$i]);
            $bday = isset($birthdays[$i]) ? trim($birthdays[$i]) : null;
            $bap = isset($baptisms[$i]) ? trim($baptisms[$i]) : null;
            $anniv = isset($anniversaries[$i]) ? trim($anniversaries[$i]) : null;

            // Set empty date strings to null
            $bday = ($bday === '' ? null : $bday);
            $bap = ($bap === '' ? null : $bap);
            $anniv = ($anniv === '' ? null : $anniv);

            $stmt = $connect->prepare("UPDATE members SET first_name=?, last_name=?, cell_phone=?, email=?, birthday=?, baptism=?, anniversary=? WHERE id=? AND family_id=?");
            $stmt->bind_param("sssssssii", $fname, $lname, $cell, $email, $bday, $bap, $anniv, $m_id, $family_id);
            $stmt->execute();
            if ($stmt->affected_rows > 0) {
                $log_entries[] = array('modify', 'member', cota_activity_log_member_name($fname, $lname, $familyname));
            }
            $stmt->close();
        }
    }

    $connect->commit();
    foreach ($log_entries as $entry) {
        cota_activity_log($entry[0], $entry[1], $entry[2]);
    }
    } catch ( mysqli_sql_exception $e ) {
        $connect->rollback();
        cota_log_error( 'Family update failed (family_id ' . $family_id . '): ' . $e->getMessage() );
        echo cota_page_header();
        echo "<div class='cota-update-container'>";
        echo '<h2>Family not updated</h2>';
        echo '<p class="error-message">No changes were saved. The database reported: ' . htmlspecialchars( $e->getMessage() ) . '</p>';
        echo '<p>Use your browser&#039;s Back button to correct the entry and submit again.</p>';
        echo '</div>';
        $cota_db->close_connection();
        exit;
    }

    // Echo header
    echo cota_page_header();
    // Dump out remainder of import page. 
    echo "<div class='cota-update-container'>";
    echo "<h2>" . $familyname . " family updated!</h2>";
    echo "<br><br>";
    echo '<div class="two-button-grid">';
    // Link back to this family, including address fields to disambiguate duplicate family names.
    $family_query = http_build_query( array_filter( array( 'familyname' => $familyname, 'address' => $address, 'address2' => $address2 ) ), '', '&', PHP_QUERY_RFC3986 );
    echo '<div><button class="cota-edit-family" type="button"><a href="edit-family.php?' . htmlspecialchars( $family_query, ENT_QUOTES ) . '">Edit this family again</a></button></div>';
    echo '<div><button class="cota-search-family" type="button"><a href="search-edit.php">Edit Another Family</a></button></div>';
    echo '</div>';

    echo "</div>";


} else {
    echo "<h2>Error: Invalid request.</h2>";
    echo "<p>Please try again or return to the <a href='index.php'>main menu</a>.</p>";
    echo "<button class='main-menu-return' type='button' ><a href='index.php'>Return to Main Menu</a></button>";
}

$cota_db->close_connection();
