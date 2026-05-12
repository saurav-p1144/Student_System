<?php
session_start();

// Allow admin, teacher, and student access
if (!isset($_SESSION['admin_logged_in']) && !isset($_SESSION['teacher_logged_in']) && !isset($_SESSION['student_logged_in'])) {
    header("Location: login.php");
    exit();
}

include 'db.php';

$course_id = isset($_GET['course_id']) ? intval($_GET['course_id']) : null;
$teacher_id = isset($_SESSION['teacher_logged_in']) ? $_SESSION['teacher_id'] : (isset($_GET['teacher_id']) ? intval($_GET['teacher_id']) : null);

// If the user is a student, automatically filter by their course
if (isset($_SESSION['student_logged_in'])) {
    $s_email = $_SESSION['student_email'];
    $s_query = pg_query($conn, "SELECT c.id FROM students s JOIN courses c ON s.course = c.course_name WHERE s.email = '$s_email'");
    $s_data = pg_fetch_assoc($s_query);
    $course_id = $s_data['id'] ?? null;
}

// Fetch data for filters
$courses_res = pg_query($conn, "SELECT id, course_name FROM courses ORDER BY course_name ASC");
$teachers_res = pg_query($conn, "SELECT id, name FROM teachers ORDER BY name ASC");

$days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];

// Build Query
$where_clauses = [];
if ($course_id) $where_clauses[] = "r.course_id = $course_id";
if ($teacher_id) $where_clauses[] = "r.teacher_id = $teacher_id";

$where_sql = count($where_clauses) > 0 ? "WHERE " . implode(" AND ", $where_clauses) : "";

$query = "SELECT r.*, s.subject_name, t.name as teacher_name, c.course_name 
          FROM routines r
          JOIN subjects s ON r.subject_id = s.id
          JOIN teachers t ON r.teacher_id = t.id
          JOIN courses c ON r.course_id = c.id
          $where_sql
          ORDER BY start_time ASC";
$result = pg_query($conn, $query);

$routine_grid = [];
while ($row = pg_fetch_assoc($result)) {
    $routine_grid[$row['day_of_week']][] = $row;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Class Routine - Student Management System</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .routine-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 20px; margin-top: 20px; }
        .day-card { background: var(--bg-card); border-radius: var(--radius); border: 1px solid var(--border-color); overflow: hidden; }
        .day-header { background: linear-gradient(135deg, var(--primary), var(--primary-dark)); color: white; padding: 12px; text-align: center; font-weight: 700; text-transform: uppercase; letter-spacing: 1px; }
        .schedule-item { padding: 16px; border-bottom: 1px solid var(--border-color); transition: var(--transition); }
        .schedule-item:last-child { border-bottom: none; }
        .schedule-item:hover { background: var(--bg-card-hover); }
        .schedule-time { font-weight: bold; color: var(--primary-light); font-size: 0.9em; display: block; margin-bottom: 8px; }
        .schedule-subject { font-weight: 700; display: block; font-size: 1.1em; color: var(--text-primary); }
        .schedule-meta { font-size: 0.85em; color: var(--text-secondary); display: block; margin-top: 5px; }
    </style>
</head>
<body>
    <div class="app-layout">
        <?php include 'sidebar.php'; ?>

        <main class="main-content">
            <div class="page-header">
                <div>
                    <h1>🗓️ Class Routine</h1>
                    <p>
                        <?php 
                        if (isset($_SESSION['teacher_logged_in'])) echo "Personal Teaching Schedule";
                        elseif (isset($_SESSION['student_logged_in'])) echo "My Class Schedule";
                        else echo "Full Institution Routine";
                        ?>
                    </p>
                </div>
                <?php if (isset($_SESSION['admin_logged_in'])): ?>
                <div class="header-actions">
                    <form action="view_routine.php" method="GET" style="display:flex; gap:10px;">
                        <select name="course_id" onchange="this.form.submit()" class="form-control" style="width:auto; padding: 8px;">
                            <option value="">-- All Courses --</option>
                            <?php pg_result_seek($courses_res, 0); ?>
                            <?php while ($c = pg_fetch_assoc($courses_res)): ?>
                                <option value="<?php echo $c['id']; ?>" <?php echo $course_id == $c['id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($c['course_name']); ?></option>
                            <?php endwhile; ?>
                        </select>
                        <select name="teacher_id" onchange="this.form.submit()" class="form-control" style="width:auto; padding: 8px;">
                            <option value="">-- All Teachers --</option>
                            <?php pg_result_seek($teachers_res, 0); ?>
                            <?php while ($t = pg_fetch_assoc($teachers_res)): ?>
                                <option value="<?php echo $t['id']; ?>" <?php echo $teacher_id == $t['id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($t['name']); ?></option>
                            <?php endwhile; ?>
                        </select>
                    </form>
                </div>
                <?php endif; ?>
            </div>

            <div class="routine-grid">
                <?php foreach ($days as $day): ?>
                    <div class="day-card">
                        <div class="day-header"><?php echo $day; ?></div>
                        <div class="day-content">
                            <?php if (isset($routine_grid[$day])): ?>
                                <?php foreach ($routine_grid[$day] as $item): ?>
                                    <div class="schedule-item">
                                        <span class="schedule-time">
                                            <i class="far fa-clock"></i> <?php echo date('h:i A', strtotime($item['start_time'])); ?> - <?php echo date('h:i A', strtotime($item['end_time'])); ?>
                                        </span>
                                        <span class="schedule-subject"><?php echo htmlspecialchars($item['subject_name']); ?></span>
                                        <span class="schedule-meta">
                                            <i class="fas fa-graduation-cap"></i> <?php echo htmlspecialchars($item['course_name']); ?> | <i class="fas fa-door-open"></i> RM <?php echo htmlspecialchars($item['room_number']); ?>
                                        </span>
                                        <?php if (!isset($_SESSION['teacher_logged_in'])): ?>
                                            <span class="schedule-meta"><i class="fas fa-user-tie"></i> <?php echo htmlspecialchars($item['teacher_name']); ?></span>
                                        <?php endif; ?>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div style="padding: 30px; text-align: center; color: var(--text-muted); font-size: 0.9em;">
                                    <i class="fas fa-calendar-times" style="font-size: 24px; display: block; margin-bottom: 10px; opacity: 0.5;"></i>
                                    No classes scheduled
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </main>
    </div>
</body>
</html>
<?php pg_close($conn); ?>
