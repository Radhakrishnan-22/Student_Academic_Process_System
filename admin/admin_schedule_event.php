<?php
session_start();
include("../includes/db.php");

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

/* ---------- ADMIN AUTH ---------- */
if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'Admin') {
    header("Location: ../login.php");
    exit;
}

date_default_timezone_set('Asia/Kolkata');
$msg = "";

/* ================= CREATE EVENT ================= */
if(isset($_POST['create_event'])){

    $category  = $_POST['category'];
    $level     = $_POST['level'];
    $sub_level = $_POST['sub_level'] ?? '';
    $name      = mysqli_real_escape_string($conn,$_POST['event_name']);
    $date      = $_POST['event_date'];
    $lastdate  = $_POST['last_date'];
    $place     = mysqli_real_escape_string($conn,$_POST['place']);

    /* ---------- DATE VALIDATION ---------- */
    if($lastdate >= $date){
        $msg = "❌ Registration last date must be BEFORE event date";
    }
    else{

        /* ---------- FINAL LEVEL ---------- */
        if($level == "Intra-College"){
            $activity_type = "College";
        } else {
            if(empty($sub_level)){
                $msg = "❌ Please select State or National";
            } else {
                $activity_type = $sub_level;
            }
        }

        /* ---------- DUPLICATE CHECK ---------- */
        $dup = mysqli_query($conn,"
        SELECT 1 FROM student_curricular_activities
        WHERE event_name='$name' AND event_date='$date' AND is_event_template=1
        ");

        if(mysqli_num_rows($dup)>0){
            $msg = "❌ Event already exists";
        }

        if(empty($msg)){

            /* ---------- CREATE UPLOAD FOLDER ---------- */
            /* ---------- CREATE POSTER FOLDER ---------- */
$uploadDir = "../uploads/posters/";

if(!is_dir($uploadDir)){
    mkdir($uploadDir,0777,true);
}

/* ---------- POSTER UPLOAD ---------- */
$poster="";
if(!empty($_FILES['poster']['name'])){

    $ext = strtolower(pathinfo($_FILES['poster']['name'], PATHINFO_EXTENSION));

    /* Allow only image files */
    if(in_array($ext, ['jpg','jpeg','png','webp'])){

        $poster = time()."_".preg_replace("/[^a-zA-Z0-9.]/","_",$_FILES['poster']['name']);

        move_uploaded_file(
            $_FILES['poster']['tmp_name'],
            $uploadDir.$poster
        );
    }
}


            /* ---------- INSERT EVENT ---------- */
            $sql = "
            INSERT INTO student_curricular_activities
            (student_id, faculty_id, activity_category, event_level, activity_type,
             event_name, event_date, place, registration_last_date,
             poster_file, is_event_template)
            VALUES
            (NULL, NULL, '$category', '$level', '$activity_type',
             '$name', '$date', '$place', '$lastdate',
             '$poster', 1)
            ";

            mysqli_query($conn,$sql);
            $msg = "✅ Event Scheduled Successfully";
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
<title>Admin — Schedule Event</title>

<style>
body{font-family:Segoe UI;background:#f4f6fb;margin:20px;}
.card{background:#fff;padding:18px;border-radius:6px;margin-bottom:20px;box-shadow:0 2px 5px rgba(0,0,0,0.05);}
table{width:100%;border-collapse:collapse;}
th{background:#3b6ea8;color:#fff;padding:10px;}
td{padding:10px;border-bottom:1px solid #ddd;}
.btn{background:#3b6ea8;color:#fff;padding:8px 14px;border:none;border-radius:4px;cursor:pointer}
input,select{width:100%;padding:8px;margin-top:5px;margin-bottom:10px}
.msg{color:red;font-weight:500}
.badge{padding:4px 8px;border-radius:4px;color:#fff;font-size:12px}
.pending{background:#f0ad4e;}
.approved{background:#5cb85c;}
.rejected{background:#d9534f;}
.completed{background:#0275d8;}
</style>

</head>
<body>

<!-- ================= SCHEDULE EVENT ================= -->
<div class="card">
<h2>Schedule New Event</h2>
<p class="msg"><?php echo $msg;?></p>

<form method="post" enctype="multipart/form-data" onsubmit="return validateDates()">

<label>Activity Category</label>
<select name="category" required>
<option value="Co-Curricular">Co-Curricular</option>
<option value="Extra-Curricular">Extra-Curricular</option>
</select>

<label>Event Level</label>
<select name="level" id="level" onchange="toggleSubLevel()" required>
<option value="Intra-College">Intra-College</option>
<option value="Inter-College">Inter-College</option>
</select>

<div id="sublevel_box" style="display:none;">
<label>Select Level</label>
<select name="sub_level" id="sub_level">
<option value="">--Select--</option>
<option value="State">State</option>
<option value="National">National</option>
</select>
</div>

<label>Event Name</label>
<input type="text" name="event_name" required>

<label>Event Date</label>
<input type="date" id="event_date" name="event_date" required>

<label>Registration Last Date</label>
<input type="date" id="last_date" name="last_date" required>

<label>Place</label>
<input type="text" name="place" required>

<label>Poster</label>
<input type="file" name="poster">

<button class="btn" name="create_event">Schedule Event</button>
</form>
</div>

<!-- ================= SCHEDULED EVENTS ================= -->
<div class="card">
<h2>Scheduled Events</h2>

<table>
<tr>
<th>Event</th>
<th>Category</th>
<th>Event Level</th>
<th>Event Date</th>
<th>Reg Last Date</th>
<th>Place</th>
<th>Poster</th>
</tr>

<?php
$events=mysqli_query($conn,"SELECT * FROM student_curricular_activities WHERE is_event_template=1 ORDER BY event_date DESC");

while($e=mysqli_fetch_assoc($events)){
?>
<tr>
<td><?=htmlspecialchars($e['event_name'])?></td>
<td><?=$e['activity_category']?></td>
<td><?=$e['event_level']?> - <?=$e['activity_type']?></td>
<td><?=date("d-m-Y",strtotime($e['event_date']))?></td>
<td><?=date("d-m-Y",strtotime($e['registration_last_date']))?></td>
<td><?=htmlspecialchars($e['place'])?></td>

<td>
<?php if(!empty($e['poster_file'])){ ?>
    <a href="../uploads/posters/<?=htmlspecialchars($e['poster_file'])?>" target="_blank">View</a>
<?php } else { echo "-"; } ?>
</td>

</tr>
<?php } ?>
</table>
</div>

<!-- ================= STUDENT ACTIVITIES ================= -->
<div class="card">
<h2>All Student Curricular Activities</h2>

<table>
<tr>
<th>Student</th>
<th>Event</th>
<th>Status</th>
<th>Requested</th>
</tr>

<?php
$q=mysqli_query($conn,"
SELECT a.*, s.student_name
FROM student_curricular_activities a
JOIN students s ON s.student_id=a.student_id
WHERE a.is_event_template=0
ORDER BY a.requested_at DESC
");

while($r=mysqli_fetch_assoc($q)){
?>
<tr>
<td><?=htmlspecialchars($r['student_name'])?></td>
<td><?=htmlspecialchars($r['event_name'])?></td>
<td><span class="badge <?=strtolower($r['status'])?>"><?=$r['status']?></span></td>
<td><?=date("d-m-Y H:i",strtotime($r['requested_at']))?></td>
</tr>
<?php } ?>
</table>
</div>

<script>
function toggleSubLevel(){
    let level=document.getElementById("level").value;
    document.getElementById("sublevel_box").style.display=(level==="Inter-College")?"block":"none";
}
function validateDates(){
    let e=document.getElementById("event_date").value;
    let l=document.getElementById("last_date").value;
    if(l>=e){ alert("Registration last date must be BEFORE event date"); return false; }
    return true;
}
</script>

</body>
</html>
