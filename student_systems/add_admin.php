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
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    if (empty($username) || empty($password) || empty($confirm_password)) {
        $error = "All fields are required.";
    } elseif ($password !== $confirm_password) {
        $error = "Passwords do not match.";
    } else {
        $username = pg_escape_string($conn, $username);
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);

        // Check if user exists
        $check_query = "SELECT * FROM admins WHERE username = '$username'";
        $check_result = pg_query($conn, $check_query);

        if (pg_num_rows($check_result) > 0) {
            $error = "Username already exists. Please choose another.";
        } else {
            $query = "INSERT INTO admins (username, password) VALUES ('$username', '$hashed_password')";
            $result = @pg_query($conn, $query);

            if ($result) {
                $success = "Admin added successfully!";
                
                // Log action
                $admin_user = pg_escape_string($conn, $_SESSION['admin_username']);
                pg_query($conn, "INSERT INTO logs (admin_username, action) VALUES ('$admin_user', 'Added new admin: $username')");

                $username = "";
            } else {
                $error = "Failed to add admin. Please try again.";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Admin - Student Management System</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="app-layout">
        <?php include 'sidebar.php'; ?>

        <main class="main-content">
            <div class="page-header">
                <div>
                    <h1>➕ Add New Admin</h1>
                    <p>Create a new administrator account</p>
                </div>
                <a href="view_admins.php" class="btn btn-outline">🔐 View All Admins</a>
            </div>

            <?php if (!empty($success)): ?>
                <div class="alert alert-success">✅ <?php echo $success; ?></div>
            <?php endif; ?>
            <?php if (!empty($error)): ?>
                <div class="alert alert-danger">⚠️ <?php echo $error; ?></div>
            <?php endif; ?>

            <div class="card">
                <form action="add_admin.php" method="POST" id="addAdminForm">
                    <div class="form-grid">
                        <div class="form-group full-width">
                            <label for="username">Username</label>
                            <input type="text" id="username" name="username" 
                                   placeholder="e.g. jdoe_admin"
                                   value="<?php echo isset($username) ? htmlspecialchars($username) : ''; ?>" required>
                        </div>

                        <div class="form-group">
                            <label for="password">Password</label>
                            <input type="password" id="password" name="password" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="confirm_password">Confirm Password</label>
                            <input type="password" id="confirm_password" name="confirm_password" required>
                        </div>

                        <div class="form-actions">
                            <button type="submit" class="btn btn-success">💾 Save Admin</button>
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
