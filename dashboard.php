<?php
require_once 'config.php';
requireLogin();

$user_id = $_SESSION['user_id'];
$role = $_SESSION['user_role'];

// Get statistics based on role
if ($role == 'admin') {
    // Admin stats
    $stmt = $pdo->query("SELECT COUNT(*) FROM users");
    $total_users = $stmt->fetchColumn();

    $stmt = $pdo->query("SELECT COUNT(*) FROM events");
    $total_events = $stmt->fetchColumn();

    $stmt = $pdo->query("SELECT COUNT(*) FROM bookings WHERE status = 'confirmed'");
    $total_bookings = $stmt->fetchColumn();

    $stmt = $pdo->query("SELECT COALESCE(SUM(total_amount), 0) FROM bookings WHERE status = 'confirmed'");
    $total_revenue = $stmt->fetchColumn();

    $stmt = $pdo->query("SELECT COUNT(*) FROM events WHERE event_date >= CURDATE() AND status = 'open'");
    $upcoming_events = $stmt->fetchColumn();

    $stmt = $pdo->query("SELECT COUNT(*) FROM events WHERE status = 'open'");
    $active_events = $stmt->fetchColumn();
} elseif ($role == 'organizer') {
    // Organizer stats
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM events WHERE organizer_id = ?");
    $stmt->execute([$user_id]);
    $total_events = $stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM bookings b JOIN events e ON b.event_id = e.id WHERE e.organizer_id = ? AND b.status = 'confirmed'");
    $stmt->execute([$user_id]);
    $total_bookings = $stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT COALESCE(SUM(b.total_amount), 0) FROM bookings b JOIN events e ON b.event_id = e.id WHERE e.organizer_id = ? AND b.status = 'confirmed'");
    $stmt->execute([$user_id]);
    $total_revenue = $stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM events WHERE organizer_id = ? AND event_date >= CURDATE() AND status = 'open'");
    $stmt->execute([$user_id]);
    $upcoming_events = $stmt->fetchColumn();
} else {
    // Regular user stats
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE user_id = ? AND status = 'confirmed'");
    $stmt->execute([$user_id]);
    $total_bookings = $stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT COALESCE(SUM(total_amount), 0) FROM bookings WHERE user_id = ? AND status = 'confirmed'");
    $stmt->execute([$user_id]);
    $total_spent = $stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM wishlist WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $wishlist_count = $stmt->fetchColumn();
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Event Management System</title>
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
            font-family: 'Segoe UI', 'Roboto', system-ui, -apple-system, sans-serif;
            color: #1a1a1a;
        }

        /* Layout */
        .app-wrapper {
            display: flex;
            min-height: 100vh;
        }

        /* Sidebar - Military Green */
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

        /* Main Content */
        .main-content {
            flex: 1;
            margin-left: 280px;
            padding: 30px 40px;
        }

        /* Header */
        .page-header {
            background: white;
            border-radius: 16px;
            padding: 25px 30px;
            margin-bottom: 30px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            border-left: 4px solid #D4A017;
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

        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 24px;
            margin-bottom: 40px;
        }

        .stat-card {
            background: white;
            border-radius: 16px;
            padding: 24px;
            transition: all 0.3s ease;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            border: 1px solid #e8e8e8;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(75, 83, 32, 0.1);
        }

        .stat-icon {
            width: 55px;
            height: 55px;
            background: rgba(75, 83, 32, 0.1);
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 18px;
        }

        .stat-icon i {
            font-size: 28px;
            color: #4b5320;
        }

        .stat-card h3 {
            font-size: 2rem;
            font-weight: 700;
            color: #4b5320;
            margin-bottom: 8px;
        }

        .stat-card p {
            color: #666;
            margin: 0;
            font-weight: 500;
        }

        /* Quick Actions */
        .quick-actions {
            background: white;
            border-radius: 16px;
            padding: 25px;
            margin-bottom: 30px;
            border: 1px solid #e8e8e8;
        }

        .quick-actions h4 {
            color: #4b5320;
            font-weight: 600;
            margin-bottom: 20px;
        }

        .action-buttons {
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
        }

        .action-btn {
            padding: 12px 28px;
            border-radius: 50px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .btn-primary-custom {
            background: #4b5320;
            color: white;
        }

        .btn-primary-custom:hover {
            background: #3e451a;
            color: white;
            transform: translateY(-2px);
        }

        .btn-secondary-custom {
            background: #D4A017;
            color: #4b5320;
        }

        .btn-secondary-custom:hover {
            background: #c09010;
            color: #4b5320;
            transform: translateY(-2px);
        }

        /* Recent Section */
        .recent-section {
            background: white;
            border-radius: 16px;
            padding: 25px;
            border: 1px solid #e8e8e8;
        }

        .recent-section h4 {
            color: #4b5320;
            font-weight: 600;
            margin-bottom: 20px;
        }

        .event-item {
            padding: 15px;
            border-bottom: 1px solid #f0f0f0;
            transition: all 0.3s ease;
        }

        .event-item:hover {
            background: #FDFCF7;
        }

        .event-item:last-child {
            border-bottom: none;
        }

        /* Responsive */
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

            .nav-link i {
                margin: 0;
                font-size: 1.4rem;
            }

            .main-content {
                margin-left: 80px;
                padding: 20px;
            }
        }

        @media (max-width: 768px) {
            .stats-grid {
                grid-template-columns: 1fr;
            }
        }

        /* Scrollbar */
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
        <!-- Sidebar -->
        <div class="sidebar">
            <div class="sidebar-brand">
                <h3>EventTracker</h3>
                <p>Event Management System</p>
            </div>
            <ul class="nav-menu">
                <li class="nav-item">
                    <a href="dashboard.php" class="nav-link active">
                        <i class="bi bi-speedometer2"></i>
                        <span>Dashboard</span>
                    </a>
                </li>
                <?php if ($role == 'admin'): ?>
                    <li class="nav-item">
                        <a href="users.php" class="nav-link">
                            <i class="bi bi-people-fill"></i>
                            <span>Users</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="events.php" class="nav-link">
                            <i class="bi bi-calendar-event-fill"></i>
                            <span>All Events</span>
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
                <?php elseif ($role == 'organizer'): ?>
                    <li class="nav-item">
                        <a href="my_events.php" class="nav-link">
                            <i class="bi bi-calendar-check-fill"></i>
                            <span>My Events</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="create_event.php" class="nav-link">
                            <i class="bi bi-plus-circle-fill"></i>
                            <span>Create Event</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="event_status.php" class="nav-link">
                            <i class="bi bi-toggle-on"></i>
                            <span>Event Status</span>
                        </a>
                    </li>
                <?php else: ?>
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
                <?php endif; ?>
                <li class="nav-item">
                    <a href="profile.php" class="nav-link">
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

        <!-- Main Content -->
        <div class="main-content">
            <div class="page-header">
                <h1>Welcome back, <?php echo htmlspecialchars($_SESSION['user_name']); ?>!</h1>
                <p>manage your events every day</p>
            </div>

            <?php if ($role == 'admin'): ?>
                <!-- Admin Stats -->
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-icon"><i class="bi bi-people-fill"></i></div>
                        <h3><?php echo number_format($total_users); ?></h3>
                        <p>Total Users</p>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon"><i class="bi bi-calendar-event-fill"></i></div>
                        <h3><?php echo number_format($total_events); ?></h3>
                        <p>Total Events</p>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon"><i class="bi bi-ticket-fill"></i></div>
                        <h3><?php echo number_format($total_bookings); ?></h3>
                        <p>Total Bookings</p>
                    </div>
                    <div class="stat-card">
                        
                        <div class="stat-icon"><i class="bi bi-cash-stack"></i></div>
                        <h3>Rwf <?php echo number_format($total_revenue, 2); ?></h3>
                        <p>Total Revenue</p>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon"><i class="bi bi-calendar-check"></i></div>
                        <h3><?php echo number_format($upcoming_events); ?></h3>
                        <p>Upcoming Events</p>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon"><i class="bi bi-check-circle-fill"></i></div>
                        <h3><?php echo number_format($active_events); ?></h3>
                        <p>Active Events</p>
                    </div>
                </div>

                <div class="quick-actions">
                    <h4><i class="bi bi-lightning-charge-fill me-2"></i>Quick Actions</h4>
                    <div class="action-buttons">
                        <a href="create_event.php" class="action-btn btn-primary-custom">
                            <i class="bi bi-plus-circle-fill"></i> Create Event
                        </a>
                        <a href="users.php" class="action-btn btn-secondary-custom">
                            <i class="bi bi-person-plus-fill"></i> Add User
                        </a>
                    </div>
                </div>

            <?php elseif ($role == 'organizer'): ?>
                <!-- Organizer Stats -->
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-icon"><i class="bi bi-calendar-event-fill"></i></div>
                        <h3><?php echo number_format($total_events); ?></h3>
                        <p>My Events</p>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon"><i class="bi bi-ticket-fill"></i></div>
                        <h3><?php echo number_format($total_bookings); ?></h3>
                        <p>Total Bookings</p>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon"><i class="bi bi-cash-stack"></i></div>
                        <h3>Rwf <?php echo number_format($total_revenue, 2); ?></h3>
                        <p>Total Revenue</p>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon"><i class="bi bi-calendar-check"></i></div>
                        <h3><?php echo number_format($upcoming_events); ?></h3>
                        <p>Upcoming Events</p>
                    </div>
                </div>

                <div class="quick-actions">
                    <h4><i class="bi bi-lightning-charge-fill me-2"></i>Quick Actions</h4>
                    <div class="action-buttons">
                        <a href="create_event.php" class="action-btn btn-primary-custom">
                            <i class="bi bi-plus-circle-fill"></i> Create New Event
                        </a>
                        <a href="event_status.php" class="action-btn btn-secondary-custom">
                            <i class="bi bi-toggle-on"></i> Manage Status
                        </a>
                    </div>
                </div>

            <?php else: ?>
                <!-- User Stats -->
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-icon"><i class="bi bi-ticket-fill"></i></div>
                        <h3><?php echo number_format($total_bookings); ?></h3>
                        <p>My Bookings</p>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon"><i class="bi bi-cash-stack"></i></div>
                        <h3>Rwf <?php echo number_format($total_spent, 2); ?></h3>
                        <p>Total Spent</p>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon"><i class="bi bi-heart-fill"></i></div>
                        <h3><?php echo number_format($wishlist_count); ?></h3>
                        <p>Wishlist Items</p>
                    </div>
                </div>

                <div class="quick-actions">
                    <h4><i class="bi bi-lightning-charge-fill me-2"></i>Quick Actions</h4>
                    <div class="action-buttons">
                        <a href="available_events.php" class="action-btn btn-primary-custom">
                            <i class="bi bi-calendar-heart"></i> Browse Events
                        </a>
                        <a href="recommendations.php" class="action-btn btn-secondary-custom">
                            <i class="bi bi-stars"></i> Get Recommendations
                        </a>
                    </div>
                </div>

                <!-- Recent Bookings -->
                <div class="recent-section">
                    <h4><i class="bi bi-clock-history me-2"></i>Recent Bookings</h4>
                    <?php
                    $stmt = $pdo->prepare("SELECT b.*, e.title, e.event_date FROM bookings b JOIN events e ON b.event_id = e.id WHERE b.user_id = ? AND b.status = 'confirmed' ORDER BY b.created_at DESC LIMIT 5");
                    $stmt->execute([$user_id]);
                    $recent = $stmt->fetchAll();

                    if (empty($recent)): ?>
                        <p class="text-muted text-center py-4">No bookings yet. Start exploring events!</p>
                    <?php else: ?>
                        <?php foreach ($recent as $booking): ?>
                            <div class="event-item d-flex justify-content-between align-items-center">
                                <div>
                                    <strong><?php echo htmlspecialchars($booking['title']); ?></strong>
                                    <br>
                                    <small class="text-muted">
                                        <i class="bi bi-calendar3 me-1"></i> <?php echo date('M d, Y', strtotime($booking['event_date'])); ?>
                                    </small>
                                </div>
                                <div class="text-end">
                                    <span class="badge bg-success mb-1"><?php echo $booking['quantity']; ?> tickets</span>
                                    <br>
                                    <small>$<?php echo number_format($booking['total_amount'], 2); ?></small>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>