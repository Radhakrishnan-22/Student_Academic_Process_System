<?php
include("../includes/auth.php");
include("../includes/db.php");

if($_SESSION['user_type']!='Student') exit("Access Denied");

if(!isset($_GET['survey_id'])) die("Survey ID Missing");

$student_id = $_SESSION['user_id'];
$survey_id  = intval($_GET['survey_id']);

/* ===== GET SURVEY ===== */
$survey = mysqli_fetch_assoc(mysqli_query($conn,"
SELECT * FROM surveys WHERE survey_id='$survey_id'
"));
if(!$survey) die("Survey not found");

$form_id = $survey['survey_form_id'];

/* ===== CHECK ALREADY SUBMITTED ===== */
$check = mysqli_query($conn,"
SELECT 1 FROM survey_responses
WHERE survey_id='$survey_id'
AND student_id='$student_id'
");
if(mysqli_num_rows($check)>0){
    die("You have already submitted this survey.");
}

/* ===== SUBMIT ===== */
if(isset($_POST['submit'])){

    foreach($_POST['answer'] as $question_id => $answer){

        mysqli_query($conn,"
        INSERT INTO survey_responses
        (survey_id, survey_form_id, student_id, selected_option)
        VALUES
        ('$survey_id','$question_id','$student_id','$answer')
        ");
    }

    echo "<script>
    alert('Survey Submitted Successfully');
    window.location='student_survey.php';
    </script>";
    exit;
}
?>

<!DOCTYPE html>
<html>
<head>
<title>Fill Survey</title>
<style>
body{font-family:Arial;background:#f4f6f9}
.container{width:90%;margin:auto}
.card{background:#fff;padding:20px;margin-top:20px;border-radius:8px}
</style>
</head>
<body>
<div class="container">
<div class="card">

<h2><?php echo $survey['survey_title']; ?></h2>

<form method="POST">

<?php
$q=mysqli_query($conn,"
SELECT * FROM survey_questions
WHERE survey_form_id='$form_id'
ORDER BY question_order
");

while($row=mysqli_fetch_assoc($q)){

echo "<p><b>Q{$row['question_order']}. {$row['question_text']}</b></p>";

$options = [
$row['option_1'],
$row['option_2'],
$row['option_3'],
$row['option_4'],
$row['option_5']
];

foreach($options as $opt){
if(!empty($opt)){
echo "<label>
<input type='radio' name='answer[{$row['question_id']}]' value='$opt' required> $opt
</label><br>";
}
}
echo "<br>";
}
?>

<button type="submit" name="submit">Submit Survey</button>

</form>
</div>
</div>
</body>
</html>