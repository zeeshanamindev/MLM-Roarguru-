<?php
include "db.php";
session_start();

$root_id = $_GET['id'] ?? 1;
// $root_id = $_SESSION['user_id'] ?? 1;
// $root_id =1;
// echo $root_id;

// Get user details
$stmt = $con->prepare("SELECT id, name FROM users WHERE id = ?");
$stmt->bind_param("s",$root_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

if (!$user) {
    echo "User not found.";
    exit;
}
$user_name = $user['name'];

/*------------------ GET SINGLE USER -------------------*/
function getUser($id, $con) {
    $stmt = $con->prepare("SELECT id, name,custom_id FROM users WHERE id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc();
}

/*------------------ GET 3 CHILD USERS -------------------*/
function getChildren($parent_id, $con) {
    $stmt = $con->prepare("
        SELECT id, name,custom_id 
        FROM users 
        WHERE parent_id=? 
        ORDER BY id ASC 
        LIMIT 3
    ");
    $stmt->bind_param("i", $parent_id);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

/*------------------ DRAW 3-CHILD TREE -------------------*/
function drawTree($id, $con, $x = 600, $y = 50, $level = 1)
{
    $user = getUser($id, $con);
    if (!$user) return;

    // Draw node box
    echo "<div class='node' style='left:{$x}px; top:{$y}px;'>{$user['name']}</div>";

    $children = getChildren($id, $con);

     // CLICKABLE NODE
    echo "<div class='node'
            style='left:{$x}px; top:{$y}px; cursor:pointer;'
            onclick=\"window.location='binary_tree_details.php?id={$user['id']}'\">
            {$user['name']}<br/>
            {$user['custom_id']}
          </div>";

    $count = count($children);
    if ($count == 0) return;

    // Vertical + Horizontal spacing
    $childY = $y + 180;
    $gap = 260;
    $gap = (260/($level))+10;

    // Start X for left-most child
    $totalWidth = ($count - 1) * $gap;
    $startX = $x - ($totalWidth / 2);

    // Parent bottom center
    $pX = $x + 40;
    $pY = $y + 80;

    foreach ($children as $i => $child)
    {
        $cx = $startX + ($i * $gap);

        // Child top center (entry point)
        $cX = $cx + 40;
        $cY = $childY;

        /* ------------------------------------------------
           DYNAMIC SVG BOX (FIXES EXTRA VERTICAL LINE BUG)
        --------------------------------------------------- */
        $left   = min($pX, $cX);
        $top    = min($pY, $cY);
        $width  = abs($cX - $pX);
        $height = abs($cY - $pY);

        // Avoid 0 width / 0 height SVG (this was main bug)
        if ($width < 2)  $width = 2;
        if ($height < 2) $height = 2;

        // echo "
        // <svg style='position:absolute;
        //              left:{$left}px;
        //              top:{$top}px;
        //              width:{$width}px;
        //              height:{$height}px;
        //              overflow:visible;'>
        //     <line x1='".($pX - $left)."'
        //           y1='".($pY - $top)."'
        //           x2='".($cX - $left)."'
        //           y2='".($cY - $top)."'
        //           stroke='black' stroke-width='2'/>
        // </svg>
        // ";

       
        echo "
            <svg onclick=\"window.location='binary_tree_details.php?id={$child['id']}'\"
                style='cursor:pointer; position:absolute;
                        left:{$left}px;
                        top:{$top}px;
                        width:{$width}px;
                        height:{$height}px;
                        overflow:visible;'>
                <line x1='".($pX - $left)."'
                    y1='".($pY - $top)."'
                    x2='".($cX - $left)."'
                    y2='".($cY - $top)."'
                    stroke='black' stroke-width='2'/>
            </svg>
            ";

        // Draw recursively
        drawTree($child['id'], $con, $cx, $childY, $level + 1);
    }
}






?>
<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>MLM 3-Child Unlimited Tree</title>
<style>
.binary-tree-wrapper {
    width: 100%;
    height: 100vh;
    overflow-x: auto;
    overflow-y: auto;
    position: relative;
    margin-left: 150px;
    background: #f9f9f9;
}

/* MAIN TREE */
.binary-tree {
    position: relative;
    padding-top: 40px;
    margin-left: 20px;
    width: 30000px;
    min-height: 1500px;
}

/* NODE DEFAULT */
.node {
    width: 70px;
    height: 70px;
    border-radius: 50%;
    border: 3px solid #4CAF50;
    background: white;
    display: flex;
    justify-content: center;
    align-items: center;
    font-size: 12px;
    font-weight: bold;
    position: absolute;
    text-align: center;
}


/* ------------ MOBILE (0–600px) – MORE ADJUSTED ------------ */
@media (max-width: 600px) {

    .binary-tree-wrapper {
        margin-left: 0 !important;
        width: 100% !important;
        height: 100vh;
        overflow-x: scroll;
        overflow-y: scroll;
        padding: 10px 0;
    }

    .binary-tree {
        width: 5000px !important;         /* Better width for mobile */
        min-height: 1200px;
        padding-top: 25px;
    }

    .node {
        width: 60px !important;
        height: 60px !important;
        font-size: 10px !important;
        border-width: 2px !important;
        line-height: 1.1;
        padding: 2px;
    }

    svg line {
        stroke-width: 1.5 !important;
    }
}

/* ------------ TABLET (600–992px) – Adjusted ------------ */
@media (min-width: 600px) and (max-width: 992px) {

    .binary-tree-wrapper {
        margin-left: 50px !important;
        width: calc(100% - 50px);
        overflow-x: scroll;
        overflow-y: scroll;
        padding-top: 20px;
    }

    .binary-tree {
        width: 15000px !important;
        padding-top: 35px;
    }

    .node {
        width: 85px !important;
        height: 70px !important;
        font-size: 12px !important;
    }

    svg line {
        stroke-width: 2 !important;
    }
}


/* ---------------- NODE (ONLY ONE BLOCK) ---------------- */
.node {
    width: 70px;
    height: 70px;
    border-radius: 50%;
    border: 3px solid #4CAF50;
    background: white;
    display: flex;
    justify-content: center;
    align-items: center;
    font-size: 12px;
    font-weight: bold;
    position: absolute;
    text-align: center;
    z-index: 10;
    pointer-events: auto;   /* CLICK WORKS */
}

/* ---------------- LINE ---------------- */
.line {
    position: absolute;
    width: 2px;
    background: #333;
    transform-origin: top left;
    pointer-events: none; /* LINE NEVER BLOCKS CLICK */
}

/* ---------------- SVG (NO CLICK BLOCK) ---------------- */
svg {
    z-index: 1;
    /* pointer-events: none; */
}
</style>


</head>

<body>

<div class="container">
    
    <div class="row">
        <div class="box" style="text-align: center;font-weight:bold; padding-top: 10px;;">
            <a href="binary_tree.php" class="btn btn-warning">Back to Main Tree</a>
        </div>
        
        <div class="box" style="text-align: center;font-weight:bold; padding-top: 50px;;">
            <h3 style="margin-left:150px; margin-top:20px; font-weight:bold;">
               <?php echo $user_name ?>'s Associates Tree
            </h3>
        <img src="images/tree.png" alt="" style="width:40px;height:40px;">
        </div>
        <div class="col-2">
            <?php include 'sidebar.php' ?>
        </div>

        <div class="binary-tree-wrapper">
            <div class="binary-tree">
                <?php drawTree($root_id, $con); ?>
            </div>
        </div>
 
   
        
        
    </div>
   </div>

   <script>
let scale = 1;
let tree = document.querySelector(".binary-tree");
let wrapper = document.querySelector(".binary-tree-wrapper");

// ------- ZOOM IN -------
function zoomIn() {
    scale += 0.1;
    applyZoom();
}

// ------- ZOOM OUT -------
function zoomOut() {
    if (scale > 0.2) scale -= 0.1;
    applyZoom();
}

// ------- RESET ZOOM -------
function resetZoom() {
    scale = 1;
    tree.style.transform = "scale(1)";
    tree.style.left = "0px";
    tree.style.top = "0px";
}

// ------- APPLY ZOOM -------
function applyZoom() {
    tree.style.transform = `scale(${scale})`;
}


// ---------------- DRAG TO MOVE (PAN) ----------------
let isDragging = false;
let startX, startY;

wrapper.addEventListener("mousedown", function(e) {
    isDragging = true;
    startX = e.clientX - tree.offsetLeft;
    startY = e.clientY - tree.offsetTop;
});

wrapper.addEventListener("mousemove", function(e) {
    if (!isDragging) return;

    tree.style.left = (e.clientX - startX) + "px";
    tree.style.top  = (e.clientY - startY) + "px";
});

wrapper.addEventListener("mouseup", () => isDragging = false);
wrapper.addEventListener("mouseleave", () => isDragging = false);


// ---- MOBILE TOUCH SUPPORT ----
wrapper.addEventListener("touchstart", function(e) {
    isDragging = true;
    let touch = e.touches[0];
    startX = touch.clientX - tree.offsetLeft;
    startY = touch.clientY - tree.offsetTop;
});

wrapper.addEventListener("touchmove", function(e) {
    if (!isDragging) return;

    let touch = e.touches[0];
    tree.style.left = (touch.clientX - startX) + "px";
    tree.style.top  = (touch.clientY - startY) + "px";
});

wrapper.addEventListener("touchend", () => isDragging = false);
</script>


</body>
</html>