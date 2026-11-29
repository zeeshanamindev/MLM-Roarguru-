<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}
include 'db.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$wd = $con->query("SELECT * FROM withdrawal_requests WHERE id = $id")->fetch_assoc();

if (!$wd) {
    header("Location: withdrawals.php");
    exit;
}

// Get user details
$user = $con->query("SELECT * FROM users WHERE id = " . $wd['user_id'])->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Withdrawal Details - MST AI HELP</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', sans-serif; background: #f0f4f8; }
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
        .top-header .left h4 { color: #1a1a2e; font-weight: 700; margin: 0; }
        .top-header .left small { color: #888; }
        .top-header .right { display: flex; align-items: center; gap: 15px; }
        .top-header .right .logout-btn { color: #dc3545; font-size: 20px; transition: 0.3s; }
        .top-header .right .logout-btn:hover { transform: scale(1.1); }
        .detail-card { background: white; border-radius: 16px; padding: 25px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); max-width: 800px; margin: 0 auto; }
        .info-row { display: flex; padding: 8px 0; border-bottom: 1px solid #f0f0f0; }
        .info-row .label { font-weight: 600; width: 180px; color: #666; }
        .info-row .value { flex: 1; color: #1a1a2e; }
        .status-badge {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }
        .status-badge.pending { background: #fff3cd; color: #856404; }
        .status-badge.approved { background: #d4edda; color: #155724; }
        .status-badge.rejected { background: #f8d7da; color: #721c24; }
        .status-badge.completed { background: #cce5ff; color: #004085; }
        .auto-badge { background: #6f42c1; color: white; padding: 2px 12px; border-radius: 12px; font-size: 12px; }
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

    <div class="detail-card">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h5><i class="bi bi-info-circle me-2"></i>Withdrawal Details #<?= $wd['id'] ?></h5>
            <a href="withdrawals.php" class="btn btn-sm btn-secondary"><i class="bi bi-arrow-left"></i> Back</a>
        </div>

        <!-- User Info -->
        <h6 class="text-muted mb-2"><i class="bi bi-person me-2"></i>User Information</h6>
        <div class="row">
            <div class="col-md-6">
                <div class="info-row"><span class="label">User ID</span><span class="value">#<?= $wd['user_id'] ?></span></div>
                <div class="info-row"><span class="label">Name</span><span class="value"><?= htmlspecialchars($user['name'] ?? 'N/A') ?></span></div>
                <div class="info-row"><span class="label">Custom ID</span><span class="value"><?= htmlspecialchars($user['custom_id'] ?? 'N/A') ?></span></div>
                <div class="info-row"><span class="label">Phone</span><span class="value"><?= htmlspecialchars($user['phone'] ?? 'N/A') ?></span></div>
            </div>
            <div class="col-md-6">
                <div class="info-row"><span class="label">Email</span><span class="value"><?= htmlspecialchars($user['email'] ?? 'N/A') ?></span></div>
                <div class="info-row"><span class="label">Total Income</span><span class="value text-success">₹<?= number_format($user['total_income'] ?? 0) ?></span></div>
                <div class="info-row"><span class="label">Plan</span><span class="value">₹<?= number_format($user['plan_amount'] ?? 0) ?></span></div>
                <div class="info-row"><span class="label">Status</span>
                    <span class="value">
                        <span class="badge bg-<?= $user['status'] == 'active' ? 'success' : 'danger' ?>">
                            <?= ucfirst($user['status'] ?? 'N/A') ?>
                        </span>
                    </span>
                </div>
            </div>
        </div>

        <hr>

        <!-- Withdrawal Info -->
        <h6 class="text-muted mb-2"><i class="bi bi-cash-coin me-2"></i>Withdrawal Information</h6>
        <div class="row">
            <div class="col-md-6">
                <div class="info-row"><span class="label">Request ID</span><span class="value">#<?= $wd['id'] ?></span></div>
                <div class="info-row"><span class="label">Amount</span><span class="value text-success fw-bold">₹<?= number_format($wd['amount']) ?></span></div>
                <div class="info-row"><span class="label">Type</span>
                    <span class="value">
                        <?php if ($wd['is_auto'] == 1): ?>
                            <span class="auto-badge"><i class="bi bi-robot"></i> Auto Withdrawal</span>
                        <?php else: ?>
                            <span class="badge bg-secondary">Manual</span>
                        <?php endif; ?>
                    </span>
                </div>
            </div>
            <div class="col-md-6">
                <div class="info-row"><span class="label">Status</span>
                    <span class="value">
                        <span class="status-badge <?= $wd['status'] ?>"><?= ucfirst($wd['status']) ?></span>
                    </span>
                </div>
                <div class="info-row"><span class="label">Request Date</span><span class="value"><?= date('d M Y, h:i A', strtotime($wd['request_date'])) ?></span></div>
                <?php if ($wd['processed_date']): ?>
                <div class="info-row"><span class="label">Processed Date</span><span class="value"><?= date('d M Y, h:i A', strtotime($wd['processed_date'])) ?></span></div>
                <?php endif; ?>
                <div class="info-row"><span class="label">Admin Remark</span><span class="value"><?= htmlspecialchars($wd['admin_remark'] ?? 'N/A') ?></span></div>
            </div>
        </div>

        <hr>

        <!-- Bank Details -->
        <h6 class="text-muted mb-2"><i class="bi bi-bank me-2"></i>Bank Details</h6>
        <div class="row">
            <div class="col-md-6">
                <div class="info-row"><span class="label">Account Holder</span><span class="value"><?= htmlspecialchars($wd['account_holder_name'] ?? 'N/A') ?></span></div>
                <div class="info-row"><span class="label">Bank Name</span><span class="value"><?= htmlspecialchars($wd['bank_name'] ?? 'N/A') ?></span></div>
            </div>
            <div class="col-md-6">
                <div class="info-row"><span class="label">Account Number</span><span class="value"><?= htmlspecialchars($wd['account_number'] ?? 'N/A') ?></span></div>
                <div class="info-row"><span class="label">IFSC Code</span><span class="value"><?= htmlspecialchars($wd['ifsc_code'] ?? 'N/A') ?></span></div>
            </div>
        </div>

        <?php if ($wd['is_auto'] == 1): ?>
        <div class="alert alert-info mt-3">
            <i class="bi bi-robot me-2"></i>
            This is an <strong>Auto Withdrawal Request</strong>. It was automatically generated by the system because the user's balance reached ₹500 with minimum 2 direct referrals.
        </div>
        <?php endif; ?>

        <div class="d-flex gap-2 mt-3">
            <a href="withdrawals.php" class="btn btn-primary"><i class="bi bi-arrow-left me-1"></i> Back to Withdrawals</a>
            <button type="button" class="btn btn-outline-warning" data-bs-toggle="modal" data-bs-target="#statusModal<?= $wd['id'] ?>">
                <i class="bi bi-pencil"></i> Update Status
            </button>
        </div>
    </div>

    <div class="text-center text-muted small mt-4 pt-3 border-top">
        &copy; <?= date('Y') ?> MST AI HELP. All rights reserved.
    </div>
</div>

<!-- ===== STATUS UPDATE MODAL ===== -->
<div class="modal fade" id="statusModal<?= $wd['id'] ?>" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="withdrawals.php">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-pencil-square me-2"></i>Update Status</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="id" value="<?= $wd['id'] ?>">
                    <div class="mb-3">
                        <label class="form-label fw-bold">Status</label>
                        <select name="status" class="form-select">
                            <option value="pending" <?= $wd['status'] == 'pending' ? 'selected' : '' ?>>Pending</option>
                            <option value="approved" <?= $wd['status'] == 'approved' ? 'selected' : '' ?>>Approved</option>
                            <option value="completed" <?= $wd['status'] == 'completed' ? 'selected' : '' ?>>Completed</option>
                            <option value="rejected" <?= $wd['status'] == 'rejected' ? 'selected' : '' ?>>Rejected</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">Admin Remark</label>
                        <textarea name="remark" class="form-control" rows="2"><?= htmlspecialchars($wd['admin_remark'] ?? '') ?></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="update_status" class="btn btn-primary">Update</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>