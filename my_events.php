<?php
require_once 'config.php';
requireLogin();

$user_id = $_SESSION['user_id'];
$role = $_SESSION['user_role'];

if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $event_id = $_GET['delete'];
    $check = $pdo->prepare("SELECT id FROM events WHERE id = ? AND organizer_id = ?");
    $check->execute([$event_id, $user_id]);
    if ($check->fetch()) {
        $stmt = $pdo->prepare("DELETE FROM events WHERE id = ?");
        if ($stmt->execute([$event_id])) $success = "Event deleted successfully!";
        else $error = "Failed to delete event.";
    } else $error = "You don't have permission to delete this event.";
}

$stmt = $pdo->prepare("
    SELECT e.*, c.name as category_name, v.name as venue_name, v.address as venue_address, COUNT(b.id) as total_bookings
    FROM events e
    LEFT JOIN event_categories c ON e.category_id = c.id
    LEFT JOIN venues v ON e.venue_id = v.id
    LEFT JOIN bookings b ON e.id = b.event_id AND b.status = 'confirmed'
    WHERE e.organizer_id = ?
    GROUP BY e.id ORDER BY e.event_date ASC
");
$stmt->execute([$user_id]);
$events = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Events - Event Management System</title>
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
        }

        .page-header h1 {
            font-size: 1.8rem;
            font-weight: 700;
            color: #4b5320;
            margin-bottom: 5px;
        }

        .event-card {
            background: white;
            border-radius: 16px;
            margin-bottom: 25px;
            overflow: hidden;
            transition: all 0.3s ease;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            border: 1px solid #e8e8e8;
            height: 100%;
        }

        .event-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(75, 83, 32, 0.1);
        }

        .event-header {
            background: linear-gradient(135deg, #4b5320, #6b7a2e);
            color: white;
            padding: 20px;
        }

        .event-body {
            padding: 20px;
        }

        .event-footer {
            background: #FDFCF7;
            padding: 15px 20px;
            border-top: 1px solid #e8e8e8;
        }

        .status-badge {
            padding: 5px 12px;
            border-radius: 50px;
            font-size: 0.75rem;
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

        .category-badge {
            background: #FDFCF7;
            padding: 4px 12px;
            border-radius: 50px;
            font-size: 0.75rem;
            color: #4b5320;
            border: 1px solid #e8e8e8;
        }

        .btn-action {
            padding: 5px 12px;
            border-radius: 50px;
            font-size: 0.75rem;
            margin: 0 3px;
            transition: all 0.3s ease;
        }

        .btn-action:hover {
            transform: translateY(-2px);
        }

        .capacity-bar {
            height: 6px;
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

        .stat-number {
            font-size: 1.3rem;
            font-weight: 700;
            color: #4b5320;
        }

        .btn-create {
            background: #4b5320;
            color: white;
            border: none;
            padding: 10px 25px;
            border-radius: 50px;
            font-weight: 600;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .btn-create:hover {
            background: #3e451a;
            color: white;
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
                gap: 15px;
                text-align: center;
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
                <p>Organizer Panel</p>
            </div>
            <ul class="nav-menu">
                <li class="nav-item"><a href="dashboard.php" class="nav-link"><i class="bi bi-speedometer2"></i><span>Dashboard</span></a></li>
                <li class="nav-item"><a href="my_events.php" class="nav-link active"><i class="bi bi-calendar-check-fill"></i><span>My Events</span></a></li>
                <li class="nav-item"><a href="create_event.php" class="nav-link"><i class="bi bi-plus-circle-fill"></i><span>Create Event</span></a></li>
                <li class="nav-item"><a href="event_status.php" class="nav-link"><i class="bi bi-toggle-on"></i><span>Event Status</span></a></li>
                <li class="nav-item"><a href="profile.php" class="nav-link"><i class="bi bi-person-circle"></i><span>Profile</span></a></li>
                <li class="nav-item"><a href="logout.php" class="nav-link"><i class="bi bi-box-arrow-right"></i><span>Logout</span></a></li>
            </ul>
        </div>

        <div class="main-content">
            <div class="page-header">
                <div>
                    <h1><i class="bi bi-calendar-check-fill me-2"></i>My Events</h1>
                    <p>Manage all your created events</p>
                </div>
                <a href="create_event.php" class="btn-create"><i class="bi bi-plus-circle-fill me-2"></i>Create New Event</a>
            </div>

            <?php if (isset($success)): ?><div class="alert alert-success alert-dismissible fade show"><i class="bi bi-check-circle-fill me-2"></i><?php echo $success; ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div><?php endif; ?>
            <?php if (isset($error)): ?><div class="alert alert-danger alert-dismissible fade show"><i class="bi bi-exclamation-triangle-fill me-2"></i><?php echo $error; ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div><?php endif; ?>

            <?php if (empty($events)): ?>
                <div class="text-center py-5 bg-white rounded-3"><i class="bi bi-calendar-x" style="font-size: 4rem; color: #ccc;"></i>
                    <h4 class="mt-3 text-muted">No events created yet</h4>
                    <p>Start by creating your first event</p><a href="create_event.php" class="btn-create">Create Event</a>
                </div>
            <?php else: ?>
                <div class="row">
                    <?php foreach ($events as $event):
                        // Get ticket tiers summary
                        $stmt_tiers = $pdo->prepare("SELECT COUNT(*) as tier_count, MIN(price) as min_price, SUM(quantity) as total_capacity FROM ticket_tiers WHERE event_id = ? AND status = 'active'");
                        $stmt_tiers->execute([$event['id']]);
                        $tier_info = $stmt_tiers->fetch();

                        $tier_count = $tier_info['tier_count'] ?: 0;
                        $min_price = $tier_info['min_price'] ?: 0;
                        $total_capacity = $tier_info['total_capacity'] ?: 0;
                        $capacity_percentage = $total_capacity > 0 ? ($event['total_bookings'] / $total_capacity) * 100 : 0;
                    ?>
                        <div class="col-md-6 col-lg-4">
                            <div class="event-card">
                                <div class="event-header">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <h5 class="mb-2"><?php echo htmlspecialchars($event['title']); ?></h5>
                                        <span class="status-badge status-<?php echo $event['status']; ?>"><?php echo ucfirst($event['status']); ?></span>
                                    </div>
                                    <small><i class="bi bi-calendar3 me-1"></i><?php echo date('F d, Y', strtotime($event['event_date'])); ?> at <?php echo date('h:i A', strtotime($event['event_time'])); ?></small>
                                </div>
                                <div class="event-body">
                                    <div class="mb-2"><i class="bi bi-tag me-2 text-muted"></i><span class="category-badge"><?php echo htmlspecialchars($event['category_name'] ?? 'Uncategorized'); ?></span></div>
                                    <div class="mb-2"><i class="bi bi-geo-alt-fill me-2 text-muted"></i><?php if ($event['venue_name']): ?><strong><?php echo htmlspecialchars($event['venue_name']); ?></strong><br><small class="text-muted"><?php echo htmlspecialchars($event['venue_address']); ?></small><?php else: ?><?php echo htmlspecialchars($event['location']); ?><?php endif; ?></div>
                                    <div class="row mt-3">
                                        <div class="col-6 text-center">
                                            <div class="stat-number"><?php echo $tier_count; ?></div>
                                            <small class="text-muted">Ticket Types</small>
                                        </div>
                                        <div class="col-6 text-center">
                                            <div class="stat-number">
                                                <?php if ($min_price > 0): ?>
                                                    Rwf <?php echo number_format($min_price, 2); ?>
                                                <?php else: ?>
                                                    Free
                                                <?php endif; ?>
                                            </div>
                                            <small class="text-muted">From Price</small>
                                        </div>
                                    </div>
                                    <div class="mt-3">
                                        <div class="d-flex justify-content-between small text-muted">
                                            <span>Capacity: <?php echo $event['total_bookings']; ?>/<?php echo $total_capacity; ?></span>
                                            <span><?php echo round($capacity_percentage); ?>% filled</span>
                                        </div>
                                        <div class="capacity-bar">
                                            <div class="capacity-fill" style="width: <?php echo $capacity_percentage; ?>%"></div>
                                        </div>
                                    </div>
                                    <div class="mt-3"><small class="text-muted"><i class="bi bi-clock-history me-1"></i>Created: <?php echo date('M d, Y', strtotime($event['created_at'])); ?></small></div>
                                </div>
                                <div class="event-footer">
                                    <div class="d-flex justify-content-between">
                                        <div>
                                            <a href="view_event.php?id=<?php echo $event['id']; ?>" class="btn btn-sm btn-outline-primary btn-action"><i class="bi bi-eye-fill"></i> View</a>
                                            <a href="edit_event.php?id=<?php echo $event['id']; ?>" class="btn btn-sm btn-outline-success btn-action"><i class="bi bi-pencil-fill"></i> Edit</a>
                                        </div>
                                        <div>
                                            <a href="attendees.php?event_id=<?php echo $event['id']; ?>" class="btn btn-sm btn-outline-info btn-action"><i class="bi bi-people-fill"></i> Attendees</a>
                                            <a href="?delete=<?php echo $event['id']; ?>" class="btn btn-sm btn-outline-danger btn-action" onclick="return confirm('Delete this event? This will also delete all related bookings.')"><i class="bi bi-trash-fill"></i> Delete</a>
                                        </div>
                                    </div>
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