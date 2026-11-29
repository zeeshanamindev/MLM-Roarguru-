<?php
session_start();
include 'db.php';

// Validate session
if (!isset($_SESSION['custom_id']) && !isset($_GET['id'])) {
    die("Session expired. Please log in again.");
}

$custom_id = $_SESSION['custom_id'] ?? $_GET['id'] ?? '';
$stmt = $con->prepare("SELECT * FROM users WHERE custom_id = ?");
$stmt->bind_param("s", $custom_id);
$stmt->execute();
$result = $stmt->get_result();
$root_user = $result->fetch_assoc();

if (!$root_user) {
    die("User not found.");
}

$user_name = $root_user['name'];
$user_id = $root_user['id'];
$plan_amount = $root_user['plan_amount'] ?? 399;

// ============= GET PLAN DETAILS =============
$planDetails = $con->query("SELECT * FROM donation_plans WHERE amount = $plan_amount");
$planData = $planDetails && $planDetails->num_rows > 0 ? $planDetails->fetch_assoc() : null;

// ============= LEVEL INCOME =============
$levelIncome = [];
for ($i = 1; $i <= 5; $i++) {
    $queryLevel = "SELECT SUM(amount) AS level_total FROM commissions WHERE user_id = ? AND level = ?";
    $stmtLevel = $con->prepare($queryLevel);
    $stmtLevel->bind_param("ii", $user_id, $i);
    $stmtLevel->execute();
    $resultLevel = $stmtLevel->get_result();
    $levelRow = $resultLevel->fetch_assoc();
    $levelIncome[$i] = $levelRow['level_total'] ?? 0;
}

// ============= LEVEL NAMES (5 Levels) =============
$levelNames = [
    1 => 'Sponsor',
    2 => 'Executive',
    3 => 'Manager',
    4 => 'Star Manager',
    5 => 'Star Director'
];

// ============= FETCH DOWNLINE WITH PROPER LEVELS =============
function fetchDownlineUsers($con, $user_id, $maxLevel = 5) {
    $queue = [[$user_id, 1]];
    $downline = [];
    $visited = [$user_id];
    $levelCount = [1 => 0, 2 => 0, 3 => 0, 4 => 0, 5 => 0];
    
    while (!empty($queue)) {
        $current = array_shift($queue);
        $level = $current[1];
        
        if ($level > $maxLevel) continue;
        
        $stmt = $con->prepare("
            SELECT id, name, custom_id, gender, parent_id, sponsor_id, 
                   plan_amount, status, createdat
            FROM users
            WHERE parent_id = ?
            AND id <> ?
        ");
        $stmt->bind_param("ii", $current[0], $current[0]);
        $stmt->execute();
        $res = $stmt->get_result();
        
        while ($row = $res->fetch_assoc()) {
            $cid = (int)$row['id'];
            if (!in_array($cid, $visited)) {
                $visited[] = $cid;
                $row['level'] = $level + 1;
                $row['team_type'] = 'Global';
                $downline[] = $row;
                $levelCount[$level + 1] = ($levelCount[$level + 1] ?? 0) + 1;
                $queue[] = [$cid, $level + 1];
            }
        }
    }
    
    return ['users' => $downline, 'counts' => $levelCount];
}

$downlineData = fetchDownlineUsers($con, $user_id);
$all_users = $downlineData['users'];
$levelCounts = $downlineData['counts'];

// ============= BUILD MATRIX (LEVEL-WISE) =============
function buildMatrix($root_user, $users) {
    $matrix = [];
    $root_user['level'] = 0;
    $root_user['team_type'] = 'Self';
    $matrix[0][] = $root_user;
    
    $levelGroups = [];
    foreach ($users as $user) {
        $level = $user['level'];
        if (!isset($levelGroups[$level])) {
            $levelGroups[$level] = [];
        }
        $levelGroups[$level][] = $user;
    }
    ksort($levelGroups);
    foreach ($levelGroups as $level => $levelUsers) {
        $matrix[$level] = $levelUsers;
    }
    return $matrix;
}

$matrix = buildMatrix($root_user, $all_users);

// ============= GET COMMISSION AMOUNTS =============
$commissionAmounts = [
    1 => $planData['sponsor_income'] ?? 150,
    2 => $planData['executive_income'] ?? 100,
    3 => $planData['manager_income'] ?? 50,
    4 => $planData['star_manager_income'] ?? 25,
    5 => $planData['star_director_income'] ?? 12.5
];

// ============= LEVEL MEMBERS =============
$levelMembers = [
    1 => 1,
    2 => 2,
    3 => 4,
    4 => 8,
    5 => 16
];

// ============= GET PLAN NAME =============
function getPlanName($amount) {
    if ($amount == 399) return "Starter";
    elseif ($amount == 599) return "Bronze";
    elseif ($amount == 999) return "Silver";
    else return "Standard";
}
$plan_name = getPlanName($plan_amount);

// ============= CALCULATE LEVEL INCOME =============
$totalLevelIncome = 0;
$levelIncomeDetails = [];
for ($i = 1; $i <= 5; $i++) {
    $members = $levelMembers[$i] ?? 0;
    $perPerson = $commissionAmounts[$i] ?? 0;
    $total = $perPerson * $members;
    $levelIncomeDetails[$i] = [
        'members' => $members,
        'per_person' => $perPerson,
        'total' => $total,
        'earned' => $levelIncome[$i] ?? 0
    ];
    $totalLevelIncome += $levelIncome[$i] ?? 0;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>MST AI HELP - Genealogy Tree</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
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
        .top-header .right .profile-img {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            border: 2px solid #2c7a6e;
            object-fit: cover;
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
        
        /* ===== TREE CONTAINER ===== */
        .tree-container {
            background: white;
            border-radius: 16px;
            padding: 30px 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            overflow-x: auto;
        }
        
        .tree-container h4 {
            color: #1a4d44;
            font-weight: 700;
            text-align: center;
            margin-bottom: 30px;
        }
        
        /* ===== MATRIX GRID ===== */
        .matrix-grid {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 30px;
        }
        
        .matrix-level {
            display: flex;
            justify-content: center;
            gap: 20px;
            flex-wrap: wrap;
            width: 100%;
            position: relative;
            padding: 10px 0;
        }
        
        .matrix-level .level-label {
            width: 100%;
            text-align: center;
            font-size: 14px;
            color: #888;
            font-weight: 600;
            margin-bottom: 10px;
        }
        
        .matrix-level .level-label .badge {
            padding: 5px 15px;
            font-size: 13px;
        }
        
        /* ===== USER NODE ===== */
        .user-node {
            background: white;
            border: 2px solid #e0e8e8;
            border-radius: 12px;
            padding: 12px 18px;
            text-align: center;
            min-width: 140px;
            transition: all 0.3s ease;
            cursor: pointer;
            position: relative;
        }
        
        .user-node:hover {
            border-color: #2c7a6e;
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(44,122,110,0.15);
        }
        
        .user-node .avatar {
            width: 45px;
            height: 45px;
            border-radius: 50%;
            margin: 0 auto 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 22px;
            color: white;
        }
        
        .user-node .avatar.male {
            background: linear-gradient(135deg, #4a90d9, #357abd);
        }
        
        .user-node .avatar.female {
            background: linear-gradient(135deg, #e84393, #d63384);
        }
        
        .user-node .avatar.default {
            background: linear-gradient(135deg, #6c757d, #495057);
        }
        
        .user-node .name {
            font-size: 14px;
            font-weight: 600;
            color: #1a4d44;
            margin: 0;
        }
        
        .user-node .id {
            font-size: 11px;
            color: #888;
            margin: 2px 0;
        }
        
        .user-node .team-type {
            font-size: 10px;
            color: #aaa;
            background: #f5f5f5;
            padding: 2px 10px;
            border-radius: 10px;
            display: inline-block;
            margin-top: 3px;
        }
        
        .user-node.root {
            border-color: #2c7a6e;
            background: linear-gradient(135deg, #f8fffe, #e8f8f5);
            border-width: 3px;
        }
        
        .user-node.root .avatar {
            background: linear-gradient(135deg, #2c7a6e, #1a4d44);
            width: 55px;
            height: 55px;
            font-size: 26px;
        }
        
        .user-node .position-num {
            position: absolute;
            top: -10px;
            right: -10px;
            background: #2c7a6e;
            color: white;
            width: 24px;
            height: 24px;
            border-radius: 50%;
            font-size: 11px;
            font-weight: 700;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        /* ===== CONNECTION LINES ===== */
        .matrix-level:not(:last-child)::after {
            content: '';
            position: absolute;
            bottom: -15px;
            left: 50%;
            width: 2px;
            height: 30px;
            background: #c0d0d0;
            transform: translateX(-50%);
        }
        
        .matrix-level:not(:last-child)::before {
            content: '';
            position: absolute;
            bottom: -15px;
            left: 0;
            right: 0;
            height: 2px;
            background: #c0d0d0;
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
            .user-node {
                min-width: 100px;
                padding: 10px 12px;
            }
            .user-node .name {
                font-size: 12px;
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
            .user-node {
                min-width: 80px;
                padding: 8px 10px;
            }
            .user-node .avatar {
                width: 35px;
                height: 35px;
                font-size: 16px;
            }
            .user-node .name {
                font-size: 10px;
            }
            .user-node .id {
                font-size: 9px;
            }
            .matrix-level {
                gap: 10px;
            }
        }
    </style>
<body>

<?php include 'user_sidebar.php'; ?>

<!-- ===== MAIN CONTENT ===== -->
<div class="main-content">

    <!-- ===== TOP HEADER ===== -->
    <div class="top-header">
        <div class="left">
            <h4><i class="bi bi-diagram-3 me-2"></i>Genealogy Tree</h4>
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

    <!-- ===== TREE ===== -->
    <div class="tree-container">
        <h4><?= htmlspecialchars($user_name) ?>'s Associates Tree</h4>
        
        <div class="matrix-grid">
            <?php
            $maxLevel = 5;
            
            for ($level = 0; $level <= $maxLevel; $level++):
                $users = $matrix[$level] ?? [];
                $isRoot = ($level == 0);
                $levelClass = $isRoot ? 'root' : '';
                $expectedMembers = $levelMembers[$level] ?? 0;
                $currentMembers = count($users);
                
                // Skip empty levels
                if (empty($users) && !$isRoot) continue;
            ?>
            <div class="matrix-level">
                <?php if (!$isRoot): ?>
                <div class="level-label">
                    <span class="badge bg-light text-dark">
                        <?= $levelNames[$level] ?? "Level $level" ?>
                        <span class="text-muted">
                            (<?= $currentMembers ?> / <?= $expectedMembers ?> members)
                        </span>
                        <span class="badge bg-success ms-1">
                            ₹<?= number_format($commissionAmounts[$level] ?? 0) ?> each
                        </span>
                        <?php if ($currentMembers < $expectedMembers): ?>
                        <span class="badge bg-warning text-dark ms-1">
                            <i class="bi bi-exclamation-triangle"></i> <?= $expectedMembers - $currentMembers ?> pending
                        </span>
                        <?php endif; ?>
                    </span>
                </div>
                <?php endif; ?>
                
                <?php foreach ($users as $index => $user): ?>
                <div class="user-node <?= $levelClass ?>">
                    <div class="position-num"><?= $index + 1 ?></div>
                    <?php 
                    $gender = strtolower($user['gender'] ?? 'male');
                    $avatarClass = 'default';
                    if ($gender == 'male') $avatarClass = 'male';
                    elseif ($gender == 'female') $avatarClass = 'female';
                    ?>
                    <div class="avatar <?= $avatarClass ?>">
                        <i class="fas fa-user"></i>
                    </div>
                    <div class="name"><?= htmlspecialchars($user['name'] ?? '') ?></div>
                    <div class="id"><?= htmlspecialchars($user['custom_id'] ?? '') ?></div>
                    <div class="team-type">
                        <?= $isRoot ? 'Self' : ($user['team_type'] ?? 'Global') ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endfor; ?>
        </div>
    </div>

    <!-- ===== LEVEL INCOME SUMMARY ===== -->
    <div class="row g-3 mt-4">
        <div class="col-12">
            <div class="tree-container">
                <h5 class="mb-3"><i class="bi bi-coin text-success me-2"></i>Level-wise Income</h5>
                <div class="row g-3">
                    <?php for ($i = 1; $i <= 5; $i++): 
                        $detail = $levelIncomeDetails[$i];
                        $earned = $detail['earned'];
                        $members = $detail['members'];
                        $perPerson = $detail['per_person'];
                        $total = $detail['total'];
                    ?>
                    <div class="col-md-2 col-6">
                        <div class="card text-center p-3 border-0 shadow-sm h-100">
                            <div class="badge bg-<?= $earned > 0 ? 'success' : 'secondary' ?> mx-auto mb-2" style="width: fit-content;">
                                <?= $levelNames[$i] ?>
                            </div>
                            <h5 class="text-<?= $earned > 0 ? 'success' : 'muted' ?>">₹<?= number_format($earned) ?></h5>
                            <small class="text-muted">
                                <?= $members ?> members × ₹<?= number_format($perPerson) ?>
                                <br>
                                <span class="text-<?= $earned > 0 ? 'success' : 'muted' ?>">
                                    ₹<?= number_format($total) ?>
                                </span>
                            </small>
                        </div>
                    </div>
                    <?php endfor; ?>
                </div>
                <div class="text-end mt-3">
                    <strong>Total Level Income: ₹<?= number_format($totalLevelIncome) ?></strong>
                </div>
            </div>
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