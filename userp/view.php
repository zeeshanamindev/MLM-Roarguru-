<?php
include 'db.php';

if (isset($_GET['id'])) {
    $id = $_GET['id'];

    $select = "SELECT * FROM kyc_data WHERE id = '$id'";
    $query = mysqli_query($con, $select);
    $data = mysqli_fetch_assoc($query);

    if (!$data) {
        echo "<h4>No data found for ID: $id</h4>";
        exit;
    }
} else {
    echo "<h4>Invalid request. ID not provided.</h4>";
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>User Full KYC Details</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    .kyc-image {
      max-width: 100%;
      max-height: 200px;
      border: 1px solid #ccc;
      padding: 5px;
      border-radius: 5px;
      margin-bottom: 10px;
    }
  </style>
</head>

<?php include 'sidebar.php' ?>
<body class="bg-light">
  <div class="container py-4">
    <div class="col-md-7 m-auto">
    <h2 class="mb-4">KYC Details - ID #<?php echo $data['id']; ?></h2>

    <div class="row mb-4">
      <?php if (!empty($data['aadhar_front'])) { ?>
      <div class="col-md-4">
        <label><strong>Aadhar Front</strong></label><br>
        <img src="<?php echo $data['aadhar_front']; ?>" class="kyc-image" alt="Aadhar Front">
      </div>
      <?php } ?>

      <?php if (!empty($data['aadhar_back'])) { ?>
      <div class="col-md-4">
        <label><strong>Aadhar Back</strong></label><br>
        <img src="<?php echo $data['aadhar_back']; ?>" class="kyc-image" alt="Aadhar Back">
      </div>
      <?php } ?>

      <?php if (!empty($data['pan_card'])) { ?>
      <div class="col-md-4">
        <label><strong>PAN Card</strong></label><br>
        <img src="<?php echo $data['pan_card']; ?>" class="kyc-image" alt="PAN Card">
      </div>
      <?php } ?>
    </div>

    <table class="table table-bordered bg-white">
      <tr>
        <th>Name</th>
        <td><?php echo $data['name']; ?></td>
      </tr>
      <tr>
        <th>Bank Name</th>
        <td><?php echo $data['bank_name']; ?></td>
      </tr>
      <tr>
        <th>Account Number</th>
        <td><?php echo $data['account_number']; ?></td>
      </tr>
      <tr>
        <th>IFSC Code</th>
        <td><?php echo $data['ifsc_code']; ?></td>
      </tr>
      
      <tr>
        <th>Submitted On</th>
        <td><?php echo isset($data['submitted_at']) ? $data['submitted_at'] : 'N/A'; ?></td>
      </tr>
          

    </table>

<a href="update_kyc.php?id=<?php echo $data['id']; ?>" class="btn btn-primary mt-3">Update KYC</a>
  </div>
  </div>
</body>
</html>
