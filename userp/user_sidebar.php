
<style>
     /* ===== SIDEBAR ===== */
        .sidebar {
            width: 260px;
            height: 100vh;
            background: linear-gradient(180deg, #1a4d44, #2c7a6e);
            color: white;
            position: fixed;
            top: 0;
            left: 0;
            overflow-y: auto;
            z-index: 1000;
            transition: all 0.3s ease;
        }
        .sidebar .brand {
            padding: 0px;
            text-align: center;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }
        .sidebar .brand h3 {
            font-weight: 700;
            margin: 0;
            color: #4ecdc4;
        }
        .sidebar .brand p {
            font-size: 12px;
            opacity: 0.7;
            margin: 5px 0 0;
        }
     
        .sidebar .user-profile {
            padding: 20px;
            text-align: center;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }
        .sidebar .user-profile img {
            width: 70px;
            height: 70px;
            border-radius: 50%;
            border: 3px solid #4ecdc4;
            object-fit: cover;
        }
        .sidebar .user-profile h5 {
            margin: 10px 0 2px;
            font-weight: 600;
        }
        .sidebar .user-profile small {
            opacity: 0.7;
            font-size: 12px;
        }
        .sidebar ul {
            list-style: none;
            padding: 0;
            margin: 10px 0;
        }
        .sidebar ul li {
            padding: 12px 20px;
            transition: all 0.3s ease;
            border-left: 3px solid transparent;
        }
        .sidebar ul li:hover,
        .sidebar ul li.active {
            background: rgba(255,255,255,0.1);
            border-left-color: #4ecdc4;
        }
        .sidebar ul li a {
            color: white;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 14px;
        }
        .sidebar ul li a i {
            width: 20px;
            text-align: center;
            font-size: 16px;
        }

 /* ===== RESPONSIVE ===== */
        @media (max-width: 992px) {
            .sidebar {
                width: 70px;
            }
            .sidebar .brand h3,
            .sidebar .brand p,
            .sidebar .user-profile h5,
            .sidebar .user-profile small,
            .sidebar ul li a span {
                display: none;
            }
            .sidebar .user-profile img {
                width: 40px;
                height: 40px;
            }
            .sidebar ul li {
                padding: 15px 18px;
                text-align: center;
            }
            .sidebar ul li a {
                justify-content: center;
            }
            .sidebar ul li a i {
                font-size: 20px;
            }
        }
           .sidebar .brand img {
            width: 256px;
        }   
        @media (max-width:425px){
            .sidebar .brand img {
              width: 66px;
           }
        }
</style>
<!-- ===== SIDEBAR ===== -->
<div class="sidebar">
    <div class="brand">
 <img src="../images/roarguru_img.png" class="brnd-img" alt=""> 
   </div>
    <div class="user-profile">
        <img src="<?= htmlspecialchars($img_path_web) ?>" alt="Profile">
        <h5><?= htmlspecialchars($user_name) ?></h5>
        <small>ID: <?= htmlspecialchars($custom_id) ?></small>
    </div>
    <ul>
        <li class="active"><a href="dash.php"><i class="bi bi-speedometer2"></i><span>Dashboard</span></a></li>
        <li><a href="profile.php"><i class="bi bi-person"></i><span>Profile</span></a></li>
        <li><a href="tree.php"><i class="bi bi-diagram-3"></i><span>Genealogy</span></a></li>
        <li><a href="team.php"><i class="bi bi-people"></i><span>My Team</span></a></li>
        <li><a href="income_report.php"><i class="bi bi-graph-up"></i><span>Income Report</span></a></li>
        <li><a href="withdraw2.php"><i class="bi bi-wallet2"></i><span>Withdraw</span></a></li>
        <li><a href="with_history.php"><i class="bi bi-clock-history"></i><span>History</span></a></li>
        <li class="active"><a href="plan.php"><i class="bi bi-arrow-up-circle"></i><span>Plans</span></a></li>

         <li><a href="kyc_addUser.php"><i class="bi bi-shield-check"></i><span>KYC</span></a></li>
        <li><a href="kyc_details.php"><i class="bi bi-shield-check"></i><span>KYC Details</span></a></li>
       
        <!-- <li><a href="support.php"><i class="bi bi-headset"></i><span>Support</span></a></li> -->
        <li><a href="logout.php"><i class="bi bi-box-arrow-right"></i><span>Logout</span></a></li>
    </ul>
</div>
