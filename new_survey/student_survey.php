<?php
include("../includes/auth.php");
include("../includes/db.php");

if($_SESSION['user_type']!='Student') exit("Access Denied");

$student_id = $_SESSION['user_id'];

/* ===== GET STUDENT DETAILS ===== */
$stu = mysqli_fetch_assoc(mysqli_query($conn,"
SELECT course_code, current_semester 
FROM students 
WHERE student_id='$student_id'
"));

$course = $stu['course_code'];
$sem    = $stu['current_semester'];
?>

<!DOCTYPE html>
<html>
<head>
<title>My Surveys</title>
<style>
body{font-family:Arial;background:#f4f6f9}
.container{width:90%;margin:auto}
.card{background:#fff;padding:20px;margin-top:20px;border-radius:8px}
a{text-decoration:none;color:blue}
.status{font-weight:bold}
</style>
</head>
<body>
<div class="container">
<div class="card">
<h2>Assigned Surveys</h2>

<table border="1" width="100%" cellpadding="8">
<tr>
<th>Title</th>
<th>Form ID</th>
<th>Status</th>
<th>Action</th>
</tr>

<?php
$q = mysqli_query($conn,"
SELECT * FROM surveys
WHERE course_code='$course'
AND semester_number='$sem'
AND status='Active'
");

while($r=mysqli_fetch_assoc($q)){

$survey_id = $r['survey_id'];
$form_id   = $r['survey_form_id'];

/* Check Already Submitted */
$check = mysqli_query($conn,"
SELECT 1 FROM survey_responses
WHERE survey_id='$survey_id'
AND student_id='$student_id'
");

$submitted = mysqli_num_rows($check)>0;

echo "<tr>
<td>{$r['survey_title']}</td>
<td>$form_id</td>
<td class='status'>".($submitted?"Submitted":"Not Submitted")."</td>
<td>";

if(!$submitted){
echo "<a href='student_fill_survey.php?survey_id=$survey_id'>Fill Survey</a>";
}else{
echo "Survey Submitted";
}

echo "</td></tr>";
}
?>

</table>
</div>
</div>
</body>
</html>