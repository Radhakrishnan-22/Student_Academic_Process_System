<?php
include("../includes/db.php");

$subject=$_GET['subject'];
$year=$_GET['year'];
$semester=$_GET['semester'];

$res=mysqli_query($conn,"
SELECT f.faculty_id,f.first_name,f.last_name
FROM faculty_subjects fs
JOIN faculty f ON fs.faculty_id=f.faculty_id
WHERE fs.subject_code='$subject'
AND fs.academic_year='$year'
AND fs.semester_number='$semester'
AND fs.status='Active'
LIMIT 1
");

$row=mysqli_fetch_assoc($res);

if($row){
echo json_encode([
"status"=>"ok",
"id"=>$row['faculty_id'],
"name"=>$row['first_name']." ".$row['last_name']
]);
}else{
echo json_encode([
"status"=>"no"
]);
}
?>