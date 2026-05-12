<?php
session_start();
if (!isset($_SESSION['admin_logged_in'])) { header("Location: login.php"); exit(); }
include 'db.php';
if (isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $res = pg_query($conn, "SELECT name FROM teachers WHERE id = $id");
    if ($row = pg_fetch_assoc($res)) {
        $name = $row['name'];
        pg_query($conn, "DELETE FROM teachers WHERE id = $id");
        $admin = $_SESSION['admin_username'];
        pg_query($conn, "INSERT INTO logs (admin_username, action) VALUES ('$admin', 'Deleted teacher: $name')");
    }
}
header("Location: view_teachers.php");
?>
