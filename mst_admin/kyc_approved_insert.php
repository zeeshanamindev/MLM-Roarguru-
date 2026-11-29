<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}
include 'db.php';

if (isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $admin_id = $_SESSION['admin_id'];

    // Fetch from kyc_data
    $query = "SELECT * FROM kyc_data WHERE id = '$id'";
    $result = mysqli_query($con, $query);
    $data = mysqli_fetch_assoc($result);

    if ($data) {
        $user_id = $data['user_id'];
        $kyc_type = $data['kyc_type'] ?? 'aadhar';
        $aadhar_front = $data['aadhar_front'];
        $aadhar_back = $data['aadhar_back'];
        $pan_card = $data['pan_card'];
        $name = $data['name'];
        $bank_name = $data['bank_name'];
        $account_number = $data['account_number'];
        $ifsc_code = $data['ifsc_code'];

        // Insert into approved_kyc
        $insert = "INSERT INTO approved_kyc (user_id, kyc_type, aadhar_front, aadhar_back, pan_card, name, bank_name, account_number, ifsc_code, approved_by, approved_at) 
                   VALUES ('$user_id', '$kyc_type', '$aadhar_front', '$aadhar_back', '$pan_card', '$name', '$bank_name', '$account_number', '$ifsc_code', '$admin_id', NOW())";
        mysqli_query($con, $insert);

        // Delete from kyc_data
        mysqli_query($con, "DELETE FROM kyc_data WHERE id = '$id'");

        $_SESSION['success'] = "KYC approved successfully!";
        header("Location: kyc_approved.php");
        exit;
    } else {
        $_SESSION['error'] = "Invalid KYC ID!";
        header("Location: kyc.php");
        exit;
    }
} else {
    header("Location: kyc.php");
    exit;
}
?>