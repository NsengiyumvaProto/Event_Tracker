<?php
require_once 'config.php';

// Get filter parameters
$category = isset($_GET['category']) ? (int)$_GET['category'] : 0;
$price_range = isset($_GET['price']) ? $_GET['price'] : 'all';
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$sort = isset($_GET['sort']) ? $_GET['sort'] : 'date';

// Build query with ticket tier information
$query = "
    SELECT e.*, 
           c.name as category_name,
           v.name as venue_name,
           u.name as organizer_name,
           COUNT(DISTINCT b.id) as total_bookings,
           (SELECT MIN(price) FROM ticket_tiers WHERE event_id = e.id AND status = 'active') as min_tier_price,
           (SELECT MAX(price) FROM ticket_tiers WHERE event_id = e.id AND status = 'active') as max_tier_price,
           (SELECT COUNT(DISTINCT id) FROM ticket_tiers WHERE event_id = e.id AND status = 'active') as tier_count,
           (SELECT SUM(quantity) FROM ticket_tiers WHERE event_id = e.id AND status = 'active') as total_capacity,
           (SELECT GROUP_CONCAT(CONCAT(name, '|', price, '|', quantity - sold, '|', status) ORDER BY price ASC SEPARATOR '||') 
            FROM ticket_tiers WHERE event_id = e.id AND status = 'active') as ticket_tiers_info
    FROM events e
    LEFT JOIN event_categories c ON e.category_id = c.id
    LEFT JOIN venues v ON e.venue_id = v.id
    LEFT JOIN users u ON e.organizer_id = u.id
    LEFT JOIN bookings b ON e.id = b.event_id AND b.status = 'confirmed'
    WHERE e.status = 'open' 
    AND e.event_date >= CURDATE()
";

$params = [];

// Category filter
if ($category > 0) {
    $query .= " AND e.category_id = ?";
    $params[] = $category;
}

// Price filter based on ticket tiers
if ($price_range !== 'all') {
    switch ($price_range) {
        case 'free':
            $query .= " AND (SELECT MIN(price) FROM ticket_tiers WHERE event_id = e.id) = 0";
            break;
        case 'under25':
            $query .= " AND (SELECT MIN(price) FROM ticket_tiers WHERE event_id = e.id) > 0 AND (SELECT MIN(price) FROM ticket_tiers WHERE event_id = e.id) <= 25";
            break;
        case '25to50':
            $query .= " AND (SELECT MIN(price) FROM ticket_tiers WHERE event_id = e.id) > 25 AND (SELECT MIN(price) FROM ticket_tiers WHERE event_id = e.id) <= 50";
            break;
        case '50to100':
            $query .= " AND (SELECT MIN(price) FROM ticket_tiers WHERE event_id = e.id) > 50 AND (SELECT MIN(price) FROM ticket_tiers WHERE event_id = e.id) <= 100";
            break;
        case 'over100':
            $query .= " AND (SELECT MIN(price) FROM ticket_tiers WHERE event_id = e.id) > 100";
            break;
    }
}

// Search filter
if (!empty($search)) {
    $query .= " AND (e.title LIKE ? OR e.description LIKE ? OR e.location LIKE ?)";
    $search_term = "%$search%";
    $params[] = $search_term;
    $params[] = $search_term;
    $params[] = $search_term;
}

// Sorting
$query .= " GROUP BY e.id";
if ($sort === 'date') {
    $query .= " ORDER BY e.event_date ASC";
} elseif ($sort === 'price_low') {
    $query .= " ORDER BY min_tier_price ASC";
} elseif ($sort === 'price_high') {
    $query .= " ORDER BY min_tier_price DESC";
} elseif ($sort === 'popular') {
    $query .= " ORDER BY total_bookings DESC";
}

$query .= " LIMIT 12";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$events = $stmt->fetchAll();

// Get featured events (upcoming and popular)
$stmt = $pdo->query("
    SELECT e.*, c.name as category_name, COUNT(b.id) as booking_count,
           (SELECT MIN(price) FROM ticket_tiers WHERE event_id = e.id) as min_price,
           (SELECT GROUP_CONCAT(CONCAT(name, '|', price) ORDER BY price ASC SEPARATOR '||') 
            FROM ticket_tiers WHERE event_id = e.id AND status = 'active') as ticket_tiers_info
    FROM events e
    LEFT JOIN event_categories c ON e.category_id = c.id
    LEFT JOIN bookings b ON e.id = b.event_id AND b.status = 'confirmed'
    WHERE e.status = 'open' 
    AND e.event_date >= CURDATE()
    GROUP BY e.id
    ORDER BY booking_count DESC, e.event_date ASC
    LIMIT 3
");
$featured_events = $stmt->fetchAll();

// Get all categories for filter
$categories = $pdo->query("SELECT id, name FROM event_categories ORDER BY name")->fetchAll();

$is_logged_in = isset($_SESSION['user_id']);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Event-Tracker - Discover Amazing Events</title>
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

        /* Layout */
        .app-wrapper {
            display: flex;
            min-height: 100vh;
        }

        /* Sidebar - Only for logged-in users */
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
            z-index: 1000;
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
            transition: all 0.3s ease;
        }

        .with-sidebar {
            margin-left: 280px;
        }

        .no-sidebar {
            margin-left: 0;
        }

        /* Top Navigation Bar */
        .top-nav {
            background: #4b5320;
            padding: 15px 0;
            position: sticky;
            top: 0;
            z-index: 999;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }

        .top-nav .container {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .logo {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .logo i {
            font-size: 1.8rem;
            color: #D4A017;
        }

        .logo h2 {
            margin: 0;
            color: white;
            font-weight: 700;
            font-size: 1.5rem;
        }

        .logo span {
            color: #D4A017;
        }

        .nav-links {
            display: flex;
            gap: 20px;
            align-items: center;
        }

        .nav-links a {
            color: rgba(255, 255, 255, 0.9);
            text-decoration: none;
            font-weight: 500;
            transition: all 0.3s ease;
            padding: 8px 16px;
            border-radius: 50px;
        }

        .nav-links a:hover {
            color: #D4A017;
            background: rgba(212, 160, 23, 0.1);
        }

        .btn-login {
            background: #D4A017;
            color: #4b5320 !important;
        }

        .btn-login:hover {
            background: #c09010;
            transform: translateY(-2px);
        }

        .btn-register {
            border: 1px solid #D4A017;
            color: #D4A017 !important;
        }

        .btn-register:hover {
            background: #D4A017;
            color: #4b5320 !important;
        }

        /* Hero Section */
        .hero {
            background: linear-gradient(135deg, #4b5320 0%, #6b7a2e 100%);
            color: white;
            padding: 80px 0;
            text-align: center;
            position: relative;
            overflow: hidden;
        }

        .hero::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1440 320"><path fill="rgba(255,255,255,0.05)" fill-opacity="1" d="M0,96L48,112C96,128,192,160,288,160C384,160,480,128,576,122.7C672,117,768,139,864,154.7C960,171,1056,181,1152,170.7C1248,160,1344,128,1392,112L1440,96L1440,320L1392,320C1344,320,1248,320,1152,320C1056,320,960,320,864,320C768,320,672,320,576,320C480,320,384,320,288,320C192,320,96,320,48,320L0,320Z"></path></svg>') no-repeat bottom;
            background-size: cover;
            opacity: 0.3;
        }

        .hero h1 {
            font-size: 3.5rem;
            font-weight: 800;
            margin-bottom: 20px;
            position: relative;
        }

        .hero p {
            font-size: 1.2rem;
            opacity: 0.95;
            max-width: 700px;
            margin: 0 auto;
            position: relative;
        }

        .hero .company-desc {
            font-size: 1rem;
            max-width: 600px;
            margin: 20px auto 0;
            opacity: 0.85;
            line-height: 1.6;
        }

        .search-box {
            max-width: 600px;
            margin: 40px auto 0;
            display: flex;
            gap: 10px;
            position: relative;
        }

        .search-box input {
            flex: 1;
            padding: 15px 20px;
            border: none;
            border-radius: 50px;
            font-size: 1rem;
            outline: none;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.1);
        }

        .search-box input:focus {
            box-shadow: 0 0 0 3px rgba(212, 160, 23, 0.3);
        }

        .search-box button {
            padding: 15px 30px;
            border-radius: 50px;
            border: none;
            background: #D4A017;
            color: #4b5320;
            font-weight: 600;
            transition: all 0.3s ease;
            cursor: pointer;
        }

        .search-box button:hover {
            background: #c09010;
            transform: translateY(-2px);
        }

        /* Container */
        .content-container {
            padding: 40px;
        }

        /* Section Title */
        .section-title {
            color: #4b5320;
            font-weight: 700;
            margin-bottom: 30px;
            border-left: 4px solid #D4A017;
            padding-left: 15px;
        }

        /* Featured Section */
        .featured-card {
            background: white;
            border-radius: 20px;
            overflow: hidden;
            transition: all 0.3s ease;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
            margin-bottom: 30px;
            border: 1px solid #e8e8e8;
        }

        .featured-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 15px 30px rgba(75, 83, 32, 0.15);
        }

        .featured-image {
            height: 220px;
            background-size: cover;
            background-position: center;
            position: relative;
        }

        .featured-badge {
            position: absolute;
            top: 15px;
            right: 15px;
            background: #D4A017;
            color: #4b5320;
            padding: 5px 15px;
            border-radius: 50px;
            font-size: 0.75rem;
            font-weight: 600;
        }

        /* Event Cards */
        .event-card {
            background: white;
            border-radius: 16px;
            overflow: hidden;
            transition: all 0.3s ease;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            margin-bottom: 25px;
            height: 100%;
            border: 1px solid #e8e8e8;
        }

        .event-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(75, 83, 32, 0.1);
        }

        .event-image {
            height: 180px;
            background-size: cover;
            background-position: center;
            position: relative;
        }

        .event-price-badge {
            position: absolute;
            bottom: 10px;
            right: 10px;
            background: #4b5320;
            color: white;
            padding: 5px 12px;
            border-radius: 50px;
            font-weight: 600;
            font-size: 0.85rem;
        }

        .event-body {
            padding: 18px;
        }

        .event-title {
            font-size: 1rem;
            font-weight: 700;
            margin-bottom: 10px;
        }

        .event-title a {
            color: #1a1a1a;
            text-decoration: none;
        }

        .event-title a:hover {
            color: #D4A017;
        }

        .event-meta {
            font-size: 0.8rem;
            color: #6c757d;
            margin-bottom: 6px;
        }

        .category-badge {
            display: inline-block;
            padding: 3px 10px;
            background: #FDFCF7;
            border-radius: 50px;
            font-size: 0.7rem;
            color: #4b5320;
            border: 1px solid #e8e8e8;
        }

        /* Ticket Tiers Styles */
        .ticket-tiers {
            margin-top: 12px;
            padding-top: 10px;
            border-top: 1px solid #e8e8e8;
        }

        .tier-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 5px 0;
            font-size: 0.75rem;
        }

        .tier-name {
            font-weight: 600;
            color: #4b5320;
        }

        .tier-price {
            color: #D4A017;
            font-weight: 600;
        }

        .tier-available {
            font-size: 0.65rem;
            color: #28a745;
        }

        .price-range {
            font-size: 0.7rem;
            color: #6c757d;
            margin-top: 5px;
        }

        /* Sidebar Filters */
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
            font-weight: 700;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid #D4A017;
        }

        .filter-section {
            margin-bottom: 25px;
        }

        .filter-section h6 {
            color: #4b5320;
            font-weight: 600;
            margin-bottom: 12px;
        }

        .filter-option {
            display: block;
            padding: 6px 0;
            color: #666;
            text-decoration: none;
            font-size: 0.9rem;
            transition: all 0.3s ease;
        }

        .filter-option:hover {
            color: #D4A017;
            padding-left: 5px;
        }

        .filter-option.active {
            color: #D4A017;
            font-weight: 600;
        }

        /* Dropdown Select */
        .category-select {
            width: 100%;
            padding: 10px 12px;
            border-radius: 10px;
            border: 1px solid #e8e8e8;
            background: white;
            color: #1a1a1a;
            font-size: 0.9rem;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .category-select:focus {
            border-color: #D4A017;
            outline: none;
            box-shadow: 0 0 0 3px rgba(212, 160, 23, 0.1);
        }

        .btn-clear {
            background: #4b5320;
            color: white;
            border: none;
            padding: 8px 20px;
            border-radius: 50px;
            font-size: 0.85rem;
            width: 100%;
            transition: all 0.3s ease;
            text-align: center;
            text-decoration: none;
            display: block;
        }

        .btn-clear:hover {
            background: #3e451a;
            transform: translateY(-2px);
            color: white;
        }

        .btn-view {
            background: #4b5320;
            color: white;
            border: none;
            padding: 6px 15px;
            border-radius: 50px;
            font-size: 0.8rem;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-block;
        }

        .btn-view:hover {
            background: #3e451a;
            transform: translateY(-2px);
            color: white;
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

            .with-sidebar {
                margin-left: 80px;
            }
        }

        @media (max-width: 768px) {
            .content-container {
                padding: 20px;
            }

            .hero h1 {
                font-size: 2rem;
            }

            .hero p {
                font-size: 1rem;
            }

            .search-box {
                flex-direction: column;
            }

            .search-box button {
                width: 100%;
            }

            .top-nav .container {
                flex-direction: column;
                gap: 15px;
            }

            .nav-links {
                flex-wrap: wrap;
                justify-content: center;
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
        <!-- Sidebar - Only for logged-in users -->
        <?php if ($is_logged_in): ?>
            <div class="sidebar">
                <div class="sidebar-brand">
                    <h3>Event-Tracker</h3>
                    <p><?php echo ucfirst($_SESSION['user_role']); ?> Panel</p>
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
            <div class="main-content with-sidebar">
            <?php else: ?>
                <div class="main-content no-sidebar">
                <?php endif; ?>



                <!-- Bootstrap Responsive Navbar -->
                <nav class="navbar navbar-expand-lg navbar-dark" style="background: #4b5320;">
                    <div class="container">
                        <a class="navbar-brand d-flex align-items-center" href="index.php">
                            <i class="bi bi-calendar-event-fill me-2"></i>
                            <span>Event-<span style="color:#D4A017;">Tracker</span></span>
                        </a>
                        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNavbar" aria-controls="mainNavbar" aria-expanded="false" aria-label="Toggle navigation">
                            <span class="navbar-toggler-icon"></span>
                        </button>
                        <div class="collapse navbar-collapse" id="mainNavbar">
                            <ul class="navbar-nav ms-auto mb-2 mb-lg-0">
                                <li class="nav-item"><a class="nav-link" href="index.php"><i class="bi bi-house-fill me-1"></i>Home</a></li>
                                <li class="nav-item"><a class="nav-link btn-login" href="login.php"><i class="bi bi-box-arrow-in-right me-1"></i>Login</a></li>
                                <li class="nav-item"><a class="nav-link btn-register" href="register.php"><i class="bi bi-person-plus-fill me-1"></i>Register</a></li>
                                <li class="nav-item"><a class="nav-link btn-cart" href="staff_login.php"><i class="bi bi-people me-1"></i>Staff</a></li>
                                <li class="nav-item"><a class="nav-link" href="report.html" target="_blank"><i class="bi bi-file-text-fill me-1"></i>Report</a></li>
                            </ul>
                        </div>
                    </div>
                </nav>

                <!-- Hero Section -->
                <div class="hero">
                    <div class="container">
                        <h1><i class="bi bi-calendar-event-fill me-2"></i>Discover Amazing Events</h1>
                        <p>Your ultimate destination for finding and booking the best events around you</p>
                        <div class="company-desc">
                            <i class="bi bi-quote me-2"></i>Event-Tracker is a premier event management platform that connects event organizers with enthusiastic attendees.
                            From concerts and conferences to workshops and festivals, we make it easy to discover, track, and book the experiences that matter to you.
                            Join thousands of satisfied users who trust Event-Tracker for their event discovery needs.
                        </div>
                        <form class="search-box" method="GET" action="index.php">
                            <input type="text" name="search" placeholder="Search events by title, location..." value="<?php echo htmlspecialchars($search); ?>">
                            <button type="submit"><i class="bi bi-search"></i> Search Events</button>
                        </form>
                    </div>
                </div>

                <div class="content-container">
                    <!-- Featured Events Section -->
                    <?php if (!empty($featured_events) && empty($search) && $category == 0): ?>
                        <h2 class="section-title"><i class="bi bi-star-fill text-warning me-2"></i>Featured Events</h2>
                        <div class="row mb-5">
                            <?php foreach ($featured_events as $event):
                                $display_price = $event['min_price'] !== null ? $event['min_price'] : 0;
                                $ticket_tiers = [];
                                if (!empty($event['ticket_tiers_info'])) {
                                    $tiers = explode('||', $event['ticket_tiers_info']);
                                    foreach ($tiers as $tier) {
                                        $parts = explode('|', $tier);
                                        if (count($parts) >= 2) {
                                            $ticket_tiers[] = ['name' => $parts[0], 'price' => $parts[1]];
                                        }
                                    }
                                }
                            ?>
                                <div class="col-md-4">
                                    <div class="featured-card">
                                        <div class="featured-image" style="background-image: url('<?php echo $event['image_url'] ?: 'https://via.placeholder.com/400x250/4b5320/ffffff?text=Event+Image'; ?>')">
                                            <span class="featured-badge"><i class="bi bi-fire"></i> Featured</span>
                                        </div>
                                        <div class="p-3">
                                            <h5><?php echo htmlspecialchars($event['title']); ?></h5>
                                            <p class="text-muted small">
                                                <i class="bi bi-calendar3 me-1"></i> <?php echo date('M d, Y', strtotime($event['event_date'])); ?>
                                                at <?php echo date('h:i A', strtotime($event['event_time'])); ?>
                                            </p>

                                            <?php if (!empty($ticket_tiers)): ?>
                                                <div class="ticket-tiers">
                                                    <small class="text-muted">Available Tickets:</small>
                                                    <?php foreach ($ticket_tiers as $tier): ?>
                                                        <div class="tier-item">
                                                            <span class="tier-name"><?php echo htmlspecialchars($tier['name']); ?></span>
                                                            <span class="tier-price">Rwf <?php echo number_format($tier['price'], 2); ?></span>
                                                        </div>
                                                    <?php endforeach; ?>
                                                </div>
                                            <?php else: ?>
                                                <div class="price-range mt-2">
                                                    <?php if ($display_price > 0): ?>
                                                        Starting from Rwf <?php echo number_format($display_price, 2); ?>
                                                    <?php else: ?>
                                                        Free Event
                                                    <?php endif; ?>
                                                </div>
                                            <?php endif; ?>

                                            <div class="d-flex justify-content-between align-items-center mt-3">
                                                <span class="category-badge"><?php echo htmlspecialchars($event['category_name'] ?? 'General'); ?></span>
                                                <a href="view_event.php?id=<?php echo $event['id']; ?>" class="btn-view">View Details</a>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <div class="row">
                        <!-- Sidebar Filters -->
                        <div class="col-md-3">
                            <div class="filter-sidebar">
                                <h5><i class="bi bi-funnel-fill me-2"></i>Filters</h5>

                                <!-- Category Dropdown -->
                                <div class="filter-section">
                                    <h6>Category</h6>
                                    <select class="category-select" id="categorySelect" onchange="window.location.href=this.value">
                                        <option value="index.php" <?php echo $category == 0 ? 'selected' : ''; ?>>All Categories</option>
                                        <?php foreach ($categories as $cat): ?>
                                            <option value="?category=<?php echo $cat['id']; ?><?php echo $price_range != 'all' ? '&price=' . $price_range : ''; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?><?php echo $sort != 'date' ? '&sort=' . $sort : ''; ?>"
                                                <?php echo $category == $cat['id'] ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($cat['name']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="filter-section">
                                    <h6>Price Range</h6>
                                    <a href="?price=all<?php echo $category > 0 ? '&category=' . $category : ''; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?><?php echo $sort != 'date' ? '&sort=' . $sort : ''; ?>"
                                        class="filter-option <?php echo $price_range == 'all' ? 'active' : ''; ?>">All Prices</a>
                                    <a href="?price=free<?php echo $category > 0 ? '&category=' . $category : ''; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?><?php echo $sort != 'date' ? '&sort=' . $sort : ''; ?>"
                                        class="filter-option <?php echo $price_range == 'free' ? 'active' : ''; ?>">Free Events</a>
                                    <a href="?price=under25<?php echo $category > 0 ? '&category=' . $category : ''; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?><?php echo $sort != 'date' ? '&sort=' . $sort : ''; ?>"
                                        class="filter-option <?php echo $price_range == 'under25' ? 'active' : ''; ?>">Under Rwf 25,000</a>
                                    <a href="?price=25to50<?php echo $category > 0 ? '&category=' . $category : ''; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?><?php echo $sort != 'date' ? '&sort=' . $sort : ''; ?>"
                                        class="filter-option <?php echo $price_range == '25to50' ? 'active' : ''; ?>">Rwf 25 - Rwf 50,000/a>
                                        <a href="?price=50to100<?php echo $category > 0 ? '&category=' . $category : ''; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?><?php echo $sort != 'date' ? '&sort=' . $sort : ''; ?>"
                                            class="filter-option <?php echo $price_range == '50to100' ? 'active' : ''; ?>">Rwf 50 - Rwf 100,000</a>
                                        <a href="?price=over100<?php echo $category > 0 ? '&category=' . $category : ''; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?><?php echo $sort != 'date' ? '&sort=' . $sort : ''; ?>"
                                            class="filter-option <?php echo $price_range == 'over100' ? 'active' : ''; ?>">Over Rwf 100,000</a>
                                </div>

                                <div class="filter-section">
                                    <h6>Sort By</h6>
                                    <a href="?sort=date<?php echo $category > 0 ? '&category=' . $category : ''; ?><?php echo $price_range != 'all' ? '&price=' . $price_range : ''; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?>"
                                        class="filter-option <?php echo $sort == 'date' ? 'active' : ''; ?>">Date (Upcoming)</a>
                                    <a href="?sort=price_low<?php echo $category > 0 ? '&category=' . $category : ''; ?><?php echo $price_range != 'all' ? '&price=' . $price_range : ''; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?>"
                                        class="filter-option <?php echo $sort == 'price_low' ? 'active' : ''; ?>">Price (Low to High)</a>
                                    <a href="?sort=price_high<?php echo $category > 0 ? '&category=' . $category : ''; ?><?php echo $price_range != 'all' ? '&price=' . $price_range : ''; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?>"
                                        class="filter-option <?php echo $sort == 'price_high' ? 'active' : ''; ?>">Price (High to Low)</a>
                                    <a href="?sort=popular<?php echo $category > 0 ? '&category=' . $category : ''; ?><?php echo $price_range != 'all' ? '&price=' . $price_range : ''; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?>"
                                        class="filter-option <?php echo $sort == 'popular' ? 'active' : ''; ?>">Most Popular</a>
                                </div>

                                <hr>
                                <a href="index.php" class="btn-clear">Clear All Filters</a>
                            </div>
                        </div>

                        <!-- Events Grid -->
                        <div class="col-md-9">
                            <div class="d-flex justify-content-between align-items-center mb-4">
                                <h4 style="color: #4b5320;"><?php echo count($events); ?> Events Found</h4>
                                <?php if (!empty($search)): ?>
                                    <p class="text-muted mb-0">Search results for: "<strong><?php echo htmlspecialchars($search); ?></strong>"</p>
                                <?php endif; ?>
                            </div>

                            <?php if (empty($events)): ?>
                                <div class="text-center py-5 bg-white rounded-3" style="border: 1px solid #e8e8e8;">
                                    <i class="bi bi-calendar-x" style="font-size: 4rem; color: #ccc;"></i>
                                    <h5 class="mt-3 text-muted">No events found</h5>
                                    <p class="text-muted">Try adjusting your filters or search terms</p>
                                    <a href="index.php" class="btn-clear" style="display: inline-block; width: auto; padding: 10px 25px;">Clear Filters</a>
                                </div>
                            <?php else: ?>
                                <div class="row">
                                    <?php foreach ($events as $event):
                                        $min_price = $event['min_tier_price'] !== null ? $event['min_tier_price'] : 0;
                                        $max_price = $event['max_tier_price'] !== null ? $event['max_tier_price'] : 0;
                                        $tier_count = $event['tier_count'] ?? 0;
                                        $total_capacity = $event['total_capacity'] ?: 0;
                                        $available_spots = $total_capacity - ($event['total_bookings'] ?? 0);

                                        // Parse ticket tiers
                                        $ticket_tiers = [];
                                        if (!empty($event['ticket_tiers_info'])) {
                                            $tiers = explode('||', $event['ticket_tiers_info']);
                                            foreach ($tiers as $tier) {
                                                $parts = explode('|', $tier);
                                                if (count($parts) >= 3) {
                                                    $available = $parts[2] ?? 0;
                                                    $ticket_tiers[] = [
                                                        'name' => $parts[0],
                                                        'price' => $parts[1],
                                                        'available' => $available,
                                                        'status' => $parts[3] ?? 'active'
                                                    ];
                                                }
                                            }
                                        }
                                    ?>
                                        <div class="col-md-6 col-lg-4">
                                            <div class="event-card">
                                                <div class="event-image" style="background-image: url('<?php echo $event['image_url'] ?: 'https://via.placeholder.com/400x200/4b5320/ffffff?text=Event+Image'; ?>')">
                                                    <div class="event-price-badge">
                                                        <?php if ($tier_count > 0): ?>
                                                            <?php if ($min_price == $max_price): ?>
                                                                Rwf <?php echo number_format($min_price, 2); ?>
                                                            <?php else: ?>
                                                                Rwf <?php echo number_format($min_price, 2); ?> - <?php echo number_format($max_price, 2); ?>
                                                            <?php endif; ?>
                                                        <?php else: ?>
                                                            Free
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                                <div class="event-body">
                                                    <h6 class="event-title">
                                                        <a href="view_event.php?id=<?php echo $event['id']; ?>"><?php echo htmlspecialchars($event['title']); ?></a>
                                                    </h6>
                                                    <div class="event-meta">
                                                        <i class="bi bi-calendar3 me-1"></i> <?php echo date('M d, Y', strtotime($event['event_date'])); ?>
                                                        at <?php echo date('h:i A', strtotime($event['event_time'])); ?>
                                                    </div>
                                                    <div class="event-meta">
                                                        <i class="bi bi-geo-alt-fill me-1"></i> <?php echo htmlspecialchars($event['venue_name'] ?? $event['location']); ?>
                                                    </div>

                                                    <!-- Display Ticket Tiers -->
                                                    <?php if (!empty($ticket_tiers)): ?>
                                                        <div class="ticket-tiers">
                                                            <small class="text-muted">Ticket Options:</small>
                                                            <?php
                                                            $display_limit = 3;
                                                            $tiers_to_show = array_slice($ticket_tiers, 0, $display_limit);
                                                            foreach ($tiers_to_show as $tier):
                                                                $available_qty = intval($tier['available']);
                                                            ?>
                                                                <div class="tier-item">
                                                                    <div>
                                                                        <span class="tier-name"><?php echo htmlspecialchars($tier['name']); ?></span>
                                                                        <?php if ($available_qty > 0): ?>
                                                                            <span class="tier-available">(<?php echo $available_qty; ?> left)</span>
                                                                        <?php endif; ?>
                                                                    </div>
                                                                    <span class="tier-price">Rwf <?php echo number_format($tier['price'], 2); ?></span>
                                                                </div>
                                                            <?php endforeach; ?>

                                                            <?php if (count($ticket_tiers) > $display_limit): ?>
                                                                <div class="tier-item text-muted">
                                                                    <small>+ <?php echo count($ticket_tiers) - $display_limit; ?> more options</small>
                                                                </div>
                                                            <?php endif; ?>
                                                        </div>
                                                    <?php endif; ?>

                                                    <div class="d-flex justify-content-between align-items-center mt-3">
                                                        <span class="category-badge"><?php echo htmlspecialchars($event['category_name'] ?? 'General'); ?></span>
                                                        <small class="text-muted">
                                                            <i class="bi bi-people-fill me-1"></i> <?php echo max(0, $available_spots); ?> left
                                                        </small>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                </div>
            </div>

            <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>