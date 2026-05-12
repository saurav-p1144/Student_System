<?php
// ============================================
// student_attendance.php - View My Attendance
// ============================================
session_start();

if (!isset($_SESSION['student_logged_in']) || $_SESSION['student_logged_in'] !== true) {
    header("Location: login.php");
    exit();
}

include 'db.php';

$student_id = $_SESSION['student_id'];

// Get overall attendance percentage
$stat_query = pg_query($conn, "SELECT 
    COUNT(*) as total,
    COUNT(CASE WHEN status = 'Present' THEN 1 END) as present
    FROM attendance WHERE student_id = $student_id");
$stats = pg_fetch_assoc($stat_query);
$total_days = $stats['total'];
$present_days = $stats['present'];
$percentage = ($total_days > 0) ? round(($present_days / $total_days) * 100, 1) : 0;

// Get detailed attendance by subject
$query = "SELECT a.*, s.subject_name 
          FROM attendance a
          JOIN subjects s ON a.subject_id = s.id
          WHERE a.student_id = $student_id
          ORDER BY a.attendance_date DESC";
$result = pg_query($conn, $query);
$count = pg_num_rows($result);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Attendance - Student Management System</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="app-layout">
        <?php include 'sidebar.php'; ?>

        <main class="main-content">
            <div class="page-header">
                <div>
                    <h1>📅 My Attendance</h1>
                    <p>Detailed track of your presence in classes</p>
                </div>
            </div>

            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon" style="color: var(--primary-light);"><i class="fas fa-calendar-check"></i></div>
                    <div class="stat-value"><?php echo $percentage; ?>%</div>
                    <div class="stat-label">Overall Attendance</div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon" style="color: var(--success);"><i class="fas fa-user-check"></i></div>
                    <div class="stat-value"><?php echo $present_days; ?></div>
                    <div class="stat-label">Days Present</div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon" style="color: var(--danger);"><i class="fas fa-user-times"></i></div>
                    <div class="stat-value"><?php echo ($total_days - $present_days); ?></div>
                    <div class="stat-label">Days Absent</div>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h2>📋 Attendance History</h2>
                </div>
                <div class="table-wrapper">
                    <table>
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Subject</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($count > 0): ?>
                                <?php while ($row = pg_fetch_assoc($result)): ?>
                                    <tr>
                                        <td><?php echo date('M d, Y', strtotime($row['attendance_date'])); ?></td>
                                        <td><strong><?php echo htmlspecialchars($row['subject_name']); ?></strong></td>
                                        <td>
                                            <span class="badge" style="background: <?php echo $row['status'] == 'Present' ? 'rgba(16, 185, 129, 0.2)' : 'rgba(239, 68, 68, 0.2)'; ?>; color: <?php echo $row['status'] == 'Present' ? 'var(--success)' : 'var(--danger)'; ?>;">
                                                <?php echo $row['status']; ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="3" class="empty-state">No attendance records found.</td>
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
