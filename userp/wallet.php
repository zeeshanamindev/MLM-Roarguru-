<?php
// Start session and enable error reporting
session_start();
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Include DB connection
include 'db.php';


//============Commented by M panday 30/08/2025=============
// Check session
// if (!isset($_SESSION['admin_email'])) {
//     die("Session not set. Please login again.");
// }
// $admin_email = $_SESSION['admin_email'];
// $wallet_balance = 0.00;
// $query2 = "SELECT balance AS wallet FROM wallets WHERE user_id = ?";
// $stmt2 = $con->prepare($query2);
// $stmt2->bind_param("i", $user_id);
// $stmt2->execute();
// $result2 = $stmt2->get_result();

// if ($walletRow = $result2->fetch_assoc()) {
//     $wallet_balance = $walletRow['wallet'];
// }
//============Commented by M panday 30/08/2025=============

//===========Added by M Panday 30/08/2025============
$userId = $_SESSION['user_id'];

// Fetch user info
$query = "SELECT id, name AS user_name, email, phone, custom_id, image FROM users WHERE id = ?";
$stmt = $con->prepare($query);
$stmt->bind_param("i", $userId);
$stmt->execute();
$result = $stmt->get_result();
if (!$result || $result->num_rows === 0) {
    die("User not found.");
}

$row = $result->fetch_assoc();
$user_id    = $row['id'];
$user_name  = $row['user_name'];
$user_email = $row['email'];
$user_phone = $row['phone'];
$custom_id  = $row['custom_id'];

// Wallet Balance (from table if required)

/* ---------------- INCOMES ---------------- */

// Commission income
$total_commission = 0.00;
$query3 = "SELECT SUM(amount) AS total_commission FROM commissions WHERE user_id = ? AND type = 'commission'";
$stmt3 = $con->prepare($query3);
$stmt3->bind_param("i", $user_id);
$stmt3->execute();
$result3 = $stmt3->get_result();
if ($row3 = $result3->fetch_assoc()) {
    $total_commission = $row3['total_commission'] ?? 0;
}

// Bonus income
$bonus_income = 0.00;
$query_bonus = "SELECT SUM(amount) AS bonus_total FROM commissions WHERE user_id = ? AND type = 'bonus'";
$stmt_bonus = $con->prepare($query_bonus);
$stmt_bonus->bind_param("i", $user_id);
$stmt_bonus->execute();
$result_bonus = $stmt_bonus->get_result();
if ($bonusRow = $result_bonus->fetch_assoc()) {
    $bonus_income = $bonusRow['bonus_total'] ?? 0;
}

// Level income
$level_income = 0.00;
$query_level = "SELECT SUM(amount) AS level_total FROM commissions WHERE user_id = ? AND type = 'level'";
$stmt_level = $con->prepare($query_level);
$stmt_level->bind_param("i", $user_id);
$stmt_level->execute();
$result_level = $stmt_level->get_result();
if ($levelRow = $result_level->fetch_assoc()) {
    $level_income = $levelRow['level_total'] ?? 0;
}

// Final working income = all incomes
$working_income = $total_commission + $bonus_income + $level_income;

$query_withdrawal = "
    SELECT SUM(CASE 
        WHEN status = 1 AND approved_amount IS NOT NULL 
        THEN approved_amount 
        ELSE 0 
    END) AS total_withdrawal 
    FROM withdrawal_requests 
    WHERE user_id = ? and status=1
";
$stmt_w = $con->prepare($query_withdrawal);
$stmt_w->bind_param("i", $user_id);
$stmt_w->execute();
$result_w = $stmt_w->get_result();
$withdrawRow = $result_w->fetch_assoc();
$total_withdrawal = $withdrawRow['total_withdrawal'] ?? 0;

// Final Wallet Balance
$wallet_balance = $working_income - $total_withdrawal;
//===========Added by M Panday 30/08/2025 End============
?>





<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>GGIML</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="css/style.css" rel="stylesheet">
    <style>
        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background-color: #f4f4f4;
        }
        .sidebar {
            width: 250px;
            height: 100vh;
            background-color: #2c3e50;
            color: white;
            position: fixed;
            /* margin-top: 60px; */
        }
        .sidebar h2 {
            text-align: center;
            padding: 20px;
            background-color: #1abc9c;
            margin: 0;
        }
        .sidebar ul {
            list-style: none;
            padding: 0;
        }
        .sidebar ul li {
            padding: 15px 20px;
            /* border-bottom: 1px solid #34495e; */
        }
        .sidebar ul li a {
            color: white;
            text-decoration: none;
            display: block;
        }
        .sidebar ul li:hover {
            background-color: #16a085;
        }
        .main {
            margin-top: 60px;
            margin-left: 250px;
            padding: 20px;
        }
        .card {
            background: white;
            padding: 20px;
            margin-bottom: 20px;
            border-radius: 5px;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
        }
        .top-header {
            background-color: rgb(247, 250, 247);
            color: #1ec93d;
            padding: 15px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            height: 60px;
            z-index: 1000;
        }
        .logo {
            font-size: 22px;
            font-weight: bold;
        }
        .user-info {
            font-size: 16px;
        }
        .dashboard-stats {
            display: flex;
            justify-content: space-between;
            margin-top: 20px;
            background-color: #ffffff;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }
        .stat-box {
            flex: 1;
            text-align: center;
            padding: 10px;
            margin: 0 10px;
            background-color: #f9f9f9;
            border-radius: 6px;
            box-shadow: 0 1px 4px rgba(0,0,0,0.05);
        }
        .stat-title {
            font-size: 16px;
            color: #555;
            margin-bottom: 10px;
        }
        .stat-value {
            font-size: 24px;
            font-weight: bold;
            color: #2c3e50;
        }
    </style>
</head>
<body>
<?php include 'sidebar.php'; ?>
<!-- <div class="top-header">
    <div class="logo"><img src="images/fulllogo_transparent.svg" height="100px" width="100px" opacity: 0.5;></div>
    <div class="user-info">
        
        <a href="logout.php" style="color:green;">Logout</a>
    </div>
</div> -->



<div class="main">
    <div class="card" id="dashboard">
        
        <div class="dashboard-stats">
            <div class="stat-box orange">
                <i class="fas fa-rupee-sign stat-icon"></i>
                <p class="stat-title">Working Income</p>
                <p class="stat-value">₹<?php echo number_format($working_income, 2); ?></p>
            </div>
        </div>
        
        <p>Wallet Balance: ₹<?php echo number_format($wallet_balance, 2); ?></p>
    </div>
	</div>
	
	</body>
	
</html>
	