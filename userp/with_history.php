<?php
session_start();
include("db.php");

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$loggedInUserId = $_SESSION['user_id'];

// =============================================
//  UPDATE DESCRIPTION (if needed)
// =============================================
if (isset($_POST['update_description'])) {
    $withdrawal_id = $_POST['withdrawal_id'];
    $description = trim($_POST['description']);

    $updateStmt = $con->prepare("UPDATE withdrawal_requests SET admin_remark = ? WHERE id = ? AND user_id = ?");
    $updateStmt->bind_param("sii", $description, $withdrawal_id, $loggedInUserId);
    if ($updateStmt->execute()) {
        $_SESSION['success_message'] = "Description updated successfully!";
    } else {
        $_SESSION['error_message'] = "Error updating description.";
    }
    header("Location: with_history.php");
    exit();
}

// =============================================
//  FETCH WITHDRAWAL HISTORY
// =============================================
$stmt = $con->prepare("
    SELECT 
        id, 
        user_id, 
        amount, 
        request_date as request_time, 
        approved_amount, 
        status,
        admin_remark as description,
        is_auto
    FROM withdrawal_requests
    WHERE user_id = ?
    ORDER BY request_date DESC
");

$stmt->bind_param("i", $loggedInUserId);
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html>
<head>
    <title>Withdrawal History - MST AI HELP</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { 
            background: #f0f4f8; 
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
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
            padding: 0px;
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
        
        /* ===== TABLE CARD ===== */
        .table-card {
            background: white;
            border-radius: 16px;
            padding: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        .table-card h2 {
            color: #1a4d44;
            font-weight: 700;
            font-size: 24px;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 3px solid #2c7a6e;
        }
        
        .status-badge {
            padding: 4px 14px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }
        .status-badge.pending { background: #fff3cd; color: #856404; }
        .status-badge.approved { background: #d4edda; color: #155724; }
        .status-badge.completed { background: #cce5ff; color: #004085; }
        .status-badge.rejected { background: #f8d7da; color: #721c24; }
        
        .auto-badge {
            background: #6f42c1;
            color: white;
            padding: 2px 10px;
            border-radius: 12px;
            font-size: 10px;
            font-weight: 600;
            margin-left: 5px;
        }
        
        .table thead th {
            background: #1a4d44;
            color: white;
            font-weight: 600;
            font-size: 13px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            padding: 12px 15px;
            border: none;
        }
        .table tbody td {
            padding: 12px 15px;
            vertical-align: middle;
            border-bottom: 1px solid #f0f0f0;
        }
        .table tbody tr:hover {
            background: #f8fffe;
        }
        .table tfoot td {
            background: #f8f9fa;
            font-weight: 700;
            padding: 12px 15px;
            border-top: 2px solid #2c7a6e;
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
            .table-card {
                padding: 15px;
            }
            .table-card h2 {
                font-size: 18px;
            }
            .table th, .table td {
                font-size: 12px;
                padding: 8px 10px;
            }
        }
         .sidebar .brand img {
            width: 256px;
        }   
        @media (max-width:425px){
            .sidebar .brand img {
              width: 66px;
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
 <img src="../images/roarguru_img.png"  alt=""> 
    </div>
    <div class="user-profile">
        <img src="users_image/default.png" alt="Profile">
        <h5><?= htmlspecialchars($_SESSION['user_name'] ?? 'User') ?></h5>
        <small>ID: <?= htmlspecialchars($_SESSION['custom_id'] ?? '') ?></small>
    </div>
    <ul>
        <li><a href="dash.php"><i class="bi bi-speedometer2"></i><span>Dashboard</span></a></li>
        <li><a href="profile.php"><i class="bi bi-person"></i><span>Profile</span></a></li>
        <li><a href="tree.php"><i class="bi bi-diagram-3"></i><span>Genealogy</span></a></li>
        <li><a href="team.php"><i class="bi bi-people"></i><span>My Team</span></a></li>
        <li><a href="income_report.php"><i class="bi bi-graph-up"></i><span>Income Report</span></a></li>
        <li><a href="kyc_addUser.php"><i class="bi bi-shield-check"></i><span>KYC</span></a></li>
        <li><a href="kyc_details.php"><i class="bi bi-shield-check"></i><span>KYC Details</span></a></li>
        <li><a href="withdraw2.php"><i class="bi bi-wallet2"></i><span>Withdraw</span></a></li>
        <li class="active"><a href="with_history.php"><i class="bi bi-clock-history"></i><span>History</span></a></li>
        <!-- <li><a href="support.php"><i class="bi bi-headset"></i><span>Support</span></a></li> -->
        <li><a href="logout.php"><i class="bi bi-box-arrow-right"></i><span>Logout</span></a></li>
    </ul>
</div>

<!-- ===== MAIN CONTENT ===== -->
<div class="main-content">

    <!-- ===== TOP HEADER ===== -->
    <div class="top-header">
        <div class="left">
            <h4><i class="bi bi-clock-history me-2"></i>Withdrawal History</h4>
            <small>
                <i class="bi bi-person-badge me-1"></i>
                <?= htmlspecialchars($_SESSION['custom_id'] ?? '') ?>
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

    <!-- ===== TABLE CARD ===== -->
    <div class="table-card">
        <h2><i class="bi bi-clock-history me-2"></i>Withdrawal History</h2>

        <?php if (isset($_SESSION['success_message'])): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <i class="bi bi-check-circle-fill me-2"></i>
                <?= $_SESSION['success_message']; unset($_SESSION['success_message']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php elseif (isset($_SESSION['error_message'])): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <i class="bi bi-exclamation-triangle-fill me-2"></i>
                <?= $_SESSION['error_message']; unset($_SESSION['error_message']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Amount</th>
                        <th>Type</th>
                        <th>Request Date</th>
                        <th>Status</th>
                        <th>Admin Remark</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                <?php 
                $count = 1;
                $totalAmount = 0;
                $totalApprovedAmount = 0;

                if ($result && $result->num_rows > 0):
                while ($row = $result->fetch_assoc()): 
                    $amount = $row['amount'] ?? 0;
                    $approvedAmount = $row['approved_amount'] ?? 0;
                    $description = $row['description'] ?? 'No description';
                    $isAuto = $row['is_auto'] ?? 0;
                    $totalAmount += $amount;
                    $totalApprovedAmount += $approvedAmount;
                    
                    // Status badge class
                    $statusClass = 'pending';
                    $statusText = 'Pending';
                    if ($row['status'] == 'approved' || $row['status'] == '1') {
                        $statusClass = 'approved';
                        $statusText = 'Approved';
                    } elseif ($row['status'] == 'rejected' || $row['status'] == '2') {
                        $statusClass = 'rejected';
                        $statusText = 'Rejected';
                    } elseif ($row['status'] == 'completed') {
                        $statusClass = 'completed';
                        $statusText = 'Completed';
                    }
                ?>
                    <tr>
                        <td><?= $count++; ?></td>
                        <td>
                            <strong class="text-success">₹<?= number_format($amount, 2) ?></strong>
                            <?php if ($approvedAmount > 0 && $approvedAmount != $amount): ?>
                                <br>
                                <small class="text-muted">Approved: ₹<?= number_format($approvedAmount, 2) ?></small>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($isAuto == 1): ?>
                                <span class="auto-badge"><i class="bi bi-robot"></i> Auto</span>
                            <?php else: ?>
                                <span class="badge bg-secondary">Manual</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <small><?= date('d M Y, h:i A', strtotime($row['request_time'] ?? date('Y-m-d H:i:s'))) ?></small>
                        </td>
                        <td>
                            <span class="status-badge <?= $statusClass ?>">
                                <?= $statusText ?>
                            </span>
                        </td>
                        <td>
                            <?php if (!empty($row['description']) && $row['description'] != 'No description'): ?>
                                <small class="text-muted"><?= htmlspecialchars(substr($row['description'], 0, 50)) ?></small>
                            <?php else: ?>
                                <span class="text-muted">-</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <button class="btn btn-sm btn-outline-primary viewBtn"
                                data-id="<?= $row['id']; ?>"
                                data-amount="₹<?= number_format($row['amount'], 2); ?>"
                                data-status="<?= $statusText; ?>"
                                data-time="<?= date('d M Y, h:i A', strtotime($row['request_time'] ?? date('Y-m-d H:i:s'))); ?>"
                                data-description="<?= htmlspecialchars($description); ?>"
                                data-auto="<?= $isAuto; ?>"
                                data-approved="<?= $approvedAmount > 0 ? '₹'.number_format($approvedAmount, 2) : 'N/A'; ?>"
                            >
                                <i class="bi bi-eye"></i> View
                            </button>
                        </td>
                    </tr>
                <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7" class="text-center py-4">
                            <i class="bi bi-inbox display-4 d-block mb-2 text-muted"></i>
                            <p class="text-muted">No withdrawal requests found.</p>
                            <a href="withdraw2.php" class="btn btn-sm btn-primary">Make a Withdrawal</a>
                        </td>
                    </tr>
                <?php endif; ?>
                </tbody>
                <?php if ($result && $result->num_rows > 0): ?>
                <tfoot>
                    <tr>
                        <td><strong>Total</strong></td>
                        <td><strong class="text-success">₹<?= number_format($totalAmount, 2) ?></strong></td>
                        <td></td>
                        <td></td>
                        <td></td>
                        <td></td>
                        <td></td>
                    </tr>
                </tfoot>
                <?php endif; ?>
            </table>
        </div>
    </div>

    <!-- ===== FOOTER ===== -->
    <div class="text-center text-muted small mt-4 pt-3 border-top">
        &copy; <?= date('Y') ?> MST AI HELP. All rights reserved.
    </div>
</div>

<!-- ============================================= -->
<!--  VIEW DETAILS MODAL -->
<!-- ============================================= -->
<div class="modal fade" id="detailsModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <form method="POST" action="">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="bi bi-info-circle me-2"></i>Withdrawal Details
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="withdrawal_id" id="modalId">
                    
                    <div class="row">
                        <div class="col-md-6 mb-2">
                            <strong><i class="bi bi-cash-coin me-1"></i> Amount:</strong>
                            <span id="modalAmount" class="text-success fw-bold"></span>
                        </div>
                        <div class="col-md-6 mb-2">
                            <strong><i class="bi bi-check-circle me-1"></i> Status:</strong>
                            <span id="modalStatus"></span>
                        </div>
                        <div class="col-md-6 mb-2">
                            <strong><i class="bi bi-clock me-1"></i> Request Time:</strong>
                            <span id="modalTime" class="text-muted"></span>
                        </div>
                        <div class="col-md-6 mb-2">
                            <strong><i class="bi bi-robot me-1"></i> Type:</strong>
                            <span id="modalType"></span>
                        </div>
                        <div class="col-md-6 mb-2">
                            <strong><i class="bi bi-check2-circle me-1"></i> Approved Amount:</strong>
                            <span id="modalApproved" class="text-success"></span>
                        </div>
                    </div>
                    
                    <hr>
                    
                    <p><strong><i class="bi bi-chat me-1"></i> Admin Remark:</strong></p>
                    <div id="modalDescription" class="p-2 bg-light rounded" style="min-height: 50px;"></div>
                    
                    <div class="mt-3">
                        <label class="form-label"><strong><i class="bi bi-pencil me-1"></i> Update Description (Optional)</strong></label>
                        <textarea name="description" id="modalDescriptionInput" class="form-control" rows="2" placeholder="Add your description..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" name="update_description" class="btn btn-primary">
                        <i class="bi bi-save me-1"></i> Save Description
                    </button>
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.querySelectorAll('.viewBtn').forEach(btn => {
    btn.addEventListener('click', function() {
        document.getElementById('modalId').value = this.dataset.id;
        document.getElementById('modalAmount').innerHTML = this.dataset.amount;
        document.getElementById('modalStatus').innerHTML = this.dataset.status;
        document.getElementById('modalTime').innerText = this.dataset.time;
        document.getElementById('modalApproved').innerHTML = this.dataset.approved || 'N/A';
        
        // Type
        const isAuto = this.dataset.auto;
        if (isAuto == 1) {
            document.getElementById('modalType').innerHTML = '<span class="auto-badge"><i class="bi bi-robot"></i> Auto Withdrawal</span>';
        } else {
            document.getElementById('modalType').innerHTML = '<span class="badge bg-secondary">Manual</span>';
        }
        
        // Description
        const desc = this.dataset.description || 'No description added';
        document.getElementById('modalDescription').innerHTML = desc;
        document.getElementById('modalDescriptionInput').value = desc;
        
        new bootstrap.Modal(document.getElementById('detailsModal')).show();
    });
});
</script>
</body>
</html>