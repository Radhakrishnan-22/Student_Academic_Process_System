<?php
include("../includes/auth.php");
include("../includes/db.php");

if($_SESSION['user_type'] != 'Admin') exit("Access Denied");

/* ═══════════════════════════════════════════════════════════
   FILTERS
   ═══════════════════════════════════════════════════════════ */
$filter_survey  = isset($_GET['survey'])   ? mysqli_real_escape_string($conn, $_GET['survey'])   : '';
$filter_course  = isset($_GET['course'])   ? mysqli_real_escape_string($conn, $_GET['course'])   : '';
$filter_sem     = isset($_GET['semester']) ? mysqli_real_escape_string($conn, $_GET['semester']) : '';
$filter_subject = isset($_GET['subject'])  ? mysqli_real_escape_string($conn, $_GET['subject'])  : '';

/* ═══════════════════════════════════════════════════════════
   DROPDOWN DATA — pulled from ASSIGNED rows (student_id IS NULL, course_code != '0')
   This ensures filters work even when no student has submitted yet
   ═══════════════════════════════════════════════════════════ */
$surveys_list  = mysqli_query($conn, "
    SELECT DISTINCT survey_title
    FROM survey_master
    WHERE course_code != '0'
    AND academic_year != '0000-0000'
    AND semester_number != 0
    AND student_id IS NULL
    ORDER BY survey_title
");

$courses_list  = mysqli_query($conn, "
    SELECT DISTINCT sm.course_code, c.course_name
    FROM survey_master sm
    LEFT JOIN courses c ON sm.course_code = c.course_code
    WHERE sm.course_code != '0'
    AND sm.academic_year != '0000-0000'
    AND sm.semester_number != 0
    AND sm.student_id IS NULL
    ORDER BY sm.course_code
");

$sems_list = mysqli_query($conn, "
    SELECT DISTINCT semester_number
    FROM survey_master
    WHERE course_code != '0'
    AND academic_year != '0000-0000'
    AND semester_number != 0
    AND student_id IS NULL
    ORDER BY semester_number
");

$subjects_list = mysqli_query($conn, "
    SELECT DISTINCT sm.subject_code, sub.subject_name
    FROM survey_master sm
    LEFT JOIN subjects sub ON sm.subject_code = sub.subject_code
    WHERE sm.course_code != '0'
    AND sm.subject_code != '0'
    AND sm.student_id IS NULL
    ORDER BY sub.subject_name
");

/* ═══════════════════════════════════════════════════════════
   BUILD WHERE for assigned surveys
   ═══════════════════════════════════════════════════════════ */
$assign_where = "sm.course_code != '0'
    AND sm.academic_year != '0000-0000'
    AND sm.semester_number != 0
    AND sm.student_id IS NULL";

if($filter_survey)  $assign_where .= " AND sm.survey_title  = '$filter_survey'";
if($filter_course)  $assign_where .= " AND sm.course_code   = '$filter_course'";
if($filter_sem)     $assign_where .= " AND sm.semester_number = '$filter_sem'";
if($filter_subject) $assign_where .= " AND sm.subject_code  = '$filter_subject'";

/* ═══════════════════════════════════════════════════════════
   LOAD ALL ASSIGNED SURVEYS (template/assigned rows only)
   ═══════════════════════════════════════════════════════════ */
$assigned_surveys = mysqli_query($conn, "
    SELECT DISTINCT
        sm.survey_title,
        sm.survey_type,
        sm.course_code,
        c.course_name,
        sm.academic_year,
        sm.semester_number,
        sm.subject_code,
        sub.subject_name,
        sm.faculty_id,
        CONCAT(f.first_name,' ',f.last_name) AS faculty_name,
        sm.created_at
    FROM survey_master sm
    LEFT JOIN courses  c   ON sm.course_code  = c.course_code
    LEFT JOIN subjects sub ON sm.subject_code = sub.subject_code
    LEFT JOIN faculty  f   ON sm.faculty_id   = f.faculty_id
    WHERE $assign_where
    ORDER BY sm.created_at DESC
");

/* ═══════════════════════════════════════════════════════════
   SUMMARY STATS — count from assigned rows
   ═══════════════════════════════════════════════════════════ */
$stats = mysqli_fetch_assoc(mysqli_query($conn, "
    SELECT
        COUNT(DISTINCT sm.survey_title)    AS total_surveys,
        COUNT(DISTINCT sm.course_code)     AS total_courses,
        COUNT(DISTINCT sm.subject_code)    AS total_subjects,
        (SELECT COUNT(DISTINCT student_id)
         FROM survey_master
         WHERE student_id IS NOT NULL
         AND submitted_at IS NOT NULL) AS total_students
    FROM survey_master sm
    WHERE $assign_where
"));

/* ═══════════════════════════════════════════════════════════
   HELPER: get responses for a specific survey assignment
   ═══════════════════════════════════════════════════════════ */
function getResponses($conn, $survey_title, $course_code, $semester_number, $subject_code) {
    $sv  = mysqli_real_escape_string($conn, $survey_title);
    $co  = mysqli_real_escape_string($conn, $course_code);
    $sem = mysqli_real_escape_string($conn, $semester_number);
    $sub = mysqli_real_escape_string($conn, $subject_code);

    $res = mysqli_query($conn, "
        SELECT
            sm.student_id,
            st.student_name,
            sm.question_id,
            sm.question_text,
            sm.question_type,
            sm.selected_option,
            sm.text_answer,
            sm.option_text,
            sm.submitted_at
        FROM survey_master sm
        LEFT JOIN students st ON sm.student_id = st.student_id
        WHERE sm.survey_title    = '$sv'
        AND   sm.course_code     = '$co'
        AND   sm.semester_number = '$sem'
        AND   sm.subject_code    = '$sub'
        AND   sm.student_id IS NOT NULL
        AND   sm.submitted_at IS NOT NULL
        ORDER BY sm.student_id, sm.question_id
    ");

    $grouped = [];
    while($row = mysqli_fetch_assoc($res)){
        $sid = $row['student_id'];
        if(!isset($grouped[$sid])){
            $grouped[$sid] = [
                'student_name' => $row['student_name'],
                'submitted_at' => $row['submitted_at'],
                'answers'      => []
            ];
        }
        $grouped[$sid]['answers'][$row['question_id']] = [
            'question_text'  => $row['question_text'],
            'question_type'  => $row['question_type'],
            'selected_option'=> $row['selected_option'],
            'option_text'    => $row['option_text'],
            'text_answer'    => $row['text_answer'],
        ];
    }
    return $grouped;
}

/* ═══════════════════════════════════════════════════════════
   HELPER: get analysis (option counts + averages) for a survey
   ═══════════════════════════════════════════════════════════ */
function getAnalysis($conn, $survey_title, $course_code, $semester_number, $subject_code) {
    $sv  = mysqli_real_escape_string($conn, $survey_title);
    $co  = mysqli_real_escape_string($conn, $course_code);
    $sem = mysqli_real_escape_string($conn, $semester_number);
    $sub = mysqli_real_escape_string($conn, $subject_code);

    $res = mysqli_query($conn, "
        SELECT question_id, question_text, question_type,
               selected_option, text_answer, option_text
        FROM survey_master
        WHERE survey_title    = '$sv'
        AND   course_code     = '$co'
        AND   semester_number = '$sem'
        AND   subject_code    = '$sub'
        AND   student_id IS NOT NULL
        AND   submitted_at IS NOT NULL
    ");

    $analysis = [];
    while($row = mysqli_fetch_assoc($res)){
        $qid = $row['question_id'];
        if(!isset($analysis[$qid])){
            $analysis[$qid] = [
                'question_text' => $row['question_text'],
                'question_type' => $row['question_type'],
                'options'       => [],
                'text_answers'  => [],
                'total'         => 0,
                'rating_sum'    => 0,
                'rating_count'  => 0,
            ];
        }
        if($row['question_type'] == 'text'){
            if($row['text_answer']) $analysis[$qid]['text_answers'][] = $row['text_answer'];
        } else {
            $opt = $row['option_text'] ?? 'Option '.$row['selected_option'];
            if(!isset($analysis[$qid]['options'][$opt])) $analysis[$qid]['options'][$opt] = 0;
            $analysis[$qid]['options'][$opt]++;
            if(is_numeric($row['selected_option'])){
                $analysis[$qid]['rating_sum']   += $row['selected_option'];
                $analysis[$qid]['rating_count'] ++;
            }
        }
        $analysis[$qid]['total']++;
    }
    return $analysis;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Student Feedback Analytics</title>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
/* ═══════════════════════════════════════
   UNIQUE LIGHT COLOR PALETTE
   Primary    #5B5BF6  Electric Indigo
   Green      #10B981  Emerald
   Orange     #F97316  Vivid Orange
   Pink       #EC4899  Hot Pink
   Amber      #F59E0B  Amber
   Page BG    #F4F6FF  Soft Lavender-White
   Card BG    #FFFFFF
   Surface2   #EEEEFF  Pale Indigo Wash
   Border     #DDE1F5
   Heading    #1A1A4E  Deep Navy
   Body       #3D4070
   Muted      #8B90C4
═══════════════════════════════════════ */
:root{
  --primary:       #5B5BF6;
  --primary-light: #EEEEFF;
  --primary-dark:  #3F3FCC;
  --green:         #10B981;
  --green-light:   #D1FAE5;
  --orange:        #F97316;
  --orange-light:  #FFEDD5;
  --pink:          #EC4899;
  --pink-light:    #FCE7F3;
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
  padding-bottom:80px;
}

/* ── HEADER ── */
.header{
  background:#fff;border-bottom:2px solid var(--border);
  padding:18px 40px;
  display:flex;align-items:center;justify-content:space-between;
  position:sticky;top:0;z-index:100;
  box-shadow:0 2px 14px rgba(91,91,246,.08);
}
.header-brand{display:flex;align-items:center;gap:13px}
.brand-icon{
  width:46px;height:46px;border-radius:14px;
  background:linear-gradient(135deg,#5B5BF6,#EC4899);
  display:flex;align-items:center;justify-content:center;font-size:1.35rem;
  box-shadow:0 4px 14px rgba(91,91,246,.3);
}
.brand-title{font-size:1.3rem;font-weight:800;color:var(--text-head);letter-spacing:-.4px}
.brand-sub{font-size:.78rem;color:var(--muted);margin-top:2px;font-weight:500}
.admin-pill{
  background:var(--primary-light);border:1.5px solid #C4C7FA;
  padding:6px 18px;border-radius:30px;
  font-size:.78rem;font-weight:800;color:var(--primary);
}

/* ── CONTAINER ── */
.container{max-width:1300px;margin:0 auto;padding:36px 24px 0}

/* ── STAT CARDS ── */
.stats-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:18px;margin-bottom:30px}
.stat-card{
  background:#fff;border:1.5px solid var(--border);
  border-radius:var(--radius);padding:22px 20px;
  box-shadow:var(--shadow);transition:transform .2s,box-shadow .2s;
}
.stat-card:hover{transform:translateY(-4px);box-shadow:var(--shadow-md)}
.stat-card:nth-child(1){border-top:4px solid #5B5BF6}
.stat-card:nth-child(2){border-top:4px solid #10B981}
.stat-card:nth-child(3){border-top:4px solid #F97316}
.stat-card:nth-child(4){border-top:4px solid #EC4899}
.stat-icon{
  width:44px;height:44px;border-radius:12px;
  display:flex;align-items:center;justify-content:center;
  font-size:1.3rem;margin-bottom:14px;
}
.stat-card:nth-child(1) .stat-icon{background:#EDEDFD;color:#5B5BF6}
.stat-card:nth-child(2) .stat-icon{background:#D1FAE5;color:#059669}
.stat-card:nth-child(3) .stat-icon{background:#FFEDD5;color:#EA580C}
.stat-card:nth-child(4) .stat-icon{background:#FCE7F3;color:#DB2777}
.stat-num{font-size:2.5rem;font-weight:800;line-height:1;color:var(--text-head)}
.stat-label{font-size:.73rem;color:var(--muted);margin-top:8px;font-weight:700;text-transform:uppercase;letter-spacing:.08em}

/* ── FILTER BAR ── */
.filter-bar{
  background:#fff;border:1.5px solid var(--border);
  border-radius:var(--radius);padding:20px 24px;
  margin-bottom:28px;box-shadow:var(--shadow);
}
.filter-bar form{display:flex;gap:13px;flex-wrap:wrap;align-items:flex-end}
.filter-group{display:flex;flex-direction:column;gap:6px;flex:1;min-width:155px}
.filter-group label{font-size:.71rem;font-weight:800;color:var(--muted);text-transform:uppercase;letter-spacing:.08em}
.filter-group select{
  background:var(--surface2);border:1.5px solid var(--border);
  color:var(--text-body);padding:9px 13px;border-radius:10px;
  font-size:.88rem;font-family:'Plus Jakarta Sans',sans-serif;
  outline:none;cursor:pointer;
  transition:border-color .18s,box-shadow .18s;
  appearance:none;
  background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='8'%3E%3Cpath d='M1 1l5 5 5-5' stroke='%238B90C4' stroke-width='1.8' fill='none' stroke-linecap='round'/%3E%3C/svg%3E");
  background-repeat:no-repeat;background-position:right 12px center;padding-right:32px;
}
.filter-group select:focus{border-color:var(--primary);box-shadow:0 0 0 3px rgba(91,91,246,.12)}
.btn-primary{
  background:var(--primary);color:#fff;border:none;
  padding:10px 24px;border-radius:10px;
  font-family:'Plus Jakarta Sans',sans-serif;font-weight:700;font-size:.88rem;
  cursor:pointer;white-space:nowrap;
  box-shadow:0 4px 14px rgba(91,91,246,.28);
  transition:background .18s,transform .12s;
}
.btn-primary:hover{background:var(--primary-dark);transform:translateY(-1px)}
.btn-outline{
  background:transparent;color:var(--muted);
  border:1.5px solid var(--border);padding:10px 18px;border-radius:10px;
  font-family:'Plus Jakarta Sans',sans-serif;font-size:.88rem;font-weight:600;
  cursor:pointer;white-space:nowrap;transition:color .18s,border-color .18s;
  text-decoration:none;display:inline-block;
}
.btn-outline:hover{color:var(--text-head);border-color:var(--primary)}

/* ── TABS ── */
.tabs{
  display:flex;gap:5px;margin-bottom:26px;
  background:#fff;border:1.5px solid var(--border);
  border-radius:12px;padding:5px;width:fit-content;
  box-shadow:var(--shadow);
}
.tab{
  padding:9px 26px;border-radius:9px;cursor:pointer;
  font-weight:700;font-size:.88rem;color:var(--muted);
  transition:all .18s;border:none;background:transparent;
  font-family:'Plus Jakarta Sans',sans-serif;
}
.tab:hover{background:var(--surface2);color:var(--text-body)}
.tab.active{background:var(--primary);color:#fff;box-shadow:0 4px 12px rgba(91,91,246,.28)}

/* ── SECTIONS ── */
.section{display:none}
.section.active{display:block}

/* ── SURVEY BLOCK ── */
.survey-block{
  background:#fff;border:1.5px solid var(--border);
  border-radius:var(--radius);margin-bottom:22px;overflow:hidden;
  box-shadow:var(--shadow);transition:box-shadow .2s;
}
.survey-block:hover{box-shadow:var(--shadow-md)}
.survey-header{
  padding:18px 24px;border-bottom:1.5px solid var(--border);
  display:flex;align-items:center;justify-content:space-between;
  cursor:pointer;
  background:linear-gradient(90deg,#F8F9FF,#FFFFFF);
  transition:background .18s;
}
.survey-header:hover{background:var(--primary-light)}
.survey-title-txt{font-size:1rem;font-weight:800;color:var(--text-head);letter-spacing:-.2px}
.survey-meta-txt{font-size:.78rem;color:var(--muted);margin-top:3px;font-weight:500}
.badge-count{
  background:var(--primary-light);border:1.5px solid #C4C7FA;
  color:var(--primary);padding:4px 16px;border-radius:30px;
  font-size:.79rem;font-weight:800;white-space:nowrap;
}
.badge-zero{
  background:#FEF3C7;border:1.5px solid #FCD34D;
  color:#92400E;padding:4px 16px;border-radius:30px;
  font-size:.79rem;font-weight:800;white-space:nowrap;
}
.survey-body{padding:20px 24px;display:none}
.survey-body.open{display:block}
.chevron{color:var(--muted);font-size:.95rem;transition:transform .22s;margin-left:10px;display:inline-block}
.open-header .chevron{transform:rotate(180deg)}

/* ── ZERO RESPONSES NOTICE ── */
.zero-notice{
  text-align:center;padding:36px 20px;
  color:var(--muted);font-weight:600;font-size:.9rem;
}
.zero-notice .zi{font-size:2rem;margin-bottom:8px}

/* ── STUDENT CARD ── */
.student-card{
  border:1.5px solid var(--border);border-radius:12px;
  margin-bottom:14px;overflow:hidden;
  transition:border-color .18s;
}
.student-card:hover{border-color:#C4C7FA}
.student-card-header{
  padding:13px 18px;background:#FAFAFF;
  display:flex;align-items:center;gap:14px;
  cursor:pointer;border-bottom:1.5px solid var(--border);
  transition:background .18s;
}
.student-card-header:hover{background:var(--primary-light)}
.avatar{
  width:42px;height:42px;border-radius:50%;
  background:linear-gradient(135deg,#5B5BF6,#EC4899);
  display:flex;align-items:center;justify-content:center;
  font-weight:800;font-size:1rem;color:#fff;flex-shrink:0;
  box-shadow:0 3px 10px rgba(91,91,246,.22);
}
.stu-name{font-weight:700;font-size:.95rem;color:var(--text-head)}
.stu-meta{font-size:.76rem;color:var(--muted);margin-top:2px;font-weight:500}
.stu-time{margin-left:auto;font-size:.73rem;color:var(--muted);font-weight:500;white-space:nowrap}
.student-answers{padding:16px 18px;display:none;background:#FDFEFF}
.student-answers.open{display:block}

/* ── ANSWER ROW ── */
.answer-row{display:flex;gap:12px;padding:10px 0;border-bottom:1px solid #EEEEFF}
.answer-row:last-child{border-bottom:none}
.q-num{
  width:28px;height:28px;border-radius:8px;
  background:var(--primary-light);
  display:flex;align-items:center;justify-content:center;
  font-size:.73rem;font-weight:800;color:var(--primary);
  flex-shrink:0;margin-top:1px;
}
.q-text{font-size:.83rem;color:var(--muted);margin-bottom:5px;font-weight:500}
.a-badge{display:inline-block;padding:4px 14px;border-radius:30px;font-size:.8rem;font-weight:700}
.a-badge.text{background:#D1FAE5;color:#065F46;border:1px solid #A7F3D0}
.a-badge.choice{background:var(--primary-light);color:var(--primary);border:1px solid #C4C7FA}

/* ── ANALYSIS ── */
.analysis-grid{display:grid;grid-template-columns:1fr 1fr;gap:20px}
@media(max-width:900px){.analysis-grid{grid-template-columns:1fr}}
.analysis-card{
  background:#fff;border:1.5px solid var(--border);
  border-radius:14px;padding:22px;
  box-shadow:var(--shadow);transition:box-shadow .2s,transform .2s;
}
.analysis-card:hover{box-shadow:var(--shadow-md);transform:translateY(-2px)}
.analysis-card h4{font-size:.95rem;font-weight:800;color:var(--text-head);margin-bottom:4px}
.analysis-card .q-sub{font-size:.76rem;color:var(--muted);margin-bottom:18px;font-weight:600}
.option-bar-wrap{margin-bottom:12px}
.option-label{display:flex;justify-content:space-between;font-size:.82rem;margin-bottom:5px;font-weight:600;color:var(--text-body)}
.option-label span:last-child{color:var(--muted)}
.bar-track{background:#EEEEFF;border-radius:30px;height:10px;overflow:hidden}
.bar-fill{
  height:100%;border-radius:30px;
  background:linear-gradient(90deg,#5B5BF6,#EC4899);
  transition:width .6s cubic-bezier(.4,0,.2,1);
}
.avg-badge{
  display:inline-flex;align-items:center;gap:6px;
  background:#FEF3C7;border:1.5px solid #FCD34D;
  padding:5px 16px;border-radius:30px;
  font-size:.82rem;font-weight:800;color:#92400E;margin-top:12px;
}
.text-chip{
  display:inline-block;background:#F0FDF4;
  border:1px solid #BBF7D0;border-radius:8px;
  padding:6px 13px;font-size:.82rem;margin:4px 4px 0 0;
  color:#065F46;font-weight:500;
}
.no-data{
  text-align:center;padding:70px 20px;color:var(--muted);
  background:#fff;border:1.5px solid var(--border);
  border-radius:var(--radius);
}
.no-data .icon{font-size:2.8rem;margin-bottom:14px}
.no-data p{font-size:.95rem;font-weight:600}

/* ── RESPONSIVE ── */
@media(max-width:760px){
  .stats-grid{grid-template-columns:repeat(2,1fr)}
  .header{padding:14px 18px}
  .container{padding:18px 14px 0}
}
</style>
</head>
<body>

<!-- HEADER -->
<div class="header">
  <div class="header-brand">
    <div class="brand-icon">📊</div>
    <div>
      <div class="brand-title">Student Feedback Analytics</div>
      <div class="brand-sub">Survey responses · Analysis · Insights</div>
    </div>
  </div>
  <div class="admin-pill">⚙️ Admin Panel</div>
</div>

<div class="container">

  <!-- STAT CARDS -->
  <div class="stats-grid">
    <div class="stat-card">
      <div class="stat-icon">📋</div>
      <div class="stat-num"><?= $stats['total_surveys'] ?? 0 ?></div>
      <div class="stat-label">Surveys Assigned</div>
    </div>
    <div class="stat-card">
      <div class="stat-icon">👨‍🎓</div>
      <div class="stat-num"><?= $stats['total_students'] ?? 0 ?></div>
      <div class="stat-label">Students Responded</div>
    </div>
    <div class="stat-card">
      <div class="stat-icon">🏫</div>
      <div class="stat-num"><?= $stats['total_courses'] ?? 0 ?></div>
      <div class="stat-label">Courses Covered</div>
    </div>
    <div class="stat-card">
      <div class="stat-icon">📚</div>
      <div class="stat-num"><?= $stats['total_subjects'] ?? 0 ?></div>
      <div class="stat-label">Subjects Covered</div>
    </div>
  </div>

  <!-- FILTER BAR -->
  <div class="filter-bar">
    <form method="GET">
      <div class="filter-group">
        <label>Survey</label>
        <select name="survey">
          <option value="">All Surveys</option>
          <?php
          /* Reset pointer since it may have been iterated */
          mysqli_data_seek($surveys_list, 0);
          while($s = mysqli_fetch_assoc($surveys_list)){ ?>
          <option value="<?= htmlspecialchars($s['survey_title']) ?>"
            <?= $filter_survey == $s['survey_title'] ? 'selected' : '' ?>>
            <?= htmlspecialchars($s['survey_title']) ?>
          </option>
          <?php } ?>
        </select>
      </div>
      <div class="filter-group">
        <label>Course</label>
        <select name="course">
          <option value="">All Courses</option>
          <?php while($c = mysqli_fetch_assoc($courses_list)){ ?>
          <option value="<?= htmlspecialchars($c['course_code']) ?>"
            <?= $filter_course == $c['course_code'] ? 'selected' : '' ?>>
            <?= htmlspecialchars($c['course_code']) ?>
            <?= $c['course_name'] ? ' - '.htmlspecialchars($c['course_name']) : '' ?>
          </option>
          <?php } ?>
        </select>
      </div>
      <div class="filter-group">
        <label>Semester</label>
        <select name="semester">
          <option value="">All Semesters</option>
          <?php while($sm = mysqli_fetch_assoc($sems_list)){ ?>
          <option value="<?= htmlspecialchars($sm['semester_number']) ?>"
            <?= $filter_sem == $sm['semester_number'] ? 'selected' : '' ?>>
            Semester <?= htmlspecialchars($sm['semester_number']) ?>
          </option>
          <?php } ?>
        </select>
      </div>
      <div class="filter-group">
        <label>Subject</label>
        <select name="subject">
          <option value="">All Subjects</option>
          <?php while($sub = mysqli_fetch_assoc($subjects_list)){ ?>
          <option value="<?= htmlspecialchars($sub['subject_code']) ?>"
            <?= $filter_subject == $sub['subject_code'] ? 'selected' : '' ?>>
            <?= htmlspecialchars($sub['subject_name'] ?? $sub['subject_code']) ?>
          </option>
          <?php } ?>
        </select>
      </div>
      <button class="btn-primary" type="submit">🔍 Apply Filter</button>
      <a href="admin_student_feedback.php" class="btn-outline">↺ Reset</a>
    </form>
  </div>

  <!-- TABS -->
  <div class="tabs">
    <button class="tab active" onclick="switchTab('responses',this)">📝 Responses</button>
    <button class="tab" onclick="switchTab('analysis',this)">📊 Analysis</button>
  </div>

  <!-- ══════════════════════ RESPONSES TAB ══════════════════════ -->
  <div id="tab-responses" class="section active">

    <?php
    $row_count = mysqli_num_rows($assigned_surveys);
    if($row_count == 0){ ?>
      <div class="no-data">
        <div class="icon">🗂️</div>
        <p>No surveys assigned yet. Go to <strong>Assign Survey</strong> to assign one.</p>
      </div>
    <?php }

    /* Reset result pointer */
    if($row_count > 0) mysqli_data_seek($assigned_surveys, 0);

    while($sv = mysqli_fetch_assoc($assigned_surveys)):
        $svTitle    = $sv['survey_title'];
        $svCourse   = $sv['course_code'];
        $svSem      = $sv['semester_number'];
        $svSubject  = $sv['subject_code'];
        $svYear     = $sv['academic_year'];
        $subName    = $sv['subject_name'] ?? '';
        $facName    = $sv['faculty_name'] ?? '';
        $blockId    = 'sv_'.md5($svTitle.$svCourse.$svSem.$svSubject);

        /* Get student responses for THIS specific assignment */
        $responses  = getResponses($conn, $svTitle, $svCourse, $svSem, $svSubject);
        $respCount  = count($responses);
    ?>

    <div class="survey-block">
      <!-- Survey Header -->
      <div class="survey-header" onclick="toggleBlock('<?= $blockId ?>',this)">
        <div style="flex:1">
          <div class="survey-title-txt">📋 <?= htmlspecialchars($svTitle) ?></div>
          <div class="survey-meta-txt">
            <?= htmlspecialchars($sv['course_code']) ?>
            <?= $sv['course_name'] ? ' · '.htmlspecialchars($sv['course_name']) : '' ?>
            · Sem <?= htmlspecialchars($svSem) ?>
            · <?= htmlspecialchars($svYear) ?>
            <?php if($sv['survey_type'] != 'Others' && $subName){ ?>
              · <?= htmlspecialchars($subName) ?>
            <?php } ?>
            <?php if($facName && $sv['survey_type'] != 'Others'){ ?>
              · 👤 <?= htmlspecialchars($facName) ?>
            <?php } ?>
          </div>
        </div>
        <div style="display:flex;align-items:center;gap:10px">
          <?php if($respCount > 0){ ?>
            <div class="badge-count"><?= $respCount ?> response<?= $respCount != 1 ? 's' : '' ?></div>
          <?php } else { ?>
            <div class="badge-zero">⏳ 0 responses</div>
          <?php } ?>
          <span class="chevron">▼</span>
        </div>
      </div>

      <!-- Survey Body -->
      <div id="<?= $blockId ?>" class="survey-body">

        <?php if($respCount == 0){ ?>
          <div class="zero-notice">
            <div class="zi">📭</div>
            No students have submitted this survey yet.
          </div>

        <?php } else {
          foreach($responses as $student_id => $data):
            $initials = strtoupper(substr($data['student_name'] ?? 'S', 0, 1));
            $cardId   = 'st_'.md5($blockId.$student_id);
        ?>
          <div class="student-card">
            <div class="student-card-header" onclick="toggleBlock('<?= $cardId ?>',this)">
              <div class="avatar"><?= $initials ?></div>
              <div>
                <div class="stu-name"><?= htmlspecialchars($data['student_name'] ?? 'Unknown') ?></div>
                <div class="stu-meta">ID: <?= htmlspecialchars($student_id) ?></div>
              </div>
              <div class="stu-time">
                🕐 <?= date('d M Y, h:i A', strtotime($data['submitted_at'])) ?>
                <span class="chevron" style="margin-left:8px">▼</span>
              </div>
            </div>
            <div id="<?= $cardId ?>" class="student-answers">
              <?php foreach($data['answers'] as $qid => $ans){ ?>
              <div class="answer-row">
                <div class="q-num"><?= $qid ?></div>
                <div style="flex:1">
                  <div class="q-text"><?= htmlspecialchars($ans['question_text']) ?></div>
                  <div>
                    <?php if($ans['question_type'] == 'text'){ ?>
                      <span class="a-badge text">✍️ <?= htmlspecialchars($ans['text_answer'] ?? '—') ?></span>
                    <?php } else { ?>
                      <span class="a-badge choice">
                        <?= htmlspecialchars($ans['option_text'] ?? 'Option '.$ans['selected_option']) ?>
                        <?php if($ans['selected_option'] !== null){ ?>
                          <span style="opacity:.5;font-size:.74rem;margin-left:4px">(<?= $ans['selected_option'] ?>)</span>
                        <?php } ?>
                      </span>
                    <?php } ?>
                  </div>
                </div>
              </div>
              <?php } ?>
            </div>
          </div>
        <?php endforeach; } ?>

      </div><!-- survey-body -->
    </div><!-- survey-block -->

    <?php endwhile; ?>

  </div><!-- #tab-responses -->


  <!-- ══════════════════════ ANALYSIS TAB ══════════════════════ -->
  <div id="tab-analysis" class="section">

    <?php
    if($row_count > 0) mysqli_data_seek($assigned_surveys, 0);

    $has_any_analysis = false;

    while($sv = mysqli_fetch_assoc($assigned_surveys)):
        $svTitle   = $sv['survey_title'];
        $svCourse  = $sv['course_code'];
        $svSem     = $sv['semester_number'];
        $svSubject = $sv['subject_code'];
        $blockId2  = 'an_'.md5($svTitle.$svCourse.$svSem.$svSubject);

        $analysis = getAnalysis($conn, $svTitle, $svCourse, $svSem, $svSubject);
        if(empty($analysis)) continue;
        $has_any_analysis = true;
    ?>

    <div class="survey-block" style="margin-bottom:24px">
      <div class="survey-header" onclick="toggleBlock('<?= $blockId2 ?>',this)">
        <div>
          <div class="survey-title-txt">📋 <?= htmlspecialchars($svTitle) ?></div>
          <div class="survey-meta-txt">
            <?= htmlspecialchars($svCourse) ?> · Sem <?= htmlspecialchars($svSem) ?>
            <?= $sv['subject_name'] && $sv['survey_type'] != 'Others' ? ' · '.htmlspecialchars($sv['subject_name']) : '' ?>
            · <?= count($analysis) ?> question<?= count($analysis) != 1 ? 's' : '' ?> analysed
          </div>
        </div>
        <span class="chevron">▼</span>
      </div>

      <div id="<?= $blockId2 ?>" class="survey-body" style="display:none">
        <div class="analysis-grid">
          <?php foreach($analysis as $qid => $qdata){ ?>
          <div class="analysis-card">
            <h4>Q<?= $qid ?>. <?= htmlspecialchars($qdata['question_text']) ?></h4>
            <div class="q-sub">
              Type: <?= ucfirst($qdata['question_type']) ?> · Responses: <strong><?= $qdata['total'] ?></strong>
            </div>

            <?php if($qdata['question_type'] == 'text'){ ?>
              <div>
                <?php foreach($qdata['text_answers'] as $ta){ ?>
                  <div class="text-chip">💬 <?= htmlspecialchars($ta) ?></div>
                <?php } ?>
                <?php if(empty($qdata['text_answers'])){ ?>
                  <span style="color:var(--muted);font-size:.85rem;font-weight:600">No text responses.</span>
                <?php } ?>
              </div>
            <?php } else {
              $total_votes = array_sum($qdata['options']);
              arsort($qdata['options']);
              foreach($qdata['options'] as $opt_label => $cnt){
                $pct = $total_votes > 0 ? round($cnt / $total_votes * 100) : 0; ?>
                <div class="option-bar-wrap">
                  <div class="option-label">
                    <span><?= htmlspecialchars($opt_label) ?></span>
                    <span><?= $cnt ?> (<?= $pct ?>%)</span>
                  </div>
                  <div class="bar-track">
                    <div class="bar-fill" style="width:<?= $pct ?>%"></div>
                  </div>
                </div>
              <?php }
              if($qdata['rating_count'] > 0){
                $avg = round($qdata['rating_sum'] / $qdata['rating_count'], 2); ?>
                <div class="avg-badge">⭐ Average Score: <?= $avg ?></div>
              <?php } ?>
            <?php } ?>
          </div>
          <?php } ?>
        </div><!-- analysis-grid -->
      </div><!-- survey-body -->
    </div><!-- survey-block -->

    <?php endwhile;

    if(!$has_any_analysis){ ?>
      <div class="no-data">
        <div class="icon">📉</div>
        <p>No submitted responses to analyse yet.</p>
      </div>
    <?php } ?>

  </div><!-- #tab-analysis -->

</div><!-- .container -->

<script>
function switchTab(name, btn){
  document.querySelectorAll('.section').forEach(s => s.classList.remove('active'));
  document.querySelectorAll('.tab').forEach(t => t.classList.remove('active'));
  document.getElementById('tab-' + name).classList.add('active');
  btn.classList.add('active');
}

function toggleBlock(id, header){
  const body    = document.getElementById(id);
  const chevron = header.querySelector('.chevron');
  const isOpen  = body.style.display === 'block';
  body.style.display = isOpen ? 'none' : 'block';
  if(chevron) chevron.style.transform = isOpen ? '' : 'rotate(180deg)';
  if(isOpen)  header.classList.remove('open-header');
  else        header.classList.add('open-header');
}
</script>
</body>
</html>