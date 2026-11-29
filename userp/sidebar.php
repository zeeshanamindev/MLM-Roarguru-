<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Responsive Collapsible Sidebar</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
  <style>
    body {
      margin: 0;
      font-family: Arial, sans-serif;
      background-color: #f4f4f4;
    }

    /* ---------- SIDEBAR ---------- */
    .sidebar {
      width: 250px;
      height: 100vh;
      background-color: #fff;
      color: #000;
      position: fixed;
      top: 0;
      left: 0;
      transition: transform 0.3s ease-in-out;
      overflow-y: auto;
      box-shadow: 2px 0 5px rgba(0, 0, 0, 0.1);
      z-index: 9999999;
    }

    /* Hidden sidebar */
    .sidebar.hidden {
      transform: translateX(-100%);
    }

    /* ---------- HEADER ---------- */
    .sidebar-header {
      background-color: #1abc9c;
      color: #fff;
      padding: 15px 20px;
      text-align: center;
      font-size: 18px;
      font-weight: bold;
    }
    .sidebar-header a{
      color: #fff;
      text-decoration: none;
    }

    /* ---------- MENU ---------- */
    .sidebar ul {
      list-style: none;
      padding: 0;
      margin: 0;
    }

    .sidebar ul li {
      padding: 15px 20px;
      box-shadow: rgba(0, 0, 0, 0.05) 0px 4px 6px -2px;
    }

    .sidebar ul li a {
      color: #000;
      text-decoration: none;
      display: flex;
      align-items: center;
      gap: 10px;
      white-space: nowrap;
    }

    /* ---------- TOGGLE BUTTON ---------- */
    .toggle-btn {
      position: fixed;
     top: 17px;
    left: 280px;
      background-color: #1abc9c;
      color: white;
      border: none;
      font-size: 20px;
      cursor: pointer;
      width: 40px;
      height: 40px;
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
      transition: left 0.3s ease-in-out;
      z-index: 1100;
      box-shadow: 0 0 5px rgba(0, 0, 0, 0.2);
    }

    .sidebar.hidden + .toggle-btn {
      left: 25px;
      top: 15px;
    }

    /* ---------- MAIN CONTENT ---------- */
    .main {
      margin-left: 250px;
      /* padding: 20px; */
      transition: margin-left 0.3s ease-in-out;
    }

    .sidebar.hidden ~ .main {
      margin-left: 0;
    }

    /* ---------- RESPONSIVE ---------- */
    @media (max-width: 992px) {
      .sidebar {
        transform: translateX(-100%); /* hidden by default on mobile */
      }

      .sidebar.show {
        transform: translateX(0); /* visible when toggled */
      }

      .toggle-btn {
        left: 15px;
      }

      .sidebar.show + .toggle-btn {
        left: 260px;
      }

      .main {
        margin-left: 0;
      }
    }
    #zero1{
        background: orange;
    color: #fff;
    padding: 9px;
    border-radius: 50%;
    }
  #zero2{
        background: blueviolet;
    color: #fff;
    padding: 9px;
    border-radius: 50%;
    }
  #zero3{
        background: green;
    color: #fff;
    padding: 9px;
    border-radius: 50%;
    }
  #zero4{
        background: blue;
    color: #fff;
    padding: 9px;
    border-radius: 50%;
    }
     #zero5{
        background: red;
    color: #fff;
    padding: 9px;
    border-radius: 50%;
    }

  </style>
</head>
<body>
  <!-- <div class="login-logo">
        <img src="images/icononly.png" alt="Logo">
      </div> -->

  <!-- Sidebar -->
    <!-- <img src="images/icononly.png" alt="Logo" style="width: 100px; height: 100px; border-radius: 50%;"> -->
  <div class="sidebar" id="sidebar">
   
    <div class="sidebar-header " style="display:flex; ">
      <div class="jhjkg">
        <img src="images/icononly.png" alt="Logo" style="width: 30px; height: 30px; border-radius: 50%;"> 
      </div>
   <div class="flexxx" style="padding-left:20px; margin-top:7px;">
      <a href="dash.php">ROARGURU</a>
   </div>
    </div>
    <ul>
      <li><a href="dash.php"><i class="fas fa-tachometer-alt" id="zero1"></i> <span>Dashboard</span></a></li>
      <li><a href="profile.php"><i class="fas fa-user" id="zero2"></i> <span>My Profile</span></a></li>
      <li><a href="team.php"><i class="fas fa-users" id="zero3"></i> <span>My Team</span></a></li>
       <li><a href="team_details_direct.php"><i class="fas fa-users" id="zero3"></i> <span>My Direct Team</span></a></li>
      <li><a href="wallet.php"><i class="fas fa-credit-card" id="zero4"></i> <span>Wallet</span></a></li>
      <li><a href="with_history.php"><i class="fas fa-headset" id="zero1"></i> <span>Withdrawal</span></a></li>
      <li><a href="kyc_addUser.php"><i class="fas fa-user-plus" id="zero2"></i> <span>KYC Add User</span></a></li>
      <li><a href="kyc_details.php"><i class="fas fa-list" id="zero3"></i> <span>KYC Details</span></a></li>
      <li><a href="change-pass.php"><i class="fas fa-key" id="zero4"></i> <span>Change Password</span></a></li>
      <li><a href="tree.php"><i class="fas fa-sitemap" id="zero1"></i> <span>Genealogy</span></a></li>
      <li><a href="binary_tree.php"><i class="fas fa-sitemap" id="zero1"></i> <span>Genealogy Binary</span></a></li>
      <li><a href="user_passbook.php"><i class="fas fa-chart-line" id="zero2"></i> <span>passbook</span></a></li>
      <li><a href="support.php"><i class="fas fa-headset" id="zero3"></i> <span>Support</span></a></li>
      <li><a href="lead_generat.php"><i class="fas fa-headset" id="zero3"></i> <span>Lead Generate</span></a></li>
      <li><a href="user_bonus_tree.php"><i class="fas fa-headset" id="zero3"></i> <span>Global Tree</span></a></li>
      <li><a href="logout.php"><i class="fas fa-sign-out-alt" id="zero5"></i> <span>Logout</span></a></li>
      
    </ul>
  </div>

  <!-- Toggle Button -->
  <button class="toggle-btn" id="toggleBtn">
    <i class="fas fa-bars"></i>
  </button>

  <script>
    const sidebar = document.getElementById('sidebar');
    const toggleBtn = document.getElementById('toggleBtn');

    function checkScreenSize() {
      if (window.innerWidth <= 992) {
        sidebar.classList.add('hidden'); // mobile default hidden
      } else {
        sidebar.classList.remove('hidden'); // desktop default visible
      }
    }

    // Toggle sidebar show/hide
    toggleBtn.addEventListener('click', () => {
      if (window.innerWidth <= 992) {
        sidebar.classList.toggle('show');
      } else {
        sidebar.classList.toggle('hidden');
      }
    });

    window.addEventListener('resize', checkScreenSize);
    checkScreenSize();
  </script>

</body>
</html>
