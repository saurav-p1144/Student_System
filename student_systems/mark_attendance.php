<?php
session_start();

if (!isset($_SESSION['admin_logged_in']) && !isset($_SESSION['teacher_logged_in'])) {
    header("Location: login.php");
    exit();
}

include 'db.php';

$success = "";
$error = "";
$date = isset($_GET['date']) ? $_GET['date'] : date('Y-m-d');
$subject_id = isset($_GET['subject_id']) ? intval($_GET['subject_id']) : 0;
$semester_selected = isset($_GET['semester']) ? $_GET['semester'] : '';

// Get allowed subjects for the current user
if (isset($_SESSION['teacher_logged_in'])) {
    $t_id = $_SESSION['teacher_id'];
    $sub_query = "SELECT s.id, s.subject_name, c.course_name 
                  FROM teacher_subjects ts 
                  JOIN subjects s ON ts.subject_id = s.id 
                  JOIN courses c ON s.course_id = c.id 
                  WHERE ts.teacher_id = $t_id";
} else {
    $sub_query = "SELECT s.id, s.subject_name, c.course_name 
                  FROM subjects s 
                  JOIN courses c ON s.course_id = c.id";
}
$subjects_res = pg_query($conn, $sub_query);
$subjects_list = [];
while ($row = pg_fetch_assoc($subjects_res)) {
    $subjects_list[] = $row;
}

// If no subject selected and subjects exist, pick first one
if ($subject_id == 0 && count($subjects_list) > 0) {
    $subject_id = $subjects_list[0]['id'];
}

// Fetch students for the selected subject's course
$students_result = null;
if ($subject_id > 0) {
    $course_query = "SELECT course_id FROM subjects WHERE id = $subject_id";
    $c_res = pg_query($conn, $course_query);
    $course_id = pg_fetch_assoc($c_res)['course_id'];
    
    $course_name_query = "SELECT course_name FROM courses WHERE id = $course_id";
    $cn_res = pg_query($conn, $course_name_query);
    $course_name = pg_fetch_assoc($cn_res)['course_name'];

    $sem_cond = !empty($semester_selected) ? " AND semester = '$semester_selected'" : "";
    $students_query = "SELECT id, name, course, semester, student_reg_id FROM students WHERE 1=1 $sem_cond ORDER BY name ASC";
    $students_result = pg_query($conn, $students_query);
}

// Fetch existing attendance for the selected date and subject
$existing_attendance = [];
if ($subject_id > 0) {
    $attendance_query = "SELECT student_id, status FROM attendance WHERE attendance_date = '$date' AND subject_id = $subject_id";
    $attendance_result = pg_query($conn, $attendance_query);
    if ($attendance_result) {
        while ($row = pg_fetch_assoc($attendance_result)) {
            $existing_attendance[$row['student_id']] = $row['status'];
        }
    }
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $date = $_POST['attendance_date'];
    $post_subject_id = intval($_POST['subject_id']);
    $attendance_data = isset($_POST['attendance']) ? $_POST['attendance'] : [];
    
    if (empty($date) || $post_subject_id <= 0) {
        $error = "Please select a date and subject.";
    } else {
        $transaction_success = true;
        pg_query($conn, "BEGIN");
        
        // Fetch students to ensure we mark everyone in the selected group
        $post_semester = isset($_POST['semester']) ? $_POST['semester'] : '';
        $sem_cond = !empty($post_semester) ? " AND semester = '$post_semester'" : "";
        $all_students_res = pg_query($conn, "SELECT id FROM students WHERE 1=1 $sem_cond");
        
        while ($student = pg_fetch_assoc($all_students_res)) {
            $s_id = $student['id'];
            $status = isset($attendance_data[$s_id]) ? $attendance_data[$s_id] : 'Absent';
            
            $query = "INSERT INTO attendance (student_id, subject_id, status, attendance_date) 
                      VALUES ($s_id, $post_subject_id, '$status', '$date') 
                      ON CONFLICT (student_id, attendance_date, subject_id) 
                      DO UPDATE SET status = EXCLUDED.status";
            
            if (!pg_query($conn, $query)) {
                $transaction_success = false;
                break;
            }
        }
        
        if ($transaction_success) {
            pg_query($conn, "COMMIT");
            $success = "Attendance saved successfully!";
            $existing_attendance = $attendance_data;
        } else {
            pg_query($conn, "ROLLBACK");
            $error = "Failed to save attendance.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mark Attendance - Student Management System</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .attendance-row:hover { background-color: rgba(0,0,0,0.02); }
        .radio-group { display: flex; gap: 20px; }
        .radio-label { display: flex; align-items: center; gap: 5px; cursor: pointer; }
        .status-present { color: var(--success); font-weight: bold; }
        .status-absent { color: var(--danger); font-weight: bold; }
    </style>
</head>
<body>
    <div class="app-layout">
        <?php include 'sidebar.php'; ?>

        <main class="main-content">
            <div class="page-header">
                <div>
                    <h1>📅 Mark Attendance</h1>
                    <p>Select date and mark student presence</p>
                </div>
                <div class="header-actions">
                    <form action="mark_attendance.php" method="GET" style="display:flex; gap:10px; align-items:center;">
                        <select name="subject_id" class="form-control" style="width:auto;" onchange="this.form.submit()">
                            <?php if (empty($subjects_list)): ?>
                                <option value="">No Subjects Assigned</option>
                            <?php else: ?>
                                <?php foreach ($subjects_list as $sub): ?>
                                    <option value="<?php echo $sub['id']; ?>" <?php echo $subject_id == $sub['id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($sub['subject_name'] . " (" . $sub['course_name'] . ")"); ?>
                                    </option>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </select>
                        <select name="semester" class="form-control" style="width:auto;" onchange="this.form.submit()">
                            <option value="">All Semesters</option>
                            <?php 
                            $semesters = ['1st Semester', '2nd Semester', '3rd Semester', '4th Semester', '5th Semester', '6th Semester', '7th Semester', '8th Semester'];
                            foreach ($semesters as $sem): ?>
                                <option value="<?php echo $sem; ?>" <?php echo $semester_selected === $sem ? 'selected' : ''; ?>><?php echo $sem; ?></option>
                            <?php endforeach; ?>
                        </select>
                        <input type="date" name="date" value="<?php echo $date; ?>" onchange="this.form.submit()" class="form-control" style="width:auto;">
                    </form>
                </div>
            </div>

            <?php if (!empty($success)): ?>
                <div class="alert alert-success">✅ <?php echo $success; ?></div>
            <?php endif; ?>
            <?php if (!empty($error)): ?>
                <div class="alert alert-danger">⚠️ <?php echo $error; ?></div>
            <?php endif; ?>

            <div class="card">
                <form action="mark_attendance.php" method="POST">
                    <input type="hidden" name="attendance_date" value="<?php echo $date; ?>">
                    <input type="hidden" name="subject_id" value="<?php echo $subject_id; ?>">
                    <input type="hidden" name="semester" value="<?php echo htmlspecialchars($semester_selected); ?>">
                    
                    <div class="table-wrapper">
                        <table>
                            <thead>
                                <tr>
                                    <th>Reg ID</th>
                                    <th>Student Name</th>
                                    <th>Course</th>
                                    <th>Semester</th>
                                    <th>Attendance Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($students_result && pg_num_rows($students_result) > 0): ?>
                                    <?php while ($row = pg_fetch_assoc($students_result)): ?>
                                        <tr class="attendance-row">
                                            <td><?php echo htmlspecialchars($row['student_reg_id']); ?></td>
                                            <td><strong><?php echo htmlspecialchars($row['name']); ?></strong></td>
                                            <td><span class="badge badge-primary"><?php echo htmlspecialchars($row['course']); ?></span></td>
                                            <td><?php echo isset($row['semester']) ? htmlspecialchars($row['semester']) : 'N/A'; ?></td>
                                            <td>
                                                <div class="radio-group">
                                                    <label class="radio-label">
                                                        <input type="radio" name="attendance[<?php echo $row['id']; ?>]" value="Present" 
                                                            <?php echo (isset($existing_attendance[$row['id']]) && $existing_attendance[$row['id']] == 'Present') ? 'checked' : ''; ?> required>
                                                        <span class="status-present">Present</span>
                                                    </label>
                                                    <label class="radio-label">
                                                        <input type="radio" name="attendance[<?php echo $row['id']; ?>]" value="Absent" 
                                                            <?php echo (isset($existing_attendance[$row['id']]) && $existing_attendance[$row['id']] == 'Absent') ? 'checked' : ( !isset($existing_attendance[$row['id']]) ? 'checked' : '' ); ?>>
                                                        <span class="status-absent">Absent</span>
                                                    </label>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="4" style="text-align:center;">No students found. <a href="add_student.php">Add a student first.</a></td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                    <?php if ($students_result && pg_num_rows($students_result) > 0): ?>
                        <div class="form-actions" style="margin-top:20px; border-top:1px solid var(--border); padding-top:20px;">
                            <button type="submit" class="btn btn-success">💾 Save Attendance for <?php echo date('M d, Y', strtotime($date)); ?></button>
                        </div>
                    <?php endif; ?>
                </form>
            </div>
        </main>
    </div>
</body>
</html>
<?php pg_close($conn); ?>
