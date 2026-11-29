<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
include("db.php");





// Function to find proper placement (3 per parent logic)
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

// Recursive/BFS function to count downlines up to a certain depth
function countDownline($con, $userId, $maxDepth) {
    $count = 0;
    $queue = [[$userId, 1]]; // [userId, level]
    while (!empty($queue)) {
        [$current, $depth] = array_shift($queue);
        if ($depth > $maxDepth) continue;

        $stmt = $con->prepare("SELECT id FROM users WHERE parent_id = ?");
        $stmt->bind_param("i", $current);
        $stmt->execute();
        $res = $stmt->get_result();

        while ($row = $res->fetch_assoc()) {
            $count++;
            $queue[] = [$row['id'], $depth + 1];
        }
    }
    return $count;
}

$showModal = false;
$custom_id = '';

if (isset($_POST['submit'])) {
    $name = $_POST['fname'];
    $num = $_POST['mobilenumber'];
    $email = $_POST['email'];
    $pass = $_POST['pass']; // store this
// $pass = password_hash($plain_pass, PASSWORD_BCRYPT); // hash this

  
    // $pass = password_hash($_POST['pass'], PASSWORD_DEFAULT);
    $amount = 2300;
    $address1 = $_POST['address1'];
    $address2 = $_POST['address2'];
    $city = $_POST['city'];
    $state = $_POST['state'];
    $pin = $_POST['pin'];
    $gender = $_POST['gender'];
    $custom_ref = trim($_POST['custom_id']);

    // if (!isset($_FILES['fileToUpload']) || $_FILES['fileToUpload']['error'] !== 0) {
    //     echo "<script>alert('Image upload failed');</script>";
    //     exit;
    // }
    // $imageData = file_get_contents($_FILES['fileToUpload']['tmp_name']);




    // ====================== image upload code ================== //

   // ==== IMAGE UPLOAD ====
if (!isset($_FILES['fileToUpload']) || $_FILES['fileToUpload']['error'] !== 0) {
    echo "<script>alert('Image upload failed');</script>";
    exit;
}

// Folder banaye agar nahi hai
$target_dir = "users_image/";
if (!is_dir($target_dir)) {
    mkdir($target_dir, 0777, true);
}

// Extension nikale
$imageFileType = strtolower(pathinfo($_FILES["fileToUpload"]["name"], PATHINFO_EXTENSION));

// Unique file name banaye
$newFileName = uniqid("IMG_", true) . "." . $imageFileType;

// Final path
$target_file = $target_dir . $newFileName;

// File ko move kare
if (!move_uploaded_file($_FILES["fileToUpload"]["tmp_name"], $target_file)) {
    echo "<script>alert('Image upload failed while moving');</script>";
    exit;
}

// Ab $target_file ko DB me store karna hoga
$imageData = $target_file;

    // Limit mobile to 2 registrations
    $stmt = $con->prepare("SELECT COUNT(*) as reg_count FROM users WHERE phone = ?");
    $stmt->bind_param("s", $num);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    if ($row['reg_count'] >= 2) {
        echo "<script>alert('You already registered twice with this mobile');</script>";
        exit;
    }

    // Determine sponsor
    $sponsor_id = 1; // fallback to company
    if (!empty($custom_ref)) {
        $stmt = $con->prepare("SELECT id FROM users WHERE custom_id = ?");
        $stmt->bind_param("s", $custom_ref);
        $stmt->execute();
        $res = $stmt->get_result();
        if ($res->num_rows > 0) {
            $sponsor_id = $res  ->fetch_assoc()['id'];
        }
    }

    // Placement logic
    $parent_id = findPlacement($con, $sponsor_id);
    $res = $con->query("SELECT COUNT(*) AS cnt FROM users WHERE parent_id = $parent_id");
    $position = ($res->fetch_assoc()['cnt'] > 0) ? 1 : 0;

    

    // Insert user

    $stmt = $con->prepare("INSERT INTO users (name, phone, password, email, amount, address1, address2, city, state, pin, image, gender, sponsors, parent_id, position) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
$stmt->bind_param("sssssssssssssii", $name, $num, $pass, $email, $amount, $address1, $address2, $city, $state, $pin, $imageData, $gender, $sponsor_id, $parent_id, $position);





    // $stmt = $con->prepare("INSERT INTO users (name, phone, password, email, amount, address1, address2, city, state, pin, image, gender, sponsors, parent_id, position) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    // $stmt->bind_param("sssssssssssssii", $name, $num, $pass, $email, $amount, $address1, $address2, $city, $state, $pin, $imageData, $gender, $sponsor_id, $parent_id, $position);

    if ($stmt->execute()) {
      // $_SESSION['last_passwords'][$custom_id] = $plain_pass;
      // $_SESSION['last_passwords']= $password;

        $new_id = $con->insert_id;
        // $new_id = 1001;
        $custom_id = 'MST' . str_pad($new_id, 6, '0', STR_PAD_LEFT);
        $stmt = $con->prepare("UPDATE users SET custom_id = ? WHERE id = ?");
        $stmt->bind_param("si", $custom_id, $new_id);
        $stmt->execute();
        $stmt = $con->prepare("INSERT INTO useme (username, sponsor_id, parent_id, position, gender) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("siiis", $name, $sponsor_id, $parent_id, $position, $gender);
        $stmt->execute();

        // MLM Commission + Bonus
        $upline_id = $sponsor_id;
        $level = 1;
        while ($upline_id && $level <= 11) {
			if ($upline_id == 1 && $level > 1) {
        break;
    }
            $commission = ($level == 5) ? 250.00 : 300.00;
            $type = 'commission';

            // Commission entry
            $stmt = $con->prepare("INSERT INTO commissions (user_id, from_user_id, level, amount, type) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("iiids", $upline_id, $new_id, $level, $commission, $type);
            $stmt->execute();

            // Wallet update
            $stmt = $con->prepare("INSERT INTO wallets (user_id, balance) VALUES (?, ?) ON DUPLICATE KEY UPDATE balance = balance + VALUES(balance)");
            $stmt->bind_param("id", $upline_id, $commission);
            $stmt->execute();

            // Check if downline matches 3^(level-1)
            $requiredDownline = pow(3, $level);
            $downlineCount = countDownline($con, $upline_id, $level);

          //  if ($downlineCount == $requiredDownline) 
			   if ($downlineCount > 0 && $downlineCount % $requiredDownline == 0){
				   $stmt = $con->prepare("SELECT COUNT(*) AS bonus_count FROM commissions WHERE user_id = ? AND level = ? AND type = 'bonus'");
                $stmt->bind_param("ii", $upline_id, $level);
                $stmt->execute();
                $res = $stmt->get_result();
                $row = $res->fetch_assoc();

                if ($row['bonus_count'] == 0) {
				   
				    
                $bonus = ($level == 5) ? 250.00 : 500.00;
                $type = 'bonus';
                $stmt = $con->prepare("INSERT INTO commissions (user_id, from_user_id, level, amount, type) VALUES (?, ?, ?, ?, ?)");
                $stmt->bind_param("iiids", $upline_id, $new_id, $level, $bonus, $type);
                $stmt->execute();

                $stmt = $con->prepare("INSERT INTO wallets (user_id, balance) VALUES (?, ?) ON DUPLICATE KEY UPDATE balance = balance + VALUES(balance)");
                $stmt->bind_param("id", $upline_id, $bonus);
                $stmt->execute();

                $con->query("UPDATE users SET mlm_level = mlm_level + 1 WHERE id = $upline_id");
            }
			   }

            // Move up the sponsor chain
         //   $stmt = $con->prepare("SELECT sponsors FROM users WHERE id = ?");
         //   $stmt->bind_param("i", $upline_id);
         //   $stmt->execute();
         //   $res = $stmt->get_result()->fetch_assoc();
         //   $upline_id = $res['sponsors'] ?? null;
			$stmt = $con->prepare("SELECT sponsors FROM users WHERE id = ?");
    $stmt->bind_param("i", $upline_id);
    $stmt->execute();
    $res = $stmt->get_result();

    if ($res && $res->num_rows > 0) {
        $row = $res->fetch_assoc();
        $upline_id = $row['sponsors'];
        if ($upline_id == 0) break; // stop if company
    } else {
        break; // stop if no more upline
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
  <title>ROARGURU Registration</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
 <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.0.0/css/all.min.css" integrity="sha512-DxV+EoADOkOygM4IR9yXP8Sb2qwgidEmeqAEmDKIOfPRQZOWbXCzLC6vjbZyy0vPisbH2SyW27+ddLVCN+OMzQ==" crossorigin="anonymous" referrerpolicy="no-referrer" />

  <style>
    body { background-color: #f8f9fa; font-family: 'Segoe UI', sans-serif; }
    .container { max-width: 800px; margin: 40px auto; background-color: #fff; padding: 30px; border-radius: 10px; box-shadow: 0 0 10px rgba(0,0,0,0.1); }
    .form-label { font-weight: 600; }
  </style>
</head>
<body>

<div class="container">
  <h2 class="mb-4">ROARGURU Registration Form</h2>
  <form method="post" enctype="multipart/form-data" id="regForm">
    <div class="mb-3"><label class="form-label">Full Name</label><input type="text" class="form-control" name="fname" required></div>
    <div class="mb-3"><label class="form-label">Mobile Number</label><input type="text" class="form-control" name="mobilenumber" required pattern="[789][0-9]{9}"></div>
    <div class="mb-3"><label class="form-label">Email</label><input type="email" class="form-control" name="email"></div>
    <!-- <div class="mb-3"><label class="form-label">Password</label><input type="password" class="form-control" name="pass" required></div> -->
<div class="mb-3 position-relative">
  <label class="form-label">Password</label>
  <input type="password" class="form-control" name="pass" id="password" required>
  <i class="bi bi-eye-slash position-absolute top-50 end-0 translate-middle-y me-3" id="togglePassword" style="cursor: pointer; margin-top:16px;"></i>
  <!-- <i class="fa-thin fa-eye"></i> -->
</div>



    <!--<div class="mb-3"><label class="form-label">Confirm Password</label><input type="password" class="form-control" name="cpass" required></div>-->
    <div class="mb-3"><label class="form-label">Address Line 1</label><input type="text" class="form-control" name="address1"></div>
    <div class="mb-3"><label class="form-label">Address Line 2</label><input type="text" class="form-control" name="address2"></div>
    <div class="mb-3"><label class="form-label">City</label><input type="text" class="form-control" name="city"></div>
    <div class="mb-3"><label class="form-label">State</label><input type="text" class="form-control" name="state"></div>
    <div class="mb-3"><label class="form-label">Pin Code</label><input type="text" class="form-control" name="pin"></div>
    <div class="mb-3">
      <label class="form-label">Gender</label><br>
      <input type="radio" name="gender" value="male"> Male
      <input type="radio" name="gender" value="female"> Female
    </div>
    <div class="mb-3"><label class="form-label">Upload Image</label><input type="file" class="form-control" name="fileToUpload" required></div>
    <div class="mb-3"><label class="form-label">Reference ID (Optional)</label><input type="text" class="form-control" name="custom_id"></div>
    <input type="submit" class="btn btn-primary w-100" name="submit">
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
<script>
  const togglePassword = document.getElementById('togglePassword');
  const password = document.getElementById('password');

  togglePassword.addEventListener('click', function () {
    const type = password.getAttribute('type') === 'password' ? 'text' : 'password';
    password.setAttribute('type', type);

    // Toggle eye icon
    this.classList.toggle('bi-eye');
    this.classList.toggle('bi-eye-slash');
  });
</script>


