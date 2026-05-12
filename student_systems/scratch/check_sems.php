<?php
include 'db.php';
$res = pg_query($conn, 'SELECT DISTINCT semester FROM students');
while($r = pg_fetch_assoc($res)) {
    echo "[" . ($r['semester'] ?? 'NULL') . "]\n";
}
pg_close($conn);
?>
