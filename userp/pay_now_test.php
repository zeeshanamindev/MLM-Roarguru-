<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
include("db.php");
session_start();



// =============================================
// 🔧 TEST MODE - TRUE = Bina payment ke kaam karega
// 🔧 TEST MODE - FALSE = Razorpay payment ke saath
// =============================================
$TEST_MODE = true; // 👈 true for testing, false for live

// Check if user data exists in session
if (!isset($_SESSION['reg']) || empty($_SESSION['reg'])) {
    header("Location: register.php");
    exit;
}

// Get user data from session
$userData = $_SESSION['reg'];
$plan_amount = $userData['plan_amount'] ?? 399;
$custom_id = $userData['custom_id'] ?? '';

// Razorpay API Keys
$api_key = "rzp_test_TAuAbgWFp5Eio6"; // Your Razorpay Key ID
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>MST AI HELP - Payment</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://checkout.razorpay.com/v1/checkout.js"></script>
    <style>
        :root { --primary-color: #2c7a6e; }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            background: linear-gradient(135deg, #fff1eb 0%, #ace0f9 100%);
            font-family: 'Segoe UI', sans-serif;
            min-height: 100vh;
            padding: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .payment-card {
            background: white;
            border-radius: 20px;
            padding: 35px 30px;
            box-shadow: 0 15px 50px rgba(0,0,0,0.15);
            max-width: 550px;
            width: 100%;
            margin: 0 auto;
            position: relative;
            overflow: hidden;
        }
        .payment-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 6px;
            background: linear-gradient(90deg, #2c7a6e, #4ecdc4, #2c7a6e);
        }
        .test-badge {
            position: absolute;
            top: 15px;
            right: 15px;
            background: #ff6b6b;
            color: white;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 700;
            z-index: 10;
        }
        .test-badge.live { background: #28a745; }
        .payment-header { text-align: center; margin-bottom: 30px; }
        .payment-header .logo-icon {
            width: 70px;
            height: 70px;
            background: linear-gradient(135deg, #2c7a6e, #1a4d44);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 15px;
            color: white;
            font-size: 30px;
        }
        .payment-header h3 { color: #1a4d44; font-weight: 700; margin-bottom: 5px; }
        .payment-header p { color: #666; font-size: 14px; }
        .info-box {
            background: #f8f9fa;
            border-radius: 12px;
            padding: 18px 20px;
            margin-bottom: 20px;
            border-left: 4px solid var(--primary-color);
        }
        .info-box .label { color: #888; font-size: 12px; text-transform: uppercase; font-weight: 600; }
        .info-box .value { color: #333; font-size: 16px; font-weight: 600; margin-top: 2px; }
        .amount-box {
            background: linear-gradient(135deg, #2c7a6e, #1a4d44);
            border-radius: 16px;
            padding: 25px;
            text-align: center;
            margin: 25px 0;
            color: white;
        }
        .amount-box .label { font-size: 14px; opacity: 0.8; text-transform: uppercase; letter-spacing: 1px; }
        .amount-box .amount { font-size: 48px; font-weight: 800; margin: 5px 0; }
        .amount-box .sub-text { font-size: 13px; opacity: 0.7; }
        .plan-details {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
            margin: 20px 0;
        }
        .plan-detail-item {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 12px;
            text-align: center;
        }
        .plan-detail-item .icon { color: var(--primary-color); font-size: 20px; }
        .plan-detail-item .title { font-size: 11px; color: #888; text-transform: uppercase; margin-top: 3px; }
        .plan-detail-item .value { font-size: 15px; font-weight: 600; color: #333; }
        .btn-pay {
            width: 100%;
            padding: 14px;
            background: linear-gradient(135deg, #2c7a6e, #1a4d44);
            color: white;
            border: none;
            border-radius: 12px;
            font-size: 18px;
            font-weight: 700;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }
        .btn-pay:hover { transform: translateY(-2px); box-shadow: 0 8px 25px rgba(44, 122, 110, 0.4); color: white; }
        .btn-pay i { font-size: 20px; }
        .btn-test {
            width: 100%;
            padding: 14px;
            background: linear-gradient(135deg, #ff6b6b, #ee5a24);
            color: white;
            border: none;
            border-radius: 12px;
            font-size: 18px;
            font-weight: 700;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            margin-top: 10px;
        }
        .btn-test:hover { transform: translateY(-2px); box-shadow: 0 8px 25px rgba(238, 90, 36, 0.4); color: white; }
        .back-link { text-align: center; margin-top: 20px; }
        .back-link a { color: #888; text-decoration: none; font-size: 14px; transition: color 0.3s; }
        .back-link a:hover { color: var(--primary-color); }
        .razorpay-brand { text-align: center; margin-top: 15px; font-size: 12px; color: #aaa; }
        @media (max-width: 576px) {
            .payment-card { padding: 25px 18px; }
            .amount-box .amount { font-size: 36px; }
            .plan-details { grid-template-columns: 1fr 1fr; }
            .payment-header h3 { font-size: 20px; }
        }
    </style>
</head>
<body>

<div class="payment-card">
    <!-- TEST MODE BADGE -->
    <?php if ($TEST_MODE): ?>
        <div class="test-badge"><i class="bi bi-bug me-1"></i> TEST MODE</div>
    <?php else: ?>
        <div class="test-badge live"><i class="bi bi-check-circle me-1"></i> LIVE</div>
    <?php endif; ?>
    
    <!-- Header -->
    <div class="payment-header">
        <div class="logo-icon"><i class="bi bi-tree-fill"></i></div>
        <h3>MST AI HELP</h3>
        <p>Complete your registration payment</p>
    </div>
    
    <!-- User Information -->
    <div class="info-box">
        <div class="row">
            <div class="col-6">
                <div class="label">Full Name</div>
                <div class="value"><?= htmlspecialchars($userData['fname'] ?? '') ?></div>
            </div>
            <div class="col-6">
                <div class="label">Mobile Number</div>
                <div class="value"><?= htmlspecialchars($userData['mobilenumber'] ?? '') ?></div>
            </div>
        </div>
    </div>
    
    <!-- Plan Details -->
    <div class="plan-details">
        <div class="plan-detail-item">
            <div class="icon"><i class="bi bi-coin"></i></div>
            <div class="title">Plan Amount</div>
            <div class="value">₹<?= number_format($plan_amount) ?></div>
        </div>
        <div class="plan-detail-item">
            <div class="icon"><i class="bi bi-gift"></i></div>
            <div class="title">Plan Type</div>
            <div class="value">
                <?php 
                if ($plan_amount == 399) echo "Starter";
                elseif ($plan_amount == 599) echo "Bronze";
                elseif ($plan_amount == 999) echo "Silver";
                else echo "Standard";
                ?>
            </div>
        </div>
    </div>
    
    <!-- Amount Box -->
    <div class="amount-box">
        <div class="label">Total Payable Amount</div>
        <div class="amount">₹<?= number_format($plan_amount) ?></div>
        <div class="sub-text">
            <i class="bi bi-lock-fill me-1"></i>
            <?php if ($TEST_MODE): ?>
                🔧 TEST MODE - No actual payment
            <?php else: ?>
                Secure payment via Razorpay
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Hidden Fields -->
    <input type="hidden" id="pay_amount" value="<?= $plan_amount ?>">
    <input type="hidden" id="user_name" value="<?= htmlspecialchars($userData['fname'] ?? '') ?>">
    <input type="hidden" id="user_phone" value="<?= htmlspecialchars($userData['mobilenumber'] ?? '') ?>">
    <input type="hidden" id="user_email" value="<?= htmlspecialchars($userData['email'] ?? '') ?>">
    <input type="hidden" id="custom_id" value="<?= htmlspecialchars($custom_id) ?>">
    
    <!-- TEST MODE BUTTON -->
    <?php if ($TEST_MODE): ?>
        <button type="button" class="btn-test" onclick="testRegister()">
            <i class="bi bi-bug"></i> TEST: Register Without Payment
        </button>
        <small class="text-muted d-block text-center mt-2">
            <i class="bi bi-info-circle"></i> Test mode - No payment required
        </small>
    <?php endif; ?>
    
    <!-- LIVE PAYMENT BUTTON -->
    <button type="button" class="btn-pay" onclick="payNow()">
        <i class="bi bi-shield-check"></i> Pay ₹<?= number_format($plan_amount) ?> & Register
    </button>
    
    <!-- Back Link -->
    <div class="back-link">
        <a href="register.php?ref=<?= htmlspecialchars($userData['refral_id'] ?? '') ?>">
            <i class="bi bi-arrow-left me-1"></i>Go back to registration
        </a>
    </div>
    
    <div class="razorpay-brand">
        <span>Secured by </span>
        <i class="bi bi-shield-fill-check" style="color: #2c7a6e;"></i> Razorpay
    </div>
</div>

<!-- Payment Success Modal -->
<div class="modal fade" id="paymentModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content text-center">
            <div class="modal-header border-0">
                <h5 class="modal-title w-100"><i class="bi bi-check-circle-fill" style="color: #28a745; font-size: 24px;"></i></h5>
            </div>
            <div class="modal-body">
                <h4>Payment Successful!</h4>
                <p class="text-muted">Your registration is complete. Redirecting to dashboard...</p>
                <div class="spinner-border text-success mt-2" role="status">
                    <span class="visually-hidden">Loading...</span>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Test Mode Loading Modal -->
<div class="modal fade" id="testModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content text-center">
            <div class="modal-header border-0">
                <h5 class="modal-title w-100"><i class="bi bi-bug" style="color: #ff6b6b; font-size: 24px;"></i></h5>
            </div>
            <div class="modal-body">
                <h4>Test Registration!</h4>
                <p class="text-muted">Creating test account without payment...</p>
                <div class="spinner-border text-danger mt-2" role="status">
                    <span class="visually-hidden">Loading...</span>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

<script>
// =============================================
// 🔧 TEST MODE FUNCTION - Bina payment ke
// =============================================
function testRegister() {
    const name = document.getElementById('user_name').value;
    const contact = document.getElementById('user_phone').value;
    const customId = document.getElementById('custom_id').value;
    const amount = document.getElementById('pay_amount').value;
    
    if (!name || !contact) {
        alert('Please complete registration first!');
        window.location.href = 'register.php';
        return;
    }
    
    // Show test modal
    const testModal = new bootstrap.Modal(document.getElementById('testModal'));
    testModal.show();
    
    // Call test registration API
    fetch('test_register_ajax.php', {
        method: 'POST',
        body: JSON.stringify({
            custom_id: customId,
            amount: amount
        }),
        headers: { 'Content-Type': 'application/json' }
    })
    .then(res => res.json())
    .then(data => {
        testModal.hide();
        
        if (data.status === 'success') {
            window.location.href = "dash.php?custom_id=" + customId;
        } else {
            alert('Test registration failed: ' + data.message);
        }
    })
    .catch(error => {
        testModal.hide();
        console.error('Error:', error);
        alert('Something went wrong in test mode.');
    });
}

// =============================================
//  LIVE PAYMENT FUNCTION (FIXED)
// =============================================
function payNow() {
    const name = document.getElementById('user_name').value;
    const email = document.getElementById('user_email').value;
    const contact = document.getElementById('user_phone').value;
    const amount = document.getElementById('pay_amount').value;
    const customId = document.getElementById('custom_id').value;
    const api_key = "<?= $api_key ?>";
    
    if (!name || !contact) {
        alert('Please complete registration first!');
        window.location.href = 'register.php';
        return;
    }
    
    // ✅ Log for debugging
    console.log("Pay Now called - Amount: " + amount + ", Custom ID: " + customId);
    
    // Create order
    fetch('create_order.php', {
        method: 'POST',
        body: JSON.stringify({ 
            amount: amount,
            name: name,
            email: email,
            contact: contact,
            custom_id: customId
        }),
        headers: { 'Content-Type': 'application/json' }
    })
    .then(res => {
        console.log("Order response status: " + res.status);
        return res.json();
    })
    .then(order => {
        console.log("Order response:", order);
        
        if (order.error) {
            alert('Payment error: ' + order.error);
            return;
        }
        
        const options = {
            key: api_key,
            amount: order.amount,
            currency: 'INR',
            name: 'MST AI HELP',
            description: 'Registration Donation - ₹' + amount,
            order_id: order.id,
            prefill: {
                name: name,
                email: email,
                contact: contact
            },
            theme: { color: '#2c7a6e' },
            handler: function(response) {
                const paymentId = response.razorpay_payment_id;
                const orderId = response.razorpay_order_id;
                const signature = response.razorpay_signature;
                
                console.log("Payment successful - Redirecting to payment_success.php");
                console.log("Payment ID: " + paymentId + ", Custom ID: " + customId);
                
                // ✅ FIXED: Redirect to payment_success.php with all parameters
                const redirectUrl = "payment_success.php?paymentId=" + paymentId + 
                                     "&orderId=" + orderId + 
                                     "&signature=" + signature +
                                     "&custom_id=" + customId;
                
                console.log("Redirect URL: " + redirectUrl);
                
                // Show success modal
                const modal = new bootstrap.Modal(document.getElementById('paymentModal'));
                modal.show();
                
                setTimeout(function() {
                    window.location.href = redirectUrl;
                }, 2000);
            }
        };
        
        const rzp = new Razorpay(options);
        rzp.open();
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Something went wrong. Please try again.');
    });
}
</script>

</body>
</html>