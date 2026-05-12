<?php
// ============================================
// dashboard.php - Admin Dashboard
// ============================================
// Shows system overview with stats and quick links.
// Only accessible to logged-in admins.

session_start();

// Check if admin is logged in, redirect to login if not
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: login.php");
    exit();
}

// Include database connection
include 'db.php';

// Get total number of students
$total_result = pg_query($conn, "SELECT COUNT(*) as total FROM students");
$total_row = pg_fetch_assoc($total_result);
$total_students = $total_row['total'];

// Get count of total courses from courses table
$course_result = pg_query($conn, "SELECT COUNT(*) as total FROM courses");
$course_row = pg_fetch_assoc($course_result);
$total_courses = $course_row['total'];

// Get count of total teachers
$teacher_count_query = pg_query($conn, "SELECT COUNT(*) as total FROM teachers");
$teacher_count_row = pg_fetch_assoc($teacher_count_query);
$total_teachers = $teacher_count_row ? $teacher_count_row['total'] : 0;

// Get count of total results
$result_count_query = pg_query($conn, "SELECT COUNT(*) as total FROM results");
$result_count_row = pg_fetch_assoc($result_count_query);
$total_results = $result_count_row ? $result_count_row['total'] : 0;

// Get count of total sports
$sport_count_query = pg_query($conn, "SELECT COUNT(*) as total FROM sports");
$sport_count_row = $sport_count_query ? pg_fetch_assoc($sport_count_query) : ['total' => 0];
$total_sports = $sport_count_row['total'];

// Get 5 most recently added students
$recent_result = pg_query($conn, "SELECT * FROM students ORDER BY id DESC LIMIT 5");

// Get 5 recent results
$recent_marks_query = pg_query($conn, "SELECT r.*, s.name as student_name FROM results r JOIN students s ON r.student_id = s.id ORDER BY r.id DESC LIMIT 5");

// Get 5 recent sports
$recent_sports_query = pg_query($conn, "SELECT sp.*, s.name as student_name FROM sports sp JOIN students s ON sp.student_id = s.id ORDER BY sp.id DESC LIMIT 5");

// Get 5 recent teachers
$recent_teachers_query = pg_query($conn, "SELECT * FROM teachers ORDER BY id DESC LIMIT 5");

// Get today's attendance stats
$today = date('Y-m-d');
$today_attendance_query = pg_query($conn, "SELECT 
    COUNT(*) as total_marked,
    COUNT(CASE WHEN status = 'Present' THEN 1 END) as present_count,
    COUNT(CASE WHEN status = 'Absent' THEN 1 END) as absent_count
    FROM attendance WHERE attendance_date = '$today'");
$today_stats = pg_fetch_assoc($today_attendance_query);
$total_marked = $today_stats['total_marked'];
$present_count = $today_stats['present_count'];
$absent_count = $today_stats['absent_count'];
$unmarked_count = $total_students - $total_marked;
$attendance_percentage = ($total_marked > 0) ? round(($present_count / $total_marked) * 100, 1) : 0;

// Get 3 most recent notices
$recent_notices_query = pg_query($conn, "SELECT * FROM notices ORDER BY id DESC LIMIT 3");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Student Management System</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="app-layout">
        <!-- Sidebar Navigation -->
<?php include 'sidebar.php'; ?>

        <!-- Main Content Area -->
        <main class="main-content">
            <!-- Page Header -->
            <div class="page-header">
                <div style="display: flex; justify-content: space-between; align-items: center; width: 100%;">
                    <div>
                        <h1>📊 Dashboard</h1>
                        <p>Welcome back, <strong><?php echo htmlspecialchars($_SESSION['admin_username']); ?></strong>!</p>
                    </div>
                    <a href="logout.php" class="btn btn-danger" style="display: flex; align-items: center; gap: 8px;">
                        <span>🚪</span> Logout
                    </a>
                </div>
            </div>

            <!-- Statistics Cards -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon">👨‍🎓</div>
                    <div class="stat-value"><?php echo $total_students; ?></div>
                    <div class="stat-label">Total Students</div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon">📚</div>
                    <div class="stat-value"><?php echo $total_courses; ?></div>
                    <div class="stat-label">Courses</div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon">📈</div>
                    <div class="stat-value"><?php echo $total_results; ?></div>
                    <div class="stat-label">Results</div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon">🏅</div>
                    <div class="stat-value"><?php echo $total_sports; ?></div>
                    <div class="stat-label">Sports Events</div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon">👨‍🏫</div>
                    <div class="stat-value"><?php echo $total_teachers; ?></div>
                    <div class="stat-label">Total Teachers</div>
                </div>
                <div class="stat-card" style="position: relative;">
                    <div class="stat-icon">📅</div>
                    <div class="stat-value"><?php echo $attendance_percentage; ?>%</div>
                    <div class="stat-label">Today's Attendance</div>
                    <div style="font-size: 12px; margin-top: 8px; color: var(--text-muted);">
                        <span style="color: var(--success);">✔ <?php echo $present_count; ?> Present</span> | 
                        <span style="color: var(--danger);">✖ <?php echo $absent_count; ?> Absent</span>
                    </div>
                    <?php if ($unmarked_count > 0): ?>
                        <div style="font-size: 11px; margin-top: 4px; color: var(--warning);">
                            ⚠️ <?php echo $unmarked_count; ?> students not marked
                        </div>
                        <a href="mark_attendance.php" class="btn btn-sm btn-primary" style="margin-top: 10px; width: 100%; font-size: 11px; padding: 4px;">Mark Now</a>
                    <?php else: ?>
                        <div style="font-size: 11px; margin-top: 4px; color: var(--success);">
                            ✅ All students marked
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Recent Students Table -->
            <!-- Quick Actions Grid -->
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 24px; margin-bottom: 24px;">
                <!-- Password Management -->
                <div class="card" style="border-left: 4px solid var(--accent);">
                    <div class="card-header">
                        <h2>🔑 Student Login Management</h2>
                    </div>
                    <div style="padding: 15px;">
                        <form action="dashboard.php" method="POST" style="display: flex; flex-direction: column; gap: 12px;">
                            <div class="form-group" style="margin-bottom:0;">
                                <label style="font-size: 12px;">Student Email or ID</label>
                                <input type="text" name="student_id_ref" placeholder="e.g. STU0001" class="form-control" style="padding: 10px;" required>
                            </div>
                            <button type="submit" name="reset_student_pwd" class="btn btn-accent btn-full">Reset Password to 'student123'</button>
                        </form>
                        <?php
                        if (isset($_POST['reset_student_pwd'])) {
                            $ref = pg_escape_string($conn, $_POST['student_id_ref']);
                            $new_pwd = password_hash('student123', PASSWORD_DEFAULT);
                            $reset_query = "UPDATE students SET password = '$new_pwd' WHERE student_reg_id = '$ref' OR email = '$ref'";
                            $reset_res = pg_query($conn, $reset_query);
                            if ($reset_res && pg_affected_rows($reset_res) > 0) {
                                echo "<div style='color:var(--success); font-weight:bold; margin-top:10px;'>✅ Password Reset!</div>";
                            } else {
                                echo "<div style='color:var(--danger); font-weight:bold; margin-top:10px;'>❌ Not Found</div>";
                            }
                        }
                        ?>
                    </div>
                </div>

                <!-- Quick Register Student -->
                <div class="card" style="border-left: 4px solid var(--success);">
                    <div class="card-header">
                        <h2>➕ Quick Register Student</h2>
                    </div>
                    <div style="padding: 15px;">
                        <form action="dashboard.php" method="POST" style="display: flex; flex-direction: column; gap: 12px;">
                            <input type="text" name="quick_name" placeholder="Full Name" class="form-control" style="padding: 10px;" required>
                            <input type="email" name="quick_email" placeholder="Email Address" class="form-control" style="padding: 10px;" required>
                            <select name="quick_course" class="form-control" style="padding: 10px;" required>
                                <option value="">Select Course</option>
                                <?php
                                $c_res = pg_query($conn, "SELECT course_name FROM courses ORDER BY course_name ASC");
                                while($c = pg_fetch_assoc($c_res)) echo "<option value='{$c['course_name']}'>{$c['course_name']}</option>";
                                ?>
                            </select>
                            <button type="submit" name="quick_add_student" class="btn btn-success btn-full">Create Student ID</button>
                        </form>
                        <?php
                        if (isset($_POST['quick_add_student'])) {
                            $name = pg_escape_string($conn, $_POST['quick_name']);
                            $email = pg_escape_string($conn, $_POST['quick_email']);
                            $course = pg_escape_string($conn, $_POST['quick_course']);
                            $pwd = password_hash('student123', PASSWORD_DEFAULT);
                            
                            $insert_q = "INSERT INTO students (name, email, course, password, semester, phone, address) 
                                        VALUES ('$name', '$email', '$course', '$pwd', '1st Semester', '0000000000', 'N/A') 
                                        RETURNING student_reg_id";
                            $res = pg_query($conn, $insert_q);
                            if ($res) {
                                $reg_id = pg_fetch_assoc($res)['student_reg_id'];
                                echo "<div style='color:var(--success); font-weight:bold; margin-top:10px;'>✅ ID Created: $reg_id</div>";
                            } else {
                                echo "<div style='color:var(--danger); font-weight:bold; margin-top:10px;'>❌ Failed to create ID</div>";
                            }
                        }
                        ?>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h2>📋 Recent Students</h2>
                    <a href="view_students.php" class="btn btn-outline btn-sm">View All →</a>
                </div>

                <?php if (pg_num_rows($recent_result) > 0): ?>
                    <div class="table-wrapper">
                        <table>
                            <thead>
                                <tr>
                                    <th>Student ID</th>
                                    <th>Name</th>
                                    <th>Login Email</th>
                                    <th>Course</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($row = pg_fetch_assoc($recent_result)): ?>
                                    <tr>
                                        <td><code><?php echo htmlspecialchars($row['student_reg_id']); ?></code></td>
                                        <td><strong><?php echo htmlspecialchars($row['name']); ?></strong></td>
                                        <td><?php echo htmlspecialchars($row['email']); ?></td>
                                        <td><span class="badge badge-primary"><?php echo htmlspecialchars($row['course']); ?></span></td>
                                        <td class="actions">
                                            <a href="edit_student.php?id=<?php echo $row['id']; ?>" class="btn btn-warning btn-sm">✏️ Edit</a>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="empty-state">
                        <div class="empty-icon">📭</div>
                        <h3>No Students Yet</h3>
                        <p>Start by adding your first student record.</p>
                        <a href="add_student.php" class="btn btn-primary" style="margin-top:16px;">➕ Add Student</a>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Dashboard Grid for Results and Sports -->
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 24px; margin-top: 24px;">
                <!-- Recent Results Table -->
                <div class="card">
                    <div class="card-header">
                        <h2>📈 Recent Marks</h2>
                        <a href="view_results.php" class="btn btn-outline btn-sm">View All →</a>
                    </div>
                    <?php if ($recent_marks_query && pg_num_rows($recent_marks_query) > 0): ?>
                        <div class="table-wrapper">
                            <table>
                                <thead>
                                    <tr>
                                        <th>Student</th>
                                        <th>Exam</th>
                                        <th>Score</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($row = pg_fetch_assoc($recent_marks_query)): ?>
                                        <tr>
                                            <td><strong><?php echo htmlspecialchars($row['student_name']); ?></strong></td>
                                            <td><?php echo htmlspecialchars($row['exam_name']); ?></td>
                                            <td><?php echo $row['obtained_marks'] . '/' . $row['total_marks']; ?></td>
                                        </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="empty-state">
                            <p>No recent marks recorded.</p>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Recent Sports Table -->
                <div class="card">
                    <div class="card-header">
                        <h2>🏅 Recent Sports</h2>
                        <a href="view_sports.php" class="btn btn-outline btn-sm">View All →</a>
                    </div>
                    <?php if ($recent_sports_query && pg_num_rows($recent_sports_query) > 0): ?>
                        <div class="table-wrapper">
                            <table>
                                <thead>
                                    <tr>
                                        <th>Student</th>
                                        <th>Sport</th>
                                        <th>Date & Time</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($row = pg_fetch_assoc($recent_sports_query)): ?>
                                        <tr>
                                            <td><strong><?php echo htmlspecialchars($row['student_name']); ?></strong></td>
                                            <td><?php echo htmlspecialchars($row['sport_name']); ?></td>
                                            <td>
                                                <span class="badge badge-primary"><?php echo date('M d, Y', strtotime($row['sport_date'])); ?></span>
                                                <span class="badge" style="background:#eee;color:#333;"><?php echo date('h:i A', strtotime($row['sport_time'])); ?></span>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="empty-state">
                            <p>No recent sports activities.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Recent Teachers Table -->
            <div class="card" style="margin-top: 24px;">
                <div class="card-header">
                    <h2>👨‍🏫 Recent Teachers</h2>
                    <a href="view_teachers.php" class="btn btn-outline btn-sm">View All →</a>
                </div>
                <?php if (pg_num_rows($recent_teachers_query) > 0): ?>
                    <div class="table-wrapper">
                        <table>
                            <thead>
                                <tr>
                                    <th>Teacher ID</th>
                                    <th>Name</th>
                                    <th>Specialization</th>
                                    <th>Email</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($teacher = pg_fetch_assoc($recent_teachers_query)): ?>
                                    <tr>
                                        <td><code><?php echo htmlspecialchars($teacher['teacher_id']); ?></code></td>
                                        <td><strong><?php echo htmlspecialchars($teacher['name']); ?></strong></td>
                                        <td><span class="badge"><?php echo htmlspecialchars($teacher['specialization']); ?></span></td>
                                        <td><?php echo htmlspecialchars($teacher['email']); ?></td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="empty-state">
                        <p>No teachers registered yet.</p>
                        <a href="add_teacher.php" class="btn btn-primary" style="margin-top:10px;">➕ Add Teacher</a>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Recent Notices Section -->
            <div class="card" style="margin-top: 24px;">
                <div class="card-header">
                    <h2>📢 Recent Notices & Alerts</h2>
                    <a href="manage_notices.php" class="btn btn-outline btn-sm">View Notice Board →</a>
                </div>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 20px; margin-top: 15px;">
                    <?php if (pg_num_rows($recent_notices_query) > 0): ?>
                        <?php while ($notice = pg_fetch_assoc($recent_notices_query)): ?>
                            <div style="padding: 15px; border: 1px solid var(--border); border-radius: 8px; border-left: 4px solid <?php echo $notice['notice_type'] == 'Exam' ? 'var(--warning)' : ($notice['notice_type'] == 'Fee' ? 'var(--danger)' : 'var(--primary)'); ?>;">
                                <small style="font-weight: bold; text-transform: uppercase; color: #666; font-size: 10px;"><?php echo $notice['notice_type']; ?> ALERT</small>
                                <h4 style="margin: 5px 0;"><?php echo htmlspecialchars($notice['title']); ?></h4>
                                <p style="font-size: 13px; color: #555; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;">
                                    <?php echo htmlspecialchars($notice['content']); ?>
                                </p>
                                <small style="color: #999; font-size: 11px;"><?php echo date('M d, h:i A', strtotime($notice['created_at'])); ?></small>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <div style="grid-column: 1 / -1; text-align: center; color: #999; padding: 20px;">No recent notices.</div>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>
</body>
</html>
<?php pg_close($conn); ?>
