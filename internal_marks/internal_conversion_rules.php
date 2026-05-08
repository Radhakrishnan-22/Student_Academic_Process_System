<?php
include("../includes/auth.php");
include("../includes/db.php");

if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'Admin') {
    header("Location: ../login.php");
    exit;
}

/* SELECTED VALUES */
$selected_course = $_POST['course_code'] ?? '';
$selected_sem = $_POST['semester_number'] ?? '';
$selected_year = $_POST['academic_year'] ?? '';
$selected_subject = $_POST['subject_code'] ?? '';

/* FETCH COURSES */
$courses = mysqli_query($conn,"SELECT course_code, course_name FROM courses");

/* FETCH YEARS */
$years = mysqli_query($conn,"
SELECT DISTINCT academic_year
FROM academic_periods
ORDER BY academic_year
");

/* FETCH SEMESTERS */
$semesters = mysqli_query($conn,"
SELECT DISTINCT semester_number
FROM academic_periods
ORDER BY semester_number
");

/* SUBJECT FILTER */
if($selected_course != '' && $selected_sem != ''){
    $subjects = mysqli_query($conn,"
    SELECT subject_code, subject_name
    FROM subjects
    WHERE course_code='$selected_course'
    AND semester_number='$selected_sem'
    ");
}else{
    $subjects = mysqli_query($conn,"SELECT subject_code,subject_name FROM subjects LIMIT 0");
}

/* =========================
   FETCH USED CATS (SUBJECT WISE)
========================= */
$used_cats = [];

if($selected_course && $selected_sem && $selected_year && $selected_subject){

$result = mysqli_query($conn,"
SELECT cat_type, selected_cats
FROM internal_conversion_rules
WHERE course_code='$selected_course'
AND academic_year='$selected_year'
AND semester_number='$selected_sem'
AND subject_code='$selected_subject'
");

while($row = mysqli_fetch_assoc($result)){

if($row['cat_type']){
    $used_cats[] = $row['cat_type'];
}

if($row['selected_cats']){
    $cats = explode(",", $row['selected_cats']);
    foreach($cats as $c){
        $used_cats[] = $c;
    }
}

}
}

/* =========================
   SAVE RULE
========================= */
if(isset($_POST['save_rule'])){

$course = $_POST['course_code'];
$year = $_POST['academic_year'];
$sem = $_POST['semester_number'];
$subject = $_POST['subject_code'];
$type = $_POST['rule_type'];

$cat_type = $_POST['cat_type'] ?? NULL;
$convert = $_POST['convert_to'];
$selected = NULL;

/* VALIDATION */
if($type == "INDIVIDUAL" && empty($cat_type)){
    echo "<script>alert('Select CAT Type');</script>";
    exit;
}

/* BEST OF */
if(isset($_POST['cats'])){
    if(count($_POST['cats']) < 2){
        echo "<script>alert('Select minimum 2 CATs');</script>";
        exit;
    }
    $selected = implode(",", $_POST['cats']);
}

/* CHECK PERIOD */
$period_check = mysqli_query($conn,"
SELECT *
FROM academic_periods
WHERE academic_year='$year'
AND semester_number='$sem'
");

if(mysqli_num_rows($period_check)==0){
    echo "<script>alert('Academic Period does not exist');</script>";
    exit;
}

/* INDIVIDUAL */
if($type == "INDIVIDUAL"){

$check = mysqli_query($conn,"
SELECT *
FROM internal_conversion_rules
WHERE course_code='$course'
AND academic_year='$year'
AND semester_number='$sem'
AND subject_code='$subject'
AND rule_type='INDIVIDUAL'
AND cat_type='$cat_type'
");

if(mysqli_num_rows($check) > 0){
    echo "<script>alert('Rule already exists for this CAT');</script>";
}else{

mysqli_query($conn,"
INSERT INTO internal_conversion_rules
(course_code,academic_year,semester_number,subject_code,rule_type,cat_type,selected_cats,convert_to)
VALUES
('$course','$year','$sem','$subject','INDIVIDUAL','$cat_type',NULL,'$convert')
");

echo "<script>alert('Rule Saved Successfully');</script>";
}

}

/* BEST OF */
if($type == "BEST_OF"){

$check = mysqli_query($conn,"
SELECT *
FROM internal_conversion_rules
WHERE course_code='$course'
AND academic_year='$year'
AND semester_number='$sem'
AND subject_code='$subject'
AND rule_type='BEST_OF'
");

if(mysqli_num_rows($check) > 0){
    echo "<script>alert('BEST OF rule already exists');</script>";
}else{

mysqli_query($conn,"
INSERT INTO internal_conversion_rules
(course_code,academic_year,semester_number,subject_code,rule_type,cat_type,selected_cats,convert_to)
VALUES
('$course','$year','$sem','$subject','BEST_OF',NULL,'$selected','$convert')
");

echo "<script>alert('Rule Saved Successfully');</script>";
}

}

}
?>

<!DOCTYPE html>
<html>
<head>
<title>Internal Conversion Rules</title>

<style>
body{font-family:Arial;background:#f2f2f2;}
.container{width:700px;margin:auto;background:white;padding:20px;border-radius:10px;box-shadow:0px 0px 8px gray;}
input,select{width:100%;padding:8px;margin:6px 0;}
button{background:#007bff;color:white;padding:10px;border:none;width:100%;}
.catbox{display:none;}
table{margin-top:20px;background:white;}
</style>

<script>
function ruleChange(){
var type=document.getElementById("rule_type").value;

if(type=="BEST_OF"){
document.getElementById("catboxes").style.display="block";
document.getElementById("catdropdown").style.display="none";
}else{
document.getElementById("catboxes").style.display="none";
document.getElementById("catdropdown").style.display="block";
}
}
</script>

</head>

<body>

<div class="container">

<h3>Internal Conversion Rules</h3>

<form method="POST">

Course
<select name="course_code" onchange="this.form.submit()" required>
<option value="">Select</option>
<?php while($r=mysqli_fetch_assoc($courses)){ ?>
<option value="<?php echo $r['course_code']; ?>"
<?php if($selected_course == $r['course_code']) echo "selected"; ?>>
<?php echo $r['course_code']." - ".$r['course_name']; ?>
</option>
<?php } ?>
</select>

Academic Year
<select name="academic_year" onchange="this.form.submit()" required>
<option value="">Select Year</option>
<?php while($row=mysqli_fetch_assoc($years)){ ?>
<option value="<?php echo $row['academic_year']; ?>"
<?php if($selected_year == $row['academic_year']) echo "selected"; ?>>
<?php echo $row['academic_year']; ?>
</option>
<?php } ?>
</select>

Semester
<select name="semester_number" onchange="this.form.submit()" required>
<option value="">Select Semester</option>
<?php while($row=mysqli_fetch_assoc($semesters)){ ?>
<option value="<?php echo $row['semester_number']; ?>"
<?php if($selected_sem == $row['semester_number']) echo "selected"; ?>>
Semester <?php echo $row['semester_number']; ?>
</option>
<?php } ?>
</select>

Subject
<select name="subject_code" onchange="this.form.submit()" required>
<option value="">Select Subject</option>
<?php while($r=mysqli_fetch_assoc($subjects)){ ?>
<option value="<?php echo $r['subject_code']; ?>"
<?php if($selected_subject == $r['subject_code']) echo "selected"; ?>>
<?php echo $r['subject_code']." - ".$r['subject_name']; ?>
</option>
<?php } ?>
</select>

Rule Type
<select name="rule_type" id="rule_type" onchange="ruleChange()">
<option value="INDIVIDUAL">INDIVIDUAL</option>
<option value="BEST_OF">BEST OF</option>
</select>

<?php $all_cats = ["CAT1","CAT2","CAT3","CAT4"]; ?>

<div id="catdropdown">
CAT Type
<select name="cat_type">
<option value="">None</option>
<?php foreach($all_cats as $cat){
$disabled = in_array($cat,$used_cats) ? "disabled" : "";
echo "<option value='$cat' $disabled>$cat</option>";
} ?>
</select>
</div>

<div id="catboxes" class="catbox">
Select CATs (minimum 2)<br>
<?php foreach($all_cats as $cat){
$disabled = in_array($cat,$used_cats) ? "disabled" : "";
?>
<input type="checkbox" name="cats[]" value="<?php echo $cat; ?>" <?php echo $disabled; ?>> <?php echo $cat; ?>
<?php } ?>
</div>

Convert To Marks
<input type="number" name="convert_to" required>

<button name="save_rule">Save Rule</button>

</form>

<hr>

<h3>Filter Rules</h3>

<form method="POST">

<select name="course_code">
<option value="">All Courses</option>
<?php mysqli_data_seek($courses,0); while($r=mysqli_fetch_assoc($courses)){ ?>
<option value="<?php echo $r['course_code']; ?>"
<?php if($selected_course == $r['course_code']) echo "selected"; ?>>
<?php echo $r['course_name']; ?>
</option>
<?php } ?>
</select>

<select name="academic_year">
<option value="">All Years</option>
<?php mysqli_data_seek($years,0); while($row=mysqli_fetch_assoc($years)){ ?>
<option value="<?php echo $row['academic_year']; ?>"
<?php if($selected_year == $row['academic_year']) echo "selected"; ?>>
<?php echo $row['academic_year']; ?>
</option>
<?php } ?>
</select>

<select name="semester_number">
<option value="">All Semesters</option>
<?php mysqli_data_seek($semesters,0); while($row=mysqli_fetch_assoc($semesters)){ ?>
<option value="<?php echo $row['semester_number']; ?>"
<?php if($selected_sem == $row['semester_number']) echo "selected"; ?>>
Sem <?php echo $row['semester_number']; ?>
</option>
<?php } ?>
</select>

<button type="submit">Filter</button>

</form>

<h3>Saved Rules</h3>

<table border="1" width="100%" cellpadding="8">
<tr>
<th>Course</th>
<th>Year</th>
<th>Sem</th>
<th>Subject</th>
<th>Type</th>
<th>CAT</th>
<th>Selected CATs</th>
<th>Convert</th>
</tr>

<?php

$filter = "";

if($selected_course) $filter .= " AND r.course_code='$selected_course'";
if($selected_year) $filter .= " AND r.academic_year='$selected_year'";
if($selected_sem) $filter .= " AND r.semester_number='$selected_sem'";

$query = mysqli_query($conn,"
SELECT r.*, s.subject_name
FROM internal_conversion_rules r
JOIN subjects s ON r.subject_code = s.subject_code
WHERE 1 $filter
ORDER BY r.subject_code
");

while($row = mysqli_fetch_assoc($query)){
?>

<tr>
<td><?php echo $row['course_code']; ?></td>
<td><?php echo $row['academic_year']; ?></td>
<td><?php echo $row['semester_number']; ?></td>
<td><?php echo $row['subject_code']." - ".$row['subject_name']; ?></td>
<td><?php echo $row['rule_type']; ?></td>
<td><?php echo $row['cat_type']; ?></td>
<td><?php echo $row['selected_cats']; ?></td>
<td><?php echo $row['convert_to']; ?></td>
</tr>

<?php } ?>

</table>

</div>

</body>
</html>