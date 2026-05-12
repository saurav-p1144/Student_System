<?php
// ============================================
// login.php - Login Page
// ============================================
// Handles admin, teacher, and student authentication.

session_start();

// If user is already logged in, redirect to respective dashboard
if (isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true) {
    header("Location: dashboard.php");
    exit();
}
if (isset($_SESSION['teacher_logged_in']) && $_SESSION['teacher_logged_in'] === true) {
    header("Location: teacher_dashboard.php");
    exit();
}
if (isset($_SESSION['student_logged_in']) && $_SESSION['student_logged_in'] === true) {
    header("Location: student_dashboard.php");
    exit();
}

// Include database connection
include 'db.php';

$error = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $username = trim($_POST['username']);
    $password = trim($_POST['password']);
    $role = $_POST['role'] ?? 'admin';

    if (empty($username) || empty($password)) {
        $error = "Please enter both username and password.";
    } else {
        $username = pg_escape_string($conn, $username);

        if ($role == 'admin') {
            $query = "SELECT * FROM admins WHERE username = '$username'";
            $result = pg_query($conn, $query);
            if ($result && pg_num_rows($result) == 1) {
                $user = pg_fetch_assoc($result);
                if (password_verify($password, $user['password'])) {
                    $_SESSION['admin_logged_in'] = true;
                    $_SESSION['admin_username'] = $user['username'];
                    header("Location: dashboard.php");
                    exit();
                } else { $error = "Invalid admin password."; }
            } else { $error = "Admin account not found."; }
        } elseif ($role == 'teacher') {
            $query = "SELECT * FROM teachers WHERE username = '$username'";
            $result = pg_query($conn, $query);
            if ($result && pg_num_rows($result) == 1) {
                $user = pg_fetch_assoc($result);
                if (password_verify($password, $user['password'])) {
                    $_SESSION['teacher_logged_in'] = true;
                    $_SESSION['teacher_username'] = $user['username'];
                    $_SESSION['teacher_id'] = $user['id'];
                    $_SESSION['teacher_name'] = $user['name'];
                    header("Location: teacher_dashboard.php");
                    exit();
                } else { $error = "Invalid teacher password."; }
            } else { $error = "Teacher account not found."; }
        } elseif ($role == 'student') {
            // Students use email as username
            $query = "SELECT * FROM students WHERE email = '$username'";
            $result = pg_query($conn, $query);
            if ($result && pg_num_rows($result) == 1) {
                $user = pg_fetch_assoc($result);
                if (password_verify($password, $user['password'])) {
                    $_SESSION['student_logged_in'] = true;
                    $_SESSION['student_email'] = $user['email'];
                    $_SESSION['student_id'] = $user['id'];
                    $_SESSION['student_name'] = $user['name'];
                    header("Location: student_dashboard.php");
                    exit();
                } else { $error = "Invalid student password."; }
            } else { $error = "Student account not found (use your email)."; }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Student Management System</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="login-wrapper">
        <div class="login-card">
            <div class="logo">
                <div class="icon">🎓</div>
                <h1>Student Manager</h1>
                <p>Sign in to your account</p>
            </div>

            <?php if (!empty($error)): ?>
                <div class="alert alert-danger">⚠️ <?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <form action="login.php" method="POST" id="loginForm">
                <div class="form-group">
                    <label>Sign in as:</label>
                    <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 10px; margin-top: 5px;">
                        <label class="radio-label">
                            <input type="radio" name="role" value="admin" checked> Admin
                        </label>
                        <label class="radio-label">
                            <input type="radio" name="role" value="teacher"> Teacher
                        </label>
                        <label class="radio-label">
                            <input type="radio" name="role" value="student"> Student
                        </label>
                    </div>
                </div>

                <div class="form-group">
                    <label for="username">Username / Email</label>
                    <input type="text" id="username" name="username" 
                           placeholder="Enter username or email" 
                           value="<?php echo isset($username) ? htmlspecialchars($username) : ''; ?>"
                           required>
                    <small style="color: var(--text-muted); font-size: 11px;">Students: use your registered email</small>
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" 
                           placeholder="Enter your password" required>
                </div>

                <button type="submit" class="btn btn-primary btn-full" style="margin-top: 10px;">
                    <i class="fas fa-sign-in-alt"></i> Sign In
                </button>
            </form>

            <div style="margin-top: 24px; padding-top: 20px; border-top: 1px solid var(--border-color); font-size: 13px; color: var(--text-muted);">
                <p><strong>Admin Default:</strong> admin / admin123</p>
                <p><strong>Student Default:</strong> email / student123</p>
            </div>
        </div>
    </div>

    <style>
        .radio-label {
            display: flex;
            align-items: center;
            gap: 6px;
            cursor: pointer;
            padding: 10px;
            background: var(--bg-input);
            border: 1px solid var(--border-color);
            border-radius: var(--radius-sm);
            font-size: 13px;
            transition: var(--transition);
        }
        .radio-label:has(input:checked) {
            border-color: var(--primary);
            background: rgba(99, 102, 241, 0.05);
            color: var(--primary-light);
        }
        .radio-label input {
            accent-color: var(--primary);
        }
    </style>

    <script>
        document.getElementById('loginForm').addEventListener('submit', function(e) {
            var username = document.getElementById('username').value.trim();
            var password = document.getElementById('password').value.trim();
            if (username === '' || password === '') {
                e.preventDefault();
                alert('Please fill in all fields.');
            }
        });
    </script>
</body>
</html>

