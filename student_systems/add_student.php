<?php
// ============================================
// add_student.php - Add New Student
// ============================================
// Form to add a new student record to the database.

session_start();

// Check if admin or teacher is logged in
if (!isset($_SESSION['admin_logged_in']) && !isset($_SESSION['teacher_logged_in'])) {
    header("Location: login.php");
    exit();
}

include 'db.php';

// Fetch courses for dropdown
if (isset($_SESSION['teacher_logged_in'])) {
    $t_id = $_SESSION['teacher_id'];
    // Get courses from subjects assigned to this teacher
    $courses_query = "SELECT DISTINCT c.course_name 
                      FROM teacher_subjects ts 
                      JOIN subjects s ON ts.subject_id = s.id 
                      JOIN courses c ON s.course_id = c.id 
                      WHERE ts.teacher_id = $t_id 
                      ORDER BY c.course_name ASC";
} else {
    $courses_query = "SELECT course_name FROM courses ORDER BY course_name ASC";
}

$courses_result = pg_query($conn, $courses_query);
$courses_list = [];
if ($courses_result) {
    while ($row = pg_fetch_assoc($courses_result)) {
        $courses_list[] = $row['course_name'];
    }
}

$success = "";
$error = "";

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // Get and sanitize form data
    $name    = trim($_POST['name']);
    $email   = trim($_POST['email']);
    $phone   = trim($_POST['phone']);
    $course  = trim($_POST['course']);
    $semester = trim($_POST['semester']);
    $address = trim($_POST['address']);

    // --- Validation ---
    if (empty($name) || empty($email) || empty($phone) || empty($course) || empty($semester) || empty($address)) {
        $error = "All fields are required. Please fill in every field.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";
    } elseif (!preg_match('/^[0-9]{10}$/', $phone)) {
        $error = "Phone number must be exactly 10 digits.";
    } else {
        // Escape data to prevent SQL injection
        $name    = pg_escape_string($conn, $name);
        $email   = pg_escape_string($conn, $email);
        $phone   = pg_escape_string($conn, $phone);
        $course  = pg_escape_string($conn, $course);
        $semester = pg_escape_string($conn, $semester);
        $address = pg_escape_string($conn, $address);

        // Hash default password
        $default_password = password_hash('student123', PASSWORD_DEFAULT);

        // Insert into database
        $query = "INSERT INTO students (name, email, phone, course, semester, address, password) 
                  VALUES ('$name', '$email', '$phone', '$course', '$semester', '$address', '$default_password') 
                  RETURNING student_reg_id";
        $result = pg_query($conn, $query);

        if ($result) {
            $row = pg_fetch_assoc($result);
            $reg_id = $row['student_reg_id'];
            $success = "Student added successfully!<br>
                        <strong>Login ID:</strong> $email<br>
                        <strong>Student ID:</strong> $reg_id<br>
                        <strong>Default Password:</strong> student123";
            // Clear form values after success
            $name = $email = $phone = $course = $semester = $address = "";
        } else {
            $error = "Failed to add student. Error: " . pg_last_error($conn);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Student - Student Management System</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="app-layout">
        <!-- Sidebar -->
<?php include 'sidebar.php'; ?>

        <!-- Main Content -->
        <main class="main-content">
            <div class="page-header">
                <div>
                    <h1>➕ Add New Student</h1>
                    <p>Fill in the details to register a new student</p>
                </div>
                <a href="view_students.php" class="btn btn-outline">👥 View All Students</a>
            </div>

            <!-- Alert Messages -->
            <?php if (!empty($success)): ?>
                <div class="alert alert-success">✅ <?php echo $success; ?></div>
            <?php endif; ?>
            <?php if (!empty($error)): ?>
                <div class="alert alert-danger">⚠️ <?php echo $error; ?></div>
            <?php endif; ?>

            <!-- Add Student Form -->
            <div class="card">
                <form action="add_student.php" method="POST" id="addForm">
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="name">Full Name</label>
                            <input type="text" id="name" name="name" 
                                   placeholder="e.g. Aarav Sharma"
                                   value="<?php echo isset($name) ? htmlspecialchars($name) : ''; ?>" required>
                        </div>

                        <div class="form-group">
                            <label for="email">Email Address</label>
                            <input type="email" id="email" name="email" 
                                   placeholder="e.g. aarav@example.com"
                                   value="<?php echo isset($email) ? htmlspecialchars($email) : ''; ?>" required>
                        </div>

                        <div class="form-group">
                            <label for="phone">Phone Number</label>
                            <input type="text" id="phone" name="phone" 
                                   placeholder="e.g. 9801234567" maxlength="10"
                                   value="<?php echo isset($phone) ? htmlspecialchars($phone) : ''; ?>" required>
                        </div>

                        <div class="form-group">
                            <label for="course">Course <a href="add_course.php" style="font-size:11px; float:right; color:var(--primary-light);">+ Add Course</a></label>
                            <select id="course" name="course" required onchange="if(this.value === 'add_new') window.location.href='add_course.php';">
                                <option value="">-- Select a Course --</option>
                                <?php foreach ($courses_list as $c): ?>
                                    <option value="<?php echo htmlspecialchars($c); ?>" <?php echo (isset($course) && $course === $c) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($c); ?>
                                    </option>
                                <?php endforeach; ?>
                                <?php if (isset($_SESSION['admin_logged_in'])): ?>
                                    <option value="add_new" style="font-weight:bold; color:var(--primary);">+ Add New Course...</option>
                                <?php endif; ?>
                            </select>
                            <?php if (empty($courses_list)): ?>
                                <small style="color:var(--warning); display:block; margin-top:4px;">No courses available. Please <a href="add_course.php" style="text-decoration:underline;">add a course</a> first.</small>
                            <?php endif; ?>
                        </div>

                        <div class="form-group">
                            <label for="semester">Semester</label>
                            <select id="semester" name="semester" required>
                                <option value="">-- Select Semester --</option>
                                <?php 
                                $semesters = ['1st Semester', '2nd Semester', '3rd Semester', '4th Semester', '5th Semester', '6th Semester', '7th Semester', '8th Semester'];
                                foreach ($semesters as $sem): ?>
                                    <option value="<?php echo $sem; ?>" <?php echo (isset($semester) && $semester === $sem) ? 'selected' : ''; ?>>
                                        <?php echo $sem; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-group full-width">
                            <label for="address">Address</label>
                            <textarea id="address" name="address" 
                                      placeholder="e.g. Kathmandu, Nepal" required><?php echo isset($address) ? htmlspecialchars($address) : ''; ?></textarea>
                        </div>

                        <div class="form-actions">
                            <button type="submit" class="btn btn-success">💾 Save Student</button>
                            <button type="reset" class="btn btn-outline">🔄 Clear Form</button>
                        </div>
                    </div>
                </form>
            </div>
        </main>
    </div>

    <!-- Client-side Validation -->
    <script>
        document.getElementById('addForm').addEventListener('submit', function(e) {
            var name = document.getElementById('name').value.trim();
            var email = document.getElementById('email').value.trim();
            var phone = document.getElementById('phone').value.trim();
            var course = document.getElementById('course').value.trim();
            var semester = document.getElementById('semester').value.trim();
            var address = document.getElementById('address').value.trim();

            // Check all fields are filled
            if (!name || !email || !phone || !course || !semester || !address) {
                e.preventDefault();
                alert('Please fill in all fields.');
                return;
            }

            // Validate phone is 10 digits
            if (!/^[0-9]{10}$/.test(phone)) {
                e.preventDefault();
                alert('Phone number must be exactly 10 digits.');
                return;
            }

            // Basic email check
            if (!email.includes('@') || !email.includes('.')) {
                e.preventDefault();
                alert('Please enter a valid email address.');
                return;
            }
        });
    </script>
</body>
</html>
<?php pg_close($conn); ?>
