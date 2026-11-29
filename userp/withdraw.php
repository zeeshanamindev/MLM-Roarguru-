
<?php
include('sidebar.php');
?>

<?php
session_start();
include("db.php");

// Assuming user is logged in and their ID is in session
$user_id = $_SESSION['user_id'] ?? null;
if (!$user_id) {
    echo "Please log in to withdraw funds.";
    exit;
}

// Fetch current wallet balance
$stmt = $con->prepare("SELECT balance FROM wallets WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$res = $stmt->get_result();
$row = $res->fetch_assoc();
$current_balance = $row ? $row['balance'] : 0.00;

// Handle withdrawal request
if (isset($_POST['withdraw'])) {
    $withdraw_amount = floatval($_POST['amount']);

    if ($withdraw_amount <= 0) {
        echo "<script>alert('Invalid withdrawal amount');</script>";
    } elseif ($withdraw_amount > $current_balance) {
        echo "<script>alert('Insufficient balance');</script>";
    } else {
        // Deduct balance
        $stmt = $con->prepare("UPDATE wallets SET balance = balance - ? WHERE user_id = ?");
        $stmt->bind_param("di", $withdraw_amount, $user_id);
        if ($stmt->execute()) {
            // Log withdrawal request
            $stmt = $con->prepare("INSERT INTO withdrawals (user_id, amount) VALUES (?, ?)");
            $stmt->bind_param("id", $user_id, $withdraw_amount);
            $stmt->execute();

            echo "<script>alert('Withdrawal request submitted');</script>";
            $current_balance -= $withdraw_amount;
        } else {
            echo "<script>alert('Withdrawal failed');</script>";
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Withdraw Funds</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
</head>
<body>
<div class="container mt-5">
    <div class="col-md-6 mt-5 bg-light p-5 m-auto">
    <h2>Wallet Withdrawal</h2>
    <p><strong>Current Balance:</strong> ₹<?php echo number_format($current_balance, 2); ?></p>

    <form method="POST" class="mt-3">
        <div class="mb-3">
            <label for="amount" class="form-label">Withdrawal Amount</label>
            <input type="number" step="0.01" class="form-control" id="amount" name="amount" required>
        </div>
        <button type="submit" name="withdraw" class="btn btn-primary">Request Withdrawal</button>
    </form>
</div>
</div>
</body>
</html>
