<?php
session_start();

// Check if admin or teacher is logged in
if (!isset($_SESSION['admin_logged_in']) && !isset($_SESSION['teacher_logged_in'])) {
    header("Location: login.php");
    exit();
}

include 'db.php';

$success = "";
$error = "";

// Fetch courses for dropdown
if (isset($_SESSION['teacher_logged_in'])) {
    $t_id = $_SESSION['teacher_id'];
    // Only show courses this teacher is already involved in (or all if admin)
    // For teachers, we'll allow them to pick from ALL courses to add a new subject to
    $courses_result = pg_query($conn, "SELECT id, course_name FROM courses ORDER BY course_name ASC");
} else {
    $courses_result = pg_query($conn, "SELECT id, course_name FROM courses ORDER BY course_name ASC");
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $subject_name = pg_escape_string($conn, trim($_POST['subject_name']));
    $course_id = intval($_POST['course_id']);

    if (empty($subject_name) || empty($course_id)) {
        $error = "Subject name and course are required.";
    } else {
        pg_query($conn, "BEGIN");
        $query = "INSERT INTO subjects (subject_name, course_id) VALUES ('$subject_name', $course_id) RETURNING id";
        $result = @pg_query($conn, $query);

        if ($result) {
            $new_subject = pg_fetch_assoc($result);
            $new_id = $new_subject['id'];

            // If a teacher is adding it, auto-assign it to them
            if (isset($_SESSION['teacher_logged_in'])) {
                $t_id = $_SESSION['teacher_id'];
                pg_query($conn, "INSERT INTO teacher_subjects (teacher_id, subject_id) VALUES ($t_id, $new_id)");
            }
            
            pg_query($conn, "COMMIT");
            $success = "Subject added successfully!";
        } else {
            pg_query($conn, "ROLLBACK");
            $error = "Failed to add subject.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Subject - Student Management System</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="app-layout">
        <?php include 'sidebar.php'; ?>

        <main class="main-content">
            <div class="page-header">
                <div>
                    <h1>➕ Add New Subject</h1>
                    <p>Create subjects and link them to courses</p>
                </div>
                <a href="view_subjects.php" class="btn btn-outline">📖 View All Subjects</a>
            </div>

            <?php if (!empty($success)): ?>
                <div class="alert alert-success">✅ <?php echo $success; ?></div>
            <?php endif; ?>
            <?php if (!empty($error)): ?>
                <div class="alert alert-danger">⚠️ <?php echo $error; ?></div>
            <?php endif; ?>

            <div class="card">
                <form action="add_subject.php" method="POST">
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="subject_name">Subject Name *</label>
                            <input type="text" id="subject_name" name="subject_name" placeholder="e.g. Data Structures" required>
                        </div>
                        <div class="form-group">
                            <label for="course_id">Course *</label>
                            <select id="course_id" name="course_id" required>
                                <option value="">-- Select Course --</option>
                                <?php while ($c = pg_fetch_assoc($courses_result)): ?>
                                    <option value="<?php echo $c['id']; ?>"><?php echo htmlspecialchars($c['course_name']); ?></option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        
                        <div class="form-actions full-width">
                            <button type="submit" class="btn btn-success">💾 Save Subject</button>
                        </div>
                    </div>
                </form>
            </div>
        </main>
    </div>
</body>
</html>
<?php pg_close($conn); ?>
