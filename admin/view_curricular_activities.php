<?php
session_start();
include("../includes/db.php");

/* ---------- ADMIN AUTH ---------- */
if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'Admin') {
    header("Location: ../login.php");
    exit;
}

date_default_timezone_set('Asia/Kolkata');

/* ================= GET ANY VALID STUDENT & FACULTY FOR TEMPLATE ================= */
$dummy_student_result = mysqli_query($conn, "SELECT student_id FROM students LIMIT 1");
$dummy_student = $dummy_student_result ? mysqli_fetch_assoc($dummy_student_result)['student_id'] ?? null : null;

$dummy_faculty_result = mysqli_query($conn, "SELECT faculty_id FROM faculty LIMIT 1");
$dummy_faculty = $dummy_faculty_result ? mysqli_fetch_assoc($dummy_faculty_result)['faculty_id'] ?? null : null;

/* ================= CREATE EVENT ================= */
if (isset($_POST['create_event'])) {

    $event_name = mysqli_real_escape_string($conn, trim($_POST['event_name']));
    $category = mysqli_real_escape_string($conn, $_POST['activity_category']);
    $main_level = mysqli_real_escape_string($conn, $_POST['main_level']);
    $sub_level = isset($_POST['sub_level']) ? mysqli_real_escape_string($conn, $_POST['sub_level']) : '';
    $event_level = ($main_level == 'Intra-College') ? 'Intra-College' : $sub_level;
    $event_date = mysqli_real_escape_string($conn, $_POST['event_date']);
    $last_date = mysqli_real_escape_string($conn, $_POST['registration_last_date']);
    $place = mysqli_real_escape_string($conn, trim($_POST['place']));
    $today = date('Y-m-d');

    /* ---------- VALIDATION ---------- */
    if (empty($event_name)) {
        echo "<script>alert('Event name is required');</script>";
    } elseif ($event_date < $today) {
        echo "<script>alert('Event date cannot be in the past');</script>";
    } elseif ($last_date >= $event_date) {
        echo "<script>alert('Registration Last Date must be before Event Date');</script>";
    } elseif ($last_date < $today) {
        echo "<script>alert('Registration Last Date cannot be in the past');</script>";
    } elseif ($main_level == 'Inter-College' && empty($sub_level)) {
        echo "<script>alert('Please select State or National level for Inter-College events');</script>";
    } else {

        /* ---------- DUPLICATE CHECK ---------- */
        $dup = mysqli_query($conn, "
            SELECT 1 FROM student_curricular_activities
            WHERE event_name='$event_name'
            AND event_date='$event_date'
            AND is_event_template=1
            LIMIT 1
        ");

        if (mysqli_num_rows($dup) > 0) {
            echo "<script>alert('Event with same name and date already exists');</script>";
        } else {

            /* ---------- POSTER UPLOAD ---------- */
            $poster = "";
            if (!empty($_FILES['poster']['name']) && $_FILES['poster']['error'] == 0) {

                $dir = "../uploads/posters/";
                if (!is_dir($dir)) {
                    mkdir($dir, 0777, true);
                }

                $ext = strtolower(pathinfo($_FILES['poster']['name'], PATHINFO_EXTENSION));
                $allowed = ['jpg', 'jpeg', 'png', 'webp'];

                if (in_array($ext, $allowed)) {
                    // Check file size (max 5MB)
                    if ($_FILES['poster']['size'] <= 5242880) {
                        $poster = time() . "_" . preg_replace('/[^a-zA-Z0-9_.-]/', '', basename($_FILES['poster']['name']));
                        
                        if (move_uploaded_file($_FILES['poster']['tmp_name'], $dir . $poster)) {
                            // File uploaded successfully
                        } else {
                            echo "<script>alert('Failed to upload poster');</script>";
                            $poster = "";
                        }
                    } else {
                        echo "<script>alert('Poster file size must be less than 5MB');</script>";
                    }
                } else {
                    echo "<script>alert('Only JPG, PNG, and WEBP image formats are allowed');</script>";
                }
            }

            /* ---------- INSERT TEMPLATE EVENT ---------- */
            if ($dummy_student && $dummy_faculty) {
                $insert = mysqli_query($conn, "
                    INSERT INTO student_curricular_activities
                    (student_id, faculty_id, activity_category, event_level, event_name, event_date, place, status,
                     is_event_template, registration_last_date, poster_file, requested_at)
                    VALUES
                    ('$dummy_student', '$dummy_faculty', '$category', '$event_level', '$event_name', '$event_date', '$place',
                     'Pending', 1, '$last_date', '$poster', NOW())
                ");

                if ($insert) {
                    echo "<script>alert('Event Scheduled Successfully'); window.location.href=window.location.href;</script>";
                } else {
                    echo "<script>alert('Error scheduling event: " . mysqli_error($conn) . "');</script>";
                }
            } else {
                echo "<script>alert('Error: No student or faculty found in system. Please add at least one student and faculty member.');</script>";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin – Curricular Activities</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            background: #f4f6f8;
            padding: 20px;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
        }

        .box {
            background: #fff;
            padding: 25px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            margin-bottom: 30px;
        }

        h3 {
            color: #2F6FB2;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid #2F6FB2;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }

        th, td {
            border: 1px solid #ddd;
            padding: 12px 8px;
            text-align: center;
        }

        th {
            background: #2F6FB2;
            color: #fff;
            font-weight: 600;
        }

        tr:nth-child(even) {
            background: #f9f9f9;
        }

        tr:hover {
            background: #f1f1f1;
        }

        input[type="text"],
        input[type="date"],
        input[type="file"],
        select {
            width: 100%;
            padding: 8px;
            border: 1px solid #ccc;
            border-radius: 4px;
            font-size: 14px;
        }

        button {
            background: #2F6FB2;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 600;
        }

        button:hover {
            background: #254d7f;
        }

        .pending {
            color: #ff9800;
            font-weight: bold;
        }

        .approved {
            color: #4caf50;
            font-weight: bold;
        }

        .rejected {
            color: #f44336;
            font-weight: bold;
        }

        .completed {
            color: #2196f3;
            font-weight: bold;
        }

        .form-table td {
            text-align: left;
        }

        .form-table td:first-child {
            font-weight: 600;
            width: 200px;
        }

        a {
            color: #2F6FB2;
            text-decoration: none;
        }

        a:hover {
            text-decoration: underline;
        }

        .no-data {
            text-align: center;
            padding: 20px;
            color: #999;
            font-style: italic;
        }
    </style>

    <script>
        function toggleLevel() {
            let mainLevel = document.getElementById("main_level").value;
            let subLevelRow = document.getElementById("sub_level_row");
            
            if (mainLevel === "Inter-College") {
                subLevelRow.style.display = "table-row";
            } else {
                subLevelRow.style.display = "none";
            }
        }

        function validateDates() {
            let eventDate = document.getElementById("event_date").value;
            let lastDate = document.getElementById("registration_last_date").value;
            let today = new Date().toISOString().split('T')[0];

            if (eventDate < today) {
                alert('Event date cannot be in the past');
                return false;
            }

            if (lastDate < today) {
                alert('Registration last date cannot be in the past');
                return false;
            }

            if (lastDate >= eventDate) {
                alert('Registration last date must be before event date');
                return false;
            }

            return true;
        }
    </script>
</head>

<body>
    <div class="container">

        <div class="box">
            <h3>Schedule New Event</h3>

            <form method="POST" enctype="multipart/form-data" onsubmit="return validateDates()">
                <table class="form-table">

                    <tr>
                        <td>Event Name *</td>
                        <td><input type="text" name="event_name" required></td>
                    </tr>

                    <tr>
                        <td>Activity Category *</td>
                        <td>
                            <select name="activity_category" required>
                                <option value="Co-Curricular">Co-Curricular</option>
                                <option value="Extra-Curricular">Extra-Curricular</option>
                            </select>
                        </td>
                    </tr>

                    <tr>
                        <td>Event Level *</td>
                        <td>
                            <select name="main_level" id="main_level" onchange="toggleLevel()" required>
                                <option value="Intra-College">Intra-College</option>
                                <option value="Inter-College">Inter-College</option>
                            </select>
                        </td>
                    </tr>

                    <tr id="sub_level_row" style="display:none;">
                        <td>Choose Level *</td>
                        <td>
                            <select name="sub_level" id="sub_level">
                                <option value="">Select Level</option>
                                <option value="State">State</option>
                                <option value="National">National</option>
                            </select>
                        </td>
                    </tr>

                    <tr>
                        <td>Event Date *</td>
                        <td><input type="date" name="event_date" id="event_date" required></td>
                    </tr>

                    <tr>
                        <td>Registration Last Date *</td>
                        <td><input type="date" name="registration_last_date" id="registration_last_date" required></td>
                    </tr>

                    <tr>
                        <td>Place</td>
                        <td><input type="text" name="place" placeholder="Event venue"></td>
                    </tr>

                    <tr>
                        <td>Upload Poster</td>
                        <td>
                            <input type="file" name="poster" accept="image/jpeg,image/jpg,image/png,image/webp">
                            <small style="color: #666;">Max 5MB. Formats: JPG, PNG, WEBP</small>
                        </td>
                    </tr>

                    <tr>
                        <td colspan="2" style="text-align: center; padding-top: 15px;">
                            <button type="submit" name="create_event">Schedule Event</button>
                        </td>
                    </tr>

                </table>
            </form>
        </div>

        <div class="box">
            <h3>Scheduled Events</h3>

            <table>
                <thead>
                    <tr>
                        <th>Event Name</th>
                        <th>Category</th>
                        <th>Level</th>
                        <th>Event Date</th>
                        <th>Reg Last Date</th>
                        <th>Place</th>
                        <th>Poster</th>
                    </tr>
                </thead>
                <tbody>

                <?php
                $events = mysqli_query($conn, "
                    SELECT * FROM student_curricular_activities
                    WHERE is_event_template=1
                    ORDER BY event_date DESC
                ");

                if (mysqli_num_rows($events) > 0) {
                    while ($e = mysqli_fetch_assoc($events)) {
                ?>
                    <tr>
                        <td><?= htmlspecialchars($e['event_name']) ?></td>
                        <td><?= htmlspecialchars($e['activity_category']) ?></td>
                        <td><?= htmlspecialchars($e['event_level']) ?></td>
                        <td><?= date('d-m-Y', strtotime($e['event_date'])) ?></td>
                        <td><?= date('d-m-Y', strtotime($e['registration_last_date'])) ?></td>
                        <td><?= htmlspecialchars($e['place'] ?: '—') ?></td>
                        <td>
                            <?php if (!empty($e['poster_file']) && file_exists("../uploads/posters/" . $e['poster_file'])) { ?>
                                <a href="../uploads/posters/<?= htmlspecialchars($e['poster_file']) ?>" target="_blank">View</a>
                            <?php } else { 
                                echo "—"; 
                            } ?>
                        </td>
                    </tr>
                <?php 
                    }
                } else {
                ?>
                    <tr>
                        <td colspan="7" class="no-data">No events scheduled yet</td>
                    </tr>
                <?php } ?>

                </tbody>
            </table>
        </div>

        <div class="box">
            <h3>All Student Curricular Activities</h3>

            <table>
                <thead>
                    <tr>
                        <th>Student ID</th>
                        <th>Student Name</th>
                        <th>Event Name</th>
                        <th>Level</th>
                        <th>Event Date</th>
                        <th>Status</th>
                        <th>Certificate</th>
                        <th>Requested At</th>
                    </tr>
                </thead>
                <tbody>

                <?php
                $activities = mysqli_query($conn, "
                    SELECT a.*, s.student_name, s.student_id as sid
                    FROM student_curricular_activities a
                    JOIN students s ON s.student_id = a.student_id
                    WHERE a.is_event_template = 0
                    ORDER BY a.requested_at DESC
                ");

                if (mysqli_num_rows($activities) > 0) {
                    while ($r = mysqli_fetch_assoc($activities)) {
                ?>
                    <tr>
                        <td><?= htmlspecialchars($r['sid']) ?></td>
                        <td><?= htmlspecialchars($r['student_name']) ?></td>
                        <td><?= htmlspecialchars($r['event_name']) ?></td>
                        <td><?= htmlspecialchars($r['event_level']) ?></td>
                        <td><?= date('d-m-Y', strtotime($r['event_date'])) ?></td>
                        <td class="<?= strtolower($r['status']) ?>"><?= htmlspecialchars($r['status']) ?></td>
                        <td>
                            <?php if (!empty($r['certificate_file']) && file_exists("../uploads/certificates/" . $r['certificate_file'])) { ?>
                                <a href="../uploads/certificates/<?= htmlspecialchars($r['certificate_file']) ?>" target="_blank">View</a>
                            <?php } else {
                                echo "—";
                            } ?>
                        </td>
                        <td><?= date('d-m-Y H:i', strtotime($r['requested_at'])) ?></td>
                    </tr>
                <?php 
                    }
                } else {
                ?>
                    <tr>
                        <td colspan="8" class="no-data">No student activities yet</td>
                    </tr>
                <?php } ?>

                </tbody>
            </table>
        </div>

    </div>
</body>
</html>