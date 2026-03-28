<?php
require_once 'config.php';
requireLogin();

$user_id = $_SESSION['user_id'];

// Get user's booking history to understand preferences
$stmt = $pdo->prepare("
    SELECT DISTINCT e.category_id, c.name as category_name
    FROM bookings b
    JOIN events e ON b.event_id = e.id
    LEFT JOIN event_categories c ON e.category_id = c.id
    WHERE b.user_id = ? AND b.status = 'confirmed'
    LIMIT 5
");
$stmt->execute([$user_id]);
$user_categories = $stmt->fetchAll();

// Get user's wishlist items
$stmt = $pdo->prepare("
    SELECT event_id FROM wishlist WHERE user_id = ?
");
$stmt->execute([$user_id]);
$wishlist_events = $stmt->fetchAll(PDO::FETCH_COLUMN);

// Build recommendation query based on user preferences
$category_ids = array_column($user_categories, 'category_id');
$category_ids = array_filter($category_ids);

$query = "
    SELECT e.*, 
           c.name as category_name,
           v.name as venue_name,
           (SELECT COUNT(*) FROM bookings WHERE event_id = e.id AND status = 'confirmed') as total_bookings,
           CASE 
               WHEN e.id IN (" . ($wishlist_events ? implode(',', $wishlist_events) : '0') . ") THEN 1
               ELSE 0
           END as in_wishlist
    FROM events e
    LEFT JOIN event_categories c ON e.category_id = c.id
    LEFT JOIN venues v ON e.venue_id = v.id
    WHERE e.status = 'open' 
    AND e.event_date >= CURDATE()
";

$params = [];

// Add category preference if user has booked events
if (!empty($category_ids)) {
    $placeholders = str_repeat('?,', count($category_ids) - 1) . '?';
    $query .= " AND e.category_id IN ($placeholders)";
    $params = array_merge($params, $category_ids);
}

// Exclude events user has already booked
$query .= " AND e.id NOT IN (
    SELECT event_id FROM bookings WHERE user_id = ? AND status = 'confirmed'
)";

$params[] = $user_id;

$query .= " ORDER BY 
    CASE WHEN e.id IN (" . ($wishlist_events ? implode(',', $wishlist_events) : '0') . ") THEN 1 ELSE 0 END DESC,
    e.event_date ASC
    LIMIT 12";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$recommendations = $stmt->fetchAll();

// If not enough recommendations, get popular events
if (count($recommendations) < 6) {
    $popular_query = "
        SELECT e.*, 
               c.name as category_name,
               v.name as venue_name,
               COUNT(b.id) as booking_count,
               CASE 
                   WHEN e.id IN (" . ($wishlist_events ? implode(',', $wishlist_events) : '0') . ") THEN 1
                   ELSE 0
               END as in_wishlist
        FROM events e
        LEFT JOIN event_categories c ON e.category_id = c.id
        LEFT JOIN venues v ON e.venue_id = v.id
        LEFT JOIN bookings b ON e.id = b.event_id AND b.status = 'confirmed'
        WHERE e.status = 'open' 
        AND e.event_date >= CURDATE()
        AND e.id NOT IN (SELECT event_id FROM bookings WHERE user_id = ? AND status = 'confirmed')
        GROUP BY e.id
        ORDER BY booking_count DESC, e.event_date ASC
        LIMIT 6
    ";

    $stmt = $pdo->prepare($popular_query);
    $stmt->execute([$user_id]);
    $popular_events = $stmt->fetchAll();

    // Merge recommendations
    $recommendations = array_merge($recommendations, $popular_events);
    $recommendations = array_slice($recommendations, 0, 12);
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recommended Events - Event Management System</title>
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

        .recommendation-card {
            background: white;
            border-radius: 16px;
            margin-bottom: 25px;
            overflow: hidden;
            transition: all 0.3s ease;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            border: 1px solid #e8e8e8;
            height: 100%;
        }

        .recommendation-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(75, 83, 32, 0.1);
        }

        .event-image {
            height: 160px;
            background: linear-gradient(135deg, #4b5320, #6b7a2e);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 2.5rem;
            position: relative;
        }

        .event-badge {
            position: absolute;
            top: 10px;
            right: 10px;
            z-index: 10;
        }

        .event-body {
            padding: 20px;
        }

        .price-tag {
            font-size: 1.2rem;
            font-weight: 700;
            color: #4b5320;
        }

        .btn-book {
            background: #4b5320;
            color: white;
            border: none;
            padding: 8px 20px;
            border-radius: 50px;
            font-size: 0.85rem;
            width: 100%;
            transition: all 0.3s ease;
        }

        .btn-book:hover {
            background: #3e451a;
            transform: translateY(-2px);
        }

        .btn-wishlist {
            background: white;
            border: 1px solid #ddd;
            color: #dc3545;
            padding: 6px;
            border-radius: 50%;
            width: 32px;
            height: 32px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s ease;
            text-decoration: none;
        }

        .btn-wishlist:hover {
            background: #dc3545;
            color: white;
            border-color: #dc3545;
        }

        .btn-wishlist.active {
            background: #dc3545;
            color: white;
        }

        .category-badge {
            display: inline-block;
            padding: 4px 10px;
            background: #FDFCF7;
            border-radius: 50px;
            font-size: 0.7rem;
            color: #666;
            border: 1px solid #e8e8e8;
        }

        .empty-state {
            text-align: center;
            padding: 60px 20px;
            background: white;
            border-radius: 16px;
        }

        .recommendation-badge {
            background: #D4A017;
            color: #4b5320;
            padding: 5px 15px;
            border-radius: 50px;
            font-size: 0.8rem;
            display: inline-block;
        }

        .capacity-bar {
            height: 5px;
            background: #e8e8e8;
            border-radius: 3px;
            overflow: hidden;
            margin-top: 5px;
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
                <h3>EvenTracker</h3>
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
                    <a href="recommendations.php" class="nav-link active">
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
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h1><i class="bi bi-stars me-2 text-warning"></i>Recommended For You</h1>
                        <p>Personalized event suggestions based on your interests</p>
                    </div>
                    <?php if (!empty($user_categories)): ?>
                        <div>
                            <span class="recommendation-badge">
                                <i class="bi bi-tag me-1"></i>
                                Based on: <?php echo implode(', ', array_column($user_categories, 'category_name')); ?>
                            </span>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <?php if (empty($recommendations)): ?>
                <div class="empty-state">
                    <i class="bi bi-stars" style="font-size: 4rem; color: #D4A017;"></i>
                    <h5 class="mt-3 text-muted">No recommendations yet</h5>
                    <p>Book some events to get personalized recommendations!</p>
                    <a href="available_events.php" class="btn-book" style="display: inline-block; width: auto;">Browse Events</a>
                </div>
            <?php else: ?>
                <div class="row">
                    <?php foreach ($recommendations as $event):
                        $available_spots = $event['capacity'] - ($event['total_bookings'] ?? 0);
                    ?>
                        <div class="col-md-6 col-lg-4 mb-4">
                            <div class="recommendation-card">
                                <div class="event-image">
                                    <i class="bi bi-calendar-event"></i>
                                    <?php if ($event['in_wishlist']): ?>
                                        <div class="event-badge">
                                            <span class="badge" style="background: #dc3545;">
                                                <i class="bi bi-heart-fill"></i> In Wishlist
                                            </span>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <div class="event-body">
                                    <div class="d-flex justify-content-between align-items-start mb-2">
                                        <h5 class="mb-0"><?php echo htmlspecialchars($event['title']); ?></h5>
                                        <a href="wishlist.php?add=<?php echo $event['id']; ?>" class="btn-wishlist <?php echo $event['in_wishlist'] ? 'active' : ''; ?>"
                                            onclick="return !this.classList.contains('active')">
                                            <i class="bi bi-heart-fill"></i>
                                        </a>
                                    </div>

                                    <div class="mb-2">
                                        <span class="category-badge">
                                            <i class="bi bi-tag me-1"></i>
                                            <?php echo htmlspecialchars($event['category_name'] ?? 'Uncategorized'); ?>
                                        </span>
                                    </div>

                                    <p class="mb-2 small">
                                        <i class="bi bi-calendar3 me-2 text-primary"></i>
                                        <?php echo date('M d, Y', strtotime($event['event_date'])); ?>
                                        at <?php echo date('h:i A', strtotime($event['event_time'])); ?>
                                    </p>

                                    <p class="mb-2 small">
                                        <i class="bi bi-geo-alt-fill me-2 text-danger"></i>
                                        <?php echo htmlspecialchars($event['venue_name'] ?? $event['location']); ?>
                                    </p>

                                    <div class="mb-2">
                                        <div class="d-flex justify-content-between small text-muted">
                                            <span><?php echo max(0, $available_spots); ?> spots left</span>
                                            <span><?php echo $event['total_bookings'] ?? 0; ?> booked</span>
                                        </div>
                                        <div class="capacity-bar">
                                            <div class="capacity-fill" style="width: <?php echo ($event['total_bookings'] / $event['capacity']) * 100; ?>%"></div>
                                        </div>
                                    </div>

                                    <div class="d-flex justify-content-between align-items-center mb-3">
                                        <div class="price-tag">
                                            <?php if ($event['price'] > 0): ?>
                                                Rwf <?php echo number_format($event['price'], 2); ?>
                                            <?php else: ?>
                                                <span class="badge" style="background: #28a745; color: white;">Free</span>
                                            <?php endif; ?>
                                        </div>
                                        <small class="text-muted">
                                            <i class="bi bi-clock me-1"></i>
                                            <?php
                                            $days_left = round((strtotime($event['event_date']) - time()) / 86400);
                                            echo $days_left > 0 ? $days_left . ' days left' : 'Soon';
                                            ?>
                                        </small>
                                    </div>

                                    <a href="view_event.php?id=<?php echo $event['id']; ?>" class="btn-book">
                                        <i class="bi bi-ticket-fill me-2"></i>Book Now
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