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

// ✅ Count direct downlines
function countDirectDownlines($con, $userId) {
    $stmt = $con->prepare("SELECT COUNT(*) AS cnt FROM users WHERE parent_id = ?");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $res = $stmt->get_result()->fetch_assoc();
    return $res['cnt'];
}
  
// ✅ Check if bonus already given for level
function bonusAlreadyGiven($con, $userId, $level) {
    $stmt = $con->prepare("SELECT COUNT(*) AS cnt FROM commissions WHERE user_id = ? AND level = ? AND type = 'bonus'");
    $stmt->bind_param("ii", $userId, $level);
    $stmt->execute();
    $res = $stmt->get_result()->fetch_assoc();
    return ($res['cnt'] > 0);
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

// ✅ Main registration logic
$showModal = false;
$custom_id = '';

if (isset($_POST['submit'])) {
    $name = $_POST['fname'];
    $num = $_POST['mobilenumber'];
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
        }
    }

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

        // ✅ Fixed: Propagate bonuses upwards for all ancestors
        $current_id = $parent_id;
        $level = 1;

        while ($current_id > 0 && $level <= 11) {
            $directCount = countDirectDownlines($con, $current_id);

            // ✅ If parent completed 3 downlines, give bonuses upward
            if ($directCount == 3) {
                $ancestor_id = $current_id;
                $ancestor_level = $level;

                // Cascade bonuses to current parent and all ancestors
                while ($ancestor_id > 0 && $ancestor_level <= 11) {
                    if (!bonusAlreadyGiven($con, $ancestor_id, $ancestor_level)) {
                        $bonusAmount = ($ancestor_level == 5 || $ancestor_level == 7) ? 250 : 500;
                        giveBonus($con, $ancestor_id, $new_id, $ancestor_level, $bonusAmount);
                    }
                    // Move to next ancestor
                    $stmt = $con->prepare("SELECT parent_id FROM users WHERE id = ?");
                    $stmt->bind_param("i", $ancestor_id);
                    $stmt->execute();
                    $res = $stmt->get_result();
                    if ($res->num_rows > 0) {
                        $ancestor_id = $res->fetch_assoc()['parent_id'];
                    } else {
                        break;
                    }
                    $ancestor_level++;
                }
                break; // Only trigger cascade once per hierarchy completion
            }

            // Move up to next parent
            $stmt = $con->prepare("SELECT parent_id FROM users WHERE id = ?");
            $stmt->bind_param("i", $current_id);
            $stmt->execute();
            $res = $stmt->get_result();
            if ($res->num_rows > 0) {
                $current_id = $res->fetch_assoc()['parent_id'];
            } else {
                break;
            }
            $level++;
        }

        $showModal = true;
    } else {
        echo "<script>alert('Registration failed: {$stmt->error}');</script>";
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
  <style>
    body { background-color: #f8f9fa; font-family: 'Segoe UI', sans-serif; }
    .container { max-width: 800px; margin: 40px auto; background-color: #fff; padding: 30px; border-radius: 10px; box-shadow: 0 0 10px rgba(0,0,0,0.1); }
    .form-label { font-weight: 600; }
  </style>
</head>
<body>
<div class="container">
  <h2 class="mb-4">GGIWF Registration Form</h2>
  <form method="post" enctype="multipart/form-data" id="regForm">
    <div class="mb-3"><label class="form-label">Full Name</label><input type="text" class="form-control" name="fname" required></div>
    <div class="mb-3"><label class="form-label">Mobile Number</label><input type="text" class="form-control" name="mobilenumber" required pattern="[789][0-9]{9}"></div>
    <div class="mb-3"><label class="form-label">Email</label><input type="email" class="form-control" name="email"></div>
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
    <input type="submit" class="btn btn-primary w-100" name="submit" value="Register">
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
</body>
</html>
