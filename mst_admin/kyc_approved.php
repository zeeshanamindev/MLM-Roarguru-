<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}
include 'db.php';

// Fetch approved KYC records with username
$sql = "SELECT approved_kyc.*, users.name AS username 
        FROM approved_kyc
        JOIN users ON approved_kyc.user_id = users.id
        ORDER BY approved_kyc.id DESC";
$result = mysqli_query($con, $sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Approved KYC - MST AI HELP</title>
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
            border-bottom: 3px solid #28a745;
            padding-bottom: 12px;
            margin-bottom: 20px;
        }
        .table thead th {
            background: #28a745;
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
        .table tbody tr:hover { background: #f8fff8; }
        .img-thumb {
            max-width: 80px;
            max-height: 60px;
            border-radius: 6px;
            border: 2px solid #e0e0e0;
            cursor: pointer;
            transition: all 0.3s ease;
            object-fit: cover;
        }
        .img-thumb:hover { transform: scale(1.05); border-color: #28a745; }
        .badge-approved { background: #d4edda; color: #155724; padding: 4px 12px; border-radius: 20px; font-size: 12px; font-weight: 600; }
        .search-box { max-width: 300px; }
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
        }
    </style>
</head>
<body>

<?php include 'sidebar.php'; ?>

<div class="main-content">
    <?php include 'header.php'; ?>

    <div class="table-card">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
            <h2><i class="bi bi-check-circle me-2"></i>Approved KYC</h2>
            <div class="d-flex gap-2 flex-wrap">
                <div class="search-box">
                    <input type="text" id="searchInput" class="form-control form-control-sm" placeholder="Search by ID, Name...">
                </div>
                <a href="kyc.php" class="btn btn-sm btn-warning"><i class="bi bi-clock-history"></i> Pending</a>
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
                    </tr>
                </thead>
                <tbody>
                    <?php if (mysqli_num_rows($result) > 0):
                        $count = 1;
                        while ($row = mysqli_fetch_assoc($result)): 
                        
                        // ✅ FIX: Correct image path (from userp folder)
                        $base_path = "../userp/";
                        
                        // Aadhar Front
                        $aadhar_front = !empty($row['aadhar_front']) ? $base_path . $row['aadhar_front'] : '';
                        $aadhar_front_exists = !empty($aadhar_front) && file_exists($aadhar_front);
                        
                        // Aadhar Back
                        $aadhar_back = !empty($row['aadhar_back']) ? $base_path . $row['aadhar_back'] : '';
                        $aadhar_back_exists = !empty($aadhar_back) && file_exists($aadhar_back);
                        
                        // PAN Card
                        $pan_card = !empty($row['pan_card']) ? $base_path . $row['pan_card'] : '';
                        $pan_card_exists = !empty($pan_card) && file_exists($pan_card);
                        
                        // Passbook
                        $passbook_photo = !empty($row['passbook_photo']) ? $base_path . $row['passbook_photo'] : '';
                        $passbook_exists = !empty($passbook_photo) && file_exists($passbook_photo);
                        ?>
                    <tr>
                        <td><?= $count++ ?></td>
                        <td><strong><?= htmlspecialchars($row['username']) ?></strong></td>
                        <td><?= htmlspecialchars($row['name']) ?></td>
                        
                        <!-- Aadhar Front -->
                        <td>
                            <?php if ($aadhar_front_exists): ?>
                                <img src="<?= htmlspecialchars($aadhar_front) ?>" class="img-thumb zoomable" alt="Aadhar Front">
                            <?php else: ?>
                                <span class="text-muted">N/A</span>
                            <?php endif; ?>
                        </td>
                        
                        <!-- Aadhar Back -->
                        <td>
                            <?php if ($aadhar_back_exists): ?>
                                <img src="<?= htmlspecialchars($aadhar_back) ?>" class="img-thumb zoomable" alt="Aadhar Back">
                            <?php else: ?>
                                <span class="text-muted">N/A</span>
                            <?php endif; ?>
                        </td>
                        
                        <!-- PAN Card -->
                        <td>
                            <?php if ($pan_card_exists): ?>
                                <img src="<?= htmlspecialchars($pan_card) ?>" class="img-thumb zoomable" alt="PAN Card">
                            <?php else: ?>
                                <span class="text-muted">N/A</span>
                            <?php endif; ?>
                        </td>
                        
                        <!-- Passbook Photo -->
                        <td>
                            <?php if ($passbook_exists): ?>
                                <img src="<?= htmlspecialchars($passbook_photo) ?>" class="img-thumb zoomable" alt="Passbook">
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
                        <td><span class="badge-approved"><i class="bi bi-check-circle me-1"></i> Approved</span></td>
                    </tr>
                    <?php endwhile; else: ?>
                    <tr>
                        <td colspan="9" class="text-center py-4">
                            <i class="bi bi-check-circle display-4 d-block mb-2 text-muted"></i>
                            <p class="text-muted">No approved KYC records found.</p>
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