<?php
session_start();

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: login.php");
    exit();
}

include 'db.php';

$success = "";
$error = "";

// Fetch students for dropdown
$students_result = pg_query($conn, "SELECT id, name, course FROM students ORDER BY name ASC");
$students_list = [];
if ($students_result) {
    while ($row = pg_fetch_assoc($students_result)) {
        $students_list[] = $row;
    }
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $student_id = intval($_POST['student_id']);
    $sport_name = trim($_POST['sport_name']);
    $sport_date = trim($_POST['sport_date']);
    $sport_time = trim($_POST['sport_time']);
    
    if (empty($student_id) || empty($sport_name) || empty($sport_date) || empty($sport_time)) {
        $error = "All fields are required.";
    } else {
        $sport_name = pg_escape_string($conn, $sport_name);
        $sport_date = pg_escape_string($conn, $sport_date);
        $sport_time = pg_escape_string($conn, $sport_time);

        $query = "INSERT INTO sports (student_id, sport_name, sport_date, sport_time) 
                  VALUES ($student_id, '$sport_name', '$sport_date', '$sport_time')";
        $result = @pg_query($conn, $query);

        if ($result) {
            $success = "Sport activity added successfully!";
            
            // Log action
            $admin_user = pg_escape_string($conn, $_SESSION['admin_username']);
            pg_query($conn, "INSERT INTO logs (admin_username, action) VALUES ('$admin_user', 'Added sport $sport_name for student ID: $student_id')");
        } else {
            $error = "Failed to add sport activity. Please try again. " . pg_last_error($conn);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Sport Activity - Student Management System</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="app-layout">
        <?php include 'sidebar.php'; ?>

        <main class="main-content">
            <div class="page-header">
                <div>
                    <h1>➕ Add Sport Activity</h1>
                    <p>Enter sports events for students</p>
                </div>
                <a href="view_sports.php" class="btn btn-outline">🏅 View All Sports</a>
            </div>

            <?php if (!empty($success)): ?>
                <div class="alert alert-success">✅ <?php echo $success; ?></div>
            <?php endif; ?>
            <?php if (!empty($error)): ?>
                <div class="alert alert-danger">⚠️ <?php echo $error; ?></div>
            <?php endif; ?>

            <div class="card">
                <form action="add_sport.php" method="POST">
                    <div class="form-grid">
                        <div class="form-group full-width">
                            <label for="student_id">Select Student</label>
                            <select id="student_id" name="student_id" required>
                                <option value="">-- Select a Student --</option>
                                <?php foreach ($students_list as $s): ?>
                                    <option value="<?php echo $s['id']; ?>">
                                        <?php echo htmlspecialchars($s['name']) . " (" . htmlspecialchars($s['course']) . ")"; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <?php if (empty($students_list)): ?>
                                <small style="color:var(--warning); display:block; margin-top:4px;">No students available. Please add a student first.</small>
                            <?php endif; ?>
                        </div>

                        <div class="form-group full-width">
                            <label for="sport_name">Sport Name</label>
                            <input type="text" id="sport_name" name="sport_name" 
                                   placeholder="e.g. Football, Basketball, 100m Sprint" required>
                        </div>

                        <div class="form-group">
                            <label for="sport_date">Date</label>
                            <input type="date" id="sport_date" name="sport_date" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="sport_time">Time</label>
                            <input type="time" id="sport_time" name="sport_time" required>
                        </div>

                        <div class="form-actions">
                            <button type="submit" class="btn btn-success">💾 Save Sport Activity</button>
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
