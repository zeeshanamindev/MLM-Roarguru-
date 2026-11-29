<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}
include 'db.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $amount = (float)$_POST['amount'];
    $plan_name = mysqli_real_escape_string($con, $_POST['plan_name']);
    $sponsor_income = (float)$_POST['sponsor_income'];
    $executive_income = (float)$_POST['executive_income'];
    $manager_income = (float)$_POST['manager_income'];
    $star_manager_income = (float)$_POST['star_manager_income'];
    $star_director_income = (float)$_POST['star_director_income'];
    $total_possible = (float)$_POST['total_possible'];
    
    $stmt = $con->prepare("INSERT INTO donation_plans (amount, plan_name, sponsor_income, executive_income, manager_income, star_manager_income, star_director_income, total_possible, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1)");
    $stmt->bind_param("dsdddddd", $amount, $plan_name, $sponsor_income, $executive_income, $manager_income, $star_manager_income, $star_director_income, $total_possible);
    
    if ($stmt->execute()) {
        $_SESSION['success'] = "Plan added successfully!";
        header("Location: plans.php");
        exit;
    }
    $error = $stmt->error;
}
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Add Plan - MST AI HELP</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', sans-serif;
            background: #f0f4f8;
        }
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
        .main-content {
            margin-left: 260px;
            padding: 20px 30px;
            min-height: 100vh;
        }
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
        }
    </style>
</head>
<body>

<?php include 'sidebar.php'; ?>

<div class="main-content">
    <?php include 'header.php'; ?>

    <?php if (isset($error)): ?>
    <div class="alert alert-danger alert-custom"><?= $error ?></div>
    <?php endif; ?>

    <div class="form-card">
        <h5 class="mb-3"><i class="bi bi-plus-circle me-2"></i>Add New Donation Plan</h5>
        
        <form method="POST">
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label">Plan Amount (₹)</label>
                    <input type="number" class="form-control" name="amount" required step="0.01">
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">Plan Name</label>
                    <select class="form-select" name="plan_name">
                        <option value="Starter">Starter</option>
                        <option value="Bronze">Bronze</option>
                        <option value="Silver">Silver</option>
                    </select>
                </div>
            </div>

            <h6 class="mt-3 mb-2">Level-wise Income (5 Levels)</h6>
            <div class="row">
                <div class="col-md-4 mb-3">
                    <label class="form-label">Sponsor Income</label>
                    <input type="number" class="form-control" name="sponsor_income" step="0.01">
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label">Executive Income</label>
                    <input type="number" class="form-control" name="executive_income" step="0.01">
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label">Manager Income</label>
                    <input type="number" class="form-control" name="manager_income" step="0.01">
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label">Star Manager Income</label>
                    <input type="number" class="form-control" name="star_manager_income" step="0.01">
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label">Star Director Income</label>
                    <input type="number" class="form-control" name="star_director_income" step="0.01">
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label">Total Possible Income</label>
                    <input type="number" class="form-control" name="total_possible" step="0.01">
                </div>
            </div>

            <div class="alert alert-info">
                <i class="bi bi-info-circle me-2"></i>
                <strong>Level Structure:</strong><br>
                Level 1: Sponsor (1 member) | Level 2: Executive (2 members)<br>
                Level 3: Manager (4 members) | Level 4: Star Manager (8 members)<br>
                Level 5: Star Director (16 members)
            </div>

            <button type="submit" class="btn btn-primary w-100">Add Plan</button>
        </form>
    </div>

    <div class="text-center text-muted small mt-4 pt-3 border-top">
        &copy; <?= date('Y') ?> MST AI HELP. All rights reserved.
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>