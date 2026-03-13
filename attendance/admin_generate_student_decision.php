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

/* ===== STUDENTS ===== */

$students=mysqli_query($conn,"
SELECT s.student_id,s.student_name,s.continuation_count
FROM students s
JOIN student_batches sb ON sb.student_id=s.student_id
WHERE sb.course_code='$course_code'
AND sb.academic_year='$academic_year'
AND sb.semester_number='$semester'
ORDER BY s.student_id ASC
");

while($stu=mysqli_fetch_assoc($students)){

$sid=$stu['student_id'];

$att=mysqli_fetch_assoc(mysqli_query($conn,"
SELECT
COUNT(*) total,
SUM(CASE
WHEN attendance_status='Present'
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

/* ===== STATUS ===== */

$status="";

if($percent >= 74.45){
$status="Eligible";
}
elseif($percent >= 64.45){
$status="Medical";
}
elseif($percent >= 49.45){
$status="Continuation";
}
else{
$status="Low Attendance";
}

$students_data[]=[
"id"=>$sid,
"name"=>$stu['student_name'],
"present"=>$present,
"total"=>$total,
"percent"=>$percent,
"status"=>$status
];

}

}

/* ================= GENERATE DECISION ================= */

if(isset($_POST['generate'])){

$course_code=$_POST['course_code'];
$academic_year=$_POST['academic_year'];
$semester=$_POST['semester_number'];

/* ===== REQUIRED HOURS ===== */

$req=mysqli_fetch_assoc(mysqli_query($conn,"
SELECT required_hours
FROM semester_required_hours
WHERE course_code='$course_code'
AND academic_year='$academic_year'
AND semester_number='$semester'
"));

$required_hours=$req['required_hours'] ?? 0;

/* ===== CONDUCTED HOURS ===== */

$conduct=mysqli_fetch_assoc(mysqli_query($conn,"
SELECT COUNT(DISTINCT class_date,period_number) total
FROM attendance
WHERE course_code='$course_code'
AND academic_year='$academic_year'
AND semester_number='$semester'
"));

$total_conducted=$conduct['total'] ?? 0;

if($total_conducted < $required_hours){

$message="❌ Required hours not completed yet.";

}else{

$students=mysqli_query($conn,"
SELECT s.student_id,s.continuation_count
FROM students s
JOIN student_batches sb ON sb.student_id=s.student_id
WHERE sb.course_code='$course_code'
AND sb.academic_year='$academic_year'
AND sb.semester_number='$semester'
ORDER BY s.student_id ASC
");

while($stu=mysqli_fetch_assoc($students)){

$sid=$stu['student_id'];
$continuation_count=$stu['continuation_count'] ?? 0;

/* ===== ATTENDANCE ===== */

$att=mysqli_fetch_assoc(mysqli_query($conn,"
SELECT
COUNT(*) total,
SUM(CASE
WHEN attendance_status='Present'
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

/* ===== DECISION ===== */

$decision="Detained";
$exam_eligible=0;
$medical=0;
$continuation=0;
$detained=0;

if($percent >= 74.45){

$decision="Promoted";
$exam_eligible=1;

}
elseif($percent >= 64.45){

$decision="Promoted (Medical)";
$exam_eligible=1;
$medical=1;

}
elseif($percent >= 49.45){

if($continuation_count==0){

$decision="Continuation (One Time)";
$exam_eligible=1;
$continuation=1;

mysqli_query($conn,"
UPDATE students
SET continuation_count=1
WHERE student_id='$sid'
");

}else{

$decision="Detained";
$detained=1;

}

}else{

$decision="Detained";
$detained=1;

}

/* ===== SAVE ===== */

mysqli_query($conn,"
INSERT INTO student_academic_status
(student_id,academic_year,semester_number,
total_hours_completed,semester_required_hours,
attendance_percentage,
exam_eligible,medical_condonation,
continuation_used,detained,
academic_decision)

VALUES

('$sid','$academic_year','$semester',
'$present','$required_hours','$percent',
'$exam_eligible','$medical',
'$continuation','$detained',
'$decision')

ON DUPLICATE KEY UPDATE

total_hours_completed='$present',
semester_required_hours='$required_hours',
attendance_percentage='$percent',
exam_eligible='$exam_eligible',
medical_condonation='$medical',
continuation_used='$continuation',
detained='$detained',
academic_decision='$decision'
");

}

$message="✅ Academic decisions generated successfully.";

}

}

?>

<!DOCTYPE html>
<html>
<head>
<title>Generate Student Academic Decision</title>

<style>
body{font-family:Arial;background:#f4f6f8;padding:20px;}
.box{background:#fff;padding:25px;border-radius:8px;max-width:950px;margin:auto;}
table{width:100%;border-collapse:collapse;margin-top:20px;}
th,td{border:1px solid #ccc;padding:8px;text-align:center;}
th{background:#198754;color:#fff;}
button{background:#198754;color:#fff;padding:10px 20px;border:none;border-radius:4px;}
button:disabled{background:#aaa;}
</style>
</head>

<body>

<div class="box">

<h3>Generate Student Promotion / Readmission Decision</h3>

<?php if($message){ ?>
<p><?= $message ?></p>
<?php } ?>

<form method="get">

Course
<select name="course_code" required>
<option value="">Select</option>

<?php
$c=mysqli_query($conn,"SELECT course_code,course_name FROM courses ORDER BY course_name");
while($r=mysqli_fetch_assoc($c)){
echo "<option value='{$r['course_code']}'>{$r['course_name']}</option>";
}
?>

</select>

Academic Year
<select name="academic_year" required>

<?php
$y=mysqli_query($conn,"SELECT DISTINCT academic_year FROM academic_periods ORDER BY academic_year DESC");
while($r=mysqli_fetch_assoc($y)){
echo "<option value='{$r['academic_year']}'>{$r['academic_year']}</option>";
}
?>

</select>

Semester
<select name="semester_number" required>

<?php
for($i=1;$i<=6;$i++){
echo "<option value='$i'>Semester $i</option>";
}
?>

</select>

<button type="submit" name="view">View Students</button>

</form>

<?php if(!empty($students_data)){ ?>

<h4>Student Attendance Summary</h4>

<p>
Required Hours: <b><?= $required_hours ?></b> |
Conducted Hours: <b><?= $total_conducted ?></b>
</p>

<table>

<tr>
<th>Student ID</th>
<th>Name</th>
<th>Present</th>
<th>Total</th>
<th>%</th>
<th>Status</th>
</tr>

<?php foreach($students_data as $s){ ?>

<tr>
<td><?= $s['id'] ?></td>
<td><?= $s['name'] ?></td>
<td><?= $s['present'] ?></td>
<td><?= $s['total'] ?></td>
<td><?= $s['percent'] ?>%</td>
<td><?= $s['status'] ?></td>
</tr>

<?php } ?>

</table>

<br>

<form method="post">

<input type="hidden" name="course_code" value="<?= $_GET['course_code'] ?>">
<input type="hidden" name="academic_year" value="<?= $_GET['academic_year'] ?>">
<input type="hidden" name="semester_number" value="<?= $_GET['semester_number'] ?>">

<button type="submit" name="generate" <?= $can_generate ? "" : "disabled" ?>>
Generate Decision
</button>

</form>

<?php } ?>

</div>

</body>
</html>