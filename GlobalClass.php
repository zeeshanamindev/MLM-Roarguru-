<?php
include("GGIWF/db.php");

class GlobalClass {


public static function MainTreeForAll()
{
    global $con;

    mysqli_query($con, "UPDATE users SET sponsors=0,parent_id = 0, position=0 where id=1");
    // Step 1: All users ko reset kar do
    mysqli_query($con, "UPDATE users SET parent_id =-1, position=0 where id<>1");

    // Step 2: All users except top user
    $users = mysqli_query($con, "SELECT id,sponsors FROM users where id<>1 ORDER BY id ASC");

    $count=1;
    while ($u = mysqli_fetch_assoc($users)) {

        $uid = $u['id'];
        $sponsors=$u['sponsors'];

        // Auto placement find kare
        if($count>3)
        {
            $parent = self::findAutoPlacement($sponsors,0);
        }
        else
        {
            $parent = self::findAutoPlacement($sponsors,0);
        }

        // Parent ke kitne children already hain?
        $q = mysqli_query($con, "SELECT COUNT(*) AS cnt FROM users WHERE parent_id=$parent");
        $pos = mysqli_fetch_assoc($q)['cnt'];  // 0,1,2

        // Insert user properly
        mysqli_query($con,
            "UPDATE users SET parent_id=$parent, position=$pos WHERE id=$uid"
        );
        $count++;
    }
    return [
        "status" => "Tree For All Users Maintained Successfully",
        "data"   => []
    ];
}
public static function MainTreeForAll_30112025_1()
{
    global $con;

    mysqli_query($con, "UPDATE users SET sponsors=0,parent_id = 0, position=0 where id=1");
    // Step 1: All users ko reset kar do
    mysqli_query($con, "UPDATE users SET parent_id = NULL, position=0 where id<>1");

    // Step 2: All users except top user
    $users = mysqli_query($con, "SELECT id FROM users where id<>1 ORDER BY id ASC");

    while ($u = mysqli_fetch_assoc($users)) {

        $uid = $u['id'];

        // Auto placement find kare
        $parent = self::findAutoPlacement($con);

        // Parent ke kitne children already hain?
        $q = mysqli_query($con, "SELECT COUNT(*) AS cnt FROM users WHERE parent_id=$parent");
        $pos = mysqli_fetch_assoc($q)['cnt'];  // 0,1,2

        // Insert user properly
        mysqli_query($con,
            "UPDATE users SET parent_id=$parent, position=$pos WHERE id=$uid"
        );
    }

    return [
        "status" => "Tree For All Users Maintained Successfully",
        "data"   => []
    ];
}

public static function MainTree($user_id)
    {
        global $con;

        // Fetch all users        
        $finalResult = [];   // All users bonus data store karne ke liye
        $status="";

        $users = mysqli_query($con, "SELECT id,sponsors FROM users where id=$user_id");
        $row = mysqli_fetch_assoc($users);
        $sponsors=$row['sponsors'];

        $parent_id=Self::findAutoPlacement($sponsors);  

        // Parent ke kitne children already hain?
        $q = mysqli_query($con, "SELECT COUNT(*) AS cnt FROM users WHERE parent_id=$parent");
        $pos = mysqli_fetch_assoc($q)['cnt'];  // 0,1,2

        $selStr="update users set parent_id=$parent_id, position=$pos where id=$user_id";
        mysqli_query($con,$selStr);
        return [
        "status" => "Tree For Users Maintained Successfully",
        "data" => $finalResult
        ];
  } 
    public static function MainTree_30112025_1($user_id)
    {
        global $con;

        // Fetch all users        
        $finalResult = [];   // All users bonus data store karne ke liye
        $status="";

        $parent_id=Self::findAutoPlacement();  

        // Parent ke kitne children already hain?
        $q = mysqli_query($con, "SELECT COUNT(*) AS cnt FROM users WHERE parent_id=$parent");
        $pos = mysqli_fetch_assoc($q)['cnt'];  // 0,1,2

        $selStr="update users set parent_id=$parent_id, position=$pos where id=$user_id";
        mysqli_query($con,$selStr);
        return [
        "status" => "Tree For Users Maintained Successfully",
        "data" => $finalResult
        ];
  } 

  public static function findAutoPlacement($sponsor,$sponsor_skip=1) {
    global $con;

    // Get all users in serial (ascending)
    $users = $con->query("SELECT id FROM users ORDER BY id ASC");

    while ($u = $users->fetch_assoc()) {

        $id = $u['id'];

        // Skip sponsor
        if($sponsor_skip==1)
        {
            if ($id == $sponsor) {
              continue;
            }
        }

        // Count children
        $q = $con->query("SELECT COUNT(*) AS cnt FROM users WHERE parent_id = $id");
        $row = $q->fetch_assoc();
        $childCount = $row['cnt'];

        // Condition: child < 3 (means 0,1,2 is allowed)
        if ($childCount < 3) {
            return $id;   // this is next blank parent
        }
    }

    // If nothing found
    return 0;
}



public static function findAutoPlacement_30112025_1() {
    global $con;

    // Step1: Root user find करो (जिसका parent NULL हो)
    $root = $con->query("SELECT id FROM users WHERE ifnull(parent_id,0)=0 LIMIT 1")
                ->fetch_assoc();

    if (!$root) {
        return 0; // अगर बिलकुल empty system है
    }

    // BFS Queue start root से
    $queue = [$root['id']];

    while (!empty($queue)) {

        $current = array_shift($queue);

        // Check कितने बच्चे हैं
        $children = $con->query("SELECT id FROM users WHERE parent_id = $current");

        if ($children->num_rows < 3) {
            // यहाँ खाली seat है
            return $current;
        }

        // अगले level में search के लिए सभी बच्चों को queue में डालें
        while ($child = $children->fetch_assoc()) {
            $queue[] = $child['id'];
        }
    }

    return $root['id'];  // fallback
}

public static function findAutoPlacement_SameParent($sponsor) {
    global $con;

    // Step 1: Root find karo (जिसका parent NULL हो)
    $root = $con->query("
        SELECT id 
        FROM users 
        WHERE IFNULL(parent_id,0)=0 
        LIMIT 1
    ")->fetch_assoc();

    if (!$root) {
        return 0;
    }

    // BFS start
    $queue = [$root['id']];

    while (!empty($queue)) {

        $current = array_shift($queue);

        // ❌ Skip this parent if it is the sponsor
        if ($current == $sponsor) {
            // skip
        } else {
            // Check children
            $children = $con->query("SELECT id FROM users WHERE parent_id = $current");
    
            // ✔ If blank (< 3 children) → THIS IS VALID PARENT  
            if ($children->num_rows < 3) {
                return $current;
            }
        }

        // Add children to queue
        $children = $con->query("SELECT id FROM users WHERE parent_id = $current");
        while ($child = $children->fetch_assoc()) {
            $queue[] = $child['id'];
        }
    }

    return $root['id']; // fallback
}

public static function ShowBonus($user_id, $maxLevel = 11) {
    global $con;
    $lastFullLevel = 0;

    $data = [
        "levels"       => [],
        "level_count"  => [],
        "level_status" => [],
        "total"        => 0,
        "bonus_list"   => [],
        "global_team"        => 0,
        "direct_team"        => 0,
        "global_team_list"   => [],
        "direct_team_list"   => [],
    ];

    // 1) Collect FULL downline list (flat BFS)
    $allUsers = [];
    $allUsers_bonus = [];

    $allUsers_direct = [];
    $allUsers_global = [];

    $visited = [$user_id];
    $queue = [$user_id];
    
    $direct_team=0;
    //===============Direct==========
    while (!empty($queue)) {
        $cur = array_shift($queue);
        
        $stmt1 = $con->prepare("
            SELECT id, createdat,sponsors 
            FROM users 
            WHERE sponsors = ? 
            ORDER BY createdat ASC
        ");
        $stmt1->bind_param("i", $cur);
        $stmt1->execute();
        $res1 = $stmt1->get_result();

        while ($r = $res1->fetch_assoc()) {
            $cid = (int)$r['id'];

            if (!in_array($cid, $visited, true)) {
                $visited[] = $cid;

                // MAIN users list (BFS)
                // $allUsers[] = [
                //     'id'        => $cid,
                //     'createdat' => $r['createdat']
                // ];
                $direct_team=$direct_team+1;

                $allUsers_direct = [
                    'id'        => $cid,
                    'createdat' => $r['createdat']
                ];

                // Next level
                // $queue[] = $cid;
                $data['direct_team_list'][]=$allUsers_direct ;

            }
        }

    }
    //===============Direct End==========
    $data['direct_team']=$direct_team;

    $visited = [$user_id];
    $queue = [$user_id];

    $global_team=0;
    //===============Global==========
    while (!empty($queue)) {
        $cur = array_shift($queue);

        $stmt = $con->prepare("
            SELECT id, createdat,sponsors,parent_id
            FROM users 
            WHERE parent_id = ? 
            ORDER BY createdat ASC
        ");
        $stmt->bind_param("i", $cur);
        $stmt->execute();
        $res = $stmt->get_result();
        

        while ($r = $res->fetch_assoc()) {
            $cid = (int)$r['id'];            
            

            if (!in_array($cid, $visited, true)) {
                $visited[] = $cid;

                // MAIN users list (BFS)
                
                // Next level
                $queue[] = $cid;

                // =============== BONUS USERS FILTER ===============
                $sponsors = $r['sponsors'];
                

                // Sirf unko bonus me add karo jinke sponsor != logged user
                // if ($r['sponsors'] != $user_id) {
                //     $allUsers_bonus[] = [
                //         'id'        => $cid,
                //         'createdat' => $r['createdat']
                //     ];
                // }
                
                $parent_id = (int)$r['parent_id'];
                if($sponsors!=$parent_id)
                {
                    
                }
                $allUsers[] = [
                    'id'        => $cid,
                    'createdat' => $r['createdat']
                    ];

                    $allUsers_bonus[] = [
                        'id'        => $cid,
                        'createdat' => $r['createdat']
                    ];
                    // ===================================================
                    $global_team=$global_team+1;
                    $allUsers_global = [
                        'id'        => $cid,
                        'createdat' => $r['createdat']
                    ];
                    $data['global_team_list'][]=$allUsers_global;
            }
        }

    }
    //===============Global End==========
    $data['global_team']=$global_team;

    // 2) Sequentially assign users to levels
    $ptr  = 0;
    $totalUsers = count($allUsers);

    $ptr1  = 0;
    $totalUsers_bonus = count($allUsers_bonus);

    for ($level = 1; $level <= $maxLevel; $level++) {

        // Required count per level: 3, 9, 27...
        $required = (int) pow(3, $level);
        $required1 = (int) pow(3, $level);

        $levelUsers = [];
        $taken = 0;

        while ($taken < $required && $ptr < $totalUsers) {
            $levelUsers[] = $allUsers[$ptr];
            $ptr++;
            $taken++;
        }

        $levelUsers_bonus = [];
        $taken1 = 0;
        while ($taken1 < $required1 && $ptr1 < $totalUsers_bonus) {
            $levelUsers_bonus[] = $allUsers_bonus[$ptr1];
            $ptr1++;
            $taken1++;
        }

        // Store level
        $data['levels'][$level] = array_map(fn($x) => (int)$x['id'], $levelUsers);
        $data['level_count'][$level] = $taken;

        $present = $taken;
        $pending = max(0, $required - $present);

        $data['level_status'][$level] = [
            'level'    => $level,
            'required' => $required,
            'present'  => $present,
            'pending'  => $pending
        ];

        $data['total'] += $present;    
        
        if ($pending == 0 && $present == $required) {
            $lastFullLevel = $level;
        }

        // ⭐ BONUS HERE: every 3rd user
        // $bonusAmount = ($level == 5 || $level == 7) ? 250.00 : 500.00;
        $bonusAmount = ($lastFullLevel == 5 || $lastFullLevel == 7) ? 250.00 : 500.00;


        $count = 0;

        // foreach ($levelUsers as $u) {
        //     $count++;
        //     if ($count % 3 == 0) {
        //         $data['bonus_list'][] = [
        //             'from_user_id' => (int)$u['id'],
        //             'created_at'   => date("Y-m-d H:i:s", strtotime($u['createdat'])),
        //             'amount'       => $bonusAmount,
        //             'level'        => $level
        //         ];
        //     }
        // }

        $count = 0;
        foreach ($levelUsers as $u) {
        // // foreach ($levelUsers_bonus as $u) {    
            $present_cur=$data['level_status'][$level]['present'];
            $required_cur=$data['level_status'][$level]['required'];
            if ($present_cur != $required_cur) {
                // break; //Break For Level Match
            }    
            $count++;
            if ($count % 3 == 0) {
                $data['bonus_list'][] = [
                    'from_user_id' => (int)$u['id'],
                    'created_at'   => date("Y-m-d H:i:s", strtotime($u['createdat'])),
                    'amount'       => $bonusAmount,
                    'level'        => $level
                ];
            }
        }


        

        // ⭐ Note: No break. Next level fills normally from remaining users.  
               

    }   
    

    if($lastFullLevel==0){$lastFullLevel=1;}
    $stmtU = $con->prepare("UPDATE users SET mlm_level = ? WHERE id = ?");
    $stmtU->bind_param("ii", $lastFullLevel, $user_id);
    $stmtU->execute();


    return $data;
}

public static function ShowBonus_01122025_1($user_id, $maxLevel = 11) {
    global $con;
    $lastFullLevel = 0;

    $data = [
        "levels"       => [],
        "level_count"  => [],
        "level_status" => [],
        "total"        => 0,
        "bonus_list"   => [],
        "global_team"        => 0,
        "direct_team"        => 0,
        "global_team_list"   => [],
        "direct_team_list"   => [],
    ];

    // 1) Collect FULL downline list (flat BFS)
    $allUsers = [];
    $allUsers_bonus = [];

    $allUsers_direct = [];
    $allUsers_global = [];

    $visited = [$user_id];
    $queue = [$user_id];
    
    $direct_team=0;
    //===============Direct==========
    while (!empty($queue)) {
        $cur = array_shift($queue);
        
        $stmt1 = $con->prepare("
            SELECT id, createdat,sponsors 
            FROM users 
            WHERE sponsors = ? 
            ORDER BY createdat ASC
        ");
        $stmt1->bind_param("i", $cur);
        $stmt1->execute();
        $res1 = $stmt1->get_result();

        while ($r = $res1->fetch_assoc()) {
            $cid = (int)$r['id'];

            if (!in_array($cid, $visited, true)) {
                $visited[] = $cid;

                // MAIN users list (BFS)
                $allUsers[] = [
                    'id'        => $cid,
                    'createdat' => $r['createdat']
                ];
                $direct_team=$direct_team+1;

                $allUsers_direct = [
                    'id'        => $cid,
                    'createdat' => $r['createdat']
                ];

                // Next level
                // $queue[] = $cid;
                $data['direct_team_list'][]=$allUsers_direct ;

            }
        }

    }
    //===============Direct End==========
    $data['direct_team']=$direct_team;

    $visited = [$user_id];
    $queue = [$user_id];

    $global_team=0;
    //===============Global==========
    while (!empty($queue)) {
        $cur = array_shift($queue);

        $stmt = $con->prepare("
            SELECT id, createdat,sponsors,parent_id
            FROM users 
            WHERE parent_id = ? 
            ORDER BY createdat ASC
        ");
        $stmt->bind_param("i", $cur);
        $stmt->execute();
        $res = $stmt->get_result();
        

        while ($r = $res->fetch_assoc()) {
            $cid = (int)$r['id'];            
            

            if (!in_array($cid, $visited, true)) {
                $visited[] = $cid;

                // MAIN users list (BFS)
                
                // Next level
                $queue[] = $cid;

                // =============== BONUS USERS FILTER ===============
                $sponsors = $r['sponsors'];
                

                // Sirf unko bonus me add karo jinke sponsor != logged user
                // if ($r['sponsors'] != $user_id) {
                //     $allUsers_bonus[] = [
                //         'id'        => $cid,
                //         'createdat' => $r['createdat']
                //     ];
                // }
                
                $parent_id = (int)$r['parent_id'];
                if($sponsors!=$parent_id)
                {
                    $allUsers[] = [
                    'id'        => $cid,
                    'createdat' => $r['createdat']
                    ];

                    $allUsers_bonus[] = [
                        'id'        => $cid,
                        'createdat' => $r['createdat']
                    ];
                    // ===================================================
                    $global_team=$global_team+1;
                    $allUsers_global = [
                        'id'        => $cid,
                        'createdat' => $r['createdat']
                    ];
                    $data['global_team_list'][]=$allUsers_global;
                }
            }
        }

    }
    //===============Global End==========
    $data['global_team']=$global_team;

    // 2) Sequentially assign users to levels
    $ptr  = 0;
    $totalUsers = count($allUsers);

    $ptr1  = 0;
    $totalUsers_bonus = count($allUsers_bonus);

    for ($level = 1; $level <= $maxLevel; $level++) {

        // Required count per level: 3, 9, 27...
        $required = (int) pow(3, $level);
        $required1 = (int) pow(3, $level);

        $levelUsers = [];
        $taken = 0;

        while ($taken < $required && $ptr < $totalUsers) {
            $levelUsers[] = $allUsers[$ptr];
            $ptr++;
            $taken++;
        }

        $levelUsers_bonus = [];
        $taken1 = 0;
        while ($taken1 < $required1 && $ptr1 < $totalUsers_bonus) {
            $levelUsers_bonus[] = $allUsers_bonus[$ptr1];
            $ptr1++;
            $taken1++;
        }

        // Store level
        $data['levels'][$level] = array_map(fn($x) => (int)$x['id'], $levelUsers);
        $data['level_count'][$level] = $taken;

        $present = $taken;
        $pending = max(0, $required - $present);

        $data['level_status'][$level] = [
            'level'    => $level,
            'required' => $required,
            'present'  => $present,
            'pending'  => $pending
        ];

        $data['total'] += $present;    
        
        if ($pending == 0 && $present == $required) {
            $lastFullLevel = $level;
        }

        // ⭐ BONUS HERE: every 3rd user
        // $bonusAmount = ($level == 5 || $level == 7) ? 250.00 : 500.00;
        $bonusAmount = ($lastFullLevel == 5 || $lastFullLevel == 7) ? 250.00 : 500.00;


        $count = 0;

        // foreach ($levelUsers as $u) {
        //     $count++;
        //     if ($count % 3 == 0) {
        //         $data['bonus_list'][] = [
        //             'from_user_id' => (int)$u['id'],
        //             'created_at'   => date("Y-m-d H:i:s", strtotime($u['createdat'])),
        //             'amount'       => $bonusAmount,
        //             'level'        => $level
        //         ];
        //     }
        // }

        $count = 0;
        foreach ($levelUsers as $u) {
        // // foreach ($levelUsers_bonus as $u) {    
            $present_cur=$data['level_status'][$level]['present'];
            $required_cur=$data['level_status'][$level]['required'];
            if ($present_cur != $required_cur) {
                break; //Break For Level Match
            }    
            $count++;
            if ($count % 3 == 0) {
                $data['bonus_list'][] = [
                    'from_user_id' => (int)$u['id'],
                    'created_at'   => date("Y-m-d H:i:s", strtotime($u['createdat'])),
                    'amount'       => $bonusAmount,
                    'level'        => $level
                ];
            }
        }


        

        // ⭐ Note: No break. Next level fills normally from remaining users.  
               

    }   
    

    if($lastFullLevel==0){$lastFullLevel=1;}
    $stmtU = $con->prepare("UPDATE users SET mlm_level = ? WHERE id = ?");
    $stmtU->bind_param("ii", $lastFullLevel, $user_id);
    $stmtU->execute();


    return $data;
}

public static function ShowBonus_29112025_1($user_id, $maxLevel = 11) {
    global $con;
    $lastFullLevel = 0;

    $data = [
        "levels"       => [],
        "level_count"  => [],
        "level_status" => [],
        "total"        => 0,
        "bonus_list"   => [],
    ];

    // 1) Collect FULL downline list (flat BFS)
    $allUsers = [];
    $visited = [$user_id];
    $queue = [$user_id];

    while (!empty($queue)) {
        $cur = array_shift($queue);

        $stmt = $con->prepare("
            SELECT id, createdat 
            FROM users 
            WHERE parent_id = ? OR sponsors = ?
            ORDER BY createdat ASC
        ");
        $stmt->bind_param("ii", $cur, $cur);
        $stmt->execute();
        $res = $stmt->get_result();

        while ($r = $res->fetch_assoc()) {
            $cid = (int)$r['id'];
            if (!in_array($cid, $visited, true)) {
                $visited[] = $cid;
                $allUsers[] = [
                    'id'        => $cid,
                    'createdat' => $r['createdat']
                ];
                $queue[] = $cid;
            }
        }
    }

    // 2) Sequentially assign users to levels
    $ptr  = 0;
    $totalUsers = count($allUsers);

    for ($level = 1; $level <= $maxLevel; $level++) {

        // Required count per level: 3, 9, 27...
        $required = (int) pow(3, $level);

        $levelUsers = [];
        $taken = 0;

        while ($taken < $required && $ptr < $totalUsers) {
            $levelUsers[] = $allUsers[$ptr];
            $ptr++;
            $taken++;
        }

        // Store level
        $data['levels'][$level] = array_map(fn($x) => (int)$x['id'], $levelUsers);
        $data['level_count'][$level] = $taken;

        $present = $taken;
        $pending = max(0, $required - $present);

        $data['level_status'][$level] = [
            'level'    => $level,
            'required' => $required,
            'present'  => $present,
            'pending'  => $pending
        ];

        $data['total'] += $present;    
        
        if ($pending == 0 && $present == $required) {
            $lastFullLevel = $level;
        }

        // ⭐ BONUS HERE: every 3rd user
        // $bonusAmount = ($level == 5 || $level == 7) ? 250.00 : 500.00;
        $bonusAmount = ($lastFullLevel == 5 || $lastFullLevel == 7) ? 250.00 : 500.00;


        $count = 0;

        foreach ($levelUsers as $u) {
            $count++;
            if ($count % 3 == 0) {
                $data['bonus_list'][] = [
                    'from_user_id' => (int)$u['id'],
                    'created_at'   => date("Y-m-d H:i:s", strtotime($u['createdat'])),
                    'amount'       => $bonusAmount,
                    'level'        => $level
                ];
            }
        }

        // ⭐ Note: No break. Next level fills normally from remaining users.  
               

    }
    if($lastFullLevel==0){$lastFullLevel=1;}
    $stmtU = $con->prepare("UPDATE users SET mlm_level = ? WHERE id = ?");
    $stmtU->bind_param("ii", $lastFullLevel, $user_id);
    $stmtU->execute();


    return $data;
}


public static function ShowBonus__1($user_id, $maxLevel = 11) {
    global $con;

    $data = [
        "levels"       => [],
        "level_count"  => [],
        "level_status" => [],
        "total"        => 0,
        "bonus_list"   => [],
    ];

    // 1) Collect ALL downline users (flat) in BFS order (skip root)
    $allUsers = [];   // each item: ['id'=>..., 'createdat'=>...]
    $visited = [$user_id]; // mark root as visited to avoid cycles
    $queue = [$user_id];

    while (!empty($queue)) {
        $cur = array_shift($queue);

        $stmt = $con->prepare("
            SELECT id, createdat 
            FROM users 
            WHERE parent_id = ? OR sponsors = ?
            ORDER BY createdat ASC
        ");
        $stmt->bind_param("ii", $cur, $cur);
        $stmt->execute();
        $res = $stmt->get_result();

        while ($r = $res->fetch_assoc()) {
            $cid = (int)$r['id'];
            if (!in_array($cid, $visited, true)) {
                $visited[] = $cid;
                $allUsers[] = [
                    'id' => $cid,
                    'createdat' => $r['createdat']
                ];
                $queue[] = $cid;
            }
        }
    }

    // 2) Sequentially allocate from flat $allUsers into levels
    $ptr = 0;
    $totalUsers = count($allUsers);
    $globalIndex = 0; // optional, if you want global ordering for debug

    for ($level = 1; $level <= $maxLevel; $level++) {

        // capacity per level: Level1=3, Level2=9, Level3=27 ...
        $required = (int) pow(3, $level);

        $levelUsers = [];
        $taken = 0;

        while ($taken < $required && $ptr < $totalUsers) {
            $levelUsers[] = $allUsers[$ptr]; // ['id', 'createdat']
            $ptr++;
            $taken++;
            $globalIndex++;
        }

        // Save level info (IDs only for 'levels' entry)
        $data['levels'][$level] = array_map(function($x){ return (int)$x['id']; }, $levelUsers);
        $data['level_count'][$level] = $taken;

        // compute required/present/pending (present capped at required)
        $present = $taken;
        $pending = max(0, $required - $present);

        $data['level_status'][$level] = [
            'level'    => $level,
            'required' => $required,
            'present'  => $present,
            'pending'  => $pending
        ];

        $data['total'] += $present;

        // If level incomplete, stop further levels (no partial fill from nowhere)
        if ($taken < $required) {
            break;
        }

        // Level is full → compute commissions for every 3rd user within this level
        $bonus = ($level == 5 || $level == 7) ? 250.00 : 500.00;
        $countInLevel = 0;
        foreach ($levelUsers as $u) {
            $countInLevel++;
            if ($countInLevel % 3 == 0) {
                $data['bonus_list'][] = [
                    'from_user_id' => (int)$u['id'],
                    'created_at'   => date("Y-m-d H:i:s", strtotime($u['createdat'])),
                    'amount'       => $bonus,
                    'level'        => $level
                ];
            }
        }
        // continue to next level automatically — extras already carried by pointer $ptr
    }

    return $data;
}

 public static function ShowBonus_28112025_3($user_id, $maxLevel = 11) {
    global $con;

    $data = [
        "levels" => [],
        "level_count" => [],
        "level_status" => [],
        "total" => 0,
        "bonus_list" => [],
    ];

    $visited = [];
    $current = [$user_id];
    $commissionList = [];   // store all commissions

    for ($level = 1; $level <= $maxLevel; $level++) {

        $bonus = ($level == 5 || $level == 7) ? 250 : 500;

        $next = [];
        
        $count = 0;

        foreach ($current as $uid) {

            // if ($level == 1) {
            //     $stmt = $con->prepare("SELECT id, createdat FROM users WHERE sponsors = ?");
            // } else {
            //     $stmt = $con->prepare("SELECT id, createdat FROM users WHERE parent_id = ?");
            // }

            $stmt = $con->prepare("SELECT id, createdat FROM users WHERE parent_id = ? or sponsors = ?");

            $stmt->bind_param("ii", $uid, $uid);
            $stmt->execute();
            $res = $stmt->get_result();

            while ($row = $res->fetch_assoc()) {

                $child = $row['id'];
                $count++;

                if (!in_array($child, $visited)) {
                    $next[] = $child;
                    $visited[] = $child;

                    if ($count % 3 == 0) {
                        $commissionList[] = [
                            "from_user_id" => $child,
                            "created_at"   => date("Y-m-d H:i:s", strtotime($row['createdat'])),
                            "amount"=>$bonus
                        ];
                    }
                }
            }
        }

        // Store Levels
        $data["levels"][$level] = $next;

        $presentCount = count($next);
        $data["level_count"][$level] = $presentCount;

        $data["level_status"][$level] =
            self::getCurrentLevelStatus($presentCount, $level); 
        if($data["level_status"][$level]['pending'] <=0)
        {
            $data["level_status"][$level]['present'] =$data["level_status"][$level]['required'];
            $data["level_status"][$level]['pending'] =0;
            $presentCount=$data["level_status"][$level]['required'];
        }
        $data["total"] += $presentCount;

        // BONUS CONDITION
        $status = $data["level_status"][$level];

        // if ($status["present"] >= $status["required"] && $presentCount > 0) {

            
        // }
        
            $amount = $bonus;

            foreach ($commissionList as $cm) {

                $stmtBonus = $con->prepare("
                    INSERT INTO commissions (user_id, from_user_id, level, type, amount, created_at)
                    VALUES (?, ?, ?, 'bonus', ?, ?)
                ");

                $stmtBonus->bind_param(
                    "iiids",
                    $user_id,
                    $cm['from_user_id'],
                    $level,
                    $amount,
                    $cm['created_at']
                );

                // // $stmtBonus->execute();   // ENABLE this to store

                
            }
            // ✔ अंतिम loop के बाहर return data assign करें           
            $data['bonus_list'] = $commissionList; 
        

        $current = $next;

        if (empty($next)) break;
    }
    

    return $data;
}

 public static function ShowBonus_BonusOnLevelComplete($user_id, $maxLevel = 11) {
    global $con;

    $data = [
        "levels" => [],
        "level_count" => [],
        "level_status" => [],
        "total" => 0,
        "bonus_list" => [],
    ];

    $visited = [];
    $current = [$user_id];
    $commissionList = [];   // store all commissions

    for ($level = 1; $level <= $maxLevel; $level++) {

        $bonus = ($level == 5 || $level == 7) ? 250 : 500;

        $next = [];
        
        $count = 0;

        foreach ($current as $uid) {

            // if ($level == 1) {
            //     $stmt = $con->prepare("SELECT id, createdat FROM users WHERE sponsors = ?");
            // } else {
            //     $stmt = $con->prepare("SELECT id, createdat FROM users WHERE parent_id = ?");
            // }

            $stmt = $con->prepare("SELECT id, createdat FROM users WHERE parent_id = ?");

            $stmt->bind_param("i", $uid);
            $stmt->execute();
            $res = $stmt->get_result();

            while ($row = $res->fetch_assoc()) {

                $child = $row['id'];
                $count++;

                if (!in_array($child, $visited)) {
                    $next[] = $child;
                    $visited[] = $child;

                    if ($count % 3 == 0) {
                        $commissionList[] = [
                            "from_user_id" => $child,
                            "created_at"   => date("Y-m-d H:i:s", strtotime($row['createdat'])),
                            "amount"=>$bonus
                        ];
                    }
                }
            }
        }

        // Store Levels
        $data["levels"][$level] = $next;

        $presentCount = count($next);
        $data["level_count"][$level] = $presentCount;

        $data["level_status"][$level] =
            self::getCurrentLevelStatus($presentCount, $level);

        $data["total"] += $presentCount;

        // BONUS CONDITION
        $status = $data["level_status"][$level];

        if ($status["present"] >= $status["required"] && $presentCount > 0) {

            
            $amount = $bonus;

            foreach ($commissionList as $cm) {

                $stmtBonus = $con->prepare("
                    INSERT INTO commissions (user_id, from_user_id, level, type, amount, created_at)
                    VALUES (?, ?, ?, 'bonus', ?, ?)
                ");

                $stmtBonus->bind_param(
                    "iiids",
                    $user_id,
                    $cm['from_user_id'],
                    $level,
                    $amount,
                    $cm['created_at']
                );

                // // $stmtBonus->execute();   // ENABLE this to store

                
            }
            // ✔ अंतिम loop के बाहर return data assign करें           
            $data['bonus_list'] = $commissionList; 
        }
        

        $current = $next;

        if (empty($next)) break;
    }
    

    return $data;
}




    public static function ShowBonus__($user_id, $maxLevel = 11) {
    global $con;

    $data = [
        "levels" => [],
        "level_count" => [],
        "level_status" => [],
        "total" => 0,
        "bonus_list" => [],
    ];

    $visited = [];
    $current = [$user_id];
    $commissionList = [];   // store all commissions

    for ($level = 1; $level <= $maxLevel; $level++) {

        $bonus = ($level == 5 || $level == 7) ? 250 : 500;

        $next = [];
        
        $count = 0;

        foreach ($current as $uid) {

            // if ($level == 1) {
            //     $stmt = $con->prepare("SELECT id, createdat FROM users WHERE sponsors = ?");
            // } else {
            //     $stmt = $con->prepare("SELECT id, createdat FROM users WHERE parent_id = ?");
            // }

            $stmt = $con->prepare("SELECT id, createdat FROM users WHERE sponsors = ?");

            $stmt->bind_param("i", $uid);
            $stmt->execute();
            $res = $stmt->get_result();

            while ($row = $res->fetch_assoc()) {

                $child = $row['id'];
                $count++;

                if (!in_array($child, $visited)) {
                    $next[] = $child;
                    $visited[] = $child;

                    if ($count % 3 == 0) {
                        $commissionList[] = [
                            "from_user_id" => $child,
                            "created_at"   => date("Y-m-d H:i:s", strtotime($row['createdat'])),
                            "amount"=>$bonus
                        ];
                    }
                }
            }
        }

        // Store Levels
        $data["levels"][$level] = $next;

        $presentCount = count($next);
        $data["level_count"][$level] = $presentCount;

        $data["level_status"][$level] =
            self::getCurrentLevelStatus($presentCount, $level);

        $data["total"] += $presentCount;

        // BONUS CONDITION
        $status = $data["level_status"][$level];

        if ($status["present"] >= $status["required"] && $presentCount > 0) {

            
            $amount = $bonus;

            foreach ($commissionList as $cm) {

                $stmtBonus = $con->prepare("
                    INSERT INTO commissions (user_id, from_user_id, level, type, amount, created_at)
                    VALUES (?, ?, ?, 'bonus', ?, ?)
                ");

                $stmtBonus->bind_param(
                    "iiids",
                    $user_id,
                    $cm['from_user_id'],
                    $level,
                    $amount,
                    $cm['created_at']
                );

                // // $stmtBonus->execute();   // ENABLE this to store

                
            }
            // ✔ अंतिम loop के बाहर return data assign करें           
            $data['bonus_list'] = $commissionList; 
        }
        

        $current = $next;

        if (empty($next)) break;
    }
    

    return $data;
}


    // ⭐ Level ka required team count
    public static function requiredTeam($level) {
        return pow(3, $level - 1);
    }

   public static function CalculateBonusForAll()
    {
        global $con;

        // Fetch all users
        $users = mysqli_query($con, "SELECT id FROM users");

        $finalResult = [];   // All users bonus data store karne ke liye
        $status="";

        $selStr="delete from commissions where type='bonus'";
        mysqli_query($con,$selStr);

        $selStr="update users set mlm_level=1";
        mysqli_query($con,$selStr);

        while ($u = mysqli_fetch_assoc($users)) {

            $uid = (int)$u['id'];

            // For each user → calculate bonus
            $bonusData = self::CalculateBonus($uid);

            // Store result user-wise
            $finalResult[$uid] = $bonusData;
        }
        return [
        "status" => "Bonus For All Users Maintained Successfully",
        "data" => $finalResult
        ];
    }    

    public static function CalculateBonus($user_id)
    {
        global $con; // <-- IMPORTANT

        // $user_id="103";
        $user_id = (int)$user_id;
        $selStr="";
        // $selStr="delete from commissions where user_id=$user_id and type='bonus'";
        // mysqli_query($con,$selStr);

        // $selStr="update users set mlm_level=1 where id=$user_id";
        // mysqli_query($con,$selStr);
        
        $finalResult="";
        $finalResult=self::StoreBonus($user_id);
        return [
        "status" => "Bonus For Users Maintained Successfully1",
        "data" => $finalResult
        ];;
    }

       public static function StoreBonus($user_id, $maxLevel = 11) {
        global $con;
        $lastFullLevel = 0;

        $data = [
        "levels"       => [],
        "level_count"  => [],
        "level_status" => [],
        "total"        => 0,
        "bonus_list"   => [],
        "global_team"        => 0,
        "direct_team"        => 0,
        ];

        // 1) Collect FULL downline list (flat BFS)
        $allUsers = [];
        $allUsers_bonus = [];
        $visited = [$user_id];
        $queue = [$user_id];

        $direct_team=0;
        //===============Direct==========
        while (!empty($queue)) {
            $cur = array_shift($queue);
            
            $stmt1 = $con->prepare("
                SELECT id, createdat,sponsors 
                FROM users 
                WHERE sponsors = ? 
                ORDER BY createdat ASC
            ");
            $stmt1->bind_param("i", $cur);
            $stmt1->execute();
            $res1 = $stmt1->get_result();

            while ($r = $res1->fetch_assoc()) {
                $cid = (int)$r['id'];

                if (!in_array($cid, $visited, true)) {
                    $visited[] = $cid;

                    // MAIN users list (BFS)
                    // $allUsers[] = [
                    //     'id'        => $cid,
                    //     'createdat' => $r['createdat']
                    // ];

                    // Next level
                    // $queue[] = $cid;
                    $direct_team=$direct_team+1;

                }
            }

        }
        //===============Direct End==========
        $data['direct_team']=$direct_team;

        $visited = [$user_id];
        $queue = [$user_id]; 

        $global_team=0;
        //===============Global==========
    
        while (!empty($queue)) {
            $cur = array_shift($queue);

            $stmt = $con->prepare("
                SELECT id, createdat,sponsors,parent_id 
                FROM users 
                WHERE parent_id = ? 
                ORDER BY createdat ASC
            ");
            $stmt->bind_param("i", $cur);
            $stmt->execute();
            $res = $stmt->get_result();
            

            while ($r = $res->fetch_assoc()) {
                $cid = (int)$r['id'];

                if (!in_array($cid, $visited, true)) {
                    $visited[] = $cid;

                    // MAIN users list (BFS)
                    
                    // Next level
                    $queue[] = $cid;

                    // =============== BONUS USERS FILTER ===============
                    $sponsors = $r['sponsors'];

                    // Sirf unko bonus me add karo jinke sponsor != logged user
                    // if ($r['sponsors'] != $user_id) {
                    //     $allUsers_bonus[] = [
                    //         'id'        => $cid,
                    //         'createdat' => $r['createdat']
                    //     ];
                    // }
                    $parent_id = (int)$r['parent_id'];
                    if($sponsors!=$parent_id)
                    {
                        
                    }
                    $allUsers[] = [
                        'id'        => $cid,
                        'createdat' => $r['createdat']
                        ];

                        $allUsers_bonus[] = [
                            'id'        => $cid,
                            'createdat' => $r['createdat']
                        ];
                        // ===================================================
                        $global_team=$global_team+1;
                        $allUsers_global = [
                            'id'        => $cid,
                            'createdat' => $r['createdat']
                        ];
                        $data['global_team_list'][]=$allUsers_global;
                    // ===================================================
                    $global_team=$global_team+1;
                }
            }

        }
        //===============Global End==========
        $data['global_team']=$global_team;

        // 2) Sequentially assign users to levels
        $ptr  = 0;
        $totalUsers = count($allUsers);

        $ptr1  = 0;
        $totalUsers_bonus = count($allUsers_bonus);

        for ($level = 1; $level <= $maxLevel; $level++) {

            // Required count per level: 3, 9, 27...
            $required = (int) pow(3, $level);
            $required1 = (int) pow(3, $level);

            $levelUsers = [];
            $taken = 0;

            while ($taken < $required && $ptr < $totalUsers) {
                $levelUsers[] = $allUsers[$ptr];
                $ptr++;
                $taken++;
            }

            $levelUsers_bonus = [];
            $taken1 = 0;
            while ($taken1 < $required1 && $ptr1 < $totalUsers_bonus) {
                $levelUsers_bonus[] = $allUsers_bonus[$ptr1];
                $ptr1++;
                $taken1++;
            }

            // Store level
            $data['levels'][$level] = array_map(fn($x) => (int)$x['id'], $levelUsers);
            $data['level_count'][$level] = $taken;

            $present = $taken;
            $pending = max(0, $required - $present);

            $data['level_status'][$level] = [
                'level'    => $level,
                'required' => $required,
                'present'  => $present,
                'pending'  => $pending
            ];

            $data['total'] += $present;    
            
            if ($pending == 0 && $present == $required) {
                $lastFullLevel = $level;
            }

            // ⭐ BONUS HERE: every 3rd user
            // $bonusAmount = ($level == 5 || $level == 7) ? 250.00 : 500.00;
            $bonusAmount = ($lastFullLevel == 5 || $lastFullLevel == 7) ? 250.00 : 500.00;


            $count = 0;

            // foreach ($levelUsers as $u) {
            //     $count++;
            //     if ($count % 3 == 0) {
            //         $data['bonus_list'][] = [
            //             'from_user_id' => (int)$u['id'],
            //             'created_at'   => date("Y-m-d H:i:s", strtotime($u['createdat'])),
            //             'amount'       => $bonusAmount,
            //             'level'        => $lastFullLevel
            //         ];

            //         $fromUser = (int)$u['id'];
            //         $levelVar = (int)$lastFullLevel;
            //         $created_at=date("Y-m-d H:i:s", strtotime($u['createdat']));

            //         $check = $con->prepare("
            //             SELECT id FROM commissions 
            //             WHERE user_id = ? AND from_user_id = ? AND level = ? AND type = 'bonus'
            //         ");
            //         $check->bind_param("iii", $user_id, $fromUser ,$levelVar);
            //         $check->execute();
            //         $result = $check->get_result();

            //         if ($result->num_rows > 0) {
            //             // 2. UPDATE record
            //             $stmt = $con->prepare("
            //                 UPDATE commissions
            //                 SET amount = ?, created_at = ?
            //                 WHERE user_id = ? AND from_user_id = ? AND level = ? AND type = 'bonus'
            //             ");
            //             $stmt->bind_param(
            //                 "dsiii",
            //                 $bonusAmount,
            //                 $created_at,
            //                 $user_id,
            //                 $fromUser,
            //                 $levelVar
            //             );
            //             $stmt->execute();

            //         } else {
            //             // 3. INSERT record
            //             $stmt = $con->prepare("
            //                 INSERT INTO commissions (user_id, from_user_id, level, type, amount, created_at)
            //                 VALUES (?, ?, ?, 'bonus', ?, ?)
            //             ");
            //             $stmt->bind_param(
            //                 "iiids",
            //                 $user_id,
            //                 $fromUser,
            //                 $levelVar,
            //                 $bonusAmount,
            //                 $created_at
            //             );
            //             $stmt->execute();
            //         }

                    
            //     }
            // }

            $count = 0;
            foreach ($levelUsers as $u) {
            // // foreach ($levelUsers_bonus as $u) {
                $present_cur=$data['level_status'][$level]['present'];
                $required_cur=$data['level_status'][$level]['required'];
                if ($present_cur != $required_cur) {
                    // break; //Break For Level Match
                }         
                $count++;
                if ($count % 3 == 0) {
                    $data['bonus_list'][] = [
                        'from_user_id' => (int)$u['id'],
                        'created_at'   => date("Y-m-d H:i:s", strtotime($u['createdat'])),
                        'amount'       => $bonusAmount,
                        'level'        => $level
                    ];
                    $fromUser = (int)$u['id'];
                    $levelVar = (int)$lastFullLevel;
                    $created_at=date("Y-m-d H:i:s", strtotime($u['createdat']));

                    $check = $con->prepare("
                        SELECT id FROM commissions 
                        WHERE user_id = ? AND from_user_id = ? AND level = ? AND type = 'bonus'
                    ");
                    $check->bind_param("iii", $user_id, $fromUser ,$levelVar);
                    $check->execute();
                    $result = $check->get_result();

                    if ($result->num_rows > 0) {
                        // 2. UPDATE record
                        $stmt = $con->prepare("
                            UPDATE commissions
                            SET amount = ?, created_at = ?
                            WHERE user_id = ? AND from_user_id = ? AND level = ? AND type = 'bonus'
                        ");
                        $stmt->bind_param(
                            "dsiii",
                            $bonusAmount,
                            $created_at,
                            $user_id,
                            $fromUser,
                            $levelVar
                        );
                        $stmt->execute();

                    } else {
                        // 3. INSERT record
                        $stmt = $con->prepare("
                            INSERT INTO commissions (user_id, from_user_id, level, type, amount, created_at)
                            VALUES (?, ?, ?, 'bonus', ?, ?)
                        ");
                        $stmt->bind_param(
                            "iiids",
                            $user_id,
                            $fromUser,
                            $levelVar,
                            $bonusAmount,
                            $created_at
                        );
                        $stmt->execute();
                    }
                }
            }




            // ⭐ Note: No break. Next level fills normally from remaining users.  
                

        }
        if($lastFullLevel==0){$lastFullLevel=1;}
        $stmtU = $con->prepare("UPDATE users SET mlm_level = ? WHERE id = ?");
        $stmtU->bind_param("ii", $lastFullLevel, $user_id);
        $stmtU->execute();


        return $data;
}

    public static function StoreBonus_01122025_1($user_id, $maxLevel = 11) {
        global $con;
        $lastFullLevel = 0;

        $data = [
        "levels"       => [],
        "level_count"  => [],
        "level_status" => [],
        "total"        => 0,
        "bonus_list"   => [],
        "global_team"        => 0,
        "direct_team"        => 0,
        ];

        // 1) Collect FULL downline list (flat BFS)
        $allUsers = [];
        $allUsers_bonus = [];
        $visited = [$user_id];
        $queue = [$user_id];

        $direct_team=0;
        //===============Direct==========
        while (!empty($queue)) {
            $cur = array_shift($queue);
            
            $stmt1 = $con->prepare("
                SELECT id, createdat,sponsors 
                FROM users 
                WHERE sponsors = ? 
                ORDER BY createdat ASC
            ");
            $stmt1->bind_param("i", $cur);
            $stmt1->execute();
            $res1 = $stmt1->get_result();

            while ($r = $res1->fetch_assoc()) {
                $cid = (int)$r['id'];

                if (!in_array($cid, $visited, true)) {
                    $visited[] = $cid;

                    // MAIN users list (BFS)
                    $allUsers[] = [
                        'id'        => $cid,
                        'createdat' => $r['createdat']
                    ];

                    // Next level
                    // $queue[] = $cid;
                    $direct_team=$direct_team+1;

                }
            }

        }
        //===============Direct End==========
        $data['direct_team']=$direct_team;

        $visited = [$user_id];
        $queue = [$user_id]; 

        $global_team=0;
        //===============Global==========
    
        while (!empty($queue)) {
            $cur = array_shift($queue);

            $stmt = $con->prepare("
                SELECT id, createdat,sponsors,parent_id 
                FROM users 
                WHERE parent_id = ? 
                ORDER BY createdat ASC
            ");
            $stmt->bind_param("i", $cur);
            $stmt->execute();
            $res = $stmt->get_result();
            

            while ($r = $res->fetch_assoc()) {
                $cid = (int)$r['id'];

                if (!in_array($cid, $visited, true)) {
                    $visited[] = $cid;

                    // MAIN users list (BFS)
                    
                    // Next level
                    $queue[] = $cid;

                    // =============== BONUS USERS FILTER ===============
                    $sponsors = $r['sponsors'];

                    // Sirf unko bonus me add karo jinke sponsor != logged user
                    // if ($r['sponsors'] != $user_id) {
                    //     $allUsers_bonus[] = [
                    //         'id'        => $cid,
                    //         'createdat' => $r['createdat']
                    //     ];
                    // }
                    $parent_id = (int)$r['parent_id'];
                    if($sponsors!=$parent_id)
                    {
                        $allUsers[] = [
                        'id'        => $cid,
                        'createdat' => $r['createdat']
                        ];

                        $allUsers_bonus[] = [
                            'id'        => $cid,
                            'createdat' => $r['createdat']
                        ];
                        // ===================================================
                        $global_team=$global_team+1;
                        $allUsers_global = [
                            'id'        => $cid,
                            'createdat' => $r['createdat']
                        ];
                        $data['global_team_list'][]=$allUsers_global;
                    }
                    // ===================================================
                    $global_team=$global_team+1;
                }
            }

        }
        //===============Global End==========
        $data['global_team']=$global_team;

        // 2) Sequentially assign users to levels
        $ptr  = 0;
        $totalUsers = count($allUsers);

        $ptr1  = 0;
        $totalUsers_bonus = count($allUsers_bonus);

        for ($level = 1; $level <= $maxLevel; $level++) {

            // Required count per level: 3, 9, 27...
            $required = (int) pow(3, $level);
            $required1 = (int) pow(3, $level);

            $levelUsers = [];
            $taken = 0;

            while ($taken < $required && $ptr < $totalUsers) {
                $levelUsers[] = $allUsers[$ptr];
                $ptr++;
                $taken++;
            }

            $levelUsers_bonus = [];
            $taken1 = 0;
            while ($taken1 < $required1 && $ptr1 < $totalUsers_bonus) {
                $levelUsers_bonus[] = $allUsers_bonus[$ptr1];
                $ptr1++;
                $taken1++;
            }

            // Store level
            $data['levels'][$level] = array_map(fn($x) => (int)$x['id'], $levelUsers);
            $data['level_count'][$level] = $taken;

            $present = $taken;
            $pending = max(0, $required - $present);

            $data['level_status'][$level] = [
                'level'    => $level,
                'required' => $required,
                'present'  => $present,
                'pending'  => $pending
            ];

            $data['total'] += $present;    
            
            if ($pending == 0 && $present == $required) {
                $lastFullLevel = $level;
            }

            // ⭐ BONUS HERE: every 3rd user
            // $bonusAmount = ($level == 5 || $level == 7) ? 250.00 : 500.00;
            $bonusAmount = ($lastFullLevel == 5 || $lastFullLevel == 7) ? 250.00 : 500.00;


            $count = 0;

            // foreach ($levelUsers as $u) {
            //     $count++;
            //     if ($count % 3 == 0) {
            //         $data['bonus_list'][] = [
            //             'from_user_id' => (int)$u['id'],
            //             'created_at'   => date("Y-m-d H:i:s", strtotime($u['createdat'])),
            //             'amount'       => $bonusAmount,
            //             'level'        => $lastFullLevel
            //         ];

            //         $fromUser = (int)$u['id'];
            //         $levelVar = (int)$lastFullLevel;
            //         $created_at=date("Y-m-d H:i:s", strtotime($u['createdat']));

            //         $check = $con->prepare("
            //             SELECT id FROM commissions 
            //             WHERE user_id = ? AND from_user_id = ? AND level = ? AND type = 'bonus'
            //         ");
            //         $check->bind_param("iii", $user_id, $fromUser ,$levelVar);
            //         $check->execute();
            //         $result = $check->get_result();

            //         if ($result->num_rows > 0) {
            //             // 2. UPDATE record
            //             $stmt = $con->prepare("
            //                 UPDATE commissions
            //                 SET amount = ?, created_at = ?
            //                 WHERE user_id = ? AND from_user_id = ? AND level = ? AND type = 'bonus'
            //             ");
            //             $stmt->bind_param(
            //                 "dsiii",
            //                 $bonusAmount,
            //                 $created_at,
            //                 $user_id,
            //                 $fromUser,
            //                 $levelVar
            //             );
            //             $stmt->execute();

            //         } else {
            //             // 3. INSERT record
            //             $stmt = $con->prepare("
            //                 INSERT INTO commissions (user_id, from_user_id, level, type, amount, created_at)
            //                 VALUES (?, ?, ?, 'bonus', ?, ?)
            //             ");
            //             $stmt->bind_param(
            //                 "iiids",
            //                 $user_id,
            //                 $fromUser,
            //                 $levelVar,
            //                 $bonusAmount,
            //                 $created_at
            //             );
            //             $stmt->execute();
            //         }

                    
            //     }
            // }

            $count = 0;
            foreach ($levelUsers as $u) {
            // // foreach ($levelUsers_bonus as $u) {
                $present_cur=$data['level_status'][$level]['present'];
                $required_cur=$data['level_status'][$level]['required'];
                if ($present_cur != $required_cur) {
                    break; //Break For Level Match
                }         
                $count++;
                if ($count % 3 == 0) {
                    $data['bonus_list'][] = [
                        'from_user_id' => (int)$u['id'],
                        'created_at'   => date("Y-m-d H:i:s", strtotime($u['createdat'])),
                        'amount'       => $bonusAmount,
                        'level'        => $level
                    ];
                    $fromUser = (int)$u['id'];
                    $levelVar = (int)$lastFullLevel;
                    $created_at=date("Y-m-d H:i:s", strtotime($u['createdat']));

                    $check = $con->prepare("
                        SELECT id FROM commissions 
                        WHERE user_id = ? AND from_user_id = ? AND level = ? AND type = 'bonus'
                    ");
                    $check->bind_param("iii", $user_id, $fromUser ,$levelVar);
                    $check->execute();
                    $result = $check->get_result();

                    if ($result->num_rows > 0) {
                        // 2. UPDATE record
                        $stmt = $con->prepare("
                            UPDATE commissions
                            SET amount = ?, created_at = ?
                            WHERE user_id = ? AND from_user_id = ? AND level = ? AND type = 'bonus'
                        ");
                        $stmt->bind_param(
                            "dsiii",
                            $bonusAmount,
                            $created_at,
                            $user_id,
                            $fromUser,
                            $levelVar
                        );
                        $stmt->execute();

                    } else {
                        // 3. INSERT record
                        $stmt = $con->prepare("
                            INSERT INTO commissions (user_id, from_user_id, level, type, amount, created_at)
                            VALUES (?, ?, ?, 'bonus', ?, ?)
                        ");
                        $stmt->bind_param(
                            "iiids",
                            $user_id,
                            $fromUser,
                            $levelVar,
                            $bonusAmount,
                            $created_at
                        );
                        $stmt->execute();
                    }
                }
            }




            // ⭐ Note: No break. Next level fills normally from remaining users.  
                

        }
        if($lastFullLevel==0){$lastFullLevel=1;}
        $stmtU = $con->prepare("UPDATE users SET mlm_level = ? WHERE id = ?");
        $stmtU->bind_param("ii", $lastFullLevel, $user_id);
        $stmtU->execute();


        return $data;
}

 public static function StoreBonus_29112025_1($user_id, $maxLevel = 11) {
    global $con;
    $lastFullLevel = 0;

    $data = [
        "levels"       => [],
        "level_count"  => [],
        "level_status" => [],
        "total"        => 0,
        "bonus_list"   => [],
    ];

    // 1) Collect FULL downline list (flat BFS)
    $allUsers = [];
    $visited = [$user_id];
    $queue = [$user_id];

    while (!empty($queue)) {
        $cur = array_shift($queue);

        $stmt = $con->prepare("
            SELECT id, createdat 
            FROM users 
            WHERE parent_id = ? OR sponsors = ?
            ORDER BY createdat ASC
        ");
        $stmt->bind_param("ii", $cur, $cur);
        $stmt->execute();
        $res = $stmt->get_result();

        while ($r = $res->fetch_assoc()) {
            $cid = (int)$r['id'];
            if (!in_array($cid, $visited, true)) {
                $visited[] = $cid;
                $allUsers[] = [
                    'id'        => $cid,
                    'createdat' => $r['createdat']
                ];
                $queue[] = $cid;
            }
        }
    }

    // 2) Sequentially assign users to levels
    $ptr  = 0;
    $totalUsers = count($allUsers);

    for ($level = 1; $level <= $maxLevel; $level++) {

        // Required count per level: 3, 9, 27...
        $required = (int) pow(3, $level);

        $levelUsers = [];
        $taken = 0;

        while ($taken < $required && $ptr < $totalUsers) {
            $levelUsers[] = $allUsers[$ptr];
            $ptr++;
            $taken++;
        }

        // Store level
        $data['levels'][$level] = array_map(fn($x) => (int)$x['id'], $levelUsers);
        $data['level_count'][$level] = $taken;

        $present = $taken;
        $pending = max(0, $required - $present);

        $data['level_status'][$level] = [
            'level'    => $level,
            'required' => $required,
            'present'  => $present,
            'pending'  => $pending
        ];

        $data['total'] += $present;    
        
        if ($pending == 0 && $present == $required) {
            $lastFullLevel = $level;
        }

        // ⭐ BONUS HERE: every 3rd user
        // $bonusAmount = ($level == 5 || $level == 7) ? 250.00 : 500.00;
        $bonusAmount = ($lastFullLevel == 5 || $lastFullLevel == 7) ? 250.00 : 500.00;


        $count = 0;

        foreach ($levelUsers as $u) {
            $count++;
            if ($count % 3 == 0) {
                $data['bonus_list'][] = [
                    'from_user_id' => (int)$u['id'],
                    'created_at'   => date("Y-m-d H:i:s", strtotime($u['createdat'])),
                    'amount'       => $bonusAmount,
                    'level'        => $lastFullLevel
                ];

                $fromUser = (int)$u['id'];
                $levelVar = (int)$lastFullLevel;
                $created_at=date("Y-m-d H:i:s", strtotime($u['createdat']));

                $check = $con->prepare("
                    SELECT id FROM commissions 
                    WHERE user_id = ? AND from_user_id = ? AND level = ? AND type = 'bonus'
                ");
                $check->bind_param("iii", $user_id, $fromUser ,$levelVar);
                $check->execute();
                $result = $check->get_result();

                if ($result->num_rows > 0) {
                    // 2. UPDATE record
                    $stmt = $con->prepare("
                        UPDATE commissions
                        SET amount = ?, created_at = ?
                        WHERE user_id = ? AND from_user_id = ? AND level = ? AND type = 'bonus'
                    ");
                    $stmt->bind_param(
                        "dsiii",
                        $bonusAmount,
                        $created_at,
                        $user_id,
                        $fromUser,
                        $levelVar
                    );
                    $stmt->execute();

                } else {
                    // 3. INSERT record
                    $stmt = $con->prepare("
                        INSERT INTO commissions (user_id, from_user_id, level, type, amount, created_at)
                        VALUES (?, ?, ?, 'bonus', ?, ?)
                    ");
                    $stmt->bind_param(
                        "iiids",
                        $user_id,
                        $fromUser,
                        $levelVar,
                        $bonusAmount,
                        $created_at
                    );
                    $stmt->execute();
                }

                
            }
        }

        // ⭐ Note: No break. Next level fills normally from remaining users.  
               

    }
    if($lastFullLevel==0){$lastFullLevel=1;}
    $stmtU = $con->prepare("UPDATE users SET mlm_level = ? WHERE id = ?");
    $stmtU->bind_param("ii", $lastFullLevel, $user_id);
    $stmtU->execute();


    return $data;
}

    public static function StoreBonus_28112025_4($user_id, $maxLevel = 11) {
        global $con;

        $data = [
        "levels" => [],
        "level_count" => [],
        "level_status" => [],
        "total" => 0,
        "bonus_list" => [],
        ];

        $visited = [];      // Prevent duplicate users
        $current = [$user_id];
        

     for ($level = 1; $level <= $maxLevel; $level++) {
        $next = [];       
        

        $count=0;
        $commissionList = [];   // store all commissions
        
        $created="";
        foreach ($current as $uid) {

            $stmt1 = $con->prepare("SELECT mlm_lelvel FROM users where id=?");

            $stmt->bind_param("i", $uid);
            $stmt->execute();
            $res = $stmt->get_result();
            
            $bonus = ($level == 5 || $level == 7) ? 250 : 500;

            // if ($level == 1) {
            //     $stmt = $con->prepare("SELECT id,createdat FROM users WHERE sponsors = ?");
            // } else {
            //     $stmt = $con->prepare("SELECT id,createdat FROM users WHERE parent_id = ?");
            // }
            $stmt = $con->prepare("SELECT id, createdat FROM users WHERE parent_id = ? or sponsors = ?");

            $stmt->bind_param("i", $uid);
            $stmt->execute();
            $res = $stmt->get_result();

            while ($row = $res->fetch_assoc()) {

                $child = $row['id'];
                $count=$count+1;
                
                // Avoid duplicates
                if (!in_array($child, $visited)) {
                    $next[] = $child;
                    
                    $visited[] = $child;

                    $created= $row['createdat'];
                    if($count%3==0)
                    {
                       $commissionList[] = [
                            "from_user_id" => $child,
                            "created_at"   => date("Y-m-d H:i:s", strtotime($row['createdat'])),
                            "amount"=>$bonus
                        ];
                    }
                }
                
            }
        }

        // Save level-wise members
        $data["levels"][$level] = $next;

        // Count members
        $presentCount = count($next);
        $data["level_count"][$level] = $presentCount;

        // Level status (required/pending)
        $data["level_status"][$level] =
            self::getCurrentLevelStatus($presentCount, $level);

        $status = $data["level_status"][$level];

        // Add to total count
        $data["total"] += $presentCount;

        // -------- BONUS CONDITION FIXED --------
        if ($status["present"] >= $status["required"] && $presentCount > 0) {

            // $stmtUsers= $con->prepare("
            //         update users set mlm_level=$level
            //          where id=?
            //     ");

             $stmtUsers= $con->prepare("
                    update users set mlm_level=mlm_level+1
                     where id=?
                ");

                $stmtUsers->bind_param(
                    "i",
                    $user_id,                   
                );
                $stmtUsers->execute();
            
        }
        else //If level not fullfilled then not move to next level
        {
            // break;
        }

            // Bonus amount per level
            
            // Example multiplier calc
            $multiplier = $status["present"] % 3;
            // $amount = $bonus * $multiplier;
            $amount = $bonus;

            // last user of this level
            $lastUserId = end($next);

            // $correct = date("Y-m-d H:i:s", strtotime($nextDate));

            // if ($lastUserId > 0) {
            //     $stmtBonus = $con->prepare("
            //         INSERT INTO commissions (user_id, from_user_id, level, type, amount,created_at)
            //         VALUES (?, ?, ?, 'bonus', ?,?)
            //     ");

            //     $stmtBonus->bind_param("iiiis", $user_id, $lastUserId, $level, $amount,$nextDate);
            //     $stmtBonus->execute();
            // }

            foreach ($commissionList as $cm) {

                // $stmtBonus = $con->prepare("
                //     INSERT INTO commissions (user_id, from_user_id, level, type, amount, created_at)
                //     VALUES (?, ?, ?, 'bonus', ?, ?)
                // ");

                // $stmtBonus->bind_param(
                //     "iiids",
                //     $user_id,
                //     $cm['from_user_id'],
                //     $level,
                //     $amount,
                //     $cm['created_at']
                // );

                // $stmtBonus->execute();

                // 1. Check if record already exists
                $check = $con->prepare("
                    SELECT id FROM commissions 
                    WHERE user_id = ? AND from_user_id = ? AND level = ? AND type = 'bonus'
                ");
                $check->bind_param("iii", $user_id, $cm['from_user_id'], $level);
                $check->execute();
                $result = $check->get_result();

                if ($result->num_rows > 0) {
                    // 2. UPDATE record
                    $stmt = $con->prepare("
                        UPDATE commissions
                        SET amount = ?, created_at = ?
                        WHERE user_id = ? AND from_user_id = ? AND level = ? AND type = 'bonus'
                    ");
                    $stmt->bind_param(
                        "dsiii",
                        $cm['amount'],
                        $cm['created_at'],
                        $user_id,
                        $cm['from_user_id'],
                        $level
                    );
                    $stmt->execute();

                } else {
                    // 3. INSERT record
                    $stmt = $con->prepare("
                        INSERT INTO commissions (user_id, from_user_id, level, type, amount, created_at)
                        VALUES (?, ?, ?, 'bonus', ?, ?)
                    ");
                    $stmt->bind_param(
                        "iiids",
                        $user_id,
                        $cm['from_user_id'],
                        $level,
                        $cm['amount'],
                        $cm['created_at']
                    );
                    $stmt->execute();
                }

            }



        // Next level
        $current = $next;

        if (empty($next))
            break;
      }

      return $data;
    }

    public static function StoreBonus_BonusOnLevelComplete($user_id, $maxLevel = 11) {
        global $con;

        $data = [
        "levels" => [],
        "level_count" => [],
        "level_status" => [],
        "total" => 0,
        "bonus_list" => [],
        ];

        $visited = [];      // Prevent duplicate users
        $current = [$user_id];
        

     for ($level = 1; $level <= $maxLevel; $level++) {
        $next = [];        
        $bonus = ($level == 5 || $level == 7) ? 250 : 500;

        $count=0;
        $commissionList = [];   // store all commissions
        
        $created="";
        foreach ($current as $uid) {

            // if ($level == 1) {
            //     $stmt = $con->prepare("SELECT id,createdat FROM users WHERE sponsors = ?");
            // } else {
            //     $stmt = $con->prepare("SELECT id,createdat FROM users WHERE parent_id = ?");
            // }
            $stmt = $con->prepare("SELECT id, createdat FROM users WHERE parent_id = ?");

            $stmt->bind_param("i", $uid);
            $stmt->execute();
            $res = $stmt->get_result();

            while ($row = $res->fetch_assoc()) {

                $child = $row['id'];
                $count=$count+1;
                
                // Avoid duplicates
                if (!in_array($child, $visited)) {
                    $next[] = $child;
                    
                    $visited[] = $child;

                    $created= $row['createdat'];
                    if($count%3==0)
                    {
                       $commissionList[] = [
                            "from_user_id" => $child,
                            "created_at"   => date("Y-m-d H:i:s", strtotime($row['createdat'])),
                            "amount"=>$bonus
                        ];
                    }
                }
                
            }
        }

        // Save level-wise members
        $data["levels"][$level] = $next;

        // Count members
        $presentCount = count($next);
        $data["level_count"][$level] = $presentCount;

        // Level status (required/pending)
        $data["level_status"][$level] =
            self::getCurrentLevelStatus($presentCount, $level);

        $status = $data["level_status"][$level];

        // Add to total count
        $data["total"] += $presentCount;

        // -------- BONUS CONDITION FIXED --------
        if ($status["present"] >= $status["required"] && $presentCount > 0) {

            $stmtUsers= $con->prepare("
                    update users set mlm_level=$level
                     where id=?
                ");

                $stmtUsers->bind_param(
                    "i",
                    $user_id,                   
                );
                $stmtUsers->execute();

            // Bonus amount per level
            
            // Example multiplier calc
            $multiplier = $status["present"] % 3;
            // $amount = $bonus * $multiplier;
            $amount = $bonus;

            // last user of this level
            $lastUserId = end($next);

            // $correct = date("Y-m-d H:i:s", strtotime($nextDate));

            // if ($lastUserId > 0) {
            //     $stmtBonus = $con->prepare("
            //         INSERT INTO commissions (user_id, from_user_id, level, type, amount,created_at)
            //         VALUES (?, ?, ?, 'bonus', ?,?)
            //     ");

            //     $stmtBonus->bind_param("iiiis", $user_id, $lastUserId, $level, $amount,$nextDate);
            //     $stmtBonus->execute();
            // }

            foreach ($commissionList as $cm) {

                // $stmtBonus = $con->prepare("
                //     INSERT INTO commissions (user_id, from_user_id, level, type, amount, created_at)
                //     VALUES (?, ?, ?, 'bonus', ?, ?)
                // ");

                // $stmtBonus->bind_param(
                //     "iiids",
                //     $user_id,
                //     $cm['from_user_id'],
                //     $level,
                //     $amount,
                //     $cm['created_at']
                // );

                // $stmtBonus->execute();

                // 1. Check if record already exists
                $check = $con->prepare("
                    SELECT id FROM commissions 
                    WHERE user_id = ? AND from_user_id = ? AND level = ? AND type = 'bonus'
                ");
                $check->bind_param("iii", $user_id, $cm['from_user_id'], $level);
                $check->execute();
                $result = $check->get_result();

                if ($result->num_rows > 0) {
                    // 2. UPDATE record
                    $stmt = $con->prepare("
                        UPDATE commissions
                        SET amount = ?, created_at = ?
                        WHERE user_id = ? AND from_user_id = ? AND level = ? AND type = 'bonus'
                    ");
                    $stmt->bind_param(
                        "dsiii",
                        $cm['amount'],
                        $cm['created_at'],
                        $user_id,
                        $cm['from_user_id'],
                        $level
                    );
                    $stmt->execute();

                } else {
                    // 3. INSERT record
                    $stmt = $con->prepare("
                        INSERT INTO commissions (user_id, from_user_id, level, type, amount, created_at)
                        VALUES (?, ?, ?, 'bonus', ?, ?)
                    ");
                    $stmt->bind_param(
                        "iiids",
                        $user_id,
                        $cm['from_user_id'],
                        $level,
                        $cm['amount'],
                        $cm['created_at']
                    );
                    $stmt->execute();
                }

            }
        }
        else //If level not fullfilled then not move to next level
        {
            break;
        }

        // Next level
        $current = $next;

        if (empty($next))
            break;
      }

      return $data;
    }




    // ⭐ Har level ki downline team laane ka function
    // public static function getLevelTeam($con, $user_id, $maxLevel = 11) {
    public static function getLevelTeam($user_id, $maxLevel = 11) {

        $levels = [];
        $current = [$user_id];

        for ($level = 1; $level <= $maxLevel; $level++) {

            $next = [];

            foreach ($current as $uid) {

                $stmt = $con->prepare("SELECT id FROM users WHERE sponsor = ?");
                $stmt->bind_param("i", $uid);
                $stmt->execute();
                $res = $stmt->get_result();

                while ($row = $res->fetch_assoc()) {
                    $next[] = $row['id'];
                }
            }

            $levels[$level] = $next;
            $current = $next;

            if (empty($next)) break;
        }

        return $levels;
    }

     // 2) Current level status — kitne members required aur present
    public static function getCurrentLevelStatus($presentCount, $level) {

        // $required = pow(3, $level - 1);
        $required = pow(3, $level);

        return [
            "level" => $level,
            "required" => $required,
            "present" => $presentCount,
            "pending" => $required - $presentCount
        ];
    }

    // 1) Total levels required according to 3^n tree
    public static function totalLevelsNeeded($usersCount) {

        $level = 1;
        $totalMembersPossible = 0;

        while (true) {
            $membersAtThisLevel = pow(3, $level - 1);
            $totalMembersPossible += $membersAtThisLevel;

            if ($totalMembersPossible >= $usersCount) {
                return $level; // yahi required level hai
            }

            $level++;
        }
    }

    
}
?>
