<?php
session_start();
include("../includes/db.php");

if(!isset($_SESSION['user_type']) || $_SESSION['user_type']!='Student'){
    header("Location:../login.php");
    exit;
}

$student_id = $_SESSION['user_id'];
date_default_timezone_set('Asia/Kolkata');

/* ================= GET STUDENT COURSE ================= */
$stu = mysqli_fetch_assoc(mysqli_query($conn,"
SELECT course_code FROM students WHERE student_id='$student_id'
"));
$course = $stu['course_code'] ?? '';

/* ================= APPLY EVENT ================= */
if(isset($_POST['apply'])){

    $event_name = mysqli_real_escape_string($conn,$_POST['event_name']);
    $event_date = $_POST['event_date'];
    $faculty_id = $_POST['faculty_id'];

    /* Prevent duplicate apply */
    $chk = mysqli_query($conn,"
    SELECT 1 FROM student_curricular_activities
    WHERE student_id='$student_id'
    AND event_name='$event_name'
    AND event_date='$event_date'
    AND is_event_template=0
    ");

    if(mysqli_num_rows($chk)==0){

        mysqli_query($conn,"
        INSERT INTO student_curricular_activities
        (student_id,faculty_id,activity_category,event_level,activity_type,
         event_name,event_date,place,registration_last_date,
         status,is_event_template)
        SELECT '$student_id','$faculty_id',
               activity_category,event_level,activity_type,
               event_name,event_date,place,registration_last_date,
               'Pending',0
        FROM student_curricular_activities
        WHERE event_name='$event_name'
        AND event_date='$event_date'
        AND is_event_template=1
        ");
    }
}

/* ================= UPLOAD CERTIFICATE ================= */
if(isset($_POST['upload_certificate'])){

    $event_name = mysqli_real_escape_string($conn,$_POST['event_name']);
    $event_date = $_POST['event_date'];

    if(!is_dir("../certificates"))
        mkdir("../certificates",0777,true);

    $cert = "";

    if(!empty($_FILES['certificate']['name'])){
        $cert = time()."_".basename($_FILES['certificate']['name']);
        move_uploaded_file(
            $_FILES['certificate']['tmp_name'],
            "../certificates/".$cert
        );
    }

    mysqli_query($conn,"
    UPDATE student_curricular_activities
    SET certificate_file='$cert',
        status='Completed',
        certificate_uploaded_at=NOW()
    WHERE student_id='$student_id'
    AND event_name='$event_name'
    AND event_date='$event_date'
    ");
}
?>

<!DOCTYPE html>
<html>
<head>
<title>Student Curricular Events</title>

<style>
body{font-family:Segoe UI;background:#f4f6fb;margin:20px;}
.card{background:#fff;padding:18px;border-radius:6px;margin-bottom:20px;box-shadow:0 2px 5px rgba(0,0,0,0.05);}
table{width:100%;border-collapse:collapse;}
th{background:#3b6ea8;color:#fff;padding:10px;}
td{padding:10px;border-bottom:1px solid #ddd;}
button{padding:6px 12px;border:none;border-radius:4px;background:#3b6ea8;color:#fff;cursor:pointer}
.badge{padding:4px 8px;border-radius:4px;color:#fff;font-size:12px}
.pending{background:#f0ad4e;}
.approved{background:#5cb85c;}
.rejected{background:#d9534f;}
.completed{background:#0275d8;}
</style>
</head>

<body>

<!-- ================= AVAILABLE EVENTS ================= -->
<div class="card">
<h2>Available Events</h2>

<table>
<tr>
<th>Event</th>
<th>Date</th>
<th>Poster</th>
<th>Select Faculty</th>
<th>Apply</th>
</tr>

<?php
$events = mysqli_query($conn,"
SELECT * FROM student_curricular_activities
WHERE is_event_template=1
AND registration_last_date>=CURDATE()
ORDER BY event_date
");

while($e=mysqli_fetch_assoc($events)){
?>
<tr>

<td><?= htmlspecialchars($e['event_name']) ?></td>

<td><?= date("d-m-Y",strtotime($e['event_date'])) ?></td>

<!-- POSTER COLUMN -->
<td>
<?php if(!empty($e['poster_file'])){ ?>
    <a href="../uploads/posters/<?= htmlspecialchars($e['poster_file']) ?>" target="_blank">
        View
    </a>
<?php } else { echo "-"; } ?>
</td>

<td>
<form method="post">

<select name="faculty_id" required>
<option value="">Select Faculty</option>

<?php
$f=mysqli_query($conn,"
SELECT faculty_id,first_name,last_name
FROM faculty
WHERE course_code='$course'
");

while($fac=mysqli_fetch_assoc($f)){
?>
<option value="<?= $fac['faculty_id'] ?>">
<?= htmlspecialchars($fac['first_name']." ".$fac['last_name']) ?>
</option>
<?php } ?>
</select>
</td>

<td>
<input type="hidden" name="event_name" value="<?= htmlspecialchars($e['event_name']) ?>">
<input type="hidden" name="event_date" value="<?= $e['event_date'] ?>">
<button type="submit" name="apply">Apply</button>
</form>
</td>

</tr>
<?php } ?>

</table>
</div>

<!-- ================= MY STATUS ================= -->
<div class="card">
<h2>My Curricular Activity Status</h2>

<table>
<tr>
<th>Event Name</th>
<th>Category</th>
<th>Level</th>
<th>Event Date</th>
<th>Status</th>
<th>Faculty Remarks</th>
<th>Certificate</th>
<th>Action</th>
</tr>

<?php
$q=mysqli_query($conn,"
SELECT * FROM student_curricular_activities
WHERE student_id='$student_id'
AND is_event_template=0
ORDER BY requested_at DESC
");

$today=date("Y-m-d");

while($r=mysqli_fetch_assoc($q)){

$statusClass=strtolower($r['status']);

/* Format level */
$levelDisplay = $r['event_level'];
if($r['event_level']=="Intra-College"){
    $levelDisplay .= " - College";
}else if(!empty($r['activity_type'])){
    $levelDisplay .= " - ".$r['activity_type'];
}
?>
<tr>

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
<a href="../certificates/<?= htmlspecialchars($r['certificate_file']) ?>" target="_blank">View</a>
<?php } else echo "-"; ?>
</td>

<td>

<?php
/* Upload button unlocked ONLY after Approved + Event Date reached */
if($r['status']=='Approved' && $today >= $r['event_date']){
?>
<form method="post" enctype="multipart/form-data" style="margin:0">
<input type="hidden" name="event_name" value="<?= htmlspecialchars($r['event_name']) ?>">
<input type="hidden" name="event_date" value="<?= $r['event_date'] ?>">
<input type="file" name="certificate" required style="margin-bottom:5px;">
<br>
<button name="upload_certificate">Upload</button>
</form>

<?php
}elseif($r['status']=='Pending'){
    echo "<span style='color:#f0ad4e;'>Waiting</span>";
}
elseif($r['status']=='Rejected'){
    echo "<span style='color:#d9534f;'>Rejected</span>";
}
elseif($r['status']=='Completed'){
    echo "<span style='color:#0275d8;'>Completed</span>";
}
else{
    echo "-";
}
?>

</td>

</tr>
<?php } ?>
</table>
</div>


</body>
</html>
