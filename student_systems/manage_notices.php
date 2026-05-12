<?php
session_start();

if (!isset($_SESSION['admin_logged_in']) && !isset($_SESSION['teacher_logged_in'])) {
    header("Location: login.php");
    exit();
}

include 'db.php';

$success = "";
$error = "";

// Fetch courses for targeting
$courses_res = pg_query($conn, "SELECT course_name FROM courses ORDER BY course_name ASC");

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['send_notice'])) {
    $title = pg_escape_string($conn, trim($_POST['title']));
    $content = pg_escape_string($conn, trim($_POST['content']));
    $type = pg_escape_string($conn, $_POST['notice_type']);
    $target = pg_escape_string($conn, $_POST['target_course']);

    if (empty($title) || empty($content)) {
        $error = "Title and Content are required.";
    } else {
        $query = "INSERT INTO notices (title, content, notice_type, target_course) VALUES ('$title', '$content', '$type', '$target')";
        $result = pg_query($conn, $query);

        if ($result) {
            $success = "Notice published successfully!";
            // Log action
            $current_user = isset($_SESSION['admin_username']) ? $_SESSION['admin_username'] : $_SESSION['teacher_username'];
            pg_query($conn, "INSERT INTO logs (admin_username, action) VALUES ('$current_user', 'Published $type notice: $title')");
        } else {
            $error = "Failed to publish notice.";
        }
    }
}

// Delete notice
if (isset($_GET['delete']) && isset($_SESSION['admin_logged_in'])) {
    $id = intval($_GET['delete']);
    pg_query($conn, "DELETE FROM notices WHERE id = $id");
    header("Location: manage_notices.php");
    exit();
}

// Fetch notices
$notices_query = "SELECT * FROM notices ORDER BY id DESC";
$notices_result = pg_query($conn, $notices_query);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notice Board - Student Management System</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .notice-card { border-left: 5px solid var(--primary); margin-bottom: 20px; transition: transform 0.2s; }
        .notice-card:hover { transform: translateX(5px); }
        .notice-type { font-size: 0.75em; text-transform: uppercase; letter-spacing: 1px; font-weight: bold; margin-bottom: 5px; display: block; }
        .type-General { color: var(--primary); }
        .type-Exam { color: var(--warning); }
        .type-Fee { color: var(--danger); }
        .notice-date { font-size: 0.8em; color: #999; margin-top: 10px; display: block; }
    </style>
</head>
<body>
    <div class="app-layout">
        <?php include 'sidebar.php'; ?>

        <main class="main-content">
            <div class="page-header">
                <div>
                    <h1>📢 Notice Board</h1>
                    <p>Communicate important updates to students and staff</p>
                </div>
            </div>

            <?php if (!empty($success)): ?>
                <div class="alert alert-success">✅ <?php echo $success; ?></div>
            <?php endif; ?>
            <?php if (!empty($error)): ?>
                <div class="alert alert-danger">⚠️ <?php echo $error; ?></div>
            <?php endif; ?>

            <?php if (isset($_SESSION['admin_logged_in']) || isset($_SESSION['teacher_logged_in'])): ?>
                <div class="card" style="margin-bottom: 30px;">
                    <div class="card-header"><h2>📝 Create New Notice</h2></div>
                    <form action="manage_notices.php" method="POST">
                        <div class="form-grid">
                            <div class="form-group full-width">
                                <label for="title">Notice Title *</label>
                                <input type="text" id="title" name="title" placeholder="e.g. Mid-Term Examination Schedule" required>
                            </div>
                            <div class="form-group full-width">
                                <label for="content">Notice Content *</label>
                                <textarea id="content" name="content" rows="4" placeholder="Type your message here..." required></textarea>
                            </div>
                            <div class="form-group">
                                <label for="notice_type">Category</label>
                                <select id="notice_type" name="notice_type">
                                    <option value="General">General Notice</option>
                                    <option value="Exam">Exam Alert 🎓</option>
                                    <option value="Fee">Fee Reminder 💰</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="target_course">Target Audience</label>
                                <select id="target_course" name="target_course">
                                    <option value="All">All Students</option>
                                    <?php while ($c = pg_fetch_assoc($courses_res)): ?>
                                        <option value="<?php echo htmlspecialchars($c['course_name']); ?>">
                                            <?php echo htmlspecialchars($c['course_name']); ?> Students
                                        </option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                            <div class="form-actions full-width">
                                <button type="submit" name="send_notice" class="btn btn-primary">🚀 Publish Notice</button>
                            </div>
                        </div>
                    </form>
                </div>
            <?php endif; ?>

            <div class="card-header"><h2>📋 Sent Notices</h2></div>
            <?php if (pg_num_rows($notices_result) > 0): ?>
                <?php while ($row = pg_fetch_assoc($notices_result)): ?>
                    <div class="card notice-card">
                        <div style="display: flex; justify-content: space-between; align-items: flex-start;">
                            <div>
                                <span class="notice-type type-<?php echo $row['notice_type']; ?>">
                                    <?php echo $row['notice_type']; ?> Notice
                                </span>
                                <h3 style="margin-bottom: 10px;"><?php echo htmlspecialchars($row['title']); ?></h3>
                                <p style="line-height: 1.6; color: #444;"><?php echo nl2br(htmlspecialchars($row['content'])); ?></p>
                                <span class="notice-date">
                                    📅 <?php echo date('M d, Y - h:i A', strtotime($row['created_at'])); ?> | 
                                    👥 Target: <strong><?php echo htmlspecialchars($row['target_course']); ?></strong>
                                </span>
                            </div>
                            <?php if (isset($_SESSION['admin_logged_in'])): ?>
                                <a href="manage_notices.php?delete=<?php echo $row['id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Delete this notice?')">🗑️</a>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="empty-state">
                    <p>No notices have been published yet.</p>
                </div>
            <?php endif; ?>
        </main>
    </div>
</body>
</html>
<?php pg_close($conn); ?>
