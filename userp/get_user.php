<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");

include "db.php";

// Input lete hain (POST ya GET dono se)
$refid = $_GET['refid'] ?? null;

if (!$refid) {
    echo json_encode(["status" => "error", "message" => "User ID is required"]);
    exit;
}

$stmt = $con->prepare("SELECT name, email FROM users WHERE custom_id = ?");
$stmt->bind_param("s", $refid);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $user = $result->fetch_assoc();
    echo json_encode(["status" => "success", "user" => $user]);
} else {
    echo json_encode(["status" => "error", "message" => "User not found"]);
}
$stmt->close();
$con->close();
?>