<?php
session_start();

if (!isset($_SESSION['admin_logged_in']) && !isset($_SESSION['teacher_logged_in'])) {
    header("Location: login.php");
    exit();
}

include 'db.php';

// Fetch students with their results and attendance stats
$query = "SELECT s.id, s.name, s.student_reg_id, s.course,
          (SELECT AVG((obtained_marks/total_marks)*100) FROM results WHERE student_id = s.id) as avg_marks,
          (SELECT COUNT(*) FROM attendance WHERE student_id = s.id AND status = 'Present') as present_days,
          (SELECT COUNT(*) FROM attendance WHERE student_id = s.id) as total_days
          FROM students s
          ORDER BY s.name ASC";
$result = pg_query($conn, $query);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AI Performance Prediction - Student Management System</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .prediction-badge { padding: 4px 10px; border-radius: 20px; font-weight: bold; font-size: 0.8em; }
        .pred-Excellent { background: #dcfce7; color: #166534; }
        .pred-Good { background: #e0f2fe; color: #075985; }
        .pred-Average { background: #fef9c3; color: #854d0e; }
        .pred-Risk { background: #fee2e2; color: #991b1b; }
        .ai-insight { font-size: 0.85em; color: #666; font-style: italic; margin-top: 5px; display: block; }
    </style>
</head>
<body>
    <div class="app-layout">
        <?php include 'sidebar.php'; ?>

        <main class="main-content">
            <div class="page-header">
                <div>
                    <h1>🤖 AI-Based Performance Prediction</h1>
                    <p>Smart analytics to predict student success and identify at-risk students</p>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h2>📊 Prediction Model: [Attendance (40%) + Academics (60%)]</h2>
                </div>
                <div class="table-wrapper">
                    <table>
                        <thead>
                            <tr>
                                <th>Student</th>
                                <th>Avg. Marks</th>
                                <th>Attendance</th>
                                <th>Predicted Score</th>
                                <th>AI Status</th>
                                <th>AI Insight</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($row = pg_fetch_assoc($result)): 
                                $avg_marks = $row['avg_marks'] ? round($row['avg_marks'], 2) : 0;
                                $attendance_pct = ($row['total_days'] > 0) ? ($row['present_days'] / $row['total_days']) * 100 : 0;
                                
                                // Simple "AI" Prediction Logic
                                $predicted_score = ($attendance_pct * 0.4) + ($avg_marks * 0.6);
                                
                                $status = "Average";
                                $insight = "Steady performance, room for improvement.";
                                
                                if ($predicted_score >= 85) {
                                    $status = "Excellent";
                                    $insight = "Likely to top the class. Consistent and dedicated.";
                                } elseif ($predicted_score >= 70) {
                                    $status = "Good";
                                    $insight = "Healthy performance, maintaining good standards.";
                                } elseif ($predicted_score < 40 || ($avg_marks < 40 && $attendance_pct < 50)) {
                                    $status = "Risk";
                                    $insight = "HIGH RISK! Urgent intervention required for both grades and attendance.";
                                }
                            ?>
                                <tr>
                                    <td>
                                        <strong><?php echo htmlspecialchars($row['name']); ?></strong><br>
                                        <small><?php echo htmlspecialchars($row['student_reg_id']); ?></small>
                                    </td>
                                    <td><?php echo $avg_marks; ?>%</td>
                                    <td><?php echo round($attendance_pct, 1); ?>%</td>
                                    <td>
                                        <div style="width: 100px; background: #eee; height: 8px; border-radius: 4px; margin-top: 5px;">
                                            <div style="width: <?php echo $predicted_score; ?>%; background: var(--primary); height: 100%; border-radius: 4px;"></div>
                                        </div>
                                        <small><?php echo round($predicted_score, 1); ?>% Probability</small>
                                    </td>
                                    <td>
                                        <span class="prediction-badge pred-<?php echo $status; ?>"><?php echo $status; ?></span>
                                    </td>
                                    <td>
                                        <span class="ai-insight"><?php echo $insight; ?></span>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>
</body>
</html>
<?php pg_close($conn); ?>
