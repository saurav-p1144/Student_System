<?php
session_start();

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: login.php");
    exit();
}

include 'db.php';

$success = "";
$error = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name = pg_escape_string($conn, trim($_POST['name']));
    $email = pg_escape_string($conn, trim($_POST['email']));
    $phone = pg_escape_string($conn, trim($_POST['phone']));
    $specialization = pg_escape_string($conn, trim($_POST['specialization']));
    $username = pg_escape_string($conn, trim($_POST['username']));
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);

    if (empty($name) || empty($email) || empty($phone) || empty($username) || empty($_POST['password'])) {
        $error = "All mandatory fields are required.";
    } else {
        $query = "INSERT INTO teachers (name, email, phone, specialization, username, password) 
                  VALUES ('$name', '$email', '$phone', '$specialization', '$username', '$password')";
        $result = @pg_query($conn, $query);

        if ($result) {
            $success = "Teacher added successfully!";
            // Log action
            $admin_user = pg_escape_string($conn, $_SESSION['admin_username']);
            pg_query($conn, "INSERT INTO logs (admin_username, action) VALUES ('$admin_user', 'Added teacher: $name')");
        } else {
            $error = "Failed to add teacher. The email or username might already be in use.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Teacher - Student Management System</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="app-layout">
        <?php include 'sidebar.php'; ?>

        <main class="main-content">
            <div class="page-header">
                <div>
                    <h1>➕ Add New Teacher</h1>
                    <p>Create a teacher profile and login credentials</p>
                </div>
                <a href="view_teachers.php" class="btn btn-outline">👨‍🏫 View All Teachers</a>
            </div>

            <?php if (!empty($success)): ?>
                <div class="alert alert-success">✅ <?php echo $success; ?></div>
            <?php endif; ?>
            <?php if (!empty($error)): ?>
                <div class="alert alert-danger">⚠️ <?php echo $error; ?></div>
            <?php endif; ?>

            <div class="card">
                <form action="add_teacher.php" method="POST">
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="name">Full Name *</label>
                            <input type="text" id="name" name="name" placeholder="Enter teacher name" required>
                        </div>
                        <div class="form-group">
                            <label for="email">Email Address *</label>
                            <input type="email" id="email" name="email" placeholder="email@example.com" required>
                        </div>
                        <div class="form-group">
                            <label for="phone">Phone Number *</label>
                            <input type="text" id="phone" name="phone" placeholder="98XXXXXXXX" required>
                        </div>
                        <div class="form-group">
                            <label for="specialization">Specialization / Department</label>
                            <input type="text" id="specialization" name="specialization" placeholder="e.g. Mathematics, CS">
                        </div>
                        <div class="form-group">
                            <label for="username">Login Username *</label>
                            <input type="text" id="username" name="username" placeholder="Choose a username" required>
                        </div>
                        <div class="form-group">
                            <label for="password">Login Password *</label>
                            <input type="password" id="password" name="password" placeholder="Set a password" required>
                        </div>
                        
                        <div class="form-actions full-width">
                            <button type="submit" class="btn btn-success">💾 Save Teacher Record</button>
                            <button type="reset" class="btn btn-outline">🔄 Clear</button>
                        </div>
                    </div>
                </form>
            </div>
        </main>
    </div>
</body>
</html>
<?php pg_close($conn); ?>
