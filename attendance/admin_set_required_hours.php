<?php
include("../includes/auth.php");
include("../includes/db.php");

if ($_SESSION['user_type'] !== 'Admin') {
    header("Location: ../login.php");
    exit;
}

$message = "";

/* ================= SAVE REQUIRED HOURS ================= */
if(isset($_POST['save_hours'])){

    $course_code = mysqli_real_escape_string($conn, $_POST['course_code']);
    $academic_year = mysqli_real_escape_string($conn, $_POST['academic_year']);
    $semester_number = (int)$_POST['semester_number'];
    $required_hours = (int)$_POST['required_hours'];

    if($course_code && $academic_year && $semester_number && $required_hours){

        $check = mysqli_query($conn,"
            SELECT 1 FROM semester_required_hours
            WHERE course_code='$course_code'
            AND academic_year='$academic_year'
            AND semester_number='$semester_number'
        ");

        if(mysqli_num_rows($check) > 0){

            mysqli_query($conn,"
                UPDATE semester_required_hours
                SET required_hours='$required_hours'
                WHERE course_code='$course_code'
                AND academic_year='$academic_year'
                AND semester_number='$semester_number'
            ");

            $message = "✅ Required hours updated successfully.";

        } else {

            mysqli_query($conn,"
                INSERT INTO semester_required_hours
                (course_code, academic_year, semester_number, required_hours)
                VALUES
                ('$course_code','$academic_year','$semester_number','$required_hours')
            ");

            $message = "✅ Required hours saved successfully.";
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
<title>Set Semester Required Hours</title>
<style>
body{font-family:Arial;background:#f4f6f8;padding:20px;}
.box{background:#fff;padding:25px;border-radius:8px;max-width:600px;margin:auto;}
h3{margin-top:0;}
.form-group{margin-bottom:15px;}
label{display:block;font-weight:bold;margin-bottom:5px;}
select,input{width:100%;padding:8px;border:1px solid #ccc;border-radius:4px;}
button{background:#198754;color:#fff;padding:10px 20px;border:none;border-radius:4px;cursor:pointer;}
button:hover{background:#157347;}
.message{background:#d1e7dd;color:#0f5132;padding:10px;border-radius:6px;margin-bottom:15px;}
table{width:100%;border-collapse:collapse;margin-top:20px;}
th,td{border:1px solid #ccc;padding:8px;text-align:center;}
th{background:#198754;color:#fff;}
</style>
</head>
<body>

<div class="box">

<h3>Set Semester Required Hours</h3>

<?php if($message){ ?>
<div class="message"><?= $message ?></div>
<?php } ?>

<form method="post">

<div class="form-group">
<label>Course</label>
<select name="course_code" required>
<option value="">Select Course</option>
<?php
$courses = mysqli_query($conn,"SELECT course_code, course_name FROM courses ORDER BY course_name");
while($c = mysqli_fetch_assoc($courses)){
    echo "<option value='{$c['course_code']}'>{$c['course_name']}</option>";
}
?>
</select>
</div>

<div class="form-group">
<label>Academic Year</label>
<select name="academic_year" required>
<option value="">Select Academic Year</option>
<?php
$years = mysqli_query($conn,"SELECT DISTINCT academic_year FROM academic_periods ORDER BY academic_year DESC");
while($y = mysqli_fetch_assoc($years)){
    echo "<option value='{$y['academic_year']}'>{$y['academic_year']}</option>";
}
?>
</select>
</div>

<div class="form-group">
<label>Semester</label>
<select name="semester_number" required>
<option value="">Select Semester</option>
<?php
for($i=1;$i<=6;$i++){
    echo "<option value='$i'>Semester $i</option>";
}
?>
</select>
</div>

<div class="form-group">
<label>Required Hours</label>
<input type="number" name="required_hours" placeholder="Enter total required hours (e.g., 640)" required>
</div>

<button type="submit" name="save_hours">Save</button>

</form>

<hr>

<h4>Existing Required Hours</h4>

<table>
<tr>
<th>Course</th>
<th>Academic Year</th>
<th>Semester</th>
<th>Required Hours</th>
</tr>

<?php
$list = mysqli_query($conn,"
SELECT s.course_code, c.course_name,
       s.academic_year,
       s.semester_number,
       s.required_hours
FROM semester_required_hours s
JOIN courses c ON s.course_code = c.course_code
ORDER BY s.academic_year DESC, s.semester_number ASC
");

if(mysqli_num_rows($list) > 0){
    while($row = mysqli_fetch_assoc($list)){
?>
<tr>
<td><?= $row['course_name'] ?></td>
<td><?= $row['academic_year'] ?></td>
<td><?= $row['semester_number'] ?></td>
<td><?= $row['required_hours'] ?></td>
</tr>
<?php
    }
}else{
    echo "<tr><td colspan='4'>No data found</td></tr>";
}
?>

</table>

</div>

</body>
</html>