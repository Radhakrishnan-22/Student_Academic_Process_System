<?php
include("../includes/auth.php");
include("../includes/db.php");

if($_SESSION['user_type']!='Faculty') exit("Access Denied");

$faculty_id=$_SESSION['user_id'];

$res=mysqli_query($conn,"
SELECT question_text,
ROUND(AVG(selected_option),2) AS avg_score,
COUNT(*) AS responses
FROM survey_master
WHERE faculty_id='$faculty_id'
AND selected_option IS NOT NULL
GROUP BY question_id
");
?>

<h2>Your Feedback Result</h2>

<table border="1" cellpadding="6">
<tr><th>Question</th><th>Average</th><th>Responses</th></tr>

<?php while($r=mysqli_fetch_assoc($res)){ ?>
<tr>
<td><?= $r['question_text'] ?></td>
<td><?= $r['avg_score'] ?></td>
<td><?= $r['responses'] ?></td>
</tr>
<?php } ?>
</table>
