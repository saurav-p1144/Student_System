<?php
// ============================================
// api.php - Mobile App Integration API
// ============================================
// Provides JSON data for mobile applications.

header('Content-Type: application/json');
include 'db.php';

$action = isset($_GET['action']) ? $_GET['action'] : '';
$response = ['status' => 'error', 'message' => 'Invalid action'];

switch ($action) {
    case 'get_students':
        $query = "SELECT student_reg_id, name, email, course, semester FROM students";
        $res = pg_query($conn, $query);
        $data = [];
        while ($row = pg_fetch_assoc($res)) { $data[] = $row; }
        $response = ['status' => 'success', 'data' => $data];
        break;

    case 'get_notices':
        $query = "SELECT title, content, notice_type, created_at FROM notices ORDER BY id DESC LIMIT 10";
        $res = pg_query($conn, $query);
        $data = [];
        while ($row = pg_fetch_assoc($res)) { $data[] = $row; }
        $response = ['status' => 'success', 'data' => $data];
        break;

    case 'get_results':
        $student_id = isset($_GET['student_id']) ? intval($_GET['student_id']) : 0;
        if ($student_id > 0) {
            $query = "SELECT exam_name, total_marks, obtained_marks, grade, status FROM results WHERE student_id = $student_id";
            $res = pg_query($conn, $query);
            $data = [];
            while ($row = pg_fetch_assoc($res)) { $data[] = $row; }
            $response = ['status' => 'success', 'data' => $data];
        } else {
            $response = ['status' => 'error', 'message' => 'Student ID required'];
        }
        break;

    case 'get_stats':
        $students = pg_fetch_assoc(pg_query($conn, "SELECT COUNT(*) FROM students"))['count'];
        $teachers = pg_fetch_assoc(pg_query($conn, "SELECT COUNT(*) FROM teachers"))['count'];
        $courses = pg_fetch_assoc(pg_query($conn, "SELECT COUNT(*) FROM courses"))['count'];
        $response = [
            'status' => 'success', 
            'data' => [
                'total_students' => $students,
                'total_teachers' => $teachers,
                'total_courses' => $courses
            ]
        ];
        break;
}

echo json_encode($response);
pg_close($conn);
?>
