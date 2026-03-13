<?php
include("../includes/db.php");

$subject=$_GET['subject'];

$res=mysqli_query($conn,"
SELECT f.faculty_id,f.first_name,f.last_name
FROM faculty_subjects fs
JOIN faculty f ON fs.faculty_id=f.faculty_id
WHERE fs.subject_code='$subject'
AND fs.status='Active'
");

echo "<option value=''>-- Select Faculty --</option>";

while($row=mysqli_fetch_assoc($res)){
    echo "<option value='".$row['faculty_id']."'>
    ".$row['first_name']." ".$row['last_name']."
    </option>";
}
?>