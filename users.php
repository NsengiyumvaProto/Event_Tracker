<?php
require_once 'config.php';
requireLogin();
requireAdmin();
$user_id = $_SESSION['user_id'];
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Users - Event Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            background: #FDFCF7;
            font-family: 'Segoe UI', 'Roboto', system-ui, sans-serif;
            color: #1a1a1a;
        }

        .app-wrapper {
            display: flex;
            min-height: 100vh;
        }

        .sidebar {
            width: 280px;
            background: #4b5320;
            position: fixed;
            height: 100vh;
            left: 0;
            top: 0;
            overflow-y: auto;
            transition: all 0.3s ease;
            box-shadow: 2px 0 10px rgba(0, 0, 0, 0.1);
        }

        .sidebar-brand {
            padding: 25px 20px;
            text-align: center;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            margin-bottom: 20px;
        }

        .sidebar-brand h3 {
            color: #D4A017;
            font-weight: 700;
            margin: 0;
            font-size: 1.5rem;
        }

        .sidebar-brand p {
            color: rgba(255, 255, 255, 0.7);
            font-size: 0.8rem;
            margin-top: 5px;
        }

        .nav-menu {
            list-style: none;
            padding: 0;
            margin: 0;
        }

        .nav-item {
            margin: 5px 15px;
        }

        .nav-link {
            display: flex;
            align-items: center;
            padding: 12px 18px;
            color: rgba(255, 255, 255, 0.85);
            text-decoration: none;
            border-radius: 12px;
            transition: all 0.3s ease;
            font-weight: 500;
            gap: 12px;
        }

        .nav-link i {
            font-size: 1.2rem;
            width: 24px;
        }

        .nav-link:hover {
            background: rgba(212, 160, 23, 0.2);
            color: #D4A017;
        }

        .nav-link.active {
            background: #D4A017;
            color: #4b5320;
        }

        .main-content {
            flex: 1;
            margin-left: 280px;
            padding: 30px 40px;
        }

        .page-header {
            background: white;
            border-radius: 16px;
            padding: 25px 30px;
            margin-bottom: 30px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            border-left: 4px solid #D4A017;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
        }

        .page-header h1 {
            font-size: 1.8rem;
            font-weight: 700;
            color: #4b5320;
            margin-bottom: 5px;
        }

        .page-header p {
            color: #666;
            margin: 0;
        }

        .search-box {
            border-radius: 50px;
            padding: 10px 18px;
            border: 1px solid #e8e8e8;
            width: 280px;
            font-size: 0.9rem;
            transition: all 0.3s ease;
        }

        .search-box:focus {
            border-color: #D4A017;
            outline: none;
            box-shadow: 0 0 0 3px rgba(212, 160, 23, 0.1);
        }

        .add-user-btn {
            background: #4b5320;
            color: white;
            border-radius: 50px;
            padding: 10px 24px;
            font-size: 0.9rem;
            font-weight: 600;
            border: none;
            transition: all 0.3s ease;
        }

        .add-user-btn:hover {
            background: #3e451a;
            transform: translateY(-2px);
        }

        .filter-section {
            background: white;
            border-radius: 12px;
            padding: 15px 20px;
            margin-bottom: 25px;
            border: 1px solid #e8e8e8;
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
            align-items: center;
        }

        .filter-btn {
            border: 1px solid #e8e8e8;
            background: white;
            color: #666;
            font-size: 0.85rem;
            padding: 6px 16px;
            border-radius: 50px;
            transition: all 0.3s ease;
            cursor: pointer;
        }

        .filter-btn:hover {
            border-color: #D4A017;
            color: #D4A017;
        }

        .filter-btn.active {
            background: #4b5320;
            color: white;
            border-color: #4b5320;
        }

        .users-card {
            background: white;
            border-radius: 16px;
            padding: 25px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            border: 1px solid #e8e8e8;
        }

        .table th {
            font-size: 0.8rem;
            color: #4b5320;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            border-top: none;
            border-bottom: 2px solid #e8e8e8;
        }

        .table td {
            font-size: 0.9rem;
            color: #1a1a1a;
            padding: 14px 10px;
            vertical-align: middle;
        }

        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: #4b5320;
            color: white;
            font-weight: 600;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.1rem;
        }

        .role-badge {
            background: #D4A017;
            color: #4b5320;
            font-size: 0.75rem;
            padding: 4px 12px;
            border-radius: 50px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }

        .status-badge {
            font-size: 0.75rem;
            padding: 4px 12px;
            border-radius: 50px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }

        .status-active {
            background: rgba(40, 167, 69, 0.1);
            color: #28a745;
        }

        .status-inactive {
            background: rgba(212, 160, 23, 0.1);
            color: #D4A017;
        }

        .status-suspended {
            background: rgba(220, 53, 69, 0.1);
            color: #dc3545;
        }

        .action-btn {
            border-radius: 50px;
            font-size: 0.7rem;
            padding: 5px 12px;
            transition: all 0.3s ease;
        }

        .action-btn:hover {
            transform: translateY(-2px);
        }

        .btn-edit {
            background: #4b5320;
            color: white;
            border: none;
        }

        .btn-edit:hover {
            background: #3e451a;
        }

        .btn-delete {
            background: #dc3545;
            color: white;
            border: none;
        }

        .btn-delete:hover {
            background: #c82333;
        }

        .btn-status {
            background: #D4A017;
            color: #4b5320;
            border: none;
        }

        .btn-status:hover {
            background: #c09010;
        }

        .stat-card {
            background: white;
            border-radius: 12px;
            padding: 20px;
            border: 1px solid #e8e8e8;
            transition: all 0.3s ease;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(75, 83, 32, 0.1);
        }

        .stat-card h3 {
            font-size: 2rem;
            font-weight: 700;
            color: #4b5320;
            margin-bottom: 5px;
        }

        .modal-header {
            background: #4b5320;
            color: white;
            border-radius: 16px 16px 0 0;
        }

        .modal-header .btn-close {
            filter: brightness(0) invert(1);
        }

        .form-label {
            font-size: 0.85rem;
            font-weight: 600;
            color: #555;
        }

        .form-control,
        .form-select {
            border-radius: 10px;
            border: 1px solid #e8e8e8;
            padding: 10px 15px;
            font-size: 0.9rem;
        }

        .form-control:focus,
        .form-select:focus {
            border-color: #D4A017;
            outline: none;
            box-shadow: 0 0 0 3px rgba(212, 160, 23, 0.1);
        }

        .btn-primary-custom {
            background: #4b5320;
            color: white;
            border: none;
            padding: 10px 25px;
            border-radius: 50px;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .btn-primary-custom:hover {
            background: #3e451a;
            transform: translateY(-2px);
        }

        @media (max-width: 992px) {
            .sidebar {
                width: 80px;
            }

            .sidebar-brand h3,
            .sidebar-brand p,
            .nav-link span {
                display: none;
            }

            .nav-link {
                justify-content: center;
                padding: 12px;
            }

            .main-content {
                margin-left: 80px;
            }
        }

        @media (max-width: 768px) {
            .main-content {
                padding: 20px;
            }

            .page-header {
                flex-direction: column;
                text-align: center;
            }

            .filter-section {
                flex-direction: column;
                align-items: stretch;
            }

            .table {
                font-size: 0.8rem;
            }
        }

        ::-webkit-scrollbar {
            width: 8px;
        }

        ::-webkit-scrollbar-track {
            background: #FDFCF7;
        }

        ::-webkit-scrollbar-thumb {
            background: #4b5320;
            border-radius: 4px;
        }
    </style>
</head>

<body>
    <div class="app-wrapper">
        <div class="sidebar">
            <div class="sidebar-brand">
                <h3>EventHub Pro</h3>
                <p>Admin Panel</p>
            </div>
            <ul class="nav-menu">
                <li class="nav-item">
                    <a href="dashboard.php" class="nav-link">
                        <i class="bi bi-speedometer2"></i>
                        <span>Dashboard</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="users.php" class="nav-link active">
                        <i class="bi bi-people-fill"></i>
                        <span>Users</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="events.php" class="nav-link">
                        <i class="bi bi-calendar-event-fill"></i>
                        <span>Events</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="bookings.php" class="nav-link">
                        <i class="bi bi-ticket-fill"></i>
                        <span>Bookings</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="revenue.php" class="nav-link">
                        <i class="bi bi-cash-stack"></i>
                        <span>Revenue</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="logout.php" class="nav-link">
                        <i class="bi bi-box-arrow-right"></i>
                        <span>Logout</span>
                    </a>
                </li>
            </ul>
        </div>

        <div class="main-content">
            <div class="page-header">
                <div>
                    <h1><i class="bi bi-people-fill me-2"></i>Manage Users</h1>
                    <p>View and manage all system users</p>
                </div>
                <div>
                    <input type="text" class="search-box" id="searchInput" placeholder="🔍 Search users by name or email...">
                    <button class="add-user-btn ms-2" data-bs-toggle="modal" data-bs-target="#addUserModal">
                        <i class="bi bi-person-plus-fill me-1"></i> Add New User
                    </button>
                </div>
            </div>

            <!-- Filter Section -->
            <div class="filter-section">
                <span class="fw-bold me-2" style="color: #4b5320;">Filter by Status:</span>
                <button class="filter-btn active" onclick="filterUsers('all')">All</button>
                <button class="filter-btn" onclick="filterUsers('active')">Active</button>
                <button class="filter-btn" onclick="filterUsers('inactive')">Inactive</button>
                <button class="filter-btn" onclick="filterUsers('suspended')">Suspended</button>

                <span class="fw-bold ms-4 me-2" style="color: #4b5320;">Filter by Role:</span>
                <button class="filter-btn" onclick="filterByRole('all')">All</button>
                <button class="filter-btn" onclick="filterByRole('admin')">Admin</button>
                <button class="filter-btn" onclick="filterByRole('organizer')">Organizer</button>
                <button class="filter-btn" onclick="filterByRole('user')">User</button>
            </div>

            <!-- Users Table Card -->
            <div class="users-card">
                <?php
                // Handle user actions
                if (isset($_GET['action']) && isset($_GET['id'])) {
                    $action = $_GET['action'];
                    $target_id = $_GET['id'];

                    if ($action === 'delete' && $target_id != $_SESSION['user_id']) {
                        try {
                            $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
                            $stmt->execute([$target_id]);
                            echo '<div class="alert alert-success alert-dismissible fade show" role="alert">
                                    <i class="bi bi-check-circle-fill me-2"></i>User deleted successfully!
                                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                                  </div>';
                        } catch (PDOException $e) {
                            echo '<div class="alert alert-danger alert-dismissible fade show" role="alert">
                                    <i class="bi bi-exclamation-triangle-fill me-2"></i>Cannot delete user. They may have associated events or bookings.
                                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                                  </div>';
                        }
                    }

                    if ($action === 'toggle_role') {
                        $new_role = $_GET['role'] ?? 'user';
                        if ($target_id != $_SESSION['user_id']) {
                            $stmt = $pdo->prepare("UPDATE users SET role = ? WHERE id = ?");
                            $stmt->execute([$new_role, $target_id]);
                            echo '<div class="alert alert-success alert-dismissible fade show" role="alert">
                                    <i class="bi bi-check-circle-fill me-2"></i>User role updated successfully!
                                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                                  </div>';
                        }
                    }

                    if ($action === 'toggle_status') {
                        $new_status = $_GET['status'] ?? 'active';
                        if ($target_id != $_SESSION['user_id']) {
                            $stmt = $pdo->prepare("UPDATE users SET status = ? WHERE id = ?");
                            $stmt->execute([$new_status, $target_id]);
                            echo '<div class="alert alert-success alert-dismissible fade show" role="alert">
                                    <i class="bi bi-check-circle-fill me-2"></i>User status updated successfully!
                                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                                  </div>';
                        }
                    }
                }

                // Get all users
                $stmt = $pdo->query("SELECT * FROM users ORDER BY created_at DESC");
                $users = $stmt->fetchAll();
                ?>

                <div class="table-responsive">
                    <table class="table table-hover" id="usersTable">
                        <thead>
                            <tr>
                                <th>User</th>
                                <th>Email</th>
                                <th>Role</th>
                                <th>Status</th>
                                <th>Last Login</th>
                                <th>Joined</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($users as $user):
                                $initial = strtoupper(substr($user['name'], 0, 1));
                            ?>
                                <tr data-status="<?php echo $user['status']; ?>" data-role="<?php echo $user['role']; ?>">
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <div class="user-avatar me-3">
                                                <?php echo $initial; ?>
                                            </div>
                                            <div>
                                                <strong><?php echo htmlspecialchars($user['name']); ?></strong>
                                                <?php if ($user['id'] == $_SESSION['user_id']): ?>
                                                    <span class="badge ms-2" style="background: #D4A017; color: #4b5320;">You</span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <i class="bi bi-envelope-fill me-2 text-muted"></i>
                                        <?php echo htmlspecialchars($user['email']); ?>
                                    </td>
                                    <td>
                                        <span class="role-badge">
                                            <?php if ($user['role'] === 'admin'): ?>
                                                <i class="bi bi-shield-fill"></i> Admin
                                            <?php elseif ($user['role'] === 'organizer'): ?>
                                                <i class="bi bi-calendar-event-fill"></i> Organizer
                                            <?php else: ?>
                                                <i class="bi bi-person-fill"></i> User
                                            <?php endif; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($user['status'] === 'active'): ?>
                                            <span class="status-badge status-active">
                                                <i class="bi bi-check-circle-fill"></i> Active
                                            </span>
                                        <?php elseif ($user['status'] === 'inactive'): ?>
                                            <span class="status-badge status-inactive">
                                                <i class="bi bi-clock-fill"></i> Inactive
                                            </span>
                                        <?php elseif ($user['status'] === 'suspended'): ?>
                                            <span class="status-badge status-suspended">
                                                <i class="bi bi-exclamation-triangle-fill"></i> Suspended
                                            </span>
                                        <?php else: ?>
                                            <span class="status-badge status-inactive">
                                                <i class="bi bi-question-circle-fill"></i> Unknown
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if (!empty($user['last_login'])): ?>
                                            <i class="bi bi-clock-history me-1 text-muted"></i>
                                            <?php echo timeAgo($user['last_login']); ?>
                                        <?php else: ?>
                                            <span class="text-muted">Never</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <i class="bi bi-calendar3 me-1 text-muted"></i>
                                        <?php echo date('M d, Y', strtotime($user['created_at'])); ?>
                                        <br>
                                        <small class="text-muted">
                                            <?php echo timeAgo($user['created_at']); ?>
                                        </small>
                                    </td>
                                    <td>
                                        <?php if ($user['id'] != $_SESSION['user_id']): ?>
                                            <div class="dropdown d-inline-block me-1">
                                                <button class="btn btn-sm btn-edit action-btn dropdown-toggle" type="button" data-bs-toggle="dropdown">
                                                    <i class="bi bi-shield"></i> Role
                                                </button>
                                                <ul class="dropdown-menu">
                                                    <li><a class="dropdown-item <?php echo $user['role'] === 'admin' ? 'active' : ''; ?>" href="?action=toggle_role&id=<?php echo $user['id']; ?>&role=admin"><i class="bi bi-shield-fill me-2"></i>Admin</a></li>
                                                    <li><a class="dropdown-item <?php echo $user['role'] === 'organizer' ? 'active' : ''; ?>" href="?action=toggle_role&id=<?php echo $user['id']; ?>&role=organizer"><i class="bi bi-calendar-event-fill me-2"></i>Organizer</a></li>
                                                    <li><a class="dropdown-item <?php echo $user['role'] === 'user' ? 'active' : ''; ?>" href="?action=toggle_role&id=<?php echo $user['id']; ?>&role=user"><i class="bi bi-person-fill me-2"></i>User</a></li>
                                                </ul>
                                            </div>

                                            <div class="dropdown d-inline-block me-1">
                                                <button class="btn btn-sm btn-status action-btn dropdown-toggle" type="button" data-bs-toggle="dropdown">
                                                    <i class="bi bi-toggle-on"></i> Status
                                                </button>
                                                <ul class="dropdown-menu">
                                                    <li><a class="dropdown-item <?php echo $user['status'] === 'active' ? 'active' : ''; ?>" href="?action=toggle_status&id=<?php echo $user['id']; ?>&status=active"><i class="bi bi-check-circle-fill me-2 text-success"></i>Active</a></li>
                                                    <li><a class="dropdown-item <?php echo $user['status'] === 'inactive' ? 'active' : ''; ?>" href="?action=toggle_status&id=<?php echo $user['id']; ?>&status=inactive"><i class="bi bi-clock-fill me-2 text-warning"></i>Inactive</a></li>
                                                    <li><a class="dropdown-item <?php echo $user['status'] === 'suspended' ? 'active' : ''; ?>" href="?action=toggle_status&id=<?php echo $user['id']; ?>&status=suspended"><i class="bi bi-exclamation-triangle-fill me-2 text-danger"></i>Suspended</a></li>
                                                </ul>
                                            </div>

                                            <a href="?action=delete&id=<?php echo $user['id']; ?>" class="btn btn-sm btn-delete action-btn" onclick="return confirm('⚠️ Are you sure you want to delete this user?\nThis action cannot be undone and may affect related events and bookings.')">
                                                <i class="bi bi-trash-fill"></i> Delete
                                            </a>
                                        <?php else: ?>
                                            <span class="badge" style="background: #D4A017; color: #4b5320; padding: 6px 12px;">
                                                <i class="bi bi-person-circle me-1"></i> Current User
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <?php if (empty($users)): ?>
                    <div class="text-center py-5">
                        <i class="bi bi-people" style="font-size: 4rem; color: #ccc;"></i>
                        <h4 class="mt-3 text-muted">No Users Found</h4>
                        <p>Get started by adding your first user</p>
                        <button class="add-user-btn" data-bs-toggle="modal" data-bs-target="#addUserModal">
                            <i class="bi bi-person-plus-fill me-2"></i>Add User
                        </button>
                    </div>
                <?php endif; ?>
            </div>

            <!-- User Statistics -->
            <?php
            $total_users = count($users);
            $admin_count = count(array_filter($users, function ($u) {
                return $u['role'] === 'admin';
            }));
            $organizer_count = count(array_filter($users, function ($u) {
                return $u['role'] === 'organizer';
            }));
            $user_count = count(array_filter($users, function ($u) {
                return $u['role'] === 'user';
            }));
            $active_count = count(array_filter($users, function ($u) {
                return $u['status'] === 'active';
            }));
            $inactive_count = count(array_filter($users, function ($u) {
                return $u['status'] === 'inactive';
            }));
            $suspended_count = count(array_filter($users, function ($u) {
                return $u['status'] === 'suspended';
            }));
            ?>

            <div class="row mt-4 g-4">
                <div class="col-md-3">
                    <div class="stat-card">
                        <i class="bi bi-people-fill" style="font-size: 2.2rem; color: #4b5320;"></i>
                        <h3><?php echo $total_users; ?></h3>
                        <p class="text-muted mb-0">Total Users</p>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-card">
                        <i class="bi bi-shield-fill" style="font-size: 2.2rem; color: #D4A017;"></i>
                        <h3><?php echo $admin_count; ?></h3>
                        <p class="text-muted mb-0">Admins</p>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-card">
                        <i class="bi bi-calendar-event-fill" style="font-size: 2.2rem; color: #4b5320;"></i>
                        <h3><?php echo $organizer_count; ?></h3>
                        <p class="text-muted mb-0">Organizers</p>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-card">
                        <i class="bi bi-person-fill" style="font-size: 2.2rem; color: #D4A017;"></i>
                        <h3><?php echo $user_count; ?></h3>
                        <p class="text-muted mb-0">Regular Users</p>
                    </div>
                </div>
            </div>

            <div class="row mt-4 g-4">
                <div class="col-md-4">
                    <div class="stat-card">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h3 class="text-success"><?php echo $active_count; ?></h3>
                                <p class="text-muted mb-0">Active Users</p>
                            </div>
                            <i class="bi bi-check-circle-fill" style="font-size: 2.2rem; color: #28a745;"></i>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="stat-card">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h3 style="color: #D4A017;"><?php echo $inactive_count; ?></h3>
                                <p class="text-muted mb-0">Inactive Users</p>
                            </div>
                            <i class="bi bi-clock-fill" style="font-size: 2.2rem; color: #D4A017;"></i>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="stat-card">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h3 class="text-danger"><?php echo $suspended_count; ?></h3>
                                <p class="text-muted mb-0">Suspended Users</p>
                            </div>
                            <i class="bi bi-exclamation-triangle-fill" style="font-size: 2.2rem; color: #dc3545;"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Add User Modal -->
    <div class="modal fade" id="addUserModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-person-plus-fill me-2"></i>Add New User</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="create_user.php">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Full Name</label>
                            <input type="text" name="name" class="form-control" placeholder="Enter full name" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Email Address</label>
                            <input type="email" name="email" class="form-control" placeholder="user@example.com" required>
                        </div>
                        <div class="mb-3">
                            <label>Password</label>
                            <div class="input-group">
                                <input type="password" name="password" id="password" class="form-control" required>
                                <span class="input-group-text" onclick="togglePassword('password', this)" style="cursor:pointer;">
                                    <i class="bi bi-eye-slash"></i>
                                </span>
                            </div>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Role</label>
                                    <select name="role" class="form-select">
                                        <option value="user">👤 User</option>
                                        <option value="organizer">📅 Organizer</option>
                                        <option value="admin">🛡️ Admin</option>
                                    </select>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Status</label>
                                    <select name="status" class="form-select">
                                        <option value="active" selected>✅ Active</option>
                                        <option value="inactive">⏳ Inactive</option>
                                        <option value="suspended">⚠️ Suspended</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-primary-custom">
                                <i class="bi bi-check-circle-fill me-2"></i>Create User
                            </button>
                        </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function togglePassword(fieldId, el) {
            const input = document.getElementById(fieldId);
            const icon = el.querySelector('i');
            if (input.type === "password") {
                input.type = "text";
                icon.classList.remove('bi-eye-slash');
                icon.classList.add('bi-eye');
            } else {
                input.type = "password";
                icon.classList.remove('bi-eye');
                icon.classList.add('bi-eye-slash');
            }
        }

        function searchUsers() {
            const input = document.getElementById('searchInput');
            const filter = input.value.toLowerCase();
            const table = document.getElementById('usersTable');
            const rows = table.getElementsByTagName('tr');

            for (let i = 1; i < rows.length; i++) {
                const row = rows[i];
                const name = row.cells[0]?.textContent.toLowerCase() || '';
                const email = row.cells[1]?.textContent.toLowerCase() || '';

                if (name.includes(filter) || email.includes(filter)) {
                    row.style.display = '';
                } else {
                    row.style.display = 'none';
                }
            }
        }

        function filterUsers(status) {
            const rows = document.querySelectorAll('#usersTable tbody tr');
            document.querySelectorAll('.filter-btn').forEach(btn => btn.classList.remove('active'));
            event.target.classList.add('active');

            rows.forEach(row => {
                if (status === 'all') {
                    row.style.display = '';
                } else {
                    const rowStatus = row.getAttribute('data-status');
                    row.style.display = rowStatus === status ? '' : 'none';
                }
            });
        }

        function filterByRole(role) {
            const rows = document.querySelectorAll('#usersTable tbody tr');
            rows.forEach(row => {
                if (role === 'all') {
                    row.style.display = '';
                } else {
                    const rowRole = row.getAttribute('data-role');
                    row.style.display = rowRole === role ? '' : 'none';
                }
            });
        }

        document.getElementById('searchInput')?.addEventListener('keyup', searchUsers);
    </script>
</body>

</html>