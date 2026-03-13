<?php
include("../includes/auth.php");
include("../includes/db.php");

if($_SESSION['user_type']!='Admin') exit("Access Denied");

$msg="";

/* ================= SAVE TEMPLATE FORM ================= */
if(isset($_POST['save'])){

    $title = mysqli_real_escape_string($conn,$_POST['survey_title']);
    $admin = $_SESSION['user_id'];

    mysqli_query($conn,"SET FOREIGN_KEY_CHECKS=0");

    mysqli_query($conn,"
    DELETE FROM survey_master
    WHERE survey_title='$title'
    AND course_code='0'
    AND academic_year='0000-0000'
    AND semester_number=0
    AND subject_code='0'
    AND faculty_id='0'
    ");

    foreach($_POST['question_text'] as $i=>$qtext){

    $qid   = $i+1;
    $qtext = mysqli_real_escape_string($conn,$qtext);
    $qtype = $_POST['question_type'][$i];

    /* ===== TEXT ===== */
    if($qtype=="text"){
        mysqli_query($conn,"
        INSERT INTO survey_master
        (survey_type,survey_title,course_code,academic_year,semester_number,
         subject_code,faculty_id,question_id,question_text,question_type,
         option_value,option_text,created_by)
        VALUES
        ('Template','$title','0','0000-0000',0,'0','0',
         '$qid','$qtext','text',0,'TEXT','$admin')
        ");
    }

    /* ===== YES / NO ===== */
    elseif($qtype=="yesno"){
        $opts=[1=>"Yes",2=>"No"];
        foreach($opts as $val=>$txt){
            mysqli_query($conn,"
            INSERT INTO survey_master
            (survey_type,survey_title,course_code,academic_year,semester_number,
             subject_code,faculty_id,question_id,question_text,question_type,
             option_value,option_text,created_by)
            VALUES
            ('Template','$title','0','0000-0000',0,'0','0',
             '$qid','$qtext','yesno','$val','$txt','$admin')
            ");
        }
    }

    /* ===== MULTIPLE CHOICE ===== */
    elseif($qtype=="mcq"){

        $optKey = "mcq_option_".($i+1);

        if(isset($_POST[$optKey])){
            foreach($_POST[$optKey] as $k=>$opt){

                $opt = trim($opt);
                if($opt=="") continue;

                $val = $k + 1;
                $opt = mysqli_real_escape_string($conn,$opt);

                mysqli_query($conn,"
                INSERT INTO survey_master
                (survey_type,survey_title,course_code,academic_year,semester_number,
                 subject_code,faculty_id,question_id,question_text,question_type,
                 option_value,option_text,created_by)
                VALUES
                ('Template','$title','0','0000-0000',0,'0','0',
                 '$qid','$qtext','mcq','$val','$opt','$admin')
                ");
            }
        }
    }

    /* ===== RATING ===== */
    else{
        $opts=["Poor","Average","Good","Very Good","Excellent"];
        foreach($opts as $k=>$txt){
            $val=$k+1;
            mysqli_query($conn,"
            INSERT INTO survey_master
            (survey_type,survey_title,course_code,academic_year,semester_number,
             subject_code,faculty_id,question_id,question_text,question_type,
             option_value,option_text,created_by)
            VALUES
            ('Template','$title','0','0000-0000',0,'0','0',
             '$qid','$qtext','rating','$val','$txt','$admin')
            ");
        }
    }
}

    mysqli_query($conn,"SET FOREIGN_KEY_CHECKS=1");
    $msg="Survey Form Created Successfully!";
}

/* LOAD TEMPLATE FORMS */
$forms = mysqli_query($conn,"
SELECT DISTINCT survey_title
FROM survey_master
WHERE course_code='0'
AND academic_year='0000-0000'
AND semester_number=0
ORDER BY survey_title
");
?>

<!DOCTYPE html>
<html>
<head>
<title>Create Survey Form</title>

<style>
body{background:#F8FAFC;font-family:Segoe UI;padding:30px}
.card{background:#fff;padding:20px;border-radius:10px;border:1px solid #E5E7EB;max-width:750px;margin:auto;margin-bottom:20px}
.input{width:100%;padding:10px;border:1px solid #E5E7EB;border-radius:6px;margin-top:5px}
.btn{padding:11px;border:none;border-radius:6px;margin-top:10px;cursor:pointer;width:100%;font-weight:600}
.primary{background:#4F46E5;color:#fff}
.secondary{background:#E5E7EB}
.removeQ{margin-top:10px;background:#DC2626;color:#fff;border:none;padding:6px 12px;border-radius:6px;cursor:pointer}
.qcard{border:1px solid #E5E7EB;border-radius:10px;padding:15px;margin-bottom:15px;background:#fff}
.option{display:flex;align-items:center;margin-bottom:6px}
.option input[type=text]{flex:1;margin-left:8px;padding:7px;border:1px solid #E5E7EB;border-radius:6px}
.removeOpt{margin-left:6px;color:#DC2626;cursor:pointer}
.addOpt{color:#2563EB;cursor:pointer;font-size:13px}
.list-item{padding:10px;border:1px solid #E5E7EB;margin-bottom:6px;border-radius:6px;background:#F9FAFB;cursor:pointer;color:#4F46E5;font-weight:600}
.alert{background:#ECFDF5;color:#16A34A;padding:10px;border-radius:6px;margin-bottom:10px}
</style>

<script>
let qIndex=0;

function addQuestion(){
qIndex++;
let html=`
<div class="qcard">

<b>Question ${qIndex}</b>
<input class="input" name="question_text[]" placeholder="Enter question" required>

<br><br>

<select class="input" name="question_type[]" onchange="changeType(this,${qIndex})">
<option value="rating">Rating</option>
<option value="yesno">Yes/No</option>
<option value="text">Text</option>
<option value="mcq">Multiple Choice</option>
</select>

<div id="optBox${qIndex}" style="margin-top:8px"></div>

<button type="button" class="removeQ" onclick="this.closest('.qcard').remove()">🗑 Remove Question</button>

</div>`;
document.getElementById("qbox").insertAdjacentHTML("beforeend",html);
}

function changeType(sel,id){
let box=document.getElementById("optBox"+id);
box.innerHTML="";

if(sel.value=="text") return;

if(sel.value=="yesno"){
box.innerHTML=`<div class="option"><input type=radio disabled> Yes</div>
<div class="option"><input type=radio disabled> No</div>`;
return;
}

if(sel.value=="rating"){
["Poor","Average","Good","Very Good","Excellent"].forEach(o=>{
box.innerHTML+=`<div class="option"><input type=radio disabled> ${o}</div>`;
});
return;
}

if(sel.value=="mcq"){
addOption(id,"Option 1");
addOption(id,"Option 2");
box.innerHTML+=`<div class="addOpt" onclick="addOption(${id})">+ Add option</div>
<div class="addOpt" onclick="addOption(${id},'Other')">+ Add "Other"</div>`;
}
}

function addOption(qid,text=""){
let box=document.getElementById("optBox"+qid);
let div=document.createElement("div");
div.className="option";
div.innerHTML=`<input type=radio disabled>
<input type=text name="mcq_option_${qid}[]" value="${text}">
<span class="removeOpt" onclick="this.parentElement.remove()">✖</span>`;
box.insertBefore(div,box.lastElementChild);
}

function toggleForm(id){
let el=document.getElementById(id);
el.style.display=(el.style.display=="block")?"none":"block";
}
</script>

</head>
<body>

<div class="card">
<h2>Create Survey Form</h2>
<?php if($msg){ ?><div class="alert"><?= $msg ?></div><?php } ?>

<form method="POST">
Survey Title:
<input class="input" name="survey_title" required>

<h3>Questions</h3>
<div id="qbox"></div>

<button type="button" class="btn secondary" onclick="addQuestion()">+ Add Question</button>
<button class="btn primary" name="save">Save Survey Form</button>
</form>
</div>

<div class="card">
<h3>Created Forms</h3>

<?php while($f=mysqli_fetch_assoc($forms)){
$title=$f['survey_title'];
$id="form".md5($title);
?>

<div class="list-item" onclick="toggleForm('<?= $id ?>')">
<?= $title ?>
</div>

<div id="<?= $id ?>" style="display:none;margin-top:10px">

<?php
$q=mysqli_query($conn,"
SELECT DISTINCT question_id,question_text,question_type
FROM survey_master
WHERE survey_title='$title'
AND course_code='0'
ORDER BY question_id
");

while($row=mysqli_fetch_assoc($q)){
echo "<b>{$row['question_id']}. {$row['question_text']}</b><br>";

if($row['question_type']=="text"){
echo "<input class='input' disabled placeholder='Text answer'>";
}else{
$opts=mysqli_query($conn,"
SELECT option_text FROM survey_master
WHERE survey_title='$title'
AND question_id='{$row['question_id']}'
AND question_type='{$row['question_type']}'
ORDER BY option_value
");
while($o=mysqli_fetch_assoc($opts)){
echo "<label><input type=radio disabled> {$o['option_text']}</label><br>";
}
}
echo "<hr>";
}
?>

</div>

<?php } ?>
</div>

</body>
</html>
