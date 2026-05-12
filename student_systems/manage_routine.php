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

// Fetch data for dropdowns
// Fetch data for dropdowns
if (isset($_SESSION['teacher_logged_in'])) {
    $t_id = $_SESSION['teacher_id'];
    $teachers_res = pg_query($conn, "SELECT id, name FROM teachers WHERE id = $t_id");
    // Only show subjects assigned to this teacher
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
        // 1. Check for Teacher Conflict (Same teacher, same day, overlapping time)
        $teacher_conflict_query = "SELECT * FROM routines 
                                   WHERE teacher_id = $teacher_id 
                                   AND day_of_week = '$day' 
                                   AND (start_time < '$end_time' AND end_time > '$start_time')";
        $teacher_conflict_res = pg_query($conn, $teacher_conflict_query);

        // 2. Check for Course/Classroom Conflict (Same course or same room, same day, overlapping time)
        $room_conflict_query = "SELECT * FROM routines 
                                WHERE (course_id = $course_id OR (room_number = '$room' AND room_number != ''))
                                AND day_of_week = '$day' 
                                AND (start_time < '$end_time' AND end_time > '$start_time')";
        $room_conflict_res = pg_query($conn, $room_conflict_query);

        if (pg_num_rows($teacher_conflict_res) > 0) {
            $error = "Conflict: This teacher is already assigned to another class during this time.";
        } elseif (pg_num_rows($room_conflict_res) > 0) {
            $error = "Conflict: This course or room is already occupied during this time.";
        } else {
            $query = "INSERT INTO routines (subject_id, teacher_id, course_id, day_of_week, start_time, end_time, room_number) 
                      VALUES ($subject_id, $teacher_id, $course_id, '$day', '$start_time', '$end_time', '$room')";
            $result = pg_query($conn, $query);

            if ($result) {
                $success = "Routine entry added successfully!";
            } else {
                $error = "Failed to add routine. " . pg_last_error($conn);
            }
        }
    }
}

// Fetch routines for the list
if (isset($_SESSION['teacher_logged_in'])) {
    $t_id = $_SESSION['teacher_id'];
    $routines_query = "SELECT r.*, s.subject_name, t.name as teacher_name, c.course_name 
                       FROM routines r
                       JOIN subjects s ON r.subject_id = s.id
                       JOIN teachers t ON r.teacher_id = t.id
                       JOIN courses c ON r.course_id = c.id
                       WHERE r.teacher_id = $t_id
                       ORDER BY CASE day_of_week 
                            WHEN 'Monday' THEN 1 WHEN 'Tuesday' THEN 2 WHEN 'Wednesday' THEN 3 
                            WHEN 'Thursday' THEN 4 WHEN 'Friday' THEN 5 WHEN 'Saturday' THEN 6 
                            WHEN 'Sunday' THEN 7 END, start_time ASC";
} else {
    $routines_query = "SELECT r.*, s.subject_name, t.name as teacher_name, c.course_name 
                       FROM routines r
                       JOIN subjects s ON r.subject_id = s.id
                       JOIN teachers t ON r.teacher_id = t.id
                       JOIN courses c ON r.course_id = c.id
                       ORDER BY CASE day_of_week 
                            WHEN 'Monday' THEN 1 WHEN 'Tuesday' THEN 2 WHEN 'Wednesday' THEN 3 
                            WHEN 'Thursday' THEN 4 WHEN 'Friday' THEN 5 WHEN 'Saturday' THEN 6 
                            WHEN 'Sunday' THEN 7 END, start_time ASC";
}
$routines_result = pg_query($conn, $routines_query);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Routine - Student Management System</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="app-layout">
        <?php include 'sidebar.php'; ?>

        <main class="main-content">
            <div class="page-header">
                <div>
                    <h1>🗓️ Manage Class Routine</h1>
                    <p>Schedule classes and resolve scheduling conflicts</p>
                </div>
                <a href="view_routine.php" class="btn btn-outline">📅 View Full Routine</a>
            </div>

            <?php if (!empty($success)): ?>
                <div class="alert alert-success">✅ <?php echo $success; ?></div>
            <?php endif; ?>
            <?php if (!empty($error)): ?>
                <div class="alert alert-danger">⚠️ <?php echo $error; ?></div>
            <?php endif; ?>

            <div class="card" style="margin-bottom: 30px;">
                <div class="card-header"><h2>➕ Add New Schedule</h2></div>
                <form action="manage_routine.php" method="POST">
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="course_id">Course</label>
                            <select id="course_id" name="course_id" required>
                                <option value="">-- Select Course --</option>
                                <?php pg_result_seek($courses_res, 0); ?>
                                <?php while ($c = pg_fetch_assoc($courses_res)): ?>
                                    <option value="<?php echo $c['id']; ?>"><?php echo htmlspecialchars($c['course_name']); ?></option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="subject_id">Subject</label>
                            <select id="subject_id" name="subject_id" required>
                                <option value="">-- Select Subject --</option>
                                <?php pg_result_seek($subjects_res, 0); ?>
                                <?php while ($s = pg_fetch_assoc($subjects_res)): ?>
                                    <option value="<?php echo $s['id']; ?>">
                                        <?php echo htmlspecialchars($s['subject_name']) . " (" . htmlspecialchars($s['course_name']) . ")"; ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="teacher_id">Teacher</label>
                            <select id="teacher_id" name="teacher_id" required>
                                <option value="">-- Select Teacher --</option>
                                <?php pg_result_seek($teachers_res, 0); ?>
                                <?php while ($t = pg_fetch_assoc($teachers_res)): ?>
                                    <option value="<?php echo $t['id']; ?>"><?php echo htmlspecialchars($t['name']); ?></option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="day_of_week">Day</label>
                            <select id="day_of_week" name="day_of_week" required>
                                <?php foreach ($days as $day): ?>
                                    <option value="<?php echo $day; ?>"><?php echo $day; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="start_time">Start Time</label>
                            <input type="time" id="start_time" name="start_time" required>
                        </div>
                        <div class="form-group">
                            <label for="end_time">End Time</label>
                            <input type="time" id="end_time" name="end_time" required>
                        </div>
                        <div class="form-group">
                            <label for="room_number">Room Number</label>
                            <input type="text" id="room_number" name="room_number" placeholder="e.g. Room 101">
                        </div>
                        
                        <div class="form-actions full-width">
                            <button type="submit" class="btn btn-success">💾 Save Schedule</button>
                        </div>
                    </div>
                </form>
            </div>

            <div class="card">
                <div class="card-header"><h2>📋 Current Class Schedule</h2></div>
                <div class="table-wrapper">
                    <table>
                        <thead>
                            <tr>
                                <th>Day</th>
                                <th>Time</th>
                                <th>Subject & Course</th>
                                <th>Teacher</th>
                                <th>Room</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (pg_num_rows($routines_result) > 0): ?>
                                <?php while ($row = pg_fetch_assoc($routines_result)): ?>
                                    <tr>
                                        <td><strong><?php echo $row['day_of_week']; ?></strong></td>
                                        <td><?php echo date('h:i A', strtotime($row['start_time'])) . ' - ' . date('h:i A', strtotime($row['end_time'])); ?></td>
                                        <td>
                                            <strong><?php echo htmlspecialchars($row['subject_name']); ?></strong><br>
                                            <small class="badge"><?php echo htmlspecialchars($row['course_name']); ?></small>
                                        </td>
                                        <td>👨‍🏫 <?php echo htmlspecialchars($row['teacher_name']); ?></td>
                                        <td><?php echo htmlspecialchars($row['room_number']); ?></td>
                                        <td>
                                            <a href="edit_routine.php?id=<?php echo $row['id']; ?>" class="btn btn-warning btn-sm">✏️</a>
                                            <a href="delete_routine.php?id=<?php echo $row['id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Delete this schedule?')">🗑️</a>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="6" style="text-align:center; padding: 20px;">No routine scheduled yet.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>
</body>
</html>
<?php pg_close($conn); ?>
