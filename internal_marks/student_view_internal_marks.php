<?php
include("../includes/auth.php");
include("../includes/db.php");

/* CHECK STUDENT LOGIN */
if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'Student') {
    header("Location: ../login.php");
    exit;
}

/* GET LOGGED STUDENT ID */
$student_id = $_SESSION['user_id']; // IMPORTANT

/* INPUT FILTERS */
$year    = $_POST['academic_year'] ?? '';
$sem     = $_POST['semester_number'] ?? '';
$subject = $_POST['subject_code'] ?? '';

/* FETCH DROPDOWNS */
$years = mysqli_query($conn,"
SELECT DISTINCT academic_year
FROM academic_periods
ORDER BY academic_year
");

$sems = mysqli_query($conn,"
SELECT DISTINCT semester_number
FROM academic_periods
ORDER BY semester_number
");

/* SUBJECT FILTER */
if($sem){
    $subjects = mysqli_query($conn,"
        SELECT subject_code, subject_name
        FROM subjects
        WHERE semester_number='$sem'
    ");
}else{
    $subjects = mysqli_query($conn,"SELECT subject_code, subject_name FROM subjects LIMIT 0");
}

$data = [];

/* =========================
   VIEW
========================= */
if(isset($_POST['view'])){

$query = "
SELECT sim.*, 
COALESCE(s.subject_name,'-') AS subject_name
FROM student_internal_marks sim
LEFT JOIN subjects s ON TRIM(sim.subject_code) = TRIM(s.subject_code)
WHERE TRIM(sim.student_id) = '".trim($student_id)."'
";

/* FILTERS */
if(!empty($year)){
    $query .= " AND TRIM(sim.academic_year) LIKE '%".trim($year)."%'";
}

if(!empty($sem)){
    $query .= " AND sim.semester_number='".trim($sem)."'";
}

if(!empty($subject)){
    $query .= " AND TRIM(sim.subject_code)='".trim($subject)."'";
}

$query .= " ORDER BY sim.subject_code";

$res = mysqli_query($conn,$query);

while($row=mysqli_fetch_assoc($res)){
    $data[] = $row;
}
}
?>

<!DOCTYPE html>
<html>
<head>
<title>My Internal Marks</title>

<style>
body{font-family:Arial;background:#f4f6f9;}
.container{width:900px;margin:auto;background:white;padding:20px;border-radius:10px;}
select,button{width:100%;padding:10px;margin:8px 0;}
table{width:100%;border-collapse:collapse;}
th,td{border:1px solid #ddd;padding:10px;text-align:center;}
th{background:#28a745;color:white;}
</style>

</head>

<body>

<div class="container">

<h2>My Internal Marks</h2>

<form method="POST">

<!-- YEAR -->
<select name="academic_year" onchange="this.form.submit()">
<option value="">Select Year</option>
<?php while($y=mysqli_fetch_assoc($years)){ ?>
<option value="<?= $y['academic_year'] ?>" <?= ($year==$y['academic_year'])?'selected':'' ?>>
<?= $y['academic_year'] ?>
</option>
<?php } ?>
</select>

<!-- SEM -->
<select name="semester_number" onchange="this.form.submit()">
<option value="">Select Semester</option>
<?php while($s=mysqli_fetch_assoc($sems)){ ?>
<option value="<?= $s['semester_number'] ?>" <?= ($sem==$s['semester_number'])?'selected':'' ?>>
Sem <?= $s['semester_number'] ?>
</option>
<?php } ?>
</select>

<!-- SUBJECT -->
<select name="subject_code">
<option value="">All Subjects</option>
<?php
if($sem){
    while($sub=mysqli_fetch_assoc($subjects)){
?>
<option value="<?= $sub['subject_code'] ?>" <?= ($subject==$sub['subject_code'])?'selected':'' ?>>
<?= $sub['subject_name'] ?>
</option>
<?php
    }
}
?>
</select>

<button name="view">View My Marks</button>

</form>

<!-- NO DATA -->
<?php if(isset($_POST['view']) && empty($data)){ ?>
<p style="color:red;text-align:center;">⚠ No Internal Marks Found</p>
<?php } ?>

<!-- TABLE -->
<?php if(!empty($data)){ ?>

<table>
<tr>
<th>Subject</th>
<th>CAT1</th>
<th>CAT2</th>
<th>CAT3</th>
<th>CAT4</th>
<th>Total</th>
</tr>

<?php foreach($data as $d){ ?>
<tr>
<td><?= $d['subject_name'] ?></td>
<td><?= $d['cat1_internal'] ?></td>
<td><?= $d['cat2_internal'] ?></td>
<td><?= $d['cat3_internal'] ?></td>
<td><?= $d['cat4_internal'] ?></td>
<td><b><?= $d['total_internal'] ?></b></td>
</tr>
<?php } ?>

</table>

<?php } ?>

</div>

</body>
</html>