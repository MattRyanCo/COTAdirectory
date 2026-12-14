<?php

require_once __DIR__ . '/bootstrap.php';

global $cota_db, $connect,  $cota_app_settings;

require_once $cota_app_settings->COTA_APP_INCLUDES . 'headers.php';
require_once $cota_app_settings->COTA_APP_INCLUDES . 'helper-functions.php';

// GEt ful URL with query string
$full_url = "http://" . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'];

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["family_id"])) {
    $family_id = intval($_POST["family_id"]);

    // Read the names now: they are gone once the rows are deleted.
    $log_familyname = '';
    $stmt = $connect->prepare("SELECT familyname FROM families WHERE id = ?");
    $stmt->bind_param("i", $family_id);
    $stmt->execute();
    $stmt->bind_result($log_familyname);
    $stmt->fetch();
    $stmt->close();

    $log_member_names = array(); // member id => display name
    $stmt = $connect->prepare("SELECT id, first_name, last_name FROM members WHERE family_id = ?");
    $stmt->bind_param("i", $family_id);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $log_member_names[(int) $row['id']] = cota_activity_log_member_name($row['first_name'], $row['last_name'], $log_familyname);
    }
    $stmt->close();

    if (isset($_POST['delall'])) {
        // Delete family members
        $stmt = $connect->prepare("DELETE FROM members WHERE family_id = ?");
        $stmt->bind_param("i", $family_id);
        $stmt->execute();
        $stmt->close();

        // Delete family record
        $stmt = $connect->prepare("DELETE FROM families WHERE id = ?");
        $stmt->bind_param("i", $family_id);
        $stmt->execute();
        $family_deleted = $stmt->affected_rows > 0;
        $stmt->close();

        if ($family_deleted) {
            cota_activity_log('delete', 'family', $log_familyname);
            foreach ($log_member_names as $log_member_name) {
                cota_activity_log('delete', 'member', $log_member_name);
            }
        }

        // Echo header
        echo cota_page_header();
        // Dump out remainder of import page. 
        echo "<div class='cota-delete-container'>";
        echo "<h2>Family deleted successfully!</h2>";
        echo "</div>";

    }
    if (isset($_POST['delselected']) && !empty($_POST['delete_member'])) {
        // Delete only selected members
        foreach ($_POST['delete_member'] as $member_id) {
            $mid = intval($member_id);
            $stmt = $connect->prepare("DELETE FROM members WHERE id = ? AND family_id = ?");
            $stmt->bind_param("ii", $mid, $family_id);
            $stmt->execute();
            if ($stmt->affected_rows > 0) {
                cota_activity_log('delete', 'member', $log_member_names[$mid] ?? ('member #' . $mid));
            }
            $stmt->close();
        }

        // Echo header
        echo cota_page_header();
        // Dump out remainder of import page. 
        echo "<div class='cota-delete-container'>";
        echo "<h2>Selected member(s) deleted successfully!</h2>";
        echo "</div>";

    } else if (isset($_POST['delselected'])) {
        echo "<h2>No members selected for deletion.</h2>";
    }
}

$cota_db->close_connection();