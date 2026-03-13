<?php
include("../includes/auth.php");
include("../includes/db.php");

if($_SESSION['user_type']!='Admin') exit("Access Denied");

$admin_id = $_SESSION['user_id'];

/* ========= CREATE FORM ========= */
/* ========= CREATE FORM ========= */
if(isset($_POST['save_form'])){

    $survey_form_id = mysqli_real_escape_string($conn,$_POST['survey_form_id']);

    // Check duplicate form id
    $check = mysqli_query($conn,"
    SELECT 1 FROM survey_questions 
    WHERE survey_form_id='$survey_form_id'
    ");

    if(mysqli_num_rows($check)>0){
        echo "<script>alert('Survey Form ID already exists. Use different ID');</script>";
    }else{

        foreach($_POST['question'] as $i => $q){

            $question = mysqli_real_escape_string($conn,$q);
            $o1 = mysqli_real_escape_string($conn,$_POST['option1'][$i]);
            $o2 = mysqli_real_escape_string($conn,$_POST['option2'][$i]);
            $o3 = mysqli_real_escape_string($conn,$_POST['option3'][$i]);
            $o4 = mysqli_real_escape_string($conn,$_POST['option4'][$i]);
            $o5 = mysqli_real_escape_string($conn,$_POST['option5'][$i]);

            $order = $i+1;

            mysqli_query($conn,"INSERT INTO survey_questions
            (survey_form_id,question_text,question_order,option_1,option_2,option_3,option_4,option_5,created_by)
            VALUES
            ('$survey_form_id','$question','$order','$o1','$o2','$o3','$o4','$o5','$admin_id')");
        }

        echo "<script>alert('Survey Form Created');window.location='admin_create_survey.php';</script>";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
<title>Create Survey Form</title>
<style>
body{font-family:Arial;background:#f4f6f9}
.container{width:90%;margin:auto}
.card{background:#fff;padding:20px;margin-top:20px;border-radius:8px;box-shadow:0 0 10px #ccc}
input,textarea{width:100%;padding:8px;margin:5px 0}
button{padding:8px 15px;border:none;border-radius:5px;cursor:pointer}
.add-btn{background:#28a745;color:#fff}
.remove-btn{background:#dc3545;color:#fff}
.save-btn{background:#007bff;color:#fff}
.question-block{border:1px solid #ddd;padding:15px;margin-top:15px;border-radius:5px}
a{text-decoration:none;color:#007bff;font-weight:bold}
</style>
</head>

<body>
<div class="container">

<!-- FORM BUILDER -->
<div class="card">
<h2>Create Survey Form</h2>

<form method="POST">

<label>Survey Form ID</label>
<input type="number" name="survey_form_id" required placeholder="Enter Form ID (Example: 101)">

<div id="question_container">

<!-- FIRST QUESTION -->
<div class="question-block">
<label>Question 1</label>
<textarea name="question[]" required></textarea>

<input type="text" name="option1[]" placeholder="Option 1 (Required)" required>
<input type="text" name="option2[]" placeholder="Option 2 (Required)" required>
<input type="text" name="option3[]" placeholder="Option 3">
<input type="text" name="option4[]" placeholder="Option 4">
<input type="text" name="option5[]" placeholder="Option 5">
</div>

</div>

<br>
<button type="button" class="add-btn" onclick="addQuestion()">Add Question</button>
<br><br>
<button type="submit" name="save_form" class="save-btn">Save Form</button>

</form>
</div>

<!-- CREATED FORMS LIST -->
<div class="card">
<h3>Created Survey Forms</h3>

<table border="1" width="100%" cellpadding="8">
<tr>
<th>Survey Form ID</th>
<th>Total Questions</th>
</tr>

<?php
$result = mysqli_query($conn,"
SELECT survey_form_id, COUNT(*) as total
FROM survey_questions
GROUP BY survey_form_id
ORDER BY survey_form_id DESC
");

while($row=mysqli_fetch_assoc($result)){
echo "<tr>
<td><a href='admin_view_form.php?form_id={$row['survey_form_id']}'>
{$row['survey_form_id']}
</a></td>
<td>{$row['total']}</td>
</tr>";
}
?>

</table>
</div>

</div>

<script>
function addQuestion(){
    let container = document.getElementById("question_container");

    let div = document.createElement("div");
    div.classList.add("question-block");

    div.innerHTML = `
    <label>New Question</label>
    <textarea name="question[]" required></textarea>

    <input type="text" name="option1[]" placeholder="Option 1 (Required)" required>
    <input type="text" name="option2[]" placeholder="Option 2 (Required)" required>
    <input type="text" name="option3[]" placeholder="Option 3">
    <input type="text" name="option4[]" placeholder="Option 4">
    <input type="text" name="option5[]" placeholder="Option 5">

    <button type="button" class="remove-btn" onclick="this.parentElement.remove()">Remove</button>
    `;

    container.appendChild(div);
}
</script>

</body>
</html>