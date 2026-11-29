<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}
include 'db.php';

// Total income stats
$totalCommission = $con->query("SELECT SUM(amount) as total FROM commissions")->fetch_assoc()['total'] ?? 0;
$totalLevelIncome = $con->query("SELECT SUM(amount) as total FROM commissions WHERE level > 0")->fetch_assoc()['total'] ?? 0;

// Level-wise income
$levelWise = $con->query("SELECT level, SUM(amount) as total, COUNT(*) as count FROM commissions GROUP BY level ORDER BY level");

// Daily income
$dailyIncome = $con->query("SELECT DATE(created_at) as date, SUM(amount) as total FROM commissions GROUP BY DATE(created_at) ORDER BY date DESC LIMIT 10");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Income Reports - MST AI HELP</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        /* Same styles as previous admin pages */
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
        .stat-card {
            background: white;
            border-radius: 16px;
            padding: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            height: 100%;
            border-left: 4px solid #4ecdc4;
        }
        .stat-card .icon { font-size: 28px; margin-bottom: 10px; }
        .stat-card .label { font-size: 13px; color: #888; font-weight: 600; text-transform: uppercase; }
        .stat-card .value { font-size: 28px; font-weight: 800; color: #1a1a2e; margin: 5px 0; }
        .table-card {
            background: white;
            border-radius: 16px;
            padding: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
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
            .stat-card .value {
                font-size: 20px;
            }
        }
        @media (max-width: 576px) {
            .main-content {
                padding: 10px;
            }
        }
    </style>
</head>
<body>

<?php include 'sidebar.php'; ?>

<div class="main-content">
    <?php include 'header.php'; ?>

    <!-- Stats -->
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="stat-card blue">
                <div class="icon"><i class="bi bi-coin"></i></div>
                <div class="label">Total Commission</div>
                <div class="value">₹<?= number_format($totalCommission) ?></div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="stat-card green">
                <div class="icon"><i class="bi bi-layers"></i></div>
                <div class="label">Level Income</div>
                <div class="value">₹<?= number_format($totalLevelIncome) ?></div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="stat-card orange">
                <div class="icon"><i class="bi bi-cash"></i></div>
                <div class="label">Total Income</div>
                <div class="value">₹<?= number_format($totalCommission + $totalLevelIncome) ?></div>
            </div>
        </div>
    </div>

    <!-- Level-wise Income -->
    <div class="table-card mb-4">
        <h5 class="mb-3"><i class="bi bi-bar-chart me-2"></i>Level-wise Income</h5>
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Level</th>
                        <th>Total Income</th>
                        <th>Transactions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($levelWise && $levelWise->num_rows > 0): ?>
                    <?php while ($row = $levelWise->fetch_assoc()): ?>
                    <tr>
                        <td><strong>Level <?= $row['level'] ?></strong></td>
                        <td>₹<?= number_format($row['total']) ?></td>
                        <td><?= $row['count'] ?></td>
                    </tr>
                    <?php endwhile; ?>
                    <?php else: ?>
                    <tr>
                        <td colspan="3" class="text-center text-muted">No income data found</td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Daily Income -->
    <div class="table-card">
        <h5 class="mb-3"><i class="bi bi-calendar3 me-2"></i>Daily Income (Last 10 Days)</h5>
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Total Income</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($dailyIncome && $dailyIncome->num_rows > 0): ?>
                    <?php while ($row = $dailyIncome->fetch_assoc()): ?>
                    <tr>
                        <td><?= date('d M Y', strtotime($row['date'])) ?></td>
                        <td>₹<?= number_format($row['total']) ?></td>
                    </tr>
                    <?php endwhile; ?>
                    <?php else: ?>
                    <tr>
                        <td colspan="2" class="text-center text-muted">No data found</td>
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