<?php
include 'db.php';
$res = pg_query($conn, "SELECT username FROM teachers");
while($row = pg_fetch_assoc($res)) echo "Teacher Username: " . $row['username'] . "\n";
pg_close($conn);
?>
