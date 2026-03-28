<?php
require_once 'config.php';
requireLogin();
requireAdmin();

// Updated query to get booking details with ticket tiers
$stmt = $pdo->prepare("
    SELECT 
        b.id,
        b.event_id,
        b.user_id,
        b.quantity as total_quantity,
        b.total_amount,
        b.status,
        b.created_at,
        b.updated_at,
        e.title as event_title,
        e.price as event_base_price,
        u.name as user_name,
        u.email as user_email,
        GROUP_CONCAT(
            CONCAT(
                tt.name, 
                ' (x', bi.quantity, ' @ Rwf ', bi.price_per_ticket, ')'
            ) 
            ORDER BY tt.display_order
            SEPARATOR '||'
        ) as ticket_tiers_info,
        GROUP_CONCAT(
            bi.quantity
            ORDER BY tt.display_order
            SEPARATOR '|'
        ) as tier_quantities,
        SUM(bi.price_per_ticket * bi.quantity) as calculated_total
    FROM bookings b
    JOIN events e ON b.event_id = e.id
    JOIN users u ON b.user_id = u.id
    LEFT JOIN booking_items bi ON b.id = bi.booking_id
    LEFT JOIN ticket_tiers tt ON bi.ticket_tier_id = tt.id
    GROUP BY b.id
    ORDER BY b.created_at DESC
");
$stmt->execute();
$bookings = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Bookings - Admin Panel</title>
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

        .bookings-card {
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

        .status-confirmed {
            background: #28a745;
            color: white;
        }

        .status-pending {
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

        .total-amount {
            font-weight: 700;
            color: #4b5320;
        }

        .ticket-tier-item {
            font-size: 0.85rem;
            padding: 2px 0;
            border-bottom: 1px dashed #e0e0e0;
        }

        .ticket-tier-item:last-child {
            border-bottom: none;
        }

        .ticket-price {
            color: #D4A017;
            font-weight: 600;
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

        .badge-tier {
            background: #f0f0f0;
            color: #4b5320;
            font-weight: normal;
            margin-right: 5px;
            margin-bottom: 5px;
            display: inline-block;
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
                <li class="nav-item"><a href="dashboard.php" class="nav-link"><i class="bi bi-speedometer2"></i><span>Dashboard</span></a></li>
                <li class="nav-item"><a href="users.php" class="nav-link"><i class="bi bi-people-fill"></i><span>Users</span></a></li>
                <li class="nav-item"><a href="events.php" class="nav-link"><i class="bi bi-calendar-event-fill"></i><span>Events</span></a></li>
                <li class="nav-item"><a href="bookings.php" class="nav-link active"><i class="bi bi-ticket-fill"></i><span>Bookings</span></a></li>
                <li class="nav-item"><a href="revenue.php" class="nav-link"><i class="bi bi-cash-stack"></i><span>Revenue</span></a></li>
                <li class="nav-item"><a href="logout.php" class="nav-link"><i class="bi bi-box-arrow-right"></i><span>Logout</span></a></li>
            </ul>
        </div>

        <div class="main-content">
            <div class="page-header">
                <h1><i class="bi bi-ticket-fill me-2"></i>All Bookings</h1>
                <p>View and manage all customer bookings with detailed ticket information</p>
            </div>

            <div class="bookings-card">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Event</th>
                                <th>Customer</th>
                                <th>Tickets Details</th>
                                <th>Price Breakdown</th>
                                <th>Total Amount</th>
                                <th>Booking Date</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($bookings)): ?>
                                <tr>
                                    <td colspan="8" class="text-center py-5">
                                        <i class="bi bi-ticket" style="font-size: 3rem; color: #ccc;"></i>
                                        <p class="mt-2 text-muted">No bookings found</p>
                                    </td>
                                </tr>
                                <?php else: foreach ($bookings as $booking):
                                    // Parse ticket tiers information
                                    $ticketTiers = [];
                                    $priceBreakdown = [];

                                    if (!empty($booking['ticket_tiers_info'])) {
                                        $tiers = explode('||', $booking['ticket_tiers_info']);
                                        $quantities = explode('|', $booking['tier_quantities']);

                                        foreach ($tiers as $index => $tier) {
                                            if (!empty($tier)) {
                                                $ticketTiers[] = $tier;
                                                // Extract price from the tier string
                                                if (preg_match('/@ Rwf ([\d.]+)/', $tier, $matches)) {
                                                    $price = $matches[1];
                                                    $qty = isset($quantities[$index]) ? $quantities[$index] : 1;
                                                    $priceBreakdown[] = "Rwf " . number_format($price * $qty, 2);
                                                }
                                            }
                                        }
                                    }

                                    // Use calculated total from database or calculate from tiers
                                    $totalAmount = !empty($booking['calculated_total']) ?
                                        $booking['calculated_total'] : $booking['total_amount'];
                                ?>
                                    <tr>
                                        <td class="fw-bold">#<?php echo $booking['id']; ?></td>
                                        <td>
                                            <strong><?php echo htmlspecialchars($booking['event_title']); ?></strong>
                                        </td>
                                        <td>
                                            <div class="d-flex flex-column">
                                                <strong><?php echo htmlspecialchars($booking['user_name']); ?></strong>
                                                <small class="text-muted"><?php echo htmlspecialchars($booking['user_email']); ?></small>
                                            </div>
                                        </td>
                                        <td>
                                            <?php if (!empty($ticketTiers)): ?>
                                                <?php foreach ($ticketTiers as $tier): ?>
                                                    <div class="ticket-tier-item">
                                                        <i class="bi bi-ticket-perforated me-1"></i>
                                                        <?php echo htmlspecialchars($tier); ?>
                                                    </div>
                                                <?php endforeach; ?>
                                                <div class="mt-1">
                                                    <span class="badge bg-secondary">
                                                        <i class="bi bi-ticket"></i> Total: <?php echo $booking['total_quantity']; ?> tickets
                                                    </span>
                                                </div>
                                            <?php else: ?>
                                                <span class="text-muted">
                                                    <i class="bi bi-ticket"></i> <?php echo $booking['total_quantity']; ?> tickets
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if (!empty($priceBreakdown)): ?>
                                                <?php foreach ($priceBreakdown as $breakdown): ?>
                                                    <div class="ticket-price">
                                                        <?php echo $breakdown; ?>
                                                    </div>
                                                <?php endforeach; ?>
                                            <?php else: ?>
                                                <span class="ticket-price">
                                                    Rwf <?php echo number_format($totalAmount / max($booking['total_quantity'], 1), 2); ?> per ticket
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="total-amount">
                                            <strong>Rwf <?php echo number_format($totalAmount, 2); ?></strong>
                                        </td>
                                        <td>
                                            <small><?php echo date('M d, Y', strtotime($booking['created_at'])); ?><br>
                                                <?php echo date('h:i A', strtotime($booking['created_at'])); ?></small>
                                        </td>
                                        <td>
                                            <span class="status-badge status-<?php echo $booking['status']; ?>">
                                                <i class="bi bi-<?php echo $booking['status'] == 'confirmed' ? 'check-circle-fill' : ($booking['status'] == 'pending' ? 'clock-fill' : 'x-circle-fill'); ?> me-1"></i>
                                                <?php echo ucfirst($booking['status']); ?>
                                            </span>
                                        </td>
                                    </tr>
                            <?php endforeach;
                            endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>