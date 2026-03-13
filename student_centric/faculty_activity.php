<?php
include("../includes/auth.php");
include("../includes/db.php");

if ($_SESSION['user_type'] !== 'Faculty') exit("Unauthorized");

$faculty_id = $_SESSION['user_id'];
$msg = "";

/* ---------- VERIFY / REJECT ---------- */
if (isset($_GET['action'], $_GET['id'], $_GET['title'], $_GET['date'])) {

    $status = ($_GET['action']=="verify") ? "Verified" : "Rejected";

    $sql = "UPDATE student_centric_learning
            SET status=?, certificate_status=?, verified_by=?, verified_at=NOW()
            WHERE student_id=? AND activity_title=? AND start_date=?";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param(
        "ssssss",
        $status,
        $status,
        $faculty_id,
        $_GET['id'],
        $_GET['title'],
        $_GET['date']
    );

    if ($stmt->execute()) {
        $msg = "Activity $status successfully.";
    }
}

/* ---------- FETCH DATA ---------- */
$res = $conn->query("SELECT * FROM student_centric_learning
                     WHERE faculty_id='$faculty_id'
                     ORDER BY created_at DESC");
?>

<!DOCTYPE html>
<html>
<head>
<title>Faculty Panel</title>

<style>
body{font-family:Arial;background:#F5F7FF;padding:20px}
.card{background:white;padding:20px;border-radius:10px;box-shadow:0 4px 10px rgba(0,0,0,.05)}
h2{color:#4F46E5}
table{width:100%;border-collapse:collapse;margin-top:10px}
th{background:#4F46E5;color:white;padding:8px}
td{padding:8px;border-bottom:1px solid #eee;text-align:center}
.badge{padding:4px 8px;border-radius:5px;color:white;font-size:12px}
.req{background:#F59E0B}
.verified{background:#16A34A}
.rejected{background:#DC2626}
a.btn{padding:5px 8px;border-radius:4px;text-decoration:none;color:white;font-size:13px}
.verify{background:#16A34A}
.reject{background:#DC2626}
.download{background:#4F46E5}
.msg{color:#16A34A;font-weight:bold;margin-bottom:10px}
</style>
</head>

<body>

<div class="card">
<h2>Faculty Panel - Student Activities</h2>

<?php if($msg) echo "<p class='msg'>$msg</p>"; ?>

<table>
<tr>
<th>Student</th>
<th>Title</th>
<th>Type</th>
<th>Organizer</th>
<th>Learning Source</th>
<th>Dates</th>
<th>Status</th>
<th>Certificate</th>
<th>Action</th>
</tr>

<?php while($row=$res->fetch_assoc()){ 

$statusClass="req";
if($row['status']=="Verified") $statusClass="verified";
if($row['status']=="Rejected") $statusClass="rejected";

?>

<tr>
<td><?= $row['student_id'] ?></td>
<td><?= $row['activity_title'] ?></td>
<td><?= $row['activity_type'] ?></td>
<td><?= htmlspecialchars($row['organizer']) ?></td>

<td>
<?php
$source = trim($row['learning_source']);

if (!empty($source)) {

    // If not starting with http, auto add https
    if (!preg_match("~^(?:f|ht)tps?://~i", $source)) {
        $source = "https://" . $source;
    }

    ?>
    <a href="<?= htmlspecialchars($source) ?>" target="_blank">
        <?= htmlspecialchars($row['learning_source']) ?>
    </a>
    <?php

} else {
    echo "-";
}
?>
</td>

<td><?= $row['start_date'] ?> → <?= $row['end_date'] ?></td>


<td><span class="badge <?= $statusClass ?>"><?= $row['status'] ?></span></td>
<td>
<?php 
if (!empty($row['certificate_file'])) {

    $file = $row['certificate_file'];

    // Correct path for your folder
    $path = "uploads/certificates/" . $file;

    if (file_exists($path)) {
        ?>
        <a class="btn download"
           href="<?= htmlspecialchars($path) ?>"
           target="_blank">
           View
        </a>
        <?php
    } else {
        echo "File Missing";
    }

} else {
    echo "No File";
}
?>
</td>

<td>
<?php if($row['status']=="Requested"){ ?>
<a class="btn verify"
href="?action=verify&id=<?= $row['student_id'] ?>&title=<?= urlencode($row['activity_title']) ?>&date=<?= $row['start_date'] ?>">
Verify</a>

<a class="btn reject"
href="?action=reject&id=<?= $row['student_id'] ?>&title=<?= urlencode($row['activity_title']) ?>&date=<?= $row['start_date'] ?>">
Reject</a>
<?php } else { echo "-"; } ?>
</td>

</tr>
<?php } ?>

</table>
</div>

</body>
</html>
