<?php
session_start();

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: login.php");
    exit();
}

include 'db.php';

$success = "";
$error = "";

if (!isset($_GET['id'])) {
    header("Location: view_teachers.php");
    exit();
}

$id = intval($_GET['id']);

// Fetch teacher details
$query = "SELECT * FROM teachers WHERE id = $id";
$result = pg_query($conn, $query);
if (pg_num_rows($result) != 1) {
    header("Location: view_teachers.php");
    exit();
}
$teacher = pg_fetch_assoc($result);

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name = pg_escape_string($conn, trim($_POST['name']));
    $email = pg_escape_string($conn, trim($_POST['email']));
    $phone = pg_escape_string($conn, trim($_POST['phone']));
    $specialization = pg_escape_string($conn, trim($_POST['specialization']));
    $username = pg_escape_string($conn, trim($_POST['username']));

    if (empty($name) || empty($email) || empty($phone) || empty($username)) {
        $error = "All mandatory fields are required.";
    } else {
        // Update teacher query (excluding password unless provided)
        if (!empty($_POST['password'])) {
            $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
            $query = "UPDATE teachers SET name='$name', email='$email', phone='$phone', 
                      specialization='$specialization', username='$username', password='$password' 
                      WHERE id = $id";
        } else {
            $query = "UPDATE teachers SET name='$name', email='$email', phone='$phone', 
                      specialization='$specialization', username='$username' 
                      WHERE id = $id";
        }
        
        $result = @pg_query($conn, $query);

        if ($result) {
            $success = "Teacher updated successfully!";
            // Refresh data
            $teacher['name'] = $name;
            $teacher['email'] = $email;
            $teacher['phone'] = $phone;
            $teacher['specialization'] = $specialization;
            $teacher['username'] = $username;
            
            // Log action
            $admin_user = pg_escape_string($conn, $_SESSION['admin_username']);
            pg_query($conn, "INSERT INTO logs (admin_username, action) VALUES ('$admin_user', 'Updated teacher: $name')");
        } else {
            $error = "Failed to update teacher. Email or username might be in use.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Teacher - Student Management System</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="app-layout">
        <?php include 'sidebar.php'; ?>

        <main class="main-content">
            <div class="page-header">
                <div>
                    <h1>✏️ Edit Teacher</h1>
                    <p>Modify profile for <strong><?php echo htmlspecialchars($teacher['name']); ?></strong></p>
                </div>
                <a href="view_teachers.php" class="btn btn-outline">👨‍🏫 Back to List</a>
            </div>

            <?php if (!empty($success)): ?>
                <div class="alert alert-success">✅ <?php echo $success; ?></div>
            <?php endif; ?>
            <?php if (!empty($error)): ?>
                <div class="alert alert-danger">⚠️ <?php echo $error; ?></div>
            <?php endif; ?>

            <div class="card">
                <form action="edit_teacher.php?id=<?php echo $id; ?>" method="POST">
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="name">Full Name *</label>
                            <input type="text" id="name" name="name" value="<?php echo htmlspecialchars($teacher['name']); ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="email">Email Address *</label>
                            <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($teacher['email']); ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="phone">Phone Number *</label>
                            <input type="text" id="phone" name="phone" value="<?php echo htmlspecialchars($teacher['phone']); ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="specialization">Specialization / Department</label>
                            <input type="text" id="specialization" name="specialization" value="<?php echo htmlspecialchars($teacher['specialization']); ?>">
                        </div>
                        <div class="form-group">
                            <label for="username">Login Username *</label>
                            <input type="text" id="username" name="username" value="<?php echo htmlspecialchars($teacher['username']); ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="password">New Password (Leave blank to keep current)</label>
                            <input type="password" id="password" name="password" placeholder="Enter new password">
                        </div>
                        
                        <div class="form-actions full-width">
                            <button type="submit" class="btn btn-primary">💾 Update Teacher Record</button>
                        </div>
                    </div>
                </form>
            </div>
        </main>
    </div>
</body>
</html>
<?php pg_close($conn); ?>
