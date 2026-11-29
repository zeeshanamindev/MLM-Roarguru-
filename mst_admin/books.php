<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}
include 'db.php';

// =============================================
//  DELETE BOOK
// =============================================
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    // Get file paths before deleting
    $book = $con->query("SELECT book_image, book_file FROM books WHERE id = $id")->fetch_assoc();
    if ($book) {
        if (!empty($book['book_image']) && file_exists('../images/' . $book['book_image'])) {
            unlink('../images/' . $book['book_image']);
        }
        if (!empty($book['book_file']) && file_exists('../images/' . $book['book_file'])) {
            unlink('../images/' . $book['book_file']);
        }
    }
    $con->query("DELETE FROM books WHERE id = $id");
    $_SESSION['success'] = "Book deleted successfully!";
    header("Location: books.php");
    exit;
}

// =============================================
//  TOGGLE BOOK STATUS
// =============================================
if (isset($_GET['toggle'])) {
    $id = (int)$_GET['toggle'];
    $con->query("UPDATE books SET is_active = NOT is_active WHERE id = $id");
    header("Location: books.php");
    exit;
}

// =============================================
//  FETCH BOOKS
// =============================================
$books = $con->query("SELECT * FROM books ORDER BY plan_amount, display_order");

// Get unique plans for filter
$allPlans = $con->query("SELECT DISTINCT plan_amount FROM books ORDER BY plan_amount");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Books - MST AI HELP</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', sans-serif; background: #f0f4f8; }
        .sidebar {
            width: 260px;
            height: 100vh;
            background: linear-gradient(180deg, #1a1a2e, #16213e);
            color: white;
            position: fixed;
            top: 0;
            left: 0;
            overflow-y: auto;
            z-index: 1000;
            transition: all 0.3s ease;
        }
        .sidebar .brand { padding: 20px; text-align: center; border-bottom: 1px solid rgba(255,255,255,0.1); }
        .sidebar .brand h3 { font-weight: 700; margin: 0; color: #4ecdc4; }
        .sidebar .brand p { font-size: 12px; opacity: 0.7; margin: 5px 0 0; }
        .sidebar .admin-profile { padding: 20px; text-align: center; border-bottom: 1px solid rgba(255,255,255,0.1); }
        .sidebar .admin-profile .avatar { width: 60px; height: 60px; border-radius: 50%; background: #4ecdc4; display: flex; align-items: center; justify-content: center; margin: 0 auto 10px; font-size: 28px; color: #16213e; }
        .sidebar .admin-profile h5 { margin: 5px 0 2px; font-size: 14px; font-weight: 600; }
        .sidebar .admin-profile small { opacity: 0.7; font-size: 11px; }
        .sidebar ul { list-style: none; padding: 0; margin: 10px 0; }
        .sidebar ul li { padding: 10px 20px; transition: all 0.3s ease; border-left: 3px solid transparent; }
        .sidebar ul li:hover, .sidebar ul li.active { background: rgba(255,255,255,0.1); border-left-color: #4ecdc4; }
        .sidebar ul li a { color: white; text-decoration: none; display: flex; align-items: center; gap: 12px; font-size: 13px; }
        .sidebar ul li a i { width: 20px; text-align: center; font-size: 16px; }
        .main-content { margin-left: 260px; padding: 20px 30px; min-height: 100vh; }
        .top-header {
            background: white;
            padding: 15px 25px;
            border-radius: 16px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            flex-wrap: wrap;
            gap: 10px;
        }
        .top-header .left h4 { color: #1a1a2e; font-weight: 700; margin: 0; }
        .top-header .left small { color: #888; }
        .top-header .right { display: flex; align-items: center; gap: 15px; }
        .top-header .right .logout-btn { color: #dc3545; font-size: 20px; transition: 0.3s; }
        .top-header .right .logout-btn:hover { transform: scale(1.1); }
        .table-card {
            background: white;
            border-radius: 16px;
            padding: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        .table-card h2 {
            color: #1a1a2e;
            font-weight: 700;
            border-bottom: 3px solid #4ecdc4;
            padding-bottom: 12px;
            margin-bottom: 20px;
        }
        .table thead th {
            background: #1a1a2e;
            color: white;
            font-weight: 600;
            font-size: 13px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            padding: 12px 15px;
            border: none;
            white-space: nowrap;
        }
        .table tbody td {
            padding: 12px 15px;
            vertical-align: middle;
            border-bottom: 1px solid #f0f0f0;
        }
        .table tbody tr:hover { background: #f8f9fa; }
        .img-thumb {
            max-width: 60px;
            max-height: 50px;
            border-radius: 6px;
            border: 2px solid #e0e0e0;
        }
        .plan-badge {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }
        @media (max-width: 992px) {
            .sidebar { width: 70px; }
            .sidebar .brand h3, .sidebar .brand p, .sidebar .admin-profile h5, .sidebar .admin-profile small, .sidebar ul li a span { display: none; }
            .sidebar .admin-profile .avatar { width: 40px; height: 40px; font-size: 18px; }
            .sidebar ul li { padding: 12px 15px; text-align: center; }
            .sidebar ul li a { justify-content: center; }
            .sidebar ul li a i { font-size: 18px; }
            .main-content { margin-left: 70px; padding: 15px; }
        }
        @media (max-width: 576px) {
            .main-content { padding: 10px; }
            .table-card { padding: 15px; }
            .table-card h2 { font-size: 18px; }
            .table th, .table td { font-size: 12px; padding: 8px 10px; }
        }
    </style>
</head>
<body>

<?php include 'sidebar.php'; ?>

<div class="main-content">
    <?php include 'header.php'; ?>

    <?php if (isset($_SESSION['success'])): ?>
    <div class="alert alert-success alert-dismissible fade show">
        <i class="bi bi-check-circle-fill me-2"></i>
        <?= $_SESSION['success']; unset($_SESSION['success']); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <div class="table-card">
        <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
            <h2><i class="bi bi-book me-2"></i>Books Management</h2>
            <div class="d-flex gap-2">
                <a href="add_book.php" class="btn btn-sm btn-success"><i class="bi bi-plus-circle"></i> Add Book</a>
            </div>
        </div>

        <!-- Plan Filter -->
        <div class="mb-3">
            <small class="text-muted">Available Plans:</small>
            <div class="d-flex gap-2 flex-wrap mt-1">
                <?php if ($allPlans && $allPlans->num_rows > 0): ?>
                    <?php while ($plan = $allPlans->fetch_assoc()): ?>
                        <span class="badge bg-primary">₹<?= number_format($plan['plan_amount']) ?></span>
                    <?php endwhile; ?>
                <?php else: ?>
                    <span class="text-muted">No plans added yet</span>
                <?php endif; ?>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Plan</th>
                        <th>Book Name</th>
                        <th>Image</th>
                        <th>File</th>
                        <th>Rating</th>
                        <th>Status</th>
                        <th>Order</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($books && $books->num_rows > 0): 
                        $count = 1;
                        while ($book = $books->fetch_assoc()): ?>
                    <tr>
                        <td><?= $count++ ?></td>
                        <td>
                            <span class="plan-badge" style="background: #e8f8f5; color: #1a4d44;">
                                ₹<?= number_format($book['plan_amount']) ?>
                            </span>
                        </td>
                        <td><strong><?= htmlspecialchars($book['book_name']) ?></strong></td>
                        <td>
                            <?php if (!empty($book['book_image'])): ?>
                                <img src="../images/<?= htmlspecialchars($book['book_image']) ?>" class="img-thumb">
                            <?php else: ?>
                                <span class="text-muted">N/A</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if (!empty($book['book_file'])): ?>
                                <a href="../images/<?= htmlspecialchars($book['book_file']) ?>" target="_blank" class="btn btn-sm btn-outline-primary">
                                    <i class="bi bi-eye"></i>
                                </a>
                            <?php else: ?>
                                <span class="text-muted">N/A</span>
                            <?php endif; ?>
                        </td>
                        <td><?= number_format($book['rating'], 1) ?> ★</td>
                        <td>
                            <span class="badge bg-<?= $book['is_active'] ? 'success' : 'danger' ?>">
                                <?= $book['is_active'] ? 'Active' : 'Inactive' ?>
                            </span>
                        </td>
                        <td><?= $book['display_order'] ?></td>
                        <td>
                            <a href="edit_book.php?id=<?= $book['id'] ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a>
                            <a href="?toggle=<?= $book['id'] ?>" class="btn btn-sm btn-outline-<?= $book['is_active'] ? 'warning' : 'success' ?>">
                                <i class="bi bi-<?= $book['is_active'] ? 'pause' : 'play' ?>"></i>
                            </a>
                            <a href="?delete=<?= $book['id'] ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Delete this book?')"><i class="bi bi-trash"></i></a>
                        </td>
                    </tr>
                    <?php endwhile; else: ?>
                    <tr>
                        <td colspan="9" class="text-center py-4">
                            <i class="bi bi-book display-4 d-block mb-2 text-muted"></i>
                            <p class="text-muted">No books found. <a href="add_book.php">Add your first book</a></p>
                        </td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="text-center text-muted small mt-4 pt-3 border-top">
        &copy; <?= date('Y') ?> MST AI HELP. All rights reserved.
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>