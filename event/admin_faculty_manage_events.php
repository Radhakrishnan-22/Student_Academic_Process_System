<?php
include("../includes/auth.php");
include("../includes/db.php");

if ($_SESSION['user_type'] !== 'Admin' && $_SESSION['user_type'] !== 'Faculty')
    exit("Unauthorized");

if(empty($_SESSION['token']))
    $_SESSION['token'] = bin2hex(random_bytes(32));

$msg="";

/* DELETE */
if(isset($_GET['delete']) && $_GET['token']==$_SESSION['token']){

    $stmt=$conn->prepare("
    DELETE FROM student_activity_records
    WHERE activity_type=? 
    AND activity_start_date=? 
    AND activity_start_time=? 
    AND venue=?
    ");

    $stmt->bind_param("ssss",
        $_GET['type'],
        $_GET['date'],
        $_GET['time'],
        $_GET['venue']
    );

    $stmt->execute();
    $msg="Event deleted";
}

/* UPDATE STATUS */
if(isset($_POST['update_status']) && $_POST['token']==$_SESSION['token']){

    $stmt=$conn->prepare("
    UPDATE student_activity_records
    SET status=?
    WHERE activity_type=? 
    AND activity_start_date=? 
    AND activity_start_time=? 
    AND venue=?
    ");

    $stmt->bind_param("sssss",
        $_POST['status'],
        $_POST['type'],
        $_POST['date'],
        $_POST['time'],
        $_POST['venue']
    );

    $stmt->execute();
    $msg="Status updated";
}

$events=$conn->query("
SELECT * FROM student_activity_records
ORDER BY activity_start_date DESC, activity_start_time DESC
");
?>


<!DOCTYPE html>
<html>
<head>
<title>Manage Events</title>

<style>
body{background:#f5f7fa;font-family:Segoe UI,Arial;}
.container{max-width:1200px;margin:25px auto;padding:15px;}
.card{background:#fff;border-radius:10px;padding:18px;border:1px solid #e5e7eb;}

table{width:100%;border-collapse:collapse;}
th,td{padding:10px;border-bottom:1px solid #eee;font-size:14px;text-align:left;}
th{background:#f9fafb;}

.btn{padding:6px 10px;border:none;border-radius:5px;cursor:pointer;font-size:13px;text-decoration:none}
.btn-danger{background:#ef4444;color:#fff;}
.btn-edit{background:#3b82f6;color:#fff;}

.status{padding:4px 8px;border-radius:4px;font-size:12px;}
.Planned{background:#e0f2fe;color:#0284c7;}
.Scheduled{background:#ede9fe;color:#7c3aed;}
.Completed{background:#dcfce7;color:#16a34a;}
.Cancelled{background:#fee2e2;color:#dc2626;}

select{padding:4px;}

.alert{
padding:10px;
background:#ecfdf5;
color:#16a34a;
border-radius:6px;
margin-bottom:10px;
}
</style>
</head>

<body>

<div class="container">
<div class="card">

<h2>Manage Events</h2>

<?php if($msg): ?>
<div class="alert"><?= $msg ?></div>
<?php endif; ?>

<table border="1" cellpadding="8">
<tr>
<th>Title</th>
<th>Type</th>
<th>Date</th>
<th>Time</th>
<th>Scope</th>
<th>Status</th>
<th>Action</th>
</tr>

<?php while($row=$events->fetch_assoc()): 
$time=$row['activity_start_time']
? date("h:i A",strtotime($row['activity_start_time']))
: "-";
?>

<tr>
<td><?= htmlspecialchars($row['activity_title']) ?></td>
<td><?= $row['activity_type'] ?></td>
<td><?= $row['activity_start_date'] ?></td>
<td><?= $time ?></td>
<td><?= $row['scope'] ?></td>

<td>
<form method="POST">
<input type="hidden" name="token" value="<?= $_SESSION['token'] ?>">
<input type="hidden" name="update_status" value="1">
<input type="hidden" name="type" value="<?= $row['activity_type'] ?>">
<input type="hidden" name="date" value="<?= $row['activity_start_date'] ?>">
<input type="hidden" name="time" value="<?= $row['activity_start_time'] ?>">
<input type="hidden" name="venue" value="<?= $row['venue'] ?>">

<select name="status" onchange="this.form.submit()">
<?php
foreach(['Planned','Scheduled','Completed','Cancelled'] as $s){
$sel=$row['status']==$s?"selected":"";
echo "<option $sel>$s</option>";
}
?>
</select>
</form>
</td>

<td>
<a href="?delete=1&token=<?= $_SESSION['token'] ?>&type=<?= $row['activity_type'] ?>&date=<?= $row['activity_start_date'] ?>&time=<?= $row['activity_start_time'] ?>&venue=<?= urlencode($row['venue']) ?>">
Delete
</a>
</td>
</tr>

<?php endwhile; ?>
</table>

</div>
</div>

</body>
</html>
