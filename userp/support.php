<?php
session_start();
include 'db.php';

if (!isset($_SESSION['custom_id'])) {
    die("Please login first.");
}

// Get user ID
$custom_id = $_SESSION['custom_id'];
$stmt = $con->prepare("SELECT id FROM users WHERE custom_id = ?");
$stmt->bind_param("s", $custom_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$user_id = $user['id'];

$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $subject = $_POST['subject'];
    $msg = $_POST['message'];

    $stmt = $con->prepare("INSERT INTO support_tickets (user_id, subject, message) VALUES (?, ?, ?)");
    $stmt->bind_param("iss", $user_id, $subject, $msg);
    if ($stmt->execute()) {
        $message = "Your ticket has been submitted successfully!";
    } else {
        $message = "Failed to submit ticket.";
    }
}
?>


<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Support - Raise a Ticket</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <style>
        body { background:#f4f4f4; font-family: Arial, sans-serif; }
        .container-wrapper {
            max-width: 95%;
            margin: 80px auto 50px auto;
            background: #fff;
            border-radius: 10px;
            padding: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        h2 { font-weight: 600; color: #343a40; text-align: center; margin-bottom: 30px; }
        @media (max-width: 768px) {
            h2 { font-size: 1.3rem; }
            .container-wrapper { padding: 20px; margin-top: 60px; }
        }
    </style>
</head>
<body>

<div class="d-flex flex-wrap" style="min-height:100vh;">
    <!-- Sidebar -->
    <div style="width: 250px; min-width: 200px;">
        <?php include('sidebar.php'); ?>
    </div>

    <!-- Main content -->
    <div class="flex-grow-1 container-wrapper p-5">
        <h2>Raise a Support Ticket</h2>

        <?php if (!empty($message)): ?>
            <div class="alert alert-info"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>

        <form method="post">
            <div class="mb-3">
                <label for="subject" class="form-label">Subject</label>
                <input type="text" name="subject" class="form-control" required>
            </div>
            <div class="mb-3">
                <label for="message" class="form-label">Message</label>
                <textarea name="message" class="form-control" rows="5" required></textarea>
            </div>
            <button type="submit" class="btn btn-success">Submit Ticket</button>
        </form>
    </div>
</div>

</body>
</html>


