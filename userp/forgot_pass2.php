<?php
session_start();
include 'db.php';
require 'PHPMailer/PHPMailer.php';
require 'PHPMailer/SMTP.php';
require 'PHPMailer/Exception.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

if (isset($_POST['withdraw'])) {
    $custom_id = trim($_POST['custom_id']);
    $phone = trim($_POST['phone']);
    $email = trim($_POST['email']);
    $new_password = trim($_POST['password']);

    $stmt = $con->prepare("SELECT id FROM users WHERE custom_id = ? AND phone = ? AND email = ?");
    $stmt->bind_param("sss", $custom_id, $phone, $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
        // OTP Generate
        $otp = rand(100000, 999999);

        // Store in session
        $_SESSION['otp'] = $otp;
        $_SESSION['otp_expiry'] = time() + (5 * 60); // 5 min expiry
        $_SESSION['custom_id'] = $custom_id;
        $_SESSION['phone'] = $phone;
        $_SESSION['email'] = $email;
        $_SESSION['new_password'] = $new_password;

        // Send Email via Gmail SMTP
        $mail = new PHPMailer(true);
        try {
            $mail->isSMTP();
            $mail->Host = 'smtp.gmail.com';
            $mail->SMTPAuth = true;
            $mail->Username = 'yourgmail@gmail.com';
            $mail->Password = 'your_app_password'; // Gmail App password
            $mail->SMTPSecure = 'tls';
            $mail->Port = 587;

            $mail->setFrom('yourgmail@gmail.com', 'Your Website');
            $mail->addAddress($email);
            $mail->isHTML(true);
            $mail->Subject = "Password Reset OTP";
            $mail->Body = "Your OTP is <b>$otp</b>. It will expire in 5 minutes.";

            $mail->send();
            header("Location: verify_otp.php");
            exit;
        } catch (Exception $e) {
            echo "<script>alert('OTP send failed: {$mail->ErrorInfo}');</script>";
        }
    } else {
        echo "<script>alert('User not found!');</script>";
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Forget Password</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
</head>
<body>
<div class="container">
    <div class="row py-5">
        <div class="col-md-7 m-auto bg-light rounded-3">
            <h3 class="text-center">Forget Password</h3>
            <form method="POST" class="mt-3">
                <div class="mb-3">
                    <label class="form-label">Custom id</label>
                    <input type="text" class="form-control" name="custom_id" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Phone no.</label>
                    <input type="text" class="form-control" name="phone" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Email</label>
                    <input type="email" class="form-control" name="email" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">New Password</label>
                    <input type="text" class="form-control" name="password" required>
                </div>
                <button type="submit" name="withdraw" class="btn btn-primary">Send OTP</button>
            </form>
        </div>
    </div>
</div>
</body>
</html>
