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

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($id <= 0) {
    header("Location: manage_routine.php");
    exit();
}

// Fetch current routine data
$current_res = pg_query($conn, "SELECT * FROM routines WHERE id = $id");
if (!$current_res || pg_num_rows($current_res) == 0) {
    header("Location: manage_routine.php");
    exit();
}
$routine = pg_fetch_assoc($current_res);

// If teacher logged in, ensure they are editing their own routine
if (isset($_SESSION['teacher_logged_in'])) {
    if ($routine['teacher_id'] != $_SESSION['teacher_id']) {
        header("Location: manage_routine.php");
        exit();
    }
}

// Fetch data for dropdowns
if (isset($_SESSION['teacher_logged_in'])) {
    $t_id = $_SESSION['teacher_id'];
    $teachers_res = pg_query($conn, "SELECT id, name FROM teachers WHERE id = $t_id");
    $subjects_res = pg_query($conn, "SELECT s.id, s.subject_name, c.course_name FROM teacher_subjects ts JOIN subjects s ON ts.subject_id = s.id JOIN courses c ON s.course_id = c.id WHERE ts.teacher_id = $t_id ORDER BY s.subject_name ASC");
    $courses_res = pg_query($conn, "SELECT DISTINCT c.id, c.course_name FROM teacher_subjects ts JOIN subjects s ON ts.subject_id = s.id JOIN courses c ON s.course_id = c.id WHERE ts.teacher_id = $t_id ORDER BY c.course_name ASC");
} else {
    $teachers_res = pg_query($conn, "SELECT id, name FROM teachers ORDER BY name ASC");
    $courses_res = pg_query($conn, "SELECT id, course_name FROM courses ORDER BY course_name ASC");
    $subjects_res = pg_query($conn, "SELECT s.id, s.subject_name, c.course_name FROM subjects s JOIN courses c ON s.course_id = c.id ORDER BY c.course_name ASC, s.subject_name ASC");
}

$days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $subject_id = intval($_POST['subject_id']);
    $teacher_id = intval($_POST['teacher_id']);
    $course_id = intval($_POST['course_id']);
    $day = pg_escape_string($conn, $_POST['day_of_week']);
    $start_time = $_POST['start_time'];
    $end_time = $_POST['end_time'];
    $room = pg_escape_string($conn, $_POST['room_number']);

    if ($start_time >= $end_time) {
        $error = "Start time must be before end time.";
    } else {
        // Conflict checks (Excluding current ID)
        $teacher_conflict = pg_query($conn, "SELECT * FROM routines WHERE teacher_id = $teacher_id AND day_of_week = '$day' AND (start_time < '$end_time' AND end_time > '$start_time') AND id != $id");
        $room_conflict = pg_query($conn, "SELECT * FROM routines WHERE (course_id = $course_id OR (room_number = '$room' AND room_number != '')) AND day_of_week = '$day' AND (start_time < '$end_time' AND end_time > '$start_time') AND id != $id");

        if (pg_num_rows($teacher_conflict) > 0) {
            $error = "Conflict: Teacher already scheduled elsewhere.";
        } elseif (pg_num_rows($room_conflict) > 0) {
            $error = "Conflict: Room or Course already scheduled elsewhere.";
        } else {
            $query = "UPDATE routines SET subject_id=$subject_id, teacher_id=$teacher_id, course_id=$course_id, day_of_week='$day', start_time='$start_time', end_time='$end_time', room_number='$room' WHERE id=$id";
            if (pg_query($conn, $query)) {
                $success = "Routine updated successfully!";
                // Update local array for form pre-fill
                $routine = array_merge($routine, $_POST);
            } else {
                $error = "Failed to update routine.";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Routine - Student Management System</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="app-layout">
        <?php include 'sidebar.php'; ?>

        <main class="main-content">
            <div class="page-header">
                <div>
                    <h1>✏️ Edit Schedule</h1>
                    <p>Modify existing routine entry</p>
                </div>
                <a href="manage_routine.php" class="btn btn-outline">← Back to Manage</a>
            </div>

            <?php if ($success): ?><div class="alert alert-success">✅ <?php echo $success; ?></div><?php endif; ?>
            <?php if ($error): ?><div class="alert alert-danger">⚠️ <?php echo $error; ?></div><?php endif; ?>

            <div class="card">
                <form action="edit_routine.php?id=<?php echo $id; ?>" method="POST">
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="course_id">Course</label>
                            <select id="course_id" name="course_id" required>
                                <?php while ($c = pg_fetch_assoc($courses_res)): ?>
                                    <option value="<?php echo $c['id']; ?>" <?php echo $routine['course_id'] == $c['id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($c['course_name']); ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="subject_id">Subject</label>
                            <select id="subject_id" name="subject_id" required>
                                <?php while ($s = pg_fetch_assoc($subjects_res)): ?>
                                    <option value="<?php echo $s['id']; ?>" <?php echo $routine['subject_id'] == $s['id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($s['subject_name']); ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="teacher_id">Teacher</label>
                            <select id="teacher_id" name="teacher_id" required>
                                <?php while ($t = pg_fetch_assoc($teachers_res)): ?>
                                    <option value="<?php echo $t['id']; ?>" <?php echo $routine['teacher_id'] == $t['id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($t['name']); ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="day_of_week">Day</label>
                            <select id="day_of_week" name="day_of_week" required>
                                <?php foreach ($days as $day): ?>
                                    <option value="<?php echo $day; ?>" <?php echo $routine['day_of_week'] == $day ? 'selected' : ''; ?>><?php echo $day; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="start_time">Start Time</label>
                            <input type="time" id="start_time" name="start_time" value="<?php echo $routine['start_time']; ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="end_time">End Time</label>
                            <input type="time" id="end_time" name="end_time" value="<?php echo $routine['end_time']; ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="room_number">Room Number</label>
                            <input type="text" id="room_number" name="room_number" value="<?php echo htmlspecialchars($routine['room_number']); ?>">
                        </div>
                        <div class="form-actions full-width">
                            <button type="submit" class="btn btn-primary">💾 Update Schedule</button>
                        </div>
                    </div>
                </form>
            </div>
        </main>
    </div>
</body>
</html>
<?php pg_close($conn); ?>
