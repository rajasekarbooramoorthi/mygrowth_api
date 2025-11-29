<?php
header("Content-Type: application/json");

// Allow POST only
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(["status" => false, "message" => "POST only"]);
    exit;
}

// Database connection
$host = "localhost";
$user = "rajasekar";
$pass = 'RajDroid@#24811';
$db   = "my_growth";

$conn = mysqli_connect($host, $user, $pass, $db);
if (!$conn) {
    echo json_encode(["status" => false, "message" => "DB connection failed"]);
    exit;
}

$action = $_POST['action'] ?? '';

/* ============================================================
   1. INSERT DAILY TASK
   ============================================================ */
if ($action === "insert_daily_task") {

    $dt_id   = $_POST['dt_id'] ?? "";
    $dt_name = $_POST['dt_name'] ?? "";
    $dt_status = $_POST['dt_status'] ?? "";
    $dt_due = $_POST['dt_due_date'] ?? "";

    $sql = "INSERT INTO Daily_Task(dt_id, dt_name, dt_status, dt_date_created, dt_due_date)
            VALUES(?, ?, ?, CURDATE(), ?)";

    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "isis", $dt_id, $dt_name, $dt_status, $dt_due);

    echo json_encode(["status" => mysqli_stmt_execute($stmt)]);
    exit;
}

/* ============================================================
   2. SELECT DAILY TASK (GROUPED RESPONSE) - OPTIMIZED
   ============================================================ */
if ($action === "get_daily_task") {

    // Date references
    $today      = date("Y-m-d");
    $tomorrow   = date("Y-m-d", strtotime("+1 day"));

    $weekStart  = date("Y-m-d", strtotime("monday this week"));
    $weekEnd    = date("Y-m-d", strtotime("sunday this week"));

    $nextWeekStart  = date("Y-m-d", strtotime("monday next week"));
    $nextWeekEnd    = date("Y-m-d", strtotime("sunday next week"));

    $monthStart     = date("Y-m-01");
    $monthEnd       = date("Y-m-t");

    $nextMonthStart = date("Y-m-d", strtotime("first day of next month"));
    $nextMonthEnd   = date("Y-m-d", strtotime("last day of next month"));

    // All group keys
    $categories = [
        "overDue", "today", "tomorrow",
        "this_week", "next_week",
        "this_month", "next_month",
        "future"
    ];

    // Pre-create empty category groups
    $groups = [];
    foreach ($categories as $cat) {
        $groups[$cat] = [
            "taskName" => $cat,
            "list"     => []
        ];
    }

    // Helper function to determine category
    function getCategory($due, $today, $tomorrow,
                         $weekStart, $weekEnd,
                         $nextWeekStart, $nextWeekEnd,
                         $monthStart, $monthEnd,
                         $nextMonthStart, $nextMonthEnd) {

        if ($due < $today) return "overDue";
        if ($due == $today) return "today";
        if ($due == $tomorrow) return "tomorrow";
        if ($due >= $weekStart && $due <= $weekEnd) return "this_week";
        if ($due >= $nextWeekStart && $due <= $nextWeekEnd) return "next_week";
        if ($due >= $monthStart && $due <= $monthEnd) return "this_month";
        if ($due >= $nextMonthStart && $due <= $nextMonthEnd) return "next_month";
        return "future";
    }

    // Fetch tasks
    $q = mysqli_query($conn, "SELECT * FROM Daily_Task ORDER BY dt_due_date ASC");

    while ($row = mysqli_fetch_assoc($q)) {
        $due = $row["dt_due_date"];

        $category = getCategory(
            $due, $today, $tomorrow,
            $weekStart, $weekEnd,
            $nextWeekStart, $nextWeekEnd,
            $monthStart, $monthEnd,
            $nextMonthStart, $nextMonthEnd
        );

        // Add into category
        $groups[$category]["list"][] = $row;
    }

    // Output as array (needed for frontend)
    echo json_encode([
        "status" => true,
        "data"   => array_values($groups)
    ]);
    exit;
}


/* ============================================================
   3. INSERT MASTER INTERVIEW
   ============================================================ */
if ($action === "insert_master_interview") {

    $name = $_POST['ami_name'] ?? "";
    $status = $_POST['ami_status'] ?? "";
    $due = $_POST['ami_due_date'] ?? "";

    $sql = "INSERT INTO Android_Master_interview(ami_name, ami_status, ami_date_created, ami_due_date)
            VALUES(?, ?, CURDATE(), ?)";

    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "sis", $name, $status, $due);

    echo json_encode(["status" => mysqli_stmt_execute($stmt)]);
    exit;
}


/* ============================================================
   4. SELECT MASTER INTERVIEW
   ============================================================ */
if ($action === "get_master_interview") {

    $data = [];
    $q = mysqli_query($conn, "SELECT * FROM Android_Master_interview ORDER BY ami_sno DESC");

    while ($row = mysqli_fetch_assoc($q)) {
        $data[] = $row;
    }

    echo json_encode([
        "status" => count($data) > 0,
        "data"   => $data
    ]);
    exit;
}


/* ============================================================
   4. SELECT MASTER PASSWORD
   ============================================================ */
if ($action === "get_master_password") {

    $data = [];
    $q = mysqli_query($conn, "select psw_sno,psw_name,psw_password,psw_date_updated from psw_manager");

    while ($row = mysqli_fetch_assoc($q)) {
        $data[] = $row;
    }

    echo json_encode([
        "status" => count($data) > 0,
        "data"   => $data
    ]);
    exit;
}




/* ============================================================
   4. SELECT MASTER BANK DETAILS
   ============================================================ */
if ($action === "get_master_Bank") {

    $data = [];
    $q = mysqli_query($conn, "select b_sno,b_name,b_cust_id,b_acc_number,b_card_num,b_cpin,b_psw,b_profile_password,b_updated from Bnk_details");

    while ($row = mysqli_fetch_assoc($q)) {
        $data[] = $row;
    }

    echo json_encode([
        "status" => count($data) > 0,
        "data"   => $data
    ]);
    exit;
}

/* ============================================================
   5. INSERT INTERVIEW PREPRATION
   ============================================================ */
if ($action === "insert_interview_prep") {

    $id   = $_POST['aip_id'] ?? "";
    $name = $_POST['aip_name'] ?? "";
    $link = $_POST['aip_link'] ?? "";
    $status = $_POST['aip_status'] ?? "";

    $sql = "INSERT INTO Android_Interview_Prepration(aip_id, aip_name, aip_link, aip_status, aip_date_created)
            VALUES(?, ?, ?, ?, CURDATE())";

    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "issi", $id, $name, $link, $status);

    echo json_encode(["status" => mysqli_stmt_execute($stmt)]);
    exit;
}


/* ============================================================
   6. SELECT INTERVIEW PREPRATION
   ============================================================ */
if ($action === "get_interview_prep") {

    $data = [];
    $q = mysqli_query($conn, "SELECT * FROM Android_Interview_Prepration ORDER BY aip_sno DESC");

    while ($row = mysqli_fetch_assoc($q)) $data[] = $row;

    echo json_encode([
        "status" => count($data) > 0,
        "data"   => $data
    ]);
    exit;
}


/* ============================================================
   7. INSERT PREPRATION LINK
   ============================================================ */
if ($action === "insert_prep_link") {

    $id   = $_POST['apl_id'] ?? "";
    $link = $_POST['apl_link'] ?? "";
    $status = $_POST['apl_status'] ?? "";

    $sql = "INSERT INTO Android_Prepration_Link(apl_id, apl_link, apl_status, apl_date_created)
            VALUES(?, ?, ?, CURDATE())";

    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "isi", $id, $link, $status);

    echo json_encode(["status" => mysqli_stmt_execute($stmt)]);
    exit;
}


if ($action === "get_prep_link") {

    $data = [];

    $q = mysqli_query($conn, "
        SELECT 
            aip.aip_sno,
            aip.aip_name,
            GROUP_CONCAT(apl.apl_link SEPARATOR ', ') AS links
        FROM Android_Interview_Prepration aip
        LEFT JOIN Android_Prepration_Link apl 
            ON apl.apl_id = aip.aip_sno
        GROUP BY aip.aip_sno, aip.aip_name
        ORDER BY aip.aip_sno DESC
    ");

    while ($row = mysqli_fetch_assoc($q)) {
        $data[] = [
            "concept_id"   => $row["aip_sno"],
            "concept_name" => $row["aip_name"],
            "links"        => $row["links"] !== null ? explode(", ", $row["links"]) : []   // array format
        ];
    }

    echo json_encode([
        "status" => count($data) > 0,
        "data"   => $data
    ], JSON_UNESCAPED_SLASHES);
    exit;
}


/* ============================================================
   9. INSERT PASSWORD MANAGER
   ============================================================ */
if ($action === "insert_psw") {

    $name = $_POST['psw_name'] ?? "";
    $pass = $_POST['psw_password'] ?? "";

    $sql = "INSERT INTO psw_manager(psw_name, psw_password, psw_date_created)
            VALUES(?, ?, CURDATE())";

    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "ss", $name, $pass);

    echo json_encode(["status" => mysqli_stmt_execute($stmt)]);
    exit;
}


/* ============================================================
   10. SELECT PASSWORD MANAGER
   ============================================================ */
if ($action === "get_psw") {

    $data = [];
    $q = mysqli_query($conn, "SELECT * FROM psw_manager ORDER BY psw_sno DESC");

    while ($row = mysqli_fetch_assoc($q)) $data[] = $row;

    echo json_encode([
        "status" => count($data) > 0,
        "data"   => $data
    ]);
    exit;
}


/* ============================================================
   INVALID ACTION
   ============================================================ */
echo json_encode(["status" => false, "message" => "Invalid action"]);
exit;
?>
