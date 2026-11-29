<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Confirmation</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f8f9fa;
            color: #212529;
        }
        .email-container {
            max-width: 500px;
            margin: 0 auto;
        }
        .email-header {
            background-color: #0d6efd;
            color: white;
            padding: 20px;
            border-radius: 8px 8px 0 0;
        }
        .email-body {
            background-color: white;
            padding: 30px;
            border-radius: 0 0 8px 8px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }
        .email-body .lead{
            font-size:16px;
        }
        .divider {
            border-top: 1px solid #dee2e6;
            margin: 20px 0;
        }
        .order-details {
            background-color: #f8f9fa;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 20px;
        }
        .track-btn {
            background-color: #0d6efd;
            color: white;
            padding: 12px 24px;
            font-weight: 500;
            border-radius: 8px;
            text-decoration: none;  
            display: inline-block;
            transition: background-color 0.3s;
        }
        .track-btn:hover {
            background-color: #0b5ed7;
            color: white;
        }
        .product-name {
            font-weight: 600;
            color: #0d6efd;
        }
    </style>
</head>
<body>
    <div class="container py-5">
        <div class="email-container">
            <div class="email-header text-center">
                <h4><i class="fas fa-check-circle me-2"></i> Thank you for your order, Max!</h4>
            </div>
            
            <div class="email-body">
                <!-- <p class="lead">Your order is being processed by UPS and is on its way to Amsterdam. You will receive updates about your order status and delivery.</p> -->
                
                <div class="order-details mt-4">
                    <!-- <div class="row mb-2">
                        <div class="col-md-6">
                            <h6 class="fw-bold">Order Number</h6>
                            <p>KL5I2342212</p>
                        </div>
                        <div class="col-md-6">
                            <h6 class="fw-bold">Tracking Number</h6>
                            <p>3456789ASDFLKSADNF212</p>
                        </div>
                    </div> -->
                    
                    <p class="fw-bold mt-3 text-center">Verify Your OYP</p>
                    <h3 class="text-center pt-2">
                         4019<br>
                       
                    </h3>
                </div>
                
                <!-- <div class="divider"></div> -->
                
                <!-- <div class="product-info mb-4">
                    <h6 class="product-name">FLASH SMART WATCH – SERIES 2</h6>
                    <p class="text-muted">QUANTITY: 1</p>
                </div> -->
                
                <!-- <p class="mb-4">Click the button below for a status update on your delivery.</p> -->
                
                    <!-- <div class="text-center">
                        <a href="#" class="track-btn">
                            <i class="fas fa-truck me-2"></i> TRACK YOUR ORDER
                        </a>
                    </div> -->
                
                <div class="divider"></div>
                
                <div class="text-center text-muted small mt-4">
                    <p>Need help? Contact our <a href="#" class="text-decoration-none">customer support</a></p>
                    <p>&copy; 2025 <a href="http://www.reshamiinfocomm.com/">Reshami infocomm pvt ltd.</a> All rights reserved.</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap 5 JS Bundle with Popper -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>