<?php
include("../includes/auth.php");
include("../includes/db.php");

if ($_SESSION['user_type'] !== 'Admin') {
    header("Location: ../login.php");
    exit;
}

/* =====================
   FETCH & SANITIZE INPUT
===================== */
$course_code     = trim($_POST['course_code'] ?? '');
$academic_year   = trim($_POST['academic_year'] ?? '');
$semester_number = (int)($_POST['semester_number'] ?? 0);
$subject_code    = trim($_POST['subject_code'] ?? '');
$class_mode      = trim($_POST['class_mode'] ?? '');
$day             = trim($_POST['day'] ?? '');
$start_period    = (int)($_POST['start_period'] ?? 0);
$end_period      = (int)($_POST['end_period'] ?? 0);
$batch           = trim($_POST['batch'] ?? 'ALL');
$room_no         = trim($_POST['room_no'] ?? '');

/* =====================
   BASIC VALIDATION
===================== */
if (
    !$course_code || !$academic_year || !$semester_number ||
    !$subject_code || !$class_mode || !$day ||
    !$start_period || !$end_period || !$room_no
) {
    die("❌ Missing required fields");
}

if ($start_period > $end_period) {
    die("❌ Start period cannot be greater than end period");
}

/* =====================
   CHECK CLASS MODE RULE
===================== */
if ($class_mode === 'Theory' && $batch !== 'ALL') {
    die("❌ Theory classes must have batch = ALL");
}

if ($class_mode === 'Lab' && !in_array($batch, ['A','B'])) {
    die("❌ Lab classes must have batch A or B");
}

/* =====================
   VALIDATE FOREIGN KEYS
===================== */

function exists($conn, $query) {
    $res = mysqli_query($conn, $query);
    return mysqli_num_rows($res) > 0;
}

if (!exists($conn, "SELECT 1 FROM courses WHERE course_code='$course_code'"))
    die("❌ Invalid course");

if (!exists($conn, "
    SELECT 1 FROM academic_periods
    WHERE academic_year='$academic_year'
    AND semester_number=$semester_number
"))
    die("❌ Academic year & semester not configured");

if (!exists($conn, "SELECT 1 FROM subjects WHERE subject_code='$subject_code'"))
    die("❌ Invalid subject");

/* =====================
   GET FACULTY
===================== */
$fq = mysqli_query($conn, "
    SELECT faculty_id
    FROM faculty_subjects
    WHERE subject_code='$subject_code'
      AND academic_year='$academic_year'
      AND semester_number=$semester_number
      AND status='Active'
    LIMIT 1
");

if (mysqli_num_rows($fq) == 0) {
    die("❌ No faculty assigned to this subject");
}

$f = mysqli_fetch_assoc($fq);
$faculty_id = $f['faculty_id'];

if (!exists($conn, "SELECT 1 FROM faculty WHERE faculty_id='$faculty_id'"))
    die("❌ Invalid faculty");

/* =====================
   PREPARE INSERT
===================== */
$stmt = $conn->prepare("
    INSERT INTO class_timetable
    (
        course_code,
        academic_year,
        semester_number,
        subject_code,
        faculty_id,
        day,
        period_number,
        class_mode,
        batch,
        room_no
    )
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
");

/* =====================
   PERIOD LOOP
===================== */
for ($p = $start_period; $p <= $end_period; $p++) {

    /* ===== CLASH CHECK ===== */
    $clash_stmt = $conn->prepare("
        SELECT 1
        FROM class_timetable
        WHERE course_code=?
          AND academic_year=?
          AND semester_number=?
          AND day=?
          AND period_number=?
          AND batch=?
    ");

    $clash_stmt->bind_param(
        "ssisis",
        $course_code,
        $academic_year,
        $semester_number,
        $day,
        $p,
        $batch
    );

    $clash_stmt->execute();
    $clash_result = $clash_stmt->get_result();

    if ($clash_result->num_rows > 0) {
        die("❌ Clash detected on $day Period $p");
    }

    /* ===== INSERT ===== */
    $stmt->bind_param(
        "ssisssisss",
        $course_code,
        $academic_year,
        $semester_number,
        $subject_code,
        $faculty_id,
        $day,
        $p,
        $class_mode,
        $batch,
        $room_no
    );

    if (!$stmt->execute()) {
        die("❌ Insert failed: " . $stmt->error);
    }
}

/* =====================
   SUCCESS
===================== */
header("Location: admin_timetable.php?success=1");
exit;
?>