<?php
include("../includes/auth.php");
include("../includes/db.php");

if ($_SESSION['user_type'] !== 'Faculty') {
    header("Location: ../login.php");
    exit;
}

$faculty_id = $_SESSION['user_id'];
$year = $_GET['academic_year'] ?? '';
$sem  = $_GET['semester_number'] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>My Timetable</title>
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

/* ── BACKGROUND GLOW ── */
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

.field select {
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
    appearance: none;
    background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='8' viewBox='0 0 12 8'%3E%3Cpath d='M1 1l5 5 5-5' stroke='%236b7280' stroke-width='1.5' fill='none' stroke-linecap='round'/%3E%3C/svg%3E");
    background-repeat: no-repeat;
    background-position: right 12px center;
    padding-right: 36px;
}

.field select:focus { border-color: var(--accent); }
.field select option { background: #ffffff; color: #1a1d2e; }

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

/* ── DAY SECTION ── */
.day-section {
    margin-bottom: 28px;
    animation: fadeUp .4s ease both;
}

.day-header {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-bottom: 12px;
}

.day-dot {
    width: 10px; height: 10px;
    border-radius: 50%;
    flex-shrink: 0;
}

.day-name {
    font-family: 'Syne', sans-serif;
    font-size: 13px;
    font-weight: 700;
    letter-spacing: 2px;
    text-transform: uppercase;
}

.day-line {
    flex: 1;
    height: 1px;
    background: var(--border);
}

.day-count {
    font-size: 12px;
    color: var(--muted);
}

/* ── PERIOD CARDS ── */
.periods-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
    gap: 12px;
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
}

.period-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 8px 28px rgba(0,0,0,.10);
}

.period-num {
    font-size: 11px;
    font-weight: 700;
    letter-spacing: 1.2px;
    text-transform: uppercase;
    margin-bottom: 6px;
    opacity: .6;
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

/* ── DAY COLORS ── */
[data-day="Monday"]    .period-card::before,
[data-day="Monday"]    .day-dot { background: var(--mon); }
[data-day="Monday"]    .period-card:hover { border-color: rgba(91,141,238,.4); }
[data-day="Monday"]    .period-num { color: var(--mon); }

[data-day="Tuesday"]   .period-card::before,
[data-day="Tuesday"]   .day-dot { background: var(--tue); }
[data-day="Tuesday"]   .period-card:hover { border-color: rgba(232,93,138,.4); }
[data-day="Tuesday"]   .period-num { color: var(--tue); }

[data-day="Wednesday"] .period-card::before,
[data-day="Wednesday"] .day-dot { background: var(--wed); }
[data-day="Wednesday"] .period-card:hover { border-color: rgba(245,166,35,.4); }
[data-day="Wednesday"] .period-num { color: var(--wed); }

[data-day="Thursday"]  .period-card::before,
[data-day="Thursday"]  .day-dot { background: var(--thu); }
[data-day="Thursday"]  .period-card:hover { border-color: rgba(62,207,164,.4); }
[data-day="Thursday"]  .period-num { color: var(--thu); }

[data-day="Friday"]    .period-card::before,
[data-day="Friday"]    .day-dot { background: var(--fri); }
[data-day="Friday"]    .period-card:hover { border-color: rgba(162,89,247,.4); }
[data-day="Friday"]    .period-num { color: var(--fri); }

[data-day="Saturday"]  .period-card::before,
[data-day="Saturday"]  .day-dot { background: var(--sat); }
[data-day="Saturday"]  .period-card:hover { border-color: rgba(255,107,74,.4); }
[data-day="Saturday"]  .period-num { color: var(--sat); }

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

.day-section:nth-child(1) { animation-delay: .05s; }
.day-section:nth-child(2) { animation-delay: .10s; }
.day-section:nth-child(3) { animation-delay: .15s; }
.day-section:nth-child(4) { animation-delay: .20s; }
.day-section:nth-child(5) { animation-delay: .25s; }
.day-section:nth-child(6) { animation-delay: .30s; }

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
            <h1>My <span>Timetable</span></h1>
            <p>Weekly class schedule overview</p>
        </div>
    </header>

    <!-- Filter Card -->
    <div class="filter-card">
        <h2>Filter Schedule</h2>
        <form method="get">
            <div class="filter-row">
                <div class="field">
                    <label>Academic Year</label>
                    <select name="academic_year" required>
                        <option value="">— Select Year —</option>
                        <?php
                        $ay = mysqli_query($conn, "SELECT DISTINCT academic_year FROM academic_periods ORDER BY academic_year DESC");
                        while ($r = mysqli_fetch_assoc($ay)) {
                            $sel = ($year == $r['academic_year']) ? 'selected' : '';
                            echo "<option value='{$r['academic_year']}' $sel>{$r['academic_year']}</option>";
                        }
                        ?>
                    </select>
                </div>
                <div class="field">
                    <label>Semester</label>
                    <select name="semester_number" required>
                        <option value="">— Select Sem —</option>
                        <?php for ($i = 1; $i <= 6; $i++) {
                            $sel = ($sem == $i) ? 'selected' : '';
                            echo "<option value='$i' $sel>Semester $i</option>";
                        } ?>
                    </select>
                </div>
                <button type="submit" class="btn-view">View →</button>
            </div>
        </form>
    </div>

    <?php if ($year && $sem):

        $tt = mysqli_query($conn, "
            SELECT ct.day,
                   ct.period_number,
                   s.subject_name,
                   ct.room_no,
                   ct.batch
            FROM class_timetable ct
            JOIN subjects s ON ct.subject_code = s.subject_code
            WHERE ct.faculty_id = '$faculty_id'
              AND ct.academic_year = '$year'
              AND ct.semester_number = '$sem'
            ORDER BY
                FIELD(ct.day,'Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'),
                ct.period_number
        ");

        if (mysqli_num_rows($tt) == 0): ?>

            <div class="empty">
                <div class="empty-icon">🗓️</div>
                <h3>No Timetable Found</h3>
                <p>No classes are assigned for <strong><?= htmlspecialchars($year) ?></strong>, Semester <strong><?= $sem ?></strong>.</p>
            </div>

        <?php else:

            /* Group by day */
            $schedule = [];
            while ($r = mysqli_fetch_assoc($tt)) {
                $schedule[$r['day']][] = $r;
            }

            $totalPeriods = array_sum(array_map('count', $schedule));
            $totalDays    = count($schedule);
        ?>

        <!-- Summary -->
        <div class="summary">
            <div class="chip">📅 Year <strong><?= htmlspecialchars($year) ?></strong></div>
            <div class="chip">📚 Semester <strong><?= $sem ?></strong></div>
            <div class="chip">🗓 <strong><?= $totalDays ?></strong> Days</div>
            <div class="chip">⏱ <strong><?= $totalPeriods ?></strong> Total Periods</div>
        </div>

        <!-- Days -->
        <?php foreach ($schedule as $day => $periods): ?>

        <div class="day-section" data-day="<?= $day ?>">
            <div class="day-header">
                <div class="day-dot"></div>
                <div class="day-name"><?= $day ?></div>
                <div class="day-line"></div>
                <div class="day-count"><?= count($periods) ?> period<?= count($periods) > 1 ? 's' : '' ?></div>
            </div>

            <div class="periods-grid">
                <?php foreach ($periods as $p): ?>
                <div class="period-card">
                    <div class="period-num">Period <?= $p['period_number'] ?></div>
                    <div class="period-subject"><?= htmlspecialchars($p['subject_name']) ?></div>
                    <div class="period-meta">
                        <div class="tag">🏛 Room <span><?= htmlspecialchars($p['room_no']) ?></span></div>
                        <div class="tag">👥 Batch <span><?= htmlspecialchars($p['batch']) ?></span></div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <?php endforeach; ?>
        <?php endif; ?>
    <?php endif; ?>

</div>
</body>
</html>