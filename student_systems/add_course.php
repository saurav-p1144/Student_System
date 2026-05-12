<?php
session_start();

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: login.php");
    exit();
}

include 'db.php';

$success = "";
$error = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $course_name = trim($_POST['course_name']);
    $description = trim($_POST['description']);

    if (empty($course_name)) {
        $error = "Course Name is required.";
    } else {
        $course_name = pg_escape_string($conn, $course_name);
        $description = pg_escape_string($conn, $description);

        $query = "INSERT INTO courses (course_name, description) VALUES ('$course_name', '$description')";
        $result = @pg_query($conn, $query);

        if ($result) {
            $success = "Course added successfully!";
            
            // Log action
            $admin_user = pg_escape_string($conn, $_SESSION['admin_username']);
            pg_query($conn, "INSERT INTO logs (admin_username, action) VALUES ('$admin_user', 'Added course: $course_name')");

            $course_name = $description = "";
        } else {
            $error = "Failed to add course. It might already exist.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Course - Student Management System</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="app-layout">
        <?php include 'sidebar.php'; ?>

        <main class="main-content">
            <div class="page-header">
                <div>
                    <h1>➕ Add New Course</h1>
                    <p>Create a new course offering</p>
                </div>
                <a href="view_courses.php" class="btn btn-outline">📚 View All Courses</a>
            </div>

            <?php if (!empty($success)): ?>
                <div class="alert alert-success">✅ <?php echo $success; ?></div>
            <?php endif; ?>
            <?php if (!empty($error)): ?>
                <div class="alert alert-danger">⚠️ <?php echo $error; ?></div>
            <?php endif; ?>

            <div class="card">
                <form action="add_course.php" method="POST" id="addCourseForm">
                    <div class="form-grid">
                        <div class="form-group full-width">
                            <label for="course_name">Course Name</label>
                            <input type="text" id="course_name" name="course_name" 
                                   placeholder="e.g. Bachelor of Computer Applications (BCA)"
                                   value="<?php echo isset($course_name) ? htmlspecialchars($course_name) : ''; ?>" required>
                        </div>

                        <div class="form-group full-width">
                            <label for="description">Description</label>
                            <textarea id="description" name="description" 
                                      placeholder="Brief details about the course..."><?php echo isset($description) ? htmlspecialchars($description) : ''; ?></textarea>
                        </div>

                        <div class="form-actions">
                            <button type="submit" class="btn btn-success">💾 Save Course</button>
                            <button type="reset" class="btn btn-outline">🔄 Clear Form</button>
                        </div>
                    </div>
                </form>
            </div>
        </main>
    </div>
</body>
</html>
<?php pg_close($conn); ?>
