<?php
include("../includes/auth.php");
include("../includes/db.php");

if ($_SESSION['user_type'] !== 'Admin') {
    header("Location: ../login.php");
    exit;
}

$message="";
$students_data=[];
$required_hours=0;
$total_conducted=0;
$can_generate=false;


/* ================= PROMOTE ================= */

if(isset($_POST['promote'])){

$sid=$_POST['student_id'];
$course_code=$_POST['course_code'];
$academic_year=$_POST['academic_year'];
$semester=$_POST['semester_number'];

$stu=mysqli_fetch_assoc(mysqli_query($conn,"
SELECT current_semester,current_year
FROM students
WHERE student_id='$sid'
"));

$current_sem=$stu['current_semester'];
$year=$stu['current_year'];

if($current_sem==6){

$message="🎓 Student Completed Course";

}else{

$next_sem=$current_sem+1;

if($next_sem==3 || $next_sem==5){
$year++;
}

mysqli_query($conn,"
UPDATE students
SET current_semester='$next_sem',
current_year='$year'
WHERE student_id='$sid'
");

mysqli_query($conn,"
INSERT INTO student_academic_status
(student_id,academic_year,semester_number,approval_status)
VALUES
('$sid','$academic_year','$semester','Approved')
ON DUPLICATE KEY UPDATE
approval_status='Approved'
");
}

header("Location: admin_readmission_approval.php?view=1&course_code=$course_code&academic_year=$academic_year&semester_number=$semester");
exit;

}


/* ================= CONTINUATION ================= */

if(isset($_POST['continuation'])){

$sid=$_POST['student_id'];
$course_code=$_POST['course_code'];
$academic_year=$_POST['academic_year'];
$semester=$_POST['semester_number'];

$stu=mysqli_fetch_assoc(mysqli_query($conn,"
SELECT continuation_count,current_semester,current_year
FROM students
WHERE student_id='$sid'
"));

if($stu['continuation_count']>=1){

$message="❌ Continuation Already Used";

}else{

$next_sem=$stu['current_semester']+1;
$year=$stu['current_year'];

if($next_sem==3 || $next_sem==5){
$year++;
}

mysqli_query($conn,"
UPDATE students
SET
current_semester='$next_sem',
current_year='$year',
continuation_count=continuation_count+1
WHERE student_id='$sid'
");

mysqli_query($conn,"
INSERT INTO student_academic_status
(student_id,academic_year,semester_number,continuation_used,approval_status)
VALUES
('$sid','$academic_year','$semester',1,'Approved')
ON DUPLICATE KEY UPDATE
continuation_used=1,
approval_status='Approved'
");
}

header("Location: admin_readmission_approval.php?view=1&course_code=$course_code&academic_year=$academic_year&semester_number=$semester");
exit;

}


/* ================= VIEW STUDENTS ================= */

if(isset($_GET['view'])){

$course_code=$_GET['course_code'];
$academic_year=$_GET['academic_year'];
$semester=$_GET['semester_number'];


/* ===== REQUIRED HOURS ===== */

$req=mysqli_fetch_assoc(mysqli_query($conn,"
SELECT required_hours
FROM semester_required_hours
WHERE course_code='$course_code'
AND academic_year='$academic_year'
AND semester_number='$semester'
"));

$required_hours=$req['required_hours'] ?? 0;


/* ===== TOTAL CONDUCTED HOURS ===== */

$conduct=mysqli_fetch_assoc(mysqli_query($conn,"
SELECT COUNT(DISTINCT class_date,period_number) total
FROM attendance
WHERE course_code='$course_code'
AND academic_year='$academic_year'
AND semester_number='$semester'
"));

$total_conducted=$conduct['total'] ?? 0;

if($total_conducted >= $required_hours){
$can_generate=true;
}


/* ===== GET STUDENTS ===== */

$students=mysqli_query($conn,"
SELECT s.student_id,
s.student_name,
s.continuation_count,
s.current_semester,
sas.approval_status
FROM students s
JOIN student_batches sb ON sb.student_id=s.student_id
LEFT JOIN student_academic_status sas
ON sas.student_id=s.student_id
AND sas.academic_year='$academic_year'
AND sas.semester_number='$semester'
WHERE sb.course_code='$course_code'
AND sb.academic_year='$academic_year'
AND sb.semester_number='$semester'
ORDER BY s.student_id
");

while($stu=mysqli_fetch_assoc($students)){

$sid=$stu['student_id'];

$att=mysqli_fetch_assoc(mysqli_query($conn,"
SELECT
COUNT(*) total,
SUM(CASE WHEN attendance_status='Present'
OR attendance_status='On-Duty'
THEN 1 ELSE 0 END) present
FROM attendance
WHERE student_id='$sid'
AND academic_year='$academic_year'
AND semester_number='$semester'
"));

$total=$att['total'] ?? 0;
$present=$att['present'] ?? 0;

$percent=$total>0?round(($present/$total)*100,2):0;

$status="";
$decision="";

if($percent >= 74.45){
$status="Eligible";
$decision="Promoted";
}
elseif($percent >= 64.45){
$status="Medical Ground";
$decision="Promoted (Medical)";
}
elseif($percent >= 49.45){
$status="Continuation";
$decision="Continuation (One Time)";
}
else{
$status="Low Attendance";
$decision="Detained";
}

$students_data[]=[
"id"=>$sid,
"name"=>$stu['student_name'],
"present"=>$present,
"total"=>$total,
"percent"=>$percent,
"status"=>$status,
"decision"=>$decision,
"continuation"=>$stu['continuation_count'],
"approved"=>$stu['approval_status']
];

}

}

?>

<!DOCTYPE html>
<html>
<head>

<title>Admin Readmission Approval</title>

<style>

body{
font-family:Arial;
background:#f4f6f8;
padding:20px;
}

.box{
background:#fff;
padding:25px;
border-radius:8px;
max-width:1000px;
margin:auto;
}

table{
width:100%;
border-collapse:collapse;
margin-top:20px;
}

th,td{
border:1px solid #ccc;
padding:8px;
text-align:center;
}

th{
background:#198754;
color:#fff;
}

button{
background:#198754;
color:#fff;
padding:6px 12px;
border:none;
border-radius:4px;
cursor:pointer;
}

button:disabled{
background:#aaa;
cursor:not-allowed;
}

</style>

</head>

<body>

<div class="box">

<h3>Student Promotion & Readmission Approval</h3>

<form method="get">

Course
<select name="course_code" required>

<option value="">Select</option>

<?php
$c=mysqli_query($conn,"SELECT course_code,course_name FROM courses");
while($r=mysqli_fetch_assoc($c)){
echo "<option value='{$r['course_code']}'>{$r['course_name']}</option>";
}
?>

</select>

Academic Year
<select name="academic_year" required>

<?php
$y=mysqli_query($conn,"SELECT DISTINCT academic_year FROM academic_periods");
while($r=mysqli_fetch_assoc($y)){
echo "<option value='{$r['academic_year']}'>{$r['academic_year']}</option>";
}
?>

</select>

Semester
<select name="semester_number">

<?php
for($i=1;$i<=6;$i++){
echo "<option value='$i'>Semester $i</option>";
}
?>

</select>

<button type="submit" name="view">View Students</button>

</form>


<?php if(!empty($students_data)){ ?>

<table>

<tr>
<th>ID</th>
<th>Name</th>
<th>Present</th>
<th>Total</th>
<th>%</th>
<th>Status</th>
<th>Decision</th>
<th>Action</th>
</tr>

<?php foreach($students_data as $s){ ?>

<tr>

<td><?= $s['id'] ?></td>
<td><?= $s['name'] ?></td>
<td><?= $s['present'] ?></td>
<td><?= $s['total'] ?></td>
<td><?= $s['percent'] ?>%</td>
<td><?= $s['status'] ?></td>
<td><?= $s['decision'] ?></td>

<td>

<?php if(!$can_generate){ ?>

<button disabled>Hours Not Completed</button>

<?php } elseif($s['approved']=="Approved"){ ?>

Already Promoted

<?php } else { ?>

<?php if($s['percent']>=74.45){ ?>

<form method="post">
<input type="hidden" name="student_id" value="<?= $s['id'] ?>">
<input type="hidden" name="course_code" value="<?= $_GET['course_code'] ?>">
<input type="hidden" name="academic_year" value="<?= $_GET['academic_year'] ?>">
<input type="hidden" name="semester_number" value="<?= $_GET['semester_number'] ?>">
<button name="promote">Promote</button>
</form>

<?php } elseif($s['percent']>=64.45){ ?>

<form method="post">
<input type="hidden" name="student_id" value="<?= $s['id'] ?>">
<input type="hidden" name="course_code" value="<?= $_GET['course_code'] ?>">
<input type="hidden" name="academic_year" value="<?= $_GET['academic_year'] ?>">
<input type="hidden" name="semester_number" value="<?= $_GET['semester_number'] ?>">
<button name="promote">Medical Promote</button>
</form>

<?php } elseif($s['percent']>=49.45){ ?>

<?php if($s['continuation']>=1){ ?>

Continuation Used

<?php } else { ?>

<form method="post">
<input type="hidden" name="student_id" value="<?= $s['id'] ?>">
<input type="hidden" name="course_code" value="<?= $_GET['course_code'] ?>">
<input type="hidden" name="academic_year" value="<?= $_GET['academic_year'] ?>">
<input type="hidden" name="semester_number" value="<?= $_GET['semester_number'] ?>">
<button name="continuation">Continuation Promote</button>
</form>

<?php } ?>

<?php } else { ?>

<span style="color:red">Low Attendance</span>

<?php } ?>

<?php } ?>

</td>

</tr>

<?php } ?>

</table>

<?php } ?>

</div>

</body>
</html>