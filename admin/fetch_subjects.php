<?php
include("../includes/db.php");

$course   = $_GET['course_code'];
$semester = $_GET['semester'];
$selected = $_GET['selected'] ?? '';

echo "<option value=''>-- Select Subject --</option>";

$q = mysqli_query($conn,"
    SELECT subject_code, subject_name
    FROM subjects
    WHERE course_code='$course'
      AND semester_number='$semester'
");

while($r = mysqli_fetch_assoc($q)){
    $sel = ($selected == $r['subject_code']) ? 'selected' : '';
    echo "<option value='{$r['subject_code']}' $sel>
            {$r['subject_code']} - {$r['subject_name']}
          </option>";
}
