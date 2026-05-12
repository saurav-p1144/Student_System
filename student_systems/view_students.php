<?php
// ============================================
// view_students.php - View All Students
// ============================================
// Displays all students in a table with search functionality.

session_start();

// Check if admin is logged in
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: login.php");
    exit();
}

include 'db.php';

// --- Search & Filter Functionality ---
$search = isset($_GET['search']) ? trim($_GET['search']) : "";
$course_filter = isset($_GET['course']) ? trim($_GET['course']) : "";
$semester_filter = isset($_GET['semester']) ? trim($_GET['semester']) : "";

$where_clauses = [];

if (!empty($search)) {
    $safe_search = pg_escape_string($conn, $search);
    $where_clauses[] = "(LOWER(name) LIKE LOWER('%$safe_search%') 
                        OR LOWER(student_reg_id) LIKE LOWER('%$safe_search%') 
                        OR LOWER(course) LIKE LOWER('%$safe_search%'))";
}

if (!empty($course_filter)) {
    $safe_course = pg_escape_string($conn, $course_filter);
    $where_clauses[] = "course = '$safe_course'";
}

if (!empty($semester_filter)) {
    $safe_semester = pg_escape_string($conn, $semester_filter);
    $where_clauses[] = "semester = '$safe_semester'";
}

$where_sql = count($where_clauses) > 0 ? "WHERE " . implode(" AND ", $where_clauses) : "";
$query = "SELECT * FROM students $where_sql ORDER BY id DESC";

$result = pg_query($conn, $query);
$count = pg_num_rows($result);

// Fetch courses for filter dropdown
$courses_res = pg_query($conn, "SELECT course_name FROM courses ORDER BY course_name ASC");
$semesters = ['1st Semester', '2nd Semester', '3rd Semester', '4th Semester', '5th Semester', '6th Semester', '7th Semester', '8th Semester'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Students - Student Management System</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="app-layout">
        <!-- Sidebar -->
<?php include 'sidebar.php'; ?>

        <!-- Main Content -->
        <main class="main-content">
            <div class="page-header">
                <div>
                    <h1>👥 All Students</h1>
                    <p>Showing <?php echo $count; ?> student record<?php echo $count != 1 ? 's' : ''; ?></p>
                </div>
                <a href="add_student.php" class="btn btn-success">➕ Add New Student</a>
            </div>

            <!-- Student List Card -->
            <div class="card">
                <div class="card-header" style="display: block;">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
                        <h2>📋 Student Records</h2>
                        <?php if (!empty($search) || !empty($course_filter) || !empty($semester_filter)): ?>
                            <a href="view_students.php" class="btn btn-outline btn-sm">✕ Clear All Filters</a>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Search & Filter Form -->
                    <form action="view_students.php" method="GET" style="display: grid; grid-template-columns: 2fr 1fr 1fr auto; gap: 10px;">
                        <input type="text" name="search" 
                               placeholder="🔍 Search by name, registration ID..." 
                               value="<?php echo htmlspecialchars($search); ?>"
                               class="form-control">
                        
                        <select name="course" class="form-control">
                            <option value="">-- All Courses --</option>
                            <?php while ($c = pg_fetch_assoc($courses_res)): ?>
                                <option value="<?php echo htmlspecialchars($c['course_name']); ?>" <?php echo $course_filter == $c['course_name'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($c['course_name']); ?>
                                </option>
                            <?php endwhile; ?>
                        </select>

                        <select name="semester" class="form-control">
                            <option value="">-- All Semesters --</option>
                            <?php foreach ($semesters as $sem): ?>
                                <option value="<?php echo $sem; ?>" <?php echo $semester_filter == $sem ? 'selected' : ''; ?>>
                                    <?php echo $sem; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>

                        <button type="submit" class="btn btn-primary">Filter</button>
                    </form>
                </div>

                <?php if (!empty($search)): ?>
                    <div class="alert alert-warning">
                        🔍 Showing results for: "<strong><?php echo htmlspecialchars($search); ?></strong>" (<?php echo $count; ?> found)
                    </div>
                <?php endif; ?>

                <?php if ($count > 0): ?>
                    <div class="table-wrapper">
                        <table>
                            <thead>
                                <tr>
                                <tr>
                                    <th>Reg ID</th>
                                    <th>Name</th>
                                    <th>Semester</th>
                                    <th>Course</th>
                                    <th>Email / Phone</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($row = pg_fetch_assoc($result)): ?>
                                    <tr>
                                        <td><code><?php echo htmlspecialchars($row['student_reg_id']); ?></code></td>
                                        <td><strong><?php echo htmlspecialchars($row['name']); ?></strong></td>
                                        <td><span class="badge" style="background: #eef2f7; color: #475569;"><?php echo htmlspecialchars($row['semester']); ?></span></td>
                                        <td><span class="badge badge-primary"><?php echo htmlspecialchars($row['course']); ?></span></td>
                                        <td>
                                            <small><?php echo htmlspecialchars($row['email']); ?></small><br>
                                            <small><?php echo htmlspecialchars($row['phone']); ?></small>
                                        </td>
                                        <td class="actions">
                                            <a href="edit_student.php?id=<?php echo $row['id']; ?>" class="btn btn-warning btn-sm">✏️</a>
                                            <a href="delete_student.php?id=<?php echo $row['id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Are you sure?')">🗑️</a>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="empty-state">
                        <div class="empty-icon">📭</div>
                        <?php if (!empty($search)): ?>
                            <h3>No Results Found</h3>
                            <p>No students match your search for "<?php echo htmlspecialchars($search); ?>"</p>
                            <a href="view_students.php" class="btn btn-outline" style="margin-top:16px;">← View All Students</a>
                        <?php else: ?>
                            <h3>No Students Yet</h3>
                            <p>Start by adding your first student record.</p>
                            <a href="add_student.php" class="btn btn-primary" style="margin-top:16px;">➕ Add Student</a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>
</body>
</html>
<?php pg_close($conn); ?>
