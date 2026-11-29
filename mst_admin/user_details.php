<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}
include 'db.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$user = $con->query("SELECT * FROM users WHERE id = $id")->fetch_assoc();

if (!$user) {
    header("Location: users.php");
    exit;
}

// Get user's downline
$downline = $con->query("SELECT COUNT(*) as count FROM users WHERE sponsor_id = '" . $user['custom_id'] . "'")->fetch_assoc()['count'];

// Get user's commissions
$commissions = $con->query("SELECT * FROM commissions WHERE user_id = $id OR from_user_id = $id ORDER BY id DESC LIMIT 10");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>User Details - MST AI HELP</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body { font-family: 'Segoe UI', sans-serif; background: #f0f4f8; }
        .sidebar { width: 260px; height: 100vh; background: linear-gradient(180deg, #1a1a2e, #16213e); color: white; position: fixed; top: 0; left: 0; overflow-y: auto; z-index: 1000; }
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
        .top-header { background: white; padding: 15px 25px; border-radius: 16px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px; flex-wrap: wrap; gap: 10px; }
        .top-header .left h4 { color: #1a1a2e; font-weight: 700; margin: 0; }
        .top-header .left small { color: #888; }
        .top-header .right { display: flex; align-items: center; gap: 15px; }
        .top-header .right .logout-btn { color: #dc3545; font-size: 20px; transition: 0.3s; }
        .top-header .right .logout-btn:hover { transform: scale(1.1); }
        .detail-card { background: white; border-radius: 16px; padding: 25px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        .info-row { display: flex; padding: 8px 0; border-bottom: 1px solid #f0f0f0; }
        .info-row .label { font-weight: 600; width: 150px; color: #666; }
        .info-row .value { flex: 1; color: #1a1a2e; }
        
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
            <h5><i class="bi bi-person me-2"></i>User Details</h5>
            <a href="users.php" class="btn btn-sm btn-secondary"><i class="bi bi-arrow-left"></i> Back</a>
        </div>

        <div class="row">
            <div class="col-md-6">
                <div class="info-row"><span class="label">ID</span><span class="value">#<?= $user['id'] ?></span></div>
                <div class="info-row"><span class="label">Name</span><span class="value"><?= htmlspecialchars($user['name']) ?></span></div>
                <div class="info-row"><span class="label">Custom ID</span><span class="value"><?= htmlspecialchars($user['custom_id']) ?></span></div>
                <div class="info-row"><span class="label">Email</span><span class="value"><?= htmlspecialchars($user['email']) ?></span></div>
                <div class="info-row"><span class="label">Phone</span><span class="value"><?= htmlspecialchars($user['phone']) ?></span></div>
                <div class="info-row"><span class="label">DOB</span><span class="value"><?= htmlspecialchars($user['dob']) ?></span></div>
                <div class="info-row"><span class="label">Gender</span><span class="value"><?= ucfirst($user['gender']) ?></span></div>
            </div>
            <div class="col-md-6">
                <div class="info-row"><span class="label">Plan</span><span class="value">₹<?= number_format($user['plan_amount'] ?? 0) ?></span></div>
                <div class="info-row"><span class="label">Total Income</span><span class="value text-success">₹<?= number_format($user['total_income'] ?? 0) ?></span></div>
                <div class="info-row"><span class="label">Sponsor</span><span class="value"><?= htmlspecialchars($user['sponsor_id'] ?? 'N/A') ?></span></div>
                <div class="info-row"><span class="label">Downline</span><span class="value"><?= $downline ?> members</span></div>
                <div class="info-row"><span class="label">Status</span>
                    <span class="value">
                        <span class="badge bg-<?= $user['status'] == 'active' ? 'success' : 'danger' ?>">
                            <?= ucfirst($user['status']) ?>
                        </span>
                    </span>
                </div>
                <div class="info-row"><span class="label">Joined</span><span class="value"><?= date('d M Y, h:i A', strtotime($user['createdat'])) ?></span></div>
            </div>
        </div>

        <?php if ($commissions && $commissions->num_rows > 0): ?>
        <h6 class="mt-4"><i class="bi bi-coin me-2"></i>Recent Commissions</h6>
        <div class="table-responsive">
            <table class="table table-sm table-hover">
                <thead>
                    <tr>
                        <th>From</th>
                        <th>Amount</th>
                        <th>Level</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($c = $commissions->fetch_assoc()): ?>
                    <tr>
                        <td>User #<?= $c['from_user_id'] ?></td>
                        <td>₹<?= number_format($c['amount']) ?></td>
                        <td>Level <?= $c['level'] ?></td>
                        <td><?= date('d M Y', strtotime($c['created_at'])) ?></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>

    <div class="text-center text-muted small mt-4 pt-3 border-top">
        &copy; <?= date('Y') ?> MST AI HELP. All rights reserved.
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>