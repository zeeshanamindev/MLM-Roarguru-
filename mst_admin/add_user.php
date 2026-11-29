<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}
include 'db.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = mysqli_real_escape_string($con, $_POST['name']);
    $phone = mysqli_real_escape_string($con, $_POST['phone']);
    $email = mysqli_real_escape_string($con, $_POST['email']);
    $password = $_POST['password'];
    $plan_amount = (float)$_POST['plan_amount'];
    $address1 = mysqli_real_escape_string($con, $_POST['address1']);
    $city = mysqli_real_escape_string($con, $_POST['city']);
    $state = mysqli_real_escape_string($con, $_POST['state']);
    $pincode = mysqli_real_escape_string($con, $_POST['pincode']);
    $gender = $_POST['gender'];
    $sponsor_id = mysqli_real_escape_string($con, $_POST['sponsor_id']);
    
    // Generate custom ID
    $custom_id = 'MST' . strtoupper(substr($name, 0, 2)) . rand(10000, 99999);
    
    // Check if sponsor exists
    $sponsorCheck = $con->query("SELECT id FROM users WHERE custom_id = '$sponsor_id'");
    if ($sponsorCheck && $sponsorCheck->num_rows > 0) {
        $sponsor = $sponsorCheck->fetch_assoc();
        $parent_id = $sponsor['id'];
    } else {
        $error = "Invalid Sponsor ID!";
    }
    
    if (!isset($error)) {
        $stmt = $con->prepare("INSERT INTO users (name, phone, password, email, amount, address1, city, state, pin, gender, custom_id, sponsor_id, parent_id, plan_amount, status, createdat) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'active', NOW())");
        $stmt->bind_param("sssssssssssssd", $name, $phone, $password, $email, $plan_amount, $address1, $city, $state, $pincode, $gender, $custom_id, $sponsor_id, $parent_id, $plan_amount);
        
        if ($stmt->execute()) {
            $user_id = $stmt->insert_id;
            $_SESSION['success'] = "User added successfully! ID: $custom_id";
            header("Location: users.php");
            exit;
        } else {
            $error = "Failed to add user: " . $stmt->error;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Add User - MST AI HELP</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body { font-family: 'Segoe UI', sans-serif; background: #f0f4f8; }
        .sidebar { width: 260px; height: 100vh; background: linear-gradient(180deg, #1a1a2e, #16213e); color: white; position: fixed; top: 0; left: 0; overflow-y: auto; z-index: 1000; }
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
        .top-header { background: white; padding: 15px 25px; border-radius: 16px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px; flex-wrap: wrap; gap: 10px; }
        .top-header .left h4 { color: #1a1a2e; font-weight: 700; margin: 0; }
        .top-header .left small { color: #888; }
        .top-header .right { display: flex; align-items: center; gap: 15px; }
        .top-header .right .logout-btn { color: #dc3545; font-size: 20px; transition: 0.3s; }
        .top-header .right .logout-btn:hover { transform: scale(1.1); }
        .form-card { background: white; border-radius: 16px; padding: 30px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); max-width: 800px; margin: 0 auto; }
        
        @media (max-width: 992px) {
            .sidebar { width: 70px; }
            .sidebar .brand h3, .sidebar .brand p, .sidebar .admin-profile h5, .sidebar .admin-profile small, .sidebar ul li a span { display: none; }
            .sidebar .admin-profile .avatar { width: 40px; height: 40px; font-size: 18px; }
            .sidebar ul li { padding: 12px 15px; text-align: center; }
            .sidebar ul li a { justify-content: center; }
            .sidebar ul li a i { font-size: 18px; }
            .main-content { margin-left: 70px; padding: 15px; }
        }
    </style>
</head>
<body>

<?php include 'sidebar.php'; ?>

<div class="main-content">
    <?php include 'header.php'; ?>

    <div class="form-card">
        <h5 class="mb-3"><i class="bi bi-person-plus me-2"></i>Add New User</h5>
        
        <?php if (isset($error)): ?>
        <div class="alert alert-danger"><?= $error ?></div>
        <?php endif; ?>
        
        <form method="POST">
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label">Full Name <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" name="name" required>
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">Mobile Number <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" name="phone" required pattern="[6789][0-9]{9}">
                </div>
            </div>
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label">Email</label>
                    <input type="email" class="form-control" name="email">
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">Password <span class="text-danger">*</span></label>
                    <input type="password" class="form-control" name="password" required minlength="6">
                </div>
            </div>
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label">Plan Amount (₹)</label>
                    <select class="form-select" name="plan_amount">
                        <option value="399">₹399 - Starter</option>
                        <option value="599">₹599 - Bronze</option>
                        <option value="999">₹999 - Silver</option>
                    </select>
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">Gender</label>
                    <select class="form-select" name="gender">
                        <option value="male">Male</option>
                        <option value="female">Female</option>
                    </select>
                </div>
            </div>
            <div class="mb-3">
                <label class="form-label">Sponsor ID <span class="text-danger">*</span></label>
                <input type="text" class="form-control" name="sponsor_id" placeholder="e.g., ADMIN001" required>
                <small class="text-muted">Enter the custom ID of the sponsor</small>
            </div>
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label">Address</label>
                    <input type="text" class="form-control" name="address1">
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">City</label>
                    <input type="text" class="form-control" name="city">
                </div>
            </div>
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label">State</label>
                    <input type="text" class="form-control" name="state">
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">Pin Code</label>
                    <input type="text" class="form-control" name="pincode">
                </div>
            </div>
            <button type="submit" class="btn btn-success w-100">
                <i class="bi bi-person-plus me-2"></i>Add User
            </button>
        </form>
    </div>

    <div class="text-center text-muted small mt-4 pt-3 border-top">
        &copy; <?= date('Y') ?> MST AI HELP. All rights reserved.
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>