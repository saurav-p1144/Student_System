<?php
// ============================================
// student_dashboard.php - Student Portal
// ============================================
session_start();

// Check if student is logged in
if (!isset($_SESSION['student_logged_in']) || $_SESSION['student_logged_in'] !== true) {
    header("Location: login.php");
    exit();
}

include 'db.php';

$student_id = $_SESSION['student_id'];

// Get student details
$student_query = pg_query($conn, "SELECT * FROM students WHERE id = $student_id");
$student = pg_fetch_assoc($student_query);

// Get attendance stats
$att_query = pg_query($conn, "SELECT COUNT(*) as total, COUNT(CASE WHEN status = 'Present' THEN 1 END) as present FROM attendance WHERE student_id = $student_id");
$att_stats = pg_fetch_assoc($att_query);
$att_total = $att_stats['total'];
$att_present = $att_stats['present'];
$att_percent = ($att_total > 0) ? round(($att_present / $att_total) * 100, 1) : 0;

// Get recent notices
$notices_query = pg_query($conn, "SELECT * FROM notices ORDER BY id DESC LIMIT 5");

// Get recent results
$results_query = pg_query($conn, "SELECT * FROM results WHERE student_id = $student_id ORDER BY id DESC LIMIT 3");

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard - Student Management System</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="app-layout">
        <?php include 'sidebar.php'; ?>

        <main class="main-content">
            <div class="page-header">
                <div>
                    <h1>👋 Hello, <?php echo htmlspecialchars($student['name']); ?>!</h1>
                    <p>Welcome to your student portal. You are enrolled in <strong><?php echo htmlspecialchars($student['course']); ?></strong>.</p>
                </div>
                <div style="display: flex; gap: 10px;">
                    <a href="view_routine.php" class="btn btn-primary"><i class="fas fa-calendar-alt"></i> View Routine</a>
                    <a href="student_attendance.php" class="btn btn-outline"><i class="fas fa-check-circle"></i> My Attendance</a>
                </div>
            </div>

            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon" style="color: var(--primary-light);"><i class="fas fa-book"></i></div>
                    <div class="stat-value"><?php echo htmlspecialchars($student['course']); ?></div>
                    <div class="stat-label">Enrolled Course</div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon" style="color: var(--accent);"><i class="fas fa-graduation-cap"></i></div>
                    <div class="stat-value"><?php echo htmlspecialchars($student['semester'] ?? 'N/A'); ?></div>
                    <div class="stat-label">Current Semester</div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon" style="color: var(--success);"><i class="fas fa-calendar-check"></i></div>
                    <div class="stat-value"><?php echo $att_percent; ?>%</div>
                    <div class="stat-label">Overall Attendance</div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon" style="color: var(--warning);"><i class="fas fa-bullhorn"></i></div>
                    <div class="stat-value"><?php echo pg_num_rows($notices_query); ?></div>
                    <div class="stat-label">New Notices</div>
                </div>
            </div>


            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 24px; margin-top: 24px;">
                <!-- Recent Notices -->
                <div class="card">
                    <div class="card-header">
                        <h2>📢 Latest Notices</h2>
                        <a href="student_notices.php" class="btn btn-outline btn-sm">View All →</a>
                    </div>
                    <?php if (pg_num_rows($notices_query) > 0): ?>
                        <div style="display: flex; flex-direction: column; gap: 15px;">
                            <?php while ($notice = pg_fetch_assoc($notices_query)): ?>
                                <div style="padding: 15px; border-radius: 8px; border: 1px solid var(--border-color); background: rgba(255,255,255,0.02);">
                                    <h4 style="margin-bottom: 5px;"><?php echo htmlspecialchars($notice['title']); ?></h4>
                                    <small style="color: var(--text-muted);"><?php echo date('M d, Y', strtotime($notice['created_at'])); ?></small>
                                </div>
                            <?php endwhile; ?>
                        </div>
                    <?php else: ?>
                        <p class="empty-state">No notices at the moment.</p>
                    <?php endif; ?>
                </div>

                <!-- Recent Results -->
                <div class="card">
                    <div class="card-header">
                        <h2>📈 Recent Results</h2>
                        <a href="student_results.php" class="btn btn-outline btn-sm">My Results →</a>
                    </div>
                    <?php if (pg_num_rows($results_query) > 0): ?>
                        <div class="table-wrapper">
                            <table>
                                <thead>
                                    <tr>
                                        <th>Exam</th>
                                        <th>Score</th>
                                        <th>Grade</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($res = pg_fetch_assoc($results_query)): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($res['exam_name']); ?></td>
                                            <td><?php echo $res['obtained_marks']; ?>/<?php echo $res['total_marks']; ?></td>
                                            <td><span class="badge badge-primary"><?php echo $res['grade']; ?></span></td>
                                        </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <p class="empty-state">No results posted yet.</p>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>
</body>
</html>
<?php pg_close($conn); ?>
