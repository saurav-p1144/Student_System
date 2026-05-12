<?php
include 'db.php';
echo "--- STUDENTS ---\n";
$res = pg_query($conn, "SELECT id, name, email FROM students");
while($row = pg_fetch_assoc($res)) {
    echo "ID: {$row['id']} | Name: {$row['name']} | Email: {$row['email']}\n";
}

echo "\n--- RESULTS ---\n";
$res = pg_query($conn, "SELECT * FROM results");
while($row = pg_fetch_assoc($res)) {
    echo "Student ID: {$row['student_id']} | Exam: {$row['exam_name']} | Marks: {$row['obtained_marks']}\n";
}

pg_close($conn);
?>
