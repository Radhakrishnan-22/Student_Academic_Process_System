<?php
include("../includes/auth.php");
include("../includes/db.php");

date_default_timezone_set('Asia/Kolkata');

if ($_SESSION['user_type'] !== 'Faculty') {
    header("Location: ../login.php");
    exit;
}

$faculty_id = $_SESSION['user_id'];
$msg = "";


/* =====================================================
FUNCTION TO UPDATE STUDENT ACADEMIC STATUS
===================================================== */

function updateAcademicStatus($conn,$sid,$course,$year,$sem){

$att=mysqli_fetch_assoc(mysqli_query($conn,"
SELECT
COUNT(*) total,
SUM(CASE
WHEN attendance_status='Present'
OR attendance_status='On-Duty'
THEN 1 ELSE 0 END) present
FROM attendance
WHERE student_id='$sid'
AND course_code='$course'
AND academic_year='$year'
AND semester_number='$sem'
"));

$total=$att['total'] ?? 0;
$present=$att['present'] ?? 0;

$percent=$total>0?round(($present/$total)*100,2):0;


$req=mysqli_fetch_assoc(mysqli_query($conn,"
SELECT required_hours
FROM semester_required_hours
WHERE course_code='$course'
AND academic_year='$year'
AND semester_number='$sem'
"));

$required=$req['required_hours'] ?? 0;


mysqli_query($conn,"
INSERT INTO student_academic_status
(student_id,course_code,academic_year,semester_number,
total_hours_completed,semester_required_hours,attendance_percentage)
VALUES
('$sid','$course','$year','$sem',
'$present','$required','$percent')
ON DUPLICATE KEY UPDATE
total_hours_completed='$present',
semester_required_hours='$required',
attendance_percentage='$percent'
");

}



/* =====================================================
FINAL SUBMIT ATTENDANCE
===================================================== */

if (isset($_POST['final_submit'])) {

$course  = $_POST['course_code'];
$sem     = $_POST['semester_number'];
$year    = $_POST['academic_year'];
$date    = $_POST['class_date'];
$period  = $_POST['period_number'];
$batch   = $_POST['batch'];
$subject = $_POST['subject_code'];

$prev=$period-1;

if($prev>0){

$chk=mysqli_fetch_assoc(mysqli_query($conn,"
SELECT COUNT(*) cnt
FROM attendance
WHERE course_code='$course'
AND academic_year='$year'
AND semester_number='$sem'
AND class_date='$date'
AND period_number='$prev'
AND is_locked=1
"));

if($chk['cnt']==0){
die("<p style='color:red'>Finish Period $prev first</p>");
}

}


/* ===== SAVE ATTENDANCE ===== */

foreach ($_POST['status'] as $sid=>$status){

mysqli_query($conn,"
INSERT INTO attendance
(student_id,course_code,academic_year,semester_number,class_date,
period_number,batch,subject_code,attendance_status,marked_by,status_stage,is_locked)
VALUES
('$sid','$course','$year','$sem','$date',
'$period','$batch','$subject','$status','$faculty_id','FINAL',1)
ON DUPLICATE KEY UPDATE
attendance_status=VALUES(attendance_status),
is_locked=1
");


/* ===== UPDATE ACADEMIC STATUS ===== */

updateAcademicStatus($conn,$sid,$course,$year,$sem);

}

$msg="Attendance submitted and locked.";

}



/* =====================================================
EDIT ATTENDANCE
===================================================== */

if (isset($_POST['edit_submit'])) {

$course  = $_POST['course_code'];
$sem     = $_POST['semester_number'];
$year    = $_POST['academic_year'];
$date    = $_POST['class_date'];
$period  = $_POST['period_number'];
$batch   = $_POST['batch'];
$subject = $_POST['subject_code'];

foreach ($_POST['status'] as $sid=>$status){

mysqli_query($conn,"
UPDATE attendance
SET attendance_status='$status',
updated_by='$faculty_id',
updated_at=NOW()
WHERE student_id='$sid'
AND course_code='$course'
AND academic_year='$year'
AND semester_number='$sem'
AND class_date='$date'
AND period_number='$period'
AND batch='$batch'
");


/* ===== IF RECORD NOT EXIST ===== */

mysqli_query($conn,"
INSERT IGNORE INTO attendance
(student_id,course_code,academic_year,semester_number,class_date,
period_number,batch,subject_code,attendance_status,marked_by,status_stage,is_locked)
VALUES
('$sid','$course','$year','$sem','$date',
'$period','$batch','$subject','$status','$faculty_id','FINAL',1)
");


/* ===== UPDATE ACADEMIC STATUS ===== */

updateAcademicStatus($conn,$sid,$course,$year,$sem);

}

$msg="Attendance updated successfully.";

}
?>
<!DOCTYPE html>
<html>
<head>
<title>Faculty Attendance</title>
<style>
* { box-sizing: border-box; }

body {
    font-family: Arial, sans-serif;
    background: #f4f6f8;
    margin: 0;
}

.card {
    width: 95%;
    margin: 20px auto;
    background: #fff;
    padding: 24px;
    border-radius: 8px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
}

h2 { margin-top: 0; color: #333; }
h3 { color: #444; margin-bottom: 6px; }

table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 10px;
}

th {
    background: #e9ecef;
    padding: 10px;
    text-align: center;
}

td {
    border: 1px solid #ccc;
    padding: 8px;
    text-align: center;
}

button {
    padding: 8px 16px;
    border: none;
    border-radius: 4px;
    cursor: pointer;
    font-size: 14px;
}

.btn-submit  { background: #28a745; color: #fff; }
.btn-edit    { background: #ffc107; color: #333; }
.btn-save    { background: #007bff; color: #fff; }
.btn-cancel  { background: #6c757d; color: #fff; margin-left: 8px; }
.btn-load    { background: #17a2b8; color: #fff; }

.msg-success { color: green;  font-weight: bold; margin-bottom: 10px; }
.msg-error   { color: red;    font-weight: bold; }
.locked-tag  { color: #b00;   font-weight: bold; }
.edited-tag  { color: #6600cc; font-weight: bold; }

.stats { margin: 6px 0 10px; font-size: 15px; }

.period-box {
    border: 1px solid #dee2e6;
    border-radius: 6px;
    padding: 16px;
    margin-bottom: 24px;
    background: #fafafa;
}

label { margin-right: 6px; font-weight: bold; }
select, input[type="date"] {
    padding: 6px 10px;
    border-radius: 4px;
    border: 1px solid #ccc;
    margin-right: 10px;
}

hr { margin: 20px 0; }

.edit-mode-notice {
    background: #fff3cd;
    border: 1px solid #ffc107;
    padding: 8px 14px;
    border-radius: 4px;
    margin-bottom: 10px;
    color: #856404;
    font-weight: bold;
}
</style>
</head>
<body>

<div class="card">

    <h2>📋 Faculty Attendance</h2>

    <?php if ($msg): ?>
        <p class="msg-success">✅ <?= $msg ?></p>
    <?php endif; ?>

    <!-- Filter Form -->
    <form method="get">
        <label>Date</label>
        <input type="date" name="class_date" value="<?= $_GET['class_date'] ?? '' ?>" required>

        <label>Course</label>
        <select name="course_code" required>
            <option value="">Select</option>
            <?php
            $c = mysqli_query($conn, "
                SELECT DISTINCT course_code
                FROM class_timetable
                WHERE faculty_id='$faculty_id'
            ");
            while ($r = mysqli_fetch_assoc($c)) {
                $sel = (($_GET['course_code'] ?? '') == $r['course_code']) ? 'selected' : '';
                echo "<option value='{$r['course_code']}' $sel>{$r['course_code']}</option>";
            }
            ?>
        </select>

        <label>Semester</label>
        <select name="semester_number" required>
            <?php for ($i = 1; $i <= 6; $i++) {
                $sel = (($_GET['semester_number'] ?? '') == $i) ? 'selected' : '';
                echo "<option value='$i' $sel>Sem $i</option>";
            } ?>
        </select>

        <button type="submit" class="btn-load">Load</button>
    </form>

    <hr>

    <?php
    if (isset($_GET['course_code'], $_GET['semester_number'], $_GET['class_date'])) {

        $course = $_GET['course_code'];
        $sem    = $_GET['semester_number'];
        $date   = $_GET['class_date'];
        $day    = date('l', strtotime($date));

        $ay = mysqli_fetch_assoc(mysqli_query($conn, "
            SELECT academic_year
            FROM class_timetable
            WHERE faculty_id='$faculty_id'
            AND course_code='$course'
            AND semester_number='$sem'
            AND day='$day'
            LIMIT 1
        "));

        if (!$ay) {
            echo "<p class='msg-error'>❌ No timetable found for this date/course/semester.</p>";
        } else {

            $year = $ay['academic_year'];

            $tt = mysqli_query($conn, "
                SELECT *
                FROM class_timetable
                WHERE faculty_id='$faculty_id'
                AND course_code='$course'
                AND semester_number='$sem'
                AND academic_year='$year'
                AND day='$day'
                ORDER BY period_number
            ");

            while ($t = mysqli_fetch_assoc($tt)) {

                $period  = $t['period_number'];
                $subject = $t['subject_code'];
                $batch   = $t['batch'];

                $sub = mysqli_fetch_assoc(mysqli_query($conn, "
                    SELECT subject_name FROM subjects WHERE subject_code='$subject'
                "));
                $subName = $sub['subject_name'] ?? "";

                /* ---- Attendance Count ---- */
                $count = mysqli_fetch_assoc(mysqli_query($conn, "
                    SELECT
                        SUM(attendance_status='Present') present,
                        SUM(attendance_status='Absent')  absent,
                        SUM(attendance_status='On-Duty') od
                    FROM attendance
                    WHERE course_code='$course'
                    AND academic_year='$year'
                    AND semester_number='$sem'
                    AND class_date='$date'
                    AND period_number='$period'
                    AND batch='$batch'
                "));

                $p       = $count['present'] ?? 0;
                $a       = $count['absent']  ?? 0;
                $o       = $count['od']      ?? 0;
                $total   = $p + $a + $o;
                $percent = $total > 0 ? round(($p / $total) * 100, 1) : 0;

                /* ---- Lock Check ---- */
                $chkRow = mysqli_fetch_assoc(mysqli_query($conn, "
                    SELECT MAX(is_locked) locked, MAX(status_stage='EDITED') edited
                    FROM attendance
                    WHERE course_code='$course'
                    AND academic_year='$year'
                    AND semester_number='$sem'
                    AND class_date='$date'
                    AND period_number='$period'
                    AND batch='$batch'
                "));

                $already  = ($chkRow && $chkRow['locked'])  ? 1 : 0;
                $wasEdited= ($chkRow && $chkRow['edited'])  ? 1 : 0;

                /* ---- Previous Period Lock ---- */
                $prev       = $period - 1;
                $prevLocked = 1;

                if ($period > 1) {
                    $plRow = mysqli_fetch_assoc(mysqli_query($conn, "
                        SELECT MAX(is_locked) locked
                        FROM attendance
                        WHERE course_code='$course'
                        AND academic_year='$year'
                        AND semester_number='$sem'
                        AND class_date='$date'
                        AND period_number='$prev'
                    "));
                    $prevLocked = ($plRow && $plRow['locked']) ? 1 : 0;
                }

                /* ---- Edit Mode (per period via GET flag) ---- */
                $editMode = (isset($_GET['edit_period']) && $_GET['edit_period'] == $period);

                $isDisabled = (!$prevLocked || ($already && !$editMode));

                echo "<div class='period-box'>";
                echo "<h3>Period $period &nbsp;|&nbsp; $subject - $subName &nbsp;|&nbsp; " . date('d-m-Y', strtotime($date)) . " ($day) &nbsp;|&nbsp; Batch $batch</h3>";

                echo "<div class='stats'>
                    🟢 Present: <span id='p$period'>$p</span> &nbsp;
                    🔴 Absent: <span id='a$period'>$a</span> &nbsp;
                    🟡 OD: <span id='o$period'>$o</span> &nbsp;
                    📊 Percentage: <span id='per$period'>$percent</span>%
                </div>";

                if (!$prevLocked) {
                    echo "<p class='msg-error'>⚠️ Please finish Period " . ($period - 1) . " first.</p>";
                }

                if ($already && !$editMode) {
                    if ($wasEdited) {
                        echo "<p class='edited-tag'>✏️ Edited &amp; Locked (View Only)</p>";
                    } else {
                        echo "<p class='locked-tag'>🔒 Locked (View Only)</p>";
                    }
                }

                if ($editMode) {
                    echo "<div class='edit-mode-notice'>✏️ Edit Mode Active — Make changes and click <strong>Save Changes</strong>.</div>";
                }

                /* -------- Attendance Table Form -------- */
                $formAction = "?course_code=$course&semester_number=$sem&class_date=$date" . ($editMode ? "" : "");
                ?>

                <form method="post" action="<?= $formAction ?>">
                    <input type="hidden" name="course_code"      value="<?= $course ?>">
                    <input type="hidden" name="semester_number"   value="<?= $sem ?>">
                    <input type="hidden" name="academic_year"     value="<?= $year ?>">
                    <input type="hidden" name="class_date"        value="<?= $date ?>">
                    <input type="hidden" name="period_number"     value="<?= $period ?>">
                    <input type="hidden" name="subject_code"      value="<?= $subject ?>">
                    <input type="hidden" name="batch"             value="<?= $batch ?>">

                    <table>
                        <tr>
                            <th>#</th>
                            <th>Student ID</th>
                            <th>Name</th>
                            <th>Status</th>
                        </tr>
                        <?php

                        $students = mysqli_query($conn, "
                            SELECT s.student_id, s.student_name
                            FROM students s
                            JOIN student_batches sb ON sb.student_id = s.student_id
                            WHERE sb.course_code='$course'
                            AND sb.academic_year='$year'
                            AND sb.semester_number='$sem'
                            AND ('$batch'='ALL' OR sb.batch='$batch')
                            ORDER BY s.student_id ASC
                        ");

                        if (mysqli_num_rows($students) == 0) {
                            echo "<tr><td colspan='4'>No students found</td></tr>";
                        }

                        $sno = 1;
                        while ($s = mysqli_fetch_assoc($students)) {

                            $sv = mysqli_fetch_assoc(mysqli_query($conn, "
                                SELECT attendance_status
                                FROM attendance
                                WHERE student_id='{$s['student_id']}'
                                AND course_code='$course'
                                AND academic_year='$year'
                                AND semester_number='$sem'
                                AND class_date='$date'
                                AND period_number='$period'
                                AND batch='$batch'
                                LIMIT 1
                            "));

                            $st = $sv['attendance_status'] ?? 'Present';

                            $bgColor = $st == 'Present' ? '#e8f8ee' : ($st == 'Absent' ? '#fdeaea' : '#fff7d6');
                            ?>
                            <tr style="background:<?= $bgColor ?>" id="row_<?= $period ?>_<?= $s['student_id'] ?>">
                                <td><?= $sno++ ?></td>
                                <td><?= $s['student_id'] ?></td>
                                <td style="text-align:left"><?= $s['student_name'] ?></td>
                                <td>
                                    <input type="radio" data-period="<?= $period ?>" data-sid="<?= $s['student_id'] ?>"
                                        name="status[<?= $s['student_id'] ?>]" value="Present"
                                        <?= $st == 'Present' ? 'checked' : '' ?>
                                        <?= $isDisabled ? 'disabled' : '' ?>> P &nbsp;

                                    <input type="radio" data-period="<?= $period ?>" data-sid="<?= $s['student_id'] ?>"
                                        name="status[<?= $s['student_id'] ?>]" value="Absent"
                                        <?= $st == 'Absent' ? 'checked' : '' ?>
                                        <?= $isDisabled ? 'disabled' : '' ?>> A &nbsp;

                                    <input type="radio" data-period="<?= $period ?>" data-sid="<?= $s['student_id'] ?>"
                                        name="status[<?= $s['student_id'] ?>]" value="On-Duty"
                                        <?= $st == 'On-Duty' ? 'checked' : '' ?>
                                        <?= $isDisabled ? 'disabled' : '' ?>> OD
                                </td>
                            </tr>
                            <?php
                        }
                        ?>
                    </table>

                    <br>

                    <?php if (!$already && $prevLocked): ?>
                        <!-- Fresh submit -->
                        <button type="submit" name="final_submit" class="btn-submit">✅ Submit &amp; Lock</button>

                    <?php elseif ($already && $editMode): ?>
                        <!-- Save edited changes -->
                        <button type="submit" name="edit_submit" class="btn-save">💾 Save Changes</button>
                        <a href="?course_code=<?= $course ?>&semester_number=<?= $sem ?>&class_date=<?= $date ?>">
                            <button type="button" class="btn-cancel">✖ Cancel</button>
                        </a>

                    <?php elseif ($already && !$editMode && $prevLocked): ?>
                        <!-- Edit button to unlock editing -->
                        <a href="?course_code=<?= $course ?>&semester_number=<?= $sem ?>&class_date=<?= $date ?>&edit_period=<?= $period ?>">
                            <button type="button" class="btn-edit">✏️ Edit Attendance</button>
                        </a>
                    <?php endif; ?>

                </form>

                <?php
                echo "</div>"; // .period-box
            }
        }
    }
    ?>

</div>

<script>
function liveCount(period) {
    let p = 0, a = 0, o = 0;
    document.querySelectorAll("input[data-period='" + period + "']:checked").forEach(r => {
        if (r.value === "Present")       p++;
        else if (r.value === "Absent")   a++;
        else                             o++;
    });
    let t = p + a + o;
    let per = t ? ((p / t) * 100).toFixed(1) : 0;
    document.getElementById("p"   + period).innerText = p;
    document.getElementById("a"   + period).innerText = a;
    document.getElementById("o"   + period).innerText = o;
    document.getElementById("per" + period).innerText = per;
}

document.addEventListener("change", e => {
    if (e.target.type === "radio") {
        liveCount(e.target.dataset.period);
        let row = e.target.closest("tr");
        row.style.background =
            e.target.value === "Present"  ? "#e8f8ee" :
            e.target.value === "Absent"   ? "#fdeaea" : "#fff7d6";
    }
});

document.querySelectorAll("[data-period]").forEach(r => liveCount(r.dataset.period));
</script>

</body>
</html>