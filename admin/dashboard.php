<?php
include("../includes/auth.php");

if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'Admin') {
    header("Location: ../login.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Admin Dashboard</title>

<!-- FONT AWESOME -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

<style>
/* ===== RESET ===== */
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
}

/* ===== SIDEBAR HEADER ===== */
.sidebar-header{
    display:flex;
    align-items:center;
    gap:12px;
    padding:18px 20px;
    border-bottom:1px solid #e0e6f0;
    color:#2F80ED;
    font-weight:bold;
}

/* Avatar */
.sidebar-header .avatar{
    width:38px;
    height:38px;
    border-radius:50%;
    background:rgba(47,128,237,0.15);
    display:flex;
    align-items:center;
    justify-content:center;
    color:#2F80ED;
    font-size:16px;
}

.sidebar-header h3{
    font-size:16px;
}

/* ===== MENU ===== */
.menu{
    list-style:none;
    padding-top:10px;
}

.menu li{
    padding:12px 20px;
}

.menu li a{
    display:flex;
    align-items:center;
    gap:14px;
    color:#444;
    text-decoration:none;
    font-size:14px;
}

.menu li i{
    width:18px;
    text-align:center;
    font-size:15px;
    color:#2F80ED;
}

/* Hover */
.menu li:hover{
    background:rgba(47,128,237,0.08);
}

/* ===== LOGOUT ===== */
.menu li.logout{
    margin-top:20px;
    border-top:1px solid #e0e6f0;
}

.menu li.logout a{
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

    <!-- ===== SIDEBAR ===== -->
    <div class="sidebar">

        <!-- HEADER -->
        <div class="sidebar-header">
            <div class="avatar">
                <i class="fa-solid fa-user-shield"></i>
            </div>
            <h3>Admin</h3>
        </div>

        <!-- MENU -->
        <ul class="menu">

            <li>
                <a href="subject_management.php" target="contentFrame">
                    <i class="fa-solid fa-book"></i>
                    Subject Management
                </a>
            </li>

            <li>
                <a href="assign_and_report_subjects.php" target="contentFrame">
                    <i class="fa-solid fa-chalkboard-user"></i>
                    Faculty Subject Assignment
                </a>
            </li>

            <li>
                <a href="assign_and_view_student_batches.php" target="contentFrame">
                    <i class="fa-solid fa-people-group"></i>
                    Student Batch Management
                </a>
            </li>

            <li>
                <a href="admin_timetable.php" target="contentFrame">
                    <i class="fa-solid fa-calendar-plus"></i>
                    Timetable Management
                </a>
            </li>

            <li>
                <a href="admin_date_timetable.php" target="contentFrame">
                    <i class="fa-solid fa-table"></i>
                    Date-wise Timetable
                </a>
            </li>

<li>
    <a href="../attendance/admin_attendance_report.php" target="contentFrame">
        <i class="fa-solid fa-clipboard-check"></i>
        Attendance Report
    </a>
</li>

<li>
    <a href="../attendance/admin_set_required_hours.php" target="contentFrame">
        <i class="fa-solid fa-clock"></i>
        Semester Required Hours Management
    </a>
</li>

<li>
    <a href="../attendance/admin_readmission_approval.php" target="contentFrame">
        <i class="fa-solid fa-user-gear"></i>
        Student Promotion & Readmission Management
    </a>
</li>
            <li>
                <a href="admin_performance_analysis.php" target="contentFrame">
                    <i class="fa-solid fa-chart-line"></i>
                    Academic Performance Analysis
                </a>
            </li>
            
            <li>
                <a href="view_curricular_activities.php" target="contentFrame">
                    <i class="fa-solid fa-award"></i>
                    Co & Extra-Curricular Activities
                </a>
            </li>

            <li>
                <a href="../student_centric/admin_view_all.php" target="contentFrame">
                    <i class="fa-solid fa-lightbulb"></i>
                    Student Centric Learning
                </a>
            </li>

                 <li>
                <a href="../event/admin_faculty_create_event.php" target="contentFrame">
                    <i class="fa-solid fa-calendar-plus"></i>
                    College Event Creation
                </a>
            </li>

            
                 <li>
                <a href="../event/admin_faculty_manage_events.php" target="contentFrame">
                    <i class="fa-solid fa-calendar-check"></i>
                    College Event Management
                </a>
            </li>

            <li>
                <a href="../new_survey/admin_create_survey.php" target="contentFrame">
                    <i class="fa-solid fa-clipboard-list"></i>
                    Survey Form Creation
                </a>
            </li>

            
            <li>
                <a href="../new_survey/admin_assign_survey.php" target="contentFrame">
                    <i class="fa-solid fa-user-check"></i>
                    Student Assign SurveyForm
                </a>
            </li>

            
            <li>
                <a href="../new_survey/admin_view_feedback.php" target="contentFrame">
                    <i class="fa-solid fa-chart-pie"></i>
                    Student Survey Analysis
                </a>
            </li>

            <li class="logout">
                <a href="../logout.php">
                    <i class="fa-solid fa-right-from-bracket"></i>
                    Logout
                </a>
            </li>

        </ul>
    </div>

    <!-- ===== RIGHT CONTENT ===== -->
    <div class="main-content">
        <iframe name="contentFrame"></iframe>
    </div>

</div>

</body>
</html>
