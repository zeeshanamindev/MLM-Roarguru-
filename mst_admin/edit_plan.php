<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}
include 'db.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$plan = $con->query("SELECT * FROM donation_plans WHERE id = $id")->fetch_assoc();

if (!$plan) {
    header("Location: plans.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $amount = (float)$_POST['amount'];
    $plan_name = mysqli_real_escape_string($con, $_POST['plan_name']);
    $sponsor_income = (float)$_POST['sponsor_income'];
    $executive_income = (float)$_POST['executive_income'];
    $manager_income = (float)$_POST['manager_income'];
    $star_manager_income = (float)$_POST['star_manager_income'];
    $star_director_income = (float)$_POST['star_director_income'];
    $total_possible = (float)$_POST['total_possible'];
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    
    $stmt = $con->prepare("UPDATE donation_plans SET 
                            amount = ?,
                            plan_name = ?,
                            sponsor_income = ?,
                            executive_income = ?,
                            manager_income = ?,
                            star_manager_income = ?,
                            star_director_income = ?,
                            total_possible = ?,
                            is_active = ?
                          WHERE id = ?");
    $stmt->bind_param("dsdddddddi", $amount, $plan_name, $sponsor_income, $executive_income, $manager_income, $star_manager_income, $star_director_income, $total_possible, $is_active, $id);
    
    if ($stmt->execute()) {
        $_SESSION['success'] = "Plan updated successfully!";
        header("Location: plans.php");
        exit;
    }
    $error = $stmt->error;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Edit Plan - MST AI HELP</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', sans-serif;
            background: #f0f4f8;
        }
        .main-content {
            margin-left: 260px;
            padding: 20px 30px;
            min-height: 100vh;
        }
        .form-card {
            background: white;
            border-radius: 16px;
            padding: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            max-width: 800px;
            margin: 0 auto;
        }
        .form-label {
            font-weight: 600;
            font-size: 14px;
        }
        .alert-custom {
            border-radius: 12px;
            padding: 12px 20px;
            margin-bottom: 20px;
        }
        .plan-preview {
            background: #f8f9fa;
            border-radius: 12px;
            padding: 20px;
            border: 2px dashed #dee2e6;
        }
        .plan-preview .amount-preview {
            font-size: 32px;
            font-weight: 700;
            color: #1a1a2e;
        }
        
        @media (max-width: 992px) {
            .main-content {
                margin-left: 70px;
                padding: 15px;
            }
        }
        @media (max-width: 576px) {
            .main-content {
                padding: 10px;
            }
            .form-card {
                padding: 20px;
            }
        }
    </style>
</head>
<body>

<?php include 'sidebar.php'; ?>

<div class="main-content">
    <?php include 'header.php'; ?>

    <?php if (isset($error)): ?>
    <div class="alert alert-danger alert-custom"><?= $error ?></div>
    <?php endif; ?>

    <div class="form-card">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="mb-0"><i class="bi bi-pencil-square me-2"></i>Edit Donation Plan</h5>
            <a href="plans.php" class="btn btn-sm btn-secondary"><i class="bi bi-arrow-left"></i> Back</a>
        </div>

        <form method="POST">
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label">Plan Amount (₹)</label>
                    <input type="number" class="form-control" name="amount" value="<?= $plan['amount'] ?>" required step="0.01">
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">Plan Name</label>
                    <select class="form-select" name="plan_name">
                        <option value="Starter" <?= $plan['plan_name'] == 'Starter' ? 'selected' : '' ?>>Starter</option>
                        <option value="Bronze" <?= $plan['plan_name'] == 'Bronze' ? 'selected' : '' ?>>Bronze</option>
                        <option value="Silver" <?= $plan['plan_name'] == 'Silver' ? 'selected' : '' ?>>Silver</option>
                    </select>
                </div>
            </div>

            <div class="mb-3">
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" name="is_active" id="is_active" <?= $plan['is_active'] ? 'checked' : '' ?>>
                    <label class="form-check-label" for="is_active">Active</label>
                </div>
            </div>

            <h6 class="mt-3 mb-2">Level-wise Income (5 Levels)</h6>
            <div class="row">
                <div class="col-md-4 mb-3">
                    <label class="form-label">Sponsor Income</label>
                    <input type="number" class="form-control" name="sponsor_income" value="<?= $plan['sponsor_income'] ?>" step="0.01">
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label">Executive Income</label>
                    <input type="number" class="form-control" name="executive_income" value="<?= $plan['executive_income'] ?>" step="0.01">
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label">Manager Income</label>
                    <input type="number" class="form-control" name="manager_income" value="<?= $plan['manager_income'] ?>" step="0.01">
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label">Star Manager Income</label>
                    <input type="number" class="form-control" name="star_manager_income" value="<?= $plan['star_manager_income'] ?>" step="0.01">
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label">Star Director Income</label>
                    <input type="number" class="form-control" name="star_director_income" value="<?= $plan['star_director_income'] ?>" step="0.01">
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label">Total Possible Income</label>
                    <input type="number" class="form-control" name="total_possible" value="<?= $plan['total_possible'] ?>" step="0.01">
                </div>
            </div>

            <div class="alert alert-info">
                <i class="bi bi-info-circle me-2"></i>
                <strong>Level Structure:</strong><br>
                Level 1: Sponsor (1 member) | Level 2: Executive (2 members)<br>
                Level 3: Manager (4 members) | Level 4: Star Manager (8 members)<br>
                Level 5: Star Director (16 members)
            </div>

            <!-- Plan Preview -->
            <div class="plan-preview text-center">
                <div class="amount-preview">₹<span id="previewAmount"><?= number_format($plan['amount']) ?></span></div>
                <div class="text-muted"><span id="previewName"><?= $plan['plan_name'] ?></span> Plan</div>
                <div class="mt-2">
                    <small>
                        Sponsor: ₹<span id="previewSponsor"><?= number_format($plan['sponsor_income']) ?></span> |
                        Executive: ₹<span id="previewExecutive"><?= number_format($plan['executive_income']) ?></span>
                    </small>
                </div>
                <div class="mt-1">
                    <small>
                        Manager: ₹<span id="previewManager"><?= number_format($plan['manager_income']) ?></span> |
                        Star Mgr: ₹<span id="previewStarMgr"><?= number_format($plan['star_manager_income']) ?></span>
                    </small>
                </div>
                <div class="mt-1">
                    <small>Star Dir: ₹<span id="previewStarDir"><?= number_format($plan['star_director_income']) ?></span></small>
                </div>
                <div class="mt-2">
                    <span class="badge bg-<?= $plan['is_active'] ? 'success' : 'danger' ?>">
                        <?= $plan['is_active'] ? 'Active' : 'Inactive' ?>
                    </span>
                </div>
            </div>

            <div class="d-grid gap-2 mt-3">
                <button type="submit" class="btn btn-primary"><i class="bi bi-save me-2"></i>Update Plan</button>
                <a href="plans.php" class="btn btn-outline-secondary">Cancel</a>
            </div>
        </form>
    </div>

    <div class="text-center text-muted small mt-4 pt-3 border-top">
        &copy; <?= date('Y') ?> MST AI HELP. All rights reserved.
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

<script>
// Live Preview Update
document.querySelectorAll('input[type="number"], select').forEach(input => {
    input.addEventListener('input', updatePreview);
});

document.getElementById('is_active').addEventListener('change', updatePreview);

function updatePreview() {
    const amount = document.querySelector('input[name="amount"]').value || 0;
    const name = document.querySelector('select[name="plan_name"]').value || '';
    const sponsor = document.querySelector('input[name="sponsor_income"]').value || 0;
    const executive = document.querySelector('input[name="executive_income"]').value || 0;
    const manager = document.querySelector('input[name="manager_income"]').value || 0;
    const starMgr = document.querySelector('input[name="star_manager_income"]').value || 0;
    const starDir = document.querySelector('input[name="star_director_income"]').value || 0;
    const isActive = document.getElementById('is_active').checked;
    
    document.getElementById('previewAmount').textContent = parseFloat(amount).toLocaleString();
    document.getElementById('previewName').textContent = name;
    document.getElementById('previewSponsor').textContent = parseFloat(sponsor).toLocaleString();
    document.getElementById('previewExecutive').textContent = parseFloat(executive).toLocaleString();
    document.getElementById('previewManager').textContent = parseFloat(manager).toLocaleString();
    document.getElementById('previewStarMgr').textContent = parseFloat(starMgr).toLocaleString();
    document.getElementById('previewStarDir').textContent = parseFloat(starDir).toLocaleString();
    
    const badge = document.querySelector('.plan-preview .badge');
    if (isActive) {
        badge.className = 'badge bg-success';
        badge.textContent = 'Active';
    } else {
        badge.className = 'badge bg-danger';
        badge.textContent = 'Inactive';
    }
}
</script>
</body>
</html>