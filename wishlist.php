<?php
require_once 'config.php';
requireLogin();

$user_id = $_SESSION['user_id'];

// Handle add to wishlist
if (isset($_GET['add']) && is_numeric($_GET['add'])) {
    $event_id = $_GET['add'];

    $stmt = $pdo->prepare("SELECT id FROM wishlist WHERE user_id = ? AND event_id = ?");
    $stmt->execute([$user_id, $event_id]);

    if (!$stmt->fetch()) {
        $stmt = $pdo->prepare("INSERT INTO wishlist (user_id, event_id, created_at) VALUES (?, ?, NOW())");
        if ($stmt->execute([$user_id, $event_id])) {
            $success = "Event added to wishlist!";
        } else {
            $error = "Failed to add to wishlist.";
        }
    } else {
        $error = "Event already in your wishlist.";
    }
}

// Handle remove from wishlist
if (isset($_GET['remove']) && is_numeric($_GET['remove'])) {
    $event_id = $_GET['remove'];
    $stmt = $pdo->prepare("DELETE FROM wishlist WHERE user_id = ? AND event_id = ?");
    if ($stmt->execute([$user_id, $event_id])) {
        $success = "Event removed from wishlist.";
    } else {
        $error = "Failed to remove from wishlist.";
    }
}

// Get user's wishlist with event details
$stmt = $pdo->prepare("
    SELECT w.*, 
           e.title, 
           e.description, 
           e.event_date, 
           e.event_time,
           e.location,
           e.price,
           e.status,
           e.capacity,
           c.name as category_name,
           v.name as venue_name,
           (SELECT COUNT(*) FROM bookings WHERE event_id = e.id AND status = 'confirmed') as total_bookings
    FROM wishlist w
    JOIN events e ON w.event_id = e.id
    LEFT JOIN event_categories c ON e.category_id = c.id
    LEFT JOIN venues v ON e.venue_id = v.id
    WHERE w.user_id = ?
    ORDER BY w.created_at DESC
");
$stmt->execute([$user_id]);
$wishlist = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Wishlist - Event Management System</title>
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

        .wishlist-card {
            background: white;
            border-radius: 16px;
            margin-bottom: 25px;
            overflow: hidden;
            transition: all 0.3s ease;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            border: 1px solid #e8e8e8;
        }

        .wishlist-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(75, 83, 32, 0.1);
        }

        .event-image {
            height: 180px;
            background: linear-gradient(135deg, #4b5320, #6b7a2e);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 2.5rem;
            position: relative;
        }

        .event-body {
            padding: 20px;
        }

        .price-tag {
            font-size: 1.3rem;
            font-weight: 700;
            color: #4b5320;
        }

        .status-badge {
            padding: 4px 10px;
            border-radius: 50px;
            font-size: 0.7rem;
            font-weight: 600;
        }

        .status-open {
            background: #28a745;
            color: white;
        }

        .status-closed {
            background: #D4A017;
            color: #4b5320;
        }

        .status-cancelled {
            background: #dc3545;
            color: white;
        }

        .btn-remove {
            background: #dc3545;
            color: white;
            border: none;
            padding: 6px 15px;
            border-radius: 50px;
            font-size: 0.8rem;
            transition: all 0.3s ease;
        }

        .btn-remove:hover {
            background: #c82333;
            transform: translateY(-2px);
        }

        .btn-view {
            background: #4b5320;
            color: white;
            padding: 6px 15px;
            border-radius: 50px;
            font-size: 0.8rem;
            text-decoration: none;
            transition: all 0.3s ease;
        }

        .btn-view:hover {
            background: #3e451a;
            color: white;
            transform: translateY(-2px);
        }

        .btn-book {
            background: #D4A017;
            color: #4b5320;
            border: none;
            padding: 8px 20px;
            border-radius: 50px;
            font-size: 0.85rem;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .btn-book:hover {
            background: #c09010;
            transform: translateY(-2px);
        }

        .empty-state {
            text-align: center;
            padding: 60px 20px;
            background: white;
            border-radius: 16px;
        }

        .capacity-bar {
            height: 5px;
            background: #e8e8e8;
            border-radius: 3px;
            overflow: hidden;
            margin-top: 8px;
        }

        .capacity-fill {
            height: 100%;
            background: #D4A017;
            border-radius: 3px;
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
                    <a href="wishlist.php" class="nav-link active">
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
                <h1><i class="bi bi-heart-fill me-2 text-danger"></i>My Wishlist</h1>
                <p>Events you've saved for later</p>
            </div>

            <?php if (isset($success)): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="bi bi-check-circle-fill me-2"></i><?php echo $success; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <?php if (isset($error)): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i><?php echo $error; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <?php if (empty($wishlist)): ?>
                <div class="empty-state">
                    <i class="bi bi-heart" style="font-size: 4rem; color: #ccc;"></i>
                    <h5 class="mt-3 text-muted">Your wishlist is empty</h5>
                    <p>Save events you're interested in to see them here!</p>
                    <a href="available_events.php" class="btn-view">Browse Events</a>
                </div>
            <?php else: ?>
                <div class="row">
                    <?php foreach ($wishlist as $item):
                        $available_spots = $item['capacity'] - ($item['total_bookings'] ?? 0);
                        $is_available = $item['status'] == 'open' && strtotime($item['event_date']) >= time() && $available_spots > 0;
                    ?>
                        <div class="col-md-6 col-lg-4">
                            <div class="wishlist-card">
                                <div class="event-image">
                                    <i class="bi bi-calendar-event"></i>
                                </div>
                                <div class="event-body">
                                    <div class="d-flex justify-content-between align-items-start mb-2">
                                        <h5 class="mb-0"><?php echo htmlspecialchars($item['title']); ?></h5>
                                        <span class="status-badge status-<?php echo $item['status']; ?>">
                                            <?php echo ucfirst($item['status']); ?>
                                        </span>
                                    </div>

                                    <p class="text-muted small mb-2">
                                        <i class="bi bi-tag me-1"></i>
                                        <?php echo htmlspecialchars($item['category_name'] ?? 'Uncategorized'); ?>
                                    </p>

                                    <p class="mb-2 small">
                                        <i class="bi bi-calendar3 me-2 text-primary"></i>
                                        <?php echo date('M d, Y', strtotime($item['event_date'])); ?>
                                        at <?php echo date('h:i A', strtotime($item['event_time'])); ?>
                                    </p>

                                    <p class="mb-2 small">
                                        <i class="bi bi-geo-alt-fill me-2 text-danger"></i>
                                        <?php echo htmlspecialchars($item['venue_name'] ?? $item['location']); ?>
                                    </p>

                                    <div class="mb-2">
                                        <div class="d-flex justify-content-between small">
                                            <span>Availability:</span>
                                            <span><?php echo $available_spots; ?> spots left</span>
                                        </div>
                                        <div class="capacity-bar">
                                            <div class="capacity-fill" style="width: <?php echo ($item['total_bookings'] / $item['capacity']) * 100; ?>%"></div>
                                        </div>
                                    </div>

                                    <div class="d-flex justify-content-between align-items-center mt-3">
                                        <div class="price-tag">
                                            <?php if ($item['price'] > 0): ?>
                                                $<?php echo number_format($item['price'], 2); ?>
                                            <?php else: ?>
                                                <span class="badge" style="background: #28a745; color: white;">Free</span>
                                            <?php endif; ?>
                                        </div>
                                        <div>
                                            <a href="?remove=<?php echo $item['event_id']; ?>" class="btn-remove me-2"
                                                onclick="return confirm('Remove this event from wishlist?')">
                                                <i class="bi bi-trash-fill"></i>
                                            </a>
                                            <a href="view_event.php?id=<?php echo $item['event_id']; ?>" class="btn-view">
                                                <i class="bi bi-eye-fill"></i> View
                                            </a>
                                        </div>
                                    </div>

                                    <?php if ($is_available): ?>
                                        <div class="mt-3">
                                            <a href="view_event.php?id=<?php echo $item['event_id']; ?>" class="btn-book w-100">
                                                <i class="bi bi-ticket-fill me-2"></i>Book Now
                                            </a>
                                        </div>
                                    <?php endif; ?>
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