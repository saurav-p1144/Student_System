<?php
session_start();

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: login.php");
    exit();
}

include 'db.php';

$query = "SELECT * FROM courses ORDER BY id DESC";
$result = pg_query($conn, $query);
$count = pg_num_rows($result);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Courses - Student Management System</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="app-layout">
        <?php include 'sidebar.php'; ?>

        <main class="main-content">
            <div class="page-header">
                <div>
                    <h1>📚 All Courses</h1>
                    <p>Showing <?php echo $count; ?> course<?php echo $count != 1 ? 's' : ''; ?></p>
                </div>
                <a href="add_course.php" class="btn btn-success">➕ Add New Course</a>
            </div>

            <div class="card">
                <div class="card-header">
                    <h2>📋 Course List</h2>
                </div>

                <?php if ($count > 0): ?>
                    <div class="table-wrapper">
                        <table>
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Course Name</th>
                                    <th>Description</th>
                                    <th>Added On</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($row = pg_fetch_assoc($result)): ?>
                                    <tr>
                                        <td><?php echo $row['id']; ?></td>
                                        <td><strong><span class="badge badge-primary"><?php echo htmlspecialchars($row['course_name']); ?></span></strong></td>
                                        <td><?php echo htmlspecialchars($row['description']); ?></td>
                                        <td><?php echo date('M d, Y', strtotime($row['created_at'])); ?></td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="empty-state">
                        <div class="empty-icon">📭</div>
                        <h3>No Courses Yet</h3>
                        <p>Start by adding your first course.</p>
                        <a href="add_course.php" class="btn btn-primary" style="margin-top:16px;">➕ Add Course</a>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>
</body>
</html>
<?php pg_close($conn); ?>
