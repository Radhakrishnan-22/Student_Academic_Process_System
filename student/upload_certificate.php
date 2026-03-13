<?php
session_start();
include("../includes/db.php");

$id=$_POST['id'];

if(!is_dir("../certificates")) mkdir("../certificates",0777,true);

$cert="";
if(!empty($_FILES['certificate']['name'])){
    $cert=time()."_".$_FILES['certificate']['name'];
    move_uploaded_file($_FILES['certificate']['tmp_name'],"../certificates/".$cert);
}

mysqli_query($conn,"
UPDATE student_curricular_activities
SET certificate_file='$cert',
    status='Completed',
    certificate_uploaded_at=NOW()
WHERE id='$id'
");

header("Location: student_curricular_events.php");
