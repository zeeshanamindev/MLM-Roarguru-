<?php
// Enable error reporting for debugging
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Start session at the very top
session_start();

// Include database connection
include 'db.php';

// Check if user is logged in
if (!isset($_SESSION['user_id']) && !isset($_SESSION['custom_id'])) {
    die("<div style='color:red;text-align:center;margin-top:50px;'>
        Please <a href='login.php'>Login</a> first.
    </div>");
}

// Get user ID
$user_id = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : 0;

// If user_id not set but custom_id is set
if ($user_id == 0 && isset($_SESSION['custom_id'])) {
    $custom_id = $_SESSION['custom_id'];
    $userQuery = $con->query("SELECT id, name, custom_id, plan_amount, status, total_income FROM users WHERE custom_id = '$custom_id'");
    if ($userQuery && $userQuery->num_rows > 0) {
        $userData = $userQuery->fetch_assoc();
        $user_id = $userData['id'];
        $_SESSION['user_id'] = $user_id;
        $_SESSION['custom_id'] = $custom_id;
    }
}

// Get user details
$stmt = $con->prepare("SELECT id, name, custom_id, plan_amount, status, total_income FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    die("User not found.");
}

$user = $result->fetch_assoc();
$user_name = $user['name'];
$custom_id = $user['custom_id'];
$plan_amount = $user['plan_amount'] ?? 0;
$total_income = $user['total_income'] ?? 0;

// Get plan name
function getPlanName($amount) {
    if ($amount == 399) return "Starter";
    elseif ($amount == 599) return "Bronze";
    elseif ($amount == 999) return "Silver";
    else return "Standard";
}
$plan_name = getPlanName($plan_amount);

// ===== LEVEL NAMES (5 Levels) =====
$levelNames = [
    1 => 'Sponsor',
    2 => 'Executive',
    3 => 'Manager',
    4 => 'Star Manager',
    5 => 'Star Director'
];

// ============= GET INCOME DATA =============
// Commission income
$query = "SELECT c.id, c.amount, c.level, c.created_at, 
          u.name AS from_user_name, u.custom_id AS from_custom_id
          FROM commissions c
          LEFT JOIN users u ON c.from_user_id = u.id
          WHERE c.user_id = ?
          ORDER BY c.created_at DESC";
$stmt = $con->prepare($query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$commissions = $stmt->get_result();

// Calculate totals
$total_commission = 0;
$level_wise = [1 => 0, 2 => 0, 3 => 0, 4 => 0, 5 => 0];

$commission_data = [];
while ($row = $commissions->fetch_assoc()) {
    $commission_data[] = $row;
    $total_commission += $row['amount'];
    
    if ($row['level'] > 0 && $row['level'] <= 5) {
        $level_wise[$row['level']] += $row['amount'];
    }
}

// Monthly income
$monthly_income = $con->query("
    SELECT DATE_FORMAT(created_at, '%M %Y') as month, 
           SUM(amount) as total 
    FROM commissions 
    WHERE user_id = $user_id 
    GROUP BY YEAR(created_at), MONTH(created_at) 
    ORDER BY created_at DESC 
    LIMIT 6
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Income Report - MST AI HELP</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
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

        /* ===== INCOME CARD ===== */
        .income-card {
            background: white;
            border-radius: 16px;
            padding: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }

        /* ===== STATS BOX ===== */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 15px;
            margin-bottom: 25px;
        }
        .stats-grid .stat-box {
            background: #f8f9fa;
            border-radius: 12px;
            padding: 15px;
            text-align: center;
            border-left: 4px solid #2c7a6e;
        }
        .stats-grid .stat-box .number {
            font-size: 24px;
            font-weight: 800;
            color: #1a4d44;
        }
        .stats-grid .stat-box .label {
            font-size: 12px;
            color: #888;
            font-weight: 600;
            text-transform: uppercase;
        }
        .stats-grid .stat-box .icon {
            font-size: 24px;
            margin-bottom: 5px;
        }
        .stats-grid .stat-box.green { border-left-color: #28a745; }
        .stats-grid .stat-box.orange { border-left-color: #fd7e14; }
        .stats-grid .stat-box.blue { border-left-color: #007bff; }
        .stats-grid .stat-box.purple { border-left-color: #6f42c1; }

        /* ===== TABLE ===== */
        .table-income thead th {
            background: #1a4d44;
            color: white;
            font-weight: 600;
            font-size: 13px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            padding: 12px 15px;
            border: none;
        }
        .table-income tbody td {
            padding: 12px 15px;
            vertical-align: middle;
            border-bottom: 1px solid #f0f0f0;
        }
        .table-income tbody tr:hover {
            background: #f8fffe;
        }
        .table-income tfoot {
            background: #f8f9fa;
            font-weight: 700;
        }
        .table-income tfoot td {
            padding: 12px 15px;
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
            .top-header {
                padding: 10px 15px;
            }
            .top-header .left h4 {
                font-size: 16px;
            }
            .income-card {
                padding: 15px;
            }
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            .stats-grid .stat-box .number {
                font-size: 18px;
            }
            .table-income {
                font-size: 12px;
            }
            .table-income thead th,
            .table-income tbody td,
            .table-income tfoot td {
                padding: 8px 10px;
            }
        }

        /* Scrollbar */
        .sidebar::-webkit-scrollbar { width: 4px; }
        .sidebar::-webkit-scrollbar-thumb { background: #4ecdc4; border-radius: 10px; }
    </style>
<body>

<?php include 'user_sidebar.php'; ?>

<div class="main-content">

    <!-- ===== TOP HEADER ===== -->
    <div class="top-header">
        <div class="left">
            <h4><i class="bi bi-graph-up me-2"></i>Income Report</h4>
            <small>
                <i class="bi bi-person-badge me-1"></i>
                <?= htmlspecialchars($custom_id) ?>
                <span class="plan-badge <?= $plan_name ?> ms-2">
                    <?= $plan_name ?> Plan
                </span>
                <span class="badge bg-success ms-1">Active</span>
            </small>
        </div>
        <div class="right">
            <span class="text-muted small"><?= date('d M Y, h:i A') ?></span>
            <a href="logout.php" class="logout-btn" title="Logout">
                <i class="bi bi-box-arrow-right"></i>
            </a>
        </div>
    </div>

    <!-- ===== INCOME CARD ===== -->
    <div class="income-card">

        <!-- Stats -->
        <div class="stats-grid">
            <div class="stat-box">
                <div class="icon"><i class="bi bi-coin text-success"></i></div>
                <div class="number">₹<?= number_format($total_commission) ?></div>
                <div class="label">Total Income</div>
            </div>
            <div class="stat-box green">
                <div class="icon"><i class="bi bi-bar-chart-fill text-primary"></i></div>
                <div class="number"><?= count($commission_data) ?></div>
                <div class="label">Transactions</div>
            </div>
            <div class="stat-box orange">
                <div class="icon"><i class="bi bi-layers text-warning"></i></div>
                <div class="number">
                    <?php 
                    $levels = array_unique(array_column($commission_data, 'level'));
                    echo count(array_filter($levels));
                    ?>
                </div>
                <div class="label">Levels</div>
            </div>
            <div class="stat-box purple">
                <div class="icon"><i class="bi bi-calendar3 text-info"></i></div>
                <div class="number">
                    <?php 
                    $months = [];
                    foreach ($commission_data as $c) {
                        $months[] = date('Y-m', strtotime($c['created_at']));
                    }
                    echo count(array_unique($months));
                    ?>
                </div>
                <div class="label">Months</div>
            </div>
        </div>

        <!-- ===== LEVEL-WISE INCOME (5 Levels with Names) ===== -->
        <div class="row g-3 mb-4">
            <div class="col-12">
                <h6 class="text-muted mb-2"><i class="bi bi-layers me-2"></i>Level-wise Income</h6>
                <div class="row g-2">
                    <?php for ($i = 1; $i <= 5; $i++): ?>
                    <div class="col-md-2 col-4">
                        <div class="text-center p-2 bg-light rounded">
                            <div class="text-muted small"><?= $levelNames[$i] ?? "Level $i" ?></div>
                            <div class="fw-bold text-success">₹<?= number_format($level_wise[$i] ?? 0) ?></div>
                        </div>
                    </div>
                    <?php endfor; ?>
                </div>
            </div>
        </div>

        <!-- Monthly Income -->
        <?php if ($monthly_income && $monthly_income->num_rows > 0): ?>
        <div class="row g-3 mb-4">
            <div class="col-12">
                <h6 class="text-muted mb-2"><i class="bi bi-calendar-month me-2"></i>Recent Monthly Income</h6>
                <div class="row g-2">
                    <?php while ($month = $monthly_income->fetch_assoc()): ?>
                    <div class="col-md-2 col-6">
                        <div class="text-center p-2 bg-light rounded">
                            <div class="text-muted small"><?= $month['month'] ?></div>
                            <div class="fw-bold text-success">₹<?= number_format($month['total']) ?></div>
                        </div>
                    </div>
                    <?php endwhile; ?>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- ===== INCOME TABLE ===== -->
        <h6 class="text-muted mb-3"><i class="bi bi-table me-2"></i>Transaction History</h6>
        <div class="table-responsive">
            <table class="table table-income">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>From</th>
                        <th>From ID</th>
                        <th>Amount</th>
                        <th>Level</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($commission_data)): ?>
                    <?php $sn = 1; foreach ($commission_data as $row): ?>
                    <tr>
                        <td><?= $sn++ ?></td>
                        <td><?= htmlspecialchars($row['from_user_name'] ?? '-') ?></td>
                        <td><?= htmlspecialchars($row['from_custom_id'] ?? '-') ?></td>
                        <td class="fw-bold text-success">₹<?= number_format($row['amount'], 2) ?></td>
                        <td>
                            <span class="badge bg-info text-dark">
                                <?= $levelNames[$row['level']] ?? $row['level'] ?>
                            </span>
                        </td>
                        <td><small><?= date('d M Y, h:i A', strtotime($row['created_at'])) ?></small></td>
                    </tr>
                    <?php endforeach; ?>
                    <?php else: ?>
                    <tr>
                        <td colspan="6" class="text-center py-4">
                            <i class="bi bi-inbox display-4 d-block mb-2 text-muted"></i>
                            <p class="text-muted">No income records found.</p>
                        </td>
                    </tr>
                    <?php endif; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="3" class="text-end fw-bold">Total Income</td>
                        <td colspan="3" class="fw-bold text-success">
                            ₹<?= number_format($total_commission, 2) ?>
                        </td>
                    </tr>
                </tfoot>
            </table>
        </div>

        <!-- Export Button -->
        <div class="d-flex justify-content-end mt-3">
            <a href="export_income.php" class="btn btn-sm btn-outline-success me-2">
                <i class="bi bi-file-excel me-1"></i>Export Excel
            </a>
            <a href="print_income.php" class="btn btn-sm btn-outline-primary" target="_blank">
                <i class="bi bi-printer me-1"></i>Print
            </a>
        </div>

    </div>

    <!-- ===== FOOTER ===== -->
    <div class="text-center text-muted small mt-4 pt-3 border-top">
        &copy; <?= date('Y') ?> MST AI HELP. All rights reserved.
    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>