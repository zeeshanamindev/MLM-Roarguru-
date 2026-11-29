<?php
// Enable error reporting for debugging
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Start session at the very top
session_start();

// Include sidebar and database connection

include 'db.php';

// Check if user is logged in
if (!isset($_SESSION['custom_id'])) {
    die("Please log in first.");
}

$custom_id = $_SESSION['custom_id'];

// Step 1: Get user_id and name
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

// Step 2: Fetch commission records
$query2 = "select  ROW_NUMBER() OVER (ORDER BY created_at_1) AS SNo,
    created_at,
    Description,
    amount,
    AmtType from(SELECT DATE_FORMAT(c.created_at, '%d/%m/%Y %H:%i:%s') as created_at, 
    ifnull(concat(CASE WHEN c.type = 'commission' THEN 'Working Income' WHEN c.type = 'bonus' THEN 'Global Income' ELSE '' END , '-(' , u.name , '-', u.custom_id , ' Level-' , c.level , ')'),'') as Description,
    c.amount ,1 as AmtType,c.created_at as created_at_1
    FROM commissions c
    LEFT JOIN users u ON c.from_user_id = u.id
    WHERE c.user_id = ?
    union all
    SELECT DATE_FORMAT(request_time, '%d/%m/%Y %H:%i:%s') as created_at, 'Withdrawl' as Description, 
    approved_amount as amount,2 as AmtType,request_time as created_at_1
    FROM withdrawal_requests
    WHERE user_id=? and status=1) as a
    order by created_at_1";

    $stmt2 = $con->prepare($query2);
    $stmt2->bind_param("ii", $user_id, $user_id);
    $stmt2->execute();
    $Ledger1 = $stmt2->get_result();
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Passbook - <?php echo htmlspecialchars($user_name); ?></title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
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
        h2 { font-weight: 600; color: #343a40; text-align: center; margin-bottom: 30px; }
        table th, table td { text-align: center; vertical-align: middle; }
        .table-responsive { overflow-x: auto; -webkit-overflow-scrolling: touch; }
        #download { margin-bottom: 20px; border: none; border-radius: 5px; background-color: #007bff; color: white; padding: 5px 10px; cursor:pointer; }
        @media (max-width: 768px) {
            h2 { font-size: 1.3rem; }
            table th, table td { font-size: 0.85rem; white-space: nowrap; }
            #download { margin-left: 0 !important; width: 100%; }
        }
    </style>
</head>

<body>

<div class="d-flex" style="min-height:100vh;">
    <!-- Sidebar -->
    <div class="hide-in-pdf" style="width: 250px;">
        <?php include('sidebar.php'); ?>
    </div>

    <!-- Main content -->
    <div class="flex-grow-1 container-wrapper">
        <div class="hide-in-pdf">
            <button id="download">Download PDF <i class="fa-solid fa-circle-down"></i></button>
        </div>

        <div id="passbook">
            <h2>User Passbook - <?php echo htmlspecialchars($user_name); ?> (<?php echo htmlspecialchars($custom_id); ?>)</h2>

            <div class="table-responsive mt-3">
                <table class="table table-bordered table-hover align-middle" id="tblLedger">
                    <thead class="table-dark">
                        <tr>
                            <th>#</th>
                            <th>Date</th>
                            <th>Description</th>
                            <th>Wallet Credit</th>
                            <th>Wallet Debit</th>
                            <th>Balance</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php
                    $sn = 1;
                    $balance = 0;

                    if ($Ledger1->num_rows > 0) {
                        while ($row = $Ledger1->fetch_assoc()) {
                            echo "<tr>
                                <td>" . htmlspecialchars($row['SNo'] ?? '-') . "</td>
                                <td>" . htmlspecialchars($row['created_at'] ?? '') . "</td>
                                <td>" . htmlspecialchars($row['Description'] ?? '') . "</td>";
                            
                            if($row['AmtType']==1){
                                $balance += $row['amount'];
                                echo "<td class='text-success'>₹" . number_format($row['amount'], 2) . "</td>";
                                echo "<td></td>";
                                echo "<td>₹" . number_format($balance, 2) . "</td>";
                            } else if($row['AmtType']==2){
                                $balance -= $row['amount'];                             
                                echo "<td></td>";
                                echo "<td class='text-danger'>₹" . number_format($row['amount'], 2) . "</td>";
                                echo "<td>₹" . number_format($balance, 2) . "</td>";                           
                            }
                            echo "</tr>";
                        }
                    } else {
                        echo "<tr><td colspan='6' class='text-center'>No income records found.</td></tr>";
                    }
                    ?>
                    </tbody>
                    <tfoot class="table-light">
                        <tr>
                            <th colspan="5" class="text-end">Balance</th>
                            <th class="text-success">₹<?php echo number_format($balance, 2); ?></th>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- ✅ REQUIRED LIBRARIES -->
<script src="https://code.jquery.com/jquery-3.6.4.min.js"></script>
<script src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.4/js/dataTables.bootstrap5.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>

<script>
$(document).ready(function() {
    $('#tblLedger').DataTable(); // default pagination, search, etc.
});

document.getElementById("download").addEventListener("click", () => {
    // Hide elements that shouldn't appear in PDF
    document.querySelectorAll('.hide-in-pdf').forEach(el => el.style.display = 'none');

    const report = document.getElementById("passbook");

    html2canvas(report, { scale: 2 }).then(canvas => {
        const imgData = canvas.toDataURL('image/png');
        const { jsPDF } = window.jspdf;
        const pdf = new jsPDF('p', 'pt', 'a4');

        const pageWidth = pdf.internal.pageSize.getWidth();
        const pageHeight = pdf.internal.pageSize.getHeight();

        const imgProps = pdf.getImageProperties(imgData);
        const imgHeight = (imgProps.height * pageWidth) / imgProps.width;
        let heightLeft = imgHeight;
        let position = 0;

        pdf.addImage(imgData, 'PNG', 0, position, pageWidth, imgHeight);
        heightLeft -= pageHeight;

        while (heightLeft > 0) {
            position = heightLeft - imgHeight;
            pdf.addPage();
            pdf.addImage(imgData, 'PNG', 0, position, pageWidth, imgHeight);
            heightLeft -= pageHeight;
        }

        pdf.save("user_passbook.pdf");

        // ✅ Show hidden elements again after PDF generation
        document.querySelectorAll('.hide-in-pdf').forEach(el => el.style.display = '');
    });
});
</script>

</body>
</html>
