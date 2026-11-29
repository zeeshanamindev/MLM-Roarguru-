<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}
include 'db.php';

if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $con->query("DELETE FROM donation_plans WHERE id = $id");
    header("Location: plans.php?msg=deleted");
    exit;
}

if (isset($_GET['toggle'])) {
    $id = (int)$_GET['toggle'];
    $con->query("UPDATE donation_plans SET is_active = NOT is_active WHERE id = $id");
    header("Location: plans.php");
    exit;
}

$plans = $con->query("SELECT * FROM donation_plans ORDER BY amount");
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
        body { font-family: 'Segoe UI', sans-serif; background: #f0f4f8; }
        .main-content { margin-left: 260px; padding: 20px 30px; min-height: 100vh; }
        .table-card { background: white; border-radius: 16px; padding: 20px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        .plan-card {
            border: 2px solid #e8f0f0;
            border-radius: 12px;
            padding: 15px;
            text-align: center;
            transition: all 0.3s ease;
        }
        .plan-card:hover { border-color: #2c7a6e; transform: translateY(-3px); box-shadow: 0 8px 25px rgba(0,0,0,0.1); }
        .plan-card .amount { font-size: 28px; font-weight: 700; color: #1a1a2e; }
        .plan-card .level { font-size: 14px; color: #888; }
        .plan-card .income { font-size: 13px; color: #555; margin: 5px 0; }
        .plan-card .rank-details { font-size: 12px; color: #666; }
        .alert-custom { border-radius: 12px; padding: 12px 20px; margin-bottom: 20px; }
        
        @media (max-width: 992px) { .main-content { margin-left: 70px; padding: 15px; } }
        @media (max-width: 576px) { .main-content { padding: 10px; } .plan-card .amount { font-size: 20px; } }
    </style>
</head>
<body>

<?php include 'sidebar.php'; ?>

<div class="main-content">
    <?php include 'header.php'; ?>

    <?php if (isset($_GET['msg']) && $_GET['msg'] == 'deleted'): ?>
    <div class="alert alert-success alert-custom">Plan deleted successfully!</div>
    <?php endif; ?>

    <?php if (isset($_SESSION['success'])): ?>
    <div class="alert alert-success alert-custom"><?= $_SESSION['success'] ?></div>
    <?php unset($_SESSION['success']); endif; ?>

    <div class="table-card">
        <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
            <h5 class="mb-0"><i class="bi bi-coin me-2"></i>Donation Plans</h5>
            <a href="add_plan.php" class="btn btn-sm btn-success"><i class="bi bi-plus-circle"></i> Add Plan</a>
        </div>

        <div class="row g-3">
            <?php if ($plans && $plans->num_rows > 0): ?>
            <?php while ($plan = $plans->fetch_assoc()): ?>
            <div class="col-md-4">
                <div class="plan-card">
                    <div class="amount">₹<?= number_format($plan['amount']) ?></div>
                    <div class="level"><?= $plan['plan_name'] ?> Plan</div>
                    <div class="rank-details">
                        <small>
                            <strong>Ranks:</strong><br>
                            Sponsor: ₹<?= number_format($plan['sponsor_income']) ?> |
                            Executive: ₹<?= number_format($plan['executive_income']) ?><br>
                            Manager: ₹<?= number_format($plan['manager_income']) ?> |
                            Star Mgr: ₹<?= number_format($plan['star_manager_income']) ?><br>
                            Star Dir: ₹<?= number_format($plan['star_director_income']) ?>
                        </small>
                    </div>
                    <div class="income">
                        <small>Total Possible: ₹<?= number_format($plan['total_possible']) ?></small>
                    </div>
                    <div class="mt-2">
                        <span class="badge bg-<?= $plan['is_active'] ? 'success' : 'danger' ?>">
                            <?= $plan['is_active'] ? 'Active' : 'Inactive' ?>
                        </span>
                    </div>
                    <div class="mt-2">
                        <a href="edit_plan.php?id=<?= $plan['id'] ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a>
                        <a href="plans.php?toggle=<?= $plan['id'] ?>" class="btn btn-sm btn-outline-<?= $plan['is_active'] ? 'warning' : 'success' ?>">
                            <i class="bi bi-<?= $plan['is_active'] ? 'pause' : 'play' ?>"></i>
                        </a>
                        <a href="plans.php?delete=<?= $plan['id'] ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Are you sure?')"><i class="bi bi-trash"></i></a>
                    </div>
                </div>
            </div>
            <?php endwhile; ?>
            <?php else: ?>
            <div class="col-12">
                <p class="text-muted text-center">No plans found. <a href="add_plan.php">Add your first plan</a></p>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="text-center text-muted small mt-4 pt-3 border-top">
        &copy; <?= date('Y') ?> MST AI HELP. All rights reserved.
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>