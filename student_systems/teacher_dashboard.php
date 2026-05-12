<?php
session_start();

if (!isset($_SESSION['teacher_logged_in']) || $_SESSION['teacher_logged_in'] !== true) {
    header("Location: login.php");
    exit();
}

include 'db.php';

$teacher_id = $_SESSION['teacher_id'];
$teacher_name = $_SESSION['teacher_name'];

// Get assigned subjects
$subjects_query = "SELECT s.subject_name, c.course_name 
                   FROM teacher_subjects ts 
                   JOIN subjects s ON ts.subject_id = s.id 
                   JOIN courses c ON s.course_id = c.id 
                   WHERE ts.teacher_id = $teacher_id";
$subjects_result = pg_query($conn, $subjects_query);
$subject_count = pg_num_rows($subjects_result);

// Get student count in teacher's courses
$student_count_query = "SELECT COUNT(DISTINCT s.id) as total
                       FROM students s
                       JOIN courses c ON s.course = c.course_name
                       JOIN subjects sub ON sub.course_id = c.id
                       JOIN teacher_subjects ts ON ts.subject_id = sub.id
                       WHERE ts.teacher_id = $teacher_id";
$student_res = pg_query($conn, $student_count_query);
$total_students = pg_fetch_assoc($student_res)['total'];

// Get Students List for this teacher
$students_list_query = "SELECT DISTINCT s.student_reg_id, s.name, s.course, s.semester
                       FROM students s
                       JOIN courses c ON s.course = c.course_name
                       JOIN subjects sub ON sub.course_id = c.id
                       JOIN teacher_subjects ts ON ts.subject_id = sub.id
                       WHERE ts.teacher_id = $teacher_id
                       ORDER BY s.name ASC";
$students_list_result = pg_query($conn, $students_list_query);

// Check if attendance already marked for today
$today = date('Y-m-d');
$att_check = pg_query($conn, "SELECT id FROM teacher_attendance WHERE teacher_id = $teacher_id AND attendance_date = '$today'");
$is_attended = pg_num_rows($att_check) > 0;

// Handle Self Attendance
$att_msg = "";
if (isset($_POST['mark_self_att'])) {
    if (!$is_attended) {
        $q = pg_query($conn, "INSERT INTO teacher_attendance (teacher_id, attendance_date) VALUES ($teacher_id, '$today')");
        if ($q) {
            $is_attended = true;
            $att_msg = "✅ Attendance marked for today!";
        }
    }
}

// Fetch teacher unique ID
$t_info = pg_fetch_assoc(pg_query($conn, "SELECT teacher_id FROM teachers WHERE id = $teacher_id"));
$teacher_unique_id = $t_info['teacher_id'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teacher Dashboard - Student Management System</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="app-layout">
        <?php include 'sidebar.php'; ?>

        <main class="main-content">
            <div class="page-header">
                <div>
                    <h1>👨‍🏫 Teacher Dashboard</h1>
                    <p>Welcome back, <strong><?php echo htmlspecialchars($teacher_name); ?></strong>! (ID: <code><?php echo $teacher_unique_id; ?></code>)</p>
                </div>
                <div style="display: flex; gap: 10px; align-items: center;">
                    <?php if ($is_attended): ?>
                        <span class="badge" style="background: var(--success); color: white; padding: 10px 15px;">✅ Today Marked</span>
                    <?php else: ?>
                        <form method="POST">
                            <button type="submit" name="mark_self_att" class="btn btn-primary">🕒 Mark My Attendance</button>
                        </form>
                    <?php endif; ?>
                    <a href="logout.php" class="btn btn-danger">🚪 Logout</a>
                </div>
            </div>

            <?php if ($att_msg): ?>
                <div class="alert alert-success"><?php echo $att_msg; ?></div>
            <?php endif; ?>

            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon">📖</div>
                    <div class="stat-value"><?php echo $subject_count; ?></div>
                    <div class="stat-label">Assigned Subjects</div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon">👨‍🎓</div>
                    <div class="stat-value"><?php echo $total_students; ?></div>
                    <div class="stat-label">My Students</div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon">🕒</div>
                    <div class="stat-value"><?php echo date('H:i'); ?></div>
                    <div class="stat-label">Current Time</div>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h2>📋 My Subjects & Courses</h2>
                </div>
                <div class="table-wrapper">
                    <table>
                        <thead>
                            <tr>
                                <th>Subject Name</th>
                                <th>Course</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($subject_count > 0): ?>
                                <?php while ($row = pg_fetch_assoc($subjects_result)): ?>
                                    <tr>
                                        <td><strong><?php echo htmlspecialchars($row['subject_name']); ?></strong></td>
                                        <td><span class="badge badge-primary"><?php echo htmlspecialchars($row['course_name']); ?></span></td>
                                        <td>
                                            <a href="mark_attendance.php" class="btn btn-outline btn-sm">📅 Attendance</a>
                                            <a href="add_result.php" class="btn btn-outline btn-sm">📈 Results</a>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="3" style="text-align:center; padding: 20px;">No subjects assigned to you yet.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
                </div>
            </div>

            <div class="card" style="margin-top: 24px;">
                <div class="card-header">
                    <h2>👥 My Students</h2>
                    <p style="font-size: 13px; color: var(--text-secondary);">Students enrolled in your assigned courses</p>
                </div>
                <div class="table-wrapper">
                    <table>
                        <thead>
                            <tr>
                                <th>Reg ID</th>
                                <th>Student Name</th>
                                <th>Course</th>
                                <th>Semester</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (pg_num_rows($students_list_result) > 0): ?>
                                <?php while ($row = pg_fetch_assoc($students_list_result)): ?>
                                    <tr>
                                        <td><code><?php echo htmlspecialchars($row['student_reg_id']); ?></code></td>
                                        <td><strong><?php echo htmlspecialchars($row['name']); ?></strong></td>
                                        <td><span class="badge"><?php echo htmlspecialchars($row['course']); ?></span></td>
                                        <td><?php echo htmlspecialchars($row['semester']); ?></td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="4" style="text-align:center; padding: 20px;">No students found in your courses.</td>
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
