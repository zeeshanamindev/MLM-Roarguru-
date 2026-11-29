<?php
session_start();
include 'db.php';

if (!isset($_SESSION['custom_id'])) {
    die("Session not set. Please login again.");
}

$custom_id = $_SESSION['custom_id'];
$id = $_GET['id'];

// Get user details

// $stmt = $con->prepare("SELECT id, name FROM users WHERE custom_id = ?");
$stmt = $con->prepare("SELECT id, name FROM users WHERE id = ?");

// $stmt->bind_param("s", $custom_id);
$stmt->bind_param("s", $id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

if (!$user) {
    echo "User not found.";
    exit;
}

$user_id = $user['id'];
$user_name = $user['name'];

/**
 * Recursive function to fetch all downline members with details.
 */
function getTeamMembers($con, $rootId) {

    $queue   = [$rootId];
    $visited = [$rootId];     // root already visited
    $members = [];

    while (!empty($queue)) {

        $current = array_shift($queue);

        // SAFE Query – Same as ShowBonus()
        $stmt = $con->prepare("
            SELECT 
                u.id,
                CONCAT(u.name,' (Id:',u.custom_id,')') AS name,
                u.gender,
                u.createdat,
                u.mlm_level,
                u.parent_id,
                u.sponsors,
                CONCAT(u1.name,' (Id:',u1.custom_id,')') AS spons_name,
                u1.id AS spons_id,
                CONCAT(u2.name,' (Id:',u2.custom_id,')') AS parent_name,
                u2.id AS parent_id
            FROM users AS u
            LEFT JOIN users AS u1 ON u.sponsors = u1.id
            LEFT JOIN users AS u2 ON u.parent_id = u2.id
            WHERE (u.parent_id = ?) and (u.id<>u.sponsors or u.id<>u.parent_id )
        ");
        $stmt->bind_param("i", $current);
        $stmt->execute();
        $result = $stmt->get_result();

        while ($row = $result->fetch_assoc()) {

            $cid = (int)$row['id'];

            // Prevent duplicates (REAL CHECK)
            if (!in_array($cid, $visited, true)) {

                $visited[] = $cid;
                $members[] = $row;
                $queue[]   = $cid;  // BFS continue
            }
        }
    }

    return $members;
}

function getTeamMembers_29112025_1($con, $parent_id) {
    $queue = [$parent_id];
    $visited = [];
    $members = [];

    while (!empty($queue)) {
        $current = array_shift($queue);

        if (in_array($current, $visited)) {
            continue;
        }
        $visited[] = $current;

        $query = "
            SELECT 
                u.id,
                CONCAT(u.name,' (Id:',u.custom_id,')') AS name,
                u.gender,
                u.createdat,
                u.mlm_level,
                CONCAT(u1.name,' (Id:',u1.custom_id,')') AS spons_name,
                u1.id AS spons_id
            FROM users AS u
            LEFT JOIN users AS u1 ON u.parent_id = u1.id
            WHERE 
                u.parent_id = ?
                AND u.id <> u.parent_id
        ";

        $stmt = $con->prepare($query);
        $stmt->bind_param("i", $current);
        $stmt->execute();
        $result = $stmt->get_result();

        while ($row = $result->fetch_assoc()) {

            $members[] = $row;     // add node
            $queue[] = $row['id']; // next level
        }
    }

    return $members;
}

function getTeamMembers_18112025($con, $parent_id, &$members = [], &$visited = []) {
    // Prevent infinite loop if any circular reference
    if (in_array($parent_id, $visited)) {
        return;
    }
    $visited[] = $parent_id;

    $str="SELECT u.id, concat(u.name,' (Id:',u.custom_id,')') as name, ".
         "u.gender,u.createdat,u.mlm_level,".
         " concat(u1.name,' (Id:',u1.custom_id,')') as spons_name,u1.id as spons_id".
         " FROM users as u".
         " left join users as u1 on u.sponsors=u1.id".
         " WHERE u.sponsors = ? and u.id <> u.parent_id AND u.id <> u.sponsors";
    $stmt = $con->prepare($str);
    $stmt->bind_param("i", $parent_id);
    $stmt->execute();
    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {
        // Add this user to the list
        $members[] = $row;
        // Fetch their downline recursively
        getTeamMembers($con, $row['id'], $members, $visited);
    }

    return $members;
}

// Fetch all team members (downline)
$team_members = [];
// getTeamMembers($con, $user_id, $team_members); //Commented by mrityunjay panday 18/11/2025
$team_members = getTeamMembers($con, $user_id); //Added by mrityunjay panday 18/11/2025

// Count
$total_team = count($team_members);
?>

<!DOCTYPE html>
<html>
<head>
    <title><?php echo htmlspecialchars($user_name); ?>'s Team</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="css/style.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.4.1/dist/css/bootstrap.min.css" integrity="sha384-Vkoo8x4CGsO3+Hhxv8T/Q5PaXtkKtu6ug5TOeNV6gBiFeWPGFN9MuhOf23Q9Ifjh" crossorigin="anonymous">

    <style>
        body {
            background: #f3f4f6;
            font-family: Arial, sans-serif;
        }
        .main {
            margin-top: 120px;
            padding: 20px;
        }
        .card {
            background: #fff;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.1);
        }
        h2 {
            color: #2e7d32;
            margin-bottom: 10px;
        }
        .count {
            font-size: 28px;
            font-weight: bold;
            color: #388e3c;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 25px;
        }
        th, td {
            padding: 10px 15px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }
        th {
            background: #1ABC9C;
            color: white;
        }
        tr:hover {
            background: #e8f5e9;
        }
    </style>
</head>
<body>
<?php include 'sidebar.php'; ?>

<div class="main">
    <a href="team.php" class="btn btn-warning">Back to Main Team</a>
    <div class="card">

        <h2><?php echo htmlspecialchars($user_name); ?>'s Global Team</h2>
        <p>Total Team Members: <span class="count"><?php echo $total_team; ?></span></p>

        <?php if (!empty($team_members)) : ?>
        <div class="table-responsive">
  <table class="table table-bordered table-striped table-hover align-middle">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Member Name</th>
                        <th>Gender</th>
                        <th>Level</th>                        
                        <th>Parent</th>
                        <th>Rferal</th>
                        <th>Join Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($team_members as $index => $member): ?>
                        <tr>
                            <td><?php echo $index + 1; ?></td>
                            <td><a href='team_details.php?id=<?=$member['id']?>'><?php echo htmlspecialchars($member['name']); ?></a></td>
                            <td><?php echo htmlspecialchars(ucfirst($member['gender'] ?? 'N/A')); ?></td>
                            <td><?php echo htmlspecialchars($member['mlm_level']); ?></td>                                                       
                            <td><a href='team_details.php?id=<?=$member['parent_id']?>'><?php echo htmlspecialchars($member['parent_name']); ?></a></td>
                            <td><a href='team_details.php?id=<?=$member['spons_id']?>'><?php echo htmlspecialchars($member['spons_name']); ?></a></td>
                            <td><?php echo htmlspecialchars($member['createdat'] ?? 'N/A'); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
           </div>
        <?php else : ?>
            <p style="margin-top:20px;">No team members found.</p>
        <?php endif; ?>
    </div>
</div>

</body>
</html>
