<?php
include("../includes/auth.php");
include("../includes/db.php");

if($_SESSION['user_type'] != 'Admin') exit("Access Denied");

/* ===== FILTER VALUES ===== */
$filter_course   = isset($_GET['course_code'])     ? trim($_GET['course_code'])     : '';
$filter_sem      = isset($_GET['semester_number']) ? trim($_GET['semester_number']) : '';
$filter_year     = isset($_GET['academic_year'])   ? trim($_GET['academic_year'])   : '';
$filter_form_id  = isset($_GET['survey_form_id'])  ? trim($_GET['survey_form_id'])  : '';

/* ===== DROPDOWN DATA ===== */
$courses   = mysqli_query($conn, "SELECT DISTINCT course_code FROM surveys ORDER BY course_code");
$semesters = mysqli_query($conn, "SELECT DISTINCT semester_number FROM surveys ORDER BY semester_number");
$years     = mysqli_query($conn, "SELECT DISTINCT academic_year FROM surveys ORDER BY academic_year DESC");
$forms     = mysqli_query($conn, "SELECT DISTINCT survey_form_id FROM surveys ORDER BY survey_form_id");

/* ===== MAIN DATA ===== */
$responses   = [];
$questions   = [];
$by_student  = [];
$analysis    = [];
$survey_info = null;
$has_filter  = $filter_course && $filter_sem && $filter_year && $filter_form_id;

if($has_filter){

    $fc  = mysqli_real_escape_string($conn, $filter_course);
    $fs  = mysqli_real_escape_string($conn, $filter_sem);
    $fy  = mysqli_real_escape_string($conn, $filter_year);
    $fid = mysqli_real_escape_string($conn, $filter_form_id);

    /* ---- GET SURVEY ROW ---- */
    $survey_info = mysqli_fetch_assoc(mysqli_query($conn,"
        SELECT * FROM surveys
        WHERE course_code     = '$fc'
        AND   semester_number = '$fs'
        AND   academic_year   = '$fy'
        AND   survey_form_id  = '$fid'
        LIMIT 1
    "));

    if($survey_info){
        $survey_id = $survey_info['survey_id'];

        /* ---- FETCH QUESTIONS ---- */
        /* survey_questions columns: question_id, survey_form_id, question_text,
           question_order, option_1, option_2, option_3, option_4, option_5    */
        $q_res = mysqli_query($conn,"
            SELECT question_id, question_text, question_order,
                   option_1, option_2, option_3, option_4, option_5
            FROM survey_questions
            WHERE survey_form_id = '$fid'
            ORDER BY question_order ASC, question_id ASC
        ");
        while($q = mysqli_fetch_assoc($q_res)){
            $opts = [];
            for($i = 1; $i <= 5; $i++){
                if(!empty($q['option_'.$i])) $opts[] = $q['option_'.$i];
            }
            $q['options_list'] = $opts;
            $questions[$q['question_id']] = $q;
        }

        /* ---- FETCH RESPONSES ----
           survey_responses columns:
           response_id, survey_id, survey_form_id, student_id, selected_option, submitted_at
           NOTE: NO question_id column — each row is ONE answer for the whole form.
           Multiple rows per student = answers to multiple questions (in order of response_id).
        */
        $r_res = mysqli_query($conn,"
            SELECT
                sr.response_id,
                sr.student_id,
                st.student_name,
                sr.survey_form_id,
                sr.selected_option,
                sr.submitted_at
            FROM survey_responses sr
            JOIN students st ON sr.student_id = st.student_id
            WHERE sr.survey_id = '$survey_id'
            ORDER BY sr.student_id ASC, sr.response_id ASC
        ");
        while($row = mysqli_fetch_assoc($r_res)){
            $responses[] = $row;
        }

        /*
         * MATCHING LOGIC:
         * Because there is no question_id in survey_responses, we match each
         * student's answers to questions in question_order sequence.
         * Student's 1st response row → Q1, 2nd row → Q2, etc.
         */

        // Group response rows by student in order
        $student_rows = [];
        foreach($responses as $row){
            $student_rows[$row['student_id']][] = $row;
        }

        $q_ids_ordered = array_keys($questions); // already ordered by question_order

        foreach($student_rows as $sid => $rows){
            $by_student[$sid] = [
                'student_id'   => $rows[0]['student_id'],
                'student_name' => $rows[0]['student_name'],
                'submitted_at' => $rows[0]['submitted_at'],
                'answers'      => []
            ];
            foreach($rows as $idx => $row){
                if(isset($q_ids_ordered[$idx])){
                    $qid = $q_ids_ordered[$idx];
                    $sel = $row['selected_option'];
                    $by_student[$sid]['answers'][$qid] = $sel;

                    // Build analysis
                    if(!isset($analysis[$qid]))       $analysis[$qid] = [];
                    if(!isset($analysis[$qid][$sel])) $analysis[$qid][$sel] = 0;
                    $analysis[$qid][$sel]++;
                }
            }
        }

        // Sort each question's options by count DESC
        foreach($analysis as &$opts){ arsort($opts); }
        unset($opts);

    } // end if($survey_info)
} // end if($has_filter)

$bar_colors = ['#2980b9','#27ae60','#e67e22','#8e44ad','#e74c3c','#16a085','#d35400','#2c3e50'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Admin – Survey Feedback</title>
<style>
*{box-sizing:border-box;margin:0;padding:0}
body{font-family:Arial,sans-serif;background:#f4f6f9;color:#333;font-size:14px}
.container{width:95%;max-width:1200px;margin:30px auto;padding-bottom:50px}
h1{margin-bottom:22px;color:#2c3e50;font-size:22px}
h2{color:#2c3e50;font-size:16px;margin-bottom:14px}

.card{background:#fff;padding:22px 25px;border-radius:8px;
      box-shadow:0 2px 8px rgba(0,0,0,.08);margin-bottom:22px}

/* Filter */
.filter-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:14px;margin-bottom:16px}
.filter-grid label{font-size:12px;color:#555;display:block;margin-bottom:4px;font-weight:bold}
.filter-grid select{width:100%;padding:8px 10px;border:1px solid #ccc;border-radius:5px;
                    font-size:13px;background:#fafafa}
.filter-grid select:focus{outline:none;border-color:#2980b9}
.btn-filter{padding:9px 28px;background:#2980b9;color:#fff;border:none;border-radius:5px;
            cursor:pointer;font-size:14px}
.btn-filter:hover{background:#1a6fa0}
.btn-reset{padding:9px 18px;background:#95a5a6;color:#fff;border:none;border-radius:5px;
           cursor:pointer;font-size:14px;margin-left:8px;text-decoration:none;display:inline-block}
.btn-reset:hover{background:#7f8c8d}

/* Meta */
.meta-banner{display:flex;flex-wrap:wrap;gap:10px;margin-top:8px}
.meta-pill{background:#eaf4fb;color:#2980b9;border-radius:20px;
           padding:5px 14px;font-size:13px;font-weight:bold}

/* Summary boxes */
.summary{display:flex;flex-wrap:wrap;gap:14px;margin-bottom:22px}
.s-box{background:#fff;border-radius:8px;padding:16px 22px;
       box-shadow:0 2px 6px rgba(0,0,0,.08);text-align:center;flex:1;min-width:130px}
.s-box .num{font-size:28px;font-weight:bold;color:#2980b9}
.s-box .lbl{font-size:12px;color:#777;margin-top:3px}

/* Tabs */
.tabs{display:flex;gap:0;border-bottom:2px solid #2980b9;margin-bottom:0}
.tab-btn{padding:10px 22px;background:#ecf0f1;border:none;cursor:pointer;font-size:14px;
         color:#555;border-radius:6px 6px 0 0;margin-right:4px;transition:background .2s}
.tab-btn.active{background:#2980b9;color:#fff;font-weight:bold}
.tab-btn:hover:not(.active){background:#d5e8f5}
.tab-content{display:none;padding-top:22px}
.tab-content.active{display:block}

/* Table */
.tbl-wrap{overflow-x:auto}
.tbl{width:100%;border-collapse:collapse;font-size:13px;min-width:500px}
.tbl th{background:#2980b9;color:#fff;padding:9px 10px;text-align:left;white-space:nowrap}
.tbl td{padding:8px 10px;border-bottom:1px solid #eee;vertical-align:middle}
.tbl tr:nth-child(even) td{background:#f9f9f9}
.tbl tr:hover td{background:#eaf4fb}
.badge-ans{display:inline-block;background:#eaf4fb;color:#1a6fa0;border-radius:4px;
           padding:2px 8px;font-size:12px;font-weight:bold}
.badge-none{color:#ccc;font-size:12px}

/* Analysis card */
.q-analysis-card{background:#fff;border-radius:8px;padding:20px 24px;
                  box-shadow:0 2px 6px rgba(0,0,0,.08);margin-bottom:20px;
                  border-left:5px solid #2980b9}
.q-num-badge{font-size:11px;background:#2980b9;color:#fff;border-radius:10px;
             padding:2px 10px;display:inline-block;margin-bottom:8px}
.q-text{font-size:15px;font-weight:bold;color:#2c3e50;margin-bottom:6px;line-height:1.5}
.q-total{font-size:12px;color:#888;margin-bottom:14px}
.options-avail{margin-bottom:14px;padding:8px 14px;background:#f8f9fa;
               border-radius:6px;font-size:12px;color:#555}
.options-avail span{display:inline-block;margin:3px 5px 3px 0;background:#eaf4fb;
                    color:#2980b9;border-radius:4px;padding:2px 8px}

.bar-row{margin-bottom:13px}
.bar-label{font-size:13px;margin-bottom:4px;display:flex;justify-content:space-between;
           align-items:center;gap:8px}
.bar-label .opt-name{flex:1;word-break:break-word;color:#444}
.bar-label .vote-info{white-space:nowrap;font-weight:bold;color:#2980b9;font-size:12px}
.bar-track{background:#ecf0f1;border-radius:20px;height:26px;overflow:hidden}
.bar-fill{height:100%;border-radius:20px;min-width:3px;display:flex;align-items:center;
          padding-left:10px;color:#fff;font-size:11px;font-weight:bold}

.top-badge{display:inline-block;background:#fef9e7;color:#d68910;border:1px solid #f9ca24;
           font-size:12px;border-radius:12px;padding:4px 14px;margin-top:10px}

/* Legend */
.q-legend{margin-top:16px;padding:12px 16px;background:#f8f9fa;border-radius:6px;font-size:13px}
.q-legend div{margin:5px 0;color:#555}

/* States */
.no-data{color:#999;font-style:italic;padding:10px 0}
.info-box{background:#fef9e7;border-left:4px solid #f39c12;
          padding:14px 18px;border-radius:6px;font-size:14px;color:#7d6608}
</style>
</head>
<body>
<div class="container">

<h1>📊 Survey Feedback &amp; Analysis</h1>

<!-- ===== FILTER CARD ===== -->
<div class="card">
    <h2>🔍 Filter Survey</h2>
    <form method="GET">
        <div class="filter-grid">

            <div>
                <label>Course Code</label>
                <select name="course_code">
                    <option value="">-- Select Course --</option>
                    <?php while($r = mysqli_fetch_assoc($courses)):
                        $sel = ($filter_course == $r['course_code']) ? 'selected' : ''; ?>
                    <option value="<?php echo htmlspecialchars($r['course_code']); ?>" <?php echo $sel; ?>>
                        <?php echo htmlspecialchars($r['course_code']); ?>
                    </option>
                    <?php endwhile; ?>
                </select>
            </div>

            <div>
                <label>Semester</label>
                <select name="semester_number">
                    <option value="">-- Select Semester --</option>
                    <?php while($r = mysqli_fetch_assoc($semesters)):
                        $sel = ($filter_sem == $r['semester_number']) ? 'selected' : ''; ?>
                    <option value="<?php echo htmlspecialchars($r['semester_number']); ?>" <?php echo $sel; ?>>
                        Semester <?php echo htmlspecialchars($r['semester_number']); ?>
                    </option>
                    <?php endwhile; ?>
                </select>
            </div>

            <div>
                <label>Academic Year</label>
                <select name="academic_year">
                    <option value="">-- Select Year --</option>
                    <?php while($r = mysqli_fetch_assoc($years)):
                        $sel = ($filter_year == $r['academic_year']) ? 'selected' : ''; ?>
                    <option value="<?php echo htmlspecialchars($r['academic_year']); ?>" <?php echo $sel; ?>>
                        <?php echo htmlspecialchars($r['academic_year']); ?>
                    </option>
                    <?php endwhile; ?>
                </select>
            </div>

            <div>
                <label>Survey Form ID</label>
                <select name="survey_form_id">
                    <option value="">-- Select Form --</option>
                    <?php while($r = mysqli_fetch_assoc($forms)):
                        $sel = ($filter_form_id == $r['survey_form_id']) ? 'selected' : ''; ?>
                    <option value="<?php echo htmlspecialchars($r['survey_form_id']); ?>" <?php echo $sel; ?>>
                        Form <?php echo htmlspecialchars($r['survey_form_id']); ?>
                    </option>
                    <?php endwhile; ?>
                </select>
            </div>

        </div>
        <button class="btn-filter" type="submit">🔍 Apply Filter</button>
        <a class="btn-reset" href="admin_view_feedback.php">↺ Reset</a>
    </form>
</div>

<?php if(!$has_filter): ?>

    <div class="info-box">👆 Please select all four filters above and click <strong>Apply Filter</strong> to view results.</div>

<?php elseif(!$survey_info): ?>

    <div class="info-box">⚠️ No survey found matching the selected filters. Please try a different combination.</div>

<?php else:
    $total_students  = count($by_student);
    $total_responses = count($responses);
    $total_questions = count($questions);
?>

<!-- ===== SURVEY META ===== -->
<div class="card">
    <h2>📋 <?php echo htmlspecialchars($survey_info['survey_title']); ?></h2>
    <div class="meta-banner">
        <span class="meta-pill">📚 <?php echo htmlspecialchars($survey_info['course_code']); ?></span>
        <span class="meta-pill">🎓 Semester <?php echo htmlspecialchars($survey_info['semester_number']); ?></span>
        <span class="meta-pill">📅 <?php echo htmlspecialchars($survey_info['academic_year']); ?></span>
        <span class="meta-pill">📝 Form ID: <?php echo htmlspecialchars($survey_info['survey_form_id']); ?></span>
        <span class="meta-pill">🔵 <?php echo htmlspecialchars($survey_info['status']); ?></span>
        <?php if(!empty($survey_info['subject_code'])): ?>
        <span class="meta-pill">📖 <?php echo htmlspecialchars($survey_info['subject_code']); ?></span>
        <?php endif; ?>
        <?php if(!empty($survey_info['faculty_id'])): ?>
        <span class="meta-pill">👨‍🏫 Faculty: <?php echo htmlspecialchars($survey_info['faculty_id']); ?></span>
        <?php endif; ?>
    </div>
</div>

<!-- ===== SUMMARY BOXES ===== -->
<div class="summary">
    <div class="s-box">
        <div class="num"><?php echo $total_students; ?></div>
        <div class="lbl">Students Responded</div>
    </div>
    <div class="s-box">
        <div class="num"><?php echo $total_questions; ?></div>
        <div class="lbl">Total Questions</div>
    </div>
    <div class="s-box">
        <div class="num"><?php echo $total_responses; ?></div>
        <div class="lbl">Total Answers</div>
    </div>
    <div class="s-box">
        <div class="num"><?php echo htmlspecialchars($survey_info['status']); ?></div>
        <div class="lbl">Survey Status</div>
    </div>
</div>

<!-- ===== TABS ===== -->
<div class="card" style="padding-bottom:28px">

    <div class="tabs">
        <button class="tab-btn active" onclick="showTab('tab-analysis',this)">📈 Question Analysis</button>
        <button class="tab-btn"        onclick="showTab('tab-students',this)">👩‍🎓 Per-Student View</button>
        <button class="tab-btn"        onclick="showTab('tab-raw',this)">🗂️ All Responses</button>
    </div>

    <!-- ====== TAB 1: QUESTION-WISE ANALYSIS ====== -->
    <div id="tab-analysis" class="tab-content active">

        <?php if(empty($questions)): ?>
            <div class="info-box">
                ⚠️ No questions found in <code>survey_questions</code> for
                Form ID <strong><?php echo htmlspecialchars($filter_form_id); ?></strong>.
            </div>

        <?php elseif(empty($analysis)): ?>
            <div class="info-box">No student responses recorded yet for this survey.</div>

        <?php else:
            $qnum = 1;
            foreach($questions as $qid => $qdata):
                $opt_counts = isset($analysis[$qid]) ? $analysis[$qid] : [];
                $q_total    = array_sum($opt_counts);
                $top_opt    = $opt_counts ? array_key_first($opt_counts) : null;
        ?>

        <div class="q-analysis-card">
            <span class="q-num-badge">Question <?php echo $qnum++; ?></span>
            <div class="q-text"><?php echo htmlspecialchars($qdata['question_text']); ?></div>

            <?php if(!empty($qdata['options_list'])): ?>
            <div class="options-avail">
                <strong>Available Options:</strong>
                <?php foreach($qdata['options_list'] as $o): ?>
                    <span><?php echo htmlspecialchars($o); ?></span>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>

            <?php if($q_total == 0): ?>
                <p class="no-data">No answers recorded for this question yet.</p>
            <?php else: ?>

                <div class="q-total">📊 <?php echo $q_total; ?> response<?php echo $q_total!=1?'s':''; ?></div>

                <?php
                // Merge: show all available options (even 0 count)
                $all_opts = [];
                foreach($qdata['options_list'] as $o) $all_opts[$o] = isset($opt_counts[$o]) ? $opt_counts[$o] : 0;
                // Add any answer that doesn't match a listed option (data safety)
                foreach($opt_counts as $o => $c) if(!isset($all_opts[$o])) $all_opts[$o] = $c;
                arsort($all_opts);

                $ci = 0;
                foreach($all_opts as $opt => $cnt):
                    $pct = $q_total > 0 ? round(($cnt / $q_total) * 100, 1) : 0;
                    $col = $cnt > 0 ? $bar_colors[$ci % count($bar_colors)] : '#ddd';
                ?>
                <div class="bar-row">
                    <div class="bar-label">
                        <span class="opt-name" style="<?php echo $cnt==0?'color:#bbb':''; ?>">
                            <?php echo htmlspecialchars($opt); ?>
                        </span>
                        <span class="vote-info" style="<?php echo $cnt==0?'color:#bbb':''; ?>">
                            <?php echo $cnt; ?> vote<?php echo $cnt!=1?'s':''; ?> &nbsp;(<?php echo $pct; ?>%)
                        </span>
                    </div>
                    <div class="bar-track">
                        <div class="bar-fill" style="width:<?php echo $pct; ?>%;background:<?php echo $col; ?>">
                            <?php if($pct >= 10) echo $pct.'%'; ?>
                        </div>
                    </div>
                </div>
                <?php $ci++; endforeach; ?>

                <?php if($top_opt): ?>
                <div class="top-badge">⭐ Most chosen: <strong><?php echo htmlspecialchars($top_opt); ?></strong></div>
                <?php endif; ?>

            <?php endif; ?>
        </div>

        <?php endforeach; endif; ?>
    </div><!-- /tab-analysis -->


    <!-- ====== TAB 2: PER-STUDENT TABLE ====== -->
    <div id="tab-students" class="tab-content">

        <?php if(empty($by_student)): ?>
            <p class="no-data">No responses submitted yet.</p>
        <?php else: ?>

        <div class="tbl-wrap">
        <table class="tbl">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Student ID</th>
                    <th>Student Name</th>
                    <?php $qnum=1; foreach($questions as $qid => $q): ?>
                    <th title="<?php echo htmlspecialchars($q['question_text']); ?>">
                        Q<?php echo $qnum++; ?>
                    </th>
                    <?php endforeach; ?>
                    <th>Submitted At</th>
                </tr>
            </thead>
            <tbody>
            <?php $rn=1; foreach($by_student as $sid => $sdata): ?>
                <tr>
                    <td><?php echo $rn++; ?></td>
                    <td><?php echo htmlspecialchars($sdata['student_id']); ?></td>
                    <td><?php echo htmlspecialchars($sdata['student_name']); ?></td>
                    <?php foreach($questions as $qid => $q):
                        $ans = isset($sdata['answers'][$qid]) ? $sdata['answers'][$qid] : null;
                    ?>
                    <td>
                        <?php if($ans !== null): ?>
                            <span class="badge-ans"><?php echo htmlspecialchars($ans); ?></span>
                        <?php else: ?>
                            <span class="badge-none">—</span>
                        <?php endif; ?>
                    </td>
                    <?php endforeach; ?>
                    <td><?php echo htmlspecialchars($sdata['submitted_at']); ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>

        <!-- Question Legend -->
        <?php if(!empty($questions)): ?>
        <div class="q-legend">
            <strong>📋 Question Legend (hover column headers for full text):</strong>
            <?php $qnum=1; foreach($questions as $qid => $q): ?>
            <div>
                <strong style="color:#2980b9">Q<?php echo $qnum++; ?>:</strong>
                <?php echo htmlspecialchars($q['question_text']); ?>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <?php endif; ?>
    </div><!-- /tab-students -->


    <!-- ====== TAB 3: ALL RAW RESPONSES ====== -->
    <div id="tab-raw" class="tab-content">

        <?php if(empty($responses)): ?>
            <p class="no-data">No responses submitted yet.</p>
        <?php else: ?>

        <div class="tbl-wrap">
        <table class="tbl">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Response ID</th>
                    <th>Student ID</th>
                    <th>Student Name</th>
                    <th>Selected Option</th>
                    <th>Submitted At</th>
                </tr>
            </thead>
            <tbody>
            <?php $rn=1; foreach($responses as $row): ?>
                <tr>
                    <td><?php echo $rn++; ?></td>
                    <td><?php echo htmlspecialchars($row['response_id']); ?></td>
                    <td><?php echo htmlspecialchars($row['student_id']); ?></td>
                    <td><?php echo htmlspecialchars($row['student_name']); ?></td>
                    <td><span class="badge-ans"><?php echo htmlspecialchars($row['selected_option']); ?></span></td>
                    <td><?php echo htmlspecialchars($row['submitted_at']); ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>

        <?php endif; ?>
    </div><!-- /tab-raw -->

</div><!-- /card tabs -->

<?php endif; // end survey found ?>

</div><!-- /container -->

<script>
function showTab(tabId, btn){
    document.querySelectorAll('.tab-content').forEach(t => t.classList.remove('active'));
    document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
    document.getElementById(tabId).classList.add('active');
    btn.classList.add('active');
}
</script>
</body>
</html>