<?php
include("../includes/auth.php");
include("../includes/db.php");

if ($_SESSION['user_type'] !== 'Admin') {
    header("Location: ../login.php");
    exit;
}

$course_code = $_GET['course_code'] ?? '';
$semester    = $_GET['semester_number'] ?? '';
$academic_year = $_GET['academic_year'] ?? '';

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename=monthly_attendance_report.csv');

$output = fopen('php://output', 'w');

/* HEADER */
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
    "Percentage",
    "Signature"
]);

/* GET LAST 5 MONTHS */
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

$months = array_reverse($months);

/* GET STUDENTS */
$students = mysqli_query($conn,"
SELECT student_id, student_name, dob
FROM students
ORDER BY student_name
");

$serial = 1;

while($stu=mysqli_fetch_assoc($students)){

    $student_id = $stu['student_id'];

    $monthly_hours = [];
    $total_present = 0;
    $total_working = 0;

    foreach($months as $month){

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

        $total = mysqli_fetch_assoc(mysqli_query($conn,"
        SELECT COUNT(*) AS cnt
        FROM attendance
        WHERE student_id='$student_id'
        AND course_code='$course_code'
        AND semester_number='$semester'
        AND academic_year='$academic_year'
        AND DATE_FORMAT(class_date,'%Y-%m')='$month'
        "))['cnt'];

        $monthly_hours[] = $present;

        $total_present += $present;
        $total_working += $total;
    }

    while(count($monthly_hours) < 5){
        $monthly_hours[] = 0;
    }

    $percent = $total_working > 0
        ? round(($total_present / $total_working) * 100, 2)
        : 0;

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
        $total_present,
        $total_working,
        $percent,
        ""
    ]);
}

fclose($output);
exit;
?>
