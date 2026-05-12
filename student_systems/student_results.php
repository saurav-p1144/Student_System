<?php
// ============================================
// student_results.php - View My Results
// ============================================
session_start();

if (!isset($_SESSION['student_logged_in']) || $_SESSION['student_logged_in'] !== true) {
    header("Location: login.php");
    exit();
}

include 'db.php';

$student_id = $_SESSION['student_id'];
$query = "SELECT * FROM results WHERE student_id = $student_id ORDER BY created_at DESC";
$result = pg_query($conn, $query);
$count = pg_num_rows($result);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Results - Student Management System</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="app-layout">
        <?php include 'sidebar.php'; ?>

        <main class="main-content">
            <div class="page-header">
                <div>
                    <h1>📈 My Academic Results</h1>
                    <p>Track your performance and grades</p>
                </div>
            </div>

            <div class="card">
                <div class="table-wrapper">
                    <table>
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Exam Name</th>
                                <th>Total Marks</th>
                                <th>Obtained Marks</th>
                                <th>Percentage</th>
                                <th>Grade</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($count > 0): ?>
                                <?php while ($row = pg_fetch_assoc($result)): 
                                    $percent = ($row['obtained_marks'] / $row['total_marks']) * 100;
                                ?>
                                    <tr>
                                        <td><?php echo date('M d, Y', strtotime($row['created_at'])); ?></td>
                                        <td><strong><?php echo htmlspecialchars($row['exam_name']); ?></strong></td>
                                        <td><?php echo $row['total_marks']; ?></td>
                                        <td><?php echo $row['obtained_marks']; ?></td>
                                        <td><?php echo round($percent, 2); ?>%</td>
                                        <td><span class="badge badge-primary"><?php echo $row['grade']; ?></span></td>
                                        <td>
                                            <span class="badge" style="background: <?php echo $row['status'] == 'Pass' ? 'rgba(16, 185, 129, 0.2)' : 'rgba(239, 68, 68, 0.2)'; ?>; color: <?php echo $row['status'] == 'Pass' ? 'var(--success)' : 'var(--danger)'; ?>;">
                                                <?php echo $row['status']; ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="7" class="empty-state">No results found yet.</td>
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
