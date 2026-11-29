<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
include("db.php");
session_start();


//  1. PHP - GET PLAN FROM URL (Add at TOP)
// ============================================= start Add 08_july_26
$selected_plan_from_url = isset($_GET['plan']) ? (float)$_GET['plan'] : 0;

// Validate plan amount
$valid_plans = [399, 599, 999];
if (!in_array($selected_plan_from_url, $valid_plans)) {
    $selected_plan_from_url = 0;
}

// ============================================= end Add 08_july_26






// Function to get default admin referral ID
function getDefaultReferral($con) {
    $result = $con->query("SELECT custom_id FROM users WHERE role = 'admin' LIMIT 1");
    if ($result && $row = $result->fetch_assoc()) {
        return $row['custom_id'];
    }
    return 'ADMIN001';
}

// Function to find placement position
function findPlacement($con, $parentId) {
    $queue = [$parentId];
    while (!empty($queue)) {
        $current = array_shift($queue);
        $children = $con->query("SELECT id FROM users WHERE parent_id = $current ORDER BY id ASC");
        if ($children->num_rows < 3) return $current;
        while ($child = $children->fetch_assoc()) $queue[] = $child['id'];
    }
    return $parentId;
}

$error = '';
$success = false;
$default_ref = getDefaultReferral($con);

if (isset($_POST['submit'])) {
    // Get form data
    $name = mysqli_real_escape_string($con, $_POST['fname']);
    $phone = mysqli_real_escape_string($con, $_POST['mobilenumber']);
    $email = mysqli_real_escape_string($con, $_POST['email']);
    $pass = $_POST['pass'];
    $address1 = mysqli_real_escape_string($con, $_POST['address1']);
    $address2 = mysqli_real_escape_string($con, $_POST['address2']);
    $city = mysqli_real_escape_string($con, $_POST['city']);
    $state = mysqli_real_escape_string($con, $_POST['state']);
    $pincode = mysqli_real_escape_string($con, $_POST['pin']);
    $gender = $_POST['gender'];
    $dob = mysqli_real_escape_string($con, $_POST['dob']); // ✅ NEW
    $refral_id = mysqli_real_escape_string($con, $_POST['refral_id']);
    $plan_amount = mysqli_real_escape_string($con, $_POST['plan_amount']);


  if (!empty($dob)) {
        $dob_date = new DateTime($dob);
        $today = new DateTime();
        $age = $today->diff($dob_date)->y;
        if ($age < 15) {
            $error = "You must be at least 15 years old to register!";
        }
    } else {
        $error = "Please enter your Date of Birth!";
    }
    // Check if plan amount is selected
    if (empty($plan_amount)) {
        $error = "Please select a donation plan!";
    } else {
        // Validate referral
        $refCheck = $con->query("SELECT id, name, custom_id FROM users WHERE custom_id = '$refral_id'");
        if (!$refCheck || $refCheck->num_rows == 0) {
            $error = "Invalid Referral ID!";
        } else {
            $refData = $refCheck->fetch_assoc();
            $sponsor_custom_id = $refData['custom_id'];

            // Handle image upload
            $imageData = '';
            if (isset($_FILES['fileToUpload']) && $_FILES['fileToUpload']['error'] == 0) {
                $allowed = ['jpg', 'jpeg', 'png', 'gif'];
                $ext = strtolower(pathinfo($_FILES['fileToUpload']['name'], PATHINFO_EXTENSION));
                if (in_array($ext, $allowed)) {
                    $newName = uniqid("IMG_", true) . "." . $ext;
                    $dir = "../userp/users_image/";
                    if (!is_dir($dir)) mkdir($dir, 0777, true);
                    $path = $dir . $newName;
                    if (move_uploaded_file($_FILES['fileToUpload']['tmp_name'], $path)) {
                        $imageData = "users_image/" . $newName;
                    }
                }
            }

            // Find placement
            $parent_id = findPlacement($con, $refData['id']);
            
            // Generate custom ID
            $custom_id = 'MST' . strtoupper(substr($name, 0, 2)) . rand(10000, 99999);
            
            // Store in session
            $_SESSION['reg'] = [
                'fname' => $name,
                'mobilenumber' => $phone,
                'email' => $email,
                'pass' => $pass,
                'address1' => $address1,
                'address2' => $address2,
                'city' => $city,
                'state' => $state,
                'pin' => $pincode,
                'gender' => $gender,
                  'dob' => $dob, // ✅ NEW
                'refral_id' => $refral_id,
                'plan_amount' => $plan_amount,
                'sponsor_custom_id' => $sponsor_custom_id,
                'parent_id' => $parent_id,
                'imageData' => $imageData,
                'custom_id' => $custom_id
            ];
            
            // Redirect to payment page
            header("Location: pay_now_test.php?custom_id=" . $custom_id);
            exit;
        }
    }
}
?>




<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>MST AI HELP - Registration</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        :root { --primary-color: #2c7a6e; }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            background: linear-gradient(135deg, #fff1eb 0%, #ace0f9 100%);
            font-family: 'Segoe UI', sans-serif;
            min-height: 100vh;
            padding: 20px;
        }
        .top-header {
            background: linear-gradient(135deg, #2c7a6e, #1a4d44);
            color: white;
            padding: 15px 20px;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.2);
            margin-bottom: 25px;
            text-align: center;
        }
        .top-header h3 { font-weight: 700; margin-bottom: 5px; letter-spacing: 1px; }
        .top-header p { margin: 0; opacity: 0.9; font-size: 14px; }
        .registration-card {
            background: white;
            border-radius: 16px;
            padding: 30px 25px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.1);
            max-width: 900px;
            margin: 0 auto;
        }
        .registration-card h2 {
            color: var(--primary-color);
            font-weight: 700;
            border-bottom: 3px solid var(--primary-color);
            padding-bottom: 12px;
            margin-bottom: 25px;
            font-size: 26px;
        }
        .form-label { font-weight: 600; color: #333; font-size: 14px; }
        .form-control, .form-select {
            border-radius: 8px;
            border: 2px solid #e0e0e0;
            padding: 10px 15px;
            transition: all 0.3s ease;
        }
        .form-control:focus, .form-select:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.2rem rgba(44, 122, 110, 0.25);
        }
        .plan-card {
            border: 2px solid #e0e0e0;
            border-radius: 12px;
            padding: 15px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
            height: 100%;
        }
        .plan-card:hover { transform: translateY(-3px); box-shadow: 0 8px 20px rgba(0,0,0,0.1); }
        .plan-card.selected {
            border-color: var(--primary-color);
            background: rgba(44, 122, 110, 0.08);
            box-shadow: 0 0 0 3px rgba(44, 122, 110, 0.2);
        }
        .plan-card .amount { font-size: 28px; font-weight: 700; color: var(--primary-color); }
        .plan-card .plan-name { font-weight: 600; color: #555; margin-top: 5px; }
        .plan-card .income { font-size: 13px; color: #666; margin-top: 8px; }
        .btn-primary {
            background: var(--primary-color);
            border: none;
            padding: 12px;
            font-weight: 700;
            border-radius: 8px;
            transition: all 0.3s ease;
        }
        .btn-primary:hover {
            background: #1a4d44;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(44, 122, 110, 0.3);
        }
        .password-toggle {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
            color: #666;
            z-index: 10;
        }
        .password-toggle:hover { color: var(--primary-color); }
        .referral-box {
            background: #f8f9fa;
            border-radius: 12px;
            padding: 15px;
            border-left: 4px solid var(--primary-color);
        }
        .error-message {
            background: #f8d7da;
            color: #721c24;
            padding: 12px 18px;
            border-radius: 8px;
            margin-bottom: 20px;
            border-left: 4px solid #dc3545;
        }
        .image-preview {
            max-width: 150px;
            max-height: 150px;
            border-radius: 8px;
            margin-top: 10px;
            border: 2px solid #e0e0e0;
            display: none;
        }
        @media (max-width: 768px) {
            .registration-card { padding: 20px 15px; }
            .registration-card h2 { font-size: 20px; }
            .top-header h3 { font-size: 18px; }
            .plan-card .amount { font-size: 22px; }
        }
        @media (max-width: 576px) {
            body { padding: 10px; }
            .registration-card { padding: 15px 12px; }
            .top-header { padding: 12px 15px; }
        }
    </style>
</head>
<body>

<div class="top-header">
    <h3><i class="bi bi-tree-fill me-2"></i>MST AI HELP</h3>
    <p>CIN: U00000DL2023NPL000000 | Email: info@mstaihelp.live</p>
    <p><small>Non-Profit Organization | Empowering Lives</small></p>
</div>

<div class="registration-card">
    <h2><i class="bi bi-person-plus me-2"></i>Registration Form</h2>
    
    <?php if ($error): ?>
        <div class="error-message"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    
    <form method="post" enctype="multipart/form-data" id="regForm">
        <!-- Personal Information -->
        <div class="row">
            <div class="col-md-6 mb-3">
                <label class="form-label">Full Name</label>
                <input type="text" class="form-control" name="fname" required>
            </div>
            <div class="col-md-6 mb-3">
                <label class="form-label">Mobile Number</label>
                <input type="tel" class="form-control" name="mobilenumber" required pattern="[6789][0-9]{9}">
            </div>
        </div>
        
        <div class="row">
            <div class="col-md-6 mb-3">
                <label class="form-label">Email</label>
                <input type="email" class="form-control" name="email">
            </div>
            <div class="col-md-6 mb-3 position-relative">
                <label class="form-label">Password</label>
                <input type="password" class="form-control" name="pass" id="password" required>
                <i class="bi bi-eye-slash password-toggle" id="togglePassword"></i>
            </div>
        </div>
        
        <!-- Address -->
        <div class="row">
            <div class="col-md-6 mb-3">
                <label class="form-label">Address Line 1</label>
                <input type="text" class="form-control" name="address1">
            </div>
            <div class="col-md-6 mb-3">
                <label class="form-label">Address Line 2</label>
                <input type="text" class="form-control" name="address2">
            </div>
        </div>
        
        <div class="row">
            <div class="col-md-4 mb-3">
                <label class="form-label">City</label>
                <input type="text" class="form-control" name="city">
            </div>
            <div class="col-md-4 mb-3">
                <label class="form-label">State</label>
                <input type="text" class="form-control" name="state">
            </div>
            <div class="col-md-4 mb-3">
                <label class="form-label">Pin Code</label>
                <input type="text" class="form-control" name="pin">
            </div>
        </div>
        <!-- Add this after Gender field or before Referral ID -->
<div class="col-md-6 mb-3">
    <label class="form-label"><i class="bi bi-calendar3 me-1"></i>Date of Birth <span class="text-danger">*</span></label>
    <input type="date" class="form-control" name="dob" id="dob" required 
           max="<?= date('Y-m-d', strtotime('-15 years')) ?>" 
           onchange="validateAge()">
    <small class="text-muted" id="ageMessage">You must be at least 15 years old</small>
    <div id="ageFeedback" class="mt-1"></div>
</div>
        <!-- Gender & Image -->
        <div class="row">
            <div class="col-md-6 mb-3">
                <label class="form-label">Gender</label><br>
                <div class="form-check form-check-inline">
                    <input type="radio" name="gender" value="male" id="male" class="form-check-input">
                    <label for="male" class="form-check-label">Male</label>
                </div>
                <div class="form-check form-check-inline">
                    <input type="radio" name="gender" value="female" id="female" class="form-check-input">
                    <label for="female" class="form-check-label">Female</label>
                </div>
            </div>
            <div class="col-md-6 mb-3">
                <label class="form-label">Profile Image</label>
                <input type="file" class="form-control" name="fileToUpload" accept="image/*" onchange="previewImage(this)">
                <img id="imagePreview" class="image-preview" alt="Preview">
            </div>
        </div>
        
        <!-- 3 Plans -->
       <!-- ============================================= -->
<!--  2. HTML - PLAN CARDS WITH AUTO SELECT -->
<!-- ============================================= -->
<div class="mb-3">
    <label class="form-label">Select Donation Plan <span class="text-danger">*</span></label>
    <div class="row g-3" id="planContainer">
        <?php
        $plans = $con->query("SELECT * FROM donation_plans WHERE is_active = 1 ORDER BY amount");
        if ($plans && $plans->num_rows > 0):
        while ($plan = $plans->fetch_assoc()):
            $isSelected = ($selected_plan_from_url == $plan['amount']) ? 'selected' : '';
        ?>
        <div class="col-md-4 col-sm-6">
            <div class="plan-card <?= $isSelected ? 'selected' : '' ?>" 
                 data-amount="<?= $plan['amount'] ?>" 
                 onclick="selectPlan(this)">
                <div class="amount">₹<?= number_format($plan['amount']) ?></div>
                <div class="plan-name"><?= $plan['plan_name'] ?></div>
                <div class="income">
                    <small>Income: ₹<?= number_format($plan['sponsor_income']) ?> - ₹<?= number_format($plan['total_possible']) ?></small>
                </div>
                <?php if ($isSelected): ?>
                <div class="mt-2">
                    <span class="badge bg-success"><i class="bi bi-check-circle"></i> Selected</span>
                </div>
                <?php endif; ?>
            </div>
        </div>
        <?php endwhile; else: ?>
        <div class="col-12">
            <div class="alert alert-warning">No plans available. Please contact admin.</div>
        </div>
        <?php endif; ?>
    </div>
    <input type="hidden" name="plan_amount" id="selectedPlan" value="<?= $selected_plan_from_url ?>">
    <small class="text-muted">Click on a plan to select it</small>
</div>
        <!-- Referral ID -->
        <div class="referral-box mb-3">
            <div class="row">
                <div class="col-md-8">
                    <label class="form-label">Referral ID <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" name="refral_id" id="txtRefralId" 
                           value="<?= htmlspecialchars($_GET['ref'] ?? $default_ref) ?>" 
                           required onkeyup="ShowRefral()">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Referral Name</label>
                    <input type="text" class="form-control" id="txtRefralName" readonly>
                </div>
            </div>
        </div>
        
        <button type="submit" class="btn btn-primary w-100" name="submit" onclick="return validateForm()">
            <i class="bi bi-check2-circle me-2"></i>Register Now
        </button>
        
        <div class="text-center mt-3">
            <a href="login.php" class="text-decoration-none text-muted">Already have account? Login</a>
        </div>
    </form>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.getElementById('togglePassword').addEventListener('click', function() {
    const password = document.getElementById('password');
    const type = password.getAttribute('type') === 'password' ? 'text' : 'password';
    password.setAttribute('type', type);
    this.classList.toggle('bi-eye');
    this.classList.toggle('bi-eye-slash');
});

function previewImage(input) {
    const preview = document.getElementById('imagePreview');
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            preview.src = e.target.result;
            preview.style.display = 'block';
        };
        reader.readAsDataURL(input.files[0]);
    }
}

function selectPlan(element) {
    document.querySelectorAll('.plan-card').forEach(card => {
        card.classList.remove('selected');
    });
    element.classList.add('selected');
    document.getElementById('selectedPlan').value = element.dataset.amount;
}

function validateForm() {
    const plan = document.getElementById('selectedPlan').value;
    if (!plan) {
        alert('Please select a donation plan!');
        return false;
    }
    
    const refId = document.getElementById('txtRefralId').value.trim();
    if (!refId) {
        alert('Please enter a valid Referral ID!');
        document.getElementById('txtRefralId').focus();
        return false;
    }
    
    const refName = document.getElementById('txtRefralName').value;
    if (!refName || refName === 'Not Found' || refName === '') {
        alert('Please enter a valid Referral ID!');
        return false;
    }
    
    return true;
}

function ShowRefral() {
    const refid = document.getElementById('txtRefralId').value.trim();
    if (refid.length < 4) {
        document.getElementById('txtRefralName').value = '';
        return;
    }
    
    fetch('get_user.php?refid=' + encodeURIComponent(refid))
        .then(response => response.json())
        .then(data => {
            if (data.status === 'success' && data.user) {
                document.getElementById('txtRefralName').value = data.user.name;
            } else {
                document.getElementById('txtRefralName').value = 'Not Found';
            }
        })
        .catch(error => {
            console.error('Error:', error);
            document.getElementById('txtRefralName').value = 'Error';
        });
}

document.addEventListener('DOMContentLoaded', function() {
    const params = new URLSearchParams(window.location.search);
    const ref = params.get('ref');
    if (ref) {
        document.getElementById('txtRefralId').value = ref;
        ShowRefral();
    }
});
</script>

<script>
    // =============================================
//  DOB AGE VALIDATION (Minimum 15 Years)
// =============================================
function validateAge() {
    const dobInput = document.getElementById('dob');
    const feedback = document.getElementById('ageFeedback');
    const message = document.getElementById('ageMessage');
    
    if (!dobInput.value) {
        feedback.innerHTML = '';
        message.style.color = '#888';
        return;
    }
    
    const dob = new Date(dobInput.value);
    const today = new Date();
    let age = today.getFullYear() - dob.getFullYear();
    const monthDiff = today.getMonth() - dob.getMonth();
    
    if (monthDiff < 0 || (monthDiff === 0 && today.getDate() < dob.getDate())) {
        age--;
    }
    
    if (age < 15) {
        feedback.innerHTML = '<span class="text-danger"><i class="bi bi-x-circle-fill me-1"></i> ❌ You must be at least 15 years old. Your age: ' + age + ' years</span>';
        message.style.color = '#dc3545';
        document.getElementById('dob').style.borderColor = '#dc3545';
        return false;
    } else {
        feedback.innerHTML = '<span class="text-success"><i class="bi bi-check-circle-fill me-1"></i> ✅ Age verified: ' + age + ' years</span>';
        message.style.color = '#28a745';
        document.getElementById('dob').style.borderColor = '#28a745';
        return true;
    }
}

// =============================================
//  UPDATE VALIDATE FORM FUNCTION
// =============================================
function validateForm() {
    // Existing validations...
    const plan = document.getElementById('selectedPlan').value;
    if (!plan) {
        alert('Please select a donation plan!');
        return false;
    }
    
    const refId = document.getElementById('txtRefralId').value.trim();
    if (!refId) {
        alert('Please enter a valid Referral ID!');
        document.getElementById('txtRefralId').focus();
        return false;
    }
    
    const refName = document.getElementById('txtRefralName').value;
    if (!refName || refName === 'Not Found' || refName === '') {
        alert('Please enter a valid Referral ID!');
        return false;
    }
    
    // =============================================
    //  NEW: DOB VALIDATION
    // =============================================
    const dob = document.getElementById('dob').value;
    if (!dob) {
        alert('Please enter your Date of Birth!');
        document.getElementById('dob').focus();
        return false;
    }
    
    // Check age using validateAge function
    if (!validateAge()) {
        alert('You must be at least 15 years old to register!');
        document.getElementById('dob').focus();
        return false;
    }
    
    return true;
}
</script>


<script>
// ============================================= start Add 08_july_26
//  3. JAVASCRIPT - AUTO SELECT PLAN FROM URL
// =============================================
document.addEventListener('DOMContentLoaded', function() {
    const urlParams = new URLSearchParams(window.location.search);
    const planFromUrl = urlParams.get('plan');
    
    if (planFromUrl) {
        document.querySelectorAll('.plan-card').forEach(card => {
            if (card.dataset.amount == planFromUrl) {
                document.querySelectorAll('.plan-card').forEach(c => {
                    c.classList.remove('selected');
                    const badge = c.querySelector('.badge');
                    if (badge) badge.remove();
                });
                card.classList.add('selected');
                document.getElementById('selectedPlan').value = planFromUrl;
                
                // Add selected badge
                const badge = document.createElement('div');
                badge.className = 'mt-2';
                badge.innerHTML = '<span class="badge bg-success"><i class="bi bi-check-circle"></i> Selected</span>';
                card.appendChild(badge);
            }
        });
    }
});

// =============================================
//  PLAN SELECTION FUNCTION
// =============================================
function selectPlan(element) {
    document.querySelectorAll('.plan-card').forEach(card => {
        card.classList.remove('selected');
        const badge = card.querySelector('.badge');
        if (badge) badge.remove();
    });
    
    element.classList.add('selected');
    
    const badge = document.createElement('div');
    badge.className = 'mt-2';
    badge.innerHTML = '<span class="badge bg-success"><i class="bi bi-check-circle"></i> Selected</span>';
    element.appendChild(badge);
    
    document.getElementById('selectedPlan').value = element.dataset.amount;
}

// ... rest of your existing JavaScript (validateAge, ShowRefral, etc.) ... end  Add 08_july_26
</script>
</body>
</html>

