<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include('../db.php');

// ===== FETCH DATA WITH USERNAME =====
$result = mysqli_query($con, "
    SELECT w.*, u.name 
    FROM withdrawal_requests w
    LEFT JOIN users u ON w.user_id = u.id
    ORDER BY w.request_time DESC
");

// ===== APPROVE HANDLER =====
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['approve_id'])) {
    $id = intval($_POST['approve_id']);
    $approved_amount = floatval($_POST['approved_amount']);
    $description = mysqli_real_escape_string($con, $_POST['approve_description']);

    // Only approve if the status is pending (0)
    $query = "
        UPDATE withdrawal_requests 
        SET status=1, approved_amount='$approved_amount', description='$description'
        WHERE id=$id AND status=0
    ";

    if (!mysqli_query($con, $query)) {
        die("MySQL Error (Approve): " . mysqli_error($con));
    }

    // Check if a row was actually updated
    if (mysqli_affected_rows($con) > 0) {
        echo "<script>alert('Withdrawal Approved Successfully!');window.location.href=window.location.href;</script>";
    } else {
        echo "<script>alert('Cannot approve! This request is already approved or rejected.');window.location.href=window.location.href;</script>";
    }
    exit;
}


// ===== REJECT HANDLER =====
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reject_id'])) {
    $id = intval($_POST['reject_id']);
    $description = mysqli_real_escape_string($con, $_POST['reject_description']);

    $update = mysqli_query($con, "
        UPDATE withdrawal_requests 
        SET status=2, description='$description' 
        WHERE id=$id AND status=0
    ");

    if (mysqli_affected_rows($con) > 0) {
        echo "<script>alert('Withdrawal Rejected Successfully!');window.location.href=window.location.href;</script>";
    } else {
        echo "<script>alert('Cannot reject! This request is already approved or rejected.');window.location.href=window.location.href;</script>";
    }
    exit;
}

?>

<!DOCTYPE html>
<html>
<head>
    <title>Withdrawal Requests</title>
    <!-- <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css"> -->
    <!-- <script src="https://cdn.jsdelivr.net/npm/jquery@3.5.1/dist/jquery.slim.min.js"></script> -->
    <!-- <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script> -->
    <style>
        body { background: #f8f9fa; }
        .badge-rejected {
            background-color: #ff4d4d; 
            color: white;
            padding: 5px 10px;
            border-radius: 12px;
            font-weight: 600;
            font-size: 0.9rem;
        }
    </style>
</head>
<body>
<div class="container mt-5">
    <h2 class="mb-4 text-center" style="margin-top:70px;">All Withdrawal Requests</h2>
    <table class="table table-bordered text-center bg-white shadow-sm">
        <thead class="table-dark">
            <tr>
                <th>ID</th>
                <th>User ID</th>
                <th>Username</th>
                <th>Amount</th>
                <th>Request Time</th>
                <th>Status</th>
                <th>Approved Amount</th>
                <th>Description</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
        <?php while ($row = mysqli_fetch_assoc($result)): ?>
            <tr>
                <td><?= $row['id']; ?></td>
                <td><?= $row['user_id']; ?></td>
                <td><?= htmlspecialchars($row['name'] ?? '--'); ?></td>
                <td>₹<?= number_format($row['amount'], 2); ?></td>
                <td><?= $row['request_time']; ?></td>
                <td>
                    <?php
                        if ($row['status'] === '1') {
                            echo "<span class='badge bg-success'>Approved</span>";
                        } elseif ($row['status'] === '2') {
                            echo "<span class='badge badge-rejected'>Rejected</span>";
                        } else {
                            echo "<span class='badge bg-warning text-dark'>Pending</span>";
                        }
                    ?>
                </td>
                <td><?= $row['approved_amount'] !== null ? "₹" . number_format($row['approved_amount'], 2) : '--'; ?></td>
                <td><?= !empty($row['description']) ? htmlspecialchars($row['description']) : '--'; ?></td>
                <td>
                    <?php if ($row['status'] === '0'): ?>
                        <button class="btn btn-success btn-sm" data-toggle="modal" data-target="#approveModal<?= $row['id']; ?>">Approve</button>
                        <button class="btn btn-danger btn-sm" data-toggle="modal" data-target="#rejectModal<?= $row['id']; ?>">Reject</button>
                    <?php else: ?>
                        <span class="text-muted">No actions</span>
                    <?php endif; ?>
                </td>
            </tr>

            <!-- APPROVE MODAL -->
            <div class="modal fade" id="approveModal<?= $row['id']; ?>" tabindex="-1" >
                <div class="modal-dialog" style="background-color:#f8f9fa;">
                    <form method="POST" class="modal-content" >
                        <div class="modal-header bg-success text-white">
                            <h5 class="modal-title">Approve Withdrawal</h5>
                            <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
                        </div>
                        <div class="modal-body " style="background-color:#f8f9fa;">
                            <p>User ID: <strong><?= $row['user_id']; ?></strong></p>
                            <p>Requested Amount: ₹<?= number_format($row['amount'], 2); ?></p>
                            <div class="form-group">
                                <label>Approved Amount</label>
                                <input type="number" name="approved_amount" class="form-control" value="<?= $row['amount']; ?>" step="0.01" required>
                            </div>
                            <div class="form-group">
                                <label>Description / Remarks</label>
                                <textarea name="approve_description" class="form-control" rows="3" placeholder="Enter approval remarks..." required></textarea>
                            </div>
                            <input type="hidden" name="approve_id" value="<?= $row['id']; ?>">
                        </div>
                        <div class="modal-footer">
                            <button type="submit" class="btn btn-success">Confirm Approve</button>
                            <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- REJECT MODAL -->
            <div class="modal fade" id="rejectModal<?= $row['id']; ?>" tabindex="-1">
                <div class="modal-dialog"  style="background-color:#f8f9fa;">
                    <form method="POST" class="modal-content" >
                        <div class="modal-header bg-danger text-white">
                            <h5 class="modal-title">Reject Withdrawal</h5>
                            <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
                        </div>
                        <div class="modal-body" >
                            <p>Are you sure you want to reject withdrawal request from User <strong><?= $row['user_id']; ?></strong>?</p>
                            <p>Requested Amount: ₹<?= number_format($row['amount'], 2); ?></p>
                            <div class="form-group">
                                <label>Rejection Reason</label>
                                <textarea name="reject_description" class="form-control" rows="3" placeholder="Enter rejection reason..." required></textarea>
                            </div>
                            <input type="hidden" name="reject_id" value="<?= $row['id']; ?>">
                        </div>
                        <div class="modal-footer">
                            <button type="submit" class="btn btn-danger">Confirm Reject</button>
                            <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                        </div>
                    </form>
                </div>
            </div>
        <?php endwhile; ?>
        </tbody>
    </table>
</div>
</body>
</html>
