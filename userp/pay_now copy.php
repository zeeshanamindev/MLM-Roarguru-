<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
include("db.php");

// ✅ Find placement for new user (3-per-parent logic)
function findPlacement($con) {
    $queue = [1]; // Start from root (GGIWF)
    while (!empty($queue)) {
        $current = array_shift($queue);
        $children = $con->query("SELECT id FROM users WHERE parent_id = $current ORDER BY id ASC");
        if ($children->num_rows < 3) return $current; // Found open slot
        while ($child = $children->fetch_assoc()) {
            $queue[] = $child['id'];
        }
    }
    return 1; // fallback to root
}

// ✅ Add bonus to user
function giveBonus($con, $userId, $fromUserId, $level, $amount) {
    // Insert into commissions
    $stmt = $con->prepare("INSERT INTO commissions (user_id, from_user_id, level, amount, type) VALUES (?, ?, ?, ?, 'bonus')");
    $stmt->bind_param("iiid", $userId, $fromUserId, $level, $amount);
    $stmt->execute();

    // Update wallet
    $stmt = $con->prepare("INSERT INTO wallets (user_id, balance) VALUES (?, ?) 
        ON DUPLICATE KEY UPDATE balance = balance + VALUES(balance)");
    $stmt->bind_param("id", $userId, $amount);
    $stmt->execute();
}

// ✅ Count direct downlines
function countDirectDownlines($con, $userId) {
    $stmt = $con->prepare("SELECT COUNT(*) AS cnt FROM users WHERE parent_id = ?");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $res = $stmt->get_result()->fetch_assoc();
    return $res['cnt'];
}


//function isSubtreeFull($con, $userId) {
//    $stmt = $con->prepare("SELECT id FROM users WHERE parent_id = ?");
//    $stmt->bind_param("i", $userId);
//    $stmt->execute();
//    $res = $stmt->get_result();
//    $children = $res->fetch_all(MYSQLI_ASSOC);

    // Must have exactly 3 children
//    if (count($children) != 3) return false;

    // Check if each child has completed their own 3 downlines (recursively check subtree)
//    foreach ($children as $child) {
//        $childId = $child['id'];
      //  $stmt2 = $con->prepare("SELECT id FROM users WHERE parent_id = ?");
//		$stmt2 = $con->prepare("SELECT COUNT(*) AS cnt FROM users WHERE parent_id = ?");
//        $stmt2->bind_param("i", $childId);
//        $stmt2->execute();
      //  $grandchildren = $stmt2->get_result()->fetch_all(MYSQLI_ASSOC);
      //  if (count($grandchildren) != 3) {
      //      return false; // Child subtree not yet full
      //  }
//		$row = $stmt2->get_result()->fetch_assoc();
//        if ($row['cnt'] < 3) {
//            return false; // One child’s subtree is incomplete
//        }
//    }

//    return true; // This user's subtree is fully populated
//}


//function cascadeBonuses($con, $current_id, $fromUserId, $level = 1) {
 //   if ($current_id <= 0 || $level > 11) return;

    // Check if this parent has 3 downlines now
//    if (countDirectDownlines($con, $current_id) == 3 && !bonusAlreadyGiven($con, $current_id, $level)) {
//        $bonusAmount = ($level == 5 || $level == 7) ? 250 : 500;
//        giveBonus($con, $current_id, $fromUserId, $level, $bonusAmount);

        // Check parent of current_id for further bonuses
//        $stmt = $con->prepare("SELECT parent_id FROM users WHERE id = ?");
//        $stmt->bind_param("i", $current_id);
//        $stmt->execute();
//        $res = $stmt->get_result();
//        if ($res->num_rows > 0) {
//            $next_parent = $res->fetch_assoc()['parent_id'];
//            cascadeBonuses($con, $next_parent, $fromUserId, $level + 1);
 //       }
 //   }
//}

function cascadeBonuses($con, $userId, $fromUserId, $level = 1) {
    if ($userId <= 0 || $level > 11) return;

    // ✅ Check if this user completed 3 downlines
    if (countDirectDownlines($con, $userId) == 3) {
        $bonusAmount = ($level == 5 || $level == 7) ? 250 : 500;

        // ✅ Give bonus to this user
        giveBonus($con, $userId, $fromUserId, $level, $bonusAmount);

        // ✅ Get parent of current user for cascading
        $stmt = $con->prepare("SELECT parent_id FROM users WHERE id = ?");
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $res = $stmt->get_result();
        if ($res->num_rows > 0) {
            $nextParent = $res->fetch_assoc()['parent_id'];
            cascadeBonuses($con, $nextParent, $fromUserId, $level + 1);
        }
    }
}

// ✅ Main registration logic
$showModal = false;
$custom_id = '';

if (isset($_POST['submit'])) {
    $name = $_POST['fname'];
    $num = $_POST['mobilenumber'];
	if (!preg_match('/^[6-9][0-9]{9}$/', $num)) {
    echo "<script>alert('Invalid mobile number. Please enter a valid 10-digit number starting with 6, 7, 8, or 9.'); window.history.back();</script>";
    exit;
}
    $email = $_POST['email'];
    $pass = password_hash($_POST['pass'], PASSWORD_DEFAULT);
    $amount = 2300;
    $address1 = $_POST['address1'];
    $address2 = $_POST['address2'];
    $city = $_POST['city'];
    $state = $_POST['state'];
    $pin = $_POST['pin'];
    $gender = $_POST['gender'];
    $custom_ref = trim($_POST['custom_id']);

    if (!isset($_FILES['fileToUpload']) || $_FILES['fileToUpload']['error'] !== 0) {
        echo "<script>alert('Image upload failed');</script>";
        exit;
    }
    $imageData = file_get_contents($_FILES['fileToUpload']['tmp_name']);

    // ✅ Check mobile number registration limit
    $stmt = $con->prepare("SELECT COUNT(*) as reg_count FROM users WHERE phone = ?");
    $stmt->bind_param("s", $num);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    if ($row['reg_count'] >= 2) {
        echo "<script>alert('You already registered twice with this mobile');</script>";
        exit;
    }

    // ✅ Find placement in hierarchy
    $parent_id = findPlacement($con);

    // ✅ Default sponsor is GGIWF
    $sponsor_id = 1;
    if (!empty($custom_ref)) {
        $stmt = $con->prepare("SELECT id FROM users WHERE custom_id = ?");
        $stmt->bind_param("s", $custom_ref);
        $stmt->execute();
        $res = $stmt->get_result();
        if ($res->num_rows > 0) {
            $sponsor_id = $res->fetch_assoc()['id'];
        } else {
			echo "<script>
    alert('Custom ID is incorrect. Please check and try again.');
    window.history.back();
</script>";
die();		
		}
    }

    if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['razorpay_payment_id']))
    {
          // ✅ Insert user
    $stmt = $con->prepare("INSERT INTO users (name, phone, password, email, amount, address1, address2, city, state, pin, image, gender, sponsors, parent_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("ssssssssssssii", $name, $num, $pass, $email, $amount, $address1, $address2, $city, $state, $pin, $imageData, $gender, $sponsor_id, $parent_id);

    if ($stmt->execute()) {
        $new_id = $con->insert_id;
        $custom_id = 'GGIWF' . str_pad($new_id, 6, '0', STR_PAD_LEFT);

        // ✅ Update custom_id
        $stmt = $con->prepare("UPDATE users SET custom_id = ? WHERE id = ?");
        $stmt->bind_param("si", $custom_id, $new_id);
        $stmt->execute();

        // ✅ Direct sponsor commission (₹300)
        $stmt = $con->prepare("INSERT INTO commissions (user_id, from_user_id, level, amount, type) VALUES (?, ?, 1, 300.00, 'commission')");
        $stmt->bind_param("ii", $sponsor_id, $new_id);
        $stmt->execute();

        // ✅ Update sponsor wallet
        $stmt = $con->prepare("INSERT INTO wallets (user_id, balance) VALUES (?, 300.00) 
            ON DUPLICATE KEY UPDATE balance = balance + 300.00");
        $stmt->bind_param("i", $sponsor_id);
        $stmt->execute();
		
		
		
		


        // ✅ Check if parent has completed 3 downlines
    //    if (countDirectDownlines($con, $parent_id) == 3) {
            // ✅ Give bonus to parent
    //        giveBonus($con, $parent_id, $new_id, 500);

            // ✅ Get grandparent
    //        $stmt = $con->prepare("SELECT parent_id FROM users WHERE id = ?");
    //        $stmt->bind_param("i", $parent_id);
    //        $stmt->execute();
    //        $res = $stmt->get_result();
    //        if ($res->num_rows > 0) {
    //            $grandparent_id = $res->fetch_assoc()['parent_id'];
    //            if ($grandparent_id > 0) {
                    // ✅ Give bonus to grandparent
    //                giveBonus($con, $grandparent_id, $new_id, 500);
    //            }
    //        }
    //    }
            cascadeBonuses($con, $parent_id, $new_id);
        $showModal = true;
    } else {
        echo "<script>alert('Registration failed: {$stmt->error}');</script>";
    }
    }

}
?>


<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>GGIWF Registration</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
	  <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
  <script src="https://checkout.razorpay.com/v1/checkout.js"></script>
  <style>
    body { background-color: #f8f9fa; font-family: 'Segoe UI', sans-serif; }
    .container { max-width: 800px; margin: 40px auto; background-color: #fff; padding: 30px; border-radius: 10px; box-shadow: 0 0 10px rgba(0,0,0,0.1); }
    .form-label { font-weight: 600; }
  </style>
</head>
<body>
<div class="container">
  <h2 class="mb-4">Confirmation Form</h2>
  <!-- <form method="post" enctype="multipart/form-data" id="paymentForm">
    <div class="mb-3"><label class="form-label">Full Name</label><input type="text" class="form-control" id='fname' name="fname" required></div>
    <div class="mb-3"><label class="form-label">Mobile Number</label><input type="text" class="form-control" id='mobilenumber' name="mobilenumber" required pattern="[6-9][0-9]{9}" maxlength="10"></div>
    <div class="mb-3"><label class="form-label">Email</label><input type="email" class="form-control" id='email' name="email"></div>

    <div class="mb-3"><label class="form-label">Password</label><input type="password" class="form-control" name="pass" required></div>
    <div class="mb-3"><label class="form-label">Address Line 1</label><input type="text" class="form-control" name="address1"></div>
    <div class="mb-3"><label class="form-label">Address Line 2</label><input type="text" class="form-control" name="address2"></div>
    <div class="mb-3"><label class="form-label">City</label><input type="text" class="form-control" name="city"></div>
    <div class="mb-3"><label class="form-label">State</label><input type="text" class="form-control" name="state"></div>
    <div class="mb-3"><label class="form-label">Pin Code</label><input type="text" class="form-control" name="pin"></div>
    <div class="mb-3">
      <label class="form-label">Gender</label><br>
      <input type="radio" name="gender" value="male" required> Male
      <input type="radio" name="gender" value="female" required> Female
    </div>
    <div class="mb-3"><label class="form-label">Upload Image</label><input type="file" class="form-control" name="fileToUpload" required></div>
    <div class="mb-3"><label class="form-label">Reference ID (Optional)</label><input type="text" class="form-control" name="custom_id"></div>
     <div class="input-container"><i class="fa fa-send-o icon"></i><button type="button" onclick="payNow()">Register</button></div>
  </form> -->

  <?php
session_start();
include 'db.php';

$user_id = $_SESSION['user_id'] ?? 0;

$user = [];
if ($user_id) {
    $query = mysqli_query($con, "SELECT * FROM users WHERE id = '$user_id' LIMIT 1");
    $user = mysqli_fetch_assoc($query);

}
?>

<form method="post" enctype="multipart/form-data" id="paymentForm">
  <div class="mb-3">
        <label class="form-label">User id</label>
        <input type="text" class="form-control" disabled id="custom_id" name="custom_id" 
               value="<?= htmlspecialchars($user['custom_id'] ?? '') ?>" required>
    </div>
    <div class="mb-3">
        <label class="form-label">Full Name</label>
        <input type="text" class="form-control" disabled id="name" name="name" 
               value="<?= htmlspecialchars($user['name'] ?? '') ?>" required>
    </div>

    <div class="mb-3">
        <label class="form-label">Mobile Number</label>
        <input type="text" class="form-control" id="phone"  name="phone" 
               value="<?= htmlspecialchars($user['phone'] ?? '') ?>" 
               required pattern="[6-9][0-9]{9}" maxlength="10" disabled>
    </div>

    <div class="mb-3 d-none">
        <label class="form-label">Email</label>
        <input type="email" class="form-control " id="email" name="email" 
               value="<?= htmlspecialchars($user['email'] ?? '') ?>">
    </div>

    <div class="mb-3 d-none">
        <label class="form-label">Password</label>
        <input type="password" class="form-control" id="pass" name="pass" value="<?= htmlspecialchars($users['pass'] ?? '') ?>" required>
    </div>

    <div class="mb-3 d-none">
        <label class="form-label">Address Line 1</label>
        <input type="text" class="form-control" name="address1" 
               value="<?= htmlspecialchars($user['address1'] ?? '') ?>">
    </div>

    <div class="mb-3 d-none">
        <label class="form-label">Address Line 2</label>
        <input type="text" class="form-control" name="address2" 
               value="<?= htmlspecialchars($user['address2'] ?? '') ?>">
    </div>

    <div class="mb-3 d-none">
        <label class="form-label">City</label>
        <input type="text" class="form-control" name="city" 
               value="<?= htmlspecialchars($user['city'] ?? '') ?>">
    </div>

    <div class="mb-3 d-none">
        <label class="form-label">State</label>
        <input type="text" class="form-control" name="state" 
               value="<?= htmlspecialchars($user['state'] ?? '') ?>">
    </div>

    <div class="mb-3 d-none">
        <label class="form-label">Pin Code</label>
        <input type="text" class="form-control" name="pin" 
               value="<?= htmlspecialchars($user['pin'] ?? '') ?>">
    </div>

    <div class="mb-3 d-none">
        <label class="form-label">Gender</label><br>
        <input type="radio" name="gender" value="male" <?= (isset($user['gender']) && $user['gender'] === 'male') ? 'checked' : '' ?>> Male
        <input type="radio" name="gender" value="female" <?= (isset($user['gender']) && $user['gender'] === 'female') ? 'checked' : '' ?>> Female
    </div>

    <div class="mb-3 d-none">
        <label class="form-label">Upload Image</label>
        <input type="file" class="form-control" name="fileToUpload" <?= empty($user['image']) ? 'required' : '' ?>>
        <?php if (!empty($user['image'])): ?>
            <p>Current Image: <img src="uploads/<?= htmlspecialchars($user['image']) ?>" width="100"></p>
        <?php endif; ?>
    </div>

    <div class="mb-3 d-none">
        <label class="form-label">Reference ID (Optional)</label>
        <input type="text" class="form-control" name="custom_id" 
               value="<?= htmlspecialchars($user['custom_id'] ?? '') ?>">
    </div>
    <?php 
  $result = mysqli_query($con, "SELECT amount FROM pay_amount LIMIT 1");
$row = mysqli_fetch_assoc($result);
$payAmount = $row['amount'] ?? '';
?>
<div class="mb-3">
    <label class="form-label">Pay Amount</label>
    <div class="input-group">
        <span class="input-group-text">₹</span>
        <input type="text" class="form-control" disabled name="pay_amount" value="<?= htmlspecialchars($payAmount) ?>" readonly>
    </div>
</div>

    <div class="input-container">
        <i class="fa fa-send-o icon"></i>
        <button type="submit" class="btn btn-primary">Confirm & Pay</button>
    </div>
</form>

</div>

<!-- Modal -->
<div class="modal fade" id="customIdModal" tabindex="-1" aria-labelledby="customIdLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content text-center">
      <div class="modal-header">
        <h5 class="modal-title" id="customIdLabel">Registration Successful</h5>
      </div>
      <div class="modal-body">
        <p>Your Custom ID is: <strong id="customIdDisplay"></strong></p>
      </div>
      <div class="modal-footer">
        <a href="index.php" class="btn btn-primary">OK</a>
      </div>
    </div>
  </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<?php if ($showModal): ?>
<script>
  document.addEventListener("DOMContentLoaded", function() {
    const modal = new bootstrap.Modal(document.getElementById('customIdModal'));
    document.getElementById('customIdDisplay').textContent = <?php echo json_encode($custom_id); ?>;
    modal.show();
  });
</script>

<?php endif; ?>
	<script>
function payNow() {
  const form = document.getElementById('paymentForm');
  const formData = new FormData(form);

  const name = document.getElementById('fname').value;
  const email = document.getElementById('email').value;
  const contact = document.getElementById('mobilenumber').value;

  fetch('create_order.php', {
    method: 'POST',
    body: JSON.stringify({ amount: 2300 }),
    headers: { 'Content-Type': 'application/json' }
  })
  .then(res => res.json())
  .then(order => {
    const options = {
      key: 'rzp_test_TAuAbgWFp5Eio6',
      amount: order.amount,
      currency: 'INR',
      name: 'GGIWF',
      description: 'Registration Fee',
      order_id: order.id,
      handler: function (response) {
        formData.append('razorpay_payment_id', response.razorpay_payment_id);
        formData.append('razorpay_order_id', response.razorpay_order_id);

        fetch('fin.php', {
          method: 'POST',
          body: formData
        })
        .then(r => r.text())
        .then(res => {
          alert('Registration completed!');
          window.location.reload();
        });
      },
      prefill: {
        name: name,
        email: email,
        contact: contact
      },
      theme: { color: '#0f6e7d' }
    };

    const rzp = new Razorpay(options);
    rzp.open();
  });
}
</script>

</body>
</html>

