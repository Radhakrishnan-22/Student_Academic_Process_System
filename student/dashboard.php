<?php
include("../includes/auth.php");

if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'Student') {
    header("Location: ../login.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Student Dashboard</title>

<!-- FONT AWESOME -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

<style>
*{
    margin:0;
    padding:0;
    box-sizing:border-box;
    font-family: Arial, Helvetica, sans-serif;
}

body{
    background:#F5F7FB;
}

/* ===== LAYOUT ===== */
.wrapper{
    display:flex;
    height:100vh;
}

/* ===== SIDEBAR ===== */
.sidebar{
    width:260px;
    background:#ffffff;
    border-right:1px solid #e0e6f0;
    padding:20px;
}

/* HEADER */
.sidebar h3{
    color:#2F80ED;
    text-align:center;
    margin-bottom:6px;
    font-size:18px;
}

.sidebar p{
    color:#555;
    text-align:center;
    font-size:14px;
    margin-bottom:20px;
}

/* LINKS */
.sidebar a{
    display:flex;
    align-items:center;
    gap:10px;
    padding:12px;
    margin-bottom:12px;
    background:#ffffff;
    color:#444;
    text-decoration:none;
    border:1px solid #e0e6f0;
    border-radius:6px;
    font-size:14px;
}

.sidebar a i{
    color:#2F80ED;
}

/* HOVER */
.sidebar a:hover{
    background:rgba(47,128,237,0.08);
}

/* LOGOUT */
.sidebar a.logout{
    color:#2F80ED;
    font-weight:500;
}

/* ===== CONTENT ===== */
.main-content{
    flex:1;
    background:#ffffff;
}

.main-content iframe{
    width:100%;
    height:100%;
    border:none;
}
</style>

</head>
<body>

<div class="wrapper">

    <!-- LEFT STUDENT DASHBOARD -->
    <div class="sidebar">
        <h3>Student Dashboard</h3>
        <p>ID: <?= htmlspecialchars($_SESSION['user_id']) ?></p>

        <a href="my_subjects.php" target="contentFrame">
            <i class="fa-solid fa-book"></i>
            My Subjects
        </a>

        <a href="view_timetable.php" target="contentFrame">
            <i class="fa-solid fa-calendar-days"></i>
            My Timetable
        </a>

        <a href="../attendance/student_attendance_view.php" target="contentFrame">
            <i class="fa-solid fa-clipboard-check"></i>
            Attendance Report
        </a>

        <a href="student_gpa_cgpa.php" target="contentFrame">
            <i class="fa-solid fa-chart-line"></i>
            GPA / CGPA
        </a>
        
        <a href="student_curricular_request.php" target="contentFrame">
            <i class="fa-solid fa-paper-plane"></i>
            Curricular Activity Request
        </a>

        <a href="student_curricular_events.php" target="contentFrame">
            <i class="fa-solid fa-paper-plane"></i>
            Curricular Activity Request
        </a>

        <a href="../student_centric/student_activity.php" target="contentFrame">
                    <i class="fa-solid fa-lightbulb"></i>
                    Student Centric Learning Activities
                </a>
        

        
                <a href="../event/student_view_events.php" target="contentFrame">
                    <i class="fa-solid fa-calendar-days"></i>
                    View College Events
                </a>
        
            
        
                <a href="../new_survey/student_survey.php" target="contentFrame">
                    <i class="fa-solid fa-clipboard-check"></i>
                    Survey Forms
                </a>
        

        <a href="../logout.php" class="logout">
            <i class="fa-solid fa-right-from-bracket"></i>
            Logout
        </a>
    </div>

    <!-- RIGHT SIDE CONTENT -->
    <div class="main-content">
        <iframe name="contentFrame"></iframe>
    </div>

</div>

</body>
</html>
