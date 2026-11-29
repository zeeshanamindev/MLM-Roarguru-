<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
include("db.php");
session_start();

header('Content-Type: application/json');

// Get input
$input = json_decode(file_get_contents('php://input'), true);
$custom_id = $input['custom_id'] ?? '';
$amount = $input['amount'] ?? 399;

// Get user data from session
$userData = $_SESSION['reg'] ?? [];

if (empty($userData) || empty($custom_id)) {
    echo json_encode([
        'status' => 'error',
        'message' => 'No user data found. Please register again.'
    ]);
    exit;
}

// Check if user already exists
$checkUser = $con->query("SELECT id FROM users WHERE custom_id = '$custom_id'");
if ($checkUser && $checkUser->num_rows > 0) {
    echo json_encode(['status' => 'success', 'message' => 'User already exists']);
    exit;
}

// ============ INSERT USER ============
$name = $userData['fname'] ?? '';
$phone = $userData['mobilenumber'] ?? '';
$email = $userData['email'] ?? '';
$pass = $userData['pass'] ?? '';
$plan_amount = $amount;
$address1 = $userData['address1'] ?? '';
$address2 = $userData['address2'] ?? '';
$city = $userData['city'] ?? '';
$state = $userData['state'] ?? '';
$pincode = $userData['pin'] ?? '';
$imageData = $userData['imageData'] ?? '';
$gender = $userData['gender'] ?? 'male';
$sponsor_custom_id = $userData['sponsor_custom_id'] ?? '';
$parent_id = $userData['parent_id'] ?? 0;

// Validate required fields
if (empty($name) || empty($phone) || empty($pass)) {
    echo json_encode([
        'status' => 'error',
        'message' => 'Missing required user data. Please register again.'
    ]);
    exit;
}

// Insert user
$stmt = $con->prepare("INSERT INTO users (name, phone, password, email, amount, address1, address2, city, state, pin, image, gender, custom_id, sponsor_id, parent_id, plan_amount, status, createdat) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'active', NOW())");

$stmt->bind_param("sssssssssssssssi", $name, $phone, $pass, $email, $plan_amount, $address1, $address2, $city, $state, $pincode, $imageData, $gender, $custom_id, $sponsor_custom_id, $parent_id, $plan_amount);

if ($stmt->execute()) {
    $user_id = $stmt->insert_id;
    
    // Record payment (Test mode)
    $con->query("INSERT INTO user_payments (user_id, plan_amount, payment_status, payment_date, transaction_id) VALUES ($user_id, $plan_amount, 'completed', NOW(), 'TEST_MODE_" . time() . "')");
    
    // Credit commission
    creditCommission($con, $user_id, $plan_amount);
    
    $_SESSION['user_id'] = $user_id;
    $_SESSION['custom_id'] = $custom_id;
    unset($_SESSION['reg']);
    
    echo json_encode(['status' => 'success', 'message' => 'Test registration successful']);
    exit;
} else {
    echo json_encode(['status' => 'error', 'message' => $stmt->error]);
}

// ===== Commission Function =====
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
    return true;
}


?>


