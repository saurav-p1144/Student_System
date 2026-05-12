<?php
// ============================================
// student_notices.php - View College Notices
// ============================================
session_start();

if (!isset($_SESSION['student_logged_in']) || $_SESSION['student_logged_in'] !== true) {
    header("Location: login.php");
    exit();
}

include 'db.php';

$query = "SELECT * FROM notices ORDER BY id DESC";
$result = pg_query($conn, $query);
$count = pg_num_rows($result);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notice Board - Student Management System</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="app-layout">
        <?php include 'sidebar.php'; ?>

        <main class="main-content">
            <div class="page-header">
                <div>
                    <h1>📢 College Notice Board</h1>
                    <p>Important announcements and alerts</p>
                </div>
            </div>

            <div style="display: flex; flex-direction: column; gap: 24px;">
                <?php if ($count > 0): ?>
                    <?php while ($notice = pg_fetch_assoc($result)): 
                        $type = $notice['notice_type'];
                        $color = 'var(--primary)';
                        if ($type == 'Exam') $color = 'var(--warning)';
                        if ($type == 'Fee') $color = 'var(--danger)';
                        if ($type == 'Holiday') $color = 'var(--success)';
                    ?>
                        <div class="card" style="border-left: 5px solid <?php echo $color; ?>; padding: 24px;">
                            <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 12px;">
                                <span class="badge" style="background: <?php echo $color; ?>; color: white;">
                                    <?php echo htmlspecialchars($type); ?>
                                </span>
                                <small style="color: var(--text-muted);"><i class="far fa-clock"></i> <?php echo date('M d, Y h:i A', strtotime($notice['created_at'])); ?></small>
                            </div>
                            <h2 style="margin-bottom: 12px; font-size: 22px;"><?php echo htmlspecialchars($notice['title']); ?></h2>
                            <div style="color: var(--text-secondary); line-height: 1.8; white-space: pre-line;">
                                <?php echo htmlspecialchars($notice['content']); ?>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="card">
                        <p class="empty-state">The notice board is empty.</p>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>
</body>
</html>
<?php pg_close($conn); ?>
