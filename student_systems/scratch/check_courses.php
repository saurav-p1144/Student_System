<?php
include 'db.php';
echo "--- COURSES ---\n";
$res = pg_query($conn, 'SELECT id, course_name FROM courses');
while($r = pg_fetch_assoc($res)) echo "[{$r['id']}] {$r['course_name']}\n";

echo "\n--- STUDENTS COURSE VALUES ---\n";
$res = pg_query($conn, 'SELECT DISTINCT course FROM students');
while($r = pg_fetch_assoc($res)) echo "[{$r['course']}]\n";
pg_close($conn);
?>
