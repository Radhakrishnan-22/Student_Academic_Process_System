<?php
include("../includes/auth.php");
include("../includes/db.php");

$status = ($_GET['action']=="verify") ? "Verified" : "Rejected";
$lock   = ($_GET['action']=="verify") ? "Yes" : "No";

$sql = "UPDATE student_centric_learning
        SET status=?, certificate_status=?, certificate_locked=?,
            faculty_remarks=?, verified_by=?, verified_at=NOW(),
            faculty_action_date=NOW()
        WHERE student_id=? AND activity_title=? AND start_date=?";

$remarks = ($_GET['action']=="verify") ? "Approved" : "Rejected";

$stmt = $conn->prepare($sql);
$stmt->bind_param(
    "ssssssss",
    $status,
    $status,
    $lock,
    $remarks,
    $_SESSION['user_id'],
    $_GET['id'],
    $_GET['title'],
    $_GET['date']
);
$stmt->execute();

header("Location: faculty_verify_activity.php");
