<?php
include("../includes/auth.php");
include("../includes/db.php");

if ($_SESSION['user_type'] !== 'Student')
    exit("Unauthorized");

$student_id = $_SESSION['user_id'];

/* ===== GET STUDENT COURSE ONLY ===== */
$stmt = $conn->prepare("
SELECT course_code 
FROM students 
WHERE student_id=?
");
$stmt->bind_param("s",$student_id);
$stmt->execute();
$student = $stmt->get_result()->fetch_assoc();

$course = $student['course_code'];

/* ===== FETCH EVENTS ===== */
$stmt = $conn->prepare("
SELECT *
FROM student_activity_records
WHERE
(
    scope='All Courses'
    OR
    (scope='Specific Course' AND course_code=?)
    OR
    (scope='Individual Student' AND student_id=?)
)
ORDER BY activity_start_date DESC, activity_start_time DESC
");

$stmt->bind_param("ss",$course,$student_id);
$stmt->execute();
$events = $stmt->get_result();
?>

<!DOCTYPE html>
<html>
<head>
<title>My Events</title>

<style>
body{background:#f5f7fa;font-family:Segoe UI,Arial;}
.container{max-width:1100px;margin:25px auto;padding:15px;}
.card{background:#fff;border-radius:10px;padding:18px;border:1px solid #e5e7eb;}

table{width:100%;border-collapse:collapse;}
th,td{padding:10px;border-bottom:1px solid #eee;font-size:14px;text-align:left;}
th{background:#f9fafb;}

.badge{padding:4px 8px;border-radius:4px;font-size:12px;}
.Planned{background:#e0f2fe;color:#0284c7;}
.Scheduled{background:#ede9fe;color:#7c3aed;}
.Completed{background:#dcfce7;color:#16a34a;}
.Cancelled{background:#fee2e2;color:#dc2626;}

.empty{text-align:center;color:#999;padding:20px;}
</style>
</head>

<body>

<div class="container">
<div class="card">

<h2>College Events</h2>

<table>
<tr>
<th>Title</th>
<th>Type</th>
<th>Date</th>
<th>Time</th>
<th>Venue</th>
<th>Status</th>
</tr>

<?php if($events->num_rows==0): ?>
<tr>
<td colspan="6" class="empty">No events available</td>
</tr>
<?php endif; ?>

<?php while($row=$events->fetch_assoc()): 

$time="";
if($row['activity_start_time']){
    $time=date("h:i A",strtotime($row['activity_start_time']));
}
?>

<tr>
<td><?= htmlspecialchars($row['activity_title']) ?></td>
<td><?= $row['activity_type'] ?></td>
<td><?= $row['activity_start_date'] ?></td>
<td><?= $time ?></td>
<td><?= $row['venue'] ?></td>

<td>
<span class="badge <?= $row['status'] ?>">
<?= $row['status'] ?>
</span>
</td>
</tr>

<?php endwhile; ?>

</table>

</div>
</div>

</body>
</html>
