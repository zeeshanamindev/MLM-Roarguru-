
<?php
$fname = $_POST['name'];
$phone = $_POST['phone'];
$email = $_POST['email'];
$subject = $_POST['subject'];
$msg = $_POST['msg'];
$message = '<html>
    <head>
        
    </head>
<body style="background-color:grey">
    <table align="center" border="0" cellpadding="0" cellspacing="0"
           width="550" bgcolor="white" style="border:2px solid black">
        <tbody>
            <tr>
                <td align="center">
                    <table align="center" border="0" cellpadding="0" 
                           cellspacing="0" class="col-550" width="550">
                        <tbody>
                            <tr>
                                <td align="center" style="background-color: #4cb96b;
                                           height: 50px;">

                                    <a href="#" style="text-decoration: none;">
                                        <p style="color:white;
                                                  font-weight:bold;">
                                            Green Gold International Welfare Foundation
                                        </p>
                                    </a>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </td>
            </tr>
            <tr style="height: 300px;">
                <td align="center" style="border: none;
                           border-bottom: 2px solid #4cb96b; 
                           padding-right: 20px;padding-left:20px">

                    <p style="font-weight: bolder;font-size: 42px;
                              letter-spacing: 0.025em;
                              color:black;">
                       
                        <br> Thanks For Choosing Us
                    </p>
                </td>
            </tr>

            <tr style="display: inline-block;">
                <td style="height: 150px;
                           padding: 20px;
                           border: none; 
                           border-bottom: 2px solid #361B0E;
                           background-color: white;">
                  
                    <h2 style="text-align: left;
                               align-items: center;">
                        Now you are a part of us
                   </h2>
                    <p class="data" 
                       style="text-align: justify-all;
                              align-items: center; 
                              font-size: 15px;
                              padding-bottom: 12px;">
                        
                    </p>
                    <p>
                        
                      </a>
                    </p>
                </td>
            </tr>
        </tbody>
    </table>
</body>
</html>
';


$headers = 'From: info@greengoldiwf.com' . "\r\n" .
           'Reply-To: info@greengoldiwf.com' . "\r\n" .
           'X-Mailer: PHP/' . phpversion();

if (mail($email, $subject, $message, $headers)) {
    echo ('
        <script src="LoginRedirect.js"></script>
        <div style="display:none;" id="login-success">
            <h1>Success</h1>
            <p>Thanks For Choosing Us</p>
        </div>
        <script>LoginRedirect("login-success", "https://www.greengoldiwf.com/", 5);</script>');
} else {
    echo 'Email sending failed.';
}


?>



