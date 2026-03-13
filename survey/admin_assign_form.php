<?php
include("../includes/auth.php");
include("../includes/db.php");

if($_SESSION['user_type']!='Admin') exit("Access Denied");

/* ================= ASSIGN ================= */
if(isset($_POST['assign'])){

    $survey_title  = mysqli_real_escape_string($conn,$_POST['survey_title']);
    $survey_type   = $_POST['survey_type'];
    $course_code   = $_POST['course_code'];
    $academic_year = $_POST['academic_year'];
    $semester      = $_POST['semester_number'];
    $subject_code  = $_POST['subject_code'] ?? NULL;
    $faculty_id    = $_POST['faculty_id'] ?? NULL;

    if($survey_type=="Subject"){
        if(empty($subject_code) || empty($faculty_id)){
            $msg="Subject & Faculty required for Subject survey.";
        }
    }else{
        $subject_code=NULL;
        $faculty_id=NULL;
    }

    if(empty($msg)){

        /* ---------- Prevent Duplicate ---------- */
        $dup=mysqli_fetch_assoc(mysqli_query($conn,"
        SELECT 1 FROM survey_master
        WHERE survey_title='$survey_title'
        AND course_code='$course_code'
        AND academic_year='$academic_year'
        AND semester_number='$semester'
        AND IFNULL(subject_code,'')=IFNULL('$subject_code','')
        LIMIT 1
        "));

        if($dup){
            $msg="This survey already assigned!";
        }else{

            /* ---------- Copy Template ---------- */
            $template=mysqli_query($conn,"
            SELECT * FROM survey_master
            WHERE survey_title='$survey_title'
            AND course_code IS NULL
            ORDER BY question_order
            ");

            while($q=mysqli_fetch_assoc($template)){

                mysqli_query($conn,"
                INSERT INTO survey_master(
                    survey_title,survey_type,created_by,
                    question_text,question_order,
                    option_1,option_2,option_3,option_4,option_5,
                    course_code,academic_year,semester_number,
                    subject_code,faculty_id,assigned_date,status
                ) VALUES(
                    '".$q['survey_title']."','$survey_type','".$q['created_by']."',
                    '".$q['question_text']."','".$q['question_order']."',
                    '".$q['option_1']."','".$q['option_2']."',
                    ".($q['option_3']?"'".$q['option_3']."'":"NULL").",
                    ".($q['option_4']?"'".$q['option_4']."'":"NULL").",
                    ".($q['option_5']?"'".$q['option_5']."'":"NULL").",
                    '$course_code','$academic_year','$semester',
                    ".($subject_code?"'$subject_code'":"NULL").",
                    ".($faculty_id?"'$faculty_id'":"NULL").",
                    NOW(),'Active'
                )");
            }

            $msg="Survey Assigned Successfully!";
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
<title>Assign Survey</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
body{background:#f4f6f9;}
.card{border-radius:12px;}
</style>
</head>
<body>

<div class="container mt-5">

<div class="card shadow">
<div class="card-header bg-primary text-white">
<h4>Assign Survey</h4>
</div>

<div class="card-body">

<?php if(isset($msg)) echo "<div class='alert alert-info'>$msg</div>"; ?>

<form method="post">

<!-- Survey -->
<div class="mb-3">
<label>Survey</label>
<select name="survey_title" class="form-select" required>
<option value="">-- Select Survey --</option>
<?php
$res=mysqli_query($conn,"
SELECT DISTINCT survey_title 
FROM survey_master 
WHERE course_code IS NULL
ORDER BY survey_title
");
while($r=mysqli_fetch_assoc($res)){
echo "<option>".$r['survey_title']."</option>";
}
?>
</select>
</div>

<!-- Type -->
<div class="mb-3">
<label>Survey Type</label>
<select name="survey_type" id="survey_type" class="form-select">
<option value="Subject" selected>Subject</option>
<option value="General">General</option>
</select>
</div>

<!-- Course -->
<div class="mb-3">
<label>Course</label>
<select name="course_code" id="course" class="form-select" required>
<option value="">-- Select Course --</option>
<?php
$c=mysqli_query($conn,"SELECT * FROM courses WHERE status='active'");
while($r=mysqli_fetch_assoc($c)){
echo "<option value='".$r['course_code']."'>".$r['course_name']."</option>";
}
?>
</select>
</div>

<!-- Year -->
<div class="mb-3">
<label>Academic Year</label>
<select name="academic_year" id="academic_year" class="form-select" required>
<option value="">-- Select Year --</option>
<?php
$y=mysqli_query($conn,"SELECT DISTINCT academic_year FROM academic_periods");
while($r=mysqli_fetch_assoc($y)){
echo "<option>".$r['academic_year']."</option>";
}
?>
</select>
</div>

<!-- Semester -->
<div class="mb-3">
<label>Semester</label>
<select name="semester_number" id="semester" class="form-select" required>
<option value="">-- Select Semester --</option>
<option>1</option><option>2</option><option>3</option>
<option>4</option><option>5</option><option>6</option>
</select>
</div>

<!-- Subject -->
<div class="mb-3">
<label>Subject</label>
<select name="subject_code" id="subject" class="form-select">
<option value="">-- Select Subject --</option>
</select>
</div>

<!-- Faculty -->
<div class="mb-3">
<label>Faculty (Auto)</label>
<input type="text" id="faculty_display" class="form-control" readonly>
<input type="hidden" name="faculty_id" id="faculty_id">
</div>

<button class="btn btn-success" name="assign">Assign Survey</button>

</form>
</div>
</div>

<!-- ================= ASSIGNED LIST ================= -->
<div class="card shadow mt-4">
<div class="card-header bg-dark text-white">
<h5>Assigned Surveys</h5>
</div>

<div class="card-body">

<table class="table table-bordered table-striped">
<thead class="table-dark">
<tr>
<th>Survey</th>
<th>Type</th>
<th>Course</th>
<th>Year</th>
<th>Sem</th>
<th>Subject</th>
<th>Faculty</th>
<th>Assigned</th>
</tr>
</thead>

<tbody>

<?php
$list=mysqli_query($conn,"
SELECT 
survey_title,survey_type,course_code,
academic_year,semester_number,
subject_code,faculty_id,
MIN(assigned_date) AS assigned_date
FROM survey_master
WHERE course_code IS NOT NULL
GROUP BY survey_title,course_code,academic_year,
semester_number,subject_code,faculty_id
ORDER BY assigned_date DESC
");

if(mysqli_num_rows($list)==0){
echo "<tr><td colspan='8' class='text-center text-danger'>No Assigned Surveys</td></tr>";
}

while($r=mysqli_fetch_assoc($list)){

$subject_name="-";
$faculty_name="-";

if($r['subject_code']){
$s=mysqli_fetch_assoc(mysqli_query($conn,"SELECT subject_name FROM subjects WHERE subject_code='".$r['subject_code']."'"));
$subject_name=$s['subject_name'] ?? "-";
}

if($r['faculty_id']){
$f=mysqli_fetch_assoc(mysqli_query($conn,"SELECT first_name,last_name FROM faculty WHERE faculty_id='".$r['faculty_id']."'"));
$faculty_name=($f)?$f['first_name']." ".$f['last_name']:"-";
}

echo "<tr>";
echo "<td><b>".$r['survey_title']."</b></td>";
echo "<td>".$r['survey_type']."</td>";
echo "<td>".$r['course_code']."</td>";
echo "<td>".$r['academic_year']."</td>";
echo "<td>".$r['semester_number']."</td>";
echo "<td>".$subject_name."</td>";
echo "<td>".$faculty_name."</td>";
echo "<td>".$r['assigned_date']."</td>";
echo "</tr>";
}
?>

</tbody>
</table>

</div>
</div>
</div>

<script>

function loadSubjects(){
let c=course.value;
let s=semester.value;
if(c&&s){
fetch("load_subjects.php?course="+c+"&semester="+s)
.then(r=>r.text())
.then(d=>subject.innerHTML=d);
}
}

course.addEventListener("change",loadSubjects);
semester.addEventListener("change",loadSubjects);

subject.addEventListener("change",function(){
fetch("load_faculty_auto.php?subject="+this.value+"&year="+academic_year.value+"&semester="+semester.value)
.then(r=>r.json())
.then(d=>{
faculty_display.value=(d.status=="ok")?d.name:"No Faculty";
faculty_id.value=(d.status=="ok")?d.id:"";
});
});

survey_type.addEventListener("change",function(){
if(this.value=="General"){
subject.disabled=true;
faculty_display.value="Disabled";
faculty_id.value="";
}else{
subject.disabled=false;
faculty_display.value="";
}
});

</script>

</body>
</html>