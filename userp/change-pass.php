<?php
session_start();
include 'db.php'; // Database connection

// Check login
if (!isset($_SESSION['user_id'])) {
    die("<div style='color:red;text-align:center;margin-top:50px;'>
        Please <a href='login.php'>Login</a> first.
    </div>");
}

$user_id = (int) $_SESSION['user_id'];
$msg = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old_pass = $_POST['old_pass'];
    $new_pass = $_POST['new_pass'];
    $confirm_pass = $_POST['confirm_pass'];

    // Fetch current password from DB
    $query = "SELECT password FROM users WHERE id=$user_id LIMIT 1";
    $result = mysqli_query($con, $query);
    $user = mysqli_fetch_assoc($result);

    // Verify old password
    if ($old_pass !== $user['password']) {
        $msg = "<div class='alert alert-danger'>Old password does not match!</div>";
    } elseif ($new_pass !== $confirm_pass) {
        $msg = "<div class='alert alert-danger'>New password and confirm password do not match!</div>";
    } else {
        // Update password
        $update = "UPDATE users SET password='$new_pass' WHERE id=$user_id";
        if (mysqli_query($con, $update)) {
            $msg = "<div class='alert alert-success'>Password updated successfully!</div>";
        } else {
            $msg = "<div class='alert alert-danger'>Error updating password: " . mysqli_error($con) . "</div>";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Change Password</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {background:#f4f4f4; font-family: Arial,sans-serif;}
        .form-container {background:#fff; padding:30px; border-radius:10px; max-width:500px; margin:50px auto; box-shadow:0 2px 10px rgba(0,0,0,0.1);}
        .form-container h2 {text-align:center; margin-bottom:20px; color:#2c3e50;}
        .form-group {margin-bottom:15px;}
        label {font-weight:bold;}
        input[type="password"] {width:100%; padding:10px; border-radius:6px; border:1px solid #ccc;}
        .form-submit {text-align:center; margin-top:15px;}
        .form-submit input {background:#1abc9c; color:#fff; padding:12px 25px; border:none; border-radius:6px; cursor:pointer; width:100%;}
        .form-submit input:hover {background:#16a085;}
    </style>
</head>
<body>
   
<?php
include 'sidebar.php';
?>

            <div class="main-content p-3">

<div class="form-container" style="margin-top: 85px;">
    <h2>Change Password</h2>
    <?php if($msg) echo $msg; ?>
    <form method="post">
        <div class="form-group">
            <label>Old Password:</label>
            <input type="password" name="old_pass" required>
        </div>
        <div class="form-group">
            <label>New Password:</label>
            <input type="password" name="new_pass" required>
        </div>
        <div class="form-group">
            <label>Confirm Password:</label>
            <input type="password" name="confirm_pass" required>
        </div>
        <div class="form-submit">
            <input type="submit" value="Update Password">
        </div>
    </form>
</div>
</div>
</div>
</div>
</body>
</html>
