<?php
include("../includes/db.php");

$message = "";

/* FETCH COURSES */
$courses = mysqli_query($conn, "SELECT * FROM courses WHERE status='active'");

/* INSERT FACULTY */
if (isset($_POST['add_faculty'])) {

    $faculty_id   = trim($_POST['faculty_id']);
    $first_name   = trim($_POST['first_name']);
    $last_name    = trim($_POST['last_name']);
    $email        = trim($_POST['email']);
    $phone        = trim($_POST['phone']);
    $course_code  = $_POST['course_code'];
    $designation  = trim($_POST['designation']);
    $qualification= trim($_POST['qualification']);
    $specialization = trim($_POST['specialization']);
    $doj          = $_POST['date_of_joining'];
    $pan          = strtoupper(trim($_POST['pan_id']));
    $aadhar       = trim($_POST['aadhar_id']);

    $errors = [];
$errors = [];

/* REQUIRED VALIDATION */
if (empty($faculty_id) || empty($first_name) || empty($last_name) || empty($phone) || empty($course_code)) {
    $errors[] = "All required fields must be filled!";
}

/* DUPLICATE CHECK (CORRECT PLACE ✅) */
$check = mysqli_query($conn, "SELECT * FROM faculty WHERE faculty_id='$faculty_id'");
if (mysqli_num_rows($check) > 0) {
    $errors[] = "Faculty ID already exists!";
}
    /* REQUIRED VALIDATION */
    if (empty($faculty_id) || empty($first_name) || empty($last_name) || empty($phone) || empty($course_code)) {
        $errors[] = "All required fields must be filled!";
    }

    /* PHONE VALIDATION */
    if (!preg_match("/^[0-9]{10}$/", $phone)) {
        $errors[] = "Phone must be 10 digits!";
    }

    /* PAN VALIDATION */
    if (!empty($pan) && !preg_match("/^[A-Z]{5}[0-9]{4}[A-Z]{1}$/", $pan)) {
        $errors[] = "Invalid PAN format!";
    }

    /* AADHAR VALIDATION */
    if (!empty($aadhar) && !preg_match("/^[0-9]{12}$/", $aadhar)) {
        $errors[] = "Aadhar must be 12 digits!";
    }

    /* EMAIL VALIDATION */
    if (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Invalid email format!";
    }

    /* FILE UPLOAD VALIDATION */
    $upload_path = "";

    if (!empty($_FILES['profile_photo']['name'])) {

        $allowed_types = ['jpg','jpeg','png'];
        $file_name = $_FILES['profile_photo']['name'];
        $file_tmp  = $_FILES['profile_photo']['tmp_name'];

        $ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

        if (!in_array($ext, $allowed_types)) {
            $errors[] = "Only JPG, JPEG, PNG images allowed!";
        } else {
            $new_name = "FAC_" . time() . "." . $ext;
            $upload_path = "uploads/" . $new_name;
            move_uploaded_file($file_tmp, $upload_path);
        }
    }

    /* INSERT IF NO ERRORS */
    if (empty($errors)) {

        $query = "INSERT INTO faculty (
            faculty_id, first_name, last_name, email, phone,
            course_code, designation, qualification, specialization,
            date_of_joining, pan_id, aadhar_id, profile_photo
        ) VALUES (
            '$faculty_id','$first_name','$last_name','$email','$phone',
            '$course_code','$designation','$qualification','$specialization',
            '$doj','$pan','$aadhar','$upload_path'
        )";

        if (mysqli_query($conn, $query)) {
            $message = "✅ Faculty added successfully!";
        } else {
            $message = "❌ Error: " . mysqli_error($conn);
        }

    } else {
        $message = "❌ " . implode("<br>", $errors);
    }
    $check = mysqli_query($conn, "SELECT * FROM faculty WHERE faculty_id='$faculty_id'");

if (mysqli_num_rows($check) > 0) {
    $errors[] = "Faculty ID already exists!";
}
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Add Faculty</title>

<style>
body {
    font-family: Arial, sans-serif;
    background: #f5f5f5;
}

.container {
    max-width: 600px;
    margin: 20px auto;
    background: #fff;
    padding: 20px;
    border-radius: 5px;
}

.form-group {
    margin-bottom: 15px;
}

label {
    display: block;
    margin-bottom: 5px;
    font-weight: 500;
}

input, select {
    width: 100%;
    padding: 10px;
    border: 1px solid #ccc;
    border-radius: 4px;
}

input:focus, select:focus {
    border-color: #007bff;
    outline: none;
}

button {
    width: 100%;
    padding: 12px;
    background: green;
    color: white;
    border: none;
    border-radius: 5px;
    cursor: pointer;
}

.message {
    margin-bottom: 15px;
    font-weight: bold;
}
</style>

</head>
<body>

<div class="container">

<h2>Add Faculty</h2>

<div class="message"><?php echo $message; ?></div>

<form method="POST" enctype="multipart/form-data">

    <div class="form-group">
        <label>Faculty ID *</label>
        <input type="text" name="faculty_id" required 
       pattern="[A-Z0-9]{10}" 
       maxlength="10"
       minlength="10"
       title="Only A-Z and 0-9 allowed, exactly 10 characters"
       style="text-transform: uppercase;">
    </div>

    <div class="form-group">
        <label>Course *</label>
        <select name="course_code" required>
            <option value="">-- Select Course --</option>
            <?php while($row = mysqli_fetch_assoc($courses)) { ?>
                <option value="<?php echo $row['course_code']; ?>">
                    <?php echo $row['course_name']; ?>
                </option>
            <?php } ?>
        </select>
    </div>

    <div class="form-group">
        <label>First Name *</label>
        <input type="text" name="first_name" required 
       pattern="[A-Za-z]{1,20}" 
       maxlength="20"
       title="Only letters allowed (max 20 characters)">
    </div>

    <div class="form-group">
        <label>Last Name *</label>
        <input type="text" name="last_name" required 
       pattern="[A-Za-z]{1,20}" 
       maxlength="20"
       title="Only letters allowed (max 20 characters)">
</div>
<script>
document.querySelectorAll('input[name="first_name"], input[name="last_name"]').forEach(function(input) {

    input.addEventListener('keypress', function(e) {
        let char = String.fromCharCode(e.which);

        // Allow only letters
        if (!/[A-Za-z]/.test(char)) {
            e.preventDefault();
        }
    });

    input.addEventListener('paste', function(e) {
        e.preventDefault(); // block paste
    });

});
</script>

    <div class="form-group">
        <label>Email *</label>
        <input type="email" name="email" required 
       maxlength="50"
       pattern="^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[A-Za-z]{2,}$"
       title="Enter valid email (must contain @ and . , max 50 characters)">
    </div>
<script>
document.querySelector('input[name="email"]').addEventListener('input', function() {
    this.value = this.value.slice(0, 50);
});
</script>
    <div class="form-group">
        <label>Phone *</label>
        <input type="text" name="phone" required pattern="[0-9]{10}" title="Enter 10 digit number">
    </div>
    <script>
document.querySelector('input[name="phone"]').addEventListener('input', function() {
    // Allow only digits and limit to 10
    this.value = this.value.replace(/[^0-9]/g, '').slice(0, 10);
});
</script>

    <div class="form-group">
        <label>Designation</label>
        <input type="text" name="designation"
       maxlength="30"
       pattern="[A-Za-z ]{1,30}"
       title="Only letters and spaces allowed (max 30 characters)">
    </div>
    <script>
document.querySelector('input[name="designation"]').addEventListener('input', function() {
    this.value = this.value.replace(/[^A-Za-z ]/g, '').slice(0, 30);
});
</script>

    <div class="form-group">
        <label>Qualification</label>
        <input type="text" name="qualification"
       maxlength="10"
       pattern="[A-Za-z. ]{1,10}"
       title="Only letters, dot (.) and space allowed (max 10 characters)">
    </div>

    <div class="form-group">
        <label>Specialization</label>
        <input type="text" name="specialization"
       maxlength="30"
       pattern="[A-Za-z ]{1,30}"
       title="Only letters and spaces allowed (max 30 characters)">
    </div>
<script>
// Qualification (allow letters + dot + space)
document.querySelector('input[name="qualification"]').addEventListener('input', function() {
    this.value = this.value.replace(/[^A-Za-z. ]/g, '').slice(0, 30);
});

// Specialization (allow letters + space)
document.querySelector('input[name="specialization"]').addEventListener('input', function() {
    this.value = this.value.replace(/[^A-Za-z ]/g, '').slice(0, 50);
});
</script>
    <div class="form-group">
        <label>Date of Joining</label>
        <input type="date" name="date_of_joining">
    </div>

    <div class="form-group">
        <label>PAN ID</label>
        <input type="text" name="pan_id"
       maxlength="10"
       pattern="[A-Z]{5}[0-9]{4}[A-Z]{1}"
       title="Format: ABCDE1234F"
       style="text-transform: uppercase;">
    </div>
<script>
document.querySelector('input[name="pan_id"]').addEventListener('input', function() {
    this.value = this.value.toUpperCase().replace(/[^A-Z0-9]/g, '').slice(0, 10);
});
</script>
    <div class="form-group">
        <label>Aadhar ID</label>
        <input type="text" name="aadhar_id"
       maxlength="12"
       pattern="[0-9]{12}"
       title="Enter 12 digit Aadhar number">
    </div>
<script>
document.querySelector('input[name="aadhar_id"]').addEventListener('input', function() {
    this.value = this.value.replace(/[^0-9]/g, '').slice(0, 12);
});
</script>
    <div class="form-group">
        <label>Profile Photo</label>
        <input type="file" name="profile_photo" accept="image/*">
    </div>

    <button type="submit" name="add_faculty">Add Faculty</button>

</form>
<hr>

<h3>View Faculty</h3>

<form method="GET">
    <label>Select Course:</label>
    <select name="filter_course" onchange="this.form.submit()">
        <option value="">-- All Courses --</option>

        <?php
        $courses2 = mysqli_query($conn, "SELECT * FROM courses WHERE status='active'");
        while ($c = mysqli_fetch_assoc($courses2)) {
            $selected = (isset($_GET['filter_course']) && $_GET['filter_course'] == $c['course_code']) ? "selected" : "";
            echo "<option value='{$c['course_code']}' $selected>{$c['course_name']}</option>";
        }
        ?>
    </select>
</form>
<?php
$filter = $_GET['filter_course'] ?? '';

if (!empty($filter)) {
    $faculty_query = mysqli_query($conn, 
        "SELECT f.*, c.course_name 
         FROM faculty f
         JOIN courses c ON f.course_code = c.course_code
         WHERE f.course_code='$filter'
         ORDER BY f.first_name");
} else {
    $faculty_query = mysqli_query($conn, 
        "SELECT f.*, c.course_name 
         FROM faculty f
         JOIN courses c ON f.course_code = c.course_code
         ORDER BY f.first_name");
}
?>
<table border="1" cellpadding="10" cellspacing="0" width="100%" style="margin-top:15px;">
    <tr style="background:#007bff;color:white;">
        <th>ID</th>
        <th>Name</th>
        <th>Course</th>
        <th>Email</th>
        <th>Phone</th>
        
    </tr>

    <?php if (mysqli_num_rows($faculty_query) > 0) { ?>
        <?php while($row = mysqli_fetch_assoc($faculty_query)) { ?>
            <tr>
                <td><?php echo $row['faculty_id']; ?></td>
                <td><?php echo $row['first_name'] . " " . $row['last_name']; ?></td>
                <td><?php echo $row['course_name']; ?></td>
                <td><?php echo $row['email']; ?></td>
                <td><?php echo $row['phone']; ?></td>
             
            </tr>
        <?php } ?>
    <?php } else { ?>
        <tr>
            <td colspan="6" style="text-align:center;">No Faculty Found</td>
        </tr>
    <?php } ?>
</table>
</div>

</body>
</html>