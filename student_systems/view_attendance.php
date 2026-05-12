<?php
// ============================================
// view_attendance.php - Compatibility Redirect
// ============================================
session_start();

if (isset($_SESSION['student_logged_in'])) {
    header("Location: student_attendance.php");
} elseif (isset($_SESSION['teacher_logged_in']) || isset($_SESSION['admin_logged_in'])) {
    header("Location: attendance_report.php");
} else {
    header("Location: login.php");
}
exit();
?>
