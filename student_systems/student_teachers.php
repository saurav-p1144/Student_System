<?php
// ============================================
// student_teachers.php - View Teachers
// ============================================
session_start();

if (!isset($_SESSION['student_logged_in']) || $_SESSION['student_logged_in'] !== true) {
    header("Location: login.php");
    exit();
}

include 'db.php';

$query = "SELECT name, email, specialization, teacher_id FROM teachers ORDER BY name ASC";
$result = pg_query($conn, $query);
$count = pg_num_rows($result);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Faculty Members - Student Management System</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="app-layout">
        <?php include 'sidebar.php'; ?>

        <main class="main-content">
            <div class="page-header">
                <div>
                    <h1>👨‍🏫 Our Faculty Members</h1>
                    <p>Meet your teachers and instructors</p>
                </div>
            </div>

            <div class="stats-grid">
                <?php if ($count > 0): ?>
                    <?php while ($teacher = pg_fetch_assoc($result)): ?>
                        <div class="card" style="padding: 24px; text-align: center; border-radius: var(--radius);">
                            <div style="width: 80px; height: 80px; background: var(--primary-light); color: white; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 32px; margin: 0 auto 16px;">
                                <i class="fas fa-user-tie"></i>
                            </div>
                            <h3 style="margin-bottom: 4px;"><?php echo htmlspecialchars($teacher['name']); ?></h3>
                            <span class="badge" style="margin-bottom: 12px;"><?php echo htmlspecialchars($teacher['specialization']); ?></span>
                            <div style="color: var(--text-secondary); font-size: 14px; margin-top: 8px;">
                                <p><i class="fas fa-envelope"></i> <?php echo htmlspecialchars($teacher['email']); ?></p>
                                <p><i class="fas fa-id-badge"></i> ID: <?php echo htmlspecialchars($teacher['teacher_id']); ?></p>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="card full-width">
                        <p class="empty-state">No teachers found.</p>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>
</body>
</html>
<?php pg_close($conn); ?>
