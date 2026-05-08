<?php
include("../includes/auth.php");
include("../includes/db.php");

if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'Admin') {
    header("Location: ../login.php");
    exit;
}

/* SELECTED VALUES */
$course = $_POST['course_code'] ?? '';
$year   = $_POST['academic_year'] ?? '';
$sem    = $_POST['semester_number'] ?? '';
$subject = $_POST['subject_code'] ?? '';
$student = $_POST['student_id'] ?? '';

/* DROPDOWNS */
$courses = mysqli_query($conn,"SELECT * FROM courses");
$years = mysqli_query($conn,"SELECT DISTINCT academic_year FROM academic_periods");
$sems = mysqli_query($conn,"SELECT DISTINCT semester_number FROM academic_periods");

/* SUBJECT FILTER (course + sem) */
if($course && $sem){
    $subjects = mysqli_query($conn,"
    SELECT subject_code, subject_name
    FROM subjects
    WHERE course_code='$course'
    AND semester_number='$sem'
    ");
}else{
    $subjects = mysqli_query($conn,"SELECT * FROM subjects LIMIT 0");
}

/* STUDENT FILTER (course + year + sem) */
if($course && $year && $sem){
    $students = mysqli_query($conn,"
    SELECT student_id, student_name
    FROM students
    WHERE course_code='$course'
    ");
}else{
    $students = mysqli_query($conn,"SELECT * FROM students LIMIT 0");
}

$data = [];

/* =========================
   FILTER VIEW
========================= */
if(isset($_POST['filter'])){

$query = "
SELECT sim.*, s.subject_name, st.student_name
FROM student_internal_marks sim
JOIN subjects s ON sim.subject_code = s.subject_code
JOIN students st ON sim.student_id = st.student_id
WHERE 1
";

if($course)  $query .= " AND sim.course_code='$course'";
if($year)    $query .= " AND sim.academic_year='$year'";
if($sem)     $query .= " AND sim.semester_number='$sem'";
if($subject) $query .= " AND sim.subject_code='$subject'";
if($student) $query .= " AND sim.student_id='$student'";

$result = mysqli_query($conn,$query);

while($row = mysqli_fetch_assoc($result)){
    $data[] = $row;
}

}
?>

<!DOCTYPE html>
<html>
<head>
<title>View Internal Marks</title>

<style>
body{font-family:Arial;background:#f4f6f9;}
.container{width:1000px;margin:auto;background:white;padding:20px;border-radius:10px;box-shadow:0 0 10px #ccc;}
h2{text-align:center;}

select,button{
    width:100%;
    padding:10px;
    margin:8px 0;
}

button{
    background:#007bff;
    color:white;
    border:none;
}

table{
    width:100%;
    border-collapse:collapse;
    margin-top:20px;
}

th,td{
    border:1px solid #ddd;
    padding:10px;
    text-align:center;
}

th{
    background:#28a745;
    color:white;
}
</style>

</head>

<body>

<div class="container">

<h2>View Internal Marks</h2>

<form method="POST">

<!-- COURSE -->
<select name="course_code" onchange="this.form.submit()">
<option value="">Select Course</option>
<?php while($c=mysqli_fetch_assoc($courses)){ ?>
<option value="<?php echo $c['course_code']; ?>"
<?php if($course==$c['course_code']) echo "selected"; ?>>
<?php echo $c['course_name']; ?>
</option>
<?php } ?>
</select>

<!-- YEAR -->
<select name="academic_year" onchange="this.form.submit()">
<option value="">Select Year</option>
<?php while($y=mysqli_fetch_assoc($years)){ ?>
<option value="<?php echo $y['academic_year']; ?>"
<?php if($year==$y['academic_year']) echo "selected"; ?>>
<?php echo $y['academic_year']; ?>
</option>
<?php } ?>
</select>

<!-- SEM -->
<select name="semester_number" onchange="this.form.submit()">
<option value="">Select Semester</option>
<?php while($s=mysqli_fetch_assoc($sems)){ ?>
<option value="<?php echo $s['semester_number']; ?>"
<?php if($sem==$s['semester_number']) echo "selected"; ?>>
Sem <?php echo $s['semester_number']; ?>
</option>
<?php } ?>
</select>

<!-- SUBJECT -->
<select name="subject_code">
<option value="">All Subjects</option>
<?php while($sub=mysqli_fetch_assoc($subjects)){ ?>
<option value="<?php echo $sub['subject_code']; ?>"
<?php if($subject==$sub['subject_code']) echo "selected"; ?>>
<?php echo $sub['subject_name']; ?>
</option>
<?php } ?>
</select>

<!-- STUDENT -->
<select name="student_id">
<option value="">All Students</option>
<?php while($stu=mysqli_fetch_assoc($students)){ ?>
<option value="<?php echo $stu['student_id']; ?>"
<?php if($student==$stu['student_id']) echo "selected"; ?>>
<?php echo $stu['student_name']; ?>
</option>
<?php } ?>
</select>

<button name="filter">View Marks</button>

</form>

<?php if(!empty($data)){ ?>

<table>
<tr>
<th>Student ID</th>
<th>Name</th>
<th>Subject</th>
<th>CAT1</th>
<th>CAT2</th>
<th>CAT3</th>
<th>CAT4</th>
<th>Total</th>
</tr>

<?php foreach($data as $row){ ?>
<tr>
<td><?php echo $row['student_id']; ?></td>
<td><?php echo $row['student_name']; ?></td>
<td><?php echo $row['subject_name']; ?></td>
<td><?php echo $row['cat1_internal']; ?></td>
<td><?php echo $row['cat2_internal']; ?></td>
<td><?php echo $row['cat3_internal']; ?></td>
<td><?php echo $row['cat4_internal']; ?></td>
<td><b><?php echo $row['total_internal']; ?></b></td>
</tr>
<?php } ?>

</table>

<?php } ?>

</div>

</body>
</html>