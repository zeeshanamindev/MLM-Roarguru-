<?php
// Start session and enable error reporting
session_start();
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Include DB connection
include 'db.php';

// Check if user is logged in (via session or URL parameter)
if (!isset($_SESSION['user_id']) && !isset($_GET['custom_id'])) {
    header("Location: login.php");
    exit;
}

// Get user ID from session or URL
if (isset($_GET['custom_id'])) {
    $custom_id_param = $_GET['custom_id'];
    $userQuery = $con->query("SELECT id FROM users WHERE custom_id = '$custom_id_param'");
    if ($userQuery && $userQuery->num_rows > 0) {
        $userData = $userQuery->fetch_assoc();
        $_SESSION['user_id'] = $userData['id'];
        $_SESSION['custom_id'] = $custom_id_param;
    }
}

$userId = $_SESSION['user_id'] ?? 0;

// Fetch user info
$query = "SELECT id, name AS user_name, email, phone, custom_id, image, plan_amount, total_income, level, sponsor_id, parent_id, status, createdat FROM users WHERE id = ?";
$stmt = $con->prepare($query);
$stmt->bind_param("i", $userId);
$stmt->execute();
$result = $stmt->get_result();

if (!$result || $result->num_rows === 0) {
    header("Location: login.php");
    exit;
}

$row = $result->fetch_assoc();
$user_id    = $row['id'];
$user_name  = $row['user_name'];
$user_email = $row['email'];
$user_phone = $row['phone'];
$custom_id  = $row['custom_id'];
$plan_amount = $row['plan_amount'] ?? 0;
$total_income = $row['total_income'] ?? 0;
$user_level = $row['level'] ?? 1;
$sponsor_id = $row['sponsor_id'] ?? '';
$parent_id = $row['parent_id'] ?? 0;
$status = $row['status'] ?? 'active';
$createdat = $row['createdat'] ?? date('Y-m-d');

// ============= GET PLAN DETAILS =============
$planDetails = $con->query("SELECT * FROM donation_plans WHERE amount = $plan_amount");
$planData = $planDetails && $planDetails->num_rows > 0 ? $planDetails->fetch_assoc() : null;

// ============= LEVEL INCOME =============
$levelIncome = [];
$totalLevelIncome = 0;
for ($i = 1; $i <= 5; $i++) {
    $queryLevel = "SELECT SUM(amount) AS level_total FROM commissions WHERE user_id = ? AND level = ?";
    $stmtLevel = $con->prepare($queryLevel);
    $stmtLevel->bind_param("ii", $user_id, $i);
    $stmtLevel->execute();
    $resultLevel = $stmtLevel->get_result();
    $levelRow = $resultLevel->fetch_assoc();
    $levelIncome[$i] = $levelRow['level_total'] ?? 0;
    $totalLevelIncome += $levelIncome[$i];
}

// ============= DIRECT REFERRALS =============
$queryDirect = "SELECT COUNT(*) AS total FROM users WHERE sponsor_id = ?";
$stmtDirect = $con->prepare($queryDirect);
$stmtDirect->bind_param("s", $custom_id);
$stmtDirect->execute();
$resultDirect = $stmtDirect->get_result();
$rowDirect = $resultDirect->fetch_assoc();
$direct_referrals = $rowDirect['total'] ?? 0;

// =============================================
//  LOGIC 1: Check Direct Referrals (Minimum 2)
//  LOGIC 2: Check Withdrawal Eligibility
// =============================================
$canWithdraw = ($direct_referrals >= 2 && $total_income >= 500);

// =============================================
//  CHECK AUTO WITHDRAWAL STATUS
// =============================================
$autoWithdrawQuery = $con->query("SELECT * FROM withdrawal_requests WHERE user_id = $user_id AND status = 'pending' AND is_auto = 1");
$autoWithdraw = ($autoWithdrawQuery && $autoWithdrawQuery->num_rows > 0);

// ============= TOTAL TEAM =============
function countTotalTeam($con, $user_id) {
    $queue = [$user_id];
    $visited = [];
    $count = 0;
    
    while (!empty($queue)) {
        $current = array_shift($queue);
        if (in_array($current, $visited)) continue;
        $visited[] = $current;
        
        $stmt = $con->prepare("SELECT id FROM users WHERE parent_id = ?");
        $stmt->bind_param("i", $current);
        $stmt->execute();
        $result = $stmt->get_result();
        
        while ($row = $result->fetch_assoc()) {
            if ($row['id'] != $current) {
                $queue[] = $row['id'];
                $count++;
            }
        }
    }
    return $count;
}
$total_team = countTotalTeam($con, $user_id);

// ============= TOTAL WITHDRAWAL =============
$queryWithdrawal = "SELECT SUM(amount) AS total_withdrawal FROM withdrawal_requests WHERE user_id = ? AND status IN ('approved', 'completed')";
$stmtW = $con->prepare($queryWithdrawal);
$stmtW->bind_param("i", $user_id);
$stmtW->execute();
$resultW = $stmtW->get_result();
$withdrawRow = $resultW->fetch_assoc();
$total_withdrawal = $withdrawRow['total_withdrawal'] ?? 0;

// ============= WALLET BALANCE =============
$wallet_balance = $total_income - $total_withdrawal;

// ============= IMAGE =============
$user_image = $row['image'] ?? '';
if ($user_image && !str_contains($user_image, 'users_image/')) {
    $user_image = 'users_image/' . $user_image;
}
$img_path_web = file_exists(__DIR__ . '/' . $user_image) && !empty($user_image)
    ? $user_image
    : 'users_image/default.png';

// ============= PLAN NAME =============
function getPlanName($amount) {
    if ($amount == 399) return "Starter";
    elseif ($amount == 599) return "Bronze";
    elseif ($amount == 999) return "Silver";
    else return "Standard";
}
$plan_name = getPlanName($plan_amount);

// ============= LEVEL NAMES =============
$levelNames = ['Sponsor', 'Executive', 'Manager', 'Star Manager', 'Star Director'];
$levelMembers = [1, 2, 4, 8, 16];
$levelAmounts = [
    1 => $planData['sponsor_income'] ?? 0,
    2 => $planData['executive_income'] ?? 0,
    3 => $planData['manager_income'] ?? 0,
    4 => $planData['star_manager_income'] ?? 0,
    5 => $planData['star_director_income'] ?? 0
];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>MST AI HELP - Dashboard</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
</head>
 <style>
        /* ===== RESET & BASE ===== */
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f0f4f8;
            min-height: 100vh;
        }
        
        /* ===== SIDEBAR ===== */
    
        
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
        .top-header .right .profile-img {
            width: 45px;
            height: 45px;
            border-radius: 50%;
            border: 2px solid #2c7a6e;
            object-fit: cover;
        }
        .top-header .right .logout-btn {
            color: #dc3545;
            font-size: 20px;
            transition: 0.3s;
        }
        .top-header .right .logout-btn:hover {
            transform: scale(1.1);
        }
        
        /* ===== CARDS ===== */
        .stat-card {
            background: white;
            border-radius: 16px;
            padding: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            transition: all 0.3s ease;
            border-left: 4px solid #2c7a6e;
            height: 100%;
        }
        .stat-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.1);
        }
        .stat-card .icon {
            font-size: 28px;
            color: #2c7a6e;
            margin-bottom: 10px;
        }
        .stat-card .label {
            font-size: 13px;
            color: #888;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .stat-card .value {
            font-size: 28px;
            font-weight: 800;
            color: #1a4d44;
            margin: 5px 0;
        }
        .stat-card .sub {
            font-size: 13px;
            color: #666;
        }
        
        /* Color variants */
        .stat-card.green { border-left-color: #28a745; }
        .stat-card.orange { border-left-color: #fd7e14; }
        .stat-card.purple { border-left-color: #6f42c1; }
        .stat-card.red { border-left-color: #dc3545; }
        .stat-card.blue { border-left-color: #007bff; }
        .stat-card.teal { border-left-color: #20c997; }
        
        /* ===== LEVEL BOXES ===== */
        .level-box {
            background: white;
            border-radius: 12px;
            padding: 15px;
            text-align: center;
            border: 2px solid #e8f0f0;
            transition: all 0.3s ease;
        }
        .level-box:hover {
            border-color: #2c7a6e;
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(44,122,110,0.15);
        }
        .level-box .level-num {
            font-size: 14px;
            font-weight: 700;
            color: #2c7a6e;
        }
        .level-box .level-income {
            font-size: 20px;
            font-weight: 700;
            color: #1a4d44;
        }
        .level-box .level-members {
            font-size: 12px;
            color: #888;
        }
        
        /* ===== PLAN BADGE ===== */
        .plan-badge {
            display: inline-block;
            padding: 5px 15px;
            border-radius: 20px;
            font-weight: 700;
            font-size: 13px;
        }
        .plan-badge.silver { background: #e8f0f0; color: #555; }
        .plan-badge.gold { background: #fff3cd; color: #856404; }
        .plan-badge.platinum { background: #d1ecf1; color: #0c5460; }
        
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
            .top-header {
                padding: 12px 15px;
            }
            .top-header .left h4 {
                font-size: 16px;
            }
            .stat-card .value {
                font-size: 20px;
            }
        }
        
        /* Scrollbar */
        .sidebar::-webkit-scrollbar { width: 4px; }
        .sidebar::-webkit-scrollbar-thumb { background: #4ecdc4; border-radius: 10px; }
    </style>
<body>

<!-- ===== SIDEBAR ===== -->

<?php include 'user_sidebar.php'; ?>

<!-- ===== MAIN CONTENT ===== -->
<div class="main-content">

    <!-- ===== TOP HEADER ===== -->
    <div class="top-header">
        <div class="left">
            <h4>Welcome, <?= htmlspecialchars($user_name) ?>!</h4>
            <small>
                <i class="bi bi-person-badge me-1"></i>
                <?= htmlspecialchars($custom_id) ?>
                <span class="plan-badge <?= strtolower($plan_name) ?> ms-2">
                    <?= $plan_name ?>
                </span>
                <span class="badge bg-<?= $status == 'active' ? 'success' : 'danger' ?> ms-1">
                    <?= ucfirst($status) ?>
                </span>
            </small>
        </div>
        <div class="right">
            <span class="text-muted small"><?= date('d M Y, h:i A') ?></span>
            <img src="<?= htmlspecialchars($img_path_web) ?>" alt="Profile" class="profile-img">
            <a href="logout.php" class="logout-btn" title="Logout">
                <i class="bi bi-box-arrow-right"></i>
            </a>
        </div>
    </div>

    <!-- ===== PLAN INFO ===== -->
    <div class="row g-3 mb-4">
        <div class="col-md-12">
            <div class="stat-card text-center" style="border-left-color: #4ecdc4; background: linear-gradient(135deg, #f8fffe, #e8f8f5);">
                <div class="row align-items-center">
                    <div class="col-md-6 text-md-start">
                        <span class="label">Your Donation Plan</span>
                        <h3 class="value" style="font-size: 32px;">₹<?= number_format($plan_amount) ?></h3>
                        <span class="plan-badge <?= strtolower($plan_name) ?>"><?= $plan_name ?> Plan</span>
                    </div>
                    <div class="col-md-6 text-md-end">
                        <small class="text-muted d-block">Total Possible Income</small>
                        <h4 class="text-success">₹<?= number_format($planData['total_possible'] ?? 0) ?></h4>
                        <small>Level <?= $planData['level'] ?? 1 ?> Plan</small>
                    </div>
                </div>
            </div>
        </div>
    </div>

<?php
// =============================================
//  BOOKS DATA (As per plan) - FIXED
// =============================================

// ✅ FORCE CONVERT TO INTEGER
$plan_amount = (int)$row['plan_amount'];

//  DEBUG: Log plan amount
error_log("Plan Amount (int): " . $plan_amount);

$books_data = [
    399 => [
        ['name' => 'AI Basics', 'file' => '../images/AI Basics.pdf', 'icon' => 'bi-file-pdf', 'color' => 'danger'],
    ],
    599 => [
        ['name' => 'AI Basics', 'file' => '../images/AI Basics.pdf', 'icon' => 'bi-file-pdf', 'color' => 'danger'],
        ['name' => 'AI Automation', 'file' => '../images/AI Automation.pdf', 'icon' => 'bi-file-pdf', 'color' => 'warning'],
    ],
    999 => [
        ['name' => 'AI Basics', 'file' => '../images/AI Basics.pdf', 'icon' => 'bi-file-pdf', 'color' => 'danger'],
        ['name' => 'AI Automation', 'file' => '../images/AI Automation.pdf', 'icon' => 'bi-file-pdf', 'color' => 'warning'],
        ['name' => 'AI Mastery', 'file' => '../images/AI Mastery.pdf', 'icon' => 'bi-file-pdf', 'color' => 'success'],
    ]
];

// ✅ FIX: Check if key exists
$user_books = [];
if (array_key_exists($plan_amount, $books_data)) {
    $user_books = $books_data[$plan_amount];
} else {
    //  DEBUG: If not found, show all books for debugging
    error_log("Plan $plan_amount not found in books_data. Available keys: " . implode(', ', array_keys($books_data)));
    
    // ✅ FALLBACK: Show all books if plan not found
    $user_books = $books_data[999] ?? [];
}

$book_count = count($user_books);
?>

<!-- ============================================= -->
<!--  DEBUG: Show Plan Amount -->
<!-- ============================================= -->
<div class="alert alert-info small">
    <strong>Debug:</strong> Your Plan: ₹<?= number_format($plan_amount) ?> | Books Found: <?= $book_count ?>
    <?php if ($book_count == 0): ?>
    <br>
    <strong>Available Plans:</strong> <?= implode(', ', array_keys($books_data)) ?>
    <?php endif; ?>
</div>

<!-- ============================================= -->
<!--  BOOKS SECTION - IFRAME PDF VIEWER -->
<!-- ============================================= -->

<div class="row g-3 mt-4 pb-3">
    <div class="col-12">
        <div class="stat-card">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="mb-0">
                    <i class="bi bi-book text-success me-2"></i>
                    Your Books
                    <span class="badge bg-primary ms-2"><?= $book_count ?> Books</span>
                </h5>
                <?php if ($plan_amount < 999): ?>
                <small class="text-muted">
                    <i class="bi bi-arrow-up-circle me-1"></i>
                    <a href="plan.php" class="text-decoration-none">Upgrade to unlock more</a>
                </small>
                <?php endif; ?>
            </div>
            
            <?php if ($book_count > 0): ?>
            <div class="row g-3">
                <?php foreach ($user_books as $index => $book): 
                    $file_path = $book['file'];
                ?>
                <div class="col-md-4 col-6">
                    <div class="book-card-dash">
                        <div class="book-icon text-<?= $book['color'] ?>">
                            <i class="bi <?= $book['icon'] ?>" style="font-size: 40px;"></i>
                        </div>
                        <h6 class="book-title-dash"><?= $book['name'] ?></h6>
                        <p class="book-desc-dash">Book <?= $index + 1 ?> of <?= $book_count ?></p>
                        <?php if (file_exists($file_path)): ?>
                        <button class="btn btn-sm btn-primary" onclick="openPDFModal('<?= $file_path ?>', '<?= $book['name'] ?>')">
                            <i class="bi bi-eye me-1"></i> Read Now
                        </button>
                        <?php else: ?>
                        <span class="text-danger small">File not found</span>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php else: ?>
            <div class="text-center py-3">
                <i class="bi bi-book display-4 d-block mb-2 text-muted"></i>
                <p class="text-muted">No books available for your plan.</p>
                <a href="plan.php" class="btn btn-sm btn-primary">Upgrade Plan →</a>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- ============================================= -->
<!--  PDF VIEWER MODAL (Iframe) -->
<!-- ============================================= -->
<div class="modal fade" id="pdfModal" tabindex="-1" data-bs-backdrop="static">
    <div class="modal-dialog modal-fullscreen">
        <div class="modal-content">
            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title">
                    <i class="bi bi-book me-2"></i> <span id="pdfModalTitle">Reading Book</span>
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" onclick="closePDFModal()"></button>
            </div>
            <div class="modal-body p-0" style="background: #f0f0f0; height: 100vh;">
                <iframe id="pdfIframe" src="" width="100%" height="100%" style="border: none;"></iframe>
            </div>
            <div class="modal-footer bg-light">
                <span class="text-muted small">
                    <i class="bi bi-info-circle me-1"></i> Read only mode - Download disabled
                </span>
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal" onclick="closePDFModal()">
                    <i class="bi bi-x-circle me-1"></i> Close
                </button>
            </div>
        </div>
    </div>
</div>

<script>
// =============================================
//  OPEN PDF IN MODAL (Read Only)
// =============================================
function openPDFModal(pdfUrl, bookName) {
    document.getElementById('pdfModalTitle').textContent = 'Reading: ' + bookName;
    document.getElementById('pdfIframe').src = pdfUrl + '#toolbar=0&navpanes=0';
    
    var modal = new bootstrap.Modal(document.getElementById('pdfModal'));
    modal.show();
}

// =============================================
//  CLOSE PDF MODAL
// =============================================
function closePDFModal() {
    document.getElementById('pdfIframe').src = '';
}

// =============================================
//  DISABLE RIGHT CLICK & DOWNLOAD
// =============================================
document.addEventListener('contextmenu', function(e) {
    if (e.target.closest('#pdfModal') || e.target.closest('.book-card-dash')) {
        e.preventDefault();
        alert('📖 Download is disabled. You can only read online.');
        return false;
    }
});

document.addEventListener('keydown', function(e) {
    if ((e.ctrlKey || e.metaKey) && (e.key === 's' || e.key === 'p')) {
        var modal = document.getElementById('pdfModal');
        if (modal && modal.classList.contains('show')) {
            e.preventDefault();
            alert('📖 Download/Print is disabled.');
            return false;
        }
    }
});
</script>

<style>
/* ✅ Hide scrollbar on embed */
#pdfModal .modal-body::-webkit-scrollbar {
    display: none;
}
</style>









<style>
.book-card-dash {
    background: #f8f9fa;
    border-radius: 12px;
    padding: 20px 15px;
    text-align: center;
    border: 1px solid #e8f0f0;
    transition: all 0.3s ease;
    height: 100%;
}
.book-card-dash:hover {
    transform: translateY(-5px);
    box-shadow: 0 8px 25px rgba(0,0,0,0.08);
    border-color: #2c7a6e;
}
.book-card-dash .book-icon {
    width: 60px;
    height: 60px;
    background: rgba(0,0,0,0.05);
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 10px;
}
.book-card-dash .book-title-dash {
    font-weight: 700;
    font-size: 14px;
    color: #1a4d44;
    margin-bottom: 4px;
}
.book-card-dash .book-desc-dash {
    font-size: 12px;
    color: #888;
    margin-bottom: 10px;
}
.book-card-dash .btn {
    border-radius: 20px;
    font-size: 12px;
    padding: 4px 16px;
}
</style>













<?php
// =============================================
//  GET KYC STATUS FROM ALL TABLES (User Dashboard)
// =============================================

$kyc_status = 'not_submitted';
$kyc_data = [];

// Step 1: Check in approved_kyc (Approved)
$approvedQuery = $con->query("SELECT id, bank_name, account_number, ifsc_code, name FROM approved_kyc WHERE user_id = $user_id");
if ($approvedQuery && $approvedQuery->num_rows > 0) {
    $kyc_status = 'approved';
    $kyc_data = $approvedQuery->fetch_assoc();
} else {
    // Step 2: Check in kyc_data (Pending)
    $pendingQuery = $con->query("SELECT id, status FROM kyc_data WHERE user_id = $user_id AND status = 'pending'");
    if ($pendingQuery && $pendingQuery->num_rows > 0) {
        $kyc_status = 'pending';
        $kyc_data = $pendingQuery->fetch_assoc();
    } else {
        // Step 3: Check in rejected_kyc (Rejected)
        $rejectedQuery = $con->query("SELECT id, reason FROM rejected_kyc WHERE user_id = $user_id");
        if ($rejectedQuery && $rejectedQuery->num_rows > 0) {
            $kyc_status = 'rejected';
            $kyc_data = $rejectedQuery->fetch_assoc();
        }
        // else: not_submitted (default)
    }
}

// =============================================
//  CHECK AUTO WITHDRAWAL STATUS
// =============================================
$autoWithdrawQuery = $con->query("SELECT * FROM withdrawal_requests WHERE user_id = $user_id AND status = 'pending' AND is_auto = 1");
$autoWithdraw = ($autoWithdrawQuery && $autoWithdrawQuery->num_rows > 0);

// =============================================
//  CHECK ELIGIBILITY (KYC + Balance + Referrals)
// =============================================
$isEligible = ($total_income >= 500 && $direct_referrals >= 2 && $kyc_status == 'approved');
?>
<!-- ============================================= -->
<!--  KYC STATUS ALERT - User Dashboard -->
<!-- ============================================= -->
<?php if ($kyc_status != 'approved'): ?>
<div class="row mb-3">
    <div class="col-12">
        <div class="alert alert-<?= $kyc_status == 'pending' ? 'warning' : ($kyc_status == 'rejected' ? 'danger' : 'warning') ?> alert-dismissible fade show">
            <i class="bi bi-shield-exclamation me-2"></i>
            <strong>
                <?php if ($kyc_status == 'not_submitted'): ?>
                    ⚠️ KYC Not Submitted!
                <?php elseif ($kyc_status == 'pending'): ?>
                    ⏳ KYC Pending Verification!
                <?php elseif ($kyc_status == 'rejected'): ?>
                    ❌ KYC Rejected!
                <?php endif; ?>
            </strong>
            <br>
            <?php if ($kyc_status == 'not_submitted'): ?>
                <span class="text-muted">Please complete your KYC to enable auto withdrawal.</span>
                <a href="kyc_addUser.php" class="btn btn-sm btn-primary ms-2">Submit KYC Now</a>
            <?php elseif ($kyc_status == 'pending'): ?>
                <span class="text-muted">Your KYC is under review. You will be notified once approved.</span>
                <span class="badge bg-warning text-dark ms-2">⏳ Pending Verification</span>
            <?php elseif ($kyc_status == 'rejected'): ?>
                <span class="text-muted">Your KYC was rejected. Please re-submit with correct documents.</span>
                <?php if (!empty($kyc_data['reason'])): ?>
                    <br><small class="text-danger">Reason: <?= htmlspecialchars($kyc_data['reason']) ?></small>
                <?php endif; ?>
                <a href="kyc_addUser.php" class="btn btn-sm btn-danger ms-2">Re-submit KYC</a>
            <?php endif; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    </div>
</div>
<?php endif; ?>















    
    <!-- ===== STATS CARDS ===== -->
    <div class="row g-3 mb-4">
        <div class="col-lg-3 col-md-6">
            <div class="stat-card green">
                <div class="icon"><i class="bi bi-people"></i></div>
                <div class="label">Total Team</div>
                <div class="value"><?= number_format($total_team) ?></div>
                <div class="sub"><i class="bi bi-person-plus"></i> Direct: <?= $direct_referrals ?></div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6">
            <div class="stat-card orange">
                <div class="icon"><i class="bi bi-coin"></i></div>
                <div class="label">Total Income</div>
                <div class="value">₹<?= number_format($total_income) ?></div>
                <div class="sub"><i class="bi bi-arrow-up-circle"></i> All time</div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6">
            <div class="stat-card red">
                <div class="icon"><i class="bi bi-arrow-down-circle"></i></div>
                <div class="label">Total Withdrawn</div>
                <div class="value">₹<?= number_format($total_withdrawal) ?></div>
                <div class="sub"><i class="bi bi-clock"></i> All time</div>
            </div>
        </div>
        <!-- <div class="col-lg-3 col-md-6">
            <div class="stat-card purple">
                <div class="icon"><i class="bi bi-wallet2"></i></div>
                <div class="label">Wallet Balance</div>
                <div class="value">₹<?= number_format($wallet_balance) ?></div>
                <div class="sub">
                    <?php if ($canWithdraw): ?>
                        <a href="withdraw2.php" class="text-decoration-none text-success">✅ Withdraw Now →</a>
                    <?php else: ?>
                        <span class="text-danger">🔒 Withdraw Locked</span>
                    <?php endif; ?>
                </div>
            </div>
        </div> -->
        <!-- ===== REPLACE WALLET BALANCE CARD WITH AUTO WITHDRAW STATUS ===== -->
         
<!-- ============================================= -->
<!--  AUTO WITHDRAWAL STATUS CARD -->
<!-- ============================================= -->
<div class="col-lg-3 col-md-6">
    <div class="stat-card purple">
        <div class="icon"><i class="bi bi-robot"></i></div>
        <div class="label">Auto Withdrawal</div>
        <div class="value" style="font-size: 18px;">
            <?php if ($autoWithdraw): ?>
                <span class="text-warning">⏳ Pending</span>
            <?php elseif ($kyc_status != 'approved'): ?>
                <span class="text-danger">🔒 KYC <?= ucfirst($kyc_status) ?></span>
            <?php elseif ($isEligible): ?>
                <span class="text-success">✅ Eligible</span>
            <?php else: ?>
                <span class="text-danger">❌ Not Eligible</span>
            <?php endif; ?>
        </div>
        <div class="sub">
            <?php if ($kyc_status != 'approved'): ?>
                <i class="bi bi-shield-exclamation text-danger"></i> 
                <?php if ($kyc_status == 'not_submitted'): ?>
                    Complete KYC first
                <?php elseif ($kyc_status == 'pending'): ?>
                    KYC under review
                <?php elseif ($kyc_status == 'rejected'): ?>
                    KYC rejected - Re-submit
                <?php endif; ?>
            <?php elseif ($total_income < 500): ?>
                <i class="bi bi-coin text-danger"></i> Need ₹<?= number_format(500 - $total_income) ?> more
            <?php elseif ($direct_referrals < 2): ?>
                <i class="bi bi-people text-danger"></i> Need <?= 2 - $direct_referrals ?> more referrals
            <?php elseif ($autoWithdraw): ?>
                <i class="bi bi-clock text-warning"></i> Request pending with admin
            <?php else: ?>
                <i class="bi bi-check-circle text-success"></i> Auto withdraw on ₹500
            <?php endif; ?>
        </div>
    </div>
</div>
        <!-- ============================================= -->
        <!--  NEW: WITHDRAWAL STATUS CARD -->
        <!-- ============================================= -->
        <!-- <div class="col-lg-3 col-md-6">
            <div class="stat-card" style="border-left-color: <?= $canWithdraw ? '#28a745' : '#dc3545' ?>;">
                <div class="icon"><i class="bi bi-cash-coin"></i></div>
                <div class="label">Withdrawal Status</div>
                <div class="value" style="font-size: 20px;">
                    <?php if ($canWithdraw): ?>
                        <span class="text-success">✅ Eligible</span>
                    <?php else: ?>
                        <span class="text-danger">❌ Locked</span>
                    <?php endif; ?>
                </div>
                <div class="sub">
                    <?php if (!$canWithdraw): ?>
                        <?php if ($direct_referrals < 2): ?>
                            <i class="bi bi-people text-danger"></i> Need <?= 2 - $direct_referrals ?> more referrals
                            <br>
                        <?php endif; ?>
                        <?php if ($total_income < 500): ?>
                            <i class="bi bi-coin text-danger"></i> Need ₹<?= number_format(500 - $total_income) ?> more
                        <?php endif; ?>
                    <?php else: ?>
                        <i class="bi bi-check-circle text-success"></i> You can withdraw
                    <?php endif; ?>
                </div>
            </div>
        </div> -->
    </div>

    <!-- ============================================= -->
    <!--  AUTO WITHDRAWAL STATUS ALERT -->
    <!-- ============================================= -->
    <?php if ($autoWithdraw): ?>
    <div class="row mb-3">
        <div class="col-12">
            <div class="alert alert-info alert-dismissible fade show">
                <i class="bi bi-robot me-2"></i>
                <strong>Auto Withdrawal Pending!</strong>
                Your withdrawal request has been automatically sent to admin for approval.
                <a href="with_history.php" class="alert-link">View Status →</a>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- ===== LEVEL INCOME DISPLAY (5 LEVELS) ===== -->
    <div class="row g-3 mb-4">
        <div class="col-12">
            <div class="stat-card">
                <h5 class="mb-3"><i class="bi bi-layers text-success me-2"></i>Level-wise Income</h5>
                <div class="row g-3">
                    <?php for ($i = 1; $i <= 5; $i++): ?>
                    <div class="col-md-2 col-6">
                        <div class="level-box">
                            <div class="level-num"><?= $levelNames[$i-1] ?></div>
                            <div class="level-income">₹<?= number_format($levelIncome[$i] ?? 0) ?></div>
                            <div class="level-members">
                                <i class="bi bi-people"></i> <?= $levelMembers[$i-1] ?> members
                                <br>
                                <small>₹<?= number_format($levelAmounts[$i] ?? 0) ?> each</small>
                            </div>
                        </div>
                    </div>
                    <?php endfor; ?>
                </div>
                <div class="text-end mt-3">
                    <strong>Total Level Income: ₹<?= number_format($totalLevelIncome) ?></strong>
                </div>
            </div>
        </div>
    </div>

    <!-- ===== QUICK LINKS ===== -->
    <div class="row g-3">
        <div class="col-md-3 col-6">
            <a href="tree.php" class="text-decoration-none">
                <div class="stat-card text-center" style="border-left-color: #6f42c1;">
                    <div class="icon" style="color: #6f42c1;"><i class="bi bi-diagram-3"></i></div>
                    <div class="label">Genealogy Tree</div>
                </div>
            </a>
        </div>
        <div class="col-md-3 col-6">
            <a href="team.php" class="text-decoration-none">
                <div class="stat-card text-center" style="border-left-color: #fd7e14;">
                    <div class="icon" style="color: #fd7e14;"><i class="bi bi-people"></i></div>
                    <div class="label">My Team</div>
                </div>
            </a>
        </div>
        <div class="col-md-3 col-6">
            <a href="income_report.php" class="text-decoration-none">
                <div class="stat-card text-center" style="border-left-color: #20c997;">
                    <div class="icon" style="color: #20c997;"><i class="bi bi-graph-up"></i></div>
                    <div class="label">Income Report</div>
                </div>
            </a>
        </div>
        <div class="col-md-3 col-6">
            <?php if ($canWithdraw): ?>
            <a href="withdraw2.php" class="text-decoration-none">
                <div class="stat-card text-center" style="border-left-color: #28a745;">
                    <div class="icon" style="color: #28a745;"><i class="bi bi-cash-coin"></i></div>
                    <div class="label">Withdraw ✅</div>
                </div>
            </a>
            <?php else: ?>
            <div class="stat-card text-center" style="border-left-color: #dc3545; opacity: 0.6;">
                <div class="icon" style="color: #dc3545;"><i class="bi bi-lock"></i></div>
                <div class="label">Withdraw Locked 🔒</div>
                <div class="sub">
                    <?php if ($direct_referrals < 2): ?>
                        Need <?= 2 - $direct_referrals ?> more referrals
                    <?php elseif ($total_income < 500): ?>
                        Need ₹<?= number_format(500 - $total_income) ?> more
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- ===== FOOTER ===== -->
    <div class="text-center text-muted small mt-4 pt-3 border-top">
        &copy; <?= date('Y') ?> MST AI HELP. All rights reserved. | 
        <a href="#" class="text-muted">Privacy Policy</a> | 
        <a href="#" class="text-muted">Terms</a>
    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>