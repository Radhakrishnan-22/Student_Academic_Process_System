<?php
session_start();
include("../includes/db.php");

if(!isset($_SESSION['user_type']) || $_SESSION['user_type']!='Faculty'){
    header("Location:../login.php");
    exit;
}

$faculty_id = $_SESSION['user_id'];
date_default_timezone_set('Asia/Kolkata');

/* ================= AUTO REJECT AFTER LAST DATE ================= */
mysqli_query($conn,"
UPDATE student_curricular_activities
SET status='Rejected',
    faculty_remarks='Registration last date expired',
    faculty_action_date=NOW()
WHERE is_event_template=0
AND status='Pending'
AND registration_last_date < CURDATE()
");

/* ================= APPROVE / REJECT ================= */
if(isset($_POST['action'])){

    $student_id  = $_POST['student_id'];
    $event_name  = mysqli_real_escape_string($conn,$_POST['event_name']);
    $event_date  = $_POST['event_date'];
    $action      = $_POST['action'];  // Approved / Rejected
    $remarks     = mysqli_real_escape_string($conn,$_POST['remarks']);

    mysqli_query($conn,"
    UPDATE student_curricular_activities
    SET status='$action',
        faculty_remarks='$remarks',
        faculty_action_date=NOW()
    WHERE student_id='$student_id'
    AND event_name='$event_name'
    AND event_date='$event_date'
    AND faculty_id='$faculty_id'
    ");
}
?>

<!DOCTYPE html>
<html>
<head>
<title>Faculty Curricular Requests</title>

<style>
body{font-family:Segoe UI;background:#f4f6fb;margin:20px;}
.card{background:#fff;padding:18px;border-radius:6px;margin-bottom:20px;box-shadow:0 2px 5px rgba(0,0,0,0.05);}
table{width:100%;border-collapse:collapse;}
th{background:#3b6ea8;color:#fff;padding:10px;}
td{padding:10px;border-bottom:1px solid #ddd;}
button{padding:6px 12px;border:none;border-radius:4px;color:#fff;cursor:pointer}
.approve{background:#5cb85c;}
.reject{background:#d9534f;}
textarea{width:100%;padding:6px}
.badge{padding:4px 8px;border-radius:4px;color:#fff;font-size:12px}
.pending{background:#f0ad4e;}
.approved{background:#5cb85c;}
.rejected{background:#d9534f;}
.completed{background:#0275d8;}
</style>
</head>

<body>

<div class="card">
<h2>Student Curricular Requests</h2>

<table>
<tr>
<th>Student</th>
<th>Event</th>
<th>Category</th>
<th>Level</th>
<th>Date</th>
<th>Status</th>
<th>Remarks</th>
<th>Certificate</th>
<th>Action</th>
</tr>

<?php
$q=mysqli_query($conn,"
SELECT a.*, s.student_name
FROM student_curricular_activities a
JOIN students s ON s.student_id=a.student_id
WHERE a.faculty_id='$faculty_id'
AND a.is_event_template=0
ORDER BY a.requested_at DESC
");

while($r=mysqli_fetch_assoc($q)){

$statusClass=strtolower($r['status']);

/* Format Level */
$levelDisplay=$r['event_level'];
if($r['event_level']=="Intra-College"){
    $levelDisplay.=" - College";
}else if(!empty($r['activity_type'])){
    $levelDisplay.=" - ".$r['activity_type'];
}
?>

<tr>

<td><?= htmlspecialchars($r['student_name']) ?></td>

<td><?= htmlspecialchars($r['event_name']) ?></td>

<td><?= htmlspecialchars($r['activity_category']) ?></td>

<td><?= htmlspecialchars($levelDisplay) ?></td>

<td><?= date("d-m-Y",strtotime($r['event_date'])) ?></td>

<td>
<span class="badge <?= $statusClass ?>">
<?= $r['status'] ?>
</span>
</td>

<td>
<?= !empty($r['faculty_remarks']) 
    ? htmlspecialchars($r['faculty_remarks']) 
    : "-" ?>
</td>

<td>
<?php if(!empty($r['certificate_file'])){ ?>
    <a href="../certificates/<?= htmlspecialchars($r['certificate_file']) ?>" target="_blank">
        View
    </a>
<?php } else { echo "-"; } ?>
</td>


<td>

<?php if($r['status']=='Pending'){ ?>

<form method="post" style="margin:0">

<input type="hidden" name="student_id" value="<?= $r['student_id'] ?>">
<input type="hidden" name="event_name" value="<?= htmlspecialchars($r['event_name']) ?>">
<input type="hidden" name="event_date" value="<?= $r['event_date'] ?>">

<textarea name="remarks" placeholder="Enter remarks..." required></textarea>

<br><br>

<button class="approve" name="action" value="Approved">Approve</button>
<button class="reject" name="action" value="Rejected">Reject</button>

</form>

<?php } else { echo "-"; } ?>

</td>

</tr>

<?php } ?>

</table>
</div>

</body>
</html>
