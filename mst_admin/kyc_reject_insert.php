<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}
include 'db.php';

if (isset($_POST['submit'])) {
    $id = (int)$_POST['reject_id'];
    $reason = mysqli_real_escape_string($con, $_POST['reason']);
    $admin_id = $_SESSION['admin_id'];

    // Fetch original data
    $query = mysqli_query($con, "SELECT * FROM kyc_data WHERE id = '$id'");
    $data = mysqli_fetch_assoc($query);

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

        // Insert into rejected_kyc
        $insert = "INSERT INTO rejected_kyc (user_id, kyc_type, aadhar_front, aadhar_back, pan_card, name, bank_name, account_number, ifsc_code, reason, rejected_by, rejected_at) 
                   VALUES ('$user_id', '$kyc_type', '$aadhar_front', '$aadhar_back', '$pan_card', '$name', '$bank_name', '$account_number', '$ifsc_code', '$reason', '$admin_id', NOW())";
        mysqli_query($con, $insert);

        // Delete from original table
        mysqli_query($con, "DELETE FROM kyc_data WHERE id = '$id'");

        $_SESSION['success'] = "KYC rejected successfully!";
        header("Location: kyc_rejected.php");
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