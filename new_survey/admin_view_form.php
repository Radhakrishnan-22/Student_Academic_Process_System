<?php
include("../includes/auth.php");
include("../includes/db.php");

if($_SESSION['user_type']!='Admin') exit("Access Denied");

if(!isset($_GET['form_id'])){
    die("Form ID Missing");
}

$form_id = mysqli_real_escape_string($conn,$_GET['form_id']);

$result = mysqli_query($conn,"
SELECT * FROM survey_questions
WHERE survey_form_id='$form_id'
ORDER BY question_order
");

if(mysqli_num_rows($result)==0){
    die("No questions found for this form");
}

echo "<h2>Survey Form ID: $form_id</h2>";

while($row=mysqli_fetch_assoc($result)){
echo "<div style='border:1px solid #ccc;padding:12px;margin:10px 0'>";
echo "<b>Q{$row['question_order']}. {$row['question_text']}</b><br><br>";

echo "1. {$row['option_1']}<br>";
echo "2. {$row['option_2']}<br>";

if(!empty($row['option_3'])) echo "3. {$row['option_3']}<br>";
if(!empty($row['option_4'])) echo "4. {$row['option_4']}<br>";
if(!empty($row['option_5'])) echo "5. {$row['option_5']}<br>";

echo "</div>";
}
?>