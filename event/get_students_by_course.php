<?php
include("../includes/db.php");

$course   = $_GET['course'] ?? '';
$year     = $_GET['year'] ?? '';
$semester = $_GET['sem'] ?? '';

echo "<option value=''>Select Student</option>";

/* If Individual Student scope, show students of that course + year + semester */
$stmt = $conn->prepare("
SELECT student_id, student_name
FROM students
WHERE course_code=?
AND current_semester=?
ORDER BY student_name
");

$stmt->bind_param("si", $course, $semester);
$stmt->execute();
$res = $stmt->get_result();

while($row = $res->fetch_assoc()){
echo "<option value='{$row['student_id']}'>
{$row['student_id']} - {$row['student_name']}
</option>";
}
