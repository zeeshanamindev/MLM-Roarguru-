<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require '../phpmailer/src/Exception.php';
require '../phpmailer/src/PHPMailer.php';
require '../phpmailer/src/SMTP.php';

session_start();
include 'db.php';

if (isset($_POST['send_otp'])) {
    $custom_id = $_POST['custom_id'];

    // Find user
    $query = $con->prepare("SELECT id, email FROM users WHERE custom_id = ?");
    $query->bind_param("s", $custom_id);
    $query->execute();
    $result = $query->get_result();

    if ($result->num_rows > 0) {
        $user = $result->fetch_assoc();
        $_SESSION['reset_user_id'] = $user['id'];
        $_SESSION['reset_email'] = $user['email'];

        $otp = rand(100000, 999999);
        $_SESSION['otp'] = $otp;

        $subject = "Your OTP Code";

        // ---- Email Template ----
        $message = "
        <!DOCTYPE html>
        <html>
        <head>
          <meta charset='UTF-8'>
          <title>OTP Verification</title>
        </head>
        <body style='font-family: Arial, sans-serif; background:#f4f4f4; padding:20px;'>
          <div style='max-width:500px; margin:auto; background:#ffffff; border-radius:10px; padding:30px; text-align:center; box-shadow:0 3px 8px rgba(0,0,0,0.1);'>
            <h2 style='color:#0d6efd;'>Your OTP Code</h2>
            <p style='color:#333; font-size:16px;'>Use the following OTP to reset your password:</p>
            <div style='font-size:32px; font-weight:bold; letter-spacing:10px; margin:20px 0; color:#0d6efd;'>
              $otp
            </div>
            <p style='font-size:14px; color:#555;'>This OTP is valid for 10 minutes. Do not share it with anyone.</p>
            <hr style='margin:20px 0;'>
            <p style='font-size:12px; color:#999;'>&copy; " . date("Y") . " GreenGold IWF. All rights reserved.</p>
          </div>
        </body>
        </html>
        ";

        // Fetch SMTP settings from DB
        $query2 = $con->prepare("SELECT email,password,smtp,port,ssl1 FROM companyemail_info LIMIT 1");
        $query2->execute();
        $result2 = $query2->get_result();
        $EmailInfo = $result2->fetch_assoc();

        $email1 = $EmailInfo['email'];
        $password1 = $EmailInfo['password'];
        $smtp1 = $EmailInfo['smtp'];
        $port = $EmailInfo['port'];
        $ssl1 = $EmailInfo['ssl1'];

        $mail = new PHPMailer(true);

        try {
            //Server settings
            $mail->isSMTP();
            

            $mail->Username   = $email1;
            $mail->Password   = $password1;

            //===============Local Connection===========
            // $mail->Host       = $smtp1;
            // $mail->SMTPAuth   = true;            
            // if ($ssl1 == 1) {
            //     $mail->SMTPSecure = 'ssl';
            // } else {
            //     $mail->SMTPSecure = 'tls';
            // }
            // $mail->Port       = $port;
            //===============Local Connection End===========


            //=========Server Connection==========
             $mail->SMTPAuth   = false;
             $mail->Host = "relay-hosting.secureserver.net";
             $mail->Port = 25;
             $mail->SMTPSecure = "none";
            //=========Server Connection End==========

            //Recipients
            $mail->setFrom($email1, 'GreenGold IWF');
            $mail->addAddress($user['email']);

            //Content
            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body    = $message;

            $mail->send();
            header("Location: verify_otp.php");
            exit;
        } catch (Exception $e) {
            $error = "Email could not be sent. Mailer Error: {$mail->ErrorInfo}";
        }
    } else {
        $error = "Customer ID not found.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <title>Forget Password</title>
</head>
<body>
<div class="container py-5">
    <div class="row">
        <div class="col-md-6 m-auto bg-light rounded p-4">
            <h3 class="text-center">Forget Password</h3>
            <?php if (!empty($error)) echo "<div class='alert alert-danger'>$error</div>"; ?>
            <form method="POST">
                <div class="mb-3">
                    <label class="form-label">Custom ID</label>
                    <input type="text" class="form-control" name="custom_id" required>
                </div>
                <button type="submit" name="send_otp" class="btn btn-primary w-100">Verify</button>
            </form>
        </div>
    </div>
</div>
</body>
</html> 
