<?php
include("../includes/auth.php");
include("../includes/db.php");

if($_SESSION['user_type'] != 'Admin') exit("Access Denied");

/* ================= SAVE SURVEY ================= */
if(isset($_POST['save'])){

    $title = mysqli_real_escape_string($conn,$_POST['survey_title']);
    $created_by = $_SESSION['user_id'];

    // Prevent duplicate survey title
    $chk = mysqli_fetch_assoc(mysqli_query($conn,"
        SELECT survey_title FROM survey_master
        WHERE survey_title='$title'
        AND course_code IS NULL
        LIMIT 1
    "));

    if($chk){
        $msg="Survey title already exists!";
    } else {

        $questions = $_POST['question'];
        $opt1 = $_POST['opt1'];
        $opt2 = $_POST['opt2'];
        $opt3 = $_POST['opt3'];
        $opt4 = $_POST['opt4'];
        $opt5 = $_POST['opt5'];

        for($i=0;$i<count($questions);$i++){

            if(trim($questions[$i])=="") continue;

            $q  = mysqli_real_escape_string($conn,$questions[$i]);
            $o1 = mysqli_real_escape_string($conn,$opt1[$i]);
            $o2 = mysqli_real_escape_string($conn,$opt2[$i]);
            $o3 = mysqli_real_escape_string($conn,$opt3[$i] ?? "");
            $o4 = mysqli_real_escape_string($conn,$opt4[$i] ?? "");
            $o5 = mysqli_real_escape_string($conn,$opt5[$i] ?? "");
            $order = $i+1;

            mysqli_query($conn,"
            INSERT INTO survey_master(
                survey_title, survey_type, created_by,
                question_text, question_order,
                option_1, option_2, option_3, option_4, option_5,
                course_code, academic_year, semester_number,
                subject_code, faculty_id, status
            ) VALUES(
                '$title', 'Subject', '$created_by',
                '$q', '$order',
                '$o1', '$o2',
                ".($o3==""?"NULL":"'".$o3."'").",
                ".($o4==""?"NULL":"'".$o4."'").",
                ".($o5==""?"NULL":"'".$o5."'").",
                NULL, NULL, NULL,
                NULL, NULL, 'Active'
            )");
        }

        $msg="Survey Created Successfully!";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
<title>Create Survey</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
body{background:#f4f6f9;}
.card{border-radius:14px;}
.question-box{background:#f8f9fa;padding:15px;border-radius:10px;margin-bottom:15px;position:relative;}
</style>
</head>

<body>
<div class="container mt-5">

<div class="card shadow-lg">
<div class="card-header bg-primary text-white">
<h4>Create Survey Form</h4>
</div>

<div class="card-body">

<?php if(isset($msg)) echo "<div class='alert alert-info'>$msg</div>"; ?>

<form method="post">

<div class="mb-3">
<label class="form-label">Survey Title</label>
<input type="text" name="survey_title" class="form-control" required>
</div>

<hr>
<h5>Questions</h5>

<div id="questions">

<div class="question-box">

<label>Question</label>
<input type="text" name="question[]" class="form-control mb-3" required>

<input type="text" name="opt1[]" class="form-control mb-2" placeholder="Option 1" required>
<input type="text" name="opt2[]" class="form-control mb-2" placeholder="Option 2" required>
<input type="text" name="opt3[]" class="form-control mb-2" placeholder="Option 3 (Optional)">
<input type="text" name="opt4[]" class="form-control mb-2" placeholder="Option 4 (Optional)">
<input type="text" name="opt5[]" class="form-control mb-2" placeholder="Option 5 (Optional)">

</div>

</div>

<div class="d-flex justify-content-between mt-3">
<button type="button" class="btn btn-outline-secondary" onclick="addQuestion()">+ Add Question</button>
<button type="submit" name="save" class="btn btn-success">Save Survey</button>
</div>

</form>
</div>
</div>

<!-- ================= CREATED SURVEYS ================= -->
<div class="card shadow mt-4">
<div class="card-header bg-dark text-white">
<h5>Created Surveys</h5>
</div>

<div class="card-body">

<?php
$res=mysqli_query($conn,"
SELECT DISTINCT survey_title 
FROM survey_master 
WHERE course_code IS NULL
ORDER BY survey_title
");

while($row=mysqli_fetch_assoc($res)){
?>

<div class="d-flex justify-content-between align-items-center border p-2 mb-2 rounded">

<span><b><?php echo $row['survey_title']; ?></b></span>

<form method="get" style="margin:0;">
<input type="hidden" name="view_survey" value="<?php echo $row['survey_title']; ?>">
<button class="btn btn-sm btn-primary">View Form</button>
</form>

</div>

<?php } ?>

</div>
</div>

<?php
/* ================= VIEW SURVEY ================= */
if(isset($_GET['view_survey'])){

$title = mysqli_real_escape_string($conn,$_GET['view_survey']);

echo "<div class='card shadow mt-4'>";
echo "<div class='card-header bg-primary text-white'>";
echo "<h5>Survey Form: $title</h5>";
echo "</div>";
echo "<div class='card-body'>";

$qry=mysqli_query($conn,"
SELECT * FROM survey_master
WHERE survey_title='$title'
AND course_code IS NULL
ORDER BY question_order
");

$no=1;

while($data=mysqli_fetch_assoc($qry)){

echo "<div class='mb-3'>";
echo "<b>Q$no. ".$data['question_text']."</b><br>";

for($i=1;$i<=5;$i++){
    if(!empty($data["option_$i"])){
        echo "• ".$data["option_$i"]."<br>";
    }
}

echo "</div>";
$no++;
}

echo "</div></div>";
}
?>

</div>

<script>
function addQuestion(){

let html = `
<div class="question-box position-relative">

<button type="button" 
class="btn btn-sm btn-danger position-absolute top-0 end-0 m-2"
onclick="removeQuestion(this)">✖</button>

<label>Question</label>
<input type="text" name="question[]" class="form-control mb-3" required>

<input type="text" name="opt1[]" class="form-control mb-2" placeholder="Option 1" required>
<input type="text" name="opt2[]" class="form-control mb-2" placeholder="Option 2" required>
<input type="text" name="opt3[]" class="form-control mb-2" placeholder="Option 3 (Optional)">
<input type="text" name="opt4[]" class="form-control mb-2" placeholder="Option 4 (Optional)">
<input type="text" name="opt5[]" class="form-control mb-2" placeholder="Option 5 (Optional)">

</div>
`;

document.getElementById("questions").insertAdjacentHTML("beforeend",html);
}

function removeQuestion(btn){
let total=document.querySelectorAll(".question-box").length;
if(total>1){
btn.closest(".question-box").remove();
}else{
alert("At least one question is required.");
}
}
</script>

</body>
</html>