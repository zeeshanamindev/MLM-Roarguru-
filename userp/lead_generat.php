<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Share Referral</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <style>
    body {
      font-family: 'Poppins', sans-serif;
      background: #f5f6fa;
      height: 100vh;
      display: flex;
      justify-content: center;
      align-items: center;
    }

    .container {
      text-align: center;
      background: white;
      padding: 40px;
      border-radius: 15px;
      box-shadow: 0 5px 15px rgba(0,0,0,0.1);
    }

    #Url {
      font-size: 16px;
      font-weight: 500;
      color: #2f3640;
      background: #e0f8e9;
      padding: 10px 15px;
      border-radius: 8px;
      display: inline-block;
      margin-bottom: 25px;
      word-break: break-all;
    }

    .share-btn {
      display: flex;
      flex-direction: column;
      align-items: center;
      gap: 15px;
    }

    .whatsapp-btn {
      background-color: #25D366;
      color: white;
      border: none;
      padding: 12px 24px;
      border-radius: 50px;
      font-size: 16px;
      font-weight: 600;
      cursor: pointer;
      display: flex;
      align-items: center;
      gap: 10px;
      box-shadow: 0 4px 8px rgba(37, 211, 102, 0.4);
      transition: all 0.3s ease;
      text-decoration: none;
      width: fit-content;
    }

    .whatsapp-btn:hover {
      background-color: #20ba5a;
      transform: scale(1.05);
      box-shadow: 0 6px 12px rgba(32, 186, 90, 0.5);
    }

    .copy-btn {
      background-color: #4b7bec;
      color: white;
      border: none;
      padding: 12px 24px;
      border-radius: 50px;
      font-size: 16px;
      font-weight: 600;
      cursor: pointer;
      display: flex;
      align-items: center;
      gap: 10px;
      box-shadow: 0 4px 8px rgba(75, 123, 236, 0.4);
      transition: all 0.3s ease;
      text-decoration: none;
      width: fit-content;
    }

    .copy-btn:hover {
      background-color: #3867d6;
      transform: scale(1.05);
      box-shadow: 0 6px 12px rgba(56, 103, 214, 0.5);
    }
    #lblMsg{
      background-color: #fff;
      box-shadow: rgba(50, 50, 93, 0.25) 0px 13px 27px -5px, rgba(0, 0, 0, 0.3) 0px 8px 16px -8px;
      padding: 10px;
      border-radius: 10px;
      color: green;
    }
  </style>
</head>

<?php
session_start();
include 'db.php';

if (!isset($_SESSION['custom_id'])) {
    die("Session not set. Please login again.");
}

$custom_id = $_SESSION['custom_id'];

// Get user details
$stmt = $con->prepare("SELECT id, name FROM users WHERE custom_id = ?");
$stmt->bind_param("s", $custom_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

if (!$user) {
    echo "User not found.";
    exit;
}

$id = $user['id'];

// Detect protocol & dynamic folder
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' 
            || $_SERVER['SERVER_PORT'] == 443) ? "https://" : "http://";
$host = $_SERVER['HTTP_HOST'];
$path = rtrim(dirname($_SERVER['PHP_SELF']), '/\\');

if ($host === 'localhost') {
    $folder = explode('/', trim($path, '/'))[0] ?? '';
    $baseURL = $protocol . $host . '/' . $folder;
} else {
    $baseURL = $protocol . $host;
}

// $CopyUrl = $baseURL . "/userp/register.php?id=" . $id . "&custom_id=".$custom_id;
$CopyUrl = $baseURL . "/userp/register.php?custom_id=".$custom_id;
?>

<body>
  <?php include 'sidebar.php'; ?>

  <div class="container">
<h2>
  <i class="fa-solid fa-user-plus" style="color:#28a745; margin-right:8px;"></i>
  Refer to Friends
</h2>
    <a href="#" onclick="copyLink()">
      <div id="Url"><?= $CopyUrl ?></div>
    </a>

    <div class="share-btn">
      <!-- <a href="https://wa.me/?text=Join%20with%20me!%20<?= urlencode($CopyUrl) ?>" target="_blank" class="whatsapp-btn">
        <i class="fab fa-whatsapp"></i> Share to WhatsApp
      </a> -->

      <a href="#" onclick="shareToWhatsApp()" class="whatsapp-btn">
        <i class="fab fa-whatsapp"></i> Share to WhatsApp
      </a>

      <button class="copy-btn" onclick="copyLink()">
        <i class="fa fa-copy"></i> Copy to Clipboard
      </button>
      <div id="lblMsg">
        
      </div>
    </div>
  </div>

  <script>
    function shareToWhatsApp() {
    const link = document.getElementById("Url").textContent.trim();
    const message = `Register Using Referal! ${link}`;
    const encodedMessage = encodeURIComponent(message);
    const whatsappURL = `https://wa.me/?text=${encodedMessage}`;
    window.open(whatsappURL, "_blank");
  }
    function copyLink() {
      const text = document.getElementById('Url').textContent;
      navigator.clipboard.writeText(text).then(() => {
        // alert('Link copied to clipboard!');
        document.getElementById('lblMsg')
        .innerHTML = 'Copied to Clip Board.';
      });
    }
  </script>
</body>
</html>
