<?php
session_start();
include 'db.php';

// Check if user is logged in
if (!isset($_SESSION['user_id']) && !isset($_SESSION['custom_id'])) {
    die("<div style='color:red;text-align:center;margin-top:50px;'>
        Please <a href='login.php'>Login</a> first.
    </div>");
}

// Get user ID
$user_id = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : 0;

// If user_id not set but custom_id is set
if ($user_id == 0 && isset($_SESSION['custom_id'])) {
    $custom_id = $_SESSION['custom_id'];
    $userQuery = $con->query("SELECT id, name, custom_id, plan_amount, status FROM users WHERE custom_id = '$custom_id'");
    if ($userQuery && $userQuery->num_rows > 0) {
        $userData = $userQuery->fetch_assoc();
        $user_id = $userData['id'];
        $_SESSION['user_id'] = $user_id;
    }
}

// Get user details
$stmt = $con->prepare("SELECT id, name, custom_id, plan_amount, status, total_income FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

if (!$user) {
    echo "User not found.";
    exit;
}

$user_name = $user['name'];
$custom_id = $user['custom_id'];
$plan_amount = $user['plan_amount'] ?? 0;
$total_income = $user['total_income'] ?? 0;

/**
 * Recursive function to fetch all downline members with details.
 */
function getTeamMembers($con, $rootId) {
    $queue = [$rootId];
    $visited = [$rootId];
    $members = [];

    while (!empty($queue)) {
        $current = array_shift($queue);

        $stmt = $con->prepare("
            SELECT 
                u.id,
                u.name,
                u.custom_id,
                u.gender,
                u.createdat,
                u.mlm_level,
                u.parent_id,
                u.sponsors,
                u.plan_amount,
                u.status,
                u.total_income,
                CONCAT(u1.name,' (',u1.custom_id,')') AS spons_name,
                u1.id AS spons_id,
                CONCAT(u2.name,' (',u2.custom_id,')') AS parent_name,
                u2.id AS parent_id
            FROM users AS u
            LEFT JOIN users AS u1 ON u.sponsors = u1.id
            LEFT JOIN users AS u2 ON u.parent_id = u2.id
            WHERE u.parent_id = ?
            AND u.id <> ?
        ");
        $stmt->bind_param("ii", $current, $current);
        $stmt->execute();
        $result = $stmt->get_result();

        while ($row = $result->fetch_assoc()) {
            $cid = (int)$row['id'];
            if (!in_array($cid, $visited, true)) {
                $visited[] = $cid;
                $members[] = $row;
                $queue[] = $cid;
            }
        }
    }

    return $members;
}

// Fetch all team members
$team_members = getTeamMembers($con, $user_id);
$total_team = count($team_members);

// Get plan name
function getPlanName($amount) {
    if ($amount == 399) return "Starter";
    elseif ($amount == 599) return "Bronze";
    elseif ($amount == 999) return "Silver";
    else return "Standard";
}
$plan_name = getPlanName($plan_amount);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>My Team - MST AI HELP</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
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

        /* ===== TEAM CARD ===== */
        .team-card {
            background: white;
            border-radius: 16px;
            padding: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }

        .team-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 15px;
            margin-bottom: 25px;
        }
        .team-stats .stat-box {
            background: #f8f9fa;
            border-radius: 12px;
            padding: 15px;
            text-align: center;
            border-left: 4px solid #2c7a6e;
        }
        .team-stats .stat-box .number {
            font-size: 28px;
            font-weight: 800;
            color: #1a4d44;
        }
        .team-stats .stat-box .label {
            font-size: 13px;
            color: #888;
            font-weight: 600;
            text-transform: uppercase;
        }

        .table-team {
            margin-top: 15px;
        }
        .table-team thead th {
            background: #1a4d44;
            color: white;
            font-weight: 600;
            font-size: 13px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            padding: 12px 15px;
            border: none;
        }
        .table-team tbody td {
            padding: 12px 15px;
            vertical-align: middle;
            border-bottom: 1px solid #f0f0f0;
        }
        .table-team tbody tr:hover {
            background: #f8fffe;
        }
        .table-team .status-badge {
            padding: 3px 12px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
        }
        .table-team .status-badge.active { background: #d4edda; color: #155724; }
        .table-team .status-badge.blocked { background: #f8d7da; color: #721c24; }
        .table-team .status-badge.pending { background: #fff3cd; color: #856404; }

        .gender-icon {
            font-size: 18px;
        }
        .gender-icon.male { color: #4a90d9; }
        .gender-icon.female { color: #e84393; }

        /* ===== RESPONSIVE ===== */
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
            .top-header {
                padding: 10px 15px;
            }
            .top-header .left h4 {
                font-size: 16px;
            }
            .team-card {
                padding: 15px;
            }
            .team-stats {
                grid-template-columns: repeat(2, 1fr);
            }
            .team-stats .stat-box .number {
                font-size: 20px;
            }
            .table-team {
                font-size: 12px;
            }
            .table-team thead th,
            .table-team tbody td {
                padding: 8px 10px;
            }
        }

        /* Scrollbar */
        .sidebar::-webkit-scrollbar { width: 4px; }
        .sidebar::-webkit-scrollbar-thumb { background: #4ecdc4; border-radius: 10px; }
    </style>
</head>
<body>

<!-- ===== SIDEBAR ===== -->
<?php include 'user_sidebar.php'; ?>

<!-- ===== MAIN CONTENT ===== -->
<div class="main-content">

    <!-- ===== TOP HEADER ===== -->
    <div class="top-header">
        <div class="left">
            <h4><i class="bi bi-people me-2"></i>My Team</h4>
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

    <!-- ===== TEAM CARD ===== -->
    <div class="team-card">

        <!-- Team Stats -->
        <div class="team-stats">
            <div class="stat-box">
                <div class="number"><?= $total_team ?></div>
                <div class="label">Total Team</div>
            </div>
            <div class="stat-box">
                <div class="number">
                    <?php 
                    $active = array_filter($team_members, function($m) { return ($m['status'] ?? 'active') == 'active'; });
                    echo count($active);
                    ?>
                </div>
                <div class="label">Active Members</div>
            </div>
            <div class="stat-box">
                <div class="number">
                    <?php 
                    $levels = array_unique(array_column($team_members, 'mlm_level'));
                    echo count($levels);
                    ?>
                </div>
                <div class="label">Levels</div>
            </div>
            <div class="stat-box">
                <div class="number">
                    <?php 
                    $female = array_filter($team_members, function($m) { return ($m['gender'] ?? '') == 'female'; });
                    echo count($female);
                    ?>
                </div>
                <div class="label">Female Members</div>
            </div>
        </div>

        <!-- Team Table -->
        <?php if (!empty($team_members)) : ?>
        <div class="table-responsive">
            <table class="table table-team">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Member</th>
                        <th>ID</th>
                        <th>Gender</th>
                        <th>Level</th>
                        <th>Plan</th>
                        <th>Status</th>
                        <th>Sponsor</th>
                        <th>Joined</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($team_members as $index => $member): ?>
                    <tr>
                        <td><?= $index + 1 ?></td>
                        <td>
                            <a href="team_details.php?id=<?= $member['id'] ?>" class="text-decoration-none fw-bold text-dark">
                                <?= htmlspecialchars($member['name']) ?>
                            </a>
                        </td>
                        <td>
                            <span class="badge bg-light text-dark">
                                <?= htmlspecialchars($member['custom_id'] ?? 'N/A') ?>
                            </span>
                        </td>
                        <td>
                            <?php if (($member['gender'] ?? '') == 'male'): ?>
                            <i class="fas fa-mars gender-icon male"></i> Male
                            <?php elseif (($member['gender'] ?? '') == 'female'): ?>
                            <i class="fas fa-venus gender-icon female"></i> Female
                            <?php else: ?>
                            <i class="fas fa-genderless text-muted"></i> N/A
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="badge bg-info text-dark">
                                Level <?= htmlspecialchars($member['mlm_level'] ?? 1) ?>
                            </span>
                        </td>
                        <td>₹<?= number_format($member['plan_amount'] ?? 0) ?></td>
                        <td>
                            <span class="status-badge <?= ($member['status'] ?? 'active') ?>">
                                <?= ucfirst($member['status'] ?? 'Active') ?>
                            </span>
                        </td>
                        <td>
                            <?php if (!empty($member['spons_name'])): ?>
                            <a href="team_details.php?id=<?= $member['spons_id'] ?>" class="text-decoration-none">
                                <?= htmlspecialchars($member['spons_name']) ?>
                            </a>
                            <?php else: ?>
                            <span class="text-muted">N/A</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <small>
                                <?= date('d M Y', strtotime($member['createdat'] ?? date('Y-m-d'))) ?>
                            </small>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- Pagination Info -->
        <div class="d-flex justify-content-between align-items-center mt-3">
            <span class="text-muted small">
                Showing <?= count($team_members) ?> members
            </span>
            <?php if ($total_team > 20): ?>
            <nav>
                <ul class="pagination pagination-sm mb-0">
                    <li class="page-item disabled"><a class="page-link" href="#">Previous</a></li>
                    <li class="page-item active"><a class="page-link" href="#">1</a></li>
                    <li class="page-item"><a class="page-link" href="#">2</a></li>
                    <li class="page-item"><a class="page-link" href="#">Next</a></li>
                </ul>
            </nav>
            <?php endif; ?>
        </div>

        <?php else : ?>
        <div class="text-center py-5">
            <i class="bi bi-people display-1 text-muted mb-3 d-block"></i>
            <h5 class="text-muted">No team members found</h5>
            <p class="text-muted">Start building your team by referring others!</p>
            <a href="tree.php" class="btn btn-sm btn-outline-primary">
                <i class="bi bi-diagram-3 me-1"></i>View Genealogy
            </a>
        </div>
        <?php endif; ?>

    </div>

    <!-- ===== FOOTER ===== -->
    <div class="text-center text-muted small mt-4 pt-3 border-top">
        &copy; <?= date('Y') ?> MST AI HELP. All rights reserved.
    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>