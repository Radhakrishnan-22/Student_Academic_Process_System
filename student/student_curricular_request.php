<?php
include("../includes/auth.php");
include("../includes/db.php");

if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'Student') {
    header("Location: ../login.php");
    exit;
}

date_default_timezone_set('Asia/Kolkata');

$student_id = $_SESSION['user_id'];
$today = date('Y-m-d');

/* ================= GET STUDENT COURSE ================= */
$student_query = mysqli_query($conn, "
    SELECT course_code, student_name FROM students WHERE student_id='$student_id'
");

if (!$student_query || mysqli_num_rows($student_query) == 0) {
    die("Error: Student record not found");
}

$student = mysqli_fetch_assoc($student_query);
$course_code = $student['course_code'];
$student_name = $student['student_name'];

/* ================= FETCH COURSE FACULTY ================= */
$faculty = mysqli_query($conn, "
    SELECT faculty_id, first_name, last_name
    FROM faculty
    WHERE course_code='$course_code'
    ORDER BY first_name, last_name
");

/* ================= APPLY EVENT ================= */
if (isset($_POST['apply'])) {

    $event_name = mysqli_real_escape_string($conn, $_POST['event_name']);
    $event_date = mysqli_real_escape_string($conn, $_POST['event_date']);
    $faculty_id = mysqli_real_escape_string($conn, $_POST['faculty_id']);

    if (empty($faculty_id)) {
        echo "<script>alert('Please select a faculty member');</script>";
    } else {

        // Check if registration is still open
        $event_check = mysqli_query($conn, "
            SELECT registration_last_date FROM student_curricular_activities
            WHERE event_name='$event_name'
            AND event_date='$event_date'
            AND is_event_template=1
            LIMIT 1
        ");

        if ($event_check && mysqli_num_rows($event_check) > 0) {
            $event_data = mysqli_fetch_assoc($event_check);
            
            if ($today > $event_data['registration_last_date']) {
                echo "<script>alert('Registration deadline has passed for this event');</script>";
            } else {

                // Check for duplicate application - COMPREHENSIVE CHECK
                $dup = mysqli_query($conn, "
                    SELECT 1 FROM student_curricular_activities
                    WHERE student_id='$student_id'
                    AND event_name='$event_name'
                    AND event_date='$event_date'
                    AND is_event_template=0
                    LIMIT 1
                ");

                if ($dup && mysqli_num_rows($dup) > 0) {
                    echo "<script>alert('You have already applied for this event');</script>";
                } else {

                    // Get event template details
                    $template_query = mysqli_query($conn, "
                        SELECT * FROM student_curricular_activities
                        WHERE event_name='$event_name'
                        AND event_date='$event_date'
                        AND is_event_template=1
                        LIMIT 1
                    ");

                    if (!$template_query || mysqli_num_rows($template_query) == 0) {
                        echo "<script>alert('Event template not found. Please contact administrator.');</script>";
                    } else {
                        
                        $template = mysqli_fetch_assoc($template_query);

                        // Prepare data for insertion
                        $activity_category = mysqli_real_escape_string($conn, $template['activity_category']);
                        $event_level = mysqli_real_escape_string($conn, $template['event_level']);
                        $place = mysqli_real_escape_string($conn, $template['place']);
                        $reg_last_date = mysqli_real_escape_string($conn, $template['registration_last_date']);

                        // Try to insert with error handling
                        $insert_query = "
                            INSERT INTO student_curricular_activities (
                                student_id, faculty_id, activity_category, event_level,
                                event_name, event_date, place, registration_last_date,
                                status, is_event_template, requested_at
                            ) VALUES (
                                '$student_id',
                                '$faculty_id',
                                '$activity_category',
                                '$event_level',
                                '$event_name',
                                '$event_date',
                                '$place',
                                '$reg_last_date',
                                'Pending',
                                0,
                                NOW()
                            )
                        ";
                        
                        // Suppress errors and check manually
                        $insert = @mysqli_query($conn, $insert_query);

                        if ($insert) {
                            echo "<script>alert('Application submitted successfully'); window.location.href=window.location.href;</script>";
                        } else {
                            // Check error type
                            $error = mysqli_error($conn);
                            $errno = mysqli_errno($conn);
                            
                            // Error code 1062 is duplicate entry
                            if ($errno == 1062 || strpos($error, 'Duplicate entry') !== false) {
                                echo "<script>alert('You have already applied for this event');</script>";
                            } else {
                                // Log other errors but show generic message
                                error_log("Database error: " . $error);
                                echo "<script>alert('Error submitting application. Please try again or contact administrator.');</script>";
                            }
                        }
                    }
                }
            }
        } else {
            echo "<script>alert('Event not found');</script>";
        }
    }
}

/* ================= CERTIFICATE UPLOAD ================= */
if (isset($_POST['upload'])) {

    $event_name = mysqli_real_escape_string($conn, $_POST['event_name']);
    $event_date = mysqli_real_escape_string($conn, $_POST['event_date']);

    if ($today < $event_date) {
        echo "<script>alert('Certificate upload is only allowed after the event date');</script>";
    } elseif (empty($_FILES['certificate']['name']) || $_FILES['certificate']['error'] != 0) {
        echo "<script>alert('Please select a valid certificate file');</script>";
    } else {

        $dir = "../uploads/certificates/";
        if (!is_dir($dir)) {
            mkdir($dir, 0777, true);
        }

        $ext = strtolower(pathinfo($_FILES['certificate']['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'pdf'];

        if (!in_array($ext, $allowed)) {
            echo "<script>alert('Only JPG, PNG, and PDF formats are allowed');</script>";
        } elseif ($_FILES['certificate']['size'] > 5242880) { // 5MB limit
            echo "<script>alert('Certificate file size must be less than 5MB');</script>";
        } else {

            $file = $student_id . "_" . time() . "." . $ext;

            if (move_uploaded_file($_FILES['certificate']['tmp_name'], $dir . $file)) {

                $update = mysqli_query($conn, "
                    UPDATE student_curricular_activities
                    SET certificate_file='$file',
                        certificate_uploaded_at=NOW(),
                        status='Completed'
                    WHERE student_id='$student_id'
                    AND event_name='$event_name'
                    AND event_date='$event_date'
                    AND status='Approved'
                    AND is_event_template=0
                ");

                if (mysqli_affected_rows($conn) > 0) {
                    echo "<script>alert('Certificate uploaded successfully'); window.location.href=window.location.href;</script>";
                } else {
                    echo "<script>alert('Failed to update certificate. Please ensure the activity is approved.');</script>";
                }
            } else {
                echo "<script>alert('Failed to upload certificate file');</script>";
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
    <title>My Curricular Activities</title>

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

        .welcome {
            background: #e3f2fd;
            padding: 15px;
            border-radius: 6px;
            margin-bottom: 20px;
            color: #1976d2;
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

        button {
            background: #2F6FB2;
            color: white;
            padding: 8px 16px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 13px;
            font-weight: 600;
            margin-top: 5px;
        }

        button:hover {
            background: #254d7f;
        }

        button:disabled {
            background: #ccc;
            cursor: not-allowed;
        }

        select, input[type="file"] {
            padding: 6px;
            border: 1px solid #ccc;
            border-radius: 4px;
            font-size: 13px;
        }

        select {
            margin-bottom: 5px;
            width: 200px;
        }

        input[type="file"] {
            margin-bottom: 5px;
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

        .closed-tag {
            display: inline-block;
            background: #f44336;
            color: white;
            padding: 3px 8px;
            border-radius: 3px;
            font-size: 11px;
            font-weight: bold;
        }

        .open-tag {
            display: inline-block;
            background: #4caf50;
            color: white;
            padding: 3px 8px;
            border-radius: 3px;
            font-size: 11px;
            font-weight: bold;
        }

        .apply-form {
            display: flex;
            flex-direction: column;
            gap: 5px;
            align-items: center;
        }

        hr {
            margin: 30px 0;
            border: none;
            border-top: 2px solid #e0e0e0;
        }

        @media (max-width: 768px) {
            .container {
                padding: 10px;
            }
            
            table {
                font-size: 12px;
            }
            
            th, td {
                padding: 6px 4px;
            }
            
            select {
                width: 100%;
            }
        }
    </style>
</head>

<body>
    <div class="container">

        <div class="welcome">
            <h2>Welcome, <?= htmlspecialchars($student_name) ?>!</h2>
            <p>Student ID: <?= htmlspecialchars($student_id) ?></p>
        </div>

        <div class="box">
            <h3>Available Events</h3>

            <table>
                <thead>
                    <tr>
                        <th>Event Name</th>
                        <th>Category</th>
                        <th>Level</th>
                        <th>Event Date</th>
                        <th>Registration Last Date</th>
                        <th>Place</th>
                        <th>Poster</th>
                        <th>Apply</th>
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

                        $is_closed = ($today > $e['registration_last_date']);
                        
                        // Check if student already applied
                        $applied_check = mysqli_query($conn, "
                            SELECT status FROM student_curricular_activities
                            WHERE student_id='$student_id'
                            AND event_name='" . mysqli_real_escape_string($conn, $e['event_name']) . "'
                            AND event_date='" . $e['event_date'] . "'
                            AND is_event_template=0
                            LIMIT 1
                        ");
                        
                        $already_applied = ($applied_check && mysqli_num_rows($applied_check) > 0);
                        $application_status = $already_applied ? mysqli_fetch_assoc($applied_check)['status'] : null;
                ?>

                    <tr>
                        <td><?= htmlspecialchars($e['event_name']) ?></td>
                        <td><?= htmlspecialchars($e['activity_category']) ?></td>
                        <td><?= htmlspecialchars($e['event_level']) ?></td>
                        <td><?= date('d-m-Y', strtotime($e['event_date'])) ?></td>
                        <td>
                            <?= date('d-m-Y', strtotime($e['registration_last_date'])) ?>
                            <?php if ($is_closed) { ?>
                                <br><span class="closed-tag">CLOSED</span>
                            <?php } else { ?>
                                <br><span class="open-tag">OPEN</span>
                            <?php } ?>
                        </td>
                        <td><?= htmlspecialchars($e['place'] ?: '—') ?></td>
                        <td>
                            <?php if (!empty($e['poster_file']) && file_exists("../uploads/posters/" . $e['poster_file'])) { ?>
                                <a href="../uploads/posters/<?= htmlspecialchars($e['poster_file']) ?>" target="_blank">View</a>
                            <?php } else {
                                echo "—";
                            } ?>
                        </td>
                        <td>
                            <?php if ($already_applied) { ?>
                                <span class="<?= strtolower($application_status) ?>">
                                    <?= htmlspecialchars($application_status) ?>
                                </span>
                            <?php } elseif ($is_closed) { ?>
                                <span class="rejected">Registration Closed</span>
                            <?php } else { ?>
                                <form method="post" class="apply-form" onsubmit="return confirm('Are you sure you want to apply for this event?');">
                                    <input type="hidden" name="event_name" value="<?= htmlspecialchars($e['event_name']) ?>">
                                    <input type="hidden" name="event_date" value="<?= htmlspecialchars($e['event_date']) ?>">

                                    <select name="faculty_id" required>
                                        <option value="">Select Faculty</option>
                                        <?php
                                        mysqli_data_seek($faculty, 0);
                                        while ($f = mysqli_fetch_assoc($faculty)) {
                                            echo "<option value='" . htmlspecialchars($f['faculty_id']) . "'>" 
                                                . htmlspecialchars($f['first_name'] . ' ' . $f['last_name']) 
                                                . "</option>";
                                        }
                                        ?>
                                    </select>

                                    <button type="submit" name="apply">Apply Now</button>
                                </form>
                            <?php } ?>
                        </td>
                    </tr>

                <?php 
                    }
                } else {
                ?>
                    <tr>
                        <td colspan="8" class="no-data">No events available at the moment</td>
                    </tr>
                <?php } ?>

                </tbody>
            </table>
        </div>

        <hr>

        <div class="box">
            <h3>My Activity Status</h3>

            <table>
                <thead>
                    <tr>
                        <th>Event Name</th>
                        <th>Category</th>
                        <th>Level</th>
                        <th>Event Date</th>
                        <th>Status</th>
                        <th>Faculty Remarks</th>
                        <th>Certificate</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>

                <?php
                $activities = mysqli_query($conn, "
                    SELECT * FROM student_curricular_activities
                    WHERE student_id='$student_id'
                    AND is_event_template=0
                    ORDER BY 
                        CASE 
                            WHEN status = 'Pending' THEN 1
                            WHEN status = 'Approved' THEN 2
                            WHEN status = 'Completed' THEN 3
                            ELSE 4
                        END,
                        requested_at DESC
                ");

                if (mysqli_num_rows($activities) > 0) {
                    while ($a = mysqli_fetch_assoc($activities)) {
                        $can_upload = ($a['status'] == 'Approved' && $today >= $a['event_date'] && empty($a['certificate_file']));
                ?>

                    <tr>
                        <td><?= htmlspecialchars($a['event_name']) ?></td>
                        <td><?= htmlspecialchars($a['activity_category']) ?></td>
                        <td><?= htmlspecialchars($a['event_level']) ?></td>
                        <td><?= date('d-m-Y', strtotime($a['event_date'])) ?></td>
                        <td class="<?= strtolower($a['status']) ?>">
                            <?= htmlspecialchars($a['status']) ?>
                        </td>
                        <td><?= !empty($a['faculty_remarks']) ? htmlspecialchars($a['faculty_remarks']) : '—' ?></td>
                        <td>
                            <?php if (!empty($a['certificate_file']) && file_exists("../uploads/certificates/" . $a['certificate_file'])) { ?>
                                <a href="../uploads/certificates/<?= htmlspecialchars($a['certificate_file']) ?>" target="_blank">View Certificate</a>
                            <?php } else {
                                echo "—";
                            } ?>
                        </td>
                        <td>
                            <?php if ($can_upload) { ?>
                                <form method="post" enctype="multipart/form-data" onsubmit="return confirm('Are you sure you want to upload this certificate?');">
                                    <input type="hidden" name="event_name" value="<?= htmlspecialchars($a['event_name']) ?>">
                                    <input type="hidden" name="event_date" value="<?= htmlspecialchars($a['event_date']) ?>">
                                    
                                    <input type="file" name="certificate" accept=".jpg,.jpeg,.png,.pdf" required>
                                    <br>
                                    <button type="submit" name="upload">Upload Certificate</button>
                                    <br>
                                    <small style="color: #666;">Max 5MB (JPG/PNG/PDF)</small>
                                </form>
                            <?php } elseif ($a['status'] == 'Completed') { ?>
                                <span class="completed">✓ Certificate Uploaded</span>
                            <?php } elseif ($a['status'] == 'Rejected') { ?>
                                <span class="rejected">✗ Application Rejected</span>
                            <?php } elseif ($a['status'] == 'Approved' && $today < $a['event_date']) { ?>
                                <span style="color: #666;">Upload after event date</span>
                            <?php } else { ?>
                                <span class="pending">⏳ Waiting for Approval</span>
                            <?php } ?>
                        </td>
                    </tr>

                <?php 
                    }
                } else {
                ?>
                    <tr>
                        <td colspan="8" class="no-data">You haven't applied for any events yet</td>
                    </tr>
                <?php } ?>

                </tbody>
            </table>
        </div>

    </div>
</body>
</html>