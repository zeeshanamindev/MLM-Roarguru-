<?php
include 'db.php';
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$custom_id = $_SESSION['custom_id'] ?? '';

// Get user details for header
$userQuery = $con->query("SELECT name, custom_id, plan_amount FROM users WHERE id = $user_id");
$userData = $userQuery->fetch_assoc();
$user_name = $userData['name'] ?? 'User';
$custom_id = $userData['custom_id'] ?? '';
$plan_amount = $userData['plan_amount'] ?? 0;

// =============================================
//  HANDLE KYC FORM SUBMISSION
// =============================================
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['submit'])) {
    
    $uploadDir = "kyc_images/";
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }

    // File Upload
    $aadhar_front = $aadhar_back = $pan_card = "";

    if (isset($_FILES['aadhar_front']) && $_FILES['aadhar_front']['error'] == 0) {
        $aadhar_front = $uploadDir . time() . '_' . basename($_FILES["aadhar_front"]["name"]);
        move_uploaded_file($_FILES["aadhar_front"]["tmp_name"], $aadhar_front);
    }

    if (isset($_FILES['aadhar_back']) && $_FILES['aadhar_back']['error'] == 0) {
        $aadhar_back = $uploadDir . time() . '_' . basename($_FILES["aadhar_back"]["name"]);
        move_uploaded_file($_FILES["aadhar_back"]["tmp_name"], $aadhar_back);
    }

    if (isset($_FILES['pan_card']) && $_FILES['pan_card']['error'] == 0) {
        $pan_card = $uploadDir . time() . '_' . basename($_FILES["pan_card"]["name"]);
        move_uploaded_file($_FILES["pan_card"]["tmp_name"], $pan_card);
    }

    $name           = mysqli_real_escape_string($con, $_POST['name'] ?? '');
    $bank_name      = mysqli_real_escape_string($con, $_POST['bank_name'] ?? '');
    $account_number = mysqli_real_escape_string($con, $_POST['account_number'] ?? '');
    $ifsc_code      = mysqli_real_escape_string($con, $_POST['ifsc_code'] ?? '');
    $kyc_type       = mysqli_real_escape_string($con, $_POST['kyc_type'] ?? '');

    if (empty($name) || empty($bank_name) || empty($account_number) || empty($ifsc_code) || empty($kyc_type)) {
        $error = "All fields are required!";
    } else {
        // Check if KYC already exists for this user
        $checkKyc = $con->query("SELECT id FROM kyc_data WHERE user_id = $user_id");
        if ($checkKyc && $checkKyc->num_rows > 0) {
            $error = "KYC already submitted! Please wait for verification.";
        } else {
            $insert = "INSERT INTO kyc_data (user_id, kyc_type, aadhar_front, aadhar_back, pan_card, name, bank_name, account_number, ifsc_code, status, submitted_at) 
                       VALUES ('$user_id', '$kyc_type', '$aadhar_front', '$aadhar_back', '$pan_card', '$name', '$bank_name', '$account_number', '$ifsc_code', 'pending', NOW())";

            $query = mysqli_query($con, $insert);

            if ($query) {
                $last_id = mysqli_insert_id($con);
                $_SESSION['success'] = "KYC submitted successfully!";
                header("Location: kyc_details.php?id=$last_id");
                exit();
            } else {
                $error = "Data not inserted: " . mysqli_error($con);
            }
        }
    }
}

// =============================================
//  CHECK KYC STATUS
// =============================================
$kycStatus = $con->query("SELECT * FROM kyc_data WHERE user_id = $user_id ORDER BY id DESC LIMIT 1");
$kycData = $kycStatus && $kycStatus->num_rows > 0 ? $kycStatus->fetch_assoc() : null;

// Plan name
function getPlanName($amount) {
    if ($amount == 399) return "Starter";
    elseif ($amount == 599) return "Bronze";
    elseif ($amount == 999) return "Silver";
    else return "Standard";
}
$plan_name = getPlanName($plan_amount);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>KYC - MST AI HELP</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f0f4f8;
            min-height: 100vh;
        }
        
        /* ===== MAIN CONTENT ===== */
        .main-content {
            margin-left: 260px;
            padding: 20px 30px;
            min-height: 100vh;
        }

        /* ===== TOP HEADER ===== */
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
            color: #1a4d44;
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

        /* ===== PLAN BADGE ===== */
        .plan-badge {
            display: inline-block;
            padding: 3px 12px;
            border-radius: 20px;
            font-weight: 700;
            font-size: 12px;
        }
        .plan-badge.Starter { background: #e8f0f0; color: #555; }
        .plan-badge.Bronze { background: #fff3cd; color: #856404; }
        .plan-badge.Silver { background: #d1ecf1; color: #0c5460; }

        /* ===== KYC CARD ===== */
        .kyc-card {
            background: white;
            border-radius: 16px;
            padding: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            max-width: 650px;
            margin: 0 auto;
        }
        .kyc-card h4 {
            color: #1a4d44;
            font-weight: 700;
            border-bottom: 3px solid #2c7a6e;
            padding-bottom: 12px;
            margin-bottom: 25px;
        }
        .form-control {
            border-radius: 8px;
            border: 2px solid #e0e0e0;
            padding: 10px 15px;
            transition: all 0.3s ease;
        }
        .form-control:focus {
            border-color: #2c7a6e;
            box-shadow: 0 0 0 0.2rem rgba(44, 122, 110, 0.25);
        }
        .form-label {
            font-weight: 600;
            font-size: 14px;
            color: #333;
        }
        .btn-submit {
            background: linear-gradient(135deg, #2c7a6e, #1a4d44);
            color: white;
            border: none;
            padding: 12px;
            border-radius: 8px;
            font-weight: 700;
            width: 100%;
            transition: all 0.3s ease;
        }
        .btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(44, 122, 110, 0.3);
            color: white;
        }
        .kyc-status-box {
            padding: 15px 20px;
            border-radius: 12px;
            text-align: center;
            margin-bottom: 20px;
        }
        .kyc-status-box.pending { background: #fff3cd; border: 2px solid #ffc107; color: #856404; }
        .kyc-status-box.approved { background: #d4edda; border: 2px solid #28a745; color: #155724; }
        .kyc-status-box.rejected { background: #f8d7da; border: 2px solid #dc3545; color: #721c24; }
        .kyc-status-box .icon { font-size: 48px; display: block; margin-bottom: 10px; }

        /* ===== FILE INPUT STYLING ===== */
        .file-input-wrapper {
            position: relative;
            overflow: hidden;
        }
        .file-input-wrapper input[type=file] {
            cursor: pointer;
        }
        .file-input-wrapper .file-name {
            font-size: 13px;
            color: #888;
            margin-top: 5px;
        }

        /* ===== RESPONSIVE ===== */
        @media (max-width: 992px) {
            .main-content {
                margin-left: 70px;
                padding: 15px;
            }
        }

        @media (max-width: 576px) {
            .main-content {
                padding: 10px;
            }
            .kyc-card {
                padding: 20px;
            }
            .top-header {
                padding: 10px 15px;
            }
            .top-header .left h4 {
                font-size: 16px;
            }
        }

        /* Scrollbar */
        .sidebar::-webkit-scrollbar { width: 4px; }
        .sidebar::-webkit-scrollbar-thumb { background: #4ecdc4; border-radius: 10px; }
    </style>
</head>
<body>

<!-- ===== SIDEBAR ===== -->
<?php include 'user_sidebar.php'; ?>

<!-- ===== MAIN CONTENT ===== -->
<div class="main-content">

    <!-- ===== TOP HEADER ===== -->
    <div class="top-header">
        <div class="left">
            <h4><i class="bi bi-shield-check me-2"></i>KYC Verification</h4>
            <small>
                <i class="bi bi-person-badge me-1"></i>
                <?= htmlspecialchars($custom_id) ?>
                <span class="plan-badge <?= $plan_name ?> ms-2">
                    <?= $plan_name ?> Plan
                </span>
                <span class="badge bg-success ms-1">Active</span>
            </small>
        </div>
        <div class="right">
            <span class="text-muted small"><?= date('d M Y, h:i A') ?></span>
            <a href="logout.php" class="logout-btn" title="Logout">
                <i class="bi bi-box-arrow-right"></i>
            </a>
        </div>
    </div>

    <!-- ===== KYC CARD ===== -->
    <div class="kyc-card">

        <!-- ============================================= -->
        <!--  KYC STATUS DISPLAY -->
        <!-- ============================================= -->
        <?php if ($kycData): ?>
            <?php 
                $statusClass = $kycData['status'];
                $statusIcon = $statusClass == 'pending' ? '⏳' : ($statusClass == 'approved' ? '✅' : '❌');
                $statusMsg = $statusClass == 'pending' ? 'Your KYC is under review.' : ($statusClass == 'approved' ? 'Your KYC is verified!' : 'Your KYC was rejected. Please submit again.');
            ?>
            <div class="kyc-status-box <?= $statusClass ?>">
                <span class="icon"><?= $statusIcon ?></span>
                <h5><?= ucfirst($statusClass) ?></h5>
                <p class="mb-0"><?= $statusMsg ?></p>
                <?php if ($statusClass == 'pending'): ?>
                    <small class="text-muted">Submitted on: <?= date('d M Y, h:i A', strtotime($kycData['submitted_at'])) ?></small>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <!-- ============================================= -->
        <!--  SUCCESS/ERROR MESSAGES -->
        <!-- ============================================= -->
        <?php if (isset($error)): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <i class="bi bi-exclamation-triangle-fill me-2"></i>
                <?= $error ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <i class="bi bi-check-circle-fill me-2"></i>
                <?= $_SESSION['success']; unset($_SESSION['success']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- ============================================= -->
        <!--  KYC FORM (Only if not submitted or rejected) -->
        <!-- ============================================= -->
        <?php if (!$kycData || $kycData['status'] == 'rejected'): ?>
        <h4><i class="bi bi-file-earmark-text me-2"></i>KYC Form</h4>

        <form action="" method="POST" enctype="multipart/form-data">

            <!-- KYC Type -->
            <div class="mb-3">
                <label class="form-label">Select KYC Type <span class="text-danger">*</span></label>
                <div>
                    <input class="form-check-input" type="radio" name="kyc_type" id="aadhar" value="aadhar" onclick="toggleFileInputs()" required>
                    <label class="form-check-label me-3" for="aadhar">Aadhar Card</label>
                    <input class="form-check-input" type="radio" name="kyc_type" id="pan" value="pan" onclick="toggleFileInputs()">
                    <label class="form-check-label" for="pan">Pan Card</label>
                </div>
            </div>

          <!-- ============================================= -->
<!-- 🔴 KYC FORM - WITH IMAGE SIZE VALIDATION -->
<!-- ============================================= -->

<!-- Aadhar Fields -->
<div id="aadhar-fields" class="hidden2">
    <div class="mb-3">
        <label class="form-label">Aadhar Front <span class="text-danger">*</span></label>
        <input type="file" class="form-control" id="aadhar_front" name="aadhar_front" accept="image/*" onchange="validateImageSize(this, 200)">
        <div class="file-name" id="aadhar_front_name">No file chosen</div>
        <small class="text-muted">Max size: 200 KB (JPEG, PNG only)</small>
    </div>
    <div class="mb-3">
        <label class="form-label">Aadhar Back <span class="text-danger">*</span></label>
        <input type="file" class="form-control" id="aadhar_back" name="aadhar_back" accept="image/*" onchange="validateImageSize(this, 200)">
        <div class="file-name" id="aadhar_back_name">No file chosen</div>
        <small class="text-muted">Max size: 200 KB (JPEG, PNG only)</small>
    </div>
</div>

<!-- Pan Fields -->
<div id="pan-fields" class="hidden2">
    <div class="mb-3">
        <label class="form-label">Pan Card <span class="text-danger">*</span></label>
        <input type="file" class="form-control" id="pan_card" name="pan_card" accept="image/*" onchange="validateImageSize(this, 200)">
        <div class="file-name" id="pan_card_name">No file chosen</div>
        <small class="text-muted">Max size: 200 KB (JPEG, PNG only)</small>
    </div>
</div>

<!-- Passbook Photo -->
<div class="mb-3">
    <label class="form-label"><i class="bi bi-image me-1"></i>Passbook / Bank Photo <span class="text-danger">*</span></label>
    <input type="file" class="form-control" name="passbook_photo" id="passbook_photo" accept="image/*" required onchange="previewPassbook(this)">
    <div class="file-name" id="passbook_photo_name">No file chosen</div>
    <img id="passbookPreview" class="image-preview mt-2" alt="Passbook Preview" style="max-width: 150px; max-height: 150px; border-radius: 8px; border: 2px solid #e0e0e0; display: none;">
    <small class="text-muted">Upload a clear photo of your passbook or bank statement (Max: 200 KB)</small>
</div>
            <!-- Personal Details -->
            <div class="mb-3">
                <label class="form-label">Full Name <span class="text-danger">*</span></label>
                <input type="text" class="form-control" name="name" placeholder="Enter your full name" required>
            </div>

            <!-- Bank Details -->
            <div class="mb-3">
                <label class="form-label">Bank Name <span class="text-danger">*</span></label>
                <input type="text" class="form-control" name="bank_name" placeholder="Enter your bank name" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Account Number <span class="text-danger">*</span></label>
                <input type="text" class="form-control" name="account_number" placeholder="Enter your account number" required>
            </div>
            <div class="mb-3">
                <label class="form-label">IFSC Code <span class="text-danger">*</span></label>
                <input type="text" class="form-control" name="ifsc_code" placeholder="Enter your IFSC code" required>
            </div>

            <button type="submit" name="submit" class="btn-submit">
                <i class="bi bi-send me-2"></i>Submit KYC
            </button>
        </form>
        <?php else: ?>
            <div class="text-center py-3">
                <i class="bi bi-check-circle text-success" style="font-size: 48px;"></i>
                <h5 class="mt-2">KYC Already Submitted</h5>
                <p class="text-muted">Your KYC is currently <strong><?= ucfirst($kycData['status']) ?></strong>.</p>
                <a href="kyc_details.php?id=<?= $kycData['id'] ?>" class="btn btn-outline-primary mt-2">
                    <i class="bi bi-eye me-1"></i>View KYC Details
                </a>
            </div>
        <?php endif; ?>

    </div>

    <!-- ===== FOOTER ===== -->
    <div class="text-center text-muted small mt-4 pt-3 border-top">
        &copy; <?= date('Y') ?> MST AI HELP. All rights reserved.
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
// =============================================
// 🔴 IMAGE SIZE VALIDATION - Max 200KB
// =============================================
function validateImageSize(input, maxSizeKB = 200) {
    const maxSizeBytes = maxSizeKB * 1024; // 200KB = 204800 bytes
    
    if (input.files && input.files[0]) {
        const fileSize = input.files[0].size; // in bytes
        
        // 🔴 Check file size
        if (fileSize > maxSizeBytes) {
            const sizeInKB = (fileSize / 1024).toFixed(2);
            alert(`❌ File size (${sizeInKB} KB) exceeds the maximum limit of ${maxSizeKB} KB!\nPlease compress or upload a smaller image.`);
            
            // Clear the input
            input.value = '';
            
            // Update file name display
            const nameDisplay = document.getElementById(input.id + '_name');
            if (nameDisplay) {
                nameDisplay.textContent = 'No file chosen';
            }
            
            // Hide preview if exists
            const preview = document.getElementById('passbookPreview');
            if (preview) {
                preview.style.display = 'none';
            }
            
            return false;
        }
        
        // ✅ Show file name with size
        const nameDisplay = document.getElementById(input.id + '_name');
        if (nameDisplay) {
            nameDisplay.textContent = input.files[0].name + ' (' + (fileSize / 1024).toFixed(2) + ' KB)';
        }
        
        return true;
    }
    return true;
}

// =============================================
// 🔴 PASSBOOK PREVIEW WITH VALIDATION
// =============================================
function previewPassbook(input) {
    // First validate size
    if (!validateImageSize(input, 200)) {
        return;
    }
    
    const preview = document.getElementById('passbookPreview');
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            preview.src = e.target.result;
            preview.style.display = 'block';
        };
        reader.readAsDataURL(input.files[0]);
    } else {
        preview.style.display = 'none';
    }
}

// =============================================
// 🔴 APPLY VALIDATION TO ALL FILE INPUTS
// =============================================
document.addEventListener('DOMContentLoaded', function() {
    // Aadhar Front
    const aadharFront = document.getElementById('aadhar_front');
    if (aadharFront) {
        aadharFront.addEventListener('change', function() {
            validateImageSize(this, 200);
        });
    }
    
    // Aadhar Back
    const aadharBack = document.getElementById('aadhar_back');
    if (aadharBack) {
        aadharBack.addEventListener('change', function() {
            validateImageSize(this, 200);
        });
    }
    
    // PAN Card
    const panCard = document.getElementById('pan_card');
    if (panCard) {
        panCard.addEventListener('change', function() {
            validateImageSize(this, 200);
        });
    }
});

// =============================================
// 🔴 TOGGLE FILE INPUTS (Aadhar/PAN)
// =============================================
function toggleFileInputs() {
    const aadhar = document.getElementById('aadhar');
    const pan = document.getElementById('pan');
    const aadharFields = document.getElementById('aadhar-fields');
    const panFields = document.getElementById('pan-fields');

    const aadharFront = document.getElementById('aadhar_front');
    const aadharBack = document.getElementById('aadhar_back');
    const panCard = document.getElementById('pan_card');

    if (aadhar.checked) {
        aadharFields.classList.remove('hidden2');
        panFields.classList.add('hidden2');

        aadharFront.required = true;
        aadharBack.required = true;
        panCard.required = false;
    } else if (pan.checked) {
        panFields.classList.remove('hidden2');
        aadharFields.classList.add('hidden2');

        panCard.required = true;
        aadharFront.required = false;
        aadharBack.required = false;
    }
}
</script>
<script>
// =============================================
//  TOGGLE KYC TYPE FIELDS
// =============================================
function toggleFileInputs() {
    const aadhar = document.getElementById('aadhar');
    const pan = document.getElementById('pan');
    const aadharFields = document.getElementById('aadhar-fields');
    const panFields = document.getElementById('pan-fields');

    const aadharFront = document.getElementById('aadhar_front');
    const aadharBack = document.getElementById('aadhar_back');
    const panCard = document.getElementById('pan_card');

    if (aadhar.checked) {
        aadharFields.classList.remove('hidden2');
        panFields.classList.add('hidden2');

        aadharFront.required = true;
        aadharBack.required = true;
        panCard.required = false;
    } else if (pan.checked) {
        panFields.classList.remove('hidden2');
        aadharFields.classList.add('hidden2');

        panCard.required = true;
        aadharFront.required = false;
        aadharBack.required = false;
    }
}

// =============================================
//  FILE INPUT NAME DISPLAY
// =============================================
document.querySelectorAll('input[type="file"]').forEach(input => {
    input.addEventListener('change', function() {
        const fileName = this.files[0] ? this.files[0].name : 'No file chosen';
        const nameDisplay = this.id + '_name';
        const display = document.getElementById(nameDisplay);
        if (display) {
            display.textContent = fileName;
        }
    });
});

// Init: Hide both sections initially
document.addEventListener('DOMContentLoaded', function() {
    document.getElementById('aadhar-fields').classList.add('hidden2');
    document.getElementById('pan-fields').classList.add('hidden2');
});
</script>

<style>
.hidden2 {
    display: none !important;
}
.file-name {
    font-size: 13px;
    color: #888;
    margin-top: 4px;
}
</style>

</body>
</html>