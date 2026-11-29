
  <?php
// require('../Razorpay_Sdk/vendor/autoload.php');
include '../config.php';
include("../GlobalClass.php"); //For Global Work

//=============== PHPMailer start ============//
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require '../phpmailer/src/Exception.php';
require '../phpmailer/src/PHPMailer.php';
require '../phpmailer/src/SMTP.php';
//=============== PHPMailer end ============//


// echo __DIR__; 
require __DIR__.'/../vendor/autoload.php';
use Razorpay\Api\Api;

session_start();
include 'db.php';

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

        $api_key = $keyId;
        $api_secret = $keySecret;

        // echo $api_key;
        // echo $keySecret;

        $api = new Api($api_key, $api_secret);

        $orderId = $_GET['orderId'];
        $paymentId = $_GET['paymentId'];
        $signature = $_GET['signature'];

        //=============Retrieving User Data From Session============
        $name = $_SESSION['reg']['fname'];
        $num = $_SESSION['reg']['mobilenumber'];
        $email =  $_SESSION['reg']['email'];
        $pass = $_SESSION['reg']['pass']; // store this

        $address1 =  $_SESSION['reg']['address1'];
        $address2 =  $_SESSION['reg']['address2'];
        $city =  $_SESSION['reg']['city'];
        $state =  $_SESSION['reg']['state'];
        $pin =  $_SESSION['reg']['pin'];
        $gender =  $_SESSION['reg']['gender'];
        $custom_ref = $_SESSION['reg']['refral_id'];
         //=============Retrieving User Data From Session End============
        
        //===========Retrieve Amount From Session===========
        $amount=$_SESSION['reg_amount']['pay_amount'];
        //===========Retrieve Amount From Session End===========

        try {

            //================Getting Razor Pay Payment Status=============
            $attributes = [
                'razorpay_order_id' => $orderId,
                'razorpay_payment_id' => $paymentId,
                'razorpay_signature' => $signature
            ];

            $api->utility->verifyPaymentSignature($attributes);

            // Agar verify ho gaya to payment SUCCESS hai
            $payment = $api->payment->fetch($paymentId);

            // echo "Payment Status: " . $payment['status']; 
            
            // Save in DB
            // status "captured" = success
            // status "failed" = failed

            $getway_status=$payment['status'];
            //================Getting Razor Pay Payment Status End=============

           if($getway_status=="created"){
             // Placement logic
            $parent_id = "0";            
            $position = 0;

            // Insert user

            $stmt = $con->prepare("INSERT INTO users_failed (name, phone, password, email, amount, address1, address2, city, state, pin, gender, sponsors, parent_id, position) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("ssssssssssssii", $name, $num, $pass, $email, $amount, $address1, $address2, $city, $state, $pin, $gender, $sponsor_id, $parent_id, $position);
            $stmt->execute();

            $new_id1 = $con->insert_id;
            $status=4; //Created
            $source=1;
            $pay_type=1;
            
            $history_str="insert into user_payhistory_failed(user_id,payment_id,order_id,amount,getway_status,status,source,pay_type) values(?,?,?,?,?,?,?,?)";
            $stmt = $con->prepare($history_str);
            $stmt->bind_param("sssissii", $new_id1,$paymentId,$orderId,$amount,$getway_status,$status,$source,$pay_type);
            $stmt->execute();

            ?>
            <div id="pending-card" style="max-width:500px;margin:50px auto;padding:20px;
                border:1px solid #ffeeba;background:#fff3cd;color:#856404;
                border-radius:10px;text-align:center;font-family:sans-serif;
                box-shadow:0px 3px 10px rgba(0,0,0,0.1);">
                <div style="font-size:50px;">📝</div>
                <h2>Your Payment Status Created</h2>
                <p>Registeration Not Succesfull:</p>
                <div style="font-weight:bold;font-size:18px;"><?= htmlspecialchars($getway_status) ?></div>
                <p style="margin-top:10px;font-size:14px;">Our team will verify your details shortly.</p>
            </div>
            <?php

           }
           else if($getway_status=="authorized")
           {
            // Placement logic
            $parent_id = "0";            
            $position = 0;

            // Insert user

            $stmt = $con->prepare("INSERT INTO users_failed (name, phone, password, email, amount, address1, address2, city, state, pin, gender, sponsors, parent_id, position) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("ssssssssssssii", $name, $num, $pass, $email, $amount, $address1, $address2, $city, $state, $pin, $gender, $sponsor_id, $parent_id, $position);
            $stmt->execute();

            $new_id1 = $con->insert_id;
            $status=5; //Authorised
            $source=1;
            $pay_type=1;
            
            $history_str="insert into user_payhistory_failed(user_id,payment_id,order_id,amount,getway_status,status,source,pay_type) values(?,?,?,?,?,?,?,?)";
            $stmt = $con->prepare($history_str);
            $stmt->bind_param("sssissii", $new_id1,$paymentId,$orderId,$amount,$getway_status,$status,$source,$pay_type);
            $stmt->execute();

            ?>
            <div id="pending-card" style="max-width:500px;margin:50px auto;padding:20px;
                border:1px solid #ffeeba;background:#fff3cd;color:#856404;
                border-radius:10px;text-align:center;font-family:sans-serif;
                box-shadow:0px 3px 10px rgba(0,0,0,0.1);">
                <div style="font-size:50px;">🔐</div>
                <h2>Your Payment Status Authorised</h2>
                <p>Registeration Not Succesfull:</p>
                <div style="font-weight:bold;font-size:18px;"><?= htmlspecialchars($getway_status) ?></div>
                <p style="margin-top:10px;font-size:14px;">Our team will verify your details shortly.</p>
            </div>
            <?php

           }

           else if($getway_status=="captured")
           {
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
            
            //=============Edited by mrityunjay panday 29/11/2025=========
            // $parent_id = findPlacement($con, $sponsor_id); //Commented 29/11/2025
            // $parent_id =GlobalClass::findAutoPlacement();
            // $parent_id =GlobalClass::findAutoPlacement($sponsor_id);
            
            //=========Edited by mrityunjay panday 30/11/2025=============
            // $parent_id =GlobalClass::findAutoPlacement($sponsor_id);
            $q = mysqli_query($con, "SELECT id FROM users WHERE id > 1 ORDER BY id ASC LIMIT 3");
            $firstThree = [];
            while($r = mysqli_fetch_assoc($q)){
                $firstThree[] = $r['id'];
            }

            if (in_array($uid, $firstThree)) {
                // Next 3 IDs sponsor skip nahi karenge
                $parent_id = GlobalClass::findAutoPlacement($sponsor_id, 0);
            } 
            else {
                // Baaki sab sponsor skip karenge
                $parent_id = GlobalClass::findAutoPlacement($sponsor_id, 0);
            }
            //=========Edited by mrityunjay panday 30/11/2025 End=============

            //=============Edited by mrityunjay panday 29/11/2025 End=========
            $res = $con->query("SELECT COUNT(*) AS cnt FROM users WHERE parent_id = $parent_id");
            $position = ($res->fetch_assoc()['cnt'] > 0) ? 1 : 0;

            // Insert user

            $stmt = $con->prepare("INSERT INTO users (name, phone, password, email, amount, address1, address2, city, state, pin, image, gender, sponsors, parent_id, position) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("sssssssssssssii", $name, $num, $pass, $email, $amount, $address1, $address2, $city, $state, $pin, $imageData, $gender, $sponsor_id, $parent_id, $position);

           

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

                    $_SESSION['user_id']=$custom_id;

                    $upline_id = $parent_id ;
                    // $level = 1; //Commented by M panday 30/08/2025

                    //==============Added By M Panday
                    //============== For Direct Commision Parent id is different=========
                    if($upline_id!=$sponsor_id)
                    {

                    $type = 'commission';
                    $level = 1;
                    $commission = ($level == 5) ? 250.00 : 300.00;
                    //=============Commented by mrityunjay panday 18/11/2025=============
                    // // Commission entry
                    //  $stmt = $con->prepare("INSERT INTO commissions (user_id, from_user_id, level, amount, type) VALUES (?, ?, ?, ?, ?)");
                    //  $stmt->bind_param("iiids", $sponsor_id, $new_id, $level, $commission, $type);
                    //  $stmt->execute();
                    // //  Wallet update

                    // $stmt = $con->prepare("INSERT INTO wallets (user_id, balance) VALUES (?, ?) ON DUPLICATE KEY UPDATE balance = balance + VALUES(balance)");
                    // $stmt->bind_param("id", $sponsor_id, $commission);
                    // $stmt->execute();
                    // $level = $level+1;
                    //=============Commented by mrityunjay panday 18/11/2025 End=============

                    }
                    else{
                        $type = 'commission';
                        $level = 1;
                        $commission = ($level == 5) ? 250.00 : 300.00;
                    }
                    //==============Added By M Panday====================================
                    //============== For Direct Commision Parent id is different End=========

                    // Bonus logic
                    //===============Added by mmrityunjay  panday ===============================
                    // $stmt = $con->prepare("SELECT commission_count FROM useme WHERE id = ?");
                    $stmt = $con->prepare("SELECT count(*) as commission_count FROM users WHERE parent_id = ?");
                    //============Edited 02/12/2025 End===============
                    $stmt->bind_param("i", $upline_id);
                    $stmt->execute();
                    $result = $stmt->get_result();
                    $upline = $result->fetch_assoc();                    
                    if ($upline && isset($upline['commission_count'])) 
                    {
                        $updated_commission_count = $upline['commission_count'];
                    } else {
                        $updated_commission_count = 0; // default or handle as needed
                    }
                    
                    if ($updated_commission_count % 3 == 0) {
                    
                        $bonus = ($level == 5 || $level == 7) ? 250.00 : 500.00;                        
                        $type = 'bonus';
                        $stmt = $con->prepare("INSERT INTO commissions (user_id, from_user_id, level, amount,type) VALUES (?, ?, ?, ?,?)");
                        $stmt->bind_param("iiids", $upline_id, $new_id, $level, $bonus,$type);
                        $stmt->execute(); //Commented 28/11/2025
                        
                        $stmt = $con->prepare("INSERT INTO wallets (user_id, balance) VALUES (?, ?) ON DUPLICATE KEY UPDATE balance = balance + VALUES(balance)");
                        $stmt->bind_param("id", $upline_id, $bonus);
                        $stmt->execute(); //Commented 28/11/2025

                        // $con->query("UPDATE users SET mlm_level = mlm_level + 1 WHERE id = $upline_id");  //Commented 28/11/2025

                            while ($upline_id && $level <= 11) {
                            //=======Commented by mrityunjay panday on suggestion of abhilasha ji 18/1/2025=========
                            // if ($upline_id == 1 && $level > 1) {
                            //         break;
                            // }
                            //=======Commented by mrityunjay panday on suggestion of abhilasha ji 18/1/2025 End=========

                            
                            // $stmt = $con->prepare("SELECT sponsors FROM users WHERE id = ?");
                            $stmt = $con->prepare("SELECT parent_id FROM users WHERE id = ?");
                            //============Edited 02/12/2025 End===============
                            $stmt->bind_param("i", $upline_id);
                            $stmt->execute();
                            $result = $stmt->get_result();
                            $row = $result->fetch_assoc();
                            // $upline_id = $row['sponsors'] ?? null;
                            $upline_id = $row['parent_id'] ?? null;


                            $type = 'bonus';
                            $stmt = $con->prepare("INSERT INTO commissions (user_id, from_user_id, level, amount,type) VALUES (?, ?, ?, ?,?)");
                            $stmt->bind_param("iiids", $upline_id, $new_id, $level, $bonus,$type);
                            $stmt->execute();
                            
                            $stmt = $con->prepare("INSERT INTO wallets (user_id, balance) VALUES (?, ?) ON DUPLICATE KEY UPDATE balance = balance + VALUES(balance)");
                            $stmt->bind_param("id", $upline_id, $bonus);
                            $stmt->execute(); //Commented 28/11/2025                        
                            $level++;
                            
                        }
                    }
                    //===============Added by mmrityunjay  panday End===============================
                    
                     $status=1;
                     $source=1;
                     $pay_type=1;

                     $history_str="insert into user_payhistory(user_id,payment_id,order_id,amount,getway_status,status,source,pay_type) values(?,?,?,?,?,?,?,?)";
                     $stmt = $con->prepare($history_str);
                     $stmt->bind_param("sssissii", $new_id,$paymentId,$orderId,$amount,$getway_status,$status,$source,$pay_type);
                     $stmt->execute();

                     ?>

                    <div id="success-card" style="max-width:500px;margin:50px auto;padding:20px;
                    border:1px solid #badbcc;background:#d1e7dd;color:#0f5132;
                    border-radius:10px;text-align:center;font-family:sans-serif;
                    box-shadow:0px 3px 10px rgba(0,0,0,0.1);">
                        <div style="font-size:50px;">✅</div>
                        <h2>Your Payment is Successful</h2>
                        <h2>Your Registration is Successful</h2>
                        <p>Your unique registration ID is:</p>
                        <div style="font-weight:bold;font-size:18px; "><?= htmlspecialchars($custom_id) ?>
                        </div>
                    </div>
                  <?php  


                //===============Mail Send Code===================
                
                $subject = "Welcome Message";

                // ---- Email Template ----
                $message = "
                <!DOCTYPE html>
                <html>
                <head>
                <meta charset='UTF-8'>
                <title>User Confirmation</title>
                </head>
                <body style='background:#f4f4f4; padding:20px;'>
                <div style='max-width:500px; margin:auto; background:#ffffff; border-radius:10px; padding:30px; text-align:center; box-shadow:0 3px 8px rgba(0,0,0,0.1);'>
                    <h2 style='color:#0d6efd;'>Welcome To ROARGURU</h2>
                    
                    <div style='color:#0d6efd;'>
                   
                    <h6 style='font-size:17px;'>Dear $name </h6>
                    <p style='font-size:15px;color:green'>Your Ragistratio is Successfull</p>
                    <p style='font-size:15px;'>Your Id is - $custom_id</p>
                    <p style='font-size:15px;'>Your Passsword is - $pass</p>
                    <p style='color:green; >Thank You</p>
                    </div>
                    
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
                    $mail->Host       = $smtp1;
                    $mail->SMTPAuth   = true;            
                    if ($ssl1 == 1) {
                        $mail->SMTPSecure = 'ssl';
                    } else {
                        $mail->SMTPSecure = 'tls';
                    }
                    $mail->Port       = $port;
                    //===============Local Connection End===========


                    //=========Server Connection==========
                    // $mail->SMTPAuth   = false;
                    // $mail->Host = "relay-hosting.secureserver.net";
                    // $mail->Port = 25;
                    // $mail->SMTPSecure = "none";
                    
                    //=========Server Connection End==========

                    //Recipients
                    $mail->setFrom($email1, 'GreenGold IWF');
                    $mail->addAddress($email);

                    //Content
                    $mail->isHTML(true);
                    $mail->Subject = $subject;
                    $mail->Body    = $message;

                    $mail->send();
                   
                    exit;
                } catch (Exception $e) {
                    $error = "Email could not be sent. Mailer Error: {$mail->ErrorInfo}";
                }
                //===============Mail Send Code End===================

            }


           }
           else if($getway_status=="failed"){
            // Placement logic
            $parent_id = "0";            
            $position = 0;

            // Insert user

            $stmt = $con->prepare("INSERT INTO users_failed (name, phone, password, email, amount, address1, address2, city, state, pin, gender, sponsors, parent_id, position) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("ssssssssssssii", $name, $num, $pass, $email, $amount, $address1, $address2, $city, $state, $pin, $gender, $sponsor_id, $parent_id, $position);
            $stmt->execute();

            $new_id1 = $con->insert_id;
            $status=0; //Failed
            $source=1;
            $pay_type=1;
            
            $history_str="insert into user_payhistory_failed(user_id,payment_id,order_id,amount,getway_status,status,source,pay_type) values(?,?,?,?,?,?,?,?)";
            $stmt = $con->prepare($history_str);
            $stmt->bind_param("sssissii", $new_id1,$paymentId,$orderId,$amount,$getway_status,$status,$source,$pay_type);
            $stmt->execute();

            ?>
            <div id="pending-card" style="max-width:500px;margin:50px auto;padding:20px;
                border:1px solid #ffeeba;background:#fff3cd;color:#856404;
                border-radius:10px;text-align:center;font-family:sans-serif;
                box-shadow:0px 3px 10px rgba(0,0,0,0.1);">
                <div style="font-size:50px;">❌</div>
                <h2>Your Payment Status Failed</h2>
                <p>Registeration Not Succesfull:</p>
                <div style="font-weight:bold;font-size:18px;"><?= htmlspecialchars($getway_status) ?></div>
                <p style="margin-top:10px;font-size:14px;">Our team will verify your details shortly.</p>
            </div>
            <?php

           }
           else if($getway_status=="refunded")
           {
            
            // Placement logic
            $parent_id = "0";            
            $position = 0;

            // Insert user

            $stmt = $con->prepare("INSERT INTO users_failed (name, phone, password, email, amount, address1, address2, city, state, pin, gender, sponsors, parent_id, position) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("ssssssssssssii", $name, $num, $pass, $email, $amount, $address1, $address2, $city, $state, $pin, $gender, $sponsor_id, $parent_id, $position);
            $stmt->execute();

            $new_id1 = $con->insert_id;
            $status=3; //Refunded
            $source=1;
            $pay_type=1;
            
            $history_str="insert into user_payhistory_failed(user_id,payment_id,order_id,amount,getway_status,status,source,pay_type) values(?,?,?,?,?,?,?,?)";
            $stmt = $con->prepare($history_str);
            $stmt->bind_param("sssissii", $new_id1,$paymentId,$orderId,$amount,$getway_status,$status,$source,$pay_type);
            $stmt->execute();

            ?>
            <div id="pending-card" style="max-width:500px;margin:50px auto;padding:20px;
                border:1px solid #ffeeba;background:#fff3cd;color:#856404;
                border-radius:10px;text-align:center;font-family:sans-serif;
                box-shadow:0px 3px 10px rgba(0,0,0,0.1);">
                <div style="font-size:50px;">💸</div>
                <h2>Your Payment Status Refunded</h2>
                <p>Registeration Not Succesfull:</p>
                <div style="font-weight:bold;font-size:18px;"><?= htmlspecialchars($getway_status) ?></div>
                <p style="margin-top:10px;font-size:14px;">Our team will verify your details shortly.</p>
            </div>
            <?php

           }
           else if($getway_status=="pending")
           {
           
            // Placement logic
            $parent_id = "0";            
            $position = 0;

            // Insert user

            $stmt = $con->prepare("INSERT INTO users_failed (name, phone, password, email, amount, address1, address2, city, state, pin, gender, sponsors, parent_id, position) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("ssssssssssssii", $name, $num, $pass, $email, $amount, $address1, $address2, $city, $state, $pin, $gender, $sponsor_id, $parent_id, $position);
            $stmt->execute();

            $new_id1 = $con->insert_id;
            $status=2; //Pending
            $source=1;
            $pay_type=1;
            
            $history_str="insert into user_payhistory_failed(user_id,payment_id,order_id,amount,getway_status,status,source,pay_type) values(?,?,?,?,?,?,?,?)";
            $stmt = $con->prepare($history_str);
            $stmt->bind_param("sssissii", $new_id1,$paymentId,$orderId,$amount,$getway_status,$status,$source,$pay_type);
            $stmt->execute();
                ?>
            <div id="pending-card" style="max-width:500px;margin:50px auto;padding:20px;
                border:1px solid #ffeeba;background:#fff3cd;color:#856404;
                border-radius:10px;text-align:center;font-family:sans-serif;
                box-shadow:0px 3px 10px rgba(0,0,0,0.1);">
                <div style="font-size:50px;">⏳</div>
                <h2>Your Payment Status Pending</h2>
                <p>Registeration Not Succesfull:</p>
                <div style="font-weight:bold;font-size:18px;"><?= htmlspecialchars($getway_status) ?></div>
                <p style="margin-top:10px;font-size:14px;">Our team will verify your details shortly.</p>
            </div>
            <?php
            }
            ?>


        <!-- // $custom_id = $custom_id . $payment['status']; -->
        <!-- ?> -->
           

        <?php
        } 
    catch(Exception $e) {
        $error_message = $e->getMessage(); 
        $custom_id = $error_message; 

        // Placement logic
        $parent_id = "0";            
        $position = 0;

        // Insert user

        $stmt = $con->prepare("INSERT INTO users_failed (name, phone, password, email, amount, address1, address2, city, state, pin, gender, sponsors, parent_id, position) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssssssssssssii", $name, $num, $pass, $email, $amount, $address1, $address2, $city, $state, $pin, $gender, $sponsor_id, $parent_id, $position);
        $stmt->execute();

        $new_id1 = $con->insert_id;
        $status=1;
        $source=1;
        $pay_type=1;
        $getway_status=$error_message ;

        $history_str="insert into user_payhistory_failed(user_id,payment_id,order_id,amount,getway_status,status,source,pay_type) values(?,?,?,?,?,?,?,?)";
        $stmt = $con->prepare($history_str);
        $stmt->bind_param("sssissii", $new_id1,$paymentId,$orderId,$amount,$getway_status,$status,$source,$pay_type);
        $stmt->execute();


    
    ?>
    <div id="failed-card" style="max-width:500px;margin:50px auto;padding:20px;
                border:1px solid #f5c2c7;background:#f8d7da;color:#842029;
                border-radius:10px;text-align:center;font-family:sans-serif;
                box-shadow:0px 3px 10px rgba(0,0,0,0.1);">
        <div style="font-size:50px;">❌</div>
        <h2>Payment Failed</h2>
        <p>We encountered an error while processing your payment.</p>
        <p>Registeration Not Successfull.</p>
        <p style="font-weight:bold;">Error Message:</p>
        <div style="padding:10px;background:#fff;border:1px solid #f5c2c7;
                    border-radius:8px;color:#b02a37;word-wrap:break-word;">
            <?= htmlspecialchars($custom_id) ?>
        </div>
        <a href="register.php" 
           style="display:inline-block;margin-top:15px;padding:10px 20px;
                  background:#b02a37;color:#fff;text-decoration:none;border-radius:5px;">
            Try Again
        </a>
    </div>
    <?php
}
?>





