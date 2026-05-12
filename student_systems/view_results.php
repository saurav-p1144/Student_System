<?php
session_start();

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: login.php");
    exit();
}

include 'db.php';

$query = "SELECT r.*, s.name as student_name, s.course 
          FROM results r 
          JOIN students s ON r.student_id = s.id 
          ORDER BY r.id DESC";
$result = pg_query($conn, $query);
$count = pg_num_rows($result);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Results - Student Management System</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="app-layout">
        <?php include 'sidebar.php'; ?>

        <main class="main-content">
            <div class="page-header">
                <div>
                    <h1>📈 Student Results</h1>
                    <p>Showing <?php echo $count; ?> examination record<?php echo $count != 1 ? 's' : ''; ?></p>
                </div>
                <a href="add_result.php" class="btn btn-success">➕ Add Result</a>
            </div>

            <div class="card">
                <div class="card-header">
                    <h2>📋 Academic Results</h2>
                </div>

                <?php if ($count > 0): ?>
                    <div class="table-wrapper">
                        <table>
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Student Name</th>
                                    <th>Course</th>
                                    <th>Exam Name</th>
                                    <th>Score</th>
                                    <th>Grade</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($row = pg_fetch_assoc($result)): ?>
                                    <tr>
                                        <td><?php echo $row['id']; ?></td>
                                        <td><strong><?php echo htmlspecialchars($row['student_name']); ?></strong></td>
                                        <td><span class="badge badge-primary"><?php echo htmlspecialchars($row['course']); ?></span></td>
                                        <td><?php echo htmlspecialchars($row['exam_name']); ?></td>
                                        <td><?php echo $row['obtained_marks'] . ' / ' . $row['total_marks']; ?></td>
                                        <td><strong><?php echo htmlspecialchars($row['grade']); ?></strong></td>
                                        <td>
                                            <?php if ($row['status'] == 'Pass'): ?>
                                                <span style="color:var(--success); font-weight:bold;">✅ Pass</span>
                                            <?php else: ?>
                                                <span style="color:var(--danger); font-weight:bold;">❌ Fail</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="empty-state">
                        <div class="empty-icon">📭</div>
                        <h3>No Results Found</h3>
                        <p>Start by adding an examination result for a student.</p>
                        <a href="add_result.php" class="btn btn-primary" style="margin-top:16px;">➕ Add Result</a>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>
</body>
</html>
<?php pg_close($conn); ?>
