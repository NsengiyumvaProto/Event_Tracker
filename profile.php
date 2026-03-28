<?php
require_once 'config.php';
requireLogin();

$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'];
$user_email = $_SESSION['user_email'];
$user_role = $_SESSION['user_role'];

$error = '';
$success = '';

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_profile'])) {
        $name = trim($_POST['name']);
        $email = trim($_POST['email']);

        $errors = [];

        if (empty($name)) {
            $errors[] = 'Name is required';
        }

        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Valid email is required';
        }

        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
        $stmt->execute([$email, $user_id]);
        if ($stmt->fetch()) {
            $errors[] = 'Email already in use by another account';
        }

        if (empty($errors)) {
            $stmt = $pdo->prepare("UPDATE users SET name = ?, email = ?, updated_at = NOW() WHERE id = ?");
            if ($stmt->execute([$name, $email, $user_id])) {
                $_SESSION['user_name'] = $name;
                $_SESSION['user_email'] = $email;
                $success = 'Profile updated successfully!';
            } else {
                $error = 'Failed to update profile.';
            }
        } else {
            $error = implode('<br>', $errors);
        }
    }

    // Handle password change
    if (isset($_POST['change_password'])) {
        $current_password = $_POST['current_password'];
        $new_password = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];

        $stmt = $pdo->prepare("SELECT password FROM users WHERE id = ?");
        $stmt->execute([$user_id]);
        $user = $stmt->fetch();

        if (!password_verify($current_password, $user['password'])) {
            $error = 'Current password is incorrect.';
        } elseif (strlen($new_password) < 6) {
            $error = 'New password must be at least 6 characters.';
        } elseif ($new_password !== $confirm_password) {
            $error = 'New passwords do not match.';
        } else {
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE users SET password = ?, updated_at = NOW() WHERE id = ?");
            if ($stmt->execute([$hashed_password, $user_id])) {
                $success = 'Password changed successfully!';
            } else {
                $error = 'Failed to change password.';
            }
        }
    }
}

// Get user statistics
$stmt = $pdo->prepare("
    SELECT 
        COUNT(DISTINCT b.id) as total_bookings,
        COUNT(DISTINCT CASE WHEN b.status = 'confirmed' THEN b.id END) as confirmed_bookings,
        COALESCE(SUM(b.total_amount), 0) as total_spent,
        COUNT(DISTINCT w.id) as wishlist_count
    FROM users u
    LEFT JOIN bookings b ON u.id = b.user_id
    LEFT JOIN wishlist w ON u.id = w.user_id
    WHERE u.id = ?
");
$stmt->execute([$user_id]);
$stats = $stmt->fetch();

// Get recent bookings
$stmt = $pdo->prepare("
    SELECT b.*, e.title as event_title, e.event_date
    FROM bookings b
    JOIN events e ON b.event_id = e.id
    WHERE b.user_id = ?
    ORDER BY b.created_at DESC
    LIMIT 5
");
$stmt->execute([$user_id]);
$recent_bookings = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - Event Management System</title>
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
            padding: 30px;
            margin-bottom: 30px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            border-left: 4px solid #D4A017;
            text-align: center;
        }

        .profile-avatar {
            width: 100px;
            height: 100px;
            background: #4b5320;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            font-size: 3rem;
            color: white;
        }

        .role-badge {
            display: inline-block;
            padding: 5px 15px;
            border-radius: 50px;
            font-size: 0.85rem;
            font-weight: 600;
            margin-top: 10px;
            background: #D4A017;
            color: #4b5320;
        }

        .profile-card {
            background: white;
            border-radius: 16px;
            padding: 25px;
            margin-bottom: 30px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            border: 1px solid #e8e8e8;
        }

        .stat-card {
            background: white;
            border-radius: 12px;
            padding: 20px;
            text-align: center;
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
            margin: 10px 0;
        }

        .form-label {
            font-weight: 600;
            color: #555;
        }

        .form-control {
            border-radius: 10px;
            border: 1px solid #ddd;
            padding: 10px 15px;
        }

        .form-control:focus {
            border-color: #D4A017;
            outline: none;
            box-shadow: 0 0 0 3px rgba(212, 160, 23, 0.1);
        }

        .btn-save {
            background: #4b5320;
            color: white;
            border: none;
            padding: 10px 30px;
            border-radius: 50px;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .btn-save:hover {
            background: #3e451a;
            transform: translateY(-2px);
        }

        .nav-tabs {
            border-bottom: 2px solid #e8e8e8;
            margin-bottom: 25px;
        }

        .nav-tabs .nav-link {
            border: none;
            color: #666;
            font-weight: 600;
            padding: 12px 25px;
        }

        .nav-tabs .nav-link.active {
            color: #4b5320;
            border-bottom: 3px solid #D4A017;
            background: none;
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
                <p>Event Management</p>
            </div>
            <ul class="nav-menu">
                <li class="nav-item">
                    <a href="dashboard.php" class="nav-link">
                        <i class="bi bi-speedometer2"></i>
                        <span>Dashboard</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="available_events.php" class="nav-link">
                        <i class="bi bi-calendar-heart"></i>
                        <span>Available Events</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="my_bookings.php" class="nav-link">
                        <i class="bi bi-ticket-fill"></i>
                        <span>My Bookings</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="wishlist.php" class="nav-link">
                        <i class="bi bi-heart-fill"></i>
                        <span>Wishlist</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="recommendations.php" class="nav-link">
                        <i class="bi bi-stars"></i>
                        <span>Recommendations</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="profile.php" class="nav-link active">
                        <i class="bi bi-person-circle"></i>
                        <span>Profile</span>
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
                <div class="profile-avatar">
                    <?php echo strtoupper(substr($user_name, 0, 1)); ?>
                </div>
                <h2><?php echo htmlspecialchars($user_name); ?></h2>
                <p class="text-muted"><?php echo htmlspecialchars($user_email); ?></p>
                <span class="role-badge">
                    <i class="bi bi-shield-fill me-1"></i><?php echo ucfirst($user_role); ?>
                </span>
            </div>

            <?php if ($success): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="bi bi-check-circle-fill me-2"></i><?php echo $success; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i><?php echo $error; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <!-- Statistics -->
            <div class="row mb-4">
                <div class="col-md-3 mb-3">
                    <div class="stat-card">
                        <i class="bi bi-ticket-fill" style="font-size: 2rem; color: #4b5320;"></i>
                        <h3><?php echo $stats['total_bookings']; ?></h3>
                        <p class="text-muted">Total Bookings</p>
                    </div>
                </div>
                <div class="col-md-3 mb-3">
                    <div class="stat-card">
                        <i class="bi bi-check-circle-fill" style="font-size: 2rem; color: #28a745;"></i>
                        <h3><?php echo $stats['confirmed_bookings']; ?></h3>
                        <p class="text-muted">Confirmed</p>
                    </div>
                </div>
                <div class="col-md-3 mb-3">
                    <div class="stat-card">
                        <i class="bi bi-cash-stack" style="font-size: 2rem; color: #D4A017;"></i>
                        <h3>Rwf <?php echo number_format($stats['total_spent'], 2); ?></h3>
                        <p class="text-muted">Total Spent</p>
                    </div>
                </div>
                <div class="col-md-3 mb-3">
                    <div class="stat-card">
                        <i class="bi bi-heart-fill" style="font-size: 2rem; color: #dc3545;"></i>
                        <h3><?php echo $stats['wishlist_count']; ?></h3>
                        <p class="text-muted">Wishlist Items</p>
                    </div>
                </div>
            </div>

            <!-- Tabs -->
            <ul class="nav nav-tabs" id="profileTab" role="tablist">
                <li class="nav-item">
                    <button class="nav-link active" id="profile-tab" data-bs-toggle="tab" data-bs-target="#profile" type="button" role="tab">
                        <i class="bi bi-person-fill me-2"></i>Profile Settings
                    </button>
                </li>
                <li class="nav-item">
                    <button class="nav-link" id="password-tab" data-bs-toggle="tab" data-bs-target="#password" type="button" role="tab">
                        <i class="bi bi-lock-fill me-2"></i>Change Password
                    </button>
                </li>
                <li class="nav-item">
                    <button class="nav-link" id="bookings-tab" data-bs-toggle="tab" data-bs-target="#bookings" type="button" role="tab">
                        <i class="bi bi-clock-history me-2"></i>Recent Activity
                    </button>
                </li>
            </ul>

            <div class="tab-content">
                <!-- Profile Settings Tab -->
                <div class="tab-pane fade show active" id="profile" role="tabpanel">
                    <div class="profile-card">
                        <h4 class="mb-4"><i class="bi bi-person-gear me-2"></i>Edit Profile</h4>
                        <form method="POST">
                            <div class="mb-3">
                                <label class="form-label">Full Name</label>
                                <input type="text" name="name" class="form-control" value="<?php echo htmlspecialchars($user_name); ?>" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Email Address</label>
                                <input type="email" name="email" class="form-control" value="<?php echo htmlspecialchars($user_email); ?>" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Role</label>
                                <input type="text" class="form-control" value="<?php echo ucfirst($user_role); ?>" disabled>
                                <small class="text-muted">Role cannot be changed</small>
                            </div>
                            <button type="submit" name="update_profile" class="btn-save">
                                <i class="bi bi-save-fill me-2"></i>Save Changes
                            </button>
                        </form>
                    </div>
                </div>

                <!-- Change Password Tab -->
                <div class="tab-pane fade" id="password" role="tabpanel">
                    <div class="profile-card">
                        <h4 class="mb-4"><i class="bi bi-key-fill me-2"></i>Change Password</h4>
                        <form method="POST">
                            <div class="mb-3">
                                <label class="form-label">Current Password</label>
                                <input type="password" name="current_password" class="form-control" required>
                            </div>
                            <div class="mb-3">
                                <label>New Password</label>
                                <div class="input-group">
                                    <input type="password" name="new_password" id="new_password" class="form-control" required>
                                    <span class="input-group-text" onclick="togglePassword('new_password', this)" style="cursor:pointer;">
                                        <i class="bi bi-eye-slash"></i>
                                    </span>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label>Confirm New Password</label>
                                <div class="input-group">
                                    <input type="password" name="confirm_password" id="confirm_password" class="form-control" required>
                                    <span class="input-group-text" onclick="togglePassword('confirm_password', this)" style="cursor:pointer;">
                                        <i class="bi bi-eye-slash"></i>
                                    </span>
                                </div>
                                <div id="password-match-message" style="font-size: 0.95em; margin-top: 5px;"></div>
                            </div>
                            <button type="submit" name="change_password" class="btn-save">
                                <i class="bi bi-shield-lock-fill me-2"></i>Change Password
                            </button>
                        </form>
                    </div>
                </div>

                <!-- Recent Activity Tab -->
                <div class="tab-pane fade" id="bookings" role="tabpanel">
                    <div class="profile-card">
                        <h4 class="mb-4"><i class="bi bi-clock-history me-2"></i>Recent Bookings</h4>
                        <?php if (empty($recent_bookings)): ?>
                            <div class="text-center py-4">
                                <i class="bi bi-calendar-x" style="font-size: 3rem; color: #ccc;"></i>
                                <p class="mt-2 text-muted">No bookings yet</p>
                                <a href="available_events.php" class="btn-save">Browse Events</a>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table">
                                    <thead>
                                        <tr>
                                            <th>Event</th>
                                            <th>Date</th>
                                            <th>Tickets</th>
                                            <th>Amount</th>
                                            <th>Status</th>
                                            <th>Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($recent_bookings as $booking): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($booking['event_title']); ?></td>
                                                <td><?php echo date('M d, Y', strtotime($booking['event_date'])); ?></td>
                                                <td><?php echo $booking['quantity']; ?></td>
                                                <td>Rwf <?php echo number_format($booking['total_amount'], 2); ?></td>
                                                <td>
                                                    <span class="badge" style="background: <?php echo $booking['status'] == 'confirmed' ? '#28a745' : ($booking['status'] == 'pending' ? '#D4A017' : '#dc3545'); ?>; color: white;">
                                                        <?php echo ucfirst($booking['status']); ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <a href="view_event.php?id=<?php echo $booking['event_id']; ?>" class="btn btn-sm" style="background: #4b5320; color: white;">View</a>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                            <div class="text-center mt-3">
                                <a href="my_bookings.php" class="btn btn-link" style="color: #4b5320;">View All Bookings →</a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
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
        document.addEventListener('DOMContentLoaded', function() {
            const newPassword = document.getElementById('new_password');
            const confirmPassword = document.getElementById('confirm_password');
            const message = document.getElementById('password-match-message');

            function checkPasswordMatch() {
                if (!confirmPassword.value) {
                    message.textContent = '';
                    return;
                }
                if (newPassword.value === confirmPassword.value) {
                    message.textContent = 'Passwords match';
                    message.style.color = 'green';
                } else {
                    message.textContent = 'Passwords do not match';
                    message.style.color = 'red';
                }
            }

            newPassword.addEventListener('input', checkPasswordMatch);
            confirmPassword.addEventListener('input', checkPasswordMatch);
        });
    </script> 
</body>

</html>