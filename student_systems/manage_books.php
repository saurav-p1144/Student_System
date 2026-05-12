<?php
session_start();

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: login.php");
    exit();
}

include 'db.php';

$success = "";
$error = "";

// Handle Add Book
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['add_book'])) {
    $title = pg_escape_string($conn, trim($_POST['title']));
    $author = pg_escape_string($conn, trim($_POST['author']));
    $isbn = pg_escape_string($conn, trim($_POST['isbn']));
    $qty = intval($_POST['quantity']);

    if (empty($title) || $qty < 1) {
        $error = "Title and Quantity are required.";
    } else {
        $query = "INSERT INTO books (title, author, isbn, total_quantity, available_quantity) 
                  VALUES ('$title', '$author', '$isbn', $qty, $qty)";
        $result = @pg_query($conn, $query);

        if ($result) {
            $success = "Book added successfully!";
        } else {
            $error = "Failed to add book. ISBN might be duplicate.";
        }
    }
}

// Fetch all books
$books_query = "SELECT * FROM books ORDER BY title ASC";
$books_result = pg_query($conn, $books_query);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Books - Student Management System</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="app-layout">
        <?php include 'sidebar.php'; ?>

        <main class="main-content">
            <div class="page-header">
                <div>
                    <h1>📚 Library Management</h1>
                    <p>Manage institution's book inventory</p>
                </div>
            </div>

            <?php if (!empty($success)): ?>
                <div class="alert alert-success">✅ <?php echo $success; ?></div>
            <?php endif; ?>
            <?php if (!empty($error)): ?>
                <div class="alert alert-danger">⚠️ <?php echo $error; ?></div>
            <?php endif; ?>

            <div class="card" style="margin-bottom: 30px;">
                <div class="card-header"><h2>➕ Add New Book</h2></div>
                <form action="manage_books.php" method="POST">
                    <div class="form-grid">
                        <div class="form-group full-width">
                            <label for="title">Book Title *</label>
                            <input type="text" id="title" name="title" placeholder="e.g. Introduction to Algorithms" required>
                        </div>
                        <div class="form-group">
                            <label for="author">Author</label>
                            <input type="text" id="author" name="author" placeholder="e.g. Thomas H. Cormen">
                        </div>
                        <div class="form-group">
                            <label for="isbn">ISBN Number</label>
                            <input type="text" id="isbn" name="isbn" placeholder="e.g. 978-0262033848">
                        </div>
                        <div class="form-group">
                            <label for="quantity">Total Quantity *</label>
                            <input type="number" id="quantity" name="quantity" value="1" min="1" required>
                        </div>
                        <div class="form-actions" style="display:flex; align-items:flex-end;">
                            <button type="submit" name="add_book" class="btn btn-success" style="width:100%;">💾 Save Book</button>
                        </div>
                    </div>
                </form>
            </div>

            <div class="card">
                <div class="card-header"><h2>📋 Inventory List</h2></div>
                <div class="table-wrapper">
                    <table>
                        <thead>
                            <tr>
                                <th>Title & Author</th>
                                <th>ISBN</th>
                                <th>Quantity</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (pg_num_rows($books_result) > 0): ?>
                                <?php while ($row = pg_fetch_assoc($books_result)): ?>
                                    <tr>
                                        <td>
                                            <strong><?php echo htmlspecialchars($row['title']); ?></strong><br>
                                            <small style="color:#666;"><?php echo htmlspecialchars($row['author']); ?></small>
                                        </td>
                                        <td><?php echo htmlspecialchars($row['isbn']); ?></td>
                                        <td><?php echo $row['available_quantity'] . ' / ' . $row['total_quantity']; ?></td>
                                        <td>
                                            <?php if ($row['available_quantity'] > 0): ?>
                                                <span class="badge" style="background:#dcfce7; color:#166534;">Available</span>
                                            <?php else: ?>
                                                <span class="badge" style="background:#fee2e2; color:#991b1b;">Out of Stock</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <a href="issue_book.php?book_id=<?php echo $row['id']; ?>" class="btn btn-primary btn-sm">📖 Issue</a>
                                            <a href="delete_book.php?id=<?php echo $row['id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Delete this book?')">🗑️</a>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" style="text-align:center; padding: 20px;">No books in library.</td>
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
