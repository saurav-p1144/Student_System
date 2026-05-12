<?php
session_start();

if (!isset($_SESSION['teacher_logged_in']) || $_SESSION['teacher_logged_in'] !== true) {
    header("Location: login.php");
    exit();
}

include 'db.php';

$teacher_id = $_SESSION['teacher_id'];

// Get assigned subjects with course details
$subjects_query = "SELECT s.id as subject_id, s.subject_name, c.id as course_id, c.course_name 
                   FROM teacher_subjects ts 
                   JOIN subjects s ON ts.subject_id = s.id 
                   JOIN courses c ON s.course_id = c.id 
                   WHERE ts.teacher_id = $teacher_id";
$subjects_result = pg_query($conn, $subjects_query);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Subjects - Teacher Portal</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="app-layout">
        <?php include 'sidebar.php'; ?>

        <main class="main-content">
            <div class="page-header">
                <div>
                    <h1>📚 My Assigned Subjects</h1>
                    <p>View your curriculum and enrolled students</p>
                </div>
            </div>

            <?php if (pg_num_rows($subjects_result) > 0): ?>
                <?php while ($subject = pg_fetch_assoc($subjects_result)): ?>
                    <div class="card" style="margin-bottom: 24px;">
                        <div class="card-header">
                            <div>
                                <h2 style="margin-bottom:4px;"><?php echo htmlspecialchars($subject['subject_name']); ?></h2>
                                <span class="badge badge-primary"><?php echo htmlspecialchars($subject['course_name']); ?></span>
                            </div>
                            <div class="actions">
                                <a href="mark_attendance.php" class="btn btn-outline btn-sm">📅 Attendance</a>
                                <a href="add_result.php" class="btn btn-outline btn-sm">📈 Add Marks</a>
                            </div>
                        </div>

                        <div class="table-wrapper">
                            <table>
                                <thead>
                                    <tr>
                                        <th>Reg ID</th>
                                        <th>Student Name</th>
                                        <th>Email</th>
                                        <th>Contact</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php 
                                    $course_name = pg_escape_string($conn, $subject['course_name']);
                                    $students_query = "SELECT * FROM students WHERE course = '$course_name' ORDER BY name ASC";
                                    $students_res = pg_query($conn, $students_query);
                                    
                                    if (pg_num_rows($students_res) > 0): 
                                        while ($stu = pg_fetch_assoc($students_res)): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($stu['student_reg_id']); ?></td>
                                                <td><strong><?php echo htmlspecialchars($stu['name']); ?></strong></td>
                                                <td><?php echo htmlspecialchars($stu['email']); ?></td>
                                                <td><?php echo htmlspecialchars($stu['phone']); ?></td>
                                            </tr>
                                        <?php endwhile;
                                    else: ?>
                                        <tr>
                                            <td colspan="4" style="text-align:center; color:#999;">No students enrolled in this course yet.</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="empty-state">
                    <div class="empty-icon" style="font-size:3em;">📚</div>
                    <h3>No Subjects Assigned</h3>
                    <p>You haven't been assigned any subjects yet. Please contact the administrator.</p>
                </div>
            <?php endif; ?>
        </main>
    </div>
</body>
</html>
<?php pg_close($conn); ?>
