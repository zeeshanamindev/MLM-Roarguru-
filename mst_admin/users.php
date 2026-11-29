<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}
include 'db.php';

// ============= DELETE USER =============
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    
    // Check if user is not admin
    $check = $con->query("SELECT role FROM users WHERE id = $id");
    if ($check && $row = $check->fetch_assoc()) {
        if ($row['role'] != 'admin') {
            // Delete user
            $con->query("DELETE FROM users WHERE id = $id");
            $con->query("DELETE FROM commissions WHERE user_id = $id OR from_user_id = $id");
            $con->query("DELETE FROM user_payments WHERE user_id = $id");
            $con->query("DELETE FROM withdrawal_requests WHERE user_id = $id");
            
            $_SESSION['success'] = "User deleted successfully!";
        } else {
            $_SESSION['error'] = "Cannot delete admin user!";
        }
    }
    header("Location: users.php");
    exit;
}

// ============= UPDATE STATUS =============
if (isset($_GET['status'])) {
    $id = (int)$_GET['status'];
    $action = $_GET['action'] ?? 'toggle';
    
    if ($action == 'toggle') {
        $user = $con->query("SELECT status, role FROM users WHERE id = $id")->fetch_assoc();
        if ($user && $user['role'] != 'admin') {
            $newStatus = $user['status'] == 'active' ? 'blocked' : 'active';
            $con->query("UPDATE users SET status = '$newStatus' WHERE id = $id");
            $_SESSION['success'] = "User status updated!";
        } else {
            $_SESSION['error'] = "Cannot change admin status!";
        }
    }
    header("Location: users.php");
    exit;
}

// ============= PAGINATION =============
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 20;
$offset = ($page - 1) * $limit;

// ============= SEARCH =============
$search = isset($_GET['search']) ? mysqli_real_escape_string($con, $_GET['search']) : '';
$where = '';
if ($search) {
    $where = "WHERE name LIKE '%$search%' 
              OR custom_id LIKE '%$search%' 
              OR email LIKE '%$search%' 
              OR phone LIKE '%$search%'";
}

$totalUsers = $con->query("SELECT COUNT(*) as count FROM users $where")->fetch_assoc()['count'];
$totalPages = ceil($totalUsers / $limit);

$users = $con->query("SELECT * FROM users $where ORDER BY id DESC LIMIT $offset, $limit");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Users - MST AI HELP</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', sans-serif;
            background: #f0f4f8;
        }
        
        /* ===== SIDEBAR ===== */
        .sidebar {
            width: 260px;
            height: 100vh;
            background: linear-gradient(180deg, #1a1a2e, #16213e);
            color: white;
            position: fixed;
            top: 0;
            left: 0;
            overflow-y: auto;
            z-index: 1000;
            transition: all 0.3s ease;
        }
        .sidebar .brand {
            padding: 20px;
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
        .sidebar .admin-profile {
            padding: 20px;
            text-align: center;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }
        .sidebar .admin-profile .avatar {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: #4ecdc4;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 10px;
            font-size: 28px;
            color: #16213e;
        }
        .sidebar .admin-profile h5 {
            margin: 5px 0 2px;
            font-size: 14px;
            font-weight: 600;
        }
        .sidebar .admin-profile small {
            opacity: 0.7;
            font-size: 11px;
        }
        .sidebar ul {
            list-style: none;
            padding: 0;
            margin: 10px 0;
        }
        .sidebar ul li {
            padding: 10px 20px;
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
            font-size: 13px;
        }
        .sidebar ul li a i {
            width: 20px;
            text-align: center;
            font-size: 16px;
        }
        
        /* ===== MAIN CONTENT ===== */
        .main-content {
            margin-left: 260px;
            padding: 20px 30px;
            min-height: 100vh;
        }
        
        /* ===== TOP HEADER ===== */
        .top-header {
            background: white;
            padding: 15px 25px;
            border-radius: 16px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            flex-wrap: wrap;
            gap: 10px;
        }
        .top-header .left h4 {
            color: #1a1a2e;
            font-weight: 700;
            margin: 0;
        }
        .top-header .left small {
            color: #888;
        }
        .top-header .right {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        .top-header .right .logout-btn {
            color: #dc3545;
            font-size: 20px;
            transition: 0.3s;
        }
        .top-header .right .logout-btn:hover {
            transform: scale(1.1);
        }

        .table-card {
            background: white;
            border-radius: 16px;
            padding: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        .status-badge {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }
        .status-badge.active { background: #d4edda; color: #155724; }
        .status-badge.blocked { background: #f8d7da; color: #721c24; }
        .status-badge.pending { background: #fff3cd; color: #856404; }
        
        .alert-custom {
            border-radius: 12px;
            padding: 12px 20px;
            margin-bottom: 20px;
        }
        
        @media (max-width: 992px) {
            .sidebar {
                width: 70px;
            }
            .sidebar .brand h3,
            .sidebar .brand p,
            .sidebar .admin-profile h5,
            .sidebar .admin-profile small,
            .sidebar ul li a span {
                display: none;
            }
            .sidebar .admin-profile .avatar {
                width: 40px;
                height: 40px;
                font-size: 18px;
            }
            .sidebar ul li {
                padding: 12px 15px;
                text-align: center;
            }
            .sidebar ul li a {
                justify-content: center;
            }
            .sidebar ul li a i {
                font-size: 18px;
            }
            .main-content {
                margin-left: 70px;
                padding: 15px;
            }
        }

        @media (max-width: 576px) {
            .main-content {
                padding: 10px;
            }
            .table-responsive {
                font-size: 12px;
            }
            .top-header {
                padding: 10px 15px;
            }
        }
    </style>
</head>
<body>

<?php include 'sidebar.php'; ?>

<div class="main-content">
    <?php include 'header.php'; ?>

    <!-- ===== SUCCESS/ERROR MESSAGES ===== -->
    <?php if (isset($_SESSION['success'])): ?>
    <div class="alert alert-success alert-custom alert-dismissible fade show">
        <i class="bi bi-check-circle-fill me-2"></i>
        <?= $_SESSION['success'] ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php unset($_SESSION['success']); endif; ?>

    <?php if (isset($_SESSION['error'])): ?>
    <div class="alert alert-danger alert-custom alert-dismissible fade show">
        <i class="bi bi-exclamation-triangle-fill me-2"></i>
        <?= $_SESSION['error'] ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php unset($_SESSION['error']); endif; ?>

    <div class="table-card">
        <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
            <h5 class="mb-0"><i class="bi bi-people me-2"></i>All Users (<?= number_format($totalUsers) ?>)</h5>
            <div class="d-flex gap-2">
                <form method="GET" class="d-flex" id="searchForm">
                    <input type="text" name="search" class="form-control form-control-sm" 
                           placeholder="Search by name, ID, email..." 
                           value="<?= htmlspecialchars($search) ?>" style="width:250px;">
                    <button type="submit" class="btn btn-sm btn-primary ms-1">
                        <i class="bi bi-search"></i>
                    </button>
                    <?php if ($search): ?>
                    <a href="users.php" class="btn btn-sm btn-secondary ms-1">
                        <i class="bi bi-x-circle"></i>
                    </a>
                    <?php endif; ?>
                </form>
                <a href="add_user.php" class="btn btn-sm btn-success">
                    <i class="bi bi-person-plus"></i> Add User
                </a>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead class="table-light">
                    <tr>
                        <th>#</th>
                        <th>User</th>
                        <th>Custom ID</th>
                        <th>Email</th>
                        <th>Plan</th>
                        <th>Income</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($users && $users->num_rows > 0): ?>
                    <?php $sn = $offset + 1; ?>
                    <?php while ($user = $users->fetch_assoc()): ?>
                    <tr>
                        <td><?= $sn++ ?></td>
                        <td>
                            <strong><?= htmlspecialchars($user['name']) ?></strong>
                            <br>
                            <small class="text-muted">
                                <i class="bi bi-phone"></i> <?= htmlspecialchars($user['phone']) ?>
                            </small>
                        </td>
                        <td>
                            <span class="badge bg-light text-dark">
                                <?= htmlspecialchars($user['custom_id']) ?>
                            </span>
                            <?php if ($user['role'] == 'admin'): ?>
                            <span class="badge bg-danger">Admin</span>
                            <?php endif; ?>
                        </td>
                        <td><?= htmlspecialchars($user['email']) ?></td>
                        <td>₹<?= number_format($user['plan_amount'] ?? 0) ?></td>
                        <td>₹<?= number_format($user['total_income'] ?? 0) ?></td>
                        <td>
                            <span class="status-badge <?= $user['status'] ?>">
                                <?= ucfirst($user['status']) ?>
                            </span>
                        </td>
                        <td>
                            <div class="btn-group btn-group-sm" role="group">
                                <a href="user_details.php?id=<?= $user['id'] ?>" 
                                   class="btn btn-outline-primary" title="View">
                                    <i class="bi bi-eye"></i>
                                </a>
                                <a href="edit_user.php?id=<?= $user['id'] ?>" 
                                   class="btn btn-outline-warning" title="Edit">
                                    <i class="bi bi-pencil"></i>
                                </a>
                                <?php if ($user['role'] != 'admin'): ?>
                                <a href="users.php?status=<?= $user['id'] ?>" 
                                   class="btn btn-outline-<?= $user['status'] == 'active' ? 'danger' : 'success' ?>" 
                                   title="<?= $user['status'] == 'active' ? 'Block' : 'Activate' ?>">
                                    <i class="bi bi-<?= $user['status'] == 'active' ? 'lock' : 'unlock' ?>"></i>
                                </a>
                                <a href="users.php?delete=<?= $user['id'] ?>" 
                                   class="btn btn-outline-danger" 
                                   title="Delete"
                                   onclick="return confirm('Are you sure you want to delete this user? This action cannot be undone!')">
                                    <i class="bi bi-trash"></i>
                                </a>
                                <?php else: ?>
                                <button class="btn btn-outline-secondary" disabled title="Admin actions disabled">
                                    <i class="bi bi-shield-lock"></i>
                                </button>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                    <?php else: ?>
                    <tr>
                        <td colspan="8" class="text-center text-muted py-4">
                            <i class="bi bi-inbox display-4 d-block mb-2"></i>
                            No users found
                            <?php if ($search): ?>
                            <br>
                            <small>Try adjusting your search</small>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <?php if ($totalPages > 1): ?>
        <nav class="mt-3">
            <ul class="pagination justify-content-center">
                <?php if ($page > 1): ?>
                <li class="page-item">
                    <a class="page-link" href="?page=<?= $page - 1 ?>&search=<?= urlencode($search) ?>">
                        <i class="bi bi-chevron-left"></i>
                    </a>
                </li>
                <?php endif; ?>
                
                <?php 
                $start = max(1, $page - 2);
                $end = min($totalPages, $page + 2);
                for ($i = $start; $i <= $end; $i++): 
                ?>
                <li class="page-item <?= $i == $page ? 'active' : '' ?>">
                    <a class="page-link" href="?page=<?= $i ?>&search=<?= urlencode($search) ?>"><?= $i ?></a>
                </li>
                <?php endfor; ?>
                
                <?php if ($page < $totalPages): ?>
                <li class="page-item">
                    <a class="page-link" href="?page=<?= $page + 1 ?>&search=<?= urlencode($search) ?>">
                        <i class="bi bi-chevron-right"></i>
                    </a>
                </li>
                <?php endif; ?>
            </ul>
        </nav>
        <?php endif; ?>
    </div>

    <div class="text-center text-muted small mt-4 pt-3 border-top">
        &copy; <?= date('Y') ?> MST AI HELP. All rights reserved.
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>