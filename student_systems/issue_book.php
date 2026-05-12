<?php
session_start();

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: login.php");
    exit();
}

include 'db.php';

$success = "";
$error = "";
$daily_fine_rate = 10; // 10 units per day late

// Handle Issue Book
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['issue_book'])) {
    $book_id = intval($_POST['book_id']);
    $student_id = intval($_POST['student_id']);
    $issue_date = $_POST['issue_date'];
    $due_date = $_POST['due_date'];

    // Check availability
    $check_res = pg_query($conn, "SELECT available_quantity FROM books WHERE id = $book_id");
    $book_data = pg_fetch_assoc($check_res);

    if ($book_data['available_quantity'] <= 0) {
        $error = "Sorry, this book is currently out of stock.";
    } else {
        pg_query($conn, "BEGIN");
        $q1 = pg_query($conn, "INSERT INTO library_transactions (book_id, student_id, issue_date, due_date) VALUES ($book_id, $student_id, '$issue_date', '$due_date')");
        $q2 = pg_query($conn, "UPDATE books SET available_quantity = available_quantity - 1 WHERE id = $book_id");
        
        if ($q1 && $q2) {
            pg_query($conn, "COMMIT");
            $success = "Book issued successfully!";
        } else {
            pg_query($conn, "ROLLBACK");
            $error = "Failed to issue book.";
        }
    }
}

// Handle Return Book
if (isset($_GET['return_id'])) {
    $trans_id = intval($_GET['return_id']);
    $return_date = date('Y-m-d');

    // Calculate fine
    $trans_res = pg_query($conn, "SELECT * FROM library_transactions WHERE id = $trans_id");
    $trans = pg_fetch_assoc($trans_res);
    $due_date = $trans['due_date'];
    $book_id = $trans['book_id'];

    $fine = 0;
    if ($return_date > $due_date) {
        $days_late = (strtotime($return_date) - strtotime($due_date)) / (60 * 60 * 24);
        $fine = $days_late * $daily_fine_rate;
    }

    pg_query($conn, "BEGIN");
    $q1 = pg_query($conn, "UPDATE library_transactions SET return_date = '$return_date', fine_amount = $fine, status = 'Returned' WHERE id = $trans_id");
    $q2 = pg_query($conn, "UPDATE books SET available_quantity = available_quantity + 1 WHERE id = $book_id");

    if ($q1 && $q2) {
        pg_query($conn, "COMMIT");
        $success = "Book returned. Fine calculated: " . number_format($fine, 2);
    } else {
        pg_query($conn, "ROLLBACK");
        $error = "Failed to return book.";
    }
}

// Fetch data for dropdowns
$books_list = pg_query($conn, "SELECT id, title FROM books WHERE available_quantity > 0 ORDER BY title ASC");
$students_list = pg_query($conn, "SELECT id, name, student_reg_id FROM students ORDER BY name ASC");

// Fetch active transactions
$active_trans_query = "SELECT lt.*, b.title as book_title, s.name as student_name, s.student_reg_id 
                       FROM library_transactions lt
                       JOIN books b ON lt.book_id = b.id
                       JOIN students s ON lt.student_id = s.id
                       WHERE lt.status = 'Issued'
                       ORDER BY lt.due_date ASC";
$active_result = pg_query($conn, $active_trans_query);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Issue/Return - Student Management System</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="app-layout">
        <?php include 'sidebar.php'; ?>

        <main class="main-content">
            <div class="page-header">
                <div>
                    <h1>📖 Library Transactions</h1>
                    <p>Issue books and handle returns with automated fines</p>
                </div>
            </div>

            <?php if (!empty($success)): ?>
                <div class="alert alert-success">✅ <?php echo $success; ?></div>
            <?php endif; ?>
            <?php if (!empty($error)): ?>
                <div class="alert alert-danger">⚠️ <?php echo $error; ?></div>
            <?php endif; ?>

            <div class="card" style="margin-bottom: 30px;">
                <div class="card-header"><h2>📖 Issue New Book</h2></div>
                <form action="issue_book.php" method="POST">
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="book_id">Select Book</label>
                            <select id="book_id" name="book_id" required>
                                <option value="">-- Choose Available Book --</option>
                                <?php while ($b = pg_fetch_assoc($books_list)): ?>
                                    <option value="<?php echo $b['id']; ?>"><?php echo htmlspecialchars($b['title']); ?></option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="student_id">Select Student</label>
                            <select id="student_id" name="student_id" required>
                                <option value="">-- Choose Student --</option>
                                <?php while ($s = pg_fetch_assoc($students_list)): ?>
                                    <option value="<?php echo $s['id']; ?>">
                                        <?php echo htmlspecialchars($s['name']) . " (" . htmlspecialchars($s['student_reg_id']) . ")"; ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="issue_date">Issue Date</label>
                            <input type="date" id="issue_date" name="issue_date" value="<?php echo date('Y-m-d'); ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="due_date">Due Date</label>
                            <input type="date" id="due_date" name="due_date" value="<?php echo date('Y-m-d', strtotime('+14 days')); ?>" required>
                        </div>
                        <div class="form-actions full-width">
                            <button type="submit" name="issue_book" class="btn btn-primary">🚀 Issue Book</button>
                        </div>
                    </div>
                </form>
            </div>

            <div class="card">
                <div class="card-header"><h2>📋 Active Issues (Books currently with students)</h2></div>
                <div class="table-wrapper">
                    <table>
                        <thead>
                            <tr>
                                <th>Student</th>
                                <th>Book Title</th>
                                <th>Due Date</th>
                                <th>Est. Fine</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (pg_num_rows($active_result) > 0): ?>
                                <?php while ($row = pg_fetch_assoc($active_result)): ?>
                                    <?php 
                                        $today = date('Y-m-d');
                                        $is_late = $today > $row['due_date'];
                                        $est_fine = 0;
                                        if ($is_late) {
                                            $days = (strtotime($today) - strtotime($row['due_date'])) / (60 * 60 * 24);
                                            $est_fine = $days * $daily_fine_rate;
                                        }
                                    ?>
                                    <tr>
                                        <td>
                                            <strong><?php echo htmlspecialchars($row['student_name']); ?></strong><br>
                                            <small><?php echo htmlspecialchars($row['student_reg_id']); ?></small>
                                        </td>
                                        <td><?php echo htmlspecialchars($row['book_title']); ?></td>
                                        <td>
                                            <span style="<?php echo $is_late ? 'color:var(--danger); font-weight:bold;' : ''; ?>">
                                                <?php echo date('M d, Y', strtotime($row['due_date'])); ?>
                                            </span>
                                            <?php if ($is_late): ?> <small class="badge badge-danger">LATE</small> <?php endif; ?>
                                        </td>
                                        <td>
                                            <span style="<?php echo $est_fine > 0 ? 'color:var(--danger);' : 'color:#999;'; ?>">
                                                $<?php echo number_format($est_fine, 2); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <a href="issue_book.php?return_id=<?php echo $row['id']; ?>" class="btn btn-success btn-sm" onclick="return confirm('Confirm book return?')">🔄 Return</a>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" style="text-align:center; padding: 20px;">No books currently issued.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>
</body>
</html>
<?php pg_close($conn); ?>
