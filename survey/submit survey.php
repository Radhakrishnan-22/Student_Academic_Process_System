<?php
include("../includes/auth.php");
include("../includes/db.php");

if ($_SESSION['user_type'] !== 'Student') exit("Access Denied");

$student_id = $_SESSION['user_id'];
$title      = $_POST['survey_title'];

$q = mysqli_query($conn,"
SELECT DISTINCT question_id FROM survey_master WHERE survey_title='$title'
");

while($row=mysqli_fetch_assoc($q)){

    $qid = $row['question_id'];
    $opt = $_POST["q_$qid"];

    mysqli_query($conn,"
    UPDATE survey_master
    SET
        student_id='$student_id',
        selected_option='$opt',
        submitted_at=NOW()
    WHERE
        survey_title='$title'
        AND question_id='$qid'
        AND option_value='$opt'
        AND student_id IS NULL
    ");
}

echo "<h3>Survey Submitted Successfully</h3>";
?>
