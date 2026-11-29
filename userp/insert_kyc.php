<?php
include 'db.php';
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    die("User not logged in or session expired.");
}

$user_id = $_SESSION['user_id'];

$uploadDir = "kyc_images/";
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0777, true);
}

// =============================================
//  FILE UPLOADS
// =============================================
$aadhar_front = $aadhar_back = $pan_card = $passbook_photo = "";

// Aadhar Front
if (isset($_FILES['aadhar_front']) && $_FILES['aadhar_front']['error'] == 0) {
    $ext = pathinfo($_FILES['aadhar_front']['name'], PATHINFO_EXTENSION);
    $aadhar_front = $uploadDir . time() . '_aadhar_front.' . $ext;
    move_uploaded_file($_FILES['aadhar_front']['tmp_name'], $aadhar_front);
}

// Aadhar Back
if (isset($_FILES['aadhar_back']) && $_FILES['aadhar_back']['error'] == 0) {
    $ext = pathinfo($_FILES['aadhar_back']['name'], PATHINFO_EXTENSION);
    $aadhar_back = $uploadDir . time() . '_aadhar_back.' . $ext;
    move_uploaded_file($_FILES['aadhar_back']['tmp_name'], $aadhar_back);
}

// PAN Card
if (isset($_FILES['pan_card']) && $_FILES['pan_card']['error'] == 0) {
    $ext = pathinfo($_FILES['pan_card']['name'], PATHINFO_EXTENSION);
    $pan_card = $uploadDir . time() . '_pan_card.' . $ext;
    move_uploaded_file($_FILES['pan_card']['tmp_name'], $pan_card);
}

// ✅ Passbook Photo
if (isset($_FILES['passbook_photo']) && $_FILES['passbook_photo']['error'] == 0) {
    $ext = pathinfo($_FILES['passbook_photo']['name'], PATHINFO_EXTENSION);
    $passbook_photo = $uploadDir . time() . '_passbook.' . $ext;
    move_uploaded_file($_FILES['passbook_photo']['tmp_name'], $passbook_photo);
}

// =============================================
//  GET FORM DATA
// =============================================
$name           = $_POST['name'] ?? '';
$bank_name      = $_POST['bank_name'] ?? '';
$account_number = $_POST['account_number'] ?? '';
$ifsc_code      = $_POST['ifsc_code'] ?? '';
$kyc_type       = $_POST['kyc_type'] ?? 'aadhar';

// =============================================
//  VALIDATION
// =============================================
if (empty($name) || empty($bank_name) || empty($account_number) || empty($ifsc_code)) {
    die("All fields are required.");
}

// =============================================
//  INSERT QUERY - FIXED
// =============================================
$insert = "INSERT INTO kyc_data (
    user_id, 
    kyc_type,
    aadhar_front, 
    aadhar_back, 
    pan_card, 
    passbook_photo, 
    name, 
    bank_name, 
    account_number, 
    ifsc_code,
    status,
    submitted_at
) VALUES (
    '$user_id', 
    '$kyc_type',
    '$aadhar_front', 
    '$aadhar_back', 
    '$pan_card', 
    '$passbook_photo', 
    '$name', 
    '$bank_name', 
    '$account_number', 
    '$ifsc_code',
    'pending',
    NOW()
)";

$query = mysqli_query($con, $insert);

if ($query) {
    $last_id = mysqli_insert_id($con); 
    header("Location: kyc_details.php?id=$last_id");
    exit();
} else {
    echo "<script>alert('Data not inserted: " . mysqli_error($con) . "');</script>";
}
?>