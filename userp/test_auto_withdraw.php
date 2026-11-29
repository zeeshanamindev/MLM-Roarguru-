<?php
include 'db.php';
session_start();

// Get latest user with balance >= 500
$userQuery = $con->query("
    SELECT u.id, u.name, u.custom_id, u.total_income,
           (SELECT COUNT(*) FROM users WHERE sponsor_id = u.custom_id) as direct_referrals
    FROM users u
    WHERE u.total_income >= 500
    AND u.role != 'admin'
    ORDER BY u.id DESC
    LIMIT 1
");

if ($userQuery && $userQuery->num_rows > 0) {
    $user = $userQuery->fetch_assoc();
    
    echo "<h3>User Found:</h3>";
    echo "ID: " . $user['id'] . "<br>";
    echo "Name: " . $user['name'] . "<br>";
    echo "Custom ID: " . $user['custom_id'] . "<br>";
    echo "Balance: ₹" . $user['total_income'] . "<br>";
    echo "Direct Referrals: " . $user['direct_referrals'] . "<br>";
    
    if ($user['total_income'] >= 500 && $user['direct_referrals'] >= 2) {
        echo "<br>✅ Conditions met! Creating auto withdrawal...<br>";
        
        // Create auto withdrawal
        $insert = $con->query("INSERT INTO withdrawal_requests (
            user_id, amount, status, is_auto, admin_remark, request_date
        ) VALUES (
            " . $user['id'] . ",
            " . $user['total_income'] . ",
            'pending',
            1,
            'MANUAL TEST - User has ₹" . $user['total_income'] . " balance with " . $user['direct_referrals'] . " direct referrals',
            NOW()
        )");
        
        if ($insert) {
            echo "✅ Auto withdrawal created successfully!";
        } else {
            echo "❌ Failed: " . mysqli_error($con);
        }
    } else {
        echo "<br>❌ Conditions not met!";
        if ($user['total_income'] < 500) echo "<br>- Balance: ₹" . $user['total_income'] . " (need ₹500)";
        if ($user['direct_referrals'] < 2) echo "<br>- Direct Referrals: " . $user['direct_referrals'] . " (need 2)";
    }
} else {
    echo "❌ No user found with balance >= 500";
}
?>