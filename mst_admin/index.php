<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}
include 'db.php';

// Statistics
$totalUsers = $con->query("SELECT COUNT(*) as count FROM users")->fetch_assoc()['count'];
$activeUsers = $con->query("SELECT COUNT(*) as count FROM users WHERE status = 'active'")->fetch_assoc()['count'];
$blockedUsers = $con->query("SELECT COUNT(*) as count FROM users WHERE status = 'blocked'")->fetch_assoc()['count'];

$totalIncome = $con->query("SELECT SUM(total_income) as total FROM users")->fetch_assoc()['total'] ?? 0;
$totalWithdrawal = $con->query("SELECT SUM(amount) as total FROM withdrawal_requests WHERE status IN ('approved', 'completed')")->fetch_assoc()['total'] ?? 0;
$pendingWithdrawals = $con->query("SELECT COUNT(*) as count FROM withdrawal_requests WHERE status = 'pending'")->fetch_assoc()['count'];

$todayRegistrations = $con->query("SELECT COUNT(*) as count FROM users WHERE DATE(createdat) = CURDATE()")->fetch_assoc()['count'];
$todayIncome = $con->query("SELECT SUM(amount) as total FROM commissions WHERE DATE(created_at) = CURDATE()")->fetch_assoc()['total'] ?? 0;

$recentUsers = $con->query("SELECT * FROM users ORDER BY id DESC LIMIT 5");
$recentWithdrawals = $con->query("SELECT * FROM withdrawal_requests ORDER BY id DESC LIMIT 5");

// Plan-wise user count
$planCounts = $con->query("SELECT plan_amount, COUNT(*) as count FROM users GROUP BY plan_amount");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Dashboard - MST AI HELP</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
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
        
        .stat-card {
            background: white;
            border-radius: 16px;
            padding: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            transition: all 0.3s ease;
            height: 100%;
            border-left: 4px solid #4ecdc4;
        }
        .stat-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.1);
        }
        .stat-card .icon {
            font-size: 28px;
            margin-bottom: 10px;
        }
        .stat-card .label {
            font-size: 13px;
            color: #888;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .stat-card .value {
            font-size: 28px;
            font-weight: 800;
            color: #1a1a2e;
            margin: 5px 0;
        }
        .stat-card .sub {
            font-size: 13px;
            color: #666;
        }
        .stat-card.green { border-left-color: #28a745; }
        .stat-card.orange { border-left-color: #fd7e14; }
        .stat-card.red { border-left-color: #dc3545; }
        .stat-card.blue { border-left-color: #007bff; }
        .stat-card.purple { border-left-color: #6f42c1; }
        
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
            .stat-card .value {
                font-size: 20px;
            }
        }
    </style>
</head>
<body>

<?php include 'sidebar.php'; ?>

<div class="main-content">
    <?php include 'header.php'; ?>

    <!-- Stats Cards -->
    <div class="row g-3 mb-4">
        <div class="col-lg-3 col-md-6">
            <div class="stat-card blue">
                <div class="icon"><i class="bi bi-people"></i></div>
                <div class="label">Total Users</div>
                <div class="value"><?= number_format($totalUsers) ?></div>
                <div class="sub">Active: <?= $activeUsers ?> | Blocked: <?= $blockedUsers ?></div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6">
            <div class="stat-card green">
                <div class="icon"><i class="bi bi-coin"></i></div>
                <div class="label">Total Income</div>
                <div class="value">₹<?= number_format($totalIncome) ?></div>
                <div class="sub">Today: ₹<?= number_format($todayIncome) ?></div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6">
            <div class="stat-card orange">
                <div class="icon"><i class="bi bi-cash"></i></div>
                <div class="label">Total Withdrawn</div>
                <div class="value">₹<?= number_format($totalWithdrawal) ?></div>
                <div class="sub">Pending: <?= $pendingWithdrawals ?></div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6">
            <div class="stat-card purple">
                <div class="icon"><i class="bi bi-person-plus"></i></div>
                <div class="label">Today Registrations</div>
                <div class="value"><?= number_format($todayRegistrations) ?></div>
                <div class="sub">New members today</div>
            </div>
        </div>
    </div>

    <!-- Plan-wise Users -->
    <div class="row g-3 mb-4">
        <div class="col-md-6">
            <div class="card shadow-sm">
                <div class="card-header bg-white">
                    <h6 class="mb-0"><i class="bi bi-pie-chart me-2"></i>Plan-wise Users</h6>
                </div>
                <div class="card-body">
                    <?php if ($planCounts && $planCounts->num_rows > 0): ?>
                    <div class="list-group list-group-flush">
                        <?php while ($plan = $planCounts->fetch_assoc()): ?>
                        <div class="list-group-item d-flex justify-content-between align-items-center">
                            <span>₹<?= number_format($plan['plan_amount']) ?> Plan</span>
                            <span class="badge bg-primary rounded-pill"><?= $plan['count'] ?> users</span>
                        </div>
                        <?php endwhile; ?>
                    </div>
                    <?php else: ?>
                    <p class="text-muted">No users found</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card shadow-sm">
                <div class="card-header bg-white">
                    <h6 class="mb-0"><i class="bi bi-clock-history me-2"></i>Quick Actions</h6>
                </div>
                <div class="card-body">
                    <div class="d-grid gap-2">
                        <a href="users.php" class="btn btn-outline-primary"><i class="bi bi-people me-2"></i>View All Users</a>
                        <a href="withdrawals.php" class="btn btn-outline-warning"><i class="bi bi-cash-coin me-2"></i>Pending Withdrawals (<?= $pendingWithdrawals ?>)</a>
                        <a href="plans.php" class="btn btn-outline-success"><i class="bi bi-coin me-2"></i>Manage Plans</a>
                        <a href="support.php" class="btn btn-outline-info"><i class="bi bi-headset me-2"></i>Support Tickets</a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Activities -->
    <div class="row g-3">
        <div class="col-md-6">
            <div class="card shadow-sm">
                <div class="card-header bg-white">
                    <h6 class="mb-0"><i class="bi bi-person-plus me-2"></i>Recent Registrations</h6>
                </div>
                <div class="card-body">
                    <?php if ($recentUsers && $recentUsers->num_rows > 0): ?>
                    <div class="list-group list-group-flush">
                        <?php while ($user = $recentUsers->fetch_assoc()): ?>
                        <div class="list-group-item d-flex justify-content-between align-items-center">
                            <div>
                                <strong><?= htmlspecialchars($user['name']) ?></strong>
                                <br>
                                <small class="text-muted">ID: <?= htmlspecialchars($user['custom_id']) ?></small>
                            </div>
                            <span class="badge bg-<?= $user['status'] == 'active' ? 'success' : 'danger' ?>">
                                <?= ucfirst($user['status']) ?>
                            </span>
                        </div>
                        <?php endwhile; ?>
                    </div>
                    <?php else: ?>
                    <p class="text-muted">No recent registrations</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card shadow-sm">
                <div class="card-header bg-white">
                    <h6 class="mb-0"><i class="bi bi-cash me-2"></i>Recent Withdrawals</h6>
                </div>
                <div class="card-body">
                    <?php if ($recentWithdrawals && $recentWithdrawals->num_rows > 0): ?>
                    <div class="list-group list-group-flush">
                        <?php while ($wd = $recentWithdrawals->fetch_assoc()): ?>
                        <div class="list-group-item d-flex justify-content-between align-items-center">
                            <div>
                                <strong>₹<?= number_format($wd['amount']) ?></strong>
                                <br>
                                <small class="text-muted">User: <?= $wd['user_id'] ?></small>
                            </div>
                            <span class="badge bg-<?= $wd['status'] == 'pending' ? 'warning' : ($wd['status'] == 'approved' ? 'success' : 'danger') ?>">
                                <?= ucfirst($wd['status']) ?>
                            </span>
                        </div>
                        <?php endwhile; ?>
                    </div>
                    <?php else: ?>
                    <p class="text-muted">No recent withdrawals</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <div class="text-center text-muted small mt-4 pt-3 border-top">
        &copy; <?= date('Y') ?> MST AI HELP. All rights reserved.
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>