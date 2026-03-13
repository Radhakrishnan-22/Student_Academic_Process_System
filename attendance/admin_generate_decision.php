<?php
include("../includes/auth.php");
include("../includes/db.php");

if ($_SESSION['user_type'] !== 'Admin') {
    header("Location: ../login.php");
    exit;
}

$message = "";
$report = [];

if(isset($_POST['generate_decision'])){

    $course_code   = mysqli_real_escape_string($conn,$_POST['course_code']);
    $academic_year = mysqli_real_escape_string($conn,$_POST['academic_year']);
    $semester      = (int)$_POST['semester_number'];

    $min_percentage = 75;

    /* ===== GET STUDENTS ===== */

    $students = mysqli_query($conn,"
        SELECT s.student_id, s.student_name
        FROM students s
        JOIN student_batches sb ON sb.student_id=s.student_id
        WHERE sb.course_code='$course_code'
        AND sb.academic_year='$academic_year'
        AND sb.semester_number='$semester'
        ORDER BY s.student_id ASC
    ");

    if(mysqli_num_rows($students)==0){
        $message="❌ No students found for this course.";
    }
    else{

        $notEligible = [];

        while($stu=mysqli_fetch_assoc($students)){

            $sid=$stu['student_id'];

            /* ===== ATTENDANCE SUMMARY ===== */

            $att_q=mysqli_query($conn,"
                SELECT
                COUNT(*) AS total_hours,

                SUM(CASE 
                    WHEN attendance_status='Present' THEN 1
                    WHEN attendance_status='On-Duty' THEN 1
                    ELSE 0
                END) AS present_hours,

                SUM(CASE 
                    WHEN attendance_status='Absent' THEN 1
                    ELSE 0
                END) AS absent_hours

                FROM attendance
                WHERE student_id='$sid'
                AND course_code='$course_code'
                AND academic_year='$academic_year'
                AND semester_number='$semester'
            ");

            $row=mysqli_fetch_assoc($att_q);

            $total   = $row['total_hours'] ?? 0;
            $present = $row['present_hours'] ?? 0;
            $absent  = $row['absent_hours'] ?? 0;

            $percentage = ($total>0) ? round(($present/$total)*100,2) : 0;

            $status = ($percentage >= $min_percentage) ? "Eligible" : "Low Attendance";

            if($percentage < $min_percentage){
                $notEligible[] = $stu['student_name']." (".$percentage."%)";
            }

            $report[] = [
                "id"=>$sid,
                "name"=>$stu['student_name'],
                "total"=>$total,
                "present"=>$present,
                "absent"=>$absent,
                "percent"=>$percentage,
                "status"=>$status
            ];
        }

        /* ===== FINAL DECISION ===== */

        if(count($notEligible)==0){

            mysqli_query($conn,"
                UPDATE academic_periods
                SET decision_generated=TRUE,
                    semester_status='Completed'
                WHERE academic_year='$academic_year'
                AND semester_number='$semester'
            ");

            $message="✅ All students meet attendance requirement. Semester decision generated.";

        }else{

            $message="⚠ Some students have attendance below ".$min_percentage."%.";
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>

<title>Generate Semester Decision</title>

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
max-width:900px;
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
background:#343a40;
color:#fff;
}

.success{background:#d1e7dd;color:#0f5132;padding:10px;border-radius:6px;}
.warning{background:#fff3cd;color:#856404;padding:10px;border-radius:6px;}
.error{background:#f8d7da;color:#842029;padding:10px;border-radius:6px;}

button{
background:#198754;
color:white;
padding:10px 20px;
border:none;
border-radius:5px;
cursor:pointer;
}

button:hover{
background:#157347;
}

</style>
</head>

<body>

<div class="box">

<h3>Generate Semester Decision</h3>

<?php if($message){ ?>

<div class="<?= strpos($message,'✅')!==false?'success':(strpos($message,'⚠')!==false?'warning':'error') ?>">
<?= $message ?>
</div>

<?php } ?>

<form method="post">

<p>Course</p>
<select name="course_code" required>
<option value="">Select Course</option>

<?php
$c=mysqli_query($conn,"SELECT course_code,course_name FROM courses ORDER BY course_name");
while($r=mysqli_fetch_assoc($c)){
echo "<option value='{$r['course_code']}'>{$r['course_name']}</option>";
}
?>

</select>

<p>Academic Year</p>
<select name="academic_year" required>
<option value="">Select Academic Year</option>

<?php
$y=mysqli_query($conn,"SELECT DISTINCT academic_year FROM academic_periods ORDER BY academic_year DESC");
while($r=mysqli_fetch_assoc($y)){
echo "<option value='{$r['academic_year']}'>{$r['academic_year']}</option>";
}
?>

</select>

<p>Semester</p>
<select name="semester_number" required>
<option value="">Select Semester</option>

<?php
for($i=1;$i<=6;$i++){
echo "<option value='$i'>Semester $i</option>";
}
?>

</select>

<br><br>

<button type="submit" name="generate_decision">
Generate Decision
</button>

</form>

<?php if(!empty($report)){ ?>

<h3>Attendance Report</h3>

<table>

<tr>
<th>Student ID</th>
<th>Student Name</th>
<th>Total Hours</th>
<th>Present</th>
<th>Absent</th>
<th>Percentage</th>
<th>Status</th>
</tr>

<?php foreach($report as $r){ ?>

<tr>
<td><?= $r['id'] ?></td>
<td><?= $r['name'] ?></td>
<td><?= $r['total'] ?></td>
<td><?= $r['present'] ?></td>
<td><?= $r['absent'] ?></td>
<td><?= $r['percent'] ?>%</td>
<td><?= $r['status'] ?></td>
</tr>

<?php } ?>

</table>

<?php } ?>

</div>

</body>
</html>
