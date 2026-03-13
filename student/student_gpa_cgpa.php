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
<title>My Performance</title>
<style>
body{font-family:Arial;background:#f4f6f8;}
.box{width:950px;margin:30px auto;background:#fff;padding:20px;border-radius:6px;}
table{width:100%;border-collapse:collapse;margin-top:20px;}
th,td{border:1px solid #ccc;padding:8px;text-align:center;}
th{background:#2F6FB2;color:#fff;}
h3,h4{text-align:center;color:#0B4F6C;}
select,button{padding:6px;margin:5px;}
</style>
</head>

<body>
<div class="box">

<h3>My GPA & Internal Performance</h3>
<h4><?= $student['student_name'] ?> (<?= $student_id ?>)</h4>

<!-- ================= FILTER ================= -->
<form method="post" style="text-align:center;">

Academic Year:
<select name="academic_year" required>
<option value="">Select</option>
<?php
$ay = mysqli_query($conn,"SELECT DISTINCT academic_year FROM academic_periods ORDER BY academic_year DESC");
while($r=mysqli_fetch_assoc($ay)){
    $sel = ($_POST['academic_year'] ?? '')==$r['academic_year']?'selected':'';
    echo "<option value='{$r['academic_year']}' $sel>{$r['academic_year']}</option>";
}
?>
</select>

Semester:
<select name="semester" required>
<option value="">Select</option>
<?php
for($i=1;$i<=6;$i++){
    $sel = ($_POST['semester'] ?? '')==$i?'selected':'';
    echo "<option value='$i' $sel>Semester $i</option>";
}
?>
</select>

<button name="view_internal">View Internal</button>

</form>

<!-- ================= INTERNAL MARKS ================= -->
<?php
if(isset($_POST['view_internal'])){

$year = $_POST['academic_year'];
$sem  = $_POST['semester'];

echo "<h4>Internal Marks – Semester $sem ($year)</h4>";

$q = mysqli_query($conn,"
SELECT 
    im.subject_code,
    sub.subject_name,
    sub.subject_type,
    sub.end_exam,

    SUM(CASE WHEN im.cat_type='CAT1' THEN im.converted_marks ELSE 0 END) AS CA1,
    SUM(CASE WHEN im.cat_type='CAT2' THEN im.converted_marks ELSE 0 END) AS CA2,
    SUM(CASE WHEN im.cat_type='CAT3' THEN im.converted_marks ELSE 0 END) AS CA3,
    SUM(CASE WHEN im.cat_type='CAT4' THEN im.converted_marks ELSE 0 END) AS CA4

FROM internal_marks im
JOIN subjects sub ON sub.subject_code = im.subject_code
WHERE im.student_id='$student_id'
  AND im.academic_year='$year'
  AND im.semester_number='$sem'
GROUP BY im.subject_code
ORDER BY sub.subject_name
");

echo "<table>
<tr>
<th>Subject</th>
<th>CA1</th>
<th>CA2</th>
<th>CA3</th>
<th>CA4</th>
<th>Internal Total</th>
</tr>";

while($r=mysqli_fetch_assoc($q)){

$ca1 = $r['CA1'];
$ca2 = $r['CA2'];
$ca3 = $r['CA3'];
$ca4 = $r['CA4'];

$type = $r['subject_type'];
$exam = $r['end_exam'];

$internal = 0;

/* ===== APPLY 4 RULES ===== */

// Rule 1 — Theory
if($type == 'Theory'){
    $internal = $ca1 + $ca2 + $ca3;
}

// Rule 2 — Practicum (End Exam = Theory)
elseif($type == 'Practicum' && $exam == 'Theory'){
    $internal = $ca1 + $ca2 + $ca3;
}

// Rule 3 — Practical / Lab (Best of CA1,CA2)
elseif(($type == 'Practical/Lab' || $type == 'Practical' || $type == 'Lab') && $exam == 'Practical'){
    $best = max($ca1, $ca2);
    $internal = $best + $ca3 + $ca4;
}

// Rule 4 — Practicum (End Exam = Practical)
elseif($type == 'Practicum' && $exam == 'Practical'){
    $internal = $ca1 + $ca2 + $ca3 + $ca4;
}

echo "<tr>
<td>{$r['subject_name']} ({$r['subject_code']})</td>
<td>$ca1</td>
<td>$ca2</td>
<td>$ca3</td>
<td>$ca4</td>
<td><b>".round($internal,2)."</b></td>
</tr>";
}
echo "</table>";
}
?>

<!-- ================= GPA / CGPA ================= -->

<h4>GPA & CGPA</h4>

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
