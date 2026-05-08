<?php
include("../includes/auth.php");
include("../includes/db.php");

/* ---------- STUDENT AUTH ---------- */
if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'Student') {
    header("Location: ../login.php");
    exit;
}

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}

$student_id = $_SESSION['user_id'];

/* ---------- GRADE → POINT ---------- */
function gradePoint($grade){
    switch ($grade) {
        case 'O':  return 10;
        case 'A+': return 9;
        case 'A':  return 8;
        case 'B+': return 7;
        case 'B':  return 6;
        case 'C':  return 5;
        default:   return 0;
    }
}

/* ---------- STUDENT INFO ---------- */
$student = mysqli_fetch_assoc(mysqli_query($conn,"
SELECT student_name
FROM students
WHERE student_id='$student_id'
"));

/* ---------- GPA DATA ---------- */
$result = mysqli_query($conn,"
SELECT e.semester_number, e.grade, s.credits
FROM end_exam_results e
JOIN subjects s ON s.subject_code = e.subject_code
WHERE e.student_id='$student_id'
  AND e.result='PASS'
  AND s.credits > 0
ORDER BY e.semester_number
");

$semester = [];
while($row = mysqli_fetch_assoc($result)){
    $sem = $row['semester_number'];
    $gp  = gradePoint($row['grade']);

    $semester[$sem]['points'] =
        ($semester[$sem]['points'] ?? 0) + ($gp * $row['credits']);

    $semester[$sem]['credits'] =
        ($semester[$sem]['credits'] ?? 0) + $row['credits'];
}
?>

<!DOCTYPE html>
<html>
<head>
<title>My GPA & CGPA</title>
<style>
body{font-family:Arial;background:#f4f6f8;}
.box{width:950px;margin:30px auto;background:#fff;padding:20px;border-radius:6px;}
table{width:100%;border-collapse:collapse;margin-top:20px;}
th,td{border:1px solid #ccc;padding:8px;text-align:center;}
th{background:#2F6FB2;color:#fff;}
h3,h4{text-align:center;color:#0B4F6C;}
</style>
</head>

<body>
<div class="box">

<h3>My GPA & CGPA</h3>
<h4><?= $student['student_name'] ?> (<?= $student_id ?>)</h4>

<!-- ================= GPA / CGPA ================= -->

<table>
<tr>
<th>Semester</th>
<th>Credits</th>
<th>GPA</th>
<th>Total Credits</th>
<th>CGPA</th>
</tr>

<?php
$totalPoints = 0;
$totalCredits = 0;

foreach($semester as $sem=>$data){

    if($data['credits'] == 0) continue;

    $gpa = round($data['points'] / $data['credits'], 2);

    $totalPoints += $data['points'];
    $totalCredits += $data['credits'];

    $cgpa = ($totalCredits > 0)
        ? round($totalPoints / $totalCredits, 2)
        : 0;

    echo "<tr>
        <td>Semester $sem</td>
        <td>{$data['credits']}</td>
        <td>$gpa</td>
        <td>$totalCredits</td>
        <td>$cgpa</td>
    </tr>";
}
?>
</table>

</div>
</body>
</html>