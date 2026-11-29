  <?php
  session_start();
  include("db.php");

  if (isset($_POST['login'])) {
      $custom_id = trim($_POST['custom_id']);
      $password = $_POST['password'];

      $stmt = $con->prepare("SELECT id, password FROM users WHERE custom_id = ?");
      $stmt->bind_param("s", $custom_id);
      $stmt->execute();
      $res = $stmt->get_result();

      if ($res->num_rows == 1) {
          $row = $res->fetch_assoc();

          // if (password_verify($password, $row['password'])) {
          //     $_SESSION['user_id'] = $row['id'];
          //     $_SESSION['custom_id'] = $custom_id;
          //     header("Location: dash.php");
          //     exit;
          // } else {
          //     echo "Invalid Password";
          // }
          // plane password code //
        if ($password === $row['password']) {
      $_SESSION['user_id'] = $row['id'];
      $_SESSION['custom_id'] = $custom_id;
      header("Location: dash.php");
      exit;
  } else {
      echo "Invalid Password";
  }
      }
  }
  ?>


  <!DOCTYPE html>
  <html lang="en">
  <head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ROARGURU Login</title>

    <!-- Bootstrap -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">

    <style>
      * {
        font-family: 'Poppins', sans-serif;
      }

      /* Background image */
      body {
            background: url('https://img.magnific.com/premium-photo/tree-made-colorful-books-colorful-background_411562-826.jpg?semt=ais_hybrid&w=740&q=80');

        background-color: #fff;
        height: 100vh;
        display: flex;
        justify-content: center;
        align-items: center;
        background-size: cover;
        background-repeat: no-repeat;
      }

      /* Overlay effect */
      body::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(0, 0, 0, 0.4);
        backdrop-filter: blur(0px);
        z-index: 0;
      }

      /* Glassmorphic login card */
      .login-card {
        position: relative;
        z-index: 1;
        width: 100%;
        max-width: 370px;
        background: rgba(255, 255, 255, 0.12);
        border-radius: 20px;
        padding: 20px;
        box-shadow: 0 8px 32px rgba(31, 38, 135, 0.37);
        backdrop-filter: blur(5px);
        -webkit-backdrop-filter: blur(5px);
        color: #fff;
        text-align: center;
      }

      .login-logo h4 {
        width: 70px;
        height: 70px;
        margin-bottom: 10px;
        border-radius: 50%;
      }

      .login-card h3 {
        font-weight: 600;
        margin-bottom: 0.5rem;
      }

      .login-card p {
        font-size: 14px;
        color: #ddd;
        margin-bottom: 10px;
      }

      .form-control {
        background-color: #fff;
        border: none;
        color: #000;
        border-radius: 12px;
        padding: 0.8rem;
      }

      .form-control::placeholder {
        color:#000;
      }

      /* .form-control:focus {
        background-color: rgba(255, 255, 255, 0.2);
        outline: none;
        box-shadow: 0 0 0 2px rgba(255,255,255,0.2);
      } */

      .password-wrapper {
        position: relative;
      }

      .password-wrapper .toggle-password {
        position: absolute;
        top: 50%;
        right: 12px;
        transform: translateY(-50%);
        cursor: pointer;
        color: rgba(255, 255, 255, 0.8);
        font-size: 1.2rem;
      }

      /* .toggle-password:hover {
        color: #fff;
      } */

      .btn-primarys {
      /* background: #2020c4; */
      background-color: #fff;
        color:#000;
        border: none;
        border-radius: 12px;
        padding: 0.8rem;
        font-weight: 600;
        margin-top: 10px;
        transition: all 0.3s;
      }
      .btn-primarys:hover{
        background-color: #fff;
        color: #000;
      }

      /* .btn-primary:hover {
        transform: scale(1.03);
        background: linear-gradient(90deg, #0072ff 0%, #00c6ff 100%);
      } */

      .flex-btnn {
        margin-top: 20px;
        font-size: 14px;
      }

      .flex-btnn a {
        color: #fff;
        text-decoration: none;
        transition: 0.3s;
      }

      .flex-btnn a:hover {
        text-decoration: underline;
        color: #f0f0f0;
      }

      @media (max-width: 576px) {
        .login-card {
          padding: 1.5rem;
        }
      }
      .main-content{
        width: 100%;
        height: auto;
  /* background-image: linear-gradient(to right, #ffffff 0%, #538c4c 100%);  */
  background-color: #538c4c;
      border-radius: 20px;
        padding: 10px 10px 10px 10px;
        color: #fff !important;
      }
        .main-content p{
          color: #fff ;
        }
        .font-w {
          font-weight: bold;
        }
    </style>
  </head>

  <body>
    
    <div class="login-card">
      <div class="login-logo">
        <h1>Roarguru</h1>
        <!-- <img src="images/icononly.png" alt="Logo"> -->
      </div>
      <!-- <div class="main-content">
        <h6><span class="font-w"> Green Gold International Welfare Foundation </span></h6>
      <p> <span class="font-w">CIN</span> -U85499BR2025NPL074174</p>
      <p><span class="font-w">Darpan id</span> - BR/2025/0541193</p>
      <p> <span class="font-w">Email</span> - info@greengoldiwf.com</p>
      </div> -->
      <h3 class="pt-3">Login </h3>
      <!-- <p>Please Login to your Account.</p> -->

      <form method="POST" action="">
        <div class="mb-2 text-start">
          <label class="form-label">Custom ID</label>
          <input type="text" class="form-control" name="custom_id" placeholder="Enter your Custom ID" required>
        </div>

        <div class="mb-2 text-start">
          <label class="form-label">Password</label>
          <div class="password-wrapper">
            <input type="password" class="form-control" name="password" id="password" placeholder="Enter your password" required>
            <i class="bi bi-eye toggle-password" id="togglePassword"></i>
          </div>
        </div>

        <button type="submit" name="login" class="btn btn-primarys w-100">Login</button>

        <div class="flex-btnn d-flex justify-content-between mt-3">
          <a href="register.php" class="text-white">Register Here</a>
          <!-- <a href="forgot_pass.php">Forgot Password?</a> -->
        </div>
      </form>
    </div>

    <script>
      const togglePassword = document.getElementById("togglePassword");
      const passwordField = document.getElementById("password");

      togglePassword.addEventListener("click", function () {
        const type = passwordField.getAttribute("type") === "password" ? "text" : "password";
        passwordField.setAttribute("type", type);
        this.classList.toggle("bi-eye");
        this.classList.toggle("bi-eye-slash");
      });
    </script>
  </body>
  </html>
