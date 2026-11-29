<?php
session_start();
include 'db.php';

// Check if user is logged in
if (!isset($_SESSION['user_id']) && !isset($_SESSION['custom_id'])) {
    die("<div style='color:red;text-align:center;margin-top:50px;'>
        Please <a href='login.php'>Login</a> first.
    </div>");
}

// Get user ID from session
$id = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : 0;

// If user_id not set but custom_id is set, get id from custom_id
if ($id == 0 && isset($_SESSION['custom_id'])) {
    $custom_id = $_SESSION['custom_id'];
    $userQuery = $con->query("SELECT id FROM users WHERE custom_id = '$custom_id'");
    if ($userQuery && $userQuery->num_rows > 0) {
        $userData = $userQuery->fetch_assoc();
        $id = $userData['id'];
        $_SESSION['user_id'] = $id;
    }
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = mysqli_real_escape_string($con, $_POST['name']);
    $email = mysqli_real_escape_string($con, $_POST['email']);
    $phone = mysqli_real_escape_string($con, $_POST['phone']);
    $address1 = mysqli_real_escape_string($con, $_POST['address1']);
    $address2 = mysqli_real_escape_string($con, $_POST['address2']);
    $city = mysqli_real_escape_string($con, $_POST['city']);
    $state = mysqli_real_escape_string($con, $_POST['state']);
    $pin = mysqli_real_escape_string($con, $_POST['pin']);
    $gender = mysqli_real_escape_string($con, $_POST['gender']);

    // Handle image upload if exists
    $image_sql = "";
    if (!empty($_FILES['image']['name'])) {
        $allowed = ['jpg', 'jpeg', 'png', 'gif'];
        $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, $allowed)) {
            $image_name = time() . '_' . basename($_FILES['image']['name']);
            $target = "users_image/" . $image_name;
            if (move_uploaded_file($_FILES['image']['tmp_name'], $target)) {
                $image_sql = ", image='$image_name'";
                // Delete old image if exists
                if (!empty($user['image']) && file_exists("users_image/" . $user['image'])) {
                    unlink("users_image/" . $user['image']);
                }
            }
        }
    }

    $update_query = "UPDATE users SET 
                        name='$name',
                        email='$email',
                        phone='$phone',
                        address1='$address1',
                        address2='$address2',
                        city='$city',
                        state='$state',
                        pin='$pin',
                        gender='$gender'
                        $image_sql
                     WHERE id=$id";

    $update_result = mysqli_query($con, $update_query);

    if ($update_result) {
        $_SESSION['success'] = "Profile updated successfully!";
        header("Location: profile.php");
        exit;
    } else {
        $error = "Error: " . mysqli_error($con);
    }
}

// Fetch user data for form
$query = "SELECT * FROM users WHERE id=$id LIMIT 1";
$result = mysqli_query($con, $query);
if (!$result || mysqli_num_rows($result) == 0) {
    die("<div style='color:red;text-align:center;margin-top:50px;'>User not found!</div>");
}
$user = mysqli_fetch_assoc($result);

// Set session custom_id if not set
if (!isset($_SESSION['custom_id']) && isset($user['custom_id'])) {
    $_SESSION['custom_id'] = $user['custom_id'];
}

// Get success/error messages
$success = isset($_SESSION['success']) ? $_SESSION['success'] : '';
$error = isset($error) ? $error : '';
unset($_SESSION['success']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>My Profile - MST AI HELP</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f0f4f8;
            min-height: 100vh;
        }

        /* ===== SIDEBAR ===== */
        .sidebar {
            width: 260px;
            height: 100vh;
            background: linear-gradient(180deg, #1a4d44, #2c7a6e);
            color: white;
            position: fixed;
            top: 0;
            left: 0;
            overflow-y: auto;
            z-index: 1000;
            transition: all 0.3s ease;
        }
        .sidebar .brand {
            padding: 0px;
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
        .sidebar .user-profile {
            padding: 20px;
            text-align: center;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }
        .sidebar .user-profile img {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            border: 3px solid #4ecdc4;
            object-fit: cover;
        }
        .sidebar .user-profile h5 {
            margin: 10px 0 2px;
            font-size: 14px;
            font-weight: 600;
        }
        .sidebar .user-profile small {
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
            color: #1a4d44;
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
        .top-header .right .profile-img {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            border: 2px solid #2c7a6e;
            object-fit: cover;
        }
        .top-header .right .logout-btn {
            color: #dc3545;
            font-size: 20px;
            transition: 0.3s;
        }
        .top-header .right .logout-btn:hover {
            transform: scale(1.1);
        }

        /* ===== PLAN BADGE ===== */
        .plan-badge {
            display: inline-block;
            padding: 3px 12px;
            border-radius: 20px;
            font-weight: 700;
            font-size: 12px;
        }
        .plan-badge.Starter { background: #e8f0f0; color: #555; }
        .plan-badge.Bronze { background: #fff3cd; color: #856404; }
        .plan-badge.Silver { background: #d1ecf1; color: #0c5460; }

        /* ===== PROFILE CARD ===== */
        .profile-card {
            background: white;
            border-radius: 16px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            overflow: hidden;
            max-width: 800px;
            margin: 0 auto;
        }
    
        .profile-card .profile-body {
            padding: 30px;
        }

        /* ===== PROFILE FIELD ===== */
        .field-group {
            margin-bottom: 20px;
        }
        .field-group .field-label {
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
            color: #888;
            letter-spacing: 0.5px;
            margin-bottom: 4px;
        }
        .field-group .field-value {
            font-size: 16px;
            color: #1a1a2e;
            font-weight: 500;
            padding: 8px 0;
            border-bottom: 1px solid #f0f0f0;
        }
        .field-group .field-value i {
            margin-right: 10px;
            color: #2c7a6e;
        }

        /* ===== FORM STYLES ===== */
        .form-control {
            border-radius: 8px;
            border: 2px solid #e0e0e0;
            padding: 10px 15px;
            transition: all 0.3s ease;
        }
        .form-control:focus {
            border-color: #2c7a6e;
            box-shadow: 0 0 0 0.2rem rgba(44, 122, 110, 0.25);
        }
        .form-label {
            font-weight: 600;
            color: #333;
            font-size: 14px;
        }
        .btn-update {
            background: linear-gradient(135deg, #2c7a6e, #1a4d44);
            color: white;
            border: none;
            padding: 12px 30px;
            border-radius: 8px;
            font-weight: 700;
            transition: all 0.3s ease;
            width: 100%;
        }
        .btn-update:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(44, 122, 110, 0.3);
            color: white;
        }
        .btn-cancel {
            background: #6c757d;
            color: white;
            border: none;
            padding: 12px 30px;
            border-radius: 8px;
            font-weight: 700;
            transition: all 0.3s ease;
            width: 100%;
        }
        .btn-cancel:hover {
            background: #5a6268;
            color: white;
        }
        .image-preview {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid #2c7a6e;
            margin-top: 10px;
        }

        /* ===== RESPONSIVE ===== */
        @media (max-width: 992px) {
            .sidebar {
                width: 70px;
            }
            .sidebar .brand h3,
            .sidebar .brand p,
            .sidebar .user-profile h5,
            .sidebar .user-profile small,
            .sidebar ul li a span {
                display: none;
            }
            .sidebar .user-profile img {
                width: 40px;
                height: 40px;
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
            .profile-card .profile-body {
                padding: 20px;
            }
            .profile-card .profile-header {
                padding: 20px;
            }
            .profile-card .profile-header .avatar {
                width: 70px;
                height: 70px;
            }
            .top-header {
                padding: 10px 15px;
            }
            .top-header .left h4 {
                font-size: 16px;
            }
        }
        .sidebar .brand img {
            width: 256px;
        }   
        @media (max-width:425px){
            .sidebar .brand img {
              width: 66px;
           }
        }

        /* Scrollbar */
        .sidebar::-webkit-scrollbar { width: 4px; }
        .sidebar::-webkit-scrollbar-thumb { background: #4ecdc4; border-radius: 10px; }
    </style>
</head>
<body>

<!-- ===== SIDEBAR ===== -->
<div class="sidebar">
    <div class="brand">
         <img src="../images/roarguru_img.png" alt="">  

    </div>
    <div class="user-profile">
        <img src="<?= !empty($user['image']) ? 'users_image/'.htmlspecialchars($user['image']) : 'users_image/default.png' ?>" alt="Profile">
        <h5><?= htmlspecialchars($user['name']) ?></h5>
        <small>ID: <?= htmlspecialchars($user['custom_id']) ?></small>
    </div>
    <ul>
        <li><a href="dash.php"><i class="bi bi-speedometer2"></i><span>Dashboard</span></a></li>
        <li class="active"><a href="profile.php"><i class="bi bi-person"></i><span>Profile</span></a></li>
        <li><a href="tree.php"><i class="bi bi-diagram-3"></i><span>Genealogy</span></a></li>
        <li><a href="team.php"><i class="bi bi-people"></i><span>My Team</span></a></li>
        <li><a href="income_report.php"><i class="bi bi-graph-up"></i><span>Income Report</span></a></li>
        <li><a href="withdraw2.php"><i class="bi bi-wallet2"></i><span>Withdraw</span></a></li>
        <li><a href="with_history.php"><i class="bi bi-clock-history"></i><span>History</span></a></li>
         <li class="active"><a href="plan.php"><i class="bi bi-arrow-up-circle"></i><span>Plans</span></a></li>
                 <li><a href="kyc_addUser.php"><i class="bi bi-shield-check"></i><span>KYC</span></a></li>
        <li><a href="kyc_details.php"><i class="bi bi-shield-check"></i><span>KYC Details</span></a></li>
        <li><a href="support.php"><i class="bi bi-headset"></i><span>Support</span></a></li>
        <li><a href="logout.php"><i class="bi bi-box-arrow-right"></i><span>Logout</span></a></li>
    </ul>
</div>

<!-- ===== MAIN CONTENT ===== -->
<div class="main-content">

    <!-- ===== TOP HEADER ===== -->
    <div class="top-header">
        <div class="left">
            <h4><i class="bi bi-person me-2"></i>My Profile</h4>
            <small>
                <i class="bi bi-person-badge me-1"></i>
                <?= htmlspecialchars($user['custom_id']) ?>
                <span class="plan-badge <?= $user['plan_amount'] == 399 ? 'Starter' : ($user['plan_amount'] == 599 ? 'Bronze' : 'Silver') ?> ms-2">
                    <?= $user['plan_amount'] == 399 ? 'Starter' : ($user['plan_amount'] == 599 ? 'Bronze' : 'Silver') ?>
                </span>
                <span class="badge bg-<?= $user['status'] == 'active' ? 'success' : 'danger' ?> ms-1">
                    <?= ucfirst($user['status']) ?>
                </span>
            </small>
        </div>
        <div class="right">
            <span class="text-muted small"><?= date('d M Y, h:i A') ?></span>
            <a href="logout.php" class="logout-btn" title="Logout">
                <i class="bi bi-box-arrow-right"></i>
            </a>
        </div>
    </div>

    <!-- ===== PROFILE CARD ===== -->
    <div class="profile-card">

    

        <!-- Profile Body -->
        <div class="profile-body">

            <?php if ($success): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <i class="bi bi-check-circle-fill me-2"></i>
                <?= $success ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php endif; ?>

            <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <i class="bi bi-exclamation-triangle-fill me-2"></i>
                <?= $error ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php endif; ?>

            <!-- ===== VIEW MODE (Display) ===== -->
            <div id="viewMode">
                <div class="row">
                    <div class="col-md-6">
                        <div class="field-group">
                            <div class="field-label"><i class="bi bi-person"></i> Full Name</div>
                            <div class="field-value"><?= htmlspecialchars($user['name']) ?></div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="field-group">
                            <div class="field-label"><i class="bi bi-envelope"></i> Email</div>
                            <div class="field-value"><?= htmlspecialchars($user['email']) ?></div>
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-6">
                        <div class="field-group">
                            <div class="field-label"><i class="bi bi-phone"></i> Phone</div>
                            <div class="field-value"><?= htmlspecialchars($user['phone']) ?></div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="field-group">
                            <div class="field-label"><i class="bi bi-gender-ambiguous"></i> Gender</div>
                            <div class="field-value"><?= ucfirst(htmlspecialchars($user['gender'] ?? 'Not Set')) ?></div>
                        </div>
                    </div>
                </div>
                <div class="field-group">
                    <div class="field-label"><i class="bi bi-house"></i> Address</div>
                    <div class="field-value">
                        <?= htmlspecialchars($user['address1'] ?? '') ?>
                        <?= !empty($user['address2']) ? ', '.htmlspecialchars($user['address2']) : '' ?>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-4">
                        <div class="field-group">
                            <div class="field-label"><i class="bi bi-building"></i> City</div>
                            <div class="field-value"><?= htmlspecialchars($user['city'] ?? '') ?></div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="field-group">
                            <div class="field-label"><i class="bi bi-geo-alt"></i> State</div>
                            <div class="field-value"><?= htmlspecialchars($user['state'] ?? '') ?></div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="field-group">
                            <div class="field-label"><i class="bi bi-mailbox"></i> PIN Code</div>
                            <div class="field-value"><?= htmlspecialchars($user['pin'] ?? '') ?></div>
                        </div>
                    </div>
                </div>
                <div class="field-group">
                    <div class="field-label"><i class="bi bi-calendar3"></i> Joined On</div>
                    <div class="field-value"><?= date('d M Y, h:i A', strtotime($user['createdat'] ?? date('Y-m-d H:i:s'))) ?></div>
                </div>

                <!-- <div class="text-center mt-4">
                    <button type="button" class="btn btn-primary" onclick="toggleEdit()">
                        <i class="bi bi-pencil me-2"></i>Edit Profile
                    </button>
                </div> -->
            </div>

            <!-- ===== EDIT MODE (Form) ===== -->
            <div id="editMode" style="display:none;">
                <form method="post" enctype="multipart/form-data" id="profileForm">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Full Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="name" 
                                   value="<?= htmlspecialchars($user['name']) ?>" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Email <span class="text-danger">*</span></label>
                            <input type="email" class="form-control" name="email" 
                                   value="<?= htmlspecialchars($user['email']) ?>" required>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Phone</label>
                            <input type="text" class="form-control" name="phone" 
                                   value="<?= htmlspecialchars($user['phone']) ?>">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Gender</label>
                            <select class="form-select" name="gender">
                                <option value="male" <?= ($user['gender'] ?? '') == 'male' ? 'selected' : '' ?>>Male</option>
                                <option value="female" <?= ($user['gender'] ?? '') == 'female' ? 'selected' : '' ?>>Female</option>
                                <option value="other" <?= ($user['gender'] ?? '') == 'other' ? 'selected' : '' ?>>Other</option>
                            </select>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Address Line 1</label>
                        <input type="text" class="form-control" name="address1" 
                               value="<?= htmlspecialchars($user['address1'] ?? '') ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Address Line 2</label>
                        <input type="text" class="form-control" name="address2" 
                               value="<?= htmlspecialchars($user['address2'] ?? '') ?>">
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
                            <label class="form-label">PIN Code</label>
                            <input type="text" class="form-control" name="pin" 
                                   value="<?= htmlspecialchars($user['pin'] ?? '') ?>">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Profile Image</label>
                        <input type="file" class="form-control" name="image" accept="image/*" 
                               onchange="previewImage(this)">
                        <img id="imagePreview" class="image-preview mt-2" 
                             src="<?= !empty($user['image']) ? 'users_image/'.htmlspecialchars($user['image']) : 'users_image/default.png' ?>" 
                             alt="Preview">
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <button type="submit" class="btn-update">
                                <i class="bi bi-save me-2"></i>Update Profile
                            </button>
                        </div>
                        <div class="col-md-6">
                            <button type="button" class="btn-cancel" onclick="toggleEdit()">
                                <i class="bi bi-x-circle me-2"></i>Cancel
                            </button>
                        </div>
                    </div>
                </form>
            </div>

        </div>
    </div>

    <!-- ===== FOOTER ===== -->
    <div class="text-center text-muted small mt-4 pt-3 border-top">
        &copy; <?= date('Y') ?> MST AI HELP. All rights reserved.
    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

<script>
// Toggle between view and edit mode
function toggleEdit() {
    const viewMode = document.getElementById('viewMode');
    const editMode = document.getElementById('editMode');
    
    if (viewMode.style.display === 'none') {
        viewMode.style.display = 'block';
        editMode.style.display = 'none';
    } else {
        viewMode.style.display = 'none';
        editMode.style.display = 'block';
    }
}

// Image preview
function previewImage(input) {
    const preview = document.getElementById('imagePreview');
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            preview.src = e.target.result;
        };
        reader.readAsDataURL(input.files[0]);
    }
}

// Auto show edit mode if there are validation errors
<?php if ($error): ?>
document.addEventListener('DOMContentLoaded', function() {
    document.getElementById('viewMode').style.display = 'none';
    document.getElementById('editMode').style.display = 'block';
});
<?php endif; ?>
</script>

</body>
</html>