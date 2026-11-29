<?php
session_start();
include 'db.php';

// Validate session
if (!isset($_SESSION['custom_id'])) {
    die("Session expired. Please log in again.");
}

// $custom_id = $_SESSION['custom_id'];
$custom_id =  $_GET['id'];;
$stmt = $con->prepare("SELECT * FROM users WHERE custom_id = ?");
$stmt->bind_param("s", $custom_id);
$stmt->execute();
$result = $stmt->get_result();
$root_user = $result->fetch_assoc();

$user_name = $root_user['name'];

if (!$root_user) {
    die("User not found.");
}

function fetchDownlineUsers($con, $user_id) {

    $queue = [$user_id];
    $downline = [];
    $visited = [$user_id];
    

    while (!empty($queue)) {

        $current = array_shift($queue);

        //  $stmt1 = $con->prepare("
        //     SELECT users.*,'Direct' as team_type
        //     FROM users
        //     WHERE (sponsors = ?)
        //       AND id <> ?
        // ");
        // $stmt1->bind_param("ii", $current, $current);
        // $stmt1->execute();
        // $res1 = $stmt1->get_result();

        // while ($row = $res1->fetch_assoc()) {

        //     $cid = (int)$row['id'];
        //     $downline[] = $row;
        // }

       $stmt = $con->prepare("
            SELECT 
                id, name, custom_id, gender, parent_id, sponsors,
                'Global' AS team_type
            FROM users
            WHERE parent_id = ?
            AND id <> ?
        ");
        $stmt->bind_param("ii", $current, $current);
        $stmt->execute();
        $res = $stmt->get_result();

       

        while ($row = $res->fetch_assoc()) {

            $cid = (int)$row['id'];

            if (!in_array($cid, $visited)) {
                $visited[] = $cid;
                $downline[] = $row;
                $queue[] = $cid;
            }
        }
    }

    return $downline;
}


//  Fetch all users in DOWNLINE of logged-in user
function fetchDownlineUsers_29112025_1($con, $parent_id) {
    $queue = [$parent_id];
    $downline = [];

    while (!empty($queue)) {
        $current = array_shift($queue);

        $stmt = $con->prepare("SELECT * FROM users WHERE parent_id = ? ORDER BY id ASC");
        $stmt->bind_param("i", $current);
        $stmt->execute();
        $children = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

        foreach ($children as $child) {
            //=========Added by zeshan 10112025==========
            if ($child['id'] == $child['parent_id']) {
                // Skip if user refers to themselves
                continue;
            }
            //=========Added by zeshan 10112025 End==========

           
            $downline[] = $child;
            $queue[] = $child['id'];
        }
    }

    return $downline;
}
function fetchDownlineUsers_10112025_1($con, $parent_id) {
    $queue = [$parent_id];
    $downline = [];

    while (!empty($queue)) {
        $current = array_shift($queue);

        $stmt = $con->prepare("SELECT * FROM users WHERE parent_id = ? ORDER BY id ASC");
        $stmt->bind_param("i", $current);
        $stmt->execute();
        $children = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

        foreach ($children as $child) {
            $downline[] = $child;
            // $queue[] = $child['id']; //For adding tree for all user
        }
    }

    return $downline;
}


// Get all downline users of current logged-in user
$all_users = fetchDownlineUsers($con, $root_user['id']);

//  Build tree level-by-level
function buildUserTree($root_user, $users) {
    $tree = [];
    $queue = [];
    $root_user['team_type'] = 'Self'; // default type
    $queue[] = ['user' => $root_user, 'level' => 1];
    $index = 0;

    while (!empty($queue)) {
        $parent = array_shift($queue);
        $tree[] = $parent;

        // Add up to 3 children for this parent
        for ($i = 0; $i < 3 && $index < count($users); $i++) {
            $child = $users[$index];
            $queue[] = ['user' => $child, 'level' => $parent['level'] + 1];
            $index++;
        }
    }

    //==========This is not necessaray for showing all user=============
    // Add leftover users (if any) to next level
    // while ($index < count($users)) {
    //     $tree[] = ['user' => $users[$index], 'level' => $parent['level'] + 1];
    //     $index++;
    // }
    //==========This is not necessaray for showing all user End=============

    return $tree;
}

$tree_array = buildUserTree($root_user, $all_users);

//  Render tree
function renderTree($tree) {
    if (empty($tree)) return;

    $current_level = $tree[0]['level'];
    echo "<ul>";
    foreach ($tree as $node) {
        if ($node['level'] != $current_level) {
            echo "</ul><ul>"; // Start new level
            $current_level = $node['level'];
        }
        echo "<li>";
        renderUserBox($node['user']);
        echo "</li>";
    }
    echo "</ul>";
}

//  Render user box
function renderUserBox_10112025($user) {
    $icon = ($user['gender'] === 'female')
        ? 'https://cdn-icons-png.flaticon.com/512/427/427735.png'
        : 'https://cdn-icons-png.flaticon.com/512/427/427735.png';
	
	//$tree_icon = "<img src='https://cdn-icons-png.flaticon.com/512/427/427735.png' width='14' alt='Tree' style='margin-bottom:2px;'> ";
 
    echo "
   <a href='tree_details.php?id={$user['custom_id']}' title='click here to show direct member'>
    <div class='user-box'>
	
        <img src='$icon' width='40' height='40' alt='User'>
        <div class='user-name'>{$user['name']}</div>
        <div class='user-id'>{$user['custom_id']}</div>
    </div>
   </a>
    ";
}

function renderUserBox($user) {
    // Assuming gender is stored as 'male' or 'female'
    $gender = strtolower($user['gender'] ?? 'male'); // Default male if not set

    // Choose appropriate icon
    // $icon = $gender === 'female'
    //     ? "<i class='fa-solid fa-venus text-danger'></i>"   // Female icon (pink/red)
    //     : "<i class='fa-solid fa-mars text-primary'></i>";  // Male icon (blue)
    if ($gender === 'female') {
        $icon = "images/female_icon.png"; // put your female image path
        $bg = "#ffe6f2"; // light pink
    } else {
        $icon = "images/male-icon.jpg"; // put your male image path
        $bg = "#e6f0ff"; // light blue
    }

    echo "
    <a href='tree_details.php?id={$user['custom_id']}'  title='click here to show direct member'>
   <div class='user-box' style=\"
        background:$bg;
        display:inline-block;
        padding:20px 25px;
        border:2px solid #ccc;
        border-radius:15px;
        text-align:center;
        margin:10px;
        box-shadow:0 4px 10px rgba(0,0,0,0.15);
        min-width:120px;
        min-height:120px;
    \">
        
         <h6 style='display:block; margin-bottom:5px; font-size:10px;font-weight:bold'><span>" . htmlspecialchars($user['name']) . "</span><br/>Id:<span>".  htmlspecialchars($user['custom_id']) . "</span><br/>Team:<span>".  htmlspecialchars($user['team_type']) .  "</span></h6>
        <img src='$icon' alt='$gender' style='width:40px;height:40px;border-radius:50%;object-fit:cover;margin-bottom:5px;'>
        
    </div></a>";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">

    <title>My MLM Tree</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f5f5f5;
            margin: 0;
            padding: 0;
        }
        h2 {
            text-align: center;
            margin: 10px;
            color: #333;
            font-size: 18px;
        }
        .tree {
            overflow-x: auto;
            white-space: nowrap;
            padding: 10px;
        }
        .tree ul {
            display: flex;
            justify-content: center;
            padding-left: 0;
            margin: 0;
            position: relative;
        }
        .tree li {
            list-style: none;
            text-align: center;
            margin: 2px;
            padding: 0 4px;
            position: relative;
        }
        .tree li::before, .tree li::after {
            content: '';
            position: absolute;
            top: 0;
            width: 50%;
            height: 2px;
            border-top: 1px solid #888;
        }
        .tree li::before {
            left: -50%;
            border-right: 1px solid #888;
        }
        .tree li::after {
            right: -50%;
            border-left: 1px solid #888;
        }
        .tree li:only-child::before,
        .tree li:only-child::after {
            display: none;
        }
        .tree ul ul::before {
            content: '';
            position: absolute;
            top: 0;
            left: 50%;
            border-left: 1px solid #888;
            height: 10px;
        }
        .user-box {
            background: #fff;
            border: 1px solid #ccc;
            border-radius: 4px;
            padding: 3px;
            display: inline-block;
            min-width: 60px;
            max-width: 80px;
            font-size: 10px;
            box-shadow: 0 0 3px rgba(0,0,0,0.1);
        }
        .user-box img {
            border-radius: 50%;
            margin-bottom: 2px;
        }
        .user-name {
            font-size: 10px;
            font-weight: bold;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .user-id {
            font-size: 8px;
            color: #777;
        }
    </style>
</head>
<body>
    <div class="container">
    <div class="row">
        <div class="box" style="text-align: center;font-weight:bold; padding-top: 10px;;">
            <h3 style="margin-left:150px; margin-top:20px; font-weight:bold;">
               <?php echo $user_name ?>'s Associates Tree
            </h3>
            <!-- <img src="images/tree.png" alt="" style="width:40px;height:40px;"> -->
        </div>
        <div class="col-2">
            <?php include 'sidebar.php' ?>
        </div>
    <!-- <h2>My MLM Tree</h2> -->
    <div class="col-10">
            <a href="tree.php" class="btn btn-primary mt-5" style="margin-top20px">Back to Genealogy</a>
             <div class="tree" style="margin-top:100px;">
        <?php renderTree($tree_array); ?>
    </div>
        </div>
    </div>
   </div>
</body>
</html>
