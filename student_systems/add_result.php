<?php
session_start();

if (!isset($_SESSION['admin_logged_in']) && !isset($_SESSION['teacher_logged_in'])) {
    header("Location: login.php");
    exit();
}

include 'db.php';

$success = "";
$error = "";

// Fetch students for dropdown
$students_result = pg_query($conn, "SELECT id, name, course FROM students ORDER BY name ASC");
$students_list = [];
if ($students_result) {
    while ($row = pg_fetch_assoc($students_result)) {
        $students_list[] = $row;
    }
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $student_id = intval($_POST['student_id']);
    $exam_name = trim($_POST['exam_name']);
    $total_marks = floatval($_POST['total_marks']);
    $obtained_marks = floatval($_POST['obtained_marks']);
    $grade = trim($_POST['grade']);
    
    // Auto calculate status based on grade or marks (simple logic: <40% is Fail)
    $percentage = ($obtained_marks / $total_marks) * 100;
    $status = ($percentage >= 40) ? 'Pass' : 'Fail';

    if (empty($student_id) || empty($exam_name) || empty($total_marks) || empty($obtained_marks) || empty($grade)) {
        $error = "All fields are required.";
    } else {
        $exam_name = pg_escape_string($conn, $exam_name);
        $grade = pg_escape_string($conn, $grade);

        $query = "INSERT INTO results (student_id, exam_name, total_marks, obtained_marks, grade, status) 
                  VALUES ($student_id, '$exam_name', $total_marks, $obtained_marks, '$grade', '$status')";
        $result = @pg_query($conn, $query);

        if ($result) {
            $success = "Result added successfully!";
            
            // Log action
            $current_user = isset($_SESSION['admin_username']) ? $_SESSION['admin_username'] : $_SESSION['teacher_username'];
            $admin_user = pg_escape_string($conn, $current_user);
            pg_query($conn, "INSERT INTO logs (admin_username, action) VALUES ('$admin_user', 'Added result for student ID: $student_id')");
        } else {
            $error = "Failed to add result. Please try again.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Result - Student Management System</title>
    <link rel="stylesheet" href="style.css">
    <script>
        function calculateGrade() {
            var total = parseFloat(document.getElementById('total_marks').value) || 0;
            var obtained = parseFloat(document.getElementById('obtained_marks').value) || 0;
            var gradeInput = document.getElementById('grade');
            
            if(total > 0 && obtained > 0) {
                var percentage = (obtained / total) * 100;
                if(percentage >= 90) gradeInput.value = 'A+';
                else if(percentage >= 80) gradeInput.value = 'A';
                else if(percentage >= 70) gradeInput.value = 'B+';
                else if(percentage >= 60) gradeInput.value = 'B';
                else if(percentage >= 50) gradeInput.value = 'C+';
                else if(percentage >= 40) gradeInput.value = 'C';
                else gradeInput.value = 'F';
            }
        }
    </script>
</head>
<body>
    <div class="app-layout">
        <?php include 'sidebar.php'; ?>

        <main class="main-content">
            <div class="page-header">
                <div>
                    <h1>➕ Add Student Result</h1>
                    <p>Enter examination marks and grades</p>
                </div>
                <a href="view_results.php" class="btn btn-outline">📈 View All Results</a>
            </div>

            <?php if (!empty($success)): ?>
                <div class="alert alert-success">✅ <?php echo $success; ?></div>
            <?php endif; ?>
            <?php if (!empty($error)): ?>
                <div class="alert alert-danger">⚠️ <?php echo $error; ?></div>
            <?php endif; ?>

            <div class="card">
                <form action="add_result.php" method="POST" id="addResultForm">
                    <div class="form-grid">
                        <div class="form-group full-width">
                            <label for="student_id">Select Student</label>
                            <select id="student_id" name="student_id" required>
                                <option value="">-- Select a Student --</option>
                                <?php foreach ($students_list as $s): ?>
                                    <option value="<?php echo $s['id']; ?>">
                                        <?php echo htmlspecialchars($s['name']) . " (" . htmlspecialchars($s['course']) . ")"; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <?php if (empty($students_list)): ?>
                                <small style="color:var(--warning); display:block; margin-top:4px;">No students available. Please add a student first.</small>
                            <?php endif; ?>
                        </div>

                        <div class="form-group full-width">
                            <label for="exam_name">Examination Name</label>
                            <input type="text" id="exam_name" name="exam_name" 
                                   placeholder="e.g. First Semester Final Exam" required>
                        </div>

                        <div class="form-group">
                            <label for="total_marks">Total Marks</label>
                            <input type="number" id="total_marks" name="total_marks" 
                                   step="0.01" min="0" required oninput="calculateGrade()">
                        </div>
                        
                        <div class="form-group">
                            <label for="obtained_marks">Obtained Marks</label>
                            <input type="number" id="obtained_marks" name="obtained_marks" 
                                   step="0.01" min="0" required oninput="calculateGrade()">
                        </div>
                        
                        <div class="form-group">
                            <label for="grade">Grade (Auto-calculated)</label>
                            <input type="text" id="grade" name="grade" readonly required style="background:rgba(255,255,255,0.05); cursor:not-allowed;">
                        </div>

                        <div class="form-actions">
                            <button type="submit" class="btn btn-success">💾 Save Result</button>
                            <button type="reset" class="btn btn-outline">🔄 Clear Form</button>
                        </div>
                    </div>
                </form>
            </div>
        </main>
    </div>
</body>
</html>
<?php pg_close($conn); ?>
