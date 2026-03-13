<?php
include("../includes/auth.php");
include("../includes/db.php");

/* ===== CHECK ADMIN ACCESS ===== */
if(!isset($_SESSION['user_type']) || $_SESSION['user_type']!='Admin'){
    exit("Access Denied");
}

/* ===== GET ADMIN REFERENCE ID ===== */
if(!isset($_SESSION['user_id'])){
    exit("Session expired. Please login again.");
}

$admin_id = $_SESSION['user_id'];


/* ================= ASSIGN SURVEY ================= */
if(isset($_POST['assign'])){

$form_id = $_POST['survey_form_id'];
$title   = mysqli_real_escape_string($conn,$_POST['survey_title']);
$type    = $_POST['survey_type'];
$course  = $_POST['course_code'];
$year    = $_POST['academic_year'];
$sem     = $_POST['semester_number'];

$subject = (!empty($_POST['subject_code'])) ? $_POST['subject_code'] : NULL;
$faculty = (!empty($_POST['faculty_id'])) ? $_POST['faculty_id'] : NULL;

$stmt = $conn->prepare("INSERT INTO surveys
(survey_title,survey_type,survey_form_id,course_code,academic_year,semester_number,subject_code,faculty_id,assigned_by)
VALUES (?,?,?,?,?,?,?,?,?)");

$stmt->bind_param(
"sssssssss",
$title,
$type,
$form_id,
$course,
$year,
$sem,
$subject,
$faculty,
$admin_id
);

$stmt->execute();

echo "<script>
alert('Survey Assigned Successfully');
window.location='admin_assign_survey.php';
</script>";

}
?>

<!DOCTYPE html>
<html>
<head>
<title>Assign Survey</title>

<style>

body{
font-family:Arial;
background:#f4f6f9;
}

.container{
width:95%;
margin:auto;
}

.card{
background:#fff;
padding:20px;
margin-top:20px;
border-radius:8px;
box-shadow:0 0 10px #ccc;
}

input,select{
width:100%;
padding:8px;
margin:5px 0;
}

button{
padding:8px 15px;
background:#007bff;
color:#fff;
border:none;
border-radius:5px;
cursor:pointer;
}

table{
border-collapse:collapse;
}

th{
background:#f0f0f0;
}

</style>

<script>

function loadSubjects(){

let course = document.getElementById("course").value;
let sem    = document.getElementById("sem").value;

if(course && sem){

fetch("load_subjects.php?course="+course+"&sem="+sem)
.then(res=>res.text())
.then(data=>document.getElementById("subject").innerHTML=data);

}

}

function loadFaculty(){

let subject = document.getElementById("subject").value;
let year    = document.querySelector("select[name='academic_year']").value;
let sem     = document.getElementById("sem").value;

if(subject && year && sem){

fetch("load_faculty.php?subject="+subject+"&year="+year+"&sem="+sem)
.then(res=>res.text())
.then(data=>{

if(data){

let parts = data.split("|");

let facultyId   = parts[0];
let facultyName = parts[1];

document.getElementById("faculty_id").value = facultyId;
document.getElementById("faculty_display").value = facultyId+" - "+facultyName;

}

});

}

}

function toggleSubject(){

let type=document.getElementById("type").value;

document.getElementById("subject_block").style.display =
(type=="Subject") ? "block" : "none";

}

</script>

</head>

<body>

<div class="container">

<div class="card">

<h2>Assign Survey</h2>

<form method="POST">

<label>Survey Form ID</label>

<select name="survey_form_id" required>

<option value="">Select Form</option>

<?php
$f=mysqli_query($conn,"SELECT DISTINCT survey_form_id FROM survey_questions");

while($r=mysqli_fetch_assoc($f)){
echo "<option value='{$r['survey_form_id']}'>{$r['survey_form_id']}</option>";
}
?>

</select>


<label>Survey Title</label>
<input type="text" name="survey_title" required>


<label>Academic Year</label>

<select name="academic_year" required>

<?php
$y=mysqli_query($conn,"SELECT DISTINCT academic_year FROM academic_periods");

while($r=mysqli_fetch_assoc($y)){
echo "<option value='{$r['academic_year']}'>{$r['academic_year']}</option>";
}
?>

</select>


<label>Survey Type</label>

<select name="survey_type" id="type" onchange="toggleSubject()" required>
<option value="">Select</option>
<option value="General">General</option>
<option value="Subject">Subject</option>
</select>


<label>Course</label>

<select name="course_code" id="course" onchange="loadSubjects()" required>

<option value="">Select Course</option>

<?php
$c = mysqli_query($conn,"SELECT course_code, course_name FROM courses");

while($r = mysqli_fetch_assoc($c)){
echo "<option value='{$r['course_code']}'>
{$r['course_code']} - {$r['course_name']}
</option>";
}
?>

</select>


<label>Semester</label>

<select name="semester_number" id="sem" onchange="loadSubjects()" required>
<option value="">Select Semester</option>
<option value="1">1</option>
<option value="2">2</option>
<option value="3">3</option>
<option value="4">4</option>
<option value="5">5</option>
<option value="6">6</option>
</select>


<div id="subject_block" style="display:none">

<label>Subject</label>

<select name="subject_code" id="subject" onchange="loadFaculty()">
<option value="">Select Subject</option>
</select>


<label>Faculty (Auto)</label>

<input type="hidden" name="faculty_id" id="faculty_id">
<input type="text" id="faculty_display" readonly>

</div>


<br>
<button type="submit" name="assign">Assign Survey</button>

</form>

</div>


<div class="card">

<h3>Assigned Surveys</h3>

<table border="1" width="100%" cellpadding="8">

<tr>
<th>Title</th>
<th>Form</th>
<th>Type</th>
<th>Course</th>
<th>Sem</th>
<th>Subject</th>
<th>Faculty</th>
<th>Status</th>
</tr>

<?php

$q=mysqli_query($conn,"
SELECT s.*, 
c.course_name,
sub.subject_name,
f.first_name,
f.last_name
FROM surveys s
LEFT JOIN courses c ON c.course_code=s.course_code
LEFT JOIN subjects sub ON sub.subject_code=s.subject_code
LEFT JOIN faculty f ON f.faculty_id=s.faculty_id
ORDER BY s.survey_id DESC
");

while($r=mysqli_fetch_assoc($q)){

$subject = ($r['subject_code']) ?
$r['subject_code']." - ".$r['subject_name'] : "-";

$faculty = ($r['faculty_id']) ?
$r['faculty_id']." - ".$r['first_name']." ".$r['last_name'] : "-";

echo "<tr>


<td>{$r['survey_title']}</td>
<td>{$r['survey_form_id']}</td>
<td>{$r['survey_type']}</td>
<td>{$r['course_code']} - {$r['course_name']}</td>
<td>{$r['semester_number']}</td>
<td>$subject</td>
<td>$faculty</td>
<td>{$r['status']}</td>

</tr>";

}

?>

</table>

</div>

</div>

</body>
</html>