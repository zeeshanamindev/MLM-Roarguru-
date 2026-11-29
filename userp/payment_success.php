<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
include("db.php");
session_start();

$paymentId = $_GET['paymentId'] ?? '';
$orderId = $_GET['orderId'] ?? '';
$signature = $_GET['signature'] ?? '';
$custom_id = $_GET['custom_id'] ?? '';

// Get user data from session
$userData = $_SESSION['reg'] ?? [];

if (empty($userData) || empty($custom_id)) {
    header("Location: register.php");
    exit;
}

// Check if user already exists
$checkUser = $con->query("SELECT id FROM users WHERE custom_id = '$custom_id'");
if ($checkUser && $checkUser->num_rows > 0) {
    $row = $checkUser->fetch_assoc();
    $_SESSION['user_id'] = $row['id'];
    $_SESSION['custom_id'] = $custom_id;
    header("Location: dash.php?custom_id=" . $custom_id);
    exit;
}

// ============ INSERT USER ============
$name = $userData['fname'] ?? '';
$phone = $userData['mobilenumber'] ?? '';
$email = $userData['email'] ?? '';
$pass = $userData['pass'] ?? '';
$plan_amount = $userData['plan_amount'] ?? 399;
$address1 = $userData['address1'] ?? '';
$address2 = $userData['address2'] ?? '';
$city = $userData['city'] ?? '';
$state = $userData['state'] ?? '';
$pincode = $userData['pin'] ?? '';
$imageData = $userData['imageData'] ?? '';
$gender = $userData['gender'] ?? 'male';
$sponsor_custom_id = $userData['sponsor_custom_id'] ?? '';
$parent_id = $userData['parent_id'] ?? 0;

// =============================================
// ✅ FINAL FIX: INSERT ALL COLUMNS
// =============================================

// Users table columns: 
// id, name, phone, password, email, amount, total_income, address1, address2, city, state, pin, gender, image, sponsors, parentid, position, createdat, parent_id, custom_id, commission_count, mlm_level, payment_id, status, role, is_verified, sponsor_id, plan_amount, level, dob

// ✅ INSERT QUERY - 20 columns (without id, createdat auto)
$stmt = $con->prepare("INSERT INTO users (
    name, phone, password, email, amount, address1, address2, city, state, pin, 
    gender, image, parent_id, custom_id, sponsor_id, plan_amount, status, createdat
) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'active', NOW())");

// ✅ bind_param - 16 parameters (15 strings + 1 integer) = "sssssssssssssssi"
$stmt->bind_param(
    "sssssssssssssssi", 
    $name,              // 1 - s
    $phone,             // 2 - s
    $pass,              // 3 - s
    $email,             // 4 - s
    $plan_amount,       // 5 - s
    $address1,          // 6 - s
    $address2,          // 7 - s
    $city,              // 8 - s
    $state,             // 9 - s
    $pincode,           // 10 - s
    $gender,            // 11 - s
    $imageData,         // 12 - s
    $parent_id,         // 13 - i (integer)
    $custom_id,         // 14 - s
    $sponsor_custom_id, // 15 - s
    $plan_amount        // 16 - s
);

if ($stmt->execute()) {
    $user_id = $stmt->insert_id;
    
    // Record payment
    $con->query("INSERT INTO user_payments (user_id, plan_amount, payment_status, payment_date, transaction_id) VALUES ($user_id, $plan_amount, 'completed', NOW(), '$paymentId')");
    
    // =============================================
    //  Credit Commission
    // =============================================
    creditCommission($con, $user_id, $plan_amount);
    
    // =============================================
    //  Auto Withdrawal Check
    // =============================================
    autoWithdraw($con, $user_id);
    
    $_SESSION['user_id'] = $user_id;
    $_SESSION['custom_id'] = $custom_id;
    unset($_SESSION['reg']);
    
    header("Location: dash.php?custom_id=" . $custom_id);
    exit;
} else {
    die("Registration failed: " . $stmt->error);
}

// =============================================
//  Commission Function (5 Levels)
// =============================================
function creditCommission($con, $user_id, $amount) {
    $planQuery = $con->query("SELECT * FROM donation_plans WHERE amount = $amount");
    if (!$planQuery || $planQuery->num_rows == 0) return false;
    $plan = $planQuery->fetch_assoc();
    
    $userQuery = $con->query("SELECT sponsor_id FROM users WHERE id = $user_id");
    if (!$userQuery || $userQuery->num_rows == 0) return false;
    $user = $userQuery->fetch_assoc();
    $sponsor_custom_id = $user['sponsor_id'];
    
    if (empty($sponsor_custom_id)) return false;
    
    $levels = [
        1 => $plan['sponsor_income'] ?? 0,
        2 => $plan['executive_income'] ?? 0,
        3 => $plan['manager_income'] ?? 0,
        4 => $plan['star_manager_income'] ?? 0,
        5 => $plan['star_director_income'] ?? 0
    ];
    
    $current_sponsor_custom_id = $sponsor_custom_id;
    $level = 1;
    $commissionCredited = false;
    
    while ($current_sponsor_custom_id && $level <= 5) {
        $income = $levels[$level] ?? 0;
        
        if ($income > 0) {
            $sponsorQuery = $con->query("SELECT id FROM users WHERE custom_id = '$current_sponsor_custom_id'");
            if ($sponsorQuery && $sponsorQuery->num_rows > 0) {
                $sponsorData = $sponsorQuery->fetch_assoc();
                $sponsor_id = $sponsorData['id'];
                
                $con->query("UPDATE users SET total_income = total_income + $income WHERE id = $sponsor_id");
                $con->query("INSERT INTO commissions (user_id, from_user_id, amount, level, created_at) 
                            VALUES ($sponsor_id, $user_id, $income, $level, NOW())");
                $commissionCredited = true;
                
                // =============================================
                //  FIX: Auto Withdrawal Check AFTER Commission Credit
                // =============================================
                autoWithdraw($con, $sponsor_id);
            }
        }
        
        $uplineQuery = $con->query("SELECT sponsor_id FROM users WHERE custom_id = '$current_sponsor_custom_id'");
        if ($uplineQuery && $uplineQuery->num_rows > 0) {
            $uplineData = $uplineQuery->fetch_assoc();
            $current_sponsor_custom_id = $uplineData['sponsor_id'];
        } else {
            $current_sponsor_custom_id = null;
        }
        $level++;
    }
    return $commissionCredited;
}

// =============================================
//  Auto Withdrawal Function
// =============================================
function autoWithdraw($con, $user_id) {
    // Get user details
    $userQuery = $con->query("SELECT total_income, name, custom_id FROM users WHERE id = $user_id");
    if (!$userQuery || $userQuery->num_rows == 0) {
        error_log("AutoWithdraw: User not found - ID: $user_id");
        return false;
    }
    $user = $userQuery->fetch_assoc();
    $balance = $user['total_income'] ?? 0;
    
    error_log("AutoWithdraw - User: " . $user['name'] . " | Balance: ₹$balance | Custom ID: " . $user['custom_id']);
    
    // ✅ Check if balance >= 500
    if ($balance < 500) {
        error_log("AutoWithdraw - Balance < 500 (Current: ₹$balance)");
        return false;
    }
    
    // ✅ Check if already pending withdrawal
    $checkQuery = $con->query("SELECT id FROM withdrawal_requests WHERE user_id = $user_id AND status = 'pending'");
    if ($checkQuery && $checkQuery->num_rows > 0) {
        error_log("AutoWithdraw - Pending request already exists");
        return false;
    }
    
    // ✅ Check direct referrals >= 2
    $refQuery = $con->query("SELECT COUNT(*) as count FROM users WHERE sponsor_id = '" . $user['custom_id'] . "'");
    $directReferrals = $refQuery->fetch_assoc()['count'] ?? 0;
    
    error_log("AutoWithdraw - Direct Referrals: $directReferrals");
    
    if ($directReferrals < 2) {
        error_log("AutoWithdraw - Direct referrals < 2 (Current: $directReferrals)");
        return false;
    }
    
    // ✅ Create auto withdrawal request
    $insert = $con->query("INSERT INTO withdrawal_requests (
        user_id, amount, status, is_auto, admin_remark, request_date
    ) VALUES (
        $user_id, $balance, 'pending', 1,
        'Auto generated - User has ₹$balance balance with $directReferrals direct referrals',
        NOW()
    )");
    
    if ($insert) {
        error_log("✅✅✅ Auto withdrawal triggered for user: " . $user['name'] . " (ID: $user_id) - Amount: ₹$balance");
        return true;
    } else {
        error_log("❌ AutoWithdraw - Failed: " . mysqli_error($con));
        return false;
    }
}
?>