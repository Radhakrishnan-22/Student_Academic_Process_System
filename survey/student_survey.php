<?php
include("../includes/auth.php");
include("../includes/db.php");

if($_SESSION['user_type'] != 'Student') exit("Access Denied");

$student = $_SESSION['user_id'];
$msg = "";

/* ================= GET STUDENT INFO ================= */
$stu = mysqli_fetch_assoc(mysqli_query($conn,"
    SELECT student_name, course_code, current_semester
    FROM students
    WHERE student_id = '$student'
"));

$course = $stu['course_code'];
$sem    = $stu['current_semester'];

/* ================= SAVE SURVEY ================= */
if(isset($_POST['submit'])){

    $title = mysqli_real_escape_string($conn, $_POST['survey_title']);
    $subj  = mysqli_real_escape_string($conn, $_POST['subject_code']);
    $fac   = mysqli_real_escape_string($conn, $_POST['faculty_id']);

    /* Check if already submitted for THIS EXACT assignment */
    $chk = mysqli_query($conn,"
        SELECT 1 FROM survey_master
        WHERE survey_title    = '$title'
        AND   student_id      = '$student'
        AND   course_code     = '$course'
        AND   semester_number = '$sem'
        AND   subject_code    = '$subj'
        AND   faculty_id      = '$fac'
        AND   submitted_at IS NOT NULL
        LIMIT 1
    ");

    if(mysqli_num_rows($chk)){
        $msg = "warn|⚠️ You have already submitted this survey.";
    } else {

        /* Save radio/rating/yesno */
        if(isset($_POST['answer'])){
            foreach($_POST['answer'] as $qid => $val){
                $qid = intval($qid);
                $val = intval($val);

                mysqli_query($conn,"
                    INSERT INTO survey_master
                    (survey_type, survey_title, course_code, academic_year, semester_number,
                     subject_code, faculty_id, question_id, question_text, question_type,
                     option_value, option_text, student_id, selected_option, submitted_at, created_by)
                    SELECT
                        survey_type, survey_title, course_code, academic_year, semester_number,
                        subject_code, faculty_id, question_id, question_text, question_type,
                        option_value, option_text,
                        '$student', '$val', NOW(), created_by
                    FROM survey_master
                    WHERE survey_title    = '$title'
                    AND   question_id     = '$qid'
                    AND   option_value    = '$val'
                    AND   course_code     = '$course'
                    AND   semester_number = '$sem'
                    AND   subject_code    = '$subj'
                    AND   faculty_id      = '$fac'
                    AND   student_id IS NULL
                    LIMIT 1
                ");
            }
        }

        /* Save text answers */
        if(isset($_POST['text'])){
            foreach($_POST['text'] as $qid => $txt){
                $txt = trim($txt);
                if($txt == "") continue;
                $txt = mysqli_real_escape_string($conn, $txt);

                mysqli_query($conn,"
                    INSERT INTO survey_master
                    (survey_type, survey_title, course_code, academic_year, semester_number,
                     subject_code, faculty_id, question_id, question_text, question_type,
                     option_value, option_text, student_id, text_answer, submitted_at, created_by)
                    SELECT
                        survey_type, survey_title, course_code, academic_year, semester_number,
                        subject_code, faculty_id, question_id, question_text, question_type,
                        NULL, NULL,
                        '$student', '$txt', NOW(), created_by
                    FROM survey_master
                    WHERE survey_title    = '$title'
                    AND   question_id     = '$qid'
                    AND   question_type   = 'text'
                    AND   course_code     = '$course'
                    AND   semester_number = '$sem'
                    AND   subject_code    = '$subj'
                    AND   faculty_id      = '$fac'
                    AND   student_id IS NULL
                    LIMIT 1
                ");
            }
        }

        $msg = "success|✅ Survey submitted successfully!";
    }
}

/* ================= LOAD ASSIGNED SURVEYS ================= */
$surveys = mysqli_query($conn,"
    SELECT DISTINCT
        sm.survey_title,
        sm.survey_type,
        sm.academic_year,
        sm.subject_code,
        sub.subject_name,
        sm.faculty_id,
        CONCAT(f.first_name,' ',f.last_name) AS faculty_name,
        sm.created_at
    FROM survey_master sm
    LEFT JOIN subjects sub ON sm.subject_code = sub.subject_code
    LEFT JOIN faculty  f   ON sm.faculty_id   = f.faculty_id
    WHERE sm.course_code     = '$course'
    AND   sm.semester_number = '$sem'
    AND   sm.student_id IS NULL
    ORDER BY sm.created_at DESC
");

/* parse msg */
$msgType = ''; $msgText = '';
if($msg){ [$msgType, $msgText] = explode('|', $msg, 2); }
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Student Survey</title>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
:root{
  --primary:       #5B5BF6;
  --primary-light: #EEEEFF;
  --primary-dark:  #3F3FCC;
  --green:         #10B981;
  --green-light:   #D1FAE5;
  --orange:        #F97316;
  --orange-light:  #FFEDD5;
  --pink:          #EC4899;
  --amber:         #F59E0B;
  --amber-light:   #FEF3C7;
  --bg:            #F4F6FF;
  --surface:       #FFFFFF;
  --surface2:      #EEEEFF;
  --border:        #DDE1F5;
  --text-head:     #1A1A4E;
  --text-body:     #3D4070;
  --muted:         #8B90C4;
  --radius:        16px;
  --shadow:        0 2px 16px rgba(91,91,246,.09);
  --shadow-md:     0 6px 28px rgba(91,91,246,.15);
}
*{margin:0;padding:0;box-sizing:border-box}
html{scroll-behavior:smooth}
body{
  background:var(--bg);
  font-family:'Plus Jakarta Sans',sans-serif;
  color:var(--text-body);
  min-height:100vh;
  padding:30px 20px 80px;
  display:flex;
  flex-direction:column;
  align-items:center;
}

/* ── HEADER ── */
.page-header{
  text-align:center;
  margin-bottom:32px;
}
.page-icon{
  width:64px;height:64px;border-radius:18px;
  background:linear-gradient(135deg,#5B5BF6,#EC4899);
  display:inline-flex;align-items:center;justify-content:center;
  font-size:2rem;margin-bottom:16px;
  box-shadow:0 8px 24px rgba(91,91,246,.28);
}
.page-title{
  font-size:2rem;font-weight:800;color:var(--text-head);
  letter-spacing:-.6px;margin-bottom:8px;
}
.page-subtitle{
  font-size:1rem;color:var(--muted);font-weight:500;
}
.student-info{
  display:inline-flex;align-items:center;gap:10px;
  background:var(--primary-light);border:1.5px solid #C4C7FA;
  padding:8px 20px;border-radius:30px;
  font-size:.88rem;font-weight:700;color:var(--primary);
  margin-top:12px;
}

/* ── CONTAINER ── */
.container{
  width:100%;max-width:880px;
}

/* ── ALERT ── */
.alert{
  padding:14px 20px;border-radius:12px;
  font-weight:700;font-size:.92rem;margin-bottom:24px;
  display:flex;align-items:center;gap:10px;
  animation:slideIn .3s ease;
}
.alert.success{background:var(--green-light);color:#065F46;border:1.5px solid #A7F3D0}
.alert.warn{background:var(--amber-light);color:#92400E;border:1.5px solid #FCD34D}
@keyframes slideIn{from{opacity:0;transform:translateY(-10px)}to{opacity:1;transform:translateY(0)}}

/* ── SURVEY CARD ── */
.survey-card{
  background:#fff;border:1.5px solid var(--border);
  border-radius:var(--radius);margin-bottom:18px;
  overflow:hidden;box-shadow:var(--shadow);
  transition:box-shadow .2s,transform .15s;
}
.survey-card:hover{box-shadow:var(--shadow-md);transform:translateY(-2px)}

.survey-header{
  padding:18px 22px;cursor:pointer;
  background:linear-gradient(90deg,#F8F9FF,#FFFFFF);
  border-bottom:1.5px solid var(--border);
  display:flex;align-items:center;justify-content:space-between;
  transition:background .18s;
}
.survey-header:hover{background:var(--primary-light)}
.survey-header-left{flex:1}
.survey-header-title{
  font-size:1.05rem;font-weight:800;color:var(--text-head);
  margin-bottom:5px;letter-spacing:-.2px;
}
.survey-header-meta{
  font-size:.8rem;color:var(--muted);font-weight:500;
  display:flex;align-items:center;gap:12px;flex-wrap:wrap;
}
.meta-item{display:flex;align-items:center;gap:5px}
.status-badge{
  padding:5px 14px;border-radius:30px;
  font-size:.78rem;font-weight:800;white-space:nowrap;
}
.status-badge.pending{background:var(--amber-light);color:#92400E;border:1px solid #FCD34D}
.status-badge.completed{background:var(--green-light);color:#065F46;border:1px solid #A7F3D0}
.chevron{
  color:var(--muted);font-size:.9rem;transition:transform .22s;
  display:inline-block;margin-left:8px;
}
.survey-header.open .chevron{transform:rotate(180deg)}

/* ── SURVEY BODY ── */
.survey-body{
  padding:24px 22px;display:none;
  background:#FDFEFF;
}
.survey-body.open{display:block}

/* ── QUESTION CARD ── */
.question{
  border:1.5px solid var(--border);
  border-radius:12px;padding:18px 20px;
  margin-bottom:16px;background:#fff;
  transition:border-color .2s;
}
.question:hover{border-color:#C4C7FA}
.question:last-of-type{margin-bottom:20px}
.q-label{
  font-size:.95rem;font-weight:700;color:var(--text-head);
  margin-bottom:14px;display:flex;align-items:flex-start;gap:10px;
  line-height:1.5;
}
.q-num{
  min-width:26px;height:26px;border-radius:7px;
  background:var(--primary-light);
  display:inline-flex;align-items:center;justify-content:center;
  font-size:.75rem;font-weight:800;color:var(--primary);
  flex-shrink:0;
}

/* ── TEXT INPUT ── */
.text-input{
  width:100%;padding:11px 14px;
  border:1.5px solid var(--border);border-radius:10px;
  font-size:.9rem;font-family:'Plus Jakarta Sans',sans-serif;
  color:var(--text-body);background:var(--surface2);
  outline:none;transition:border-color .18s,box-shadow .18s;
}
.text-input:focus{
  border-color:var(--primary);
  box-shadow:0 0 0 3px rgba(91,91,246,.12);
}
.text-input:disabled{
  background:#F8F8FF;color:var(--muted);cursor:not-allowed;
}

/* ── RADIO OPTIONS ── */
.radio-group{display:flex;flex-direction:column;gap:10px}
.radio-option{
  display:flex;align-items:center;gap:12px;
  padding:11px 14px;border-radius:10px;
  border:1.5px solid var(--border);
  background:#fff;cursor:pointer;
  transition:all .18s;
}
.radio-option:hover{background:var(--surface2);border-color:#C4C7FA}
.radio-option input[type="radio"]{
  width:20px;height:20px;cursor:pointer;
  accent-color:var(--primary);
}
.radio-option input[type="radio"]:disabled{cursor:not-allowed}
.radio-option label{
  font-size:.9rem;font-weight:500;color:var(--text-body);
  cursor:pointer;flex:1;
}
.radio-option:has(input:checked){
  background:var(--primary-light);border-color:var(--primary);
}
.radio-option:has(input:disabled){
  background:#F8F8FF;cursor:not-allowed;
}
.radio-option:has(input:disabled) label{cursor:not-allowed;color:var(--muted)}

/* ── SUBMIT BUTTON ── */
.btn-submit{
  background:var(--primary);color:#fff;border:none;
  padding:13px 32px;border-radius:10px;
  font-family:'Plus Jakarta Sans',sans-serif;
  font-weight:800;font-size:.95rem;
  cursor:pointer;width:100%;margin-top:8px;
  box-shadow:0 4px 16px rgba(91,91,246,.28);
  transition:background .18s,transform .12s;
  letter-spacing:.02em;
}
.btn-submit:hover{background:var(--primary-dark);transform:translateY(-1px)}
.btn-submit:active{transform:translateY(0)}

/* ── COMPLETED NOTICE ── */
.completed-notice{
  background:var(--green-light);border:1.5px solid #A7F3D0;
  color:#065F46;padding:14px 18px;border-radius:10px;
  font-weight:700;font-size:.88rem;
  text-align:center;
}

/* ── NO SURVEYS ── */
.no-surveys{
  background:#fff;border:1.5px solid var(--border);
  border-radius:var(--radius);padding:60px 30px;
  text-align:center;box-shadow:var(--shadow);
}
.no-surveys-icon{font-size:3.5rem;margin-bottom:16px}
.no-surveys-text{
  font-size:1rem;color:var(--muted);font-weight:600;
  line-height:1.6;
}

/* ── RESPONSIVE ── */
@media(max-width:600px){
  body{padding:20px 14px 60px}
  .page-title{font-size:1.6rem}
  .survey-header-meta{font-size:.75rem}
  .container{max-width:100%}
}
</style>

<script>
function toggleSurvey(id, header){
  const body = document.getElementById(id);
  const isOpen = body.classList.contains('open');
  body.classList.toggle('open');
  header.classList.toggle('open');
}
</script>
</head>
<body>

<!-- PAGE HEADER -->
<div class="page-header">
  <div class="page-icon">📝</div>
  <h1 class="page-title">Student Surveys</h1>
  <p class="page-subtitle">Complete your assigned feedback forms</p>
  <div class="student-info">
    👤 <?= htmlspecialchars($stu['student_name']) ?>
    <span style="opacity:.6">·</span>
    <?= htmlspecialchars($course) ?>
    <span style="opacity:.6">·</span>
    Sem <?= htmlspecialchars($sem) ?>
  </div>
</div>

<div class="container">

  <!-- ALERT -->
  <?php if($msgText){ ?>
  <div class="alert <?= $msgType ?>">
    <?= htmlspecialchars($msgText) ?>
  </div>
  <?php } ?>

  <!-- NO SURVEYS -->
  <?php if(mysqli_num_rows($surveys) == 0){ ?>
  <div class="no-surveys">
    <div class="no-surveys-icon">📭</div>
    <div class="no-surveys-text">
      No surveys assigned yet.<br>
      Check back later or contact your administrator.
    </div>
  </div>
  <?php } ?>

  <!-- SURVEY LIST -->
  <?php while($s = mysqli_fetch_assoc($surveys)):
      $title      = $s['survey_title'];
      $year       = $s['academic_year'];
      $subject    = $s['subject_code'];
      $subName    = $s['subject_name'] ?? '';
      $faculty    = $s['faculty_id'];
      $facName    = $s['faculty_name'] ?? '';
      $surveyType = $s['survey_type'];
      $formId     = 'form_'.md5($title.$year.$subject.$faculty);

      /* ══════════════════════════════════════════════════════
         FIX 1: Check submission for THIS specific assignment
         (include subject_code and faculty_id in the check)
         ══════════════════════════════════════════════════════ */
      $done = mysqli_query($conn,"
          SELECT 1 FROM survey_master
          WHERE survey_title    = '$title'
          AND   student_id      = '$student'
          AND   course_code     = '$course'
          AND   semester_number = '$sem'
          AND   subject_code    = '$subject'
          AND   faculty_id      = '$faculty'
          AND   submitted_at IS NOT NULL
          LIMIT 1
      ");
      $isDone = mysqli_num_rows($done) > 0;
  ?>

  <div class="survey-card">
    <!-- Survey Header -->
    <div class="survey-header <?= $isDone ? '' : '' ?>" onclick="toggleSurvey('<?= $formId ?>',this)">
      <div class="survey-header-left">
        <div class="survey-header-title">
          📋 <?= htmlspecialchars($title) ?>
        </div>
        <div class="survey-header-meta">
          <?php if($surveyType != 'Others' && $subName){ ?>
          <span class="meta-item">📚 <?= htmlspecialchars($subName) ?></span>
          <?php } ?>
          <?php if($surveyType != 'Others' && $facName){ ?>
          <span class="meta-item">👤 <?= htmlspecialchars($facName) ?></span>
          <?php } ?>
          <span class="meta-item">📅 <?= htmlspecialchars($year) ?></span>
        </div>
      </div>
      <div style="display:flex;align-items:center;gap:12px">
        <span class="status-badge <?= $isDone ? 'completed' : 'pending' ?>">
          <?= $isDone ? '✅ Completed' : '⏳ Pending' ?>
        </span>
        <span class="chevron">▼</span>
      </div>
    </div>

    <!-- Survey Body (Form) -->
    <div id="<?= $formId ?>" class="survey-body">
      <form method="POST">

        <?php
        /* ══════════════════════════════════════════════════════
           FIX 2: Load DISTINCT questions (avoid duplicates)
           ══════════════════════════════════════════════════════ */
        $questions = mysqli_query($conn,"
            SELECT DISTINCT question_id, question_text, question_type
            FROM survey_master
            WHERE survey_title    = '$title'
            AND   course_code     = '$course'
            AND   semester_number = '$sem'
            AND   subject_code    = '$subject'
            AND   faculty_id      = '$faculty'
            AND   student_id IS NULL
            ORDER BY question_id
        ");

        while($q = mysqli_fetch_assoc($questions)):
            $qid   = $q['question_id'];
            $qtext = $q['question_text'];
            $qtype = $q['question_type'];

            /* Check previous answer for THIS assignment */
            $prev = mysqli_fetch_assoc(mysqli_query($conn,"
                SELECT selected_option, text_answer
                FROM survey_master
                WHERE survey_title    = '$title'
                AND   question_id     = '$qid'
                AND   student_id      = '$student'
                AND   course_code     = '$course'
                AND   semester_number = '$sem'
                AND   subject_code    = '$subject'
                AND   faculty_id      = '$faculty'
                AND   submitted_at IS NOT NULL
                LIMIT 1
            "));
        ?>

        <!-- Question Card -->
        <div class="question">
          <div class="q-label">
            <span class="q-num"><?= $qid ?></span>
            <span><?= htmlspecialchars($qtext) ?></span>
          </div>

          <?php if($qtype == 'text'){ ?>
            <!-- Text Input -->
            <input type="text"
                   name="text[<?= $qid ?>]"
                   value="<?= htmlspecialchars($prev['text_answer'] ?? '') ?>"
                   class="text-input"
                   placeholder="Type your answer here..."
                   <?= $isDone ? 'disabled' : '' ?>>

          <?php } else {
              /* ══════════════════════════════════════════════════════
                 FIX 3: Load DISTINCT options (no duplicates)
                 ══════════════════════════════════════════════════════ */
              $options = mysqli_query($conn,"
                  SELECT DISTINCT option_value, option_text
                  FROM survey_master
                  WHERE survey_title    = '$title'
                  AND   question_id     = '$qid'
                  AND   course_code     = '$course'
                  AND   semester_number = '$sem'
                  AND   subject_code    = '$subject'
                  AND   faculty_id      = '$faculty'
                  AND   student_id IS NULL
                  AND   option_value IS NOT NULL
                  ORDER BY option_value
              ");
          ?>
            <!-- Radio Options -->
            <div class="radio-group">
            <?php while($opt = mysqli_fetch_assoc($options)): ?>
              <div class="radio-option">
                <input type="radio"
                       name="answer[<?= $qid ?>]"
                       value="<?= $opt['option_value'] ?>"
                       id="q<?= $qid ?>_opt<?= $opt['option_value'] ?>"
                       <?= ($prev && $prev['selected_option'] == $opt['option_value']) ? 'checked' : '' ?>
                       <?= $isDone ? 'disabled' : 'required' ?>>
                <label for="q<?= $qid ?>_opt<?= $opt['option_value'] ?>">
                  <?= htmlspecialchars($opt['option_text']) ?>
                </label>
              </div>
            <?php endwhile; ?>
            </div>
          <?php } ?>
        </div>

        <?php endwhile; /* end questions */ ?>

        <!-- Hidden fields to track which survey assignment this is -->
        <input type="hidden" name="survey_title" value="<?= htmlspecialchars($title) ?>">
        <input type="hidden" name="subject_code" value="<?= htmlspecialchars($subject) ?>">
        <input type="hidden" name="faculty_id"   value="<?= htmlspecialchars($faculty) ?>">

        <?php if(!$isDone){ ?>
          <button class="btn-submit" name="submit" type="submit">
            📤 Submit Survey
          </button>
        <?php } else { ?>
          <div class="completed-notice">
            ✅ You have already submitted this survey. Thank you!
          </div>
        <?php } ?>

      </form>
    </div><!-- survey-body -->
  </div><!-- survey-card -->

  <?php endwhile; /* end surveys */ ?>

</div><!-- .container -->

</body>
</html>