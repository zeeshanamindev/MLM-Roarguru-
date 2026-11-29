<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}
include 'db.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$user = $con->query("SELECT * FROM users WHERE id = $id")->fetch_assoc();

if (!$user) {
    header("Location: users.php");
    exit;
}

// Check if user is admin
$isAdmin = ($user['role'] == 'admin');

// Update user
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = mysqli_real_escape_string($con, $_POST['name']);
    $phone = mysqli_real_escape_string($con, $_POST['phone']);
    $email = mysqli_real_escape_string($con, $_POST['email']);
    $address1 = mysqli_real_escape_string($con, $_POST['address1']);
    $address2 = mysqli_real_escape_string($con, $_POST['address2']);
    $city = mysqli_real_escape_string($con, $_POST['city']);
    $state = mysqli_real_escape_string($con, $_POST['state']);
    $pincode = mysqli_real_escape_string($con, $_POST['pincode']);
    $gender = $_POST['gender'];
    $plan_amount = (float)$_POST['plan_amount'];
    $status = $_POST['status'];
    $sponsor_id = mysqli_real_escape_string($con, $_POST['sponsor_id']);
    
    // Password update (if provided)
    $password_update = '';
    if (!empty($_POST['password'])) {
        $password = $_POST['password'];
        $password_update = ", password = '$password'";
    }
    
    // Validate sponsor if changed
    if ($sponsor_id != $user['sponsor_id']) {
        $sponsorCheck = $con->query("SELECT id FROM users WHERE custom_id = '$sponsor_id'");
        if (!$sponsorCheck || $sponsorCheck->num_rows == 0) {
            $error = "Invalid Sponsor ID!";
        } else {
            $sponsor = $sponsorCheck->fetch_assoc();
            $parent_id = $sponsor['id'];
            $parent_update = ", parent_id = $parent_id";
        }
    } else {
        $parent_update = '';
    }
    
    if (!isset($error)) {
        // If admin, don't allow status change
        if ($isAdmin) {
            $status = $user['status'];
        }
        
        $query = "UPDATE users SET 
                    name = '$name',
                    phone = '$phone',
                    email = '$email',
                    address1 = '$address1',
                    address2 = '$address2',
                    city = '$city',
                    state = '$state',
                    pin = '$pincode',
                    gender = '$gender',
                    plan_amount = '$plan_amount',
                    status = '$status',
                    sponsor_id = '$sponsor_id'
                    $password_update
                    $parent_update
                  WHERE id = $id";
        
        if ($con->query($query)) {
            $_SESSION['success'] = "User updated successfully!";
            header("Location: users.php");
            exit;
        } else {
            $error = "Failed to update user: " . $con->error;
        }
    }
}

// Get plan details for dropdown
$plans = $con->query("SELECT * FROM donation_plans WHERE is_active = 1 ORDER BY amount");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Edit User - MST AI HELP</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', sans-serif;
            background: #f0f4f8;
        }
        
        /* ===== SIDEBAR ===== */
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
        .sidebar .brand {
            padding: 20px;
            text-align: center;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }
        .sidebar .brand h3 {
            font-weight: 700;
            margin: 0;
            color: #4ecdc4;
        }
        .sidebar .brand p {
            font-size: 12px;
            opacity: 0.7;
            margin: 5px 0 0;
        }
        .sidebar .admin-profile {
            padding: 20px;
            text-align: center;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }
        .sidebar .admin-profile .avatar {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: #4ecdc4;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 10px;
            font-size: 28px;
            color: #16213e;
        }
        .sidebar .admin-profile h5 {
            margin: 5px 0 2px;
            font-size: 14px;
            font-weight: 600;
        }
        .sidebar .admin-profile small {
            opacity: 0.7;
            font-size: 11px;
        }
        .sidebar ul {
            list-style: none;
            padding: 0;
            margin: 10px 0;
        }
        .sidebar ul li {
            padding: 10px 20px;
            transition: all 0.3s ease;
            border-left: 3px solid transparent;
        }
        .sidebar ul li:hover,
        .sidebar ul li.active {
            background: rgba(255,255,255,0.1);
            border-left-color: #4ecdc4;
        }
        .sidebar ul li a {
            color: white;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 13px;
        }
        .sidebar ul li a i {
            width: 20px;
            text-align: center;
            font-size: 16px;
        }
        
        /* ===== MAIN CONTENT ===== */
        .main-content {
            margin-left: 260px;
            padding: 20px 30px;
            min-height: 100vh;
        }
        
        /* ===== TOP HEADER ===== */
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
        .top-header .left h4 {
            color: #1a1a2e;
            font-weight: 700;
            margin: 0;
        }
        .top-header .left small {
            color: #888;
        }
        .top-header .right {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        .top-header .right .logout-btn {
            color: #dc3545;
            font-size: 20px;
            transition: 0.3s;
        }
        .top-header .right .logout-btn:hover {
            transform: scale(1.1);
        }

        .form-card {
            background: white;
            border-radius: 16px;
            padding: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            max-width: 800px;
            margin: 0 auto;
        }
        
        .form-label {
            font-weight: 600;
            font-size: 14px;
        }
        
        .admin-badge {
            background: #dc3545;
            color: white;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }
        
        .alert-custom {
            border-radius: 12px;
            padding: 12px 20px;
            margin-bottom: 20px;
        }
        
        @media (max-width: 992px) {
            .sidebar {
                width: 70px;
            }
            .sidebar .brand h3,
            .sidebar .brand p,
            .sidebar .admin-profile h5,
            .sidebar .admin-profile small,
            .sidebar ul li a span {
                display: none;
            }
            .sidebar .admin-profile .avatar {
                width: 40px;
                height: 40px;
                font-size: 18px;
            }
            .sidebar ul li {
                padding: 12px 15px;
                text-align: center;
            }
            .sidebar ul li a {
                justify-content: center;
            }
            .sidebar ul li a i {
                font-size: 18px;
            }
            .main-content {
                margin-left: 70px;
                padding: 15px;
            }
        }

        @media (max-width: 576px) {
            .main-content {
                padding: 10px;
            }
            .form-card {
                padding: 20px;
            }
            .top-header {
                padding: 10px 15px;
            }
        }
    </style>
</head>
<body>

<?php include 'sidebar.php'; ?>

<div class="main-content">
    <?php include 'header.php'; ?>

    <!-- ===== SUCCESS/ERROR MESSAGES ===== -->
    <?php if (isset($error)): ?>
    <div class="alert alert-danger alert-custom alert-dismissible fade show">
        <i class="bi bi-exclamation-triangle-fill me-2"></i>
        <?= $error ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <div class="form-card">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="mb-0">
                <i class="bi bi-pencil-square me-2"></i>
                Edit User
                <?php if ($isAdmin): ?>
                <span class="admin-badge ms-2"><i class="bi bi-shield-lock"></i> Admin</span>
                <?php endif; ?>
            </h5>
            <div>
                <a href="user_details.php?id=<?= $id ?>" class="btn btn-sm btn-outline-primary me-1">
                    <i class="bi bi-eye"></i> View
                </a>
                <a href="users.php" class="btn btn-sm btn-secondary">
                    <i class="bi bi-arrow-left"></i> Back
                </a>
            </div>
        </div>
        
        <?php if ($isAdmin): ?>
        <div class="alert alert-info alert-custom">
            <i class="bi bi-info-circle me-2"></i>
            <strong>Admin user:</strong> Some fields are restricted for security.
        </div>
        <?php endif; ?>
        
        <form method="POST">
            <!-- Personal Information -->
            <h6 class="text-muted mb-3"><i class="bi bi-person me-2"></i>Personal Information</h6>
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label">Full Name <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" name="name" 
                           value="<?= htmlspecialchars($user['name']) ?>" required>
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">Mobile Number <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" name="phone" 
                           value="<?= htmlspecialchars($user['phone']) ?>" 
                           required pattern="[6789][0-9]{9}">
                </div>
            </div>
            
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label">Email</label>
                    <input type="email" class="form-control" name="email" 
                           value="<?= htmlspecialchars($user['email']) ?>">
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">Password</label>
                    <input type="password" class="form-control" name="password" 
                           placeholder="Leave blank to keep current password" minlength="6">
                    <small class="text-muted">Leave blank to keep current password</small>
                </div>
            </div>
            
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label">Gender</label>
                    <select class="form-select" name="gender" <?= $isAdmin ? 'disabled' : '' ?>>
                        <option value="male" <?= $user['gender'] == 'male' ? 'selected' : '' ?>>Male</option>
                        <option value="female" <?= $user['gender'] == 'female' ? 'selected' : '' ?>>Female</option>
                        <option value="other" <?= $user['gender'] == 'other' ? 'selected' : '' ?>>Other</option>
                    </select>
                    <?php if ($isAdmin): ?>
                    <input type="hidden" name="gender" value="<?= $user['gender'] ?>">
                    <?php endif; ?>
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">Status</label>
                    <select class="form-select" name="status" <?= $isAdmin ? 'disabled' : '' ?>>
                        <option value="active" <?= $user['status'] == 'active' ? 'selected' : '' ?>>Active</option>
                        <option value="blocked" <?= $user['status'] == 'blocked' ? 'selected' : '' ?>>Blocked</option>
                        <option value="pending" <?= $user['status'] == 'pending' ? 'selected' : '' ?>>Pending</option>
                    </select>
                    <?php if ($isAdmin): ?>
                    <input type="hidden" name="status" value="<?= $user['status'] ?>">
                    <small class="text-muted">Admin status cannot be changed</small>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Plan Information -->
            <h6 class="text-muted mb-3 mt-3"><i class="bi bi-coin me-2"></i>Plan Information</h6>
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label">Plan Amount (₹)</label>
                    <select class="form-select" name="plan_amount" <?= $isAdmin ? 'disabled' : '' ?>>
                        <?php if ($plans && $plans->num_rows > 0): ?>
                        <?php while ($plan = $plans->fetch_assoc()): ?>
                        <option value="<?= $plan['amount'] ?>" 
                                <?= $user['plan_amount'] == $plan['amount'] ? 'selected' : '' ?>>
                            ₹<?= number_format($plan['amount']) ?> - Level <?= $plan['level'] ?>
                        </option>
                        <?php endwhile; ?>
                        <?php else: ?>
                        <option value="399" <?= $user['plan_amount'] == 399 ? 'selected' : '' ?>>₹399 - Starter</option>
                        <option value="599" <?= $user['plan_amount'] == 599 ? 'selected' : '' ?>>₹599 - Bronze</option>
                        <option value="999" <?= $user['plan_amount'] == 999 ? 'selected' : '' ?>>₹999 - Silver</option>
                        <?php endif; ?>
                    </select>
                    <?php if ($isAdmin): ?>
                    <input type="hidden" name="plan_amount" value="<?= $user['plan_amount'] ?>">
                    <?php endif; ?>
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">Sponsor ID</label>
                    <input type="text" class="form-control" name="sponsor_id" 
                           value="<?= htmlspecialchars($user['sponsor_id'] ?? '') ?>"
                           <?= $isAdmin ? 'readonly' : '' ?>>
                    <?php if ($isAdmin): ?>
                    <small class="text-muted">Admin sponsor cannot be changed</small>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Address Information -->
            <h6 class="text-muted mb-3 mt-3"><i class="bi bi-house me-2"></i>Address Information</h6>
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label">Address Line 1</label>
                    <input type="text" class="form-control" name="address1" 
                           value="<?= htmlspecialchars($user['address1'] ?? '') ?>">
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">Address Line 2</label>
                    <input type="text" class="form-control" name="address2" 
                           value="<?= htmlspecialchars($user['address2'] ?? '') ?>">
                </div>
            </div>
            
            <div class="row">
                <div class="col-md-4 mb-3">
                    <label class="form-label">City</label>
                    <input type="text" class="form-control" name="city" 
                           value="<?= htmlspecialchars($user['city'] ?? '') ?>">
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label">State</label>
                    <input type="text" class="form-control" name="state" 
                           value="<?= htmlspecialchars($user['state'] ?? '') ?>">
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label">Pin Code</label>
                    <input type="text" class="form-control" name="pincode" 
                           value="<?= htmlspecialchars($user['pin'] ?? '') ?>">
                </div>
            </div>
            
            <!-- User Info (Readonly) -->
            <h6 class="text-muted mb-3 mt-3"><i class="bi bi-info-circle me-2"></i>User Information (Readonly)</h6>
            <div class="row bg-light p-3 rounded">
                <div class="col-md-4">
                    <small class="text-muted">User ID</small>
                    <div><strong>#<?= $user['id'] ?></strong></div>
                </div>
                <div class="col-md-4">
                    <small class="text-muted">Custom ID</small>
                    <div><strong><?= htmlspecialchars($user['custom_id']) ?></strong></div>
                </div>
                <div class="col-md-4">
                    <small class="text-muted">Total Income</small>
                    <div><strong class="text-success">₹<?= number_format($user['total_income'] ?? 0) ?></strong></div>
                </div>
            </div>
            
            <div class="d-grid gap-2 mt-3">
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-save me-2"></i>Update User
                </button>
            </div>
        </form>
    </div>

    <div class="text-center text-muted small mt-4 pt-3 border-top">
        &copy; <?= date('Y') ?> MST AI HELP. All rights reserved.
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>