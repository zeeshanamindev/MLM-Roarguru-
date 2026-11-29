<?php
session_start();
include 'db.php';
include("../GlobalClass.php");

// $user_id = $_GET['user_id'];

$user_id = $_SESSION['user_id'];
$data = GlobalClass::ShowBonus($user_id);

// User Detail Fetch
$stmt = $con->prepare("SELECT id,custom_id, name, phone,mlm_level FROM users WHERE id=?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

//   echo "<pre>";
//         print_r($data);
//         echo "</pre>";
?>
<!DOCTYPE html>
<html>
<head>
    <title>User Global Tree</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
<style>

/* 🔥 FIX 1 — Remove horizontal scroll completely */
html, body {
    overflow-x: hidden !important;
    width: 100%;
}

/* 🔥 FIX 2 — Make tables responsive */
.table-responsive {
    width: 100%;
    overflow-x: auto;
}

/* 🔥 FIX 3 — Sidebar + Page wrapper responsive */
.page-wrapper {
    margin-left: 260px;
    padding: 40px;
}

@media(max-width: 768px) {

    #page-wrapper,
    .page-wrapper {
        margin-left: 0 !important;
        padding: 20px !important;
    }

    .sidebar {
        width: 220px;
        position: absolute;
        left: -220px;
        transition: 0.3s ease-in-out;
    }

    .sidebar.active {
        left: 0;
    }

    #toggleBtn {
        position: fixed;
        top: 15px;
        left: 15px;
        z-index: 9999;
    }
}
/* Force hide display:none items on all mobile sizes */
@media (max-width: 768px) {
    .force-hide {
        display: none !important;
    }
}
.force-hide {
    display: none !important;
    visibility: hidden !important;
    opacity: 0 !important;
    height: 0 !important;
    overflow: hidden !important;
    pointer-events: none !important;
}
</style>
</head>
<body>
    <?php include 'sidebar.php'; ?>
<div id="page-wrapper" class="page-wrapper">
        <div class="container-fluid">
            <br/>
            <!-- CENTER BUTTON -->
            <div class="d-flex justify-content-center align-items-center" 
                 style="height: 20vh;">
                <a class="btn btn-success btn-lg px-5 py-2" href="dash.php">
                      Back to  dashboard
                 </a>               
            </div>

           <div class="mt-4">

            <div class="card shadow">
                <div class="card-body">
                    <h3 class="mb-2">Bonus Tree</h3>

                    <p>
                        <!-- <strong>User ID:</strong> <?= $user['id'] ?><br> -->
                        <strong>Name:</strong> <?= $user['name'] ?><br>
                        <strong>Id:</strong> <?= $user['custom_id'] ?><br>
                        <strong>phone:</strong> <?= $user['phone'] ?><br>
                        <strong>Level:</strong> <?= $user['mlm_level'] ?>
                    </p>

                    <hr>

                    <!-- LEVEL WISE MEMBERS -->
                    <h4 class="mb-3  force-hide">Level-wise Members</h4>

                    <table class="table table-bordered table-striped  force-hide">
                        <thead class="table-dark">
                            <tr>
                                <th width="120">Level</th>
                                <th>Members (ID - Name - phone)</th>
                            </tr>
                        </thead>

                        <tbody>
                            <?php foreach ($data["levels"] as $level => $members): ?>
                                <tr>
                                    <td class="fw-bold">Level <?= $level ?></td>
                                    <td>
                                        <?php
                                        if (empty($members)) {
                                            echo "<i>No Members</i>";
                                        } else {
                                            foreach ($members as $memberId) {

                                                // Fetch member detail
                                                $st = $con->prepare("SELECT id,name,custom_id,phone FROM users WHERE id=?");
                                                $st->bind_param("i", $memberId);
                                                $st->execute();
                                                $m = $st->get_result()->fetch_assoc();

                                                // echo "<div class='mb-1'>
                                                //         <span class='badge bg-primary'>ID: {$m['custom_id']}</span>
                                                //         <span class='ms-2'>{$m['name']}</span>
                                                //         <span class='text-muted ms-2'>({$m['phone']})</span>
                                                //     </div>";
                                            }
                                        }
                                        ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>

                    <hr>

                    <!-- LEVEL STATUS -->
                    <h4>Level Status</h4>
                    <table class="table table-bordered text-center">
                        <thead class="table-dark">
                            <tr>
                                <th>Level</th>
                                <th>Required</th>
                                <th>Present</th>
                                <th>Pending</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($data["level_status"] as $lvl => $st): ?>
                                <tr>
                                    <td>Level <?= $lvl ?></td>
                                    <td><?= $st["required"] ?></td>
                                    <td class="text-success fw-bold"><?= $st["present"] ?></td>
                                    <td class="text-danger fw-bold"><?= $st["pending"] ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>

                    <h4 class="mt-4  force-hide">Global Income</h4>

                    <table class="table table-bordered text-center  force-hide">
                        <thead class="table-dark">
                            <tr>
                                <th>From User</th>
                                <th>Date</th>
                                <th>Amount</th>
                            </tr>
                        </thead>

                        <tbody>
                        <?php if (!empty($data["bonus_list"])): ?>
                            <?php foreach ($data["bonus_list"] as $c): ?>

                                <?php
                                    // Fetch member detail
                                    $st = $con->prepare("SELECT name, custom_id FROM users WHERE id = ?");
                                    $st->bind_param("i", $c["from_user_id"]);
                                    $st->execute();
                                    $u = $st->get_result()->fetch_assoc();
                                ?>

                                <tr>
                                    <td>
                                        <!-- <b>ID:</b> <?= $u["custom_id"] ?> <br>
                                        <b>Name:</b> <?= $u["name"] ?> -->
                                    </td>
                                    <td><?= $c["created_at"] ?></td>
                                    <td class="fw-bold text-success"><?= $c["amount"] ?></td>
                                </tr>

                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="3"><i>No Commission Found</i></td>
                            </tr>
                        <?php endif; ?>
                    </tbody>

                    </table>


                    <h5 class="mt-3">
                        <strong>Total Members:</strong> <?= $data["total"] ?><br>
                        <!-- <strong>Global Team:</strong> <?= $data["global_team"] ?><br>
                        <strong>Direct Team:</strong> <?= $data["direct_team"] ?><br> -->
                    </h5>

                    <!-- Global MEMBERS -->
                    <h4 class="mb-3 ">Global Member(Total:- <?= $data["global_team"] ?>)</h4>

                    <table class="table table-bordered table-striped  ">
                        <thead class="table-dark">
                            <tr>
                                <th width="120">Members (ID)</th>
                                <th>Name</th>                                
                            </tr>
                        </thead>

                        <tbody>
                            <?php if (!empty($data["global_team_list"])): ?>
                                <?php foreach ($data["global_team_list"] as $c): ?>

                                    <?php
                                        // Fetch member detail
                                        $st = $con->prepare("SELECT name, custom_id FROM users WHERE id = ?");
                                        $st->bind_param("i", $c["id"]);
                                        $st->execute();
                                        $u = $st->get_result()->fetch_assoc();
                                    ?>

                                    <tr>
                                        <td>
                                            <?= $u["custom_id"] ?>
                                            
                                        </td>
                                        <td><?= $u["name"] ?></td>
                                    </tr>

                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="3"><i>No Member Found</i></td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>

                    <hr>

                    <!-- Global MEMBERS -->
                    <h4 class="mb-3 ">Direct Member(Total:- <?= $data["direct_team"] ?>)</h4>

                    <table class="table table-bordered table-striped  ">
                        <thead class="table-dark">
                            <tr>
                                <th width="120">Members (ID)</th>
                                <th>Name</th>
                            </tr>
                        </thead>

                        <tbody>
                            <?php if (!empty($data["direct_team_list"])): ?>
                                <?php foreach ($data["direct_team_list"] as $c): ?>

                                    <?php
                                        // Fetch member detail
                                        $st = $con->prepare("SELECT name, custom_id FROM users WHERE id = ?");
                                        $st->bind_param("i", $c["id"]);
                                        $st->execute();
                                        $u = $st->get_result()->fetch_assoc();
                                    ?>

                                    <tr>
                                        <td>
                                            <?= $u["custom_id"] ?>
                                            
                                        </td>
                                        <td><?= $u["name"] ?></td>
                                    </tr>

                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="3"><i>No Member Found</i></td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>

                    <hr>

                </div>
            </div>
        </div>


        </div>
    </div>

</script>
</body>
</html>
