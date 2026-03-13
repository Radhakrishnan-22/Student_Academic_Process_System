<?php
include("../includes/auth.php");
include("../includes/db.php");

if ($_SESSION['user_type'] !== 'Admin') exit("Unauthorized");

/* ================= GET FILTER VALUES ================= */
$course   = $_GET['course']   ?? '';
$semester = $_GET['semester'] ?? '';
$year     = $_GET['year']     ?? '';

/* ================= DROPDOWN DATA ================= */
$courses = $conn->query("SELECT course_code, course_name FROM courses ORDER BY course_code");
$years   = $conn->query("SELECT DISTINCT academic_year FROM academic_periods ORDER BY academic_year DESC");

/* ================= BUILD QUERY ================= */
$sql = "
SELECT scl.*, s.course_code
FROM student_centric_learning scl
JOIN students s ON s.student_id = scl.student_id
WHERE 1=1
";

if ($course != '') {
    $sql .= " AND s.course_code = '".$conn->real_escape_string($course)."'";
}

if ($semester != '') {
    $sql .= " AND scl.semester_number = ".(int)$semester;
}

if ($year != '') {
    $sql .= " AND scl.academic_year = '".$conn->real_escape_string($year)."'";
}

$sql .= " ORDER BY scl.created_at DESC";

$res = $conn->query($sql);
?>

<!DOCTYPE html>
<html>
<head>
<title>Admin View All Activities</title>

<style>
body{font-family:Arial;background:#F4F6FF;padding:20px}
.card{background:white;padding:20px;border-radius:10px;box-shadow:0 4px 10px rgba(0,0,0,.05)}
h2{color:#4F46E5}
.filters{margin-bottom:15px}
select,button{padding:6px;border:1px solid #ccc;border-radius:5px;margin-right:5px}
button{background:#4F46E5;color:white;border:none}
table{width:100%;border-collapse:collapse;margin-top:10px}
th{background:#4F46E5;color:white;padding:8px}
td{padding:8px;border-bottom:1px solid #eee;text-align:center}
tr:hover{background:#F1F5FF}
.badge{padding:4px 8px;border-radius:5px;color:white;font-size:12px}
.req{background:#F59E0B}
.verified{background:#16A34A}
.rejected{background:#DC2626}
a.btn{padding:5px 8px;border-radius:4px;text-decoration:none;color:white;font-size:13px}
.view{background:#4F46E5}
</style>
</head>

<body>

<div class="card">
<h2>Student Cetric Learning Activities</h2>

<!-- ================= FILTER FORM ================= -->
<form method="get" class="filters">

<select name="course">
<option value="">All Courses</option>
<?php while($c=$courses->fetch_assoc()){ ?>
<option value="<?= $c['course_code'] ?>" <?= ($course==$c['course_code'])?'selected':'' ?>>
<?= $c['course_code'] ?> - <?= htmlspecialchars($c['course_name']) ?>
</option>
<?php } ?>
</select>

<select name="semester">
<option value="">All Semesters</option>
<?php for($i=1;$i<=6;$i++){ ?>
<option value="<?= $i ?>" <?= ($semester==$i)?'selected':'' ?>>
Semester <?= $i ?>
</option>
<?php } ?>
</select>

<select name="year">
<option value="">All Academic Years</option>
<?php while($y=$years->fetch_assoc()){ ?>
<option value="<?= $y['academic_year'] ?>" <?= ($year==$y['academic_year'])?'selected':'' ?>>
<?= $y['academic_year'] ?>
</option>
<?php } ?>
</select>

<button type="submit">Filter</button>

</form>

<table>
<tr>
<th>Student</th>
<th>Course</th>
<th>Faculty Assigned</th>
<th>Title</th>
<th>Type</th>
<th>Semester</th>
<th>Year</th>
<th>Status</th>
<th>Verified By</th>
<th>Verified Date</th>
<th>Learning Source</th>
<th>Certificate</th>
</tr>

<?php while($row=$res->fetch_assoc()){ 

$statusClass="req";
if($row['status']=="Verified") $statusClass="verified";
if($row['status']=="Rejected") $statusClass="rejected";

/* ---------- Learning Source FULL LINK ---------- */
$source = trim($row['learning_source']);
$link = "";
if(!empty($source)){
    if(!preg_match("~^(?:f|ht)tps?://~i",$source)){
        $source = "https://".$source;
    }
    $link = $source;
}

$certPath = "../student_centric/uploads/certificates/" . $row['certificate_file'];
?>

<tr>
<td><?= htmlspecialchars($row['student_id']) ?></td>
<td><?= htmlspecialchars($row['course_code']) ?></td>
<td><?= htmlspecialchars($row['faculty_id']) ?></td>
<td><?= htmlspecialchars($row['activity_title']) ?></td>
<td><?= htmlspecialchars($row['activity_type']) ?></td>
<td><?= $row['semester_number'] ?></td>
<td><?= $row['academic_year'] ?></td>

<td><span class="badge <?= $statusClass ?>"><?= $row['status'] ?></span></td>

<td><?= $row['verified_by'] ?: '-' ?></td>

<td><?= $row['verified_at'] ? date("d-M-Y h:i A", strtotime($row['verified_at'])) : '-' ?></td>

<td>
<?php if($link){ ?>
<a href="<?= htmlspecialchars($link) ?>" target="_blank">
<?= htmlspecialchars($row['learning_source']) ?>
</a>
<?php } else echo "-"; ?>
</td>

<td>
<?php if(!empty($row['certificate_file']) && file_exists($certPath)){ ?>
<a class="btn view" target="_blank" href="<?= htmlspecialchars($certPath) ?>">View</a>
<?php } else echo "Missing"; ?>
</td>
</tr>

<?php } ?>

</table>
</div>

</body>
</html>
