<?php
// sidebar.php
$current_page = basename($_SERVER['PHP_SELF']);

// Determine the dashboard link based on role
$dashboard_link = 'dashboard.php';
if (isset($_SESSION['teacher_logged_in'])) {
    $dashboard_link = 'teacher_dashboard.php';
} elseif (isset($_SESSION['student_logged_in'])) {
    $dashboard_link = 'student_dashboard.php';
}
?>
<aside class="sidebar">
    <div class="sidebar-brand">
        <div class="brand-icon">🎓</div>
        <div>
            <h2>StudentMS</h2>
            <span>Management System</span>
        </div>
    </div>

    <nav class="sidebar-nav">
        <a href="<?php echo $dashboard_link; ?>" class="nav-link <?php echo ($current_page == $dashboard_link) ? 'active' : ''; ?>">
            <span class="nav-icon">📊</span> Dashboard
        </a>

        <?php if (!isset($_SESSION['student_logged_in'])): ?>
        <a href="performance_prediction.php" class="nav-link <?php echo $current_page == 'performance_prediction.php' ? 'active' : ''; ?>">
            <span class="nav-icon">🤖</span> AI Prediction
        </a>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['admin_logged_in'])): ?>
        <div class="nav-section">Students</div>
        <a href="view_students.php" class="nav-link <?php echo ($current_page == 'view_students.php' || $current_page == 'edit_student.php' || $current_page == 'delete_student.php') ? 'active' : ''; ?>">
            <span class="nav-icon">👥</span> View Students
        </a>
        <a href="add_student.php" class="nav-link <?php echo $current_page == 'add_student.php' ? 'active' : ''; ?>">
            <span class="nav-icon">➕</span> Add Student
        </a>

        <div class="nav-section">Courses</div>
        <a href="view_courses.php" class="nav-link <?php echo ($current_page == 'view_courses.php' || $current_page == 'edit_course.php') ? 'active' : ''; ?>">
            <span class="nav-icon">📚</span> View Courses
        </a>
        <a href="add_course.php" class="nav-link <?php echo $current_page == 'add_course.php' ? 'active' : ''; ?>">
            <span class="nav-icon">➕</span> Add Course
        </a>

        <div class="nav-section">Results</div>
        <a href="view_results.php" class="nav-link <?php echo ($current_page == 'view_results.php' || $current_page == 'edit_result.php') ? 'active' : ''; ?>">
            <span class="nav-icon">📈</span> View Results
        </a>
        <a href="add_result.php" class="nav-link <?php echo $current_page == 'add_result.php' ? 'active' : ''; ?>">
            <span class="nav-icon">➕</span> Add Result
        </a>

        <div class="nav-section">Sports</div>
        <a href="view_sports.php" class="nav-link <?php echo ($current_page == 'view_sports.php' || $current_page == 'edit_sport.php') ? 'active' : ''; ?>">
            <span class="nav-icon">🏅</span> View Sports
        </a>
        <a href="add_sport.php" class="nav-link <?php echo $current_page == 'add_sport.php' ? 'active' : ''; ?>">
            <span class="nav-icon">➕</span> Add Sport
        </a>

        <div class="nav-section">Attendance</div>
        <a href="mark_attendance.php" class="nav-link <?php echo $current_page == 'mark_attendance.php' ? 'active' : ''; ?>">
            <span class="nav-icon">📅</span> Mark Attendance
        </a>
        <a href="attendance_report.php" class="nav-link <?php echo $current_page == 'attendance_report.php' ? 'active' : ''; ?>">
            <span class="nav-icon">📊</span> Attendance Report
        </a>

        <div class="nav-section">Teachers</div>
        <a href="view_teachers.php" class="nav-link <?php echo ($current_page == 'view_teachers.php' || $current_page == 'add_teacher.php') ? 'active' : ''; ?>">
            <span class="nav-icon">👨‍🏫</span> View Teachers
        </a>
        <a href="assign_subject.php" class="nav-link <?php echo $current_page == 'assign_subject.php' ? 'active' : ''; ?>">
            <span class="nav-icon">🔗</span> Assign Subjects
        </a>

        <div class="nav-section">Subjects</div>
        <a href="view_subjects.php" class="nav-link <?php echo ($current_page == 'view_subjects.php' || $current_page == 'add_subject.php') ? 'active' : ''; ?>">
            <span class="nav-icon">📖</span> View Subjects
        </a>
        <a href="add_subject.php" class="nav-link <?php echo $current_page == 'add_subject.php' ? 'active' : ''; ?>">
            <span class="nav-icon">➕</span> Add Subject
        </a>

        <div class="nav-section">Class Routine</div>
        <a href="view_routine.php" class="nav-link <?php echo ($current_page == 'manage_routine.php' || $current_page == 'view_routine.php') ? 'active' : ''; ?>">
            <span class="nav-icon">🗓️</span> Manage Routine
        </a>

        <div class="nav-section">Notices</div>
        <a href="manage_notices.php" class="nav-link <?php echo $current_page == 'manage_notices.php' ? 'active' : ''; ?>">
            <span class="nav-icon">📢</span> Send Notices
        </a>

        <div class="nav-section">Library</div>
        <a href="manage_books.php" class="nav-link <?php echo ($current_page == 'manage_books.php' || $current_page == 'add_book.php') ? 'active' : ''; ?>">
            <span class="nav-icon">📚</span> Manage Books
        </a>
        <a href="issue_book.php" class="nav-link <?php echo ($current_page == 'issue_book.php' || $current_page == 'view_library.php') ? 'active' : ''; ?>">
            <span class="nav-icon">📖</span> Issue/Return
        </a>

        <div class="nav-section">Administration</div>
        <a href="view_admins.php" class="nav-link <?php echo ($current_page == 'view_admins.php' || $current_page == 'add_admin.php') ? 'active' : ''; ?>">
            <span class="nav-icon">🔐</span> Admins
        </a>
        <a href="view_logs.php" class="nav-link <?php echo $current_page == 'view_logs.php' ? 'active' : ''; ?>">
            <span class="nav-icon">📝</span> Logs
        </a>
        <?php endif; ?>

        <?php if (isset($_SESSION['teacher_logged_in'])): ?>
        <div class="nav-section">Teaching</div>
        <a href="teacher_subjects.php" class="nav-link <?php echo $current_page == 'teacher_subjects.php' ? 'active' : ''; ?>">
            <span class="nav-icon">📖</span> My Subjects
        </a>
        <a href="add_student.php" class="nav-link <?php echo $current_page == 'add_student.php' ? 'active' : ''; ?>">
            <span class="nav-icon">➕</span> Add Student
        </a>
        <a href="mark_attendance.php" class="nav-link <?php echo $current_page == 'mark_attendance.php' ? 'active' : ''; ?>">
            <span class="nav-icon">📅</span> Student Attendance
        </a>
        <a href="add_result.php" class="nav-link <?php echo $current_page == 'add_result.php' ? 'active' : ''; ?>">
            <span class="nav-icon">📈</span> Add Results
        </a>
        <a href="view_routine.php" class="nav-link <?php echo $current_page == 'view_routine.php' ? 'active' : ''; ?>">
            <span class="nav-icon">🗓️</span> Class Routine
        </a>
        <a href="manage_notices.php" class="nav-link <?php echo $current_page == 'manage_notices.php' ? 'active' : ''; ?>">
            <span class="nav-icon">📢</span> Notice Board
        </a>
        <?php endif; ?>

        <?php if (isset($_SESSION['student_logged_in'])): ?>
        <div class="nav-section">Student Portal</div>
        <a href="student_results.php" class="nav-link <?php echo $current_page == 'student_results.php' ? 'active' : ''; ?>">
            <span class="nav-icon">📈</span> My Results
        </a>
        <a href="student_attendance.php" class="nav-link <?php echo $current_page == 'student_attendance.php' ? 'active' : ''; ?>">
            <span class="nav-icon">📅</span> My Attendance
        </a>
        <a href="student_notices.php" class="nav-link <?php echo $current_page == 'student_notices.php' ? 'active' : ''; ?>">
            <span class="nav-icon">📢</span> Notice Board
        </a>
        <a href="student_teachers.php" class="nav-link <?php echo $current_page == 'student_teachers.php' ? 'active' : ''; ?>">
            <span class="nav-icon">👨‍🏫</span> Faculty Info
        </a>
        <a href="view_routine.php" class="nav-link <?php echo $current_page == 'view_routine.php' ? 'active' : ''; ?>">
            <span class="nav-icon">🗓️</span> Class Routine
        </a>
        <?php endif; ?>

    </nav>

    <div class="sidebar-footer">
        <a href="logout.php" class="nav-link" style="color:var(--danger);">
            <span class="nav-icon">🚪</span> Logout
        </a>
    </div>
</aside>

