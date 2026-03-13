<?php
include("../includes/auth.php");
include("../includes/db.php");

if ($_SESSION['user_type'] !== 'Student') exit("Unauthorized");

$student_id = $_SESSION['user_id'];
$msg = "";
$error = "";

/* ---------- GET STUDENT COURSE ---------- */
$stu = $conn->prepare("SELECT course_code FROM students WHERE student_id=?");
$stu->bind_param("s", $student_id);
$stu->execute();
$course = $stu->get_result()->fetch_assoc()['course_code'];

/* ---------- FETCH COURSE FACULTY ---------- */
$fac = $conn->prepare("SELECT faculty_id FROM faculty WHERE course_code=?");
$fac->bind_param("s", $course);
$fac->execute();
$faculty = $fac->get_result();

/* ---------- GET VALID ACADEMIC PERIOD ---------- */
$period = $conn->query("
    SELECT academic_year, semester_number
    FROM academic_periods
    ORDER BY academic_year DESC, semester_number DESC
    LIMIT 1
")->fetch_assoc();

$academic_year = $period['academic_year'];
$semester      = $period['semester_number'];

/* ---------- FORM SUBMIT ---------- */
if (isset($_POST['submit_activity'])) {

    $activity_type  = trim($_POST['activity_type']);
    $title          = trim($_POST['activity_title']);
    $organizer      = trim($_POST['organizer']);
    $source         = trim($_POST['learning_source']);
    $event_level    = $_POST['event_level'];
    $mode           = $_POST['mode'];
    $start_date     = $_POST['start_date'];
    $end_date       = $_POST['end_date'];
    $place          = trim($_POST['place']);

    if ($start_date > $end_date) {
        $error = "End date must be after start date.";
    }

    $cert_file = NULL;
    $cert_type = NULL;

    if (!$error && !empty($_FILES['certificate']['name'])) {

        $allowed = ['pdf','jpg','png'];
        $file = $_FILES['certificate']['name'];
        $tmp  = $_FILES['certificate']['tmp_name'];
        $ext  = strtolower(pathinfo($file, PATHINFO_EXTENSION));

        if (!in_array($ext, $allowed)) {
            $error = "Only PDF/JPG/PNG allowed.";
        } else {
            $uploadDir = __DIR__ . "/uploads/certificates/";
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);

            $cert_file = time()."_".basename($file);
            $cert_type = strtoupper($ext);

            move_uploaded_file($tmp, $uploadDir.$cert_file);
        }
    }

    if (!$error) {

        $sql = "INSERT INTO student_centric_learning (
            student_id, faculty_id, academic_year, semester_number,
            activity_type, activity_title, organizer, learning_source,
            event_level, mode, start_date, end_date, place,
            certificate_file, certificate_file_type,
            status, certificate_status, certificate_uploaded_at
        ) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?, 'Requested','Uploaded',NOW())";

        $stmt = $conn->prepare($sql);
        $stmt->bind_param(
            "sssssssssssssss",
            $student_id,
            $_POST['faculty_id'],
            $academic_year,
            $semester,
            $activity_type,
            $title,
            $organizer,
            $source,
            $event_level,
            $mode,
            $start_date,
            $end_date,
            $place,
            $cert_file,
            $cert_type
        );

        if ($stmt->execute()) {
            $msg = "Activity submitted successfully.";
        } else {
            $error = "DB Error: " . $stmt->error;
        }
    }
}

/* ---------- FETCH MY DATA ---------- */
$res = $conn->query("
SELECT * FROM student_centric_learning
WHERE student_id='$student_id'
ORDER BY created_at DESC
");
?>

<!DOCTYPE html>
<html>
<head>
<title>Student Activity</title>

<style>
body{font-family:Arial;background:#F5F7FF;padding:20px}
.card{background:white;padding:20px;border-radius:10px;box-shadow:0 4px 10px rgba(0,0,0,.05);margin-bottom:20px}
h2,h3{color:#4F46E5}
input,select{width:100%;padding:8px;margin:6px 0;border:1px solid #ddd;border-radius:5px}
button{background:#4F46E5;color:white;border:none;padding:10px;border-radius:5px;cursor:pointer}
button:hover{background:#4338CA}
.success{color:#16A34A;font-weight:bold}
.error{color:#DC2626;font-weight:bold}
table{width:100%;border-collapse:collapse}
th{background:#4F46E5;color:white;padding:8px}
td{padding:8px;border-bottom:1px solid #eee;text-align:center}
.badge{padding:4px 8px;border-radius:5px;color:white;font-size:12px}
.req{background:#F59E0B}
.approved{background:#16A34A}
.rejected{background:#DC2626}
a.download{background:#4F46E5;color:white;padding:5px 8px;border-radius:4px;text-decoration:none}
</style>
</head>

<body>

<div class="card">
<h2>Submit Activity</h2>

<?php if($msg) echo "<p class='success'>$msg</p>"; ?>
<?php if($error) echo "<p class='error'>$error</p>"; ?>

<form method="post" enctype="multipart/form-data">

Faculty:
<select name="faculty_id" required>
<?php while($f=$faculty->fetch_assoc()){ ?>
<option value="<?= $f['faculty_id'] ?>"><?= $f['faculty_id'] ?></option>
<?php } ?>
</select>

Activity Type:<input name="activity_type" required>
Title:<input name="activity_title" required>
Organizer:<input name="organizer" required>
Learning Source:<input name="learning_source">

Event Level:
<select name="event_level">
<option>Intra-College</option>
<option>Inter-College</option>
<option>State</option>
<option>National</option>
<option>International</option>
</select>

Mode:
<select name="mode">
<option>Online</option>
<option>Offline</option>
<option>Hybrid</option>
</select>

Start Date:<input type="date" name="start_date" required>
End Date:<input type="date" name="end_date" required>
Place:<input name="place">

Certificate:<input type="file" name="certificate" required><br><br>

<button name="submit_activity">Submit Activity</button>
</form>
</div>

<div class="card">
<h3>My Activities</h3>

<table>
<tr>
<th>Title</th>
<th>Type</th>
<th>Organizer</th>
<th>Level</th>
<th>Mode</th>
<th>Dates</th>
<th>Status</th>
<th>Certificate</th>
</tr>

<?php while($row=$res->fetch_assoc()){ 

$statusClass="req";
if($row['status']=="Approved") $statusClass="approved";
if($row['status']=="Rejected") $statusClass="rejected";

?>

<tr>
<td><?= $row['activity_title'] ?></td>
<td><?= $row['activity_type'] ?></td>
<td><?= $row['organizer'] ?></td>
<td><?= $row['event_level'] ?></td>
<td><?= $row['mode'] ?></td>
<td><?= $row['start_date'] ?> → <?= $row['end_date'] ?></td>
<td><span class="badge <?= $statusClass ?>"><?= $row['status'] ?></span></td>

<td>
<?php if($row['certificate_file']){ ?>
<a class="download" href="uploads/certificates/<?= $row['certificate_file'] ?>" target="_blank">Download</a>
<?php } else { echo "No File"; } ?>
</td>

</tr>
<?php } ?>

</table>
</div>

</body>
</html>
