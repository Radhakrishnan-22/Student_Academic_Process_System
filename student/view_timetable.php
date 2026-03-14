<?php
include("../includes/auth.php");
include("../includes/db.php");

/* ===== ALLOW ONLY STUDENT ===== */
if ($_SESSION['user_type'] !== 'Student') {
    header("Location: ../login.php");
    exit;
}

$student_id = $_SESSION['user_id'];

/* ===== STUDENT DETAILS ===== */
$stmt = mysqli_prepare($conn, "
    SELECT course_code, current_semester
    FROM students
    WHERE student_id = ?
");
mysqli_stmt_bind_param($stmt, "s", $student_id);
mysqli_stmt_execute($stmt);
$s = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$s) {
    echo "<p style='color:red;text-align:center;'>Student record not found.</p>";
    exit;
}

$course = $s['course_code'];
$sem    = $s['current_semester'];

$date = isset($_GET['date']) ? trim($_GET['date']) : '';
$year = isset($_GET['academic_year']) ? trim($_GET['academic_year']) : '';

if ($date) {
    $date = date('Y-m-d', strtotime($date));
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Student Timetable</title>
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;600;700;800&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
<style>

:root {
    --bg:        #f0f4ff;
    --surface:   #ffffff;
    --surface2:  #f4f6fb;
    --border:    #dde3f0;
    --accent:    #4a7cdc;
    --accent2:   #e85d8a;
    --accent3:   #3ecfa4;
    --text:      #1a1d2e;
    --muted:     #6b7280;
    --mon:       #4a7cdc;
    --tue:       #e85d8a;
    --wed:       #f5a623;
    --thu:       #3ecfa4;
    --fri:       #a259f7;
    --sat:       #ff6b4a;
}

*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

body {
    font-family: 'DM Sans', sans-serif;
    background: var(--bg);
    color: var(--text);
    min-height: 100vh;
    padding: 30px 16px 60px;
}

body::before {
    content: '';
    position: fixed;
    top: -200px; left: -200px;
    width: 600px; height: 600px;
    background: radial-gradient(circle, rgba(74,124,220,.08) 0%, transparent 70%);
    pointer-events: none;
    z-index: 0;
}
body::after {
    content: '';
    position: fixed;
    bottom: -200px; right: -100px;
    width: 500px; height: 500px;
    background: radial-gradient(circle, rgba(232,93,138,.07) 0%, transparent 70%);
    pointer-events: none;
    z-index: 0;
}

.wrap {
    position: relative;
    z-index: 1;
    max-width: 780px;
    margin: 0 auto;
}

/* ── HEADER ── */
header {
    display: flex;
    align-items: center;
    gap: 14px;
    margin-bottom: 36px;
    animation: fadeDown .5s ease both;
}

.header-icon {
    width: 48px; height: 48px;
    background: linear-gradient(135deg, var(--accent), var(--accent2));
    border-radius: 14px;
    display: grid; place-items: center;
    font-size: 22px;
    flex-shrink: 0;
    box-shadow: 0 4px 20px rgba(91,141,238,.35);
}

header h1 {
    font-family: 'Syne', sans-serif;
    font-size: 26px;
    font-weight: 800;
    letter-spacing: -0.5px;
}
header h1 span { color: var(--accent); }
header p { font-size: 13px; color: var(--muted); margin-top: 2px; }

/* ── FILTER CARD ── */
.filter-card {
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: 16px;
    padding: 22px 24px;
    margin-bottom: 32px;
    animation: fadeUp .5s .1s ease both;
}

.filter-card h2 {
    font-family: 'Syne', sans-serif;
    font-size: 13px;
    font-weight: 700;
    letter-spacing: 1.5px;
    text-transform: uppercase;
    color: var(--muted);
    margin-bottom: 16px;
}

.filter-row {
    display: flex;
    gap: 12px;
    flex-wrap: wrap;
    align-items: flex-end;
}

.field {
    display: flex;
    flex-direction: column;
    gap: 6px;
    flex: 1;
    min-width: 160px;
}

.field label {
    font-size: 12px;
    font-weight: 500;
    color: var(--muted);
    text-transform: uppercase;
    letter-spacing: .8px;
}

.field select,
.field input[type="date"] {
    background: var(--surface2);
    border: 1px solid var(--border);
    color: var(--text);
    padding: 10px 14px;
    border-radius: 10px;
    font-size: 14px;
    font-family: 'DM Sans', sans-serif;
    outline: none;
    cursor: pointer;
    transition: border-color .2s;
}

.field select {
    appearance: none;
    background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='8' viewBox='0 0 12 8'%3E%3Cpath d='M1 1l5 5 5-5' stroke='%236b7280' stroke-width='1.5' fill='none' stroke-linecap='round'/%3E%3C/svg%3E");
    background-repeat: no-repeat;
    background-position: right 12px center;
    padding-right: 36px;
    background-color: var(--surface2);
}

.field select:focus,
.field input[type="date"]:focus { border-color: var(--accent); }

.btn-view {
    background: linear-gradient(135deg, var(--accent), #3a6fd8);
    color: #fff;
    border: none;
    padding: 10px 24px;
    border-radius: 10px;
    font-family: 'Syne', sans-serif;
    font-size: 14px;
    font-weight: 700;
    cursor: pointer;
    white-space: nowrap;
    transition: transform .15s, box-shadow .15s;
    box-shadow: 0 4px 16px rgba(91,141,238,.35);
    align-self: flex-end;
    height: 42px;
}

.btn-view:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 22px rgba(91,141,238,.5);
}
.btn-view:active { transform: translateY(0); }

/* ── ALERT BANNERS ── */
.alert {
    padding: 12px 18px;
    border-radius: 10px;
    font-size: 14px;
    margin-bottom: 20px;
    animation: fadeUp .4s ease both;
}
.alert-danger  { background: #fdecea; color: #c0392b; border: 1px solid #f5c6cb; }
.alert-info    { background: #eaf4ff; color: #2471a3; border: 1px solid #bee3f8; }

/* ── SUMMARY STRIP ── */
.summary {
    display: flex;
    gap: 12px;
    margin-bottom: 28px;
    flex-wrap: wrap;
    animation: fadeUp .4s .15s ease both;
}

.chip {
    background: var(--surface);
    border: 1px solid var(--border);
    padding: 8px 16px;
    border-radius: 999px;
    font-size: 13px;
    color: var(--muted);
}
.chip strong { color: var(--text); font-weight: 600; }

/* ── PERIOD CARDS ── */
.periods-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
    gap: 12px;
    margin-bottom: 28px;
    animation: fadeUp .4s ease both;
}

.period-card {
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: 14px;
    padding: 16px;
    position: relative;
    overflow: hidden;
    transition: transform .2s, border-color .2s, box-shadow .2s;
}

.period-card::before {
    content: '';
    position: absolute;
    top: 0; left: 0;
    width: 3px; height: 100%;
    border-radius: 14px 0 0 14px;
    background: var(--accent);
}

.period-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 8px 28px rgba(0,0,0,.10);
    border-color: rgba(74,124,220,.4);
}

.period-num {
    font-size: 11px;
    font-weight: 700;
    letter-spacing: 1.2px;
    text-transform: uppercase;
    color: var(--accent);
    margin-bottom: 6px;
    opacity: .8;
}

.period-subject {
    font-family: 'Syne', sans-serif;
    font-size: 15px;
    font-weight: 700;
    line-height: 1.3;
    margin-bottom: 10px;
}

.period-meta {
    display: flex;
    gap: 8px;
    flex-wrap: wrap;
}

.tag {
    background: var(--surface2);
    border: 1px solid var(--border);
    padding: 3px 10px;
    border-radius: 6px;
    font-size: 11px;
    color: var(--muted);
}
.tag span { color: var(--text); font-weight: 500; }

/* ── EMPTY STATE ── */
.empty {
    text-align: center;
    padding: 60px 20px;
    animation: fadeUp .4s ease both;
}
.empty-icon { font-size: 48px; margin-bottom: 16px; }
.empty h3 {
    font-family: 'Syne', sans-serif;
    font-size: 18px;
    margin-bottom: 8px;
}
.empty p { color: var(--muted); font-size: 14px; }

/* ── ANIMATIONS ── */
@keyframes fadeDown {
    from { opacity: 0; transform: translateY(-16px); }
    to   { opacity: 1; transform: translateY(0); }
}
@keyframes fadeUp {
    from { opacity: 0; transform: translateY(16px); }
    to   { opacity: 1; transform: translateY(0); }
}

@media (max-width: 520px) {
    .periods-grid { grid-template-columns: 1fr; }
    .filter-row { flex-direction: column; }
    .btn-view { width: 100%; }
}
</style>
</head>
<body>
<div class="wrap">

    <!-- Header -->
    <header>
        <div class="header-icon">📘</div>
        <div>
            <h1>My <span>Class Timetable</span></h1>
            <p>Daily class schedule overview</p>
        </div>
    </header>

    <!-- Filter Card -->
    <div class="filter-card">
        <h2>Filter Schedule</h2>
        <form method="get">
            <div class="filter-row">
                <div class="field">
                    <label>Date</label>
                    <input type="date" name="date"
                           value="<?= htmlspecialchars($date) ?>" required>
                </div>
                <div class="field">
                    <label>Academic Year</label>
                    <select name="academic_year" required>
                        <option value="">— Select Year —</option>
                        <?php
                        $ay = mysqli_query($conn, "SELECT DISTINCT academic_year FROM academic_periods ORDER BY academic_year DESC");
                        while ($r = mysqli_fetch_assoc($ay)) {
                            $sel = ($year == $r['academic_year']) ? 'selected' : '';
                            echo "<option value='" . htmlspecialchars($r['academic_year']) . "' $sel>"
                               . htmlspecialchars($r['academic_year']) . "</option>";
                        }
                        ?>
                    </select>
                </div>
                <button type="submit" class="btn-view">View →</button>
            </div>
        </form>
    </div>

    <?php if ($date && $year):

        $actualDay = date('l', strtotime($date));

        /* ===== DATE MAPPING ===== */
        $stmt2 = mysqli_prepare($conn, "
            SELECT is_working, follow_day
            FROM date_timetable_mapping
            WHERE date = ?
        ");
        mysqli_stmt_bind_param($stmt2, "s", $date);
        mysqli_stmt_execute($stmt2);
        $mapResult = mysqli_stmt_get_result($stmt2);

        if (mysqli_num_rows($mapResult)) {
            $m = mysqli_fetch_assoc($mapResult);

            if ($m['is_working'] === 'No') {
                echo "<div class='alert alert-danger'>❌ Holiday – No classes scheduled for this date.</div>";
                exit;
            }

            $dayToUse = $m['follow_day'] ?: $actualDay;
        } else {
            $dayToUse = $actualDay;
        }

        echo "<div class='alert alert-info'>📅 Showing <b>" . htmlspecialchars($dayToUse) . "</b> timetable &nbsp;·&nbsp; " . htmlspecialchars($date) . "</div>";

        /* ===== STUDENT BATCH ===== */
        $stmt3 = mysqli_prepare($conn, "
            SELECT batch FROM student_batches
            WHERE student_id = ?
              AND academic_year = ?
              AND semester_number = ?
        ");
        mysqli_stmt_bind_param($stmt3, "ssi", $student_id, $year, $sem);
        mysqli_stmt_execute($stmt3);
        $bResult = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt3));
        $batch = $bResult['batch'] ?? 'ALL';

        /* ===== TIMETABLE QUERY ===== */
        $stmt4 = mysqli_prepare($conn, "
            SELECT ct.period_number,
                   s.subject_name,
                   CONCAT(f.first_name,' ',f.last_name) AS faculty,
                   ct.room_no,
                   ct.batch
            FROM class_timetable ct
            JOIN subjects s ON ct.subject_code = s.subject_code
            JOIN faculty f  ON ct.faculty_id   = f.faculty_id
            WHERE ct.course_code     = ?
              AND ct.academic_year   = ?
              AND ct.semester_number = ?
              AND ct.day             = ?
              AND (ct.batch = 'ALL' OR ct.batch = ?)
            ORDER BY ct.period_number
        ");
        mysqli_stmt_bind_param($stmt4, "ssiss", $course, $year, $sem, $dayToUse, $batch);
        mysqli_stmt_execute($stmt4);
        $tt = mysqli_stmt_get_result($stmt4);

        if (mysqli_num_rows($tt) == 0): ?>

            <div class="empty">
                <div class="empty-icon">🗓️</div>
                <h3>No Classes Found</h3>
                <p>No classes scheduled for <strong><?= htmlspecialchars($dayToUse) ?></strong> on <strong><?= htmlspecialchars($date) ?></strong>.</p>
            </div>

        <?php else:
            $periods = [];
            while ($r = mysqli_fetch_assoc($tt)) $periods[] = $r;
        ?>

        <!-- Summary -->
        <div class="summary">
            <div class="chip">📅 <strong><?= htmlspecialchars($date) ?></strong></div>
            <div class="chip">📚 Semester <strong><?= $sem ?></strong></div>
            <div class="chip">🗓 Following <strong><?= htmlspecialchars($dayToUse) ?></strong></div>
            <div class="chip">⏱ <strong><?= count($periods) ?></strong> Period<?= count($periods) > 1 ? 's' : '' ?></div>
        </div>

        <!-- Period Cards -->
        <div class="periods-grid">
            <?php foreach ($periods as $p): ?>
            <div class="period-card">
                <div class="period-num">Period <?= $p['period_number'] ?></div>
                <div class="period-subject"><?= htmlspecialchars($p['subject_name']) ?></div>
                <div class="period-meta">
                    <div class="tag">👨‍🏫 <span><?= htmlspecialchars($p['faculty']) ?></span></div>
                    <div class="tag">🚪 Room <span><?= htmlspecialchars($p['room_no']) ?></span></div>
                    <div class="tag">👥 Batch <span><?= htmlspecialchars($p['batch']) ?></span></div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <?php endif; ?>
    <?php endif; ?>

</div>
</body>
</html>