<?php

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['approve_id'])) {
    $id = $_POST['approve_id'];
    $approved_amount = $_POST['approved_amount'];
    mysqli_query($con, "UPDATE withdrawal_requests SET status='approved', approved_amount='$approved_amount' WHERE id=$id");
    header("Location: withdrawal_data_show.php");
    exit;
}


?>