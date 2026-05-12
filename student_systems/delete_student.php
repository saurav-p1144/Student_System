<?php
// ============================================
// delete_student.php - Delete Student Record
// ============================================
// Shows confirmation page before deleting a student.

session_start();

// Check if admin is logged in
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: login.php");
    exit();
}

include 'db.php';

// Get the student ID from URL
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// If no valid ID, redirect
if ($id <= 0) {
    header("Location: view_students.php");
    exit();
}

// Fetch student data for confirmation display
$query = "SELECT * FROM students WHERE id = $id";
$result = pg_query($conn, $query);

// If student not found, redirect
if (!$result || pg_num_rows($result) == 0) {
    header("Location: view_students.php");
    exit();
}

$student = pg_fetch_assoc($result);

// Handle confirmed deletion (POST request)
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $delete_query = "DELETE FROM students WHERE id = $id";
    $delete_result = pg_query($conn, $delete_query);

    if ($delete_result) {
        // Redirect with success message
        header("Location: view_students.php?deleted=1");
        exit();
    } else {
        $error = "Failed to delete student. Please try again.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Delete Student - Student Management System</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="app-layout">
        <!-- Sidebar -->
<?php include 'sidebar.php'; ?>

        <!-- Main Content -->
        <main class="main-content">
            <!-- Confirmation Card -->
            <div class="card delete-card">
                <div class="delete-icon">⚠️</div>
                <h2>Confirm Deletion</h2>
                <p>Are you sure you want to delete the following student? This action cannot be undone.</p>

                <!-- Student Details -->
                <div style="text-align:left; background:var(--bg-input); padding:20px; border-radius:var(--radius-sm); margin-bottom:24px; border:1px solid var(--border-color);">
                    <p><strong>Name:</strong> <?php echo htmlspecialchars($student['name']); ?></p>
                    <p><strong>Email:</strong> <?php echo htmlspecialchars($student['email']); ?></p>
                    <p><strong>Phone:</strong> <?php echo htmlspecialchars($student['phone']); ?></p>
                    <p><strong>Course:</strong> <?php echo htmlspecialchars($student['course']); ?></p>
                    <p><strong>Address:</strong> <?php echo htmlspecialchars($student['address']); ?></p>
                </div>

                <?php if (isset($error)): ?>
                    <div class="alert alert-danger">⚠️ <?php echo $error; ?></div>
                <?php endif; ?>

                <!-- Delete Form (POST for security) -->
                <div class="btn-group">
                    <form action="delete_student.php?id=<?php echo $id; ?>" method="POST" style="display:inline;">
                        <button type="submit" class="btn btn-danger">🗑️ Yes, Delete</button>
                    </form>
                    <a href="view_students.php" class="btn btn-outline">← Cancel</a>
                </div>
            </div>
        </main>
    </div>
</body>
</html>
<?php pg_close($conn); ?>
