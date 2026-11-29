<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}
include 'db.php';

// =============================================
//  UPDATE WITHDRAWAL STATUS
// =============================================
if (isset($_POST['update_status'])) {
    $id = (int)$_POST['id'];
    $status = $_POST['status'];
    $remark = mysqli_real_escape_string($con, $_POST['remark'] ?? '');
    
    $con->query("UPDATE withdrawal_requests SET 
                  status = '$status', 
                  admin_remark = '$remark', 
                  processed_date = NOW()
                 WHERE id = $id");
    
    if ($status == 'approved' || $status == 'completed') {
        $wd = $con->query("SELECT user_id, amount FROM withdrawal_requests WHERE id = $id")->fetch_assoc();
        if ($wd) {
            $con->query("UPDATE users SET total_income = total_income - " . $wd['amount'] . " WHERE id = " . $wd['user_id']);
        }
    }
    
    $_SESSION['success'] = "Withdrawal status updated successfully!";
    header("Location: withdrawals.php");
    exit;
}

// =============================================
//  DELETE WITHDRAWAL REQUEST
// =============================================
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $con->query("DELETE FROM withdrawal_requests WHERE id = $id");
    $_SESSION['success'] = "Withdrawal request deleted!";
    header("Location: withdrawals.php");
    exit;
}

// =============================================
//  EXPORT EXCEL
// =============================================
if (isset($_GET['export_excel'])) {
    $status_filter = isset($_GET['status']) ? $_GET['status'] : 'all';
    $where = $status_filter != 'all' ? "WHERE w.status = '$status_filter'" : '';
    
    $withdrawals = $con->query("
        SELECT w.*, u.name, u.phone, u.custom_id, u.email,
               CASE 
                   WHEN a.id IS NOT NULL THEN 'approved'
                   WHEN k.id IS NOT NULL THEN 'pending'
                   WHEN r.id IS NOT NULL THEN 'rejected'
                   ELSE 'not_submitted'
               END as kyc_status,
               COALESCE(a.bank_name, k.bank_name) as bank_name,
               COALESCE(a.account_number, k.account_number) as account_number,
               COALESCE(a.ifsc_code, k.ifsc_code) as ifsc_code,
               COALESCE(a.name, k.name) as kyc_name
        FROM withdrawal_requests w 
        JOIN users u ON w.user_id = u.id 
        LEFT JOIN approved_kyc a ON u.id = a.user_id 
        LEFT JOIN kyc_data k ON u.id = k.user_id AND k.status = 'pending'
        LEFT JOIN rejected_kyc r ON u.id = r.user_id 
        $where 
        ORDER BY w.id DESC
    ");
    
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment; filename="withdrawals_' . date('Y-m-d') . '.xls"');
    
    echo "<table border='1'>";
    echo "<tr>
            <th>User ID</th>
            <th>Mobile</th>
            <th>KYC Status</th>
            <th>Bank Name</th>
            <th>ACC Number</th>
            <th>IFSC Code</th>
            <th>Full Amount</th>
            <th>5% Admin</th>
            <th>Final Payout</th>
            <th>Status</th>
            <th>Request Date</th>
          </tr>";
    
    while ($wd = $withdrawals->fetch_assoc()) {
        $admin_charges = $wd['amount'] * 0.05;
        $final_amount = $wd['amount'] - $admin_charges;
        
        $status_text = ucfirst($wd['kyc_status'] ?? 'Not Submitted');
        if ($wd['kyc_status'] == 'approved') $status_text = 'Verified';
        elseif ($wd['kyc_status'] == 'pending') $status_text = 'Pending';
        elseif ($wd['kyc_status'] == 'rejected') $status_text = 'Rejected';
        else $status_text = 'Not Submitted';
        
        echo "<tr>
                <td>" . htmlspecialchars($wd['custom_id'] ?? 'N/A') . "</td>
                <td>" . htmlspecialchars($wd['phone'] ?? 'N/A') . "</td>
                <td>" . $status_text . "</td>
                <td>" . htmlspecialchars($wd['bank_name'] ?? 'N/A') . "</td>
                <td>" . htmlspecialchars($wd['account_number'] ?? 'N/A') . "</td>
                <td>" . htmlspecialchars($wd['ifsc_code'] ?? 'N/A') . "</td>
                <td>" . number_format($wd['amount'], 2) . "</td>
                <td>" . number_format($admin_charges, 2) . "</td>
                <td>" . number_format($final_amount, 2) . "</td>
                <td>" . ucfirst($wd['status']) . "</td>
                <td>" . date('d-m-Y H:i', strtotime($wd['request_date'])) . "</td>
              </tr>";
    }
    echo "</table>";
    exit;
}

// =============================================
//  AUTO WITHDRAWAL COUNT
// =============================================
$autoPending = $con->query("SELECT COUNT(*) as count FROM withdrawal_requests WHERE is_auto = 1 AND status = 'pending'")->fetch_assoc()['count'];

// =============================================
//  FILTER
// =============================================
$status_filter = isset($_GET['status']) ? $_GET['status'] : 'pending';
$where = $status_filter != 'all' ? "WHERE w.status = '$status_filter'" : '';

// ✅ FIXED QUERY - Check all KYC tables
$withdrawals = $con->query("
    SELECT w.*, 
           u.name, u.phone, u.custom_id, u.email,
           CASE 
               WHEN a.id IS NOT NULL THEN 'approved'
               WHEN k.id IS NOT NULL THEN 'pending'
               WHEN r.id IS NOT NULL THEN 'rejected'
               ELSE 'not_submitted'
           END as kyc_status,
           COALESCE(a.bank_name, k.bank_name) as bank_name,
           COALESCE(a.account_number, k.account_number) as account_number,
           COALESCE(a.ifsc_code, k.ifsc_code) as ifsc_code,
           COALESCE(a.name, k.name) as kyc_name
    FROM withdrawal_requests w 
    JOIN users u ON w.user_id = u.id 
    LEFT JOIN approved_kyc a ON u.id = a.user_id 
    LEFT JOIN kyc_data k ON u.id = k.user_id AND k.status = 'pending'
    LEFT JOIN rejected_kyc r ON u.id = r.user_id 
    $where 
    ORDER BY w.id DESC
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Withdrawals - MST AI HELP</title>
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
        .table-card { background: white; border-radius: 16px; padding: 20px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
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
        .auto-badge { background: #6f42c1; color: white; padding: 2px 10px; border-radius: 12px; font-size: 11px; }
        .kyc-badge-approved { background: #d4edda; color: #155724; padding: 3px 10px; border-radius: 20px; font-size: 11px; font-weight: 600; }
        .kyc-badge-pending { background: #fff3cd; color: #856404; padding: 3px 10px; border-radius: 20px; font-size: 11px; font-weight: 600; }
        .kyc-badge-not { background: #f8d7da; color: #721c24; padding: 3px 10px; border-radius: 20px; font-size: 11px; font-weight: 600; }
        .kyc-badge-rejected { background: #f8d7da; color: #721c24; padding: 3px 10px; border-radius: 20px; font-size: 11px; font-weight: 600; }
        .table th { white-space: nowrap; font-size: 12px; }
        .table td { font-size: 13px; vertical-align: middle; }
        @media (max-width: 992px) {
            .sidebar { width: 70px; }
            .sidebar .brand h3, .sidebar .brand p, .sidebar .admin-profile h5, .sidebar .admin-profile small, .sidebar ul li a span { display: none; }
            .sidebar .admin-profile .avatar { width: 40px; height: 40px; font-size: 18px; }
            .sidebar ul li { padding: 12px 15px; text-align: center; }
            .sidebar ul li a { justify-content: center; }
            .sidebar ul li a i { font-size: 18px; }
            .main-content { margin-left: 70px; padding: 15px; }
        }
        @media (max-width: 576px) {
            .main-content { padding: 10px; }
            .table-card { padding: 10px; }
            .table th, .table td { font-size: 11px; padding: 5px 8px; }
        }
    </style>
</head>
<body>

<?php include 'sidebar.php'; ?>

<div class="main-content">
    <?php include 'header.php'; ?>

    <?php if (isset($_SESSION['success'])): ?>
    <div class="alert alert-success alert-dismissible fade show">
        <i class="bi bi-check-circle-fill me-2"></i>
        <?= $_SESSION['success']; unset($_SESSION['success']); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <!-- Auto Withdrawal Alert -->
    <?php if ($autoPending > 0): ?>
    <div class="alert alert-info alert-dismissible fade show">
        <i class="bi bi-robot me-2"></i>
        <strong><?= $autoPending ?> Auto Withdrawal Request(s) Pending!</strong>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <div class="table-card">
        <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
            <h5><i class="bi bi-cash-coin me-2"></i>Withdrawal Requests</h5>
            <div class="d-flex gap-2 flex-wrap">
                <a href="?status=pending" class="btn btn-sm btn-outline-warning <?= $status_filter == 'pending' ? 'active' : '' ?>">Pending</a>
                <a href="?status=approved" class="btn btn-sm btn-outline-success <?= $status_filter == 'approved' ? 'active' : '' ?>">Approved</a>
                <a href="?status=rejected" class="btn btn-sm btn-outline-danger <?= $status_filter == 'rejected' ? 'active' : '' ?>">Rejected</a>
                <a href="?status=completed" class="btn btn-sm btn-outline-info <?= $status_filter == 'completed' ? 'active' : '' ?>">Completed</a>
                <a href="?status=all" class="btn btn-sm btn-outline-primary <?= $status_filter == 'all' ? 'active' : '' ?>">All</a>
                <a href="?export_excel=1&status=<?= $status_filter ?>" class="btn btn-sm btn-success">
                    <i class="bi bi-file-excel me-1"></i> Excel
                </a>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-hover table-bordered">
                <thead class="table-dark">
                    <tr>
                        <th>User ID</th>
                        <th>Mobile</th>
                        <th>Full Name</th>
                        <th>KYC Status</th>
                        <th>Bank Name</th>
                        <th>ACC Number</th>
                        <th>IFSC Code</th>
                        <th>Full Amount</th>
                        <th>5% Admin</th>
                        <th>Final Payout</th>
                        <th>Status</th>
                        <th>Request Date</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($withdrawals && $withdrawals->num_rows > 0): ?>
                    <?php while ($wd = $withdrawals->fetch_assoc()): 
                        $admin_charges = $wd['amount'] * 0.05;
                        $final_amount = $wd['amount'] - $admin_charges;
                        $kyc_status = $wd['kyc_status'] ?? 'not_submitted';
                    ?>
                    <tr>
                        <td><strong><?= htmlspecialchars($wd['custom_id'] ?? 'N/A') ?></strong></td>
                        <td><?= htmlspecialchars($wd['phone'] ?? 'N/A') ?></td>
                        <td><?= htmlspecialchars($wd['kyc_name'] ?? $wd['name'] ?? 'N/A') ?></td>
                        
                        <!-- ✅ KYC STATUS COLUMN - FIXED -->
                        <td>
                            <?php if ($kyc_status == 'approved'): ?>
                                <span class="kyc-badge-approved">✅ Verified</span>
                            <?php elseif ($kyc_status == 'pending'): ?>
                                <span class="kyc-badge-pending">⏳ Pending</span>
                            <?php elseif ($kyc_status == 'rejected'): ?>
                                <span class="kyc-badge-rejected">❌ Rejected</span>
                            <?php else: ?>
                                <span class="kyc-badge-not">❌ Not Submitted</span>
                            <?php endif; ?>
                        </td>
                        
                        <td><?= htmlspecialchars($wd['bank_name'] ?? 'N/A') ?></td>
                        <td><?= htmlspecialchars($wd['account_number'] ?? 'N/A') ?></td>
                        <td><?= htmlspecialchars($wd['ifsc_code'] ?? 'N/A') ?></td>
                        <td><strong>₹<?= number_format($wd['amount'], 2) ?></strong></td>
                        <td class="text-danger">₹<?= number_format($admin_charges, 2) ?></td>
                        <td class="text-success fw-bold">₹<?= number_format($final_amount, 2) ?></td>
                        <td>
                            <span class="status-badge <?= $wd['status'] ?>">
                                <?= ucfirst($wd['status']) ?>
                            </span>
                            <?php if ($wd['is_auto'] == 1): ?>
                                <span class="auto-badge"><i class="bi bi-robot"></i> Auto</span>
                            <?php endif; ?>
                        </td>
                        <td><small><?= date('d-m-Y H:i', strtotime($wd['request_date'])) ?></small></td>
                        <td>
                            <?php if ($wd['status'] == 'pending'): ?>
                            <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#statusModal<?= $wd['id'] ?>">
                                <i class="bi bi-pencil"></i>
                            </button>
                            <?php endif; ?>
                            <a href="?delete=<?= $wd['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete?')">
                                <i class="bi bi-trash"></i>
                            </a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                    <?php else: ?>
                    <tr>
                        <td colspan="13" class="text-center py-4">
                            <i class="bi bi-inbox display-4 d-block mb-2 text-muted"></i>
                            <p class="text-muted">No withdrawal requests found</p>
                        </td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Summary -->
        <?php if ($withdrawals && $withdrawals->num_rows > 0): 
            $total_amount = 0;
            $total_admin = 0;
            $total_final = 0;
            $withdrawals->data_seek(0);
            while ($wd = $withdrawals->fetch_assoc()) {
                $total_amount += $wd['amount'];
                $total_admin += $wd['amount'] * 0.05;
                $total_final += $wd['amount'] - ($wd['amount'] * 0.05);
            }
        ?>
        <div class="mt-3 p-3 bg-light rounded">
            <div class="row">
                <div class="col-md-4">
                    <strong>Total Amount: </strong> ₹<?= number_format($total_amount, 2) ?>
                </div>
                <div class="col-md-4">
                    <strong>Total Admin (5%): </strong> <span class="text-danger">₹<?= number_format($total_admin, 2) ?></span>
                </div>
                <div class="col-md-4">
                    <strong>Total Final Payout: </strong> <span class="text-success">₹<?= number_format($total_final, 2) ?></span>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <div class="text-center text-muted small mt-4 pt-3 border-top">
        &copy; <?= date('Y') ?> MST AI HELP. All rights reserved.
    </div>
</div>

<!-- ============================================= -->
<!--  STATUS UPDATE MODALS -->
<!-- ============================================= -->
<?php if ($withdrawals && $withdrawals->num_rows > 0): ?>
<?php $withdrawals->data_seek(0); while ($wd = $withdrawals->fetch_assoc()): 
    $admin_charges = $wd['amount'] * 0.05;
    $final_amount = $wd['amount'] - $admin_charges;
    $kyc_status = $wd['kyc_status'] ?? 'not_submitted';
?>
<div class="modal fade" id="statusModal<?= $wd['id'] ?>" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <form method="POST">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="bi bi-pencil-square me-2"></i>
                        Update Withdrawal #<?= $wd['id'] ?>
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="id" value="<?= $wd['id'] ?>">
                    
                    <!-- User Details -->
                    <h6 class="text-muted mb-2">User Details</h6>
                    <div class="row g-2 mb-3">
                        <div class="col-md-4">
                            <label class="fw-bold small">User ID</label>
                            <div class="form-control bg-light"><?= htmlspecialchars($wd['custom_id'] ?? 'N/A') ?></div>
                        </div>
                        <div class="col-md-4">
                            <label class="fw-bold small">Mobile</label>
                            <div class="form-control bg-light"><?= htmlspecialchars($wd['phone'] ?? 'N/A') ?></div>
                        </div>
                        <div class="col-md-4">
                            <label class="fw-bold small">KYC Status</label>
                            <div class="form-control bg-light">
                                <?php if ($kyc_status == 'approved'): ?>
                                    <span class="kyc-badge-approved">✅ Verified</span>
                                <?php elseif ($kyc_status == 'pending'): ?>
                                    <span class="kyc-badge-pending">⏳ Pending</span>
                                <?php elseif ($kyc_status == 'rejected'): ?>
                                    <span class="kyc-badge-rejected">❌ Rejected</span>
                                <?php else: ?>
                                    <span class="kyc-badge-not">❌ Not Submitted</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Bank Details -->
                    <h6 class="text-muted mb-2">Bank Details</h6>
                    <div class="row g-2 mb-3">
                        <div class="col-md-4">
                            <label class="fw-bold small">Bank Name</label>
                            <div class="form-control bg-light"><?= htmlspecialchars($wd['bank_name'] ?? 'N/A') ?></div>
                        </div>
                        <div class="col-md-4">
                            <label class="fw-bold small">Account Number</label>
                            <div class="form-control bg-light"><?= htmlspecialchars($wd['account_number'] ?? 'N/A') ?></div>
                        </div>
                        <div class="col-md-4">
                            <label class="fw-bold small">IFSC Code</label>
                            <div class="form-control bg-light"><?= htmlspecialchars($wd['ifsc_code'] ?? 'N/A') ?></div>
                        </div>
                    </div>

                    <!-- Amount Details -->
                    <h6 class="text-muted mb-2">Amount Details</h6>
                    <div class="row g-2 mb-3">
                        <div class="col-md-4">
                            <label class="fw-bold small">Full Amount</label>
                            <div class="form-control bg-light text-primary fw-bold">₹<?= number_format($wd['amount'], 2) ?></div>
                        </div>
                        <div class="col-md-4">
                            <label class="fw-bold small">5% Admin Charges</label>
                            <div class="form-control bg-light text-danger">₹<?= number_format($admin_charges, 2) ?></div>
                        </div>
                        <div class="col-md-4">
                            <label class="fw-bold small">Final Payout</label>
                            <div class="form-control bg-light text-success fw-bold">₹<?= number_format($final_amount, 2) ?></div>
                        </div>
                    </div>

                    <!-- Status Update -->
                    <div class="row g-2">
                        <div class="col-md-6">
                            <label class="fw-bold small">Status</label>
                            <select name="status" class="form-select">
                                <option value="pending" <?= $wd['status'] == 'pending' ? 'selected' : '' ?>>Pending</option>
                                <option value="approved" <?= $wd['status'] == 'approved' ? 'selected' : '' ?>>Approved</option>
                                <option value="completed" <?= $wd['status'] == 'completed' ? 'selected' : '' ?>>Completed</option>
                                <option value="rejected" <?= $wd['status'] == 'rejected' ? 'selected' : '' ?>>Rejected</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="fw-bold small">Admin Remark</label>
                            <textarea name="remark" class="form-control" rows="1"><?= htmlspecialchars($wd['admin_remark'] ?? '') ?></textarea>
                        </div>
                    </div>

                    <?php if ($wd['is_auto'] == 1): ?>
                    <div class="alert alert-info mt-2 mb-0">
                        <i class="bi bi-robot me-2"></i> Auto Withdrawal Request
                    </div>
                    <?php endif; ?>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="update_status" class="btn btn-primary">
                        <i class="bi bi-check2 me-1"></i> Update
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endwhile; ?>
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>