<?php
$current_page_title = [
    'index.php' => 'Dashboard',
    'users.php' => 'Users Management',
    'user_details.php' => 'User Details',
    'add_user.php' => 'Add User',
    'edit_user.php' => 'Edit User',
    'plans.php' => 'Donation Plans',
    'add_plan.php' => 'Add Plan',
    'edit_plan.php' => 'Edit Plan',
    'withdrawals.php' => 'Withdrawal Management',
    'withdraw_details.php' => 'Withdrawal Details',
    'income.php' => 'Income Reports',
    'commissions.php' => 'Commission Reports',
    'support.php' => 'Support Tickets',
    'settings.php' => 'Settings'
];
$page_title = $current_page_title[basename($_SERVER['PHP_SELF'])] ?? 'Dashboard';
?>

<style>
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
            color: #1a1a2e;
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
</style>
<div class="top-header">
    <div class="left">
        <h4><i class="bi bi-speedometer2 me-2"></i><?= $page_title ?></h4>
        <small>Welcome back, <?= $_SESSION['admin_name'] ?? 'Admin' ?></small>
    </div>
    <div class="right">
        <span class="text-muted small"><?= date('d M Y, h:i A') ?></span>
        <a href="logout.php" class="logout-btn" title="Logout">
            <i class="bi bi-box-arrow-right"></i>
        </a>
    </div>
</div>