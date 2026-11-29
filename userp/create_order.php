<?php
header('Content-Type: application/json');

$keyId = 'rzp_test_TAuAbgWFp5Eio6';      // Replace with your Razorpay Key ID
$keySecret = 'sT53LE8yg24jagxkxmIcU68J';  // Replace with your Razorpay Key Secret

// Get the POSTed JSON input
$input = json_decode(file_get_contents('php://input'), true);

if (!isset($input['amount'])) {
    echo json_encode(['error' => 'Amount is required']);
    exit;
}

$amount = $input['amount'] * 100; // Convert rupees to paise

$orderData = [
    'receipt' => 'rcpt_' . time(),
    'amount' => $amount,
    'currency' => 'INR',
    'payment_capture' => 1
];

// Initialize cURL session
$ch = curl_init();

curl_setopt($ch, CURLOPT_URL, "https://api.razorpay.com/v1/orders");
curl_setopt($ch, CURLOPT_USERPWD, $keyId . ":" . $keySecret);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($orderData));
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Content-Type: application/json'
]);

$response = curl_exec($ch);

if(curl_errno($ch)){
    echo json_encode(['error' => curl_error($ch)]);
} else {
    $httpcode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    if ($httpcode == 200 || $httpcode == 201) {
        echo $response;
    } else {
        echo json_encode(['error' => 'Failed to create order', 'response' => json_decode($response)]);
    }
}

curl_close($ch);
?>
