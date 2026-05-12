<?php
// ============================================
// db.php - Database Connection File
// ============================================
// This file connects to PostgreSQL using pg_connect.
// Include this file in every page that needs database access.

// Cloud Database Configuration (e.g., Supabase, Heroku, AWS RDS)
// To use a cloud DB, replace the parameters below with your cloud credentials:
// $host = "your-cloud-host.com";
// $port = "5432";
// $dbname = "your_db_name";
// $user = "your_cloud_user";
// $password = "your_cloud_password";
// $connection_string = "host=$host port=$port dbname=$dbname user=$user password=$password sslmode=require";

// Database configuration
$host = "localhost";       // Database host (localhost for XAMPP)
$port = "5432";            // PostgreSQL default port
$dbname = "student_db";    // Database name
$user = "postgres";        // PostgreSQL username
$password = "saurav1234";            // PostgreSQL password (set your password here)

// Build the connection string
$connection_string = "host=$host port=$port dbname=$dbname user=$user password=$password";

// Attempt to connect to PostgreSQL
$conn = pg_connect($connection_string);

// Check if connection was successful
if (!$conn) {
    // If connection fails, show an error message and stop
    die("❌ Database connection failed! Please check your PostgreSQL settings.");
}

// If we reach here, connection is successful
// Uncomment the line below for debugging:
// echo "✅ Connected to database successfully!";
?>
