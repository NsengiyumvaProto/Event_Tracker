<?php
require_once 'config.php';
requireLogin();
requireAdmin();

// Handle delete
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $stmt = $pdo->prepare("DELETE FROM events WHERE id = ?");
    if ($stmt->execute([$_GET['delete']])) {
        $success = "Event deleted successfully!";
    } else {
        $error = "Failed to delete event.";
    }
}

// Get all events with details from ticket tiers
$stmt = $pdo->query("
    SELECT e.*, 
           u.name as organizer_name,
           c.name as category_name,
           v.name as venue_name,
           COUNT(DISTINCT b.id) as total_bookings,
           (SELECT MIN(price) FROM ticket_tiers WHERE event_id = e.id AND status = 'active') as min_tier_price,
           (SELECT SUM(quantity) FROM ticket_tiers WHERE event_id = e.id AND status = 'active') as total_capacity
    FROM events e
    LEFT JOIN users u ON e.organizer_id = u.id
    LEFT JOIN event_categories c ON e.category_id = c.id
    LEFT JOIN venues v ON e.venue_id = v.id
    LEFT JOIN bookings b ON e.id = b.event_id AND b.status = 'confirmed'
    GROUP BY e.id
    ORDER BY e.created_at DESC
");
$events = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Events - Admin Panel</title>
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

        .page-header p {
            color: #666;
            margin: 0;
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

        .events-card {
            background: white;
            border-radius: 16px;
            padding: 25px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            border: 1px solid #e8e8e8;
        }

        .status-badge {
            padding: 5px 12px;
            border-radius: 50px;
            font-size: 0.75rem;
            font-weight: 600;
            display: inline-block;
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

        .table th {
            font-weight: 600;
            border-top: none;
            color: #4b5320;
            font-size: 0.85rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .table td {
            vertical-align: middle;
            font-size: 0.9rem;
        }

        .btn-action {
            padding: 5px 12px;
            border-radius: 50px;
            font-size: 0.75rem;
            margin: 0 2px;
            transition: all 0.3s ease;
        }

        .btn-action:hover {
            transform: translateY(-2px);
        }

        .badge-category {
            background: #FDFCF7;
            color: #4b5320;
            border: 1px solid #e8e8e8;
            padding: 4px 10px;
            border-radius: 50px;
            font-size: 0.7rem;
        }

        .price-from {
            font-size: 0.75rem;
            font-weight: normal;
            display: block;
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

            .page-header {
                flex-direction: column;
                gap: 15px;
                text-align: center;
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
                    <a href="users.php" class="nav-link">
                        <i class="bi bi-people-fill"></i>
                        <span>Users</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="events.php" class="nav-link active">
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
                    <h1><i class="bi bi-calendar-event-fill me-2"></i>Manage Events</h1>
                    <p>View and manage all events in the system</p>
                </div>
                <a href="create_event.php" class="btn-create">
                    <i class="bi bi-plus-circle-fill me-2"></i>Create New Event
                </a>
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

            <div class="events-card">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Title</th>
                                <th>Category</th>
                                <th>Venue</th>
                                <th>Date</th>
                                <th>Price</th>
                                <th>Capacity</th>
                                <th>Bookings</th>
                                <th>Status</th>
                                <th>Organizer</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($events)): ?>
                                <tr>
                                    <td colspan="11" class="text-center py-5">
                                        <i class="bi bi-calendar-x" style="font-size: 3rem; color: #ccc;"></i>
                                        <p class="mt-2 text-muted">No events found</p>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($events as $event):
                                    $display_price = $event['min_tier_price'] !== null ? $event['min_tier_price'] : 0;
                                    $total_capacity = $event['total_capacity'] ?: 0;
                                ?>
                                    <tr>
                                        <td class="fw-bold">#<?php echo $event['id']; ?></td>
                                        <td>
                                            <strong><?php echo htmlspecialchars($event['title']); ?></strong>
                                        </td>
                                        <td>
                                            <span class="badge-category">
                                                <?php echo htmlspecialchars($event['category_name'] ?? 'Uncategorized'); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <small><?php echo htmlspecialchars($event['venue_name'] ?? $event['location'] ?? 'N/A'); ?></small>
                                        </td>
                                        <td>
                                            <?php echo date('M d, Y', strtotime($event['event_date'])); ?>
                                            <br>
                                            <small class="text-muted"><?php echo date('h:i A', strtotime($event['event_time'])); ?></small>
                                        </td>
                                        <td>
                                            <?php if ($display_price > 0): ?>
                                                <strong class="text-success">From Rwf <?php echo number_format($display_price, 2); ?></strong>
                                            <?php else: ?>
                                                <span class="badge" style="background: #28a745; color: white;">Free</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php echo number_format($total_capacity); ?>
                                            <br>
                                            <small class="text-muted">total seats</small>
                                        </td>
                                        <td>
                                            <span class="badge" style="background: #D4A017; color: #4b5320;">
                                                <?php echo $event['total_bookings']; ?> booked
                                            </span>
                                        </td>
                                        <td>
                                            <span class="status-badge status-<?php echo $event['status']; ?>">
                                                <?php echo ucfirst($event['status']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <small><?php echo htmlspecialchars($event['organizer_name']); ?></small>
                                        </td>
                                        <td>
                                            <a href="view_event.php?id=<?php echo $event['id']; ?>" class="btn btn-sm btn-outline-primary btn-action" style="border-color: #4b5320; color: #4b5320;">
                                                <i class="bi bi-eye-fill"></i>
                                            </a>
                                            <a href="edit_event.php?id=<?php echo $event['id']; ?>" class="btn btn-sm btn-outline-success btn-action" style="border-color: #D4A017; color: #D4A017;">
                                                <i class="bi bi-pencil-fill"></i>
                                            </a>
                                            <a href="?delete=<?php echo $event['id']; ?>" class="btn btn-sm btn-outline-danger btn-action"
                                                onclick="return confirm('⚠️ Delete this event?\nThis will also delete all related bookings.')">
                                                <i class="bi bi-trash-fill"></i>
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>