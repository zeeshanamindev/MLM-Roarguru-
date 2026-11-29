<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}
include 'db.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>KYC Details - MST AI HELP</title>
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
        .img-thumb {
            max-width: 80px;
            max-height: 60px;
            border-radius: 6px;
            border: 2px solid #e0e0e0;
            cursor: pointer;
            transition: all 0.3s ease;
            object-fit: cover;
        }
        .img-thumb:hover { transform: scale(1.05); border-color: #4ecdc4; }
        .badge-pending { background: #fff3cd; color: #856404; padding: 4px 12px; border-radius: 20px; font-size: 12px; font-weight: 600; }
        .action-btn-group { display: flex; gap: 5px; flex-wrap: wrap; }
        .search-box { max-width: 300px; }
        
        /* Modal */
        .modal-content { border-radius: 16px; border: none; }
        .modal-header { background: linear-gradient(135deg, #1a1a2e, #16213e); color: white; border-radius: 16px 16px 0 0; }
        .modal-header .btn-close { filter: invert(1); }
        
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
            .img-thumb { max-width: 50px; max-height: 40px; }
            .search-box { max-width: 100%; }
        }
    </style>
</head>
<body>

<?php include 'sidebar.php'; ?>

<div class="main-content">
    <?php include 'header.php'; ?>

    <div class="table-card">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
            <h2><i class="bi bi-shield-check me-2"></i>KYC Details</h2>
            <div class="d-flex gap-2 flex-wrap">
                <div class="search-box">
                    <input type="text" id="searchInput" class="form-control form-control-sm" placeholder="Search by ID, Name...">
                </div>
                <a href="kyc_approved.php" class="btn btn-sm btn-success"><i class="bi bi-check-circle"></i> Approved</a>
                <a href="kyc_rejected.php" class="btn btn-sm btn-danger"><i class="bi bi-x-circle"></i> Rejected</a>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-hover" id="kycTable">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>User</th>
                        <th>Name</th>
                        <th>Aadhar Front</th>
                        <th>Aadhar Back</th>
                        <th>PAN Card</th>
                        <th>Passbook</th>
                        <th>Bank Details</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $select = "SELECT kyc_data.*, users.name AS username 
                               FROM kyc_data 
                               JOIN users ON kyc_data.user_id = users.id
                               WHERE kyc_data.status = 'pending'
                               ORDER BY kyc_data.id DESC";
                    $query = mysqli_query($con, $select);
                    $count = 1;
                    
                    // ✅ Base path for images (admin folder se userp folder)
                    $base_path = "../userp/";
                    
                    while ($row = mysqli_fetch_assoc($query)) {
                    ?>
                    <tr>
                        <td><?= $count++ ?></td>
                        <td><strong><?= htmlspecialchars($row['username']) ?></strong></td>
                        <td><?= htmlspecialchars($row['name']) ?></td>
                        
                        <!-- Aadhar Front -->
                        <td>
                            <?php 
                            $aadhar_front = !empty($row['aadhar_front']) ? $base_path . $row['aadhar_front'] : '';
                            if (!empty($aadhar_front) && file_exists($aadhar_front)): 
                            ?>
                                <img src="<?= htmlspecialchars($aadhar_front) ?>" class="img-thumb zoomable" alt="Aadhar Front" width="80">
                            <?php else: ?>
                                <span class="text-muted">N/A</span>
                            <?php endif; ?>
                        </td>
                        
                        <!-- Aadhar Back -->
                        <td>
                            <?php 
                            $aadhar_back = !empty($row['aadhar_back']) ? $base_path . $row['aadhar_back'] : '';
                            if (!empty($aadhar_back) && file_exists($aadhar_back)): 
                            ?>
                                <img src="<?= htmlspecialchars($aadhar_back) ?>" class="img-thumb zoomable" alt="Aadhar Back" width="80">
                            <?php else: ?>
                                <span class="text-muted">N/A</span>
                            <?php endif; ?>
                        </td>
                        
                        <!-- PAN Card -->
                        <td>
                            <?php 
                            $pan_card = !empty($row['pan_card']) ? $base_path . $row['pan_card'] : '';
                            if (!empty($pan_card) && file_exists($pan_card)): 
                            ?>
                                <img src="<?= htmlspecialchars($pan_card) ?>" class="img-thumb zoomable" alt="PAN Card" width="80">
                            <?php else: ?>
                                <span class="text-muted">N/A</span>
                            <?php endif; ?>
                        </td>
                        
                        <!-- Passbook Photo -->
                        <td>
                            <?php 
                            $passbook_photo = !empty($row['passbook_photo']) ? $base_path . $row['passbook_photo'] : '';
                            if (!empty($passbook_photo) && file_exists($passbook_photo)): 
                            ?>
                                <img src="<?= htmlspecialchars($passbook_photo) ?>" class="img-thumb zoomable" alt="Passbook" width="80">
                            <?php else: ?>
                                <span class="text-muted">N/A</span>
                            <?php endif; ?>
                        </td>
                        
                        <td>
                            <small>
                                <strong><?= htmlspecialchars($row['bank_name']) ?></strong><br>
                                <?= htmlspecialchars($row['account_number']) ?><br>
                                <?= htmlspecialchars($row['ifsc_code']) ?>
                            </small>
                        </td>
                        <td><span class="badge-pending">Pending</span></td>
                        <td>
                            <div class="action-btn-group">
                                <a class="btn btn-sm btn-success" href="kyc_approved_insert.php?id=<?= $row['id'] ?>" onclick="return confirm('Approve this KYC?')">
                                    <i class="bi bi-check-lg"></i> Approve
                                </a>
                                <button class="btn btn-sm btn-danger" data-bs-toggle="modal" data-bs-target="#rejectModal" onclick="setRejectId(<?= $row['id'] ?>)">
                                    <i class="bi bi-x-lg"></i> Reject
                                </button>
                            </div>
                        </td>
                    </tr>
                    <?php } ?>
                    <?php if ($count == 1): ?>
                    <tr>
                        <td colspan="10" class="text-center py-4">
                            <i class="bi bi-inbox display-4 d-block mb-2 text-muted"></i>
                            <p class="text-muted">No pending KYC requests found.</p>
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

<!-- Rejection Modal -->
<div class="modal fade" id="rejectModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <form action="kyc_reject_insert.php" method="POST">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-x-circle me-2"></i>Reject KYC</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="reject_id" id="reject_id" />
                    <div class="mb-3">
                        <label class="form-label fw-bold">Rejection Reason</label>
                        <textarea name="reason" class="form-control" rows="4" placeholder="Enter reason for rejection..." required></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="submit" class="btn btn-danger">
                        <i class="bi bi-x-lg me-1"></i> Reject
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Image Zoom Modal -->
<div class="modal fade" id="imageZoomModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content bg-transparent border-0">
            <div class="text-end">
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <img id="zoomImage" src="" class="img-fluid rounded" style="max-height: 80vh; width: 100%; object-fit: contain;">
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
function setRejectId(id) {
    document.getElementById('reject_id').value = id;
}

// Image Zoom
document.addEventListener('DOMContentLoaded', function() {
    const zoomModal = new bootstrap.Modal(document.getElementById('imageZoomModal'));
    const zoomImage = document.getElementById('zoomImage');
    
    document.querySelectorAll('.zoomable').forEach(img => {
        img.addEventListener('click', function() {
            zoomImage.src = this.src;
            zoomModal.show();
        });
    });
});

// Search Function
document.getElementById('searchInput').addEventListener('keyup', function() {
    const filter = this.value.toLowerCase();
    const rows = document.querySelectorAll('#kycTable tbody tr');
    rows.forEach(row => {
        const text = row.textContent.toLowerCase();
        row.style.display = text.includes(filter) ? '' : 'none';
    });
});
</script>
</body>
</html>