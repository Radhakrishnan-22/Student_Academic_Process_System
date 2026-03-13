<?php
include("../includes/db.php");

$year = $_GET['year'] ?? '';

$stmt = $conn->prepare("
SELECT semester_number 
FROM academic_periods 
WHERE academic_year=? 
ORDER BY semester_number
");

$stmt->bind_param("s",$year);
$stmt->execute();
$res=$stmt->get_result();

echo "<option value=''>Select Semester</option>";

while($row=$res->fetch_assoc()){
echo "<option value='{$row['semester_number']}'>
Semester {$row['semester_number']}
</option>";
}
