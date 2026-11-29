<?php
// Get current page name
$current_page = basename($_SERVER['PHP_SELF']);
?>

<style>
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
        .sidebar .admin-profile {
            padding: 20px;
            text-align: center;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }
        .sidebar .admin-profile .avatar {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: #4ecdc4;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 10px;
            font-size: 28px;
            color: #16213e;
        }
        .sidebar .admin-profile h5 {
            margin: 5px 0 2px;
            font-size: 14px;
            font-weight: 600;
        }
        .sidebar .admin-profile small {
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

         @media (max-width: 992px) {
            .sidebar {
                width: 70px;
            }
            .sidebar .brand h3,
            .sidebar .brand p,
            .sidebar .admin-profile h5,
            .sidebar .admin-profile small,
            .sidebar ul li a span {
                display: none;
            }
            .sidebar .admin-profile .avatar {
                width: 40px;
                height: 40px;
                font-size: 18px;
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
</style>
<div class="sidebar">
    <div class="brand">
        <img src="../images/roarguru_img.png" style="width: 244px;" alt="">
    </div>
    <div class="admin-profile">
        <div class="avatar"><i class="bi bi-person-fill"></i></div>
        <h5><?= $_SESSION['admin_name'] ?? 'Administrator' ?></h5>
        <small>admin@mstaihelp.live</small>
    </div>
    <ul>
        <li class="<?= $current_page == 'index.php' ? 'active' : '' ?>">
            <a href="index.php"><i class="bi bi-speedometer2"></i><span>Dashboard</span></a>
        </li>
        <li class="<?= in_array($current_page, ['users.php', 'user_details.php', 'add_user.php', 'edit_user.php']) ? 'active' : '' ?>">
            <a href="users.php"><i class="bi bi-people"></i><span>Users</span></a>
        </li>
        <li class="<?= in_array($current_page, ['plans.php', 'add_plan.php', 'edit_plan.php']) ? 'active' : '' ?>">
            <a href="plans.php"><i class="bi bi-coin"></i><span>Plans</span></a>
        </li>
        <li class="<?= in_array($current_page, ['withdrawals.php', 'withdraw_details.php']) ? 'active' : '' ?>">
            <a href="withdrawals.php"><i class="bi bi-cash-coin"></i><span>Withdrawals</span></a>
        </li>
        <li class="<?= in_array($current_page, ['income.php', 'commissions.php']) ? 'active' : '' ?>">
            <a href="income.php"><i class="bi bi-graph-up"></i><span>Income Reports</span></a>
        </li>
        <li>
            <a href="kyc.php"><i class="bi bi-shield-check"></i><span>KYC</span></a>
        </li>
        <li><a href="upgrades.php"><i class="bi bi-arrow-up-circle"></i><span>Upgrades</span></a></li>
        <li><a href="books.php"><i class="bi bi-book"></i><span>Books</span></a></li>
        <li class="<?= $current_page == 'support.php' ? 'active' : '' ?>">
            <a href="support.php"><i class="bi bi-headset"></i><span>Support</span></a>
        </li>
        <li class="<?= $current_page == 'settings.php' ? 'active' : '' ?>">
            <a href="settings.php"><i class="bi bi-gear"></i><span>Settings</span></a>
        </li>
        <li>
            <a href="logout.php"><i class="bi bi-box-arrow-right"></i><span>Logout</span></a>
        </li>
    </ul>
</div>