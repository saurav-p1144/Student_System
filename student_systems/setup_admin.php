<?php
// ============================================
// setup_admin.php - One-time Admin Setup
// ============================================
// Run this file ONCE in your browser to create the admin user.
// URL: http://localhost/student_systems/setup_admin.php
// After running, DELETE this file for security.

// Include database connection
include 'db.php';

// Admin credentials
$username = "admin";
$plain_password = "admin123";

// Hash the password securely using PHP's built-in function
$hashed_password = password_hash($plain_password, PASSWORD_DEFAULT);

// Check if admin already exists
$check = pg_query($conn, "SELECT id FROM admins WHERE username = '$username'");

if (pg_num_rows($check) > 0) {
    echo "<h2>⚠️ Admin user already exists!</h2>";
    echo "<p>Username: <strong>$username</strong></p>";
    echo "<p>Password: <strong>$plain_password</strong></p>";
    echo "<p><a href='login.php'>Go to Login Page</a></p>";
} else {
    // Insert the admin user
    $query = "INSERT INTO admins (username, password) VALUES ('$username', '$hashed_password')";
    $result = pg_query($conn, $query);

    if ($result) {
        echo "<h2>✅ Admin user created successfully!</h2>";
        echo "<p>Username: <strong>$username</strong></p>";
        echo "<p>Password: <strong>$plain_password</strong></p>";
        echo "<p><strong>⚠️ Delete this file (setup_admin.php) after use for security!</strong></p>";
        echo "<p><a href='login.php'>Go to Login Page</a></p>";
    } else {
        echo "<h2>❌ Error creating admin user.</h2>";
        echo "<p>Make sure the 'admins' table exists in your database.</p>";
    }
}

// Close connection
pg_close($conn);
?>
