<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
session_start();
include 'db.php';

// Check if user is logged in
if (!isset($_SESSION['user_id']) && !isset($_SESSION['custom_id'])) {
    header("Location: login.php");
    exit;
}


// Get user ID
$user_id = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : 0;

if ($user_id == 0 && isset($_SESSION['custom_id'])) {
    $custom_id = $_SESSION['custom_id'];
    $userQuery = $con->query("SELECT id FROM users WHERE custom_id = '$custom_id'");
    if ($userQuery && $userQuery->num_rows > 0) {
        $userData = $userQuery->fetch_assoc();
        $user_id = $userData['id'];
        $_SESSION['user_id'] = $user_id;
    }
}

// Get user details
$userQuery = $con->query("SELECT id, name, custom_id, total_income, plan_amount FROM users WHERE id = $user_id");
if (!$userQuery || $userQuery->num_rows == 0) {
    header("Location: login.php");
    exit;
}
$user = $userQuery->fetch_assoc();

// =============================================
//  CHECK DIRECT REFERRALS
// =============================================
$directReferralQuery = $con->query("SELECT COUNT(*) as count FROM users WHERE sponsor_id = '" . $user['custom_id'] . "'");
$directReferrals = $directReferralQuery->fetch_assoc()['count'];

$canWithdraw = false;
$errorMsg = '';

if ($directReferrals < 2) {
    $errorMsg = "❌ You need minimum <strong>2 Direct Referrals</strong> to withdraw.<br>Current Direct Referrals: <strong>$directReferrals</strong>";
} else {
    $balance = $user['total_income'] ?? 0;
    if ($balance < 500) {
        $errorMsg = "⚠️ Minimum withdrawal amount is <strong>₹500</strong><br>Your Current Balance: <strong>₹" . number_format($balance) . "</strong>";
    } else {
        $canWithdraw = true;
    }
}

// =============================================
//  CHECK PENDING WITHDRAWAL
// =============================================
$pendingRequest = $con->query("SELECT * FROM withdrawal_requests WHERE user_id = $user_id AND status = 'pending' ORDER BY id DESC LIMIT 1");
$pendingWithdraw = $pendingRequest && $pendingRequest->num_rows > 0 ? $pendingRequest->fetch_assoc() : null;

// =============================================
//  WITHDRAWAL HISTORY
// =============================================
$historyQuery = $con->query("SELECT * FROM withdrawal_requests WHERE user_id = $user_id AND status IN ('approved', 'completed', 'rejected') ORDER BY id DESC LIMIT 5");

// =============================================
//  HANDLE WITHDRAWAL REQUEST (Without request_date)
// =============================================
if ($_SERVER['REQUEST_METHOD'] == 'POST' && $canWithdraw) {
    $amount = (float)$_POST['amount'];
    
    if ($amount < 500) {
        $errorMsg = "Minimum withdrawal amount is ₹500!";
    } elseif ($amount > $user['total_income']) {
        $errorMsg = "Insufficient balance!";
    } else {
        $pendingCheck = $con->query("SELECT id FROM withdrawal_requests WHERE user_id = $user_id AND status = 'pending'");
        if ($pendingCheck && $pendingCheck->num_rows > 0) {
            $errorMsg = "You already have a pending withdrawal request!";
        } else {
            // ✅ Remove request_date from INSERT (DB will auto-set)
            $stmt = $con->prepare("INSERT INTO withdrawal_requests (user_id, amount, status, is_auto, admin_remark) VALUES (?, ?, 'pending', 0, 'Manual withdrawal request')");
            $stmt->bind_param("id", $user_id, $amount);
            
            if ($stmt->execute()) {
                $_SESSION['success'] = "Withdrawal request submitted successfully!";
                header("Location: withdraw2.php");
                exit;
            } else {
                $errorMsg = "Failed to submit request: " . $stmt->error;
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Withdraw - MST AI HELP</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', sans-serif; background: #f0f4f8; min-height: 100vh; }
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
        .sidebar .brand { padding: 0px; text-align: center; border-bottom: 1px solid rgba(255,255,255,0.1); }
        .sidebar .brand h3 { font-weight: 700; margin: 0; color: #4ecdc4; }
        .sidebar .brand p { font-size: 12px; opacity: 0.7; margin: 5px 0 0; }
        .sidebar .user-profile { padding: 20px; text-align: center; border-bottom: 1px solid rgba(255,255,255,0.1); }
        .sidebar .user-profile img { width: 60px; height: 60px; border-radius: 50%; border: 3px solid #4ecdc4; object-fit: cover; }
        .sidebar .user-profile h5 { margin: 10px 0 2px; font-size: 14px; font-weight: 600; }
        .sidebar .user-profile small { opacity: 0.7; font-size: 11px; }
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
        .top-header .left h4 { color: #1a4d44; font-weight: 700; margin: 0; }
        .top-header .left small { color: #888; }
        .top-header .right { display: flex; align-items: center; gap: 15px; }
        .top-header .right .logout-btn { color: #dc3545; font-size: 20px; transition: 0.3s; }
        .top-header .right .logout-btn:hover { transform: scale(1.1); }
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
        .withdraw-card {
            background: white;
            border-radius: 16px;
            padding: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            max-width: 700px;
            margin: 0 auto;
        }
        .status-box {
            padding: 20px;
            border-radius: 12px;
            text-align: center;
            margin-bottom: 20px;
        }
        .status-box.success { background: #d4edda; border: 2px solid #28a745; color: #155724; }
        .status-box.error { background: #f8d7da; border: 2px solid #dc3545; color: #721c24; }
        .status-box.warning { background: #fff3cd; border: 2px solid #ffc107; color: #856404; }
        .status-box .icon { font-size: 48px; display: block; margin-bottom: 10px; }
        .form-control { border-radius: 8px; border: 2px solid #e0e0e0; padding: 10px 15px; }
        .form-control:focus { border-color: #2c7a6e; box-shadow: 0 0 0 0.2rem rgba(44, 122, 110, 0.25); }
        .btn-withdraw {
            background: linear-gradient(135deg, #2c7a6e, #1a4d44);
            color: white;
            border: none;
            padding: 14px;
            border-radius: 10px;
            font-weight: 700;
            width: 100%;
            transition: all 0.3s;
        }
        .btn-withdraw:hover { transform: translateY(-2px); box-shadow: 0 8px 25px rgba(44,122,110,0.3); color: white; }
        @media (max-width: 992px) {
            .sidebar { width: 70px; }
            .sidebar .brand h3, .sidebar .brand p, .sidebar .user-profile h5, .sidebar .user-profile small, .sidebar ul li a span { display: none; }
            .sidebar .user-profile img { width: 40px; height: 40px; }
            .sidebar ul li { padding: 12px 15px; text-align: center; }
            .sidebar ul li a { justify-content: center; }
            .sidebar ul li a i { font-size: 18px; }
            .main-content { margin-left: 70px; padding: 15px; }
        }
        @media (max-width: 576px) {
            .main-content { padding: 10px; }
            .withdraw-card { padding: 20px; }
        }
         .sidebar .brand img {
            width: 256px;
        }   
        @media (max-width:425px){
            .sidebar .brand img {
              width: 66px;
           }
        }
    </style>
</head>
<body>

<!-- ===== SIDEBAR ===== -->
<div class="sidebar">
    <div class="brand"><h3>
        <!-- <i class="bi bi-tree-fill"></i> 
        MST</h3><p>AI HELP</p> -->
         <img src="../images/roarguru_img.png"  alt=""> 
            </div>
    <div class="user-profile">
        <img src="users_image/default.png" alt="Profile">
        <h5><?= htmlspecialchars($user['name']) ?></h5>
        <small>ID: <?= htmlspecialchars($user['custom_id']) ?></small>
    </div>
    <ul>
        <li><a href="dash.php"><i class="bi bi-speedometer2"></i><span>Dashboard</span></a></li>
        <li><a href="profile.php"><i class="bi bi-person"></i><span>Profile</span></a></li>
        <li><a href="tree.php"><i class="bi bi-diagram-3"></i><span>Genealogy</span></a></li>
        <li><a href="team.php"><i class="bi bi-people"></i><span>My Team</span></a></li>
        <li><a href="income_report.php"><i class="bi bi-graph-up"></i><span>Income Report</span></a></li>
        <li class="active"><a href="withdraw2.php"><i class="bi bi-wallet2"></i><span>Withdraw</span></a></li>
        <li><a href="with_history.php"><i class="bi bi-clock-history"></i><span>History</span></a></li>
         <li class="active"><a href="plan.php"><i class="bi bi-arrow-up-circle"></i><span>Plans</span></a></li>
                 <li><a href="kyc_addUser.php"><i class="bi bi-shield-check"></i><span>KYC</span></a></li>
        <li><a href="kyc_details.php"><i class="bi bi-shield-check"></i><span>KYC Details</span></a></li>
        <!-- <li><a href="support.php"><i class="bi bi-headset"></i><span>Support</span></a></li> -->
        <li><a href="logout.php"><i class="bi bi-box-arrow-right"></i><span>Logout</span></a></li>
    </ul>
</div>

<!-- ===== MAIN CONTENT ===== -->
<div class="main-content">

    <!-- ===== TOP HEADER ===== -->
    <div class="top-header">
        <div class="left">
            <h4><i class="bi bi-wallet2 me-2"></i>Withdraw</h4>
            <small>
                <i class="bi bi-person-badge me-1"></i>
                <?= htmlspecialchars($user['custom_id']) ?>
                <span class="plan-badge <?= $user['plan_amount'] == 399 ? 'Starter' : ($user['plan_amount'] == 599 ? 'Bronze' : 'Silver') ?> ms-2">
                    <?= $user['plan_amount'] == 399 ? 'Starter' : ($user['plan_amount'] == 599 ? 'Bronze' : 'Silver') ?>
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

    <!-- ===== WITHDRAW CARD ===== -->
    <div class="withdraw-card">

        <!-- ============================================= -->
        <!--  PENDING WITHDRAWAL STATUS -->
        <!-- ============================================= -->
        <?php if ($pendingWithdraw): ?>
        <div class="alert alert-warning alert-dismissible fade show">
            <i class="bi bi-clock-history me-2"></i>
            <strong>Withdrawal Request Pending!</strong>
            Your withdrawal request of <strong>₹<?= number_format($pendingWithdraw['amount']) ?></strong> is currently 
            <span class="badge bg-warning text-dark">Pending</span>.
            <br>
            <small>Requested on: <?= date('d M Y, h:i A', strtotime($pendingWithdraw['request_date'])) ?></small>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php endif; ?>

        <!-- ============================================= -->
        <!--  WITHDRAWAL HISTORY -->
        <!-- ============================================= -->
        <?php if ($historyQuery && $historyQuery->num_rows > 0): ?>
        <div class="mb-3">
            <h6 class="text-muted"><i class="bi bi-clock-history me-2"></i>Recent Withdrawal History</h6>
            <div class="table-responsive">
                <table class="table table-sm table-hover">
                    <thead>
                        <tr>
                            <th>Amount</th>
                            <th>Status</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($h = $historyQuery->fetch_assoc()): ?>
                        <tr>
                            <td>₹<?= number_format($h['amount']) ?></td>
                            <td>
                                <span class="badge bg-<?= $h['status'] == 'approved' ? 'success' : ($h['status'] == 'rejected' ? 'danger' : 'info') ?>">
                                    <?= ucfirst($h['status']) ?>
                                </span>
                                <?php if (!empty($h['admin_remark'])): ?>
                                    <br>
                                    <small class="text-muted"><?= htmlspecialchars($h['admin_remark']) ?></small>
                                <?php endif; ?>
                            </td>
                            <td><small><?= date('d M Y', strtotime($h['request_date'])) ?></small></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>

        <!-- ============================================= -->
        <!--  SUCCESS/ERROR MESSAGES -->
        <!-- ============================================= -->
        <?php if (isset($_SESSION['success'])): ?>
        <div class="alert alert-success alert-dismissible fade show">
            <i class="bi bi-check-circle-fill me-2"></i>
            <?= $_SESSION['success'] ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php unset($_SESSION['success']); endif; ?>

        <?php if ($errorMsg): ?>
        <div class="status-box error">
            <span class="icon"><?= strpos($errorMsg, '❌') !== false ? '🚫' : '⚠️' ?></span>
            <?= $errorMsg ?>
        </div>
        <?php endif; ?>

        <!-- ===== STATUS SUMMARY ===== -->
        <div class="row g-3 mb-4">
            <div class="col-md-4">
                <div class="text-center p-3 bg-light rounded">
                    <small class="text-muted">Balance</small>
                    <h4 class="text-success">₹<?= number_format($user['total_income'] ?? 0) ?></h4>
                </div>
            </div>
            <div class="col-md-4">
                <div class="text-center p-3 bg-light rounded">
                    <small class="text-muted">Direct Referrals</small>
                    <h4 class="text-primary"><?= $directReferrals ?></h4>
                    <small><?= $directReferrals >= 2 ? '✅ Minimum met' : "❌ Need " . (2 - $directReferrals) . " more" ?></small>
                </div>
            </div>
            <div class="col-md-4">
                <div class="text-center p-3 bg-light rounded">
                    <small class="text-muted">Status</small>
                    <h4 class="<?= $canWithdraw ? 'text-success' : 'text-danger' ?>">
                        <?= $canWithdraw ? '✅ Eligible' : '❌ Not Eligible' ?>
                    </h4>
                </div>
            </div>
        </div>

        <!-- ===== WITHDRAW FORM ===== -->
        <?php if ($canWithdraw && !$pendingWithdraw): ?>
        <form method="POST">
            <h6 class="mb-3"><i class="bi bi-cash-coin me-2"></i>Withdrawal Details</h6>
            
            <div class="mb-3">
                <label class="form-label">Amount (₹)</label>
                <input type="number" class="form-control" name="amount" 
                       value="<?= min(500, $user['total_income']) ?>" 
                       min="500" max="<?= $user['total_income'] ?>" required>
                <small class="text-muted">Min: ₹500 | Max: ₹<?= number_format($user['total_income']) ?></small>
            </div>

            <div class="alert alert-info">
                <i class="bi bi-info-circle me-2"></i>
                <strong>Note:</strong> Please complete your KYC details in the profile section before withdrawal.
                <br>
                <small>Your withdrawal will be processed after KYC verification.</small>
            </div>

            <button type="submit" class="btn-withdraw">
                <i class="bi bi-cash-coin me-2"></i>Submit Withdrawal Request
            </button>
        </form>
        <?php elseif ($pendingWithdraw): ?>
        <div class="status-box warning">
            <span class="icon">⏳</span>
            <h5>Withdrawal Request Pending</h5>
            <p class="mb-0">Your withdrawal request is being processed by admin.</p>
            <a href="with_history.php" class="btn btn-sm btn-primary mt-2">View History</a>
        </div>
        <?php elseif (!$canWithdraw && !$errorMsg): ?>
        <div class="status-box warning">
            <span class="icon">🔒</span>
            <h5>Withdrawal Locked</h5>
            <p class="mb-0">You need minimum 2 direct referrals and ₹500 balance to withdraw.</p>
            <a href="dash.php" class="btn btn-sm btn-primary mt-2">Go to Dashboard</a>
        </div>
        <?php endif; ?>

        <div class="text-center mt-3">
            <a href="with_history.php" class="text-muted text-decoration-none">
                <i class="bi bi-clock-history me-1"></i>View Full Withdrawal History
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