<?php
require_once 'config.php';
requireLogin();

$user_id = $_SESSION['user_id'];

// Handle cancellation
if (isset($_GET['cancel'])) {
    $booking_id = $_GET['cancel'];
    $stmt = $pdo->prepare("UPDATE bookings SET status = 'cancelled' WHERE id = ? AND user_id = ?");
    if ($stmt->execute([$booking_id, $user_id])) {
        $_SESSION['message'] = 'Booking cancelled successfully';
    }
    header('Location: my_bookings.php');
    exit();
}

// Fetch user's bookings
$stmt = $pdo->prepare("
    SELECT b.*, e.title, e.description, e.location, e.event_date, e.event_time, e.capacity,
           u.name as organizer_name,
           (SELECT COUNT(*) FROM bookings WHERE event_id = e.id AND status = 'confirmed') as total_bookings
    FROM bookings b
    JOIN events e ON b.event_id = e.id
    JOIN users u ON e.organizer_id = u.id
    WHERE b.user_id = ? AND b.status = 'confirmed'
    ORDER BY e.event_date ASC
");
$stmt->execute([$user_id]);
$bookings = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Bookings - Event Management System</title>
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
        }

        .page-header h1 {
            font-size: 1.8rem;
            font-weight: 700;
            color: #4b5320;
            margin-bottom: 5px;
        }

        .booking-card {
            background: white;
            border-radius: 16px;
            margin-bottom: 25px;
            overflow: hidden;
            transition: all 0.3s ease;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            border: 1px solid #e8e8e8;
        }

        .booking-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(75, 83, 32, 0.1);
        }

        .booking-header {
            background: linear-gradient(135deg, #4b5320, #6b7a2e);
            color: white;
            padding: 20px;
        }

        .booking-body {
            padding: 20px;
        }

        .booking-footer {
            background: #FDFCF7;
            padding: 15px 20px;
            border-top: 1px solid #e8e8e8;
        }

        .btn-cancel {
            background: #dc3545;
            color: white;
            border: none;
            padding: 8px 20px;
            border-radius: 50px;
            font-size: 0.85rem;
            transition: all 0.3s ease;
        }

        .btn-cancel:hover {
            background: #c82333;
            transform: translateY(-2px);
        }

        .btn-view {
            background: #4b5320;
            color: white;
            padding: 8px 20px;
            border-radius: 50px;
            font-size: 0.85rem;
            text-decoration: none;
            display: inline-block;
            transition: all 0.3s ease;
        }

        .btn-view:hover {
            background: #3e451a;
            color: white;
            transform: translateY(-2px);
        }

        .status-upcoming {
            background: #D4A017;
            color: #4b5320;
            padding: 5px 12px;
            border-radius: 50px;
            font-size: 0.75rem;
            font-weight: 600;
        }

        .status-past {
            background: #6c757d;
            color: white;
            padding: 5px 12px;
            border-radius: 50px;
            font-size: 0.75rem;
            font-weight: 600;
        }

        .empty-state {
            text-align: center;
            padding: 60px 20px;
            background: white;
            border-radius: 16px;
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
                    <a href="my_bookings.php" class="nav-link active">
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

        <div class="main-content">
            <div class="page-header">
                <h1>My Bookings</h1>
                <p>View and manage your event tickets</p>
            </div>

            <?php if (isset($_SESSION['message'])): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="bi bi-check-circle-fill me-2"></i><?php echo $_SESSION['message'];
                                                                unset($_SESSION['message']); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <?php if (empty($bookings)): ?>
                <div class="empty-state">
                    <i class="bi bi-ticket" style="font-size: 4rem; color: #ccc;"></i>
                    <h4 class="mt-3 text-muted">No bookings yet</h4>
                    <p>Start exploring and book your first event!</p>
                    <a href="available_events.php" class="btn-view">Browse Events</a>
                </div>
            <?php else: ?>
                <div class="row">
                    <?php foreach ($bookings as $booking):
                        $is_past = strtotime($booking['event_date']) < time();
                        $available_spots = $booking['capacity'] - ($booking['total_bookings'] ?? 0);
                    ?>
                        <div class="col-md-6 col-lg-4">
                            <div class="booking-card">
                                <div class="booking-header">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <h5 class="mb-2"><?php echo htmlspecialchars($booking['title']); ?></h5>
                                        <span class="<?php echo $is_past ? 'status-past' : 'status-upcoming'; ?>">
                                            <?php echo $is_past ? 'Past Event' : 'Upcoming'; ?>
                                        </span>
                                    </div>
                                    <small>
                                        <i class="bi bi-calendar3 me-1"></i>
                                        <?php echo date('F d, Y', strtotime($booking['event_date'])); ?>
                                        at <?php echo date('h:i A', strtotime($booking['event_time'])); ?>
                                    </small>
                                </div>
                                <div class="booking-body">
                                    <p class="text-muted small"><?php echo substr(htmlspecialchars($booking['description']), 0, 100); ?>...</p>
                                    <hr>
                                    <div class="mb-2">
                                        <i class="bi bi-geo-alt-fill me-2 text-muted"></i>
                                        <?php echo htmlspecialchars($booking['location']); ?>
                                    </div>
                                    <div class="mb-2">
                                        <i class="bi bi-person-circle me-2 text-muted"></i>
                                        Organized by: <?php echo htmlspecialchars($booking['organizer_name']); ?>
                                    </div>
                                    <div class="mb-2">
                                        <i class="bi bi-ticket-fill me-2 text-muted"></i>
                                        Tickets: <strong><?php echo $booking['quantity']; ?></strong>
                                    </div>
                                    <div class="mb-2">
                                        <i class="bi bi-cash-stack me-2 text-muted"></i>
                                        Total: <strong class="text-success">Rwf <?php echo number_format($booking['total_amount'], 2); ?></strong>
                                    </div>
                                    <div class="mb-2">
                                        <i class="bi bi-clock-history me-2 text-muted"></i>
                                        Booked on: <?php echo date('M d, Y', strtotime($booking['booking_date'])); ?>
                                    </div>
                                </div>
                                <div class="booking-footer">
                                    <?php if (!$is_past): ?>
                                        <a href="?cancel=<?php echo $booking['id']; ?>" class="btn-cancel"
                                            onclick="return confirm('Are you sure you want to cancel this booking? This action cannot be undone.')">
                                            <i class="bi bi-x-circle-fill me-1"></i> Cancel Booking
                                        </a>
                                    <?php endif; ?>
                                    <a href="view_event.php?id=<?php echo $booking['event_id']; ?>" class="btn-view float-end">
                                        <i class="bi bi-eye-fill me-1"></i> View Event
                                    </a>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>