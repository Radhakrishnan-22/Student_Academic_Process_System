<?php
include("../includes/auth.php");
include("../includes/db.php");

if ($_SESSION['user_type'] !== 'Admin' && $_SESSION['user_type'] !== 'Faculty')
    exit("Unauthorized");

/* CSRF */
if(empty($_SESSION['token']))
    $_SESSION['token'] = bin2hex(random_bytes(32));

$msg="";

if(isset($_POST['create_event'])){

    if($_POST['token'] !== $_SESSION['token'])
        exit("CSRF detected");

    if($_POST['start_date'] > $_POST['end_date']){
        $msg="End date must be after start date";
    }else{

        $start_time=$_POST['start_time'];
        $end_time=$_POST['end_time'] ?: NULL;

        if(!$start_time){
            $msg="Start time required";
        }else{

            $stmt=$conn->prepare("
            INSERT INTO student_activity_records(
                activity_type, activity_title, academic_year, semester_number, scope,
                student_id, course_code, faculty_id,
                organizer, resource_person,
                activity_start_date, activity_end_date,
                activity_start_time, activity_end_time,
                venue, mode, status, scheduled_by_faculty_id
            ) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)
            ");

            $status="Scheduled";
            $faculty_id=$_SESSION['user_id'];

            $student_id=$_POST['student_id'] ?: NULL;
            $course_code=$_POST['course_code'] ?: NULL;

            /* ===== FIX SCOPE CONSTRAINT ===== */

$scope = $_POST['scope'];

if($scope === "All Courses"){
    $student_id = NULL;
    $course_code = NULL;
}
elseif($scope === "Specific Course"){
    $student_id = NULL;
}
elseif($scope === "Individual Student"){
    if(empty($student_id) || empty($course_code)){
        die("Select Course and Student for Individual Student scope");
    }
}

            $stmt->bind_param("sssissssssssssssss",
                $_POST['activity_type'],
                $_POST['activity_title'],
                $_POST['academic_year'],
                $_POST['semester_number'],
                $_POST['scope'],
                $student_id,
                $course_code,
                $faculty_id,
                $_POST['organizer'],
                $_POST['resource_person'],
                $_POST['start_date'],
                $_POST['end_date'],
                $start_time,
                $end_time,
                $_POST['venue'],
                $_POST['mode'],
                $status,
                $faculty_id
            );

            if(!$stmt->execute()){
                die("SQL ERROR: ".$stmt->error);
            }

            $msg="Event Created Successfully";
        }
    }
}
?>


<!DOCTYPE html>
<html>
<head>
<title>Create Event</title>
<link rel="stylesheet" href="../assets/css/theme.css">

<style>
body{background:#f5f7fa;font-family:Segoe UI,Arial;}
.container{max-width:900px;margin:30px auto;padding:20px;}
.card{background:#fff;border-radius:10px;padding:22px;border:1px solid #e5e7eb;box-shadow:0 2px 6px rgba(0,0,0,.04);}
.form-grid{display:grid;grid-template-columns:1fr 1fr;gap:14px;}
.full{grid-column:1/3;}
.required::after{content:" *";color:#dc2626;}
input,select{width:100%;padding:10px;border:1px solid #e5e7eb;border-radius:6px;margin-top:5px;}
input:focus,select:focus{border-color:#3b82f6;outline:none;}
.btn{background:#3b82f6;color:#fff;padding:10px 18px;border:none;border-radius:6px;cursor:pointer;}
.btn:hover{background:#2563eb;}
.alert{padding:10px;border-radius:6px;margin-bottom:15px;}
.alert-success{background:#ecfdf5;color:#16a34a;}
.alert-warning{background:#fffbeb;color:#f59e0b;}
.alert-error{background:#fef2f2;color:#dc2626;}
#loader{display:none;margin-top:10px;color:#3b82f6;font-weight:600;}
</style>

<script>
function showLoader(btn){
    document.getElementById('loader').style.display='block';
    btn.disabled = true;
    btn.innerText = "Processing...";
}

/* Scope behavior */
function toggleScopeFields(){
    let scope = document.getElementById("scope").value;
    let courseBox = document.getElementById("courseBox");
    let studentBox = document.getElementById("studentBox");

    if(scope === "All Courses"){
        courseBox.style.display="none";
        studentBox.style.display="none";
    }
    else if(scope === "Specific Course"){
        courseBox.style.display="block";
        studentBox.style.display="none";
    }
    else{
        courseBox.style.display="block";
        studentBox.style.display="block";
    }
}

/* Load students based on course */
function loadStudents(){
    let course   = document.getElementById("course").value;
    let year     = document.getElementById("academic_year").value;
    let semester = document.getElementById("semester").value;
    let student  = document.getElementById("student");

    if(course === "" || year === "" || semester === ""){
        student.innerHTML = "<option>Select Student</option>";
        return;
    }

    fetch("get_students_by_course.php?course="+course+"&year="+year+"&sem="+semester)
    .then(res => res.text())
    .then(data => student.innerHTML = data);
}

/* Load semesters based on selected academic year */
function loadSemesters(){
    let year = document.getElementById("academic_year").value;
    let sem = document.getElementById("semester");

    if(year === ""){
        sem.innerHTML = "<option value=''>Select Semester</option>";
        return;
    }

    fetch("get_semesters_by_year.php?year="+year)
    .then(res => res.text())
    .then(data => sem.innerHTML = data);
}

/* Convert UI time to 24hr before submit */
function convertTime(){

let sh=document.getElementById("st_hour").value;
let sm=document.getElementById("st_min").value;
let sa=document.getElementById("st_ampm").value;

if(sa==="PM" && sh!=12) sh=parseInt(sh)+12;
if(sa==="AM" && sh==12) sh=0;

document.getElementById("start_time").value=
String(sh).padStart(2,'0')+":"+sm+":00";

let eh=document.getElementById("et_hour").value;
let em=document.getElementById("et_min").value;
let ea=document.getElementById("et_ampm").value;

if(eh && em){
if(ea==="PM" && eh!=12) eh=parseInt(eh)+12;
if(ea==="AM" && eh==12) eh=0;

document.getElementById("end_time").value=
String(eh).padStart(2,'0')+":"+em+":00";
}
}


window.onload = toggleScopeFields;
</script>
</head>

<body>

<div class="container">
<div class="card">

<h2>Create Event</h2>

<?php if($msg): ?>
<div class="alert alert-<?= $msg_type ?>"><?= htmlspecialchars($msg) ?></div>
<?php endif; ?>

<form method="POST" onsubmit="convertTime()">
<input type="hidden" name="token" value="<?= $_SESSION['token'] ?>">

<div class="form-grid">

<!-- Activity Type -->
<div>
<label class="required">Activity Type</label>
<select name="activity_type" required>
<?php
$r=$conn->query("SHOW COLUMNS FROM student_activity_records LIKE 'activity_type'");
$row=$r->fetch_assoc();
preg_match("/^enum\((.*)\)$/",$row['Type'],$m);
$types=str_getcsv($m[1],',',"'");
foreach($types as $t){
echo "<option>$t</option>";
}
?>
</select>
</div>

<div>
<label class="required">Activity Title</label>
<input type="text" name="activity_title" maxlength="50" required>
</div>


<div>
<label class="required">Academic Year</label>
<select name="academic_year" id="academic_year" onchange="loadSemesters()" required>
<option value="">Select Year</option>
<?php
$years=$conn->query("SELECT DISTINCT academic_year FROM academic_periods ORDER BY academic_year DESC");
while($y=$years->fetch_assoc()){
echo "<option>{$y['academic_year']}</option>";
}
?>
</select>
</div>


<div>
<label class="required">Semester</label>
<select name="semester_number" id="semester" required>
<option value="">Select Semester</option>
</select>
</div>


<div>
<label class="required">Scope</label>
<select name="scope" id="scope" onchange="toggleScopeFields()" required>
<option>All Courses</option>
<option>Specific Course</option>
<option>Individual Student</option>
</select>
</div>

<!-- Course -->
<div id="courseBox">
<label class="required">Course</label>
<select name="course_code" id="course" onchange="loadStudents()">
<option value="">Select Course</option>
<?php
$courses=$conn->query("SELECT course_code,course_name FROM courses WHERE status='active'");
while($c=$courses->fetch_assoc()){
echo "<option value='{$c['course_code']}'>{$c['course_code']} - {$c['course_name']}</option>";
}
?>
</select>
</div>

<!-- Student -->
<div id="studentBox">
<label class="required">Student</label>
<select name="student_id" id="student">
<option>Select Student</option>
</select>
</div>

<div>
<label>Organizer</label>
<input type="text" name="organizer">
</div>

<div>
<label>Resource Person</label>
<input type="text" name="resource_person">
</div>

<div>
<label class="required">Start Date</label>
<input type="date" name="start_date" required>
</div>

<div>
<label class="required">End Date</label>
<input type="date" name="end_date" required>
</div>

<div>
<label>Start Time *</label>
<select id="st_hour" required>
<?php for($i=1;$i<=12;$i++) printf("<option>%02d</option>",$i); ?>
</select>

<select id="st_min" required>
<?php for($i=0;$i<60;$i++) printf("<option>%02d</option>",$i); ?>
</select>

<select id="st_ampm">
<option>AM</option>
<option>PM</option>
</select>

<input type="hidden" name="start_time" id="start_time">

<label>End Time</label>
<select id="et_hour">
<?php for($i=1;$i<=12;$i++) printf("<option>%02d</option>",$i); ?>
</select>

<select id="et_min">
<?php for($i=0;$i<60;$i++) printf("<option>%02d</option>",$i); ?>
</select>

<select id="et_ampm">
<option>AM</option>
<option>PM</option>
</select>

<input type="hidden" name="end_time" id="end_time">
</div>


<div class="full">
<label class="required">Venue</label>
<input type="text" name="venue" required>
</div>

<div class="full">
<label>Mode</label>
<select name="mode">
<option>Offline</option>
<option>Online</option>
<option>Hybrid</option>
</select>
</div>

</div>

<br>
<button class="btn" name="create_event">Create Event</button>
<div id="loader">Processing...</div>

</form>
</div>
</div>
</body>
</html>
