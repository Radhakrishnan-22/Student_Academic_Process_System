<?php
include("../includes/auth.php");
include("../includes/db.php");

if ($_SESSION['user_type'] !== 'Admin') {
    header("Location: ../login.php");
    exit;
}

/* =========================
   SETTINGS
========================= */

/* 1 PERIOD = 1 HOUR (change if needed) */
$hours_per_period = 1;

/* GET FILTER */
$course_code = $_GET['course_code'] ?? '';
$semester    = $_GET['semester_number'] ?? '';
$academic_year = $_GET['academic_year'] ?? '';

if(!$course_code || !$semester || !$academic_year){
    die("Please pass course_code, semester_number, academic_year in URL");
}

/* =========================
   CSV HEADER
========================= */

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename=university_attendance_report.csv');

$output = fopen('php://output', 'w');

/* CSV TITLE */
fputcsv($output, [
    "Course: $course_code",
    "Semester: $semester",
    "Academic Year: $academic_year"
]);

/* TABLE HEADER */
fputcsv($output, [
    "S.No",
    "Reg No",
    "Name",
    "DOB",
    "HrsP1",
    "HrsP2",
    "HrsP3",
    "HrsP4",
    "HrsP5",
    "HoursP",
    "HoursT",
    "Percent",
    "Signature of Student"
]);

/* =========================
   GET LAST 5 MONTHS LIST
========================= */

$months = [];
$m = mysqli_query($conn,"
SELECT DISTINCT DATE_FORMAT(class_date,'%Y-%m') AS m
FROM attendance
WHERE course_code='$course_code'
AND semester_number='$semester'
AND academic_year='$academic_year'
ORDER BY m DESC
LIMIT 5
");

while($row=mysqli_fetch_assoc($m)){
    $months[] = $row['m'];
}

$months = array_reverse($months); // oldest → newest

/* =========================
   GET STUDENTS
========================= */

$students = mysqli_query($conn,"
SELECT student_id, student_name, dob
FROM students
WHERE course_code='$course_code'
ORDER BY student_name
");

$serial = 1;

while($stu=mysqli_fetch_assoc($students)){

    $student_id = $stu['student_id'];

    $monthly_hours = [];
    $total_present_hours = 0;
    $total_working_hours = 0;

    foreach($months as $month){

        /* PRESENT HOURS */
        $present = mysqli_fetch_assoc(mysqli_query($conn,"
        SELECT COUNT(*) AS cnt
        FROM attendance
        WHERE student_id='$student_id'
        AND course_code='$course_code'
        AND semester_number='$semester'
        AND academic_year='$academic_year'
        AND attendance_status='Present'
        AND DATE_FORMAT(class_date,'%Y-%m')='$month'
        "))['cnt'];

        /* TOTAL HOURS */
        $total = mysqli_fetch_assoc(mysqli_query($conn,"
        SELECT COUNT(*) AS cnt
        FROM attendance
        WHERE student_id='$student_id'
        AND course_code='$course_code'
        AND semester_number='$semester'
        AND academic_year='$academic_year'
        AND DATE_FORMAT(class_date,'%Y-%m')='$month'
        "))['cnt'];

        $present_hours = $present * $hours_per_period;
        $working_hours = $total * $hours_per_period;

        $monthly_hours[] = $present_hours;

        $total_present_hours += $present_hours;
        $total_working_hours += $working_hours;
    }

    $percent = $total_working_hours > 0
        ? round(($total_present_hours / $total_working_hours) * 100, 2)
        : 0;

    /* Fill missing months */
    while(count($monthly_hours) < 5){
        $monthly_hours[] = 0;
    }

    fputcsv($output, [
        $serial++,
        $stu['student_id'],
        $stu['student_name'],
        $stu['dob'],
        $monthly_hours[0],
        $monthly_hours[1],
        $monthly_hours[2],
        $monthly_hours[3],
        $monthly_hours[4],
        $total_present_hours,
        $total_working_hours,
        $percent,
        "" // signature blank
    ]);
}

fclose($output);
exit;
?>
