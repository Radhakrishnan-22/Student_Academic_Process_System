<?php
include("../includes/db.php");

$rules = mysqli_query($conn,"
SELECT DISTINCT course_code, academic_year, semester_number
FROM internal_conversion_rules
");

while($r = mysqli_fetch_assoc($rules)){

$course = $r['course_code'];
$year   = $r['academic_year'];
$sem    = $r['semester_number'];

$students = mysqli_query($conn,"
SELECT DISTINCT student_id
FROM student_total_marks
WHERE course_code='$course'
AND academic_year='$year'
AND semester_number='$sem'
");

while($stu=mysqli_fetch_assoc($students)){

$stu_id = $stu['student_id'];

$subs = mysqli_query($conn,"
SELECT DISTINCT subject_code
FROM student_total_marks
WHERE student_id='$stu_id'
AND course_code='$course'
AND academic_year='$year'
AND semester_number='$sem'
");

while($sub=mysqli_fetch_assoc($subs)){

$sub_code = $sub['subject_code'];

$c1=0;$c2=0;$c3=0;$c4=0;$total=0;

/* BEST OF */
$best_rule = mysqli_fetch_assoc(mysqli_query($conn,"
SELECT *
FROM internal_conversion_rules
WHERE course_code='$course'
AND academic_year='$year'
AND semester_number='$sem'
AND subject_code='$sub_code'
AND rule_type='BEST_OF'
"));

if($best_rule){

$cats = explode(",",$best_rule['selected_cats']);
$max_per = 0;
$best_cat = "";

foreach($cats as $cat){

$d = mysqli_fetch_assoc(mysqli_query($conn,"
SELECT marks_obtained, cat_max_marks
FROM student_total_marks
WHERE student_id='$stu_id'
AND subject_code='$sub_code'
AND cat_type='$cat'
AND academic_year='$year'
AND semester_number='$sem'
"));

if($d && $d['cat_max_marks']>0){

$per = $d['marks_obtained']/$d['cat_max_marks'];

if($per > $max_per){
$max_per = $per;
$best_cat = $cat;
}
}
}

$val = round($max_per * $best_rule['convert_to']);

if($best_cat=="CAT1") $c1=$val;
if($best_cat=="CAT2") $c2=$val;
if($best_cat=="CAT3") $c3=$val;
if($best_cat=="CAT4") $c4=$val;

$total = $val;

}

/* INDIVIDUAL */
else{

$rules2 = mysqli_query($conn,"
SELECT *
FROM internal_conversion_rules
WHERE course_code='$course'
AND academic_year='$year'
AND semester_number='$sem'
AND subject_code='$sub_code'
AND rule_type='INDIVIDUAL'
");

while($rule=mysqli_fetch_assoc($rules2)){

$cat = $rule['cat_type'];

$d = mysqli_fetch_assoc(mysqli_query($conn,"
SELECT marks_obtained, cat_max_marks
FROM student_total_marks
WHERE student_id='$stu_id'
AND subject_code='$sub_code'
AND cat_type='$cat'
AND academic_year='$year'
AND semester_number='$sem'
"));

if($d && $d['cat_max_marks']>0){

$val = round(($d['marks_obtained']/$d['cat_max_marks'])*$rule['convert_to']);

if($cat=="CAT1") $c1=$val;
if($cat=="CAT2") $c2=$val;
if($cat=="CAT3") $c3=$val;
if($cat=="CAT4") $c4=$val;

$total += $val;
}
}
}

/* STORE */
mysqli_query($conn,"
REPLACE INTO student_internal_marks
(student_id,course_code,academic_year,semester_number,subject_code,
cat1_internal,cat2_internal,cat3_internal,cat4_internal,total_internal)
VALUES
('$stu_id','$course','$year','$sem','$sub_code',
'$c1','$c2','$c3','$c4','$total')
");

}
}
}
?>