<?php
include("../includes/db.php");

$subject = $_GET['subject'];
$year    = $_GET['year'];
$sem     = $_GET['sem'];

$q = mysqli_query($conn,"
SELECT fs.faculty_id, f.first_name, f.last_name
FROM faculty_subjects fs
JOIN faculty f ON f.faculty_id = fs.faculty_id
WHERE fs.subject_code = '$subject'
AND fs.academic_year  = '$year'
AND fs.semester_number = '$sem'
AND fs.status = 'Active'
LIMIT 1
");

$r = mysqli_fetch_assoc($q);

if($r){
    echo $r['faculty_id']."|".$r['first_name']." ".$r['last_name'];
}
?>