<?php
include 'db.php';
$tables = ['attendance', 'routines', 'books', 'notices', 'students', 'subjects'];
foreach ($tables as $table) {
    echo "\n--- $table structure ---\n";
    $res = pg_query($conn, "SELECT column_name FROM information_schema.columns WHERE table_name = '$table'");
    if ($res) {
        while($row = pg_fetch_assoc($res)) echo $row['column_name'] . "\n";
    } else {
        echo "Table $table not found.\n";
    }
}
pg_close($conn);
?>
