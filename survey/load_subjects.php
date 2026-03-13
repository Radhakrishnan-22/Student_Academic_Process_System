<?php
include("../includes/db.php");

$course   = $_GET['course'];
$semester = $_GET['semester'];

$res=mysqli_query($conn,"
SELECT subject_code,subject_name 
FROM subjects 
WHERE course_code='$course'
AND semester_number='$semester'
");

echo "<option value=''>-- Select Subject --</option>";

while($row=mysqli_fetch_assoc($res)){
    echo "<option value='".$row['subject_code']."'>".$row['subject_name']."</option>";
}
?>