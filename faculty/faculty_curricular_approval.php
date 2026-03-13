<?php
include("../includes/auth.php");
include("../includes/db.php");

if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'Faculty') {
    header("Location: ../login.php");
    exit;
}

date_default_timezone_set('Asia/Kolkata');

$faculty_id = $_SESSION['user_id'];
$today = date('Y-m-d');

/* =========================================================
   AUTO REJECT (FACULTY SPECIFIC)
   ========================================================= */
mysqli_query($conn, "
    UPDATE student_curricular_activities
    SET status = 'Rejected',
        faculty_remarks = 'Faculty did not approve before last registration date',
        faculty_action_date = NOW(),
        auto_reject_reason = 'Auto rejected (Last date crossed)'
    WHERE status = 'Pending'
    AND is_event_template = 0
    AND faculty_id = '$faculty_id'
    AND registration_last_date IS NOT NULL
    AND registration_last_date < '$today'
");

/* =========================================================
   APPROVE / REJECT
   ========================================================= */
if (isset($_POST['action'])) {

    $student_id = mysqli_real_escape_string($conn, $_POST['student_id']);
    $event_name = mysqli_real_escape_string($conn, $_POST['event_name']);
    $event_date = mysqli_real_escape_string($conn, $_POST['event_date']);
    $action = mysqli_real_escape_string($conn, $_POST['action']);
    $remarks = mysqli_real_escape_string($conn, trim($_POST['remarks'] ?? ''));

    // Validate action
    if (!in_array($action, ['Approved', 'Rejected'])) {
        echo "<script>alert('Invalid action');</script>";
    } else {
        $update = mysqli_query($conn, "
            UPDATE student_curricular_activities
            SET status = '$action',
                faculty_remarks = '$remarks',
                faculty_action_date = NOW(),
                auto_reject_reason = NULL
            WHERE student_id = '$student_id'
            AND event_name = '$event_name'
            AND event_date = '$event_date'
            AND faculty_id = '$faculty_id'
            AND is_event_template = 0
            AND status = 'Pending'
        ");

        if (mysqli_affected_rows($conn) > 0) {
            echo "<script>alert('Request $action successfully'); window.location.href=window.location.href;</script>";
        } else {
            echo "<script>alert('Failed to update status. Request may already be processed.');</script>";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Faculty – Curricular Activity Approval</title>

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
            max-width: 1400px;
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
            font-size: 14px;
        }

        th, td {
            border: 1px solid #ddd;
            padding: 10px 8px;
            text-align: center;
        }

        th {
            background: #2F6FB2;
            color: #fff;
            font-weight: 600;
            position: sticky;
            top: 0;
        }

        tr:nth-child(even) {
            background: #f9f9f9;
        }

        tr:hover {
            background: #f1f1f1;
        }

        textarea {
            width: 100%;
            padding: 8px;
            border: 1px solid #ccc;
            border-radius: 4px;
            resize: vertical;
            min-height: 50px;
            font-family: Arial, sans-serif;
            font-size: 13px;
        }

        button {
            padding: 8px 16px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 13px;
            font-weight: 600;
            margin: 3px;
        }

        button[value="Approved"] {
            background: #4caf50;
            color: white;
        }

        button[value="Approved"]:hover {
            background: #45a049;
        }

        button[value="Rejected"] {
            background: #f44336;
            color: white;
        }

        button[value="Rejected"]:hover {
            background: #da190b;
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

        .action-form {
            display: flex;
            flex-direction: column;
            gap: 5px;
            align-items: center;
        }

        .button-group {
            display: flex;
            gap: 5px;
        }

        .auto-reject {
            color: #ff5722;
            font-size: 12px;
        }

        @media (max-width: 1200px) {
            .container {
                padding: 10px;
            }
            
            table {
                font-size: 12px;
            }
            
            th, td {
                padding: 6px 4px;
            }
        }
    </style>
</head>

<body>
    <div class="container">

        <!-- =====================================================
             ADMIN SCHEDULED EVENTS (VIEW ONLY)
        ===================================================== -->
        <div class="box">
            <h3>Admin Scheduled Events</h3>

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
                    </tr>
                </thead>
                <tbody>

                <?php
                $events = mysqli_query($conn, "
                    SELECT * FROM student_curricular_activities
                    WHERE is_event_template = 1
                    ORDER BY event_date DESC
                ");

                if (mysqli_num_rows($events) > 0) {
                    while ($e = mysqli_fetch_assoc($events)) {
                        $is_closed = ($today > $e['registration_last_date']);
                ?>
                    <tr style="<?= $is_closed ? 'opacity: 0.6;' : '' ?>">
                        <td>
                            <?= htmlspecialchars($e['event_name']) ?>
                            <?php if ($is_closed) { ?>
                                <br><span class="rejected" style="font-size: 11px;">(Registration Closed)</span>
                            <?php } ?>
                        </td>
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

        <!-- =====================================================
             STUDENT REQUESTS (APPROVE / REJECT)
        ===================================================== -->
        <div class="box">
            <h3>Student Curricular Activity Requests</h3>

            <table>
                <thead>
                    <tr>
                        <th>Student Details</th>
                        <th>Event Name</th>
                        <th>Event Date</th>
                        <th>Category</th>
                        <th>Level</th>
                        <th>Status</th>
                        <th>Certificate</th>
                        <th>Faculty Remarks</th>
                        <th>Auto Reject Reason</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>

                <?php
                $requests = mysqli_query($conn, "
                    SELECT a.*, s.student_name
                    FROM student_curricular_activities a
                    JOIN students s ON s.student_id = a.student_id
                    WHERE a.faculty_id = '$faculty_id'
                    AND a.is_event_template = 0
                    ORDER BY 
                        CASE 
                            WHEN a.status = 'Pending' THEN 1
                            WHEN a.status = 'Approved' THEN 2
                            WHEN a.status = 'Completed' THEN 3
                            ELSE 4
                        END,
                        a.requested_at DESC
                ");

                if (mysqli_num_rows($requests) > 0) {
                    while ($r = mysqli_fetch_assoc($requests)) {
                ?>
                    <tr>
                        <td>
                            <strong><?= htmlspecialchars($r['student_name']) ?></strong><br>
                            <small><?= htmlspecialchars($r['student_id']) ?></small>
                        </td>
                        <td><?= htmlspecialchars($r['event_name']) ?></td>
                        <td><?= date('d-m-Y', strtotime($r['event_date'])) ?></td>
                        <td><?= htmlspecialchars($r['activity_category']) ?></td>
                        <td><?= htmlspecialchars($r['event_level']) ?></td>
                        <td class="<?= strtolower($r['status']) ?>">
                            <?= htmlspecialchars($r['status']) ?>
                        </td>
                        <td>
                            <?php if (!empty($r['certificate_file']) && file_exists("../uploads/certificates/" . $r['certificate_file'])) { ?>
                                <a href="../uploads/certificates/<?= htmlspecialchars($r['certificate_file']) ?>" target="_blank">View</a>
                            <?php } else {
                                echo "—";
                            } ?>
                        </td>
                        <td><?= !empty($r['faculty_remarks']) ? htmlspecialchars($r['faculty_remarks']) : "—" ?></td>
                        <td>
                            <?php if (!empty($r['auto_reject_reason'])) { ?>
                                <span class="auto-reject"><?= htmlspecialchars($r['auto_reject_reason']) ?></span>
                            <?php } else {
                                echo "—";
                            } ?>
                        </td>
                        <td>
                            <?php if ($r['status'] == 'Pending') { ?>
                                <form method="post" class="action-form" onsubmit="return confirm('Are you sure you want to ' + event.submitter.value.toLowerCase() + ' this request?');">
                                    <input type="hidden" name="student_id" value="<?= htmlspecialchars($r['student_id']) ?>">
                                    <input type="hidden" name="event_name" value="<?= htmlspecialchars($r['event_name']) ?>">
                                    <input type="hidden" name="event_date" value="<?= htmlspecialchars($r['event_date']) ?>">

                                    <textarea name="remarks" placeholder="Remarks (optional)"></textarea>

                                    <div class="button-group">
                                        <button type="submit" name="action" value="Approved">✓ Approve</button>
                                        <button type="submit" name="action" value="Rejected">✗ Reject</button>
                                    </div>
                                </form>
                            <?php } else { ?>
                                —
                            <?php } ?>
                        </td>
                    </tr>
                <?php 
                    }
                } else {
                ?>
                    <tr>
                        <td colspan="10" class="no-data">No student requests yet</td>
                    </tr>
                <?php } ?>

                </tbody>
            </table>
        </div>

    </div>
</body>
</html>