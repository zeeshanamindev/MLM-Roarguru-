<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}
include 'db.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $plan_amount = (float)$_POST['plan_amount'];
    $book_name = mysqli_real_escape_string($con, $_POST['book_name']);
    $book_description = mysqli_real_escape_string($con, $_POST['book_description']);
    $rating = (float)$_POST['rating'];
    $display_order = (int)$_POST['display_order'];
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    
    // Handle image upload
    $book_image = '';
    if (isset($_FILES['book_image']) && $_FILES['book_image']['error'] == 0) {
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        $ext = strtolower(pathinfo($_FILES['book_image']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, $allowed)) {
            $book_image = time() . '_' . basename($_FILES['book_image']['name']);
            move_uploaded_file($_FILES['book_image']['tmp_name'], '../images/' . $book_image);
        }
    }
    
    // Handle file upload (PDF)
    $book_file = '';
    if (isset($_FILES['book_file']) && $_FILES['book_file']['error'] == 0) {
        $allowed = ['pdf'];
        $ext = strtolower(pathinfo($_FILES['book_file']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, $allowed)) {
            $book_file = time() . '_' . basename($_FILES['book_file']['name']);
            move_uploaded_file($_FILES['book_file']['tmp_name'], '../images/' . $book_file);
        }
    }
    
    $stmt = $con->prepare("INSERT INTO books (plan_amount, book_name, book_description, book_image, book_file, rating, display_order, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("dsssssii", $plan_amount, $book_name, $book_description, $book_image, $book_file, $rating, $display_order, $is_active);
    
    if ($stmt->execute()) {
        $_SESSION['success'] = "Book added successfully for ₹" . number_format($plan_amount) . " plan!";
        header("Location: books.php");
        exit;
    }
    $error = $stmt->error;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Add Book - MST AI HELP</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', sans-serif; background: #f0f4f8; }
        .main-content { margin-left: 260px; padding: 20px 30px; min-height: 100vh; }
        .form-card {
            background: white;
            border-radius: 16px;
            padding: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            max-width: 800px;
            margin: 0 auto;
        }
        .form-label { font-weight: 600; font-size: 14px; }
        .form-control { border-radius: 8px; border: 2px solid #e0e0e0; padding: 10px 15px; }
        .form-control:focus { border-color: #2c7a6e; box-shadow: 0 0 0 0.2rem rgba(44, 122, 110, 0.25); }
        .btn-submit {
            background: linear-gradient(135deg, #2c7a6e, #1a4d44);
            color: white;
            border: none;
            padding: 12px;
            border-radius: 8px;
            font-weight: 700;
            width: 100%;
            transition: all 0.3s ease;
        }
        .btn-submit:hover { transform: translateY(-2px); box-shadow: 0 8px 25px rgba(44,122,110,0.3); color: white; }
        @media (max-width: 992px) {
            .main-content { margin-left: 70px; padding: 15px; }
        }
        @media (max-width: 576px) {
            .main-content { padding: 10px; }
            .form-card { padding: 20px; }
        }
    </style>
</head>
<body>

<?php include 'sidebar.php'; ?>

<div class="main-content">
    <?php include 'header.php'; ?>

    <div class="form-card">
        <h5 class="mb-3"><i class="bi bi-plus-circle me-2"></i>Add New Book</h5>
        
        <?php if (isset($error)): ?>
        <div class="alert alert-danger"><?= $error ?></div>
        <?php endif; ?>
        
        <form method="POST" enctype="multipart/form-data">
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label">Plan Amount (₹) <span class="text-danger">*</span></label>
                    <input type="number" class="form-control" name="plan_amount" placeholder="e.g. 399, 599, 999" required min="1" step="1">
                    <small class="text-muted">Enter any plan amount (e.g., 299, 399, 499, 599, 999)</small>
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">Book Name <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" name="book_name" placeholder="e.g. AI Basics" required>
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label">Description</label>
                <textarea class="form-control" name="book_description" rows="2" placeholder="Brief description of the book"></textarea>
            </div>

            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label">Book Image (JPG, PNG)</label>
                    <input type="file" class="form-control" name="book_image" accept="image/*">
                    <small class="text-muted">Upload book cover image</small>
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">Book File (PDF) <span class="text-danger">*</span></label>
                    <input type="file" class="form-control" name="book_file" accept=".pdf" required>
                    <small class="text-muted">Upload PDF file</small>
                </div>
            </div>

            <div class="row">
                <div class="col-md-4 mb-3">
                    <label class="form-label">Rating (0-5)</label>
                    <input type="number" class="form-control" name="rating" step="0.1" min="0" max="5" value="4.8">
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label">Display Order</label>
                    <input type="number" class="form-control" name="display_order" min="0" value="0">
                    <small class="text-muted">Lower number = Higher priority</small>
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label">Status</label>
                    <div class="form-check mt-2">
                        <input class="form-check-input" type="checkbox" name="is_active" id="is_active" checked>
                        <label class="form-check-label" for="is_active">Active</label>
                    </div>
                </div>
            </div>

            <button type="submit" class="btn-submit"><i class="bi bi-save me-2"></i>Add Book</button>
        </form>
    </div>

    <div class="text-center text-muted small mt-4 pt-3 border-top">
        &copy; <?= date('Y') ?> MST AI HELP. All rights reserved.
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>