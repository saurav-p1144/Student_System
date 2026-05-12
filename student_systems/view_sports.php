<?php
session_start();

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: login.php");
    exit();
}

include 'db.php';

$query = "SELECT sp.*, s.name as student_name, s.course 
          FROM sports sp 
          JOIN students s ON sp.student_id = s.id 
          ORDER BY sp.sport_date DESC, sp.sport_time DESC";
$result = @pg_query($conn, $query);
$count = $result ? pg_num_rows($result) : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Sports - Student Management System</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="app-layout">
        <?php include 'sidebar.php'; ?>

        <main class="main-content">
            <div class="page-header">
                <div>
                    <h1>🏅 Sports Activities</h1>
                    <p>Showing <?php echo $count; ?> sports record<?php echo $count != 1 ? 's' : ''; ?></p>
                </div>
                <a href="add_sport.php" class="btn btn-success">➕ Add Sport Activity</a>
            </div>

            <div class="card">
                <div class="card-header">
                    <h2>📋 Sports Roster</h2>
                </div>

                <?php if ($count > 0): ?>
                    <div class="table-wrapper">
                        <table>
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Student Name</th>
                                    <th>Course</th>
                                    <th>Sport</th>
                                    <th>Date</th>
                                    <th>Time</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($row = pg_fetch_assoc($result)): ?>
                                    <tr>
                                        <td><?php echo $row['id']; ?></td>
                                        <td><strong><?php echo htmlspecialchars($row['student_name']); ?></strong></td>
                                        <td><span class="badge badge-primary"><?php echo htmlspecialchars($row['course']); ?></span></td>
                                        <td><?php echo htmlspecialchars($row['sport_name']); ?></td>
                                        <td><strong><?php echo date('F d, Y', strtotime($row['sport_date'])); ?></strong></td>
                                        <td><?php echo date('h:i A', strtotime($row['sport_time'])); ?></td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="empty-state">
                        <div class="empty-icon">📭</div>
                        <h3>No Sports Activities Found</h3>
                        <p>Start by recording a sports activity for a student.</p>
                        <a href="add_sport.php" class="btn btn-primary" style="margin-top:16px;">➕ Add Sport Activity</a>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>
</body>
</html>
<?php pg_close($conn); ?>
