<?php
session_start();

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: login.php");
    exit();
}

include 'db.php';

$query = "SELECT t.*, 
          (SELECT STRING_AGG(s.subject_name, ', ') 
           FROM teacher_subjects ts 
           JOIN subjects s ON ts.subject_id = s.id 
           WHERE ts.teacher_id = t.id) as assigned_subjects
          FROM teachers t 
          ORDER BY t.name ASC";
$result = pg_query($conn, $query);
$count = pg_num_rows($result);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Teachers - Student Management System</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="app-layout">
        <?php include 'sidebar.php'; ?>

        <main class="main-content">
            <div class="page-header">
                <div>
                    <h1>👨‍🏫 Faculty Members</h1>
                    <p>Showing <?php echo $count; ?> teacher record<?php echo $count != 1 ? 's' : ''; ?></p>
                </div>
                <a href="add_teacher.php" class="btn btn-success">➕ Add New Teacher</a>
            </div>

            <div class="card">
                <div class="table-wrapper">
                    <table>
                        <thead>
                            <tr>
                                <th>Teacher ID</th>
                                <th>Name</th>
                                <th>Contact Info</th>
                                <th>Specialization</th>
                                <th>Assigned Subjects</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($count > 0): ?>
                                <?php while ($row = pg_fetch_assoc($result)): ?>
                                    <tr>
                                        <td><code><?php echo htmlspecialchars($row['teacher_id']); ?></code></td>
                                        <td>
                                            <strong><?php echo htmlspecialchars($row['name']); ?></strong><br>
                                            <small style="color:#666;">@<?php echo htmlspecialchars($row['username']); ?></small>
                                        </td>
                                        <td>
                                            <span>📧 <?php echo htmlspecialchars($row['email']); ?></span><br>
                                            <span>📞 <?php echo htmlspecialchars($row['phone']); ?></span>
                                        </td>
                                        <td><span class="badge"><?php echo htmlspecialchars($row['specialization']); ?></span></td>
                                        <td>
                                            <?php if ($row['assigned_subjects']): ?>
                                                <small><?php echo htmlspecialchars($row['assigned_subjects']); ?></small>
                                            <?php else: ?>
                                                <em style="color:#999; font-size:0.85em;">No subjects assigned</em>
                                            <?php endif; ?>
                                        </td>
                                        <td class="actions">
                                            <a href="edit_teacher.php?id=<?php echo $row['id']; ?>" class="btn btn-warning btn-sm">✏️ Edit</a>
                                            <a href="assign_subject.php?teacher_id=<?php echo $row['id']; ?>" class="btn btn-outline btn-sm">🔗 Assign</a>
                                            <a href="delete_teacher.php?id=<?php echo $row['id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Are you sure?')">🗑️</a>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" style="text-align:center; padding: 40px;">
                                        <div class="empty-icon" style="font-size:3em;">👨‍🏫</div>
                                        <h3>No Teachers Found</h3>
                                        <p>Start by adding your first faculty member.</p>
                                        <a href="add_teacher.php" class="btn btn-primary" style="margin-top:10px;">➕ Add Teacher</a>
                                    </td>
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
