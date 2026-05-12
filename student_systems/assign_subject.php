<?php
session_start();

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: login.php");
    exit();
}

include 'db.php';

$success = "";
$error = "";

// Fetch all teachers
$teachers_res = pg_query($conn, "SELECT id, name FROM teachers ORDER BY name ASC");
// Fetch all subjects with course info
$subjects_res = pg_query($conn, "SELECT s.id, s.subject_name, c.course_name FROM subjects s JOIN courses c ON s.course_id = c.id ORDER BY c.course_name ASC, s.subject_name ASC");

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $teacher_id = intval($_POST['teacher_id']);
    $subject_id = intval($_POST['subject_id']);

    if (empty($teacher_id) || empty($subject_id)) {
        $error = "Please select both teacher and subject.";
    } else {
        $query = "INSERT INTO teacher_subjects (teacher_id, subject_id) VALUES ($teacher_id, $subject_id) ON CONFLICT DO NOTHING";
        $result = pg_query($conn, $query);

        if ($result) {
            $success = "Subject assigned successfully!";
        } else {
            $error = "Failed to assign subject.";
        }
    }
}

// Get assigned subjects list
$assigned_query = "SELECT ts.id, t.name as teacher_name, s.subject_name, c.course_name 
                   FROM teacher_subjects ts
                   JOIN teachers t ON ts.teacher_id = t.id
                   JOIN subjects s ON ts.subject_id = s.id
                   JOIN courses c ON s.course_id = c.id
                   ORDER BY t.name ASC";
$assigned_result = pg_query($conn, $assigned_query);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Assign Subjects - Student Management System</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="app-layout">
        <?php include 'sidebar.php'; ?>

        <main class="main-content">
            <div class="page-header">
                <div>
                    <h1>🔗 Assign Subjects to Teachers</h1>
                    <p>Link faculty members to the subjects they teach</p>
                </div>
            </div>

            <?php if (!empty($success)): ?>
                <div class="alert alert-success">✅ <?php echo $success; ?></div>
            <?php endif; ?>
            <?php if (!empty($error)): ?>
                <div class="alert alert-danger">⚠️ <?php echo $error; ?></div>
            <?php endif; ?>

            <div class="card" style="margin-bottom: 30px;">
                <form action="assign_subject.php" method="POST">
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="teacher_id">Select Teacher</label>
                            <select id="teacher_id" name="teacher_id" required>
                                <option value="">-- Choose Teacher --</option>
                                <?php pg_result_seek($teachers_res, 0); ?>
                                <?php while ($t = pg_fetch_assoc($teachers_res)): ?>
                                    <option value="<?php echo $t['id']; ?>" <?php echo (isset($_GET['teacher_id']) && $_GET['teacher_id'] == $t['id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($t['name']); ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="subject_id">Select Subject</label>
                            <select id="subject_id" name="subject_id" required>
                                <option value="">-- Choose Subject --</option>
                                <?php pg_result_seek($subjects_res, 0); ?>
                                <?php while ($s = pg_fetch_assoc($subjects_res)): ?>
                                    <option value="<?php echo $s['id']; ?>">
                                        <?php echo htmlspecialchars($s['subject_name']) . " (" . htmlspecialchars($s['course_name']) . ")"; ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <div class="form-actions full-width">
                            <button type="submit" class="btn btn-success">🔗 Assign Subject</button>
                        </div>
                    </div>
                </form>
            </div>

            <div class="card">
                <div class="card-header">
                    <h2>📋 Current Assignments</h2>
                </div>
                <div class="table-wrapper">
                    <table>
                        <thead>
                            <tr>
                                <th>Teacher</th>
                                <th>Subject</th>
                                <th>Course</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (pg_num_rows($assigned_result) > 0): ?>
                                <?php while ($row = pg_fetch_assoc($assigned_result)): ?>
                                    <tr>
                                        <td><strong><?php echo htmlspecialchars($row['teacher_name']); ?></strong></td>
                                        <td><?php echo htmlspecialchars($row['subject_name']); ?></td>
                                        <td><span class="badge"><?php echo htmlspecialchars($row['course_name']); ?></span></td>
                                        <td>
                                            <a href="unassign_subject.php?id=<?php echo $row['id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Remove assignment?')">❌</a>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="4" style="text-align:center; color:#999;">No assignments found.</td>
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
