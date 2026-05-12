<?php
session_start();

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: login.php");
    exit();
}

include 'db.php';

$query = "SELECT id, username FROM admins ORDER BY id ASC";
$result = pg_query($conn, $query);
$count = pg_num_rows($result);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Admins - Student Management System</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="app-layout">
        <?php include 'sidebar.php'; ?>

        <main class="main-content">
            <div class="page-header">
                <div>
                    <h1>🔐 System Administrators</h1>
                    <p>Showing <?php echo $count; ?> administrator<?php echo $count != 1 ? 's' : ''; ?></p>
                </div>
                <a href="add_admin.php" class="btn btn-success">➕ Add New Admin</a>
            </div>

            <div class="card">
                <div class="card-header">
                    <h2>📋 Admin Accounts</h2>
                </div>

                <?php if ($count > 0): ?>
                    <div class="table-wrapper">
                        <table>
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Username</th>
                                    <th>Role</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($row = pg_fetch_assoc($result)): ?>
                                    <tr>
                                        <td><?php echo $row['id']; ?></td>
                                        <td><strong><?php echo htmlspecialchars($row['username']); ?></strong>
                                            <?php if($row['username'] === $_SESSION['admin_username']) echo " <span class='badge badge-primary' style='margin-left:8px;'>You</span>"; ?>
                                        </td>
                                        <td>Administrator</td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="empty-state">
                        <div class="empty-icon">📭</div>
                        <h3>No Admins Found</h3>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>
</body>
</html>
<?php pg_close($conn); ?>
