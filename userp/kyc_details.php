<?php
session_start();
include('db.php');

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$custom_id = $_SESSION['custom_id'] ?? '';
$user_name = $_SESSION['user_name'] ?? 'User';

// Get user details for header
$userQuery = $con->query("SELECT name, custom_id, plan_amount FROM users WHERE id = $user_id");
if ($userQuery && $userQuery->num_rows > 0) {
    $userData = $userQuery->fetch_assoc();
    $user_name = $userData['name'] ?? 'User';
    $custom_id = $userData['custom_id'] ?? '';
    $plan_amount = $userData['plan_amount'] ?? 0;
}

$status = '';
$kyc_data = null;
$reason = '';

// Check Approved
$check = mysqli_query($con, "SELECT * FROM approved_kyc WHERE user_id = '$user_id'");
if (mysqli_num_rows($check) > 0) {
    $kyc_data = mysqli_fetch_assoc($check);
    $status = 'Approved';
} else {
    // Check Pending
    $check = mysqli_query($con, "SELECT * FROM kyc_data WHERE user_id = '$user_id'");
    if (mysqli_num_rows($check) > 0) {
        $kyc_data = mysqli_fetch_assoc($check);
        $status = 'Pending';
    } else {
        // Check Rejected
        $check = mysqli_query($con, "SELECT * FROM rejected_kyc WHERE user_id = '$user_id'");
        if (mysqli_num_rows($check) > 0) {
            $kyc_data = mysqli_fetch_assoc($check);
            $reason = $kyc_data['reason'] ?? 'No reason provided';
            $status = 'Rejected';
        }
    }
}

// Plan name
function getPlanName($amount) {
    if ($amount == 399) return "Starter";
    elseif ($amount == 599) return "Bronze";
    elseif ($amount == 999) return "Silver";
    else return "Standard";
}
$plan_name = getPlanName($plan_amount ?? 0);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>KYC Details - MST AI HELP</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f0f4f8;
            min-height: 100vh;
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

        /* ===== KYC DETAILS CARD ===== */
        .kyc-card {
            background: white;
            border-radius: 16px;
            padding: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            max-width: 750px;
            margin: 0 auto;
        }
        .kyc-card h4 {
            color: #1a4d44;
            font-weight: 700;
            border-bottom: 3px solid #2c7a6e;
            padding-bottom: 12px;
            margin-bottom: 25px;
        }

        .status-badge {
            padding: 6px 20px;
            border-radius: 20px;
            font-size: 14px;
            font-weight: 600;
            display: inline-block;
        }
        .status-badge.approved { background: #d4edda; color: #155724; }
        .status-badge.pending { background: #fff3cd; color: #856404; }
        .status-badge.rejected { background: #f8d7da; color: #721c24; }

        .kyc-table tr td:first-child {
            font-weight: 600;
            width: 180px;
            color: #555;
            background: #f8f9fa;
        }
        .kyc-table tr td {
            padding: 12px 15px;
            vertical-align: middle;
            border-bottom: 1px solid #f0f0f0;
        }
        .image-cell img {
            max-width: 150px;
            max-height: 150px;
            border-radius: 8px;
            border: 2px solid #e0e0e0;
            object-fit: cover;
        }
        .kyc-table .image-cell .image-label {
            font-size: 12px;
            color: #888;
            display: block;
            margin-top: 5px;
        }
        .kyc-table .rejection-reason {
            background: #fef3f2;
            border-left: 4px solid #dc3545;
        }

        .btn-add-kyc {
            background: linear-gradient(135deg, #2c7a6e, #1a4d44);
            color: white;
            border: none;
            padding: 12px 30px;
            border-radius: 8px;
            font-weight: 700;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-block;
        }
        .btn-add-kyc:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(44, 122, 110, 0.3);
            color: white;
        }

        /* ===== RESPONSIVE ===== */
        @media (max-width: 992px) {
            .main-content {
                margin-left: 70px;
                padding: 15px;
            }
            .kyc-table tr td:first-child {
                width: 120px;
                font-size: 13px;
            }
        }

        @media (max-width: 576px) {
            .main-content {
                padding: 10px;
            }
            .kyc-card {
                padding: 20px;
            }
            .top-header {
                padding: 10px 15px;
            }
            .top-header .left h4 {
                font-size: 16px;
            }
            .kyc-table tr td {
                padding: 8px 10px;
                font-size: 13px;
            }
            .kyc-table tr td:first-child {
                width: 100px;
                font-size: 12px;
            }
            .kyc-table .image-cell img {
                max-width: 100px;
                max-height: 100px;
            }
            .kyc-card h4 {
                font-size: 18px;
            }
        }

        /* Scrollbar */
        .sidebar::-webkit-scrollbar { width: 4px; }
        .sidebar::-webkit-scrollbar-thumb { background: #4ecdc4; border-radius: 10px; }
    </style>
</head>
<body>

<!-- ===== SIDEBAR ===== -->
<?php include 'user_sidebar.php'; ?>

<!-- ===== MAIN CONTENT ===== -->
<div class="main-content">

    <!-- ===== TOP HEADER ===== -->
    <div class="top-header">
        <div class="left">
            <h4><i class="bi bi-shield-check me-2"></i>KYC Details</h4>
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

    <!-- ===== KYC CARD ===== -->
    <div class="kyc-card">

        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
            <h4><i class="bi bi-file-earmark-text me-2"></i>KYC Status</h4>
            <?php if ($status): ?>
                <span class="status-badge <?= strtolower($status) ?>">
                    <i class="bi <?= $status == 'Approved' ? 'bi-check-circle' : ($status == 'Pending' ? 'bi-clock' : 'bi-x-circle') ?> me-1"></i>
                    <?= $status ?>
                </span>
            <?php endif; ?>
        </div>

        <?php if ($kyc_data): ?>
            <table class="table table-bordered kycf-table mt-3">
                <tr>
                    <td><i class="bi bi-person me-2"></i>Full Name</td>
                    <td><strong><?= htmlspecialchars($kyc_data['name'] ?? 'N/A') ?></strong></td>
                </tr>
                <tr>
                    <td><i class="bi bi-bank me-2"></i>Bank Name</td>
                    <td><?= htmlspecialchars($kyc_data['bank_name'] ?? 'N/A') ?></td>
                </tr>
                <tr>
                    <td><i class="bi bi-credit-card me-2"></i>Account Number</td>
                    <td><?= htmlspecialchars($kyc_data['account_number'] ?? 'N/A') ?></td>
                </tr>
                <tr>

                    <td><i class="bi bi-code-square me-2"></i>IFSC Code</td>
                    <td><?= htmlspecialchars($kyc_data['ifsc_code'] ?? 'N/A') ?></td>
                </tr>
                <?php if (!empty($kyc_data['aadhar_front'])): ?>
                <tr>
                    <td><i class="bi bi-card-image me-2"></i>Aadhar Front</td>
                    <td class="image-cell">
                        <img src="<?= htmlspecialchars($kyc_data['aadhar_front']) ?>" alt="Aadhar Front">
                        <span class="image-label">Aadhar Card (Front)</span>
                    </td>
                </tr>
                <?php endif; ?>
                <?php if (!empty($kyc_data['aadhar_back'])): ?>
                <tr>
                    <td><i class="bi bi-card-image me-2"></i>Aadhar Back</td>
                    <td class="image-cell">
                        <img src="<?= htmlspecialchars($kyc_data['aadhar_back']) ?>" alt="Aadhar Back">
                        <span class="image-label">Aadhar Card (Back)</span>
                    </td>
                </tr>
                <?php endif; ?>
                <?php if (!empty($kyc_data['pan_card'])): ?>
                <tr>
                    <td><i class="bi bi-card-image me-2"></i>Pan Card</td>
                    <td class="image-cell">
                        <img src="<?= htmlspecialchars($kyc_data['pan_card']) ?>" alt="Pan Card">
                        <span class="image-label">Pan Card</span>
                    </td>
                </tr>
                <tr>
    <th>Passbook Photo</th>
     <td>
            <?php if (!empty($num['passbook_photo'])): ?>
                <img src="<?= htmlspecialchars($num['passbook_photo']) ?>" class="img-thumb zoomable" alt="Passbook" width="80">
            <?php else: ?>
                <span class="text-muted">N/A</span>
            <?php endif; ?>
        </td>
</tr>
                <?php endif; ?>
                <?php if ($status === 'Rejected' && !empty($reason)): ?>
                <tr class="rejection-reason">
                    <td><i class="bi bi-exclamation-triangle text-danger me-2"></i>Rejection Reason</td>
                    <td class="text-danger">
                        <i class="bi bi-x-circle me-1"></i>
                        <?= htmlspecialchars($reason) ?>
                    </td>
                </tr>
                <?php endif; ?>
                <?php if (!empty($kyc_data['submitted_at'])): ?>
                <tr>
                    <td><i class="bi bi-clock me-2"></i>Submitted On</td>
                    <td><?= date('d M Y, h:i A', strtotime($kyc_data['submitted_at'])) ?></td>
                </tr>
                <?php endif; ?>
            </table>

            <?php if ($status === 'Rejected'): ?>
                <div class="text-center mt-3">
                    <a href="kyc.php" class="btn-add-kyc">
                        <i class="bi bi-arrow-repeat me-2"></i>Re-submit KYC
                    </a>
                </div>
            <?php endif; ?>

        <?php else: ?>
            <div class="text-center py-4">
                <i class="bi bi-file-earmark-x display-1 text-muted d-block mb-3"></i>
                <h5>No KYC Data Found</h5>
                <p class="text-muted">You haven't submitted your KYC yet.</p>
                <a href="kyc_addUser.php" class="btn-add-kyc mt-2">
                    <i class="bi bi-plus-circle me-2"></i>Submit KYC Now
                </a>
            </div>
        <?php endif; ?>

        <div class="text-center mt-3">
            <a href="dash.php" class="text-muted text-decoration-none">
                <i class="bi bi-arrow-left me-1"></i>Back to Dashboard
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