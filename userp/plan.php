<?php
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
$userQuery = $con->query("SELECT id, name, custom_id, plan_amount, total_income, status FROM users WHERE id = $user_id");
if (!$userQuery || $userQuery->num_rows == 0) {
    header("Location: login.php");
    exit;
}
$user = $userQuery->fetch_assoc();

$current_plan = $user['plan_amount'] ?? 0;
$user_name = $user['name'];
$custom_id = $user['custom_id'];
$total_income = $user['total_income'] ?? 0;

// =============================================
//  GET PLAN NAME
// =============================================
function getPlanName($amount) {
    if ($amount == 399) return "Starter";
    elseif ($amount == 599) return "Bronze";
    elseif ($amount == 999) return "Silver";
    else return "Standard";
}
$plan_name = getPlanName($current_plan);

// =============================================
//  HANDLE PLAN UPGRADE
// =============================================
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['upgrade_plan'])) {
    $new_plan_amount = (float)$_POST['new_plan_amount'];
    $current_plan = (float)$user['plan_amount'];
    
    // Check if new plan is higher than current
    if ($new_plan_amount <= $current_plan) {
        $error = "❌ You can only upgrade to a higher plan!";
    } else {
        // Calculate difference
        $difference = $new_plan_amount - $current_plan;
        $balance = $total_income;
        
        if ($balance < $difference) {
            $need_more = $difference - $balance;
            $error = "⚠️ <strong>Insufficient balance to upgrade!</strong><br>
                     Need: ₹" . number_format($difference) . "<br>
                     Your Balance: ₹" . number_format($balance) . "<br>
                     <strong>You need ₹" . number_format($need_more) . " more to upgrade.</strong><br>
                     <small>Earn more commission or refer more members to increase your balance.</small>";
        } else {
            // Check if user already has pending upgrade request
            $checkUpgrade = $con->query("SELECT id FROM upgrade_requests WHERE user_id = $user_id AND status = 'pending'");
            if ($checkUpgrade && $checkUpgrade->num_rows > 0) {
                $error = "⏳ You already have a pending upgrade request!";
            } else {
                // Insert upgrade request
                $stmt = $con->prepare("INSERT INTO upgrade_requests (user_id, current_plan, requested_plan, status, requested_at) VALUES (?, ?, ?, 'pending', NOW())");
                $stmt->bind_param("iid", $user_id, $current_plan, $new_plan_amount);
                
                if ($stmt->execute()) {
                    $_SESSION['success'] = "✅ Plan upgrade request submitted successfully! You will be notified after admin approval.";
                    header("Location: plan.php");
                    exit;
                } else {
                    $error = "Failed to submit upgrade request: " . $stmt->error;
                }
            }
        }
    }
}

// =============================================
//  CHECK UPGRADE REQUEST STATUS
// =============================================
$upgradeStatus = $con->query("SELECT * FROM upgrade_requests WHERE user_id = $user_id ORDER BY id DESC LIMIT 1");
$pendingUpgrade = $upgradeStatus && $upgradeStatus->num_rows > 0 ? $upgradeStatus->fetch_assoc() : null;

// =============================================
//  GET ALL PLANS
// =============================================
$allPlans = $con->query("SELECT * FROM donation_plans WHERE is_active = 1 ORDER BY amount");

// =============================================
//  GET PLAN COMMISSION DETAILS
// =============================================
$planDetails = $con->query("SELECT * FROM donation_plans WHERE amount = $current_plan");
$planData = $planDetails && $planDetails->num_rows > 0 ? $planDetails->fetch_assoc() : null;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Plans - MST AI HELP</title>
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

        /* ===== PLAN CARD ===== */
        .plan-card {
            background: white;
            border-radius: 16px;
            padding: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }

        .current-plan-box {
            background: linear-gradient(135deg, #2c7a6e, #1a4d44);
            border-radius: 16px;
            padding: 30px;
            color: white;
            text-align: center;
            margin-bottom: 25px;
        }
        .current-plan-box .plan-amount {
            font-size: 48px;
            font-weight: 800;
        }
        .current-plan-box .plan-name {
            font-size: 18px;
            opacity: 0.9;
        }
        .current-plan-box .plan-detail {
            font-size: 14px;
            opacity: 0.7;
            margin-top: 5px;
        }

        .upgrade-card {
            border: 2px solid #e0e0e0;
            border-radius: 12px;
            padding: 20px;
            text-align: center;
            transition: all 0.3s ease;
            height: 100%;
            cursor: pointer;
        }
        .upgrade-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.1);
        }
        .upgrade-card.selected {
            border-color: #2c7a6e;
            background: rgba(44, 122, 110, 0.08);
            box-shadow: 0 0 0 3px rgba(44, 122, 110, 0.2);
        }
        .upgrade-card .amount {
            font-size: 28px;
            font-weight: 700;
            color: #1a4d44;
        }
        .upgrade-card .plan-name {
            font-size: 16px;
            color: #555;
            margin-top: 5px;
        }
        .upgrade-card .income {
            font-size: 13px;
            color: #888;
            margin-top: 8px;
        }
        .upgrade-card .current-badge {
            background: #28a745;
            color: white;
            padding: 2px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            display: inline-block;
            margin-top: 8px;
        }
        .upgrade-card .locked {
            opacity: 0.5;
            cursor: not-allowed;
        }

        .btn-upgrade {
            background: linear-gradient(135deg, #2c7a6e, #1a4d44);
            color: white;
            border: none;
            padding: 12px 30px;
            border-radius: 8px;
            font-weight: 700;
            width: 100%;
            transition: all 0.3s ease;
        }
        .btn-upgrade:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(44, 122, 110, 0.3);
            color: white;
        }
        .btn-upgrade:disabled {
            opacity: 0.5;
            cursor: not-allowed;
            transform: none !important;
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
            .plan-card {
                padding: 20px;
            }
            .current-plan-box .plan-amount {
                font-size: 32px;
            }
            .top-header {
                padding: 10px 15px;
            }
            .top-header .left h4 {
                font-size: 16px;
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
        <h3><i class="bi bi-tree-fill"></i> MST</h3>
        <p>AI HELP</p>
    </div>
    <div class="user-profile">
        <img src="users_image/default.png" alt="Profile">
        <h5><?= htmlspecialchars($user_name) ?></h5>
        <small>ID: <?= htmlspecialchars($custom_id) ?></small>
    </div>
    <ul>
        <li><a href="dash.php"><i class="bi bi-speedometer2"></i><span>Dashboard</span></a></li>
        <li><a href="profile.php"><i class="bi bi-person"></i><span>Profile</span></a></li>
        <li><a href="tree.php"><i class="bi bi-diagram-3"></i><span>Genealogy</span></a></li>
        <li><a href="team.php"><i class="bi bi-people"></i><span>My Team</span></a></li>
        <li><a href="income_report.php"><i class="bi bi-graph-up"></i><span>Income Report</span></a></li>
        <li><a href="withdraw2.php"><i class="bi bi-wallet2"></i><span>Withdraw</span></a></li>
        <li><a href="with_history.php"><i class="bi bi-clock-history"></i><span>History</span></a></li>
        <li class="active"><a href="plan.php"><i class="bi bi-arrow-up-circle"></i><span>Plans</span></a></li>
        <li><a href="kyc.php"><i class="bi bi-shield-check"></i><span>KYC</span></a></li>
        <!-- <li><a href="support.php"><i class="bi bi-headset"></i><span>Support</span></a></li> -->
        <li><a href="logout.php"><i class="bi bi-box-arrow-right"></i><span>Logout</span></a></li>
    </ul>
</div>

<!-- ===== MAIN CONTENT ===== -->
<div class="main-content">

    <!-- ===== TOP HEADER ===== -->
    <div class="top-header">
        <div class="left">
            <h4><i class="bi bi-arrow-up-circle me-2"></i>Plans</h4>
            <small>
                <i class="bi bi-person-badge me-1"></i>
                <?= htmlspecialchars($custom_id) ?>
                <span class="plan-badge <?= $plan_name ?> ms-2">
                    <?= $plan_name ?> Plan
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

    <!-- ===== PLAN CARD ===== -->
    <div class="plan-card">

        <!-- ============================================= -->
        <!--  SUCCESS/ERROR MESSAGES -->
        <!-- ============================================= -->
        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <i class="bi bi-check-circle-fill me-2"></i>
                <?= $_SESSION['success']; unset($_SESSION['success']); ?>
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

        <!-- ============================================= -->
        <!--  PENDING UPGRADE STATUS -->
        <!-- ============================================= -->
        <?php if ($pendingUpgrade && $pendingUpgrade['status'] == 'pending'): ?>
            <div class="alert alert-warning alert-dismissible fade show">
                <i class="bi bi-clock-history me-2"></i>
                <strong>Upgrade Request Pending!</strong>
                Your request to upgrade from ₹<?= number_format($pendingUpgrade['current_plan']) ?> to 
                ₹<?= number_format($pendingUpgrade['requested_plan']) ?> is under review.
                <br>
                <small>Requested on: <?= date('d M Y, h:i A', strtotime($pendingUpgrade['requested_at'])) ?></small>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- ============================================= -->
        <!--  CURRENT PLAN DISPLAY -->
        <!-- ============================================= -->
        <div class="current-plan-box">
            <div class="plan-detail">Your Current Plan</div>
            <div class="plan-amount">₹<?= number_format($current_plan) ?></div>
            <div class="plan-name"><?= $plan_name ?> Plan</div>
            <div class="plan-detail">
                Total Possible Income: ₹<?= number_format($planData['total_possible'] ?? 0) ?>
            </div>
        </div>

        <!-- ============================================= -->
        <!--  AVAILABLE PLANS FOR UPGRADE -->
        <!-- ============================================= -->
        <h5 class="mb-3"><i class="bi bi-arrow-up-circle me-2"></i>Upgrade Plans</h5>
        <p class="text-muted small">Select a higher plan to upgrade. The difference amount will be deducted from your wallet.</p>

        <?php if ($allPlans && $allPlans->num_rows > 0): ?>
        <form method="POST" id="upgradeForm">
            <div class="row g-3">
                <?php while ($plan = $allPlans->fetch_assoc()): 
                    $isCurrent = ($plan['amount'] == $current_plan);
                    $isHigher = ($plan['amount'] > $current_plan);
                    $isLocked = !$isHigher && !$isCurrent;
                    $difference = $plan['amount'] - $current_plan;
                ?>
                <div class="col-md-4 col-sm-6">
                    <div class="upgrade-card <?= $isCurrent ? 'selected' : '' ?> <?= $isLocked ? 'locked' : '' ?>" 
                         onclick="<?= $isHigher || $isCurrent ? "selectPlan(this, '{$plan['amount']}')" : '' ?>"
                         style="<?= $isLocked ? 'cursor: not-allowed;' : '' ?>">
                        <div class="amount">₹<?= number_format($plan['amount']) ?></div>
                        <div class="plan-name"><?= $plan['plan_name'] ?></div>
                        <div class="income">
                            <small>Income: ₹<?= number_format($plan['sponsor_income']) ?> - ₹<?= number_format($plan['total_possible']) ?></small>
                        </div>
                        <?php if ($isCurrent): ?>
                            <span class="current-badge"><i class="bi bi-check-circle"></i> Current Plan</span>
                        <?php elseif ($isLocked): ?>
                            <span class="current-badge" style="background: #dc3545;"><i class="bi bi-lock"></i> Locked</span>
                        <?php else: ?>
                            <span class="current-badge" style="background: #fd7e14;">
                                Upgrade: ₹<?= number_format($difference) ?>
                            </span>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endwhile; ?>
            </div>

            <input type="hidden" name="new_plan_amount" id="selectedPlan" value="">

            <div class="row mt-4">
                <div class="col-md-6 mx-auto">
                    <button type="submit" name="upgrade_plan" class="btn-upgrade" id="upgradeBtn" disabled>
                        <i class="bi bi-arrow-up-circle me-2"></i>Select a Plan to Upgrade
                    </button>
                </div>
            </div>
        </form>
        <?php else: ?>
            <div class="alert alert-info">No upgrade plans available at the moment. Please contact admin.</div>
        <?php endif; ?>

        <!-- ============================================= -->
        <!--  PLAN COMMISSION DETAILS -->
        <!-- ============================================= -->
        <?php if ($planData): ?>
        <div class="mt-4">
            <h6 class="text-muted"><i class="bi bi-layers me-2"></i>Your Plan Commission Structure</h6>
            <div class="row g-2">
                <?php 
                $levelNames = ['Sponsor', 'Executive', 'Manager', 'Star Manager', 'Star Director'];
                $levelIncomes = [
                    $planData['sponsor_income'] ?? 0,
                    $planData['executive_income'] ?? 0,
                    $planData['manager_income'] ?? 0,
                    $planData['star_manager_income'] ?? 0,
                    $planData['star_director_income'] ?? 0
                ];
                for ($i = 0; $i < 5; $i++): 
                ?>
                <div class="col-md-2 col-4">
                    <div class="text-center p-2 bg-light rounded">
                        <div class="text-muted small"><?= $levelNames[$i] ?></div>
                        <div class="fw-bold text-success">₹<?= number_format($levelIncomes[$i]) ?></div>
                    </div>
                </div>
                <?php endfor; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <!-- ===== FOOTER ===== -->
    <div class="text-center text-muted small mt-4 pt-3 border-top">
        &copy; <?= date('Y') ?> MST AI HELP. All rights reserved.
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

<script>
// =============================================
//  SELECT PLAN FUNCTION
// =============================================
function selectPlan(element, amount) {
    // Remove selected class from all cards
    document.querySelectorAll('.upgrade-card').forEach(card => {
        card.classList.remove('selected');
    });
    
    // Add selected class to clicked card
    element.classList.add('selected');
    
    // Set hidden input value
    document.getElementById('selectedPlan').value = amount;
    
    // Enable upgrade button
    const btn = document.getElementById('upgradeBtn');
    btn.disabled = false;
    
    // Get plan name from card
    const planName = element.querySelector('.plan-name').textContent;
    btn.innerHTML = '<i class="bi bi-arrow-up-circle me-2"></i>Upgrade to ' + planName + ' Plan';
}

// =============================================
//  FORM VALIDATION
// =============================================
document.getElementById('upgradeForm').addEventListener('submit', function(e) {
    const selectedPlan = document.getElementById('selectedPlan').value;
    if (!selectedPlan) {
        e.preventDefault();
        alert('Please select a plan to upgrade!');
        return false;
    }
    
    const currentPlan = <?= $current_plan ?>;
    if (parseFloat(selectedPlan) <= currentPlan) {
        e.preventDefault();
        alert('You can only upgrade to a higher plan!');
        return false;
    }
    
    return confirm('Are you sure you want to upgrade your plan? The difference amount will be deducted from your wallet.');
});
</script>

</body>
</html>