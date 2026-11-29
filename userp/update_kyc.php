<?php
include 'db.php';

if (!isset($_GET['id'])) {
    die("Invalid request. ID not provided.");
}

$id = $_GET['id'];
$select = "SELECT * FROM kyc_data WHERE id = '$id'";
$query = mysqli_query($con, $select);
$data = mysqli_fetch_assoc($query);

if (!$data) {
    die("No data found for ID: $id");
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name           = mysqli_real_escape_string($con, $_POST['name']);
    $bank_name      = mysqli_real_escape_string($con, $_POST['bank_name']);
    $account_number = mysqli_real_escape_string($con, $_POST['account_number']);
    $ifsc_code      = mysqli_real_escape_string($con, $_POST['ifsc_code']);

    function uploadFileUpdate($fieldName, $oldFile) {
        if (isset($_FILES[$fieldName]) && $_FILES[$fieldName]['error'] == 0) {
            $filename = basename($_FILES[$fieldName]["name"]);
            $targetPath = "my_image/" . time() . "_" . $filename;
            move_uploaded_file($_FILES[$fieldName]["tmp_name"], $targetPath);
            return $targetPath;
        }
        return $oldFile;
    }

    $aadhar_front = uploadFileUpdate('aadhar_front', $data['aadhar_front']);
    $aadhar_back  = uploadFileUpdate('aadhar_back', $data['aadhar_back']);
    $pan_card     = uploadFileUpdate('pan_card', $data['pan_card']);

    $update = "UPDATE kyc_data SET 
                name='$name', 
                bank_name='$bank_name', 
                account_number='$account_number', 
                ifsc_code='$ifsc_code',
                aadhar_front='$aadhar_front',
                aadhar_back='$aadhar_back',
                pan_card='$pan_card'
               WHERE id='$id'";

    $update_query = mysqli_query($con, $update);

    if ($update_query) {
        header("Location: view.php?id=$id");
        exit;
    } else {
        echo "<script>alert('Update failed: " . mysqli_error($con) . "');</script>";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
  <title>Update KYC</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<?php include 'sidebar.php' ?>
<body class="bg-light">
<div class="container py-4">
  <div class="col-md-7 m-auto">
  <h2>Update KYC Details</h2>
  <form method="POST" enctype="multipart/form-data" class="bg-white p-4 shadow-sm rounded">

    <div class="mb-3">
      <label>Name</label>
      <input type="text" name="name" value="<?php echo $data['name']; ?>" class="form-control" required>
    </div>

    <div class="mb-3">
      <label>Bank Name</label>
      <input type="text" name="bank_name" value="<?php echo $data['bank_name']; ?>" class="form-control" required>
    </div>

    <div class="mb-3">
      <label>Account Number</label>
      <input type="text" name="account_number" value="<?php echo $data['account_number']; ?>" class="form-control" required>
    </div>

    <div class="mb-3">
      <label>IFSC Code</label>
      <input type="text" name="ifsc_code" value="<?php echo $data['ifsc_code']; ?>" class="form-control" required>
    </div>

    <div class="mb-3">
      <label>Aadhar Front</label><br>
      <img src="<?php echo $data['aadhar_front']; ?>" width="150"><br>
      <input type="file" name="aadhar_front" class="form-control mt-2">
    </div>

    <div class="mb-3">
      <label>Aadhar Back</label><br>
      <img src="<?php echo $data['aadhar_back']; ?>" width="150"><br>
      <input type="file" name="aadhar_back" class="form-control mt-2">
    </div>

    <div class="mb-3">
      <label>PAN Card</label><br>
      <img src="<?php echo $data['pan_card']; ?>" width="150"><br>
      <input type="file" name="pan_card" class="form-control mt-2">
    </div>

    <button type="submit" class="btn btn-success">Update</button>
    <a href="view.php?id=<?php echo $data['id']; ?>" class="btn btn-secondary">Cancel</a>
  </form>
</div>
</div>
</body>
</html>
