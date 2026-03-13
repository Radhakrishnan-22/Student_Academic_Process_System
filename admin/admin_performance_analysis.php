<?php
include("../includes/auth.php");
include("../includes/db.php");

/* ---------- ADMIN AUTH ---------- */
if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'Admin') {
    header("Location: ../login.php");
    exit;
}

/* ---------- GRADE → GRADE POINT ---------- */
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
?>
<!DOCTYPE html>
<html>
<head>
<title>Admin – Performance Analysis</title>

<style>
body{font-family:Arial;background:#f4f6f8;}
.box{width:1200px;margin:30px auto;background:#fff;padding:20px;border-radius:6px;}
select,button{padding:8px;margin:5px;}
table{width:100%;border-collapse:collapse;margin-top:20px;}
th,td{border:1px solid #ccc;padding:8px;text-align:center;}
th{background:#2F6FB2;color:#fff;}
h3,h4{text-align:center;color:#0B4F6C;}
</style>
</head>

<body>
<div class="box">

<h3>Admin – Performance Analysis (R2023)</h3>

<form method="post">

Course:
<select name="course_code" required>
<option value="">Select Course</option>
<?php
$courses = mysqli_query($conn,"SELECT course_code, course_name FROM courses");
while($c=mysqli_fetch_assoc($courses)){
    $sel = ($_POST['course_code'] ?? '')==$c['course_code']?'selected':'';
    echo "<option value='{$c['course_code']}' $sel>
            {$c['course_code']} - {$c['course_name']}
          </option>";
}
?>
</select>

Semester:
<select name="semester" required>
<option value="">Select Semester</option>
<?php
for($i=1;$i<=6;$i++){
    $sel = ($_POST['semester'] ?? '')==$i?'selected':'';
    echo "<option value='$i' $sel>$i</option>";
}
?>
</select>

Academic Year:
<select name="academic_year" required>
<option value="">Select Academic Year</option>
<?php
$ay=mysqli_query($conn,"SELECT DISTINCT academic_year FROM academic_periods");
while($r=mysqli_fetch_assoc($ay)){
    $sel = ($_POST['academic_year'] ?? '')==$r['academic_year']?'selected':'';
    echo "<option value='{$r['academic_year']}' $sel>{$r['academic_year']}</option>";
}
?>
</select>

<br>
<button name="view_internal">View CAT (Internal)</button>
<button name="view_gpa">View GPA / CGPA</button>

</form>

<?php
if(isset($_POST['view_internal']) || isset($_POST['view_gpa'])){

$course = $_POST['course_code'];
$sem    = $_POST['semester'];
$year   = $_POST['academic_year'];
}

/* =====================================================
   1️⃣ INTERNAL (CAT) FILTER
===================================================== */
if(isset($_POST['view_internal'])){

echo "<h4>Internal (CAT) Marks – Subject Wise</h4>";

$internalSubQ = mysqli_query($conn,"
SELECT 
    im.student_id,
    st.student_name,
    im.subject_code,
    sub.subject_name,
    sub.subject_type,
    sub.end_exam,

    SUM(CASE WHEN im.cat_type='CAT1' THEN im.converted_marks ELSE 0 END) AS CAT1,
    SUM(CASE WHEN im.cat_type='CAT2' THEN im.converted_marks ELSE 0 END) AS CAT2,
    SUM(CASE WHEN im.cat_type='CAT3' THEN im.converted_marks ELSE 0 END) AS CAT3,
    SUM(CASE WHEN im.cat_type='CAT4' THEN im.converted_marks ELSE 0 END) AS CAT4

FROM internal_marks im
JOIN students st ON st.student_id = im.student_id
JOIN subjects sub ON sub.subject_code = im.subject_code
WHERE im.course_code='$course'
  AND im.semester_number='$sem'
  AND im.academic_year='$year'
GROUP BY im.student_id, im.subject_code
ORDER BY st.student_name, sub.subject_name
");

echo "<table>
<tr>
<th>Student ID</th>
<th>Name</th>
<th>Subject</th>
<th>CAT1</th>
<th>CAT2</th>
<th>CAT3</th>
<th>CAT4</th>
<th>Total</th>
</tr>";

while($r=mysqli_fetch_assoc($internalSubQ)){

$ca1 = $r['CAT1'] ?? 0;
$ca2 = $r['CAT2'] ?? 0;
$ca3 = $r['CAT3'] ?? 0;
$ca4 = $r['CAT4'] ?? 0;

$type = $r['subject_type'];
$exam = $r['end_exam'];

$internal_total = 0;

/* ===== APPLY 4 RULES ===== */

// RULE 1 — THEORY
if($type == 'Theory'){
    $internal_total = $ca1 + $ca2 + $ca3;
}

// RULE 2 — PRACTICUM (End Exam = Theory)
elseif($type == 'Practicum' && $exam == 'Theory'){
    $internal_total = $ca1 + $ca2 + $ca3;
}

// RULE 3 — PRACTICAL / LAB (End Exam = Practical)
elseif(in_array($type, ['Practical/Lab','Practical','Lab']) && $exam == 'Practical'){
    $best = max($ca1, $ca2);
    $internal_total = $best + $ca3 + $ca4;
}

// RULE 4 — PRACTICUM (End Exam = Practical)
elseif($type == 'Practicum' && $exam == 'Practical'){
    $internal_total = $ca1 + $ca2 + $ca3 + $ca4;
}

echo "<tr>
<td>{$r['student_id']}</td>
<td>{$r['student_name']}</td>
<td>{$r['subject_name']} ({$r['subject_code']})</td>
<td>{$ca1}</td>
<td>{$ca2}</td>
<td>{$ca3}</td>
<td>{$ca4}</td>
<td><b>".round($internal_total,2)."</b></td>
</tr>";
}
echo "</table>";
}


/* =====================================================
   2️⃣ GPA / CGPA FILTER
===================================================== */
if(isset($_POST['view_gpa'])){

echo "<h4>Semester $sem – GPA & CGPA</h4>";

/* ---------- SEM GPA ---------- */
$semQ = mysqli_query($conn,"
SELECT e.student_id, st.student_name, e.grade, s.credits
FROM end_exam_results e
JOIN subjects s ON s.subject_code = e.subject_code
JOIN students st ON st.student_id = e.student_id
WHERE s.course_code='$course'
  AND e.semester_number='$sem'
  AND e.academic_year='$year'
  AND e.result='PASS'
  AND s.credits > 0
");

$semester = [];
while($r=mysqli_fetch_assoc($semQ)){
$gp = gradePoint($r['grade']);

$semester[$r['student_id']]['name'] = $r['student_name'];
$semester[$r['student_id']]['points'] =
($semester[$r['student_id']]['points'] ?? 0) + ($gp * $r['credits']);
$semester[$r['student_id']]['credits'] =
($semester[$r['student_id']]['credits'] ?? 0) + $r['credits'];
}

/* ---------- CGPA ---------- */
$cgpaQ = mysqli_query($conn,"
SELECT e.student_id, e.grade, s.credits
FROM end_exam_results e
JOIN subjects s ON s.subject_code = e.subject_code
WHERE s.course_code='$course'
  AND e.semester_number <= '$sem'
  AND e.academic_year <= '$year'
  AND e.result='PASS'
  AND s.credits > 0
");

$cgpa = [];
while($r=mysqli_fetch_assoc($cgpaQ)){
$gp = gradePoint($r['grade']);

$cgpa[$r['student_id']]['points'] =
($cgpa[$r['student_id']]['points'] ?? 0) + ($gp * $r['credits']);
$cgpa[$r['student_id']]['credits'] =
($cgpa[$r['student_id']]['credits'] ?? 0) + $r['credits'];
}
 
echo "<table>
<tr>
<th>Student ID</th>
<th>Name</th>
<th>Semester Credits</th>
<th>GPA</th>
<th>Total Credits</th>
<th>CGPA</th>
</tr>";

foreach($semester as $sid=>$data){

$name = $data['name'];
$semCredits = $data['credits'];
$gpaVal = ($semCredits > 0)
    ? round($data['points'] / $semCredits, 2)
    : 0;


$totalCredits = $cgpa[$sid]['credits'] ?? 0;
$cgpaVal = ($totalCredits > 0)
? round($cgpa[$sid]['points'] / $totalCredits, 2)
: 0;

echo "<tr>
<td>$sid</td>
<td>$name</td>
<td>$semCredits</td>
<td>$gpaVal</td>
<td>$totalCredits</td>
<td>$cgpaVal</td>
</tr>";
}
echo "</table>";
}
?>

</div>
</body>
</html>
