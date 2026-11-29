<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
session_start();
//session_start();
include 'db.php';

if (!isset($_SESSION['custom_id'])) {
    die("Please login first.");
}

$custom_id = $_SESSION['custom_id'];

// Step 1: Get user_id
$stmt = $con->prepare("SELECT id, name FROM users WHERE custom_id = ?");
$stmt->bind_param("s", $custom_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    die("User not found.");
}

$user = $result->fetch_assoc();
$user_id = $user['id'];
$user_name = $user['name'];

// Step 2: Get direct referrals
$stmt2 = $con->prepare("SELECT id, name, email, phone, custom_id, createdat FROM users WHERE sponsors = ?");
$stmt2->bind_param("i", $user_id);
$stmt2->execute();
$referrals = $stmt2->get_result();
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Joining Report - <?php echo htmlspecialchars($user_name); ?></title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <style>
        body { background:#f4f4f4; font-family: Arial,sans-serif; }
        .container-wrapper {
            max-width: 95%;
            margin: 80px auto 50px auto;
            background: #fff;
            border-radius: 10px;
            padding: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        h2 {
            font-weight: 600;
            color: #343a40;
            text-align: center;
            margin-bottom: 30px;
        }
        table th, table td {
            text-align: center;
            vertical-align: middle;
        }
        .table-responsive {
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
        }
        @media (max-width: 768px) {
            h2 {
                font-size: 1.3rem;
            }
            table th, table td {
                font-size: 0.85rem;
                white-space: nowrap;
            }
        }
    </style>
</head>
<body>
<div class="d-flex" style="min-height:100vh;">
    <!-- Sidebar -->
    <div style="width: 250px;">
        <?php include('sidebar.php'); ?>
    </div>

    <!-- Main content -->
    <div class="flex-grow-1 container-wrapper">
        <h2>Joining Report for <?php echo htmlspecialchars($user_name); ?> (<?php echo htmlspecialchars($custom_id); ?>)</h2>

        <div class="table-responsive table-scroll">
            <table class="table table-bordered table-hover align-middle">
                <thead class="table-dark">
                    <tr>
                        <th>#</th>
                        <th>Name</th>
                        <th>Custom ID</th>
                        <th>Email</th>
                        <th>Phone</th>
                        <th>Join Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $sn = 1;
                    while ($row = $referrals->fetch_assoc()) {
                        echo "<tr>
                            <td>{$sn}</td>
                            <td>" . htmlspecialchars($row['name']) . "</td>
                            <td>" . htmlspecialchars($row['custom_id']) . "</td>
                            <td>" . htmlspecialchars($row['email']) . "</td>
                            <td>" . htmlspecialchars($row['phone']) . "</td>
                            <td>" . htmlspecialchars($row['createdat']) . "</td>
                        </tr>";
                        $sn++;
                    }

                    if ($sn === 1) {
                        echo "<tr><td colspan='6' class='text-center'>No direct referrals found.</td></tr>";
                    }
                    ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
</body>
</html>
