<?php
require_once 'config.php';
requireLogin();

// Get filter parameters
$category_id = $_GET['category'] ?? 'all';
$venue_id = $_GET['venue'] ?? 'all';
$search = $_GET['search'] ?? '';
$price_min = $_GET['price_min'] ?? '';
$price_max = $_GET['price_max'] ?? '';
$date_filter = $_GET['date'] ?? 'upcoming';

// Get all categories for filter
$categories = $pdo->query("SELECT id, name FROM event_categories ORDER BY name")->fetchAll();

// Get all venues for filter
$venues = $pdo->query("SELECT id, name FROM venues WHERE status = 'active' ORDER BY name")->fetchAll();

// Build query
$query = "
    SELECT e.*, 
           c.name as category_name,
           v.name as venue_name,
           COUNT(DISTINCT b.id) as total_bookings,
           (SELECT MIN(price) FROM ticket_tiers WHERE event_id = e.id AND status = 'active') as min_tier_price,
           (SELECT SUM(quantity) FROM ticket_tiers WHERE event_id = e.id AND status = 'active') as total_capacity
    FROM events e
    LEFT JOIN event_categories c ON e.category_id = c.id
    LEFT JOIN venues v ON e.venue_id = v.id
    LEFT JOIN bookings b ON e.id = b.event_id AND b.status = 'confirmed'
    WHERE e.status = 'open'
";

$params = [];

if ($category_id !== 'all') {
    $query .= " AND e.category_id = ?";
    $params[] = $category_id;
}

if ($venue_id !== 'all') {
    $query .= " AND e.venue_id = ?";
    $params[] = $venue_id;
}

if (!empty($search)) {
    $query .= " AND (e.title LIKE ? OR e.description LIKE ? OR e.location LIKE ?)";
    $search_term = "%$search%";
    $params[] = $search_term;
    $params[] = $search_term;
    $params[] = $search_term;
}

if ($price_min !== '') {
    $query .= " AND (SELECT MIN(price) FROM ticket_tiers WHERE event_id = e.id) >= ?";
    $params[] = $price_min;
}

if ($price_max !== '') {
    $query .= " AND (SELECT MIN(price) FROM ticket_tiers WHERE event_id = e.id) <= ?";
    $params[] = $price_max;
}

if ($date_filter === 'upcoming') {
    $query .= " AND e.event_date >= CURDATE()";
} elseif ($date_filter === 'today') {
    $query .= " AND e.event_date = CURDATE()";
} elseif ($date_filter === 'week') {
    $query .= " AND e.event_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY)";
} elseif ($date_filter === 'month') {
    $query .= " AND e.event_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)";
}

$query .= " GROUP BY e.id ORDER BY e.event_date ASC";
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$events = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Available Events - Event Management System</title>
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

        .filter-sidebar {
            background: white;
            border-radius: 16px;
            padding: 25px;
            position: sticky;
            top: 20px;
            border: 1px solid #e8e8e8;
        }

        .filter-sidebar h5 {
            color: #4b5320;
            font-weight: 600;
            margin-bottom: 20px;
        }

        .filter-input {
            border-radius: 10px;
            border: 1px solid #ddd;
            padding: 10px 12px;
            width: 100%;
            font-size: 0.9rem;
        }

        .filter-input:focus {
            border-color: #D4A017;
            outline: none;
        }

        .btn-apply {
            background: #4b5320;
            color: white;
            border: none;
            padding: 10px;
            border-radius: 10px;
            font-weight: 600;
            width: 100%;
            transition: all 0.3s ease;
        }

        .btn-apply:hover {
            background: #3e451a;
            transform: translateY(-2px);
        }

        .event-card {
            background: white;
            border-radius: 16px;
            margin-bottom: 20px;
            overflow: hidden;
            transition: all 0.3s ease;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            border: 1px solid #e8e8e8;
        }

        .event-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(75, 83, 32, 0.1);
        }

        .event-image {
            height: 200px;
            background: linear-gradient(135deg, #4b5320, #6b7a2e);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 3rem;
        }

        .event-body {
            padding: 20px;
        }

        .price-tag {
            font-size: 1.5rem;
            font-weight: 700;
            color: #4b5320;
        }

        .price-from {
            font-size: 0.9rem;
            font-weight: normal;
            color: #666;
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
                    <a href="available_events.php" class="nav-link active">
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
                <h1>Available Events</h1>
                <p>Discover and book amazing events</p>
            </div>

            <div class="row">
                <div class="col-md-3">
                    <div class="filter-sidebar">
                        <h5><i class="bi bi-funnel-fill me-2"></i>Filter Events</h5>
                        <hr>
                        <form method="GET" action="">
                            <div class="mb-3">
                                <label class="form-label">Search</label>
                                <input type="text" name="search" class="filter-input" placeholder="Search events..." value="<?php echo htmlspecialchars($search); ?>">
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Category</label>
                                <select name="category" class="filter-input">
                                    <option value="all">All Categories</option>
                                    <?php foreach ($categories as $cat): ?>
                                        <option value="<?php echo $cat['id']; ?>" <?php echo $category_id == $cat['id'] ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($cat['name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Venue</label>
                                <select name="venue" class="filter-input">
                                    <option value="all">All Venues</option>
                                    <?php foreach ($venues as $ven): ?>
                                        <option value="<?php echo $ven['id']; ?>" <?php echo $venue_id == $ven['id'] ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($ven['name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Price Range</label>
                                <div class="row">
                                    <div class="col-6">
                                        <input type="number" name="price_min" class="filter-input" placeholder="Min" value="<?php echo $price_min; ?>">
                                    </div>
                                    <div class="col-6">
                                        <input type="number" name="price_max" class="filter-input" placeholder="Max" value="<?php echo $price_max; ?>">
                                    </div>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Date</label>
                                <select name="date" class="filter-input">
                                    <option value="upcoming" <?php echo $date_filter == 'upcoming' ? 'selected' : ''; ?>>Upcoming Events</option>
                                    <option value="today" <?php echo $date_filter == 'today' ? 'selected' : ''; ?>>Today</option>
                                    <option value="week" <?php echo $date_filter == 'week' ? 'selected' : ''; ?>>This Week</option>
                                    <option value="month" <?php echo $date_filter == 'month' ? 'selected' : ''; ?>>This Month</option>
                                </select>
                            </div>
                            <button type="submit" class="btn-apply">Apply Filters</button>
                            <a href="available_events.php" class="btn btn-link w-100 mt-2" style="color: #4b5320;">Clear Filters</a>
                        </form>
                    </div>
                </div>

                <div class="col-md-9">
                    <h4 class="mb-3"><?php echo count($events); ?> Events Available</h4>

                    <?php if (empty($events)): ?>
                        <div class="text-center py-5 bg-white rounded-3">
                            <i class="bi bi-calendar-x" style="font-size: 4rem; color: #ccc;"></i>
                            <h4 class="mt-3 text-muted">No events found</h4>
                            <p>Try adjusting your filters</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($events as $event):
                            $display_price = $event['min_tier_price'] !== null ? $event['min_tier_price'] : 0;
                            $total_capacity = $event['total_capacity'] ?: 0;
                            $booked_percentage = $total_capacity > 0 ? ($event['total_bookings'] / $total_capacity) * 100 : 0;
                            $available_spots = $total_capacity - ($event['total_bookings'] ?? 0);
                        ?>
                            <div class="event-card">
                                <div class="row g-0">
                                    <div class="col-md-4">
                                        <div class="event-image">
                                            <i class="bi bi-calendar-event"></i>
                                        </div>
                                    </div>
                                    <div class="col-md-8">
                                        <div class="event-body">
                                            <div class="d-flex justify-content-between align-items-start">
                                                <h5><?php echo htmlspecialchars($event['title']); ?></h5>
                                                <div class="text-end">
                                                    <div class="price-tag">
                                                        <?php if ($display_price > 0): ?>
                                                            From Rwf <?php echo number_format($display_price, 2); ?>
                                                        <?php else: ?>
                                                            Free
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="mb-2">
                                                <span class="badge" style="background: #D4A017; color: #4b5320;"><?php echo htmlspecialchars($event['category_name'] ?? 'General'); ?></span>
                                            </div>
                                            <p class="text-muted"><?php echo substr(htmlspecialchars($event['description']), 0, 150); ?>...</p>
                                            <div class="row">
                                                <div class="col-md-6">
                                                    <small class="text-muted">
                                                        <i class="bi bi-calendar3 me-1"></i>
                                                        <?php echo date('F d, Y', strtotime($event['event_date'])); ?>
                                                        at <?php echo date('h:i A', strtotime($event['event_time'])); ?>
                                                    </small>
                                                </div>
                                                <div class="col-md-6">
                                                    <small class="text-muted">
                                                        <i class="bi bi-geo-alt-fill me-1"></i>
                                                        <?php echo htmlspecialchars($event['venue_name'] ?? $event['location']); ?>
                                                    </small>
                                                </div>
                                            </div>
                                            <div class="mt-3">
                                                <div class="d-flex justify-content-between">
                                                    <small class="text-muted">
                                                        <i class="bi bi-people-fill me-1"></i>
                                                        <?php echo max(0, $available_spots); ?> spots left
                                                    </small>
                                                    <a href="view_event.php?id=<?php echo $event['id']; ?>" class="btn btn-sm" style="background: #4b5320; color: white;">View Details</a>
                                                </div>
                                                <div class="progress mt-1" style="height: 5px;">
                                                    <div class="progress-bar" style="width: <?php echo $booked_percentage; ?>%; background: #D4A017;"></div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>