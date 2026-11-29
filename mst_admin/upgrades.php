<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}
include 'db.php';

// =============================================
//  UPDATE UPGRADE STATUS
// =============================================
if (isset($_POST['update_status'])) {
    $id = (int)$_POST['id'];
    $status = $_POST['status'];
    $remark = mysqli_real_escape_string($con, $_POST['remark'] ?? '');
    
    // Get upgrade request details
    $upgrade = $con->query("SELECT * FROM upgrade_requests WHERE id = $id")->fetch_assoc();
    
    if ($upgrade) {
        if ($status == 'approved') {
            // Update user's plan
            $con->query("UPDATE users SET plan_amount = " . $upgrade['requested_plan'] . " WHERE id = " . $upgrade['user_id']);
            
            // Deduct difference from wallet
            $difference = $upgrade['requested_plan'] - $upgrade['current_plan'];
            $con->query("UPDATE users SET total_income = total_income - $difference WHERE id = " . $upgrade['user_id']);
            
            // Log transaction
            $con->query("INSERT INTO user_payments (user_id, plan_amount, payment_status, payment_date, transaction_id) 
                        VALUES (" . $upgrade['user_id'] . ", " . $upgrade['requested_plan'] . ", 'completed', NOW(), 'UPGRADE_" . time() . "')");
        }
        
        // Update request status
        $con->query("UPDATE upgrade_requests SET status = '$status', admin_remark = '$remark', processed_at = NOW() WHERE id = $id");
        
        $_SESSION['success'] = "Upgrade request " . ($status == 'approved' ? 'approved' : 'rejected') . " successfully!";
    }
    
    header("Location: upgrades.php");
    exit;
}

// =============================================
//  DELETE UPGRADE REQUEST
// =============================================
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $con->query("DELETE FROM upgrade_requests WHERE id = $id");
    $_SESSION['success'] = "Upgrade request deleted!";
    header("Location: upgrades.php");
    exit;
}

// =============================================
//  FETCH UPGRADE REQUESTS
// =============================================
$filter = isset($_GET['status']) ? $_GET['status'] : 'pending';
$where = $filter != 'all' ? "WHERE r.status = '$filter'" : '';

$requests = $con->query("
    SELECT r.*, u.name as user_name, u.custom_id, u.total_income, u.plan_amount as current_plan_user
    FROM upgrade_requests r 
    JOIN users u ON r.user_id = u.id 
    $where
    ORDER BY r.id DESC
");

// Count pending requests
$pendingCount = $con->query("SELECT COUNT(*) as count FROM upgrade_requests WHERE status = 'pending'")->fetch_assoc()['count'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Upgrade Requests - MST AI HELP</title>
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
        .table-card {
            background: white;
            border-radius: 16px;
            padding: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        .table-card h2 {
            color: #1a1a2e;
            font-weight: 700;
            border-bottom: 3px solid #4ecdc4;
            padding-bottom: 12px;
            margin-bottom: 20px;
        }
        .table thead th {
            background: #1a1a2e;
            color: white;
            font-weight: 600;
            font-size: 13px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            padding: 12px 15px;
            border: none;
            white-space: nowrap;
        }
        .table tbody td {
            padding: 12px 15px;
            vertical-align: middle;
            border-bottom: 1px solid #f0f0f0;
        }
        .table tbody tr:hover { background: #f8f9fa; }
        .status-badge {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }
        .status-badge.pending { background: #fff3cd; color: #856404; }
        .status-badge.approved { background: #d4edda; color: #155724; }
        .status-badge.rejected { background: #f8d7da; color: #721c24; }
        .pending-count {
            background: #dc3545;
            color: white;
            padding: 2px 10px;
            border-radius: 20px;
            font-size: 12px;
            margin-left: 5px;
        }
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
            .table-card { padding: 15px; }
            .table-card h2 { font-size: 18px; }
            .table th, .table td { font-size: 12px; padding: 8px 10px; }
        }
    </style>
</head>
<body>

<?php include 'sidebar.php'; ?>

<div class="main-content">
    <?php include 'header.php'; ?>

    <div class="table-card">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
            <h2>
                <i class="bi bi-arrow-up-circle me-2"></i>Upgrade Requests
                <?php if ($pendingCount > 0): ?>
                    <span class="pending-count"><?= $pendingCount ?> Pending</span>
                <?php endif; ?>
            </h2>
            <div class="d-flex gap-2 flex-wrap">
                <a href="?status=pending" class="btn btn-sm btn-outline-warning <?= $filter == 'pending' ? 'active' : '' ?>">Pending</a>
                <a href="?status=approved" class="btn btn-sm btn-outline-success <?= $filter == 'approved' ? 'active' : '' ?>">Approved</a>
                <a href="?status=rejected" class="btn btn-sm btn-outline-danger <?= $filter == 'rejected' ? 'active' : '' ?>">Rejected</a>
                <a href="?status=all" class="btn btn-sm btn-outline-primary <?= $filter == 'all' ? 'active' : '' ?>">All</a>
            </div>
        </div>

        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <i class="bi bi-check-circle-fill me-2"></i>
                <?= $_SESSION['success']; unset($_SESSION['success']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>User</th>
                        <th>Current Plan</th>
                        <th>Requested Plan</th>
                        <th>Difference</th>
                        <th>User Balance</th>
                        <th>Status</th>
                        <th>Request Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($requests && $requests->num_rows > 0): 
                        $count = 1;
                        while ($row = $requests->fetch_assoc()): 
                            $difference = $row['requested_plan'] - $row['current_plan'];
                    ?>
                    <tr>
                        <td><?= $count++ ?></td>
                        <td>
                            <strong><?= htmlspecialchars($row['user_name']) ?></strong>
                            <br>
                            <small class="text-muted">ID: <?= htmlspecialchars($row['custom_id']) ?></small>
                        </td>
                        <td>₹<?= number_format($row['current_plan']) ?></td>
                        <td><strong class="text-primary">₹<?= number_format($row['requested_plan']) ?></strong></td>
                        <td><span class="text-<?= $difference > 0 ? 'success' : 'danger' ?>">₹<?= number_format($difference) ?></span></td>
                        <td>₹<?= number_format($row['total_income'] ?? 0) ?></td>
                        <td>
                            <span class="status-badge <?= $row['status'] ?>">
                                <?= ucfirst($row['status']) ?>
                            </span>
                        </td>
                        <td>
                            <small><?= date('d M Y, h:i A', strtotime($row['requested_at'])) ?></small>
                        </td>
                        <td>
                            <?php if ($row['status'] == 'pending'): ?>
                                <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#statusModal<?= $row['id'] ?>">
                                    <i class="bi bi-pencil"></i>
                                </button>
                            <?php endif; ?>
                            <a href="?delete=<?= $row['id'] ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Delete this request?')">
                                <i class="bi bi-trash"></i>
                            </a>
                        </td>
                    </tr>
                    <?php endwhile; else: ?>
                    <tr>
                        <td colspan="9" class="text-center py-4">
                            <i class="bi bi-inbox display-4 d-block mb-2 text-muted"></i>
                            <p class="text-muted">No upgrade requests found.</p>
                        </td>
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

<!-- Status Update Modals -->
<?php if ($requests && $requests->num_rows > 0): ?>
<?php $requests->data_seek(0); while ($row = $requests->fetch_assoc()): ?>
<?php if ($row['status'] == 'pending'): ?>
<div class="modal fade" id="statusModal<?= $row['id'] ?>" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form method="POST">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="bi bi-arrow-up-circle me-2"></i>
                        Update Upgrade Request
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="id" value="<?= $row['id'] ?>">
                    
                    <div class="mb-3">
                        <label class="form-label fw-bold">User</label>
                        <div class="form-control bg-light"><?= htmlspecialchars($row['user_name']) ?> (<?= htmlspecialchars($row['custom_id']) ?>)</div>
                    </div>
                    
                    <div class="row">
                        <div class="col-6">
                            <label class="form-label fw-bold">Current Plan</label>
                            <div class="form-control bg-light">₹<?= number_format($row['current_plan']) ?></div>
                        </div>
                        <div class="col-6">
                            <label class="form-label fw-bold">Requested Plan</label>
                            <div class="form-control bg-light text-primary">₹<?= number_format($row['requested_plan']) ?></div>
                        </div>
                    </div>
                    
                    <div class="mb-3 mt-2">
                        <label class="form-label fw-bold">Difference to Deduct</label>
                        <div class="form-control bg-light text-<?= $difference > 0 ? 'success' : 'danger' ?>">
                            ₹<?= number_format($difference) ?>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label fw-bold">Status</label>
                        <select name="status" class="form-select">
                            <option value="pending">Pending</option>
                            <option value="approved">✅ Approve</option>
                            <option value="rejected">❌ Reject</option>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label fw-bold">Admin Remark</label>
                        <textarea name="remark" class="form-control" rows="2" placeholder="Add your remark..."></textarea>
                    </div>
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
<?php endif; ?>
<?php endwhile; ?>
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>