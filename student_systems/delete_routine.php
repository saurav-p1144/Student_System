<?php
session_start();
if (!isset($_SESSION['admin_logged_in'])) { header("Location: login.php"); exit(); }
include 'db.php';
if (isset($_GET['id'])) {
    $id = intval($_GET['id']);
    pg_query($conn, "DELETE FROM routines WHERE id = $id");
}
header("Location: manage_routine.php");
?>
