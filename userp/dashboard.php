
<?php
session_start();
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

include 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

$userId = $_SESSION['user_id'];

// Fetch user data
$query = "SELECT id, name AS user_name, email, phone, custom_id, sponsors FROM users WHERE id = ?";
$stmt = $con->prepare($query);
$stmt->bind_param("i", $userId);
$stmt->execute();
$result = $stmt->get_result();
if (!$result || $result->num_rows === 0) {
    die("User not found.");
}
$row = $result->fetch_assoc();
$user_name = $row['user_name'];
$user_email = $row['email'];
$user_phone = $row['phone'];
$custom_id = $row['custom_id'];
$sponsor_id = $row['sponsors'];

// Sponsor Name
$sponsor_name = "N/A";
if ($sponsor_id) {
    $stmt_sponsor = $con->prepare("SELECT name FROM users WHERE id = ?");
    $stmt_sponsor->bind_param("i", $sponsor_id);
    $stmt_sponsor->execute();
    $res_sponsor = $stmt_sponsor->get_result();
    if ($srow = $res_sponsor->fetch_assoc()) {
        $sponsor_name = $srow['name'];
    }
}

// Wallet balance
$wallet_balance = 0.00;
$stmt = $con->prepare("SELECT balance FROM wallets WHERE user_id = ?");
$stmt->bind_param("i", $userId);
$stmt->execute();
$res = $stmt->get_result();
if ($r = $res->fetch_assoc()) {
    $wallet_balance = $r['balance'];
}

// Income details
$working_income = $bonus_income = 0.00;

$stmt = $con->prepare("SELECT ifnull(SUM(amount),0) AS total FROM commissions WHERE user_id = ? AND type = 'commission'");
$stmt->bind_param("i", $userId);
$stmt->execute();
$res = $stmt->get_result();
if ($r = $res->fetch_assoc()) {
    $working_income = $r['total'] ?? 0.00;
}
$working_income=500;

$stmt = $con->prepare("SELECT SUM(amount) AS total FROM commissions WHERE user_id = ? AND type = 'bonus'");
$stmt->bind_param("i", $userId);
$stmt->execute();
$res = $stmt->get_result();
if ($r = $res->fetch_assoc()) {
    $bonus_income = $r['total'] ?? 0.00;
}

// Direct referrals
$stmt = $con->prepare("SELECT COUNT(*) AS total FROM users WHERE sponsors = ?");
$stmt->bind_param("i", $userId);
$stmt->execute();
$res = $stmt->get_result();
$row = $res->fetch_assoc();
$direct_referrals = $row['total'] ?? 0;

// Total downline (recursive)
function countDownline($con, $sponsor_id) {
    $queue = [$sponsor_id];
    $count = 0;
    while (!empty($queue)) {
        $current = array_shift($queue);
        $stmt = $con->prepare("SELECT id FROM users WHERE sponsors = ?");
        $stmt->bind_param("i", $current);
        $stmt->execute();
        $res = $stmt->get_result();
        while ($r = $res->fetch_assoc()) {
            $queue[] = $r['id'];
            $count++;
        }
    }
    return $count;
}
$total_team = countDownline($con, $userId);

// MLM Level = floor(log_base_3(total_team + 1))
$mlm_level = $total_team > 0 ? floor(log($total_team + 1, 3)) : 0;

// Get profile image
$stmt = $con->prepare("SELECT image FROM users WHERE id = ?");
$stmt->bind_param("i", $userId);
$stmt->execute();
$res = $stmt->get_result();
$profile_img_data = "";
if ($r = $res->fetch_assoc()) {
    $profile_img_data = "data:image/jpeg;base64," . base64_encode($r['image']);
} else {
    $profile_img_data = "images/default-avatar.png"; // fallback
}

// Fetch recent 10 commissions
$stmt = $con->prepare("SELECT type, amount, created_at FROM commissions WHERE user_id = ? ORDER BY created_at DESC LIMIT 10");
$stmt->bind_param("i", $userId);
$stmt->execute();
$commissions = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Dashboard - GGIML</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { margin:0; font-family:sans-serif; background:#f7f7f7; }
        .header { background:#1abc9c; color:white; padding:15px 20px; display:flex; justify-content:space-between; align-items:center; }
        .profile-box { background:white; padding:20px; margin:20px; border-radius:8px; box-shadow:0 0 8px rgba(0,0,0,0.05); display:flex; align-items:center; }
        .profile-box img { border-radius:50%; width:80px; height:80px; margin-right:20px; object-fit:cover; }
        .stats { display:flex; gap:20px; margin:20px; }
        .stat { background:white; flex:1; padding:20px; border-radius:8px; box-shadow:0 0 8px rgba(0,0,0,0.05); text-align:center; }
        .log-table { width:100%; border-collapse:collapse; margin:20px; background:white; border-radius:8px; overflow:hidden; }
        .log-table th, .log-table td { padding:12px 15px; text-align:left; border-bottom:1px solid #eee; }
        .footer { text-align:center; padding:15px; font-size:14px; color:#888; }
    </style>
</head>
<body>

<div class="header">
    <div><strong>GGI Dashboard</strong></div>
    <div>Welcome, <?= htmlspecialchars($user_name) ?> | <a href="logout.php" style="color:#fff;">Logout</a></div>
</div>

<div class="profile-box">
    <img src="<?= $profile_img_data ?>" alt="Profile">
    <div>
        <p><strong><?= htmlspecialchars($user_name) ?></strong> (ID: <?= htmlspecialchars($custom_id) ?>)</p>
        <p>Sponsor: <?= htmlspecialchars($sponsor_name) ?></p>
        <p>Level: <?= $mlm_level ?></p>
    </div>
</div>

<div class="stats">
    <div class="stat">
        <h3>Total Team</h3>
        <p><?= $total_team ?></p>
    </div>
    <div class="stat">
        <a href="team_details_direct.php?">
            <h3>Direct Referrals</h3>
            <p><?= $direct_referrals ?></p>
        </a>
    </div>
    <div class="stat">
        <h3>Working Income</h3>
        <p>₹<?= number_format($working_income, 2) ?></p>
    </div>
    <div class="stat">
        <h3>Bonus Income</h3>
        <p>₹<?= number_format($bonus_income, 2) ?></p>
    </div>
    <div class="stat">
        <h3>Wallet</h3>
        <p>₹<?= number_format($wallet_balance, 2) ?></p>
    </div>
</div>

<div style="margin: 20px;">
    <h3>Recent Commissions</h3>
    <table class="log-table">
        <tr><th>Type</th><th>Amount (₹)</th><th>Date</th></tr>
        <?php while($row = $commissions->fetch_assoc()): ?>
            <tr>
                <td><?= ucfirst($row['type']) ?></td>
                <td><?= number_format($row['amount'], 2) ?></td>
                <td><?= date("d M Y, h:i A", strtotime($row['created_at'])) ?></td>
            </tr>
        <?php endwhile; ?>
    </table>
</div>

<div class="footer">
    &copy; <?= date("Y") ?> GGIML. All rights reserved.
</div>

</body>
</html>
