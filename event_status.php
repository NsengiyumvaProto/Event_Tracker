<?php
require_once 'config.php';
requireLogin();

$user_id = $_SESSION['user_id'];
$role = $_SESSION['user_role'];

// Allow both admin and organizer
if ($role !== 'admin' && $role !== 'organizer') {
    header('Location: dashboard.php');
    exit();
}

// Handle status updates
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_status'])) {
    $event_id = $_POST['event_id'];
    $new_status = $_POST['status'];

    // Check if organizer has permission to update this event
    if ($role === 'organizer') {
        $check = $pdo->prepare("SELECT id FROM events WHERE id = ? AND organizer_id = ?");
        $check->execute([$event_id, $user_id]);
        if (!$check->fetch()) {
            $error = "You don't have permission to update this event.";
        } else {
            $stmt = $pdo->prepare("UPDATE events SET status = ? WHERE id = ?");
            if ($stmt->execute([$new_status, $event_id])) {
                $success = "Event status updated successfully!";
            } else {
                $error = "Failed to update event status.";
            }
        }
    } else {
        // Admin can update any event
        $stmt = $pdo->prepare("UPDATE events SET status = ? WHERE id = ?");
        if ($stmt->execute([$new_status, $event_id])) {
            $success = "Event status updated successfully!";
        } else {
            $error = "Failed to update event status.";
        }
    }
}

// Handle bulk status update
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['bulk_update'])) {
    $event_ids = isset($_POST['event_ids']) ? explode(',', $_POST['event_ids'][0]) : [];
    $bulk_status = $_POST['bulk_status'];

    if (!empty($event_ids)) {
        if ($role === 'organizer') {
            // Check all selected events belong to this organizer
            $placeholders = str_repeat('?,', count($event_ids) - 1) . '?';
            $check = $pdo->prepare("SELECT COUNT(*) FROM events WHERE id IN ($placeholders) AND organizer_id = ?");
            $params = array_merge($event_ids, [$user_id]);
            $check->execute($params);
            $count = $check->fetchColumn();

            if ($count != count($event_ids)) {
                $error = "You can only update your own events.";
            } else {
                $placeholders = str_repeat('?,', count($event_ids) - 1) . '?';
                $stmt = $pdo->prepare("UPDATE events SET status = ? WHERE id IN ($placeholders)");
                $params = array_merge([$bulk_status], $event_ids);

                if ($stmt->execute($params)) {
                    $success = count($event_ids) . " events updated successfully!";
                } else {
                    $error = "Failed to update events.";
                }
            }
        } else {
            // Admin can update any events
            $placeholders = str_repeat('?,', count($event_ids) - 1) . '?';
            $stmt = $pdo->prepare("UPDATE events SET status = ? WHERE id IN ($placeholders)");
            $params = array_merge([$bulk_status], $event_ids);

            if ($stmt->execute($params)) {
                $success = count($event_ids) . " events updated successfully!";
            } else {
                $error = "Failed to update events.";
            }
        }
    } else {
        $error = "No events selected.";
    }
}

// Get filter parameters
$status_filter = $_GET['status'] ?? 'all';
$date_filter = $_GET['date_filter'] ?? 'all';
$search = $_GET['search'] ?? '';

// Build query based on role
$query = "SELECT e.*, u.name as organizer_name, 
          (SELECT COUNT(*) FROM bookings WHERE event_id = e.id AND status = 'confirmed') as bookings_count
          FROM events e 
          LEFT JOIN users u ON e.organizer_id = u.id 
          WHERE 1=1";
$params = [];

// Restrict to organizer's events if not admin
if ($role === 'organizer') {
    $query .= " AND e.organizer_id = ?";
    $params[] = $user_id;
}

if ($status_filter !== 'all') {
    $query .= " AND e.status = ?";
    $params[] = $status_filter;
}

if ($date_filter !== 'all') {
    switch ($date_filter) {
        case 'upcoming':
            $query .= " AND e.event_date >= CURDATE()";
            break;
        case 'past':
            $query .= " AND e.event_date < CURDATE()";
            break;
        case 'today':
            $query .= " AND e.event_date = CURDATE()";
            break;
        case 'this_week':
            $query .= " AND e.event_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY)";
            break;
    }
}

if (!empty($search)) {
    $query .= " AND (e.title LIKE ? OR e.location LIKE ?)";
    $search_term = "%$search%";
    $params[] = $search_term;
    $params[] = $search_term;
}

$query .= " ORDER BY e.event_date ASC";
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$events = $stmt->fetchAll();

// Get statistics
$total_events = count($events);
$open_events = count(array_filter($events, function ($e) {
    return $e['status'] === 'open';
}));
$closed_events = count(array_filter($events, function ($e) {
    return $e['status'] === 'closed';
}));
$cancelled_events = count(array_filter($events, function ($e) {
    return $e['status'] === 'cancelled';
}));
$upcoming_events = count(array_filter($events, function ($e) {
    return strtotime($e['event_date']) >= time();
}));
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Event Status Management - Event-Tracker</title>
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

        .role-badge {
            display: inline-block;
            padding: 5px 15px;
            border-radius: 50px;
            font-size: 0.85rem;
            font-weight: 600;
            margin-left: 10px;
        }

        .role-admin {
            background: #D4A017;
            color: #4b5320;
        }

        .role-organizer {
            background: #4b5320;
            color: white;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            border-radius: 16px;
            padding: 20px;
            transition: all 0.3s ease;
            border: 1px solid #e8e8e8;
            cursor: pointer;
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

        .stat-card.open {
            border-top: 3px solid #28a745;
        }

        .stat-card.closed {
            border-top: 3px solid #D4A017;
        }

        .stat-card.cancelled {
            border-top: 3px solid #dc3545;
        }

        .stat-card.total {
            border-top: 3px solid #4b5320;
        }

        .stat-card.upcoming {
            border-top: 3px solid #17a2b8;
        }

        .events-card {
            background: white;
            border-radius: 16px;
            padding: 25px;
            border: 1px solid #e8e8e8;
        }

        .filter-section {
            background: white;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 25px;
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
            align-items: center;
            border: 1px solid #e8e8e8;
        }

        .filter-select,
        .search-input {
            border-radius: 50px;
            padding: 10px 18px;
            border: 1px solid #e8e8e8;
            transition: all 0.3s ease;
        }

        .filter-select:focus,
        .search-input:focus {
            border-color: #D4A017;
            outline: none;
            box-shadow: 0 0 0 3px rgba(212, 160, 23, 0.1);
        }

        .table th {
            font-weight: 600;
            color: #4b5320;
            border-top: none;
            border-bottom: 2px solid #e8e8e8;
            text-transform: uppercase;
            font-size: 0.8rem;
            letter-spacing: 0.5px;
        }

        .table td {
            vertical-align: middle;
            padding: 15px 10px;
        }

        .status-badge {
            padding: 5px 12px;
            border-radius: 50px;
            font-size: 0.75rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 5px;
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

        .status-upcoming {
            background: #17a2b8;
            color: white;
        }

        .action-buttons {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }

        .btn-status {
            padding: 5px 12px;
            border-radius: 50px;
            font-size: 0.7rem;
            transition: all 0.3s ease;
            border: none;
            font-weight: 500;
        }

        .btn-status:hover {
            transform: translateY(-2px);
        }

        .btn-open {
            background: #28a745;
            color: white;
        }

        .btn-closed {
            background: #D4A017;
            color: #4b5320;
        }

        .btn-cancelled {
            background: #dc3545;
            color: white;
        }

        .bulk-actions {
            background: #FDFCF7;
            border-radius: 12px;
            padding: 15px;
            margin-bottom: 20px;
            display: flex;
            gap: 15px;
            align-items: center;
            border: 1px solid #e8e8e8;
        }

        .bulk-actions.hidden {
            display: none;
        }

        .checkbox-select {
            width: 18px;
            height: 18px;
            cursor: pointer;
        }

        .btn-bulk {
            background: #4b5320;
            color: white;
            border: none;
            padding: 8px 20px;
            border-radius: 50px;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .btn-bulk:hover {
            background: #3e451a;
            transform: translateY(-2px);
        }

        .capacity-bar {
            width: 100%;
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
            transition: width 0.3s ease;
        }

        .permission-note {
            background: rgba(212, 160, 23, 0.1);
            border-left: 3px solid #D4A017;
            padding: 12px 18px;
            border-radius: 10px;
            margin-bottom: 20px;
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

            .stats-grid {
                grid-template-columns: 1fr;
            }

            .action-buttons {
                flex-direction: column;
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
                <h3>Event-Tracker</h3>
                <p><?php echo $role === 'organizer' ? 'Organizer Panel' : 'Admin Panel'; ?></p>
            </div>
            <ul class="nav-menu">
                <li class="nav-item">
                    <a href="dashboard.php" class="nav-link">
                        <i class="bi bi-speedometer2"></i>
                        <span>Dashboard</span>
                    </a>
                </li>
                <?php if ($role === 'admin'): ?>
                    <li class="nav-item">
                        <a href="users.php" class="nav-link">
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
                <?php else: ?>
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
                        <a href="event_status.php" class="nav-link active">
                            <i class="bi bi-toggle-on"></i>
                            <span>Event Status</span>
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

        <div class="main-content">
            <div class="page-header">
                <div>
                    <h1><i class="bi bi-toggle-on me-2"></i>Event Status Management</h1>
                    <p>
                        <?php if ($role === 'organizer'): ?>
                            Manage the status of your events. You can only update events you've created.
                        <?php else: ?>
                            Manage and update event statuses across the platform.
                        <?php endif; ?>
                    </p>
                </div>
                <div>
                    <?php if ($role === 'organizer'): ?>
                        <span class="role-badge role-organizer">
                            <i class="bi bi-calendar-event-fill me-1"></i> Organizer Access
                        </span>
                    <?php else: ?>
                        <span class="role-badge role-admin">
                            <i class="bi bi-shield-fill me-1"></i> Admin Access
                        </span>
                    <?php endif; ?>
                </div>
            </div>

            <?php if ($role === 'organizer'): ?>
                <div class="permission-note">
                    <i class="bi bi-info-circle-fill me-2" style="color: #D4A017;"></i>
                    <strong>Organizer Permissions:</strong> You can only view and manage events that you have created.
                    Bulk updates are limited to your own events only.
                </div>
            <?php endif; ?>

            <!-- Statistics Cards -->
            <div class="stats-grid">
                <div class="stat-card total" onclick="window.location.href='?status=all'">
                    <i class="bi bi-calendar-event" style="font-size: 1.8rem; color: #4b5320;"></i>
                    <h3><?php echo $total_events; ?></h3>
                    <div class="text-muted"><?php echo $role === 'organizer' ? 'Your Events' : 'Total Events'; ?></div>
                </div>
                <div class="stat-card open" onclick="window.location.href='?status=open'">
                    <i class="bi bi-check-circle-fill" style="font-size: 1.8rem; color: #28a745;"></i>
                    <h3><?php echo $open_events; ?></h3>
                    <div class="text-muted">Open Events</div>
                </div>
                <div class="stat-card closed" onclick="window.location.href='?status=closed'">
                    <i class="bi bi-x-circle-fill" style="font-size: 1.8rem; color: #D4A017;"></i>
                    <h3><?php echo $closed_events; ?></h3>
                    <div class="text-muted">Closed Events</div>
                </div>
                <div class="stat-card cancelled" onclick="window.location.href='?status=cancelled'">
                    <i class="bi bi-exclamation-triangle-fill" style="font-size: 1.8rem; color: #dc3545;"></i>
                    <h3><?php echo $cancelled_events; ?></h3>
                    <div class="text-muted">Cancelled Events</div>
                </div>
                <div class="stat-card upcoming" onclick="window.location.href='?date_filter=upcoming'">
                    <i class="bi bi-calendar-check" style="font-size: 1.8rem; color: #17a2b8;"></i>
                    <h3><?php echo $upcoming_events; ?></h3>
                    <div class="text-muted">Upcoming Events</div>
                </div>
            </div>

            <!-- Alert Messages -->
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

            <!-- Filter Section -->
            <div class="filter-section">
                <form method="GET" class="d-flex gap-3 flex-wrap w-100">
                    <select name="status" class="filter-select" onchange="this.form.submit()">
                        <option value="all" <?php echo $status_filter == 'all' ? 'selected' : ''; ?>>All Statuses</option>
                        <option value="open" <?php echo $status_filter == 'open' ? 'selected' : ''; ?>>Open</option>
                        <option value="closed" <?php echo $status_filter == 'closed' ? 'selected' : ''; ?>>Closed</option>
                        <option value="cancelled" <?php echo $status_filter == 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                    </select>

                    <select name="date_filter" class="filter-select" onchange="this.form.submit()">
                        <option value="all" <?php echo $date_filter == 'all' ? 'selected' : ''; ?>>All Dates</option>
                        <option value="upcoming" <?php echo $date_filter == 'upcoming' ? 'selected' : ''; ?>>Upcoming</option>
                        <option value="today" <?php echo $date_filter == 'today' ? 'selected' : ''; ?>>Today</option>
                        <option value="this_week" <?php echo $date_filter == 'this_week' ? 'selected' : ''; ?>>This Week</option>
                        <option value="past" <?php echo $date_filter == 'past' ? 'selected' : ''; ?>>Past Events</option>
                    </select>

                    <div class="flex-grow-1">
                        <input type="text" name="search" class="search-input w-100" placeholder="🔍 Search events by title or location..."
                            value="<?php echo htmlspecialchars($search); ?>">
                    </div>

                    <button type="submit" class="btn-bulk">Apply Filters</button>

                    <?php if (!empty($search) || $status_filter != 'all' || $date_filter != 'all'): ?>
                        <a href="event_status.php" class="btn btn-secondary" style="border-radius: 50px;">Clear Filters</a>
                    <?php endif; ?>
                </form>
            </div>

            <!-- Bulk Actions Bar -->
            <div id="bulkActions" class="bulk-actions hidden">
                <div class="d-flex align-items-center gap-3 flex-wrap">
                    <span id="selectedCount" class="fw-bold">0 events selected</span>
                    <select id="bulkStatus" class="filter-select">
                        <option value="">Change Status to...</option>
                        <option value="open">Open</option>
                        <option value="closed">Closed</option>
                        <option value="cancelled">Cancelled</option>
                    </select>
                    <button onclick="applyBulkUpdate()" class="btn-bulk">Apply to Selected</button>
                    <button onclick="clearSelection()" class="btn btn-secondary btn-sm" style="border-radius: 50px;">Clear Selection</button>
                </div>
            </div>

            <!-- Events Table -->
            <div class="events-card">
                <div class="table-responsive">
                    <form id="bulkForm" method="POST">
                        <input type="hidden" name="bulk_update" value="1">
                        <input type="hidden" name="bulk_status" id="bulkStatusValue">
                        <div id="selectedEvents"></div>

                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th width="40">
                                        <input type="checkbox" id="selectAll" class="checkbox-select" onclick="toggleSelectAll()">
                                    </th>
                                    <th>Event Title</th>
                                    <?php if ($role === 'admin'): ?>
                                        <th>Organizer</th>
                                    <?php endif; ?>
                                    <th>Date & Time</th>
                                    <th>Location</th>
                                    <th>Capacity</th>
                                    <th>Current Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($events)): ?>
                                    <tr>
                                        <td colspan="<?php echo $role === 'admin' ? '8' : '7'; ?>" class="text-center py-5">
                                            <i class="bi bi-calendar-x" style="font-size: 3rem; color: #ccc;"></i>
                                            <h5 class="mt-3 text-muted">No events found</h5>
                                            <p>Try adjusting your filters</p>
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($events as $event):
                                        $capacity_percentage = $event['capacity'] > 0 ? ($event['bookings_count'] ?? 0) / $event['capacity'] * 100 : 0;
                                        $can_update = ($role === 'admin') || ($role === 'organizer' && $event['organizer_id'] == $user_id);
                                    ?>
                                        <tr>
                                            <td>
                                                <input type="checkbox" class="event-checkbox checkbox-select" value="<?php echo $event['id']; ?>" onclick="updateSelection()" <?php echo !$can_update ? 'disabled' : ''; ?>>
                                            </td>
                                            <td>
                                                <strong><?php echo htmlspecialchars($event['title']); ?></strong>
                                                <br>
                                                <small class="text-muted">ID: #<?php echo $event['id']; ?></small>
                                            </td>
                                            <?php if ($role === 'admin'): ?>
                                                <td>
                                                    <i class="bi bi-person-circle me-1"></i>
                                                    <?php echo htmlspecialchars($event['organizer_name'] ?? 'Unknown'); ?>
                                                </td>
                                            <?php endif; ?>
                                            <td>
                                                <div><i class="bi bi-calendar3 me-1"></i> <?php echo date('M d, Y', strtotime($event['event_date'])); ?></div>
                                                <small class="text-muted"><i class="bi bi-clock me-1"></i> <?php echo date('h:i A', strtotime($event['event_time'])); ?></small>
                                            </td>
                                            <td>
                                                <i class="bi bi-geo-alt-fill me-1"></i>
                                                <?php echo htmlspecialchars($event['location']); ?>
                                            </td>
                                            <td>
                                                <?php echo $event['capacity']; ?> seats
                                                <div class="capacity-bar">
                                                    <div class="capacity-fill" style="width: <?php echo $capacity_percentage; ?>%"></div>
                                                </div>
                                                <small class="text-muted"><?php echo $event['bookings_count'] ?? 0; ?> booked (<?php echo round($capacity_percentage); ?>%)</small>
                                            </td>
                                            <td>
                                                <?php if ($event['status'] == 'open'): ?>
                                                    <span class="status-badge status-open"><i class="bi bi-check-circle-fill"></i> Open</span>
                                                <?php elseif ($event['status'] == 'closed'): ?>
                                                    <span class="status-badge status-closed"><i class="bi bi-x-circle-fill"></i> Closed</span>
                                                <?php else: ?>
                                                    <span class="status-badge status-cancelled"><i class="bi bi-exclamation-triangle-fill"></i> Cancelled</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <div class="action-buttons">
                                                    <?php if ($can_update): ?>
                                                        <form method="POST" style="display: inline-block;">
                                                            <input type="hidden" name="event_id" value="<?php echo $event['id']; ?>">
                                                            <?php if ($event['status'] != 'open'): ?>
                                                                <button type="submit" name="update_status" value="1" class="btn-status btn-open">
                                                                    <i class="bi bi-check-circle-fill"></i> Open
                                                                </button>
                                                                <input type="hidden" name="status" value="open">
                                                            <?php endif; ?>

                                                            <?php if ($event['status'] != 'closed' && $event['status'] != 'cancelled'): ?>
                                                                <button type="submit" name="update_status" value="1" class="btn-status btn-closed">
                                                                    <i class="bi bi-x-circle-fill"></i> Closed
                                                                </button>
                                                                <input type="hidden" name="status" value="closed">
                                                            <?php endif; ?>

                                                            <?php if ($event['status'] != 'cancelled'): ?>
                                                                <button type="submit" name="update_status" value="1" class="btn-status btn-cancelled"
                                                                    onclick="return confirm('⚠️ Are you sure you want to cancel this event?\nThis will notify all attendees and may affect bookings.')">
                                                                    <i class="bi bi-exclamation-triangle-fill"></i> Cancel
                                                                </button>
                                                                <input type="hidden" name="status" value="cancelled">
                                                            <?php endif; ?>
                                                        </form>
                                                    <?php endif; ?>

                                                    <a href="view_event.php?id=<?php echo $event['id']; ?>" class="btn btn-sm btn-outline-primary" style="border-radius: 50px;">
                                                        <i class="bi bi-eye-fill"></i> View
                                                    </a>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Confirmation Modal -->
    <div class="modal fade" id="confirmModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header" style="background: #4b5320; color: white;">
                    <h5 class="modal-title">Confirm Status Change</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p id="confirmMessage">Are you sure you want to change the status of the selected events?</p>
                    <div class="alert alert-warning">
                        <i class="bi bi-exclamation-triangle-fill me-2"></i>
                        Changing event status may affect bookings and notifications.
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary" id="confirmButton" style="background: #4b5320; border: none;">Confirm</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        let selectedEvents = [];

        function updateSelection() {
            selectedEvents = [];
            document.querySelectorAll('.event-checkbox:checked').forEach(checkbox => {
                selectedEvents.push(checkbox.value);
            });

            const bulkActions = document.getElementById('bulkActions');
            const selectedCount = document.getElementById('selectedCount');

            if (selectedEvents.length > 0) {
                bulkActions.classList.remove('hidden');
                selectedCount.textContent = selectedEvents.length + ' event(s) selected';
            } else {
                bulkActions.classList.add('hidden');
            }

            const allCheckboxes = document.querySelectorAll('.event-checkbox');
            const selectAll = document.getElementById('selectAll');
            if (selectAll) {
                if (allCheckboxes.length === selectedEvents.length) {
                    selectAll.checked = true;
                } else {
                    selectAll.checked = false;
                }
            }
        }

        function toggleSelectAll() {
            const selectAll = document.getElementById('selectAll');
            const allCheckboxes = document.querySelectorAll('.event-checkbox');

            allCheckboxes.forEach(checkbox => {
                if (!checkbox.disabled) {
                    checkbox.checked = selectAll.checked;
                }
            });

            updateSelection();
        }

        function clearSelection() {
            document.querySelectorAll('.event-checkbox').forEach(checkbox => {
                checkbox.checked = false;
            });
            if (document.getElementById('selectAll')) {
                document.getElementById('selectAll').checked = false;
            }
            updateSelection();
        }

        function applyBulkUpdate() {
            const status = document.getElementById('bulkStatus').value;
            if (!status) {
                alert('Please select a status to apply');
                return;
            }

            if (selectedEvents.length === 0) {
                alert('No events selected');
                return;
            }

            const confirmMessage = document.getElementById('confirmMessage');
            confirmMessage.textContent = `Are you sure you want to change ${selectedEvents.length} event(s) status to ${status.toUpperCase()}?`;

            const modal = new bootstrap.Modal(document.getElementById('confirmModal'));
            modal.show();

            document.getElementById('confirmButton').onclick = function() {
                const form = document.getElementById('bulkForm');
                const selectedEventsInput = document.createElement('input');
                selectedEventsInput.type = 'hidden';
                selectedEventsInput.name = 'event_ids[]';
                selectedEventsInput.value = selectedEvents.join(',');
                form.appendChild(selectedEventsInput);

                document.getElementById('bulkStatusValue').value = status;
                form.submit();
            };
        }

        document.querySelector('.search-input')?.addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                this.form.submit();
            }
        });
    </script>
</body>

</html>