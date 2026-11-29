<?php
session_start();

if (!isset($_SESSION['reset_user_id'])) {
    header("Location: forget_password.php");
    exit;
}

if (isset($_POST['verify'])) {
    $entered_otp = $_POST['otp'];

    if ($entered_otp == $_SESSION['otp']) {
        $_SESSION['otp_verified'] = true;
        echo "<script>alert('OTP Verified Successfully'); window.location='new_password.php';</script>";
        exit;
    } else {
        $error = "Invalid OTP. Please try again.";
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Verify OTP</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
</head>
<body>
<div class="container py-5">
    <div class="row">
        <div class="col-md-6 m-auto bg-light rounded p-4">
            <h3 class="text-center">Verify OTP</h3>
            <?php if (!empty($error)) echo "<div class='alert alert-danger'>$error</div>"; ?>
            <form method="POST">
                <div class="mb-3">
                    <label class="form-label">Enter OTP</label>
                    <input type="text" class="form-control" name="otp" required>
                </div>
                <button type="submit" name="verify" class="btn btn-success w-100">Verify OTP</button>
            </form>
        </div>
    </div>
</div>
</body>
</html>
